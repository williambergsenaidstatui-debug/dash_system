<?php

namespace App\DashSports\Services;

use App\DashSports\Models\Game;
use App\DashSports\Models\Room;
use App\DashSports\Models\TournamentPlacement;
use Illuminate\Support\Collection;

class StudentDashboardData
{
    public function forRoom(?Room $room, ?int $modalityId = null): array
    {
        $rooms = $room
            ? Room::query()->with('modalities')->where('level', $room->level)->orderBy('name')->get()
            : collect();
        $roomIds = $rooms->pluck('id')->all();
        // Read the source records so edits, reopened games and deleted brackets never
        // leave the student dashboard dependent on an outdated RoomStat snapshot.
        $games = $room ? Game::query()
            ->with(['modality', 'homeRoom', 'awayRoom', 'tournament', 'cards'])
            ->when($modalityId, fn ($query) => $query->where('modality_id', $modalityId))
            ->where(fn ($query) => $query->whereIn('home_room_id', $roomIds)->orWhereIn('away_room_id', $roomIds))
            ->get() : collect();
        $placements = $room ? TournamentPlacement::query()->with('tournament')
            ->when($modalityId, fn ($query) => $query->whereHas('tournament', fn ($tournament) => $tournament->where('modality_id', $modalityId)))
            ->whereIn('room_id', $roomIds)->get() : collect();
        $cards = $games->whereNotNull('tournament_id')->flatMap->cards;
        $completed = $games->filter(fn (Game $game) => ! $game->is_bye
            && $game->home_room_id && $game->away_room_id
            && in_array($game->status, ['played', 'finalized'], true)
            && $game->home_score !== null && $game->away_score !== null);

        $standings = $rooms->map(function (Room $participant) use ($completed, $placements, $cards) {
            $stats = $this->performance($this->gamesFor($completed, $participant->id), $participant->id);
            $awarded = (int) $placements->where('room_id', $participant->id)->sum('points');
            $penalty = (int) $cards->where('room_id', $participant->id)->sum(fn ($card) => $card->card_type === 'red' ? 5 : 3);

            return array_merge($stats, [
                'room' => $participant,
                'placement_points' => $awarded,
                'card_penalty' => $penalty,
                'points' => $awarded - $penalty,
            ]);
        })->sortBy(fn ($row) => [-$row['points'], -$row['goal_difference'], -$row['wins'], -$row['goals_for'], $row['room']->name])->values();

        $previous = null;
        $position = 0;
        $hasResults = $completed->isNotEmpty() || $placements->isNotEmpty() || $cards->isNotEmpty();
        $standings = $standings->map(function ($row, $index) use (&$previous, &$position, $hasResults) {
            $criteria = [$row['points'], $row['goal_difference'], $row['wins'], $row['goals_for']];
            if ($criteria !== $previous) {
                $position = $index + 1;
            }
            $previous = $criteria;
            $row['position'] = $hasResults ? $position : null;

            return $row;
        });

        $ownGames = $room ? $this->gamesFor($games, $room->id) : collect();
        $ownCompleted = $room ? $this->gamesFor($completed, $room->id) : collect();
        $summary = $standings->first(fn ($row) => $row['room']->id === $room?->id)
            ?? array_merge($this->performance(collect(), 0), ['position' => null, 'points' => 0, 'placement_points' => 0, 'card_penalty' => 0]);
        $modalities = $room ? $rooms->firstWhere('id', $room->id)->modalities
            ->merge($ownGames->pluck('modality')->filter())->unique('id')->sortBy('name')->values() : collect();

        $modalityComparisons = $modalities->map(function ($modality) use ($room, $rooms, $games, $completed, $placements, $cards) {
            $modalityGames = $completed->where('modality_id', $modality->id);
            $own = $this->performance($this->gamesFor($modalityGames, $room->id), $room->id);
            $others = $rooms->where('id', '!=', $room->id)->map(fn ($other) => $this->performance($this->gamesFor($modalityGames, $other->id), $other->id));
            $otherMatches = $others->sum('matches_played');
            $awarded = $placements->filter(fn ($placement) => $placement->room_id === $room->id && $placement->tournament?->modality_id === $modality->id)->sum('points');
            $penalty = $cards->where('room_id', $room->id)->whereIn('game_id', $games->where('modality_id', $modality->id)->pluck('id'))
                ->sum(fn ($card) => $card->card_type === 'red' ? 5 : 3);

            return array_merge($own, [
                'modality' => $modality,
                'points' => (int) ($awarded - $penalty),
                'other_matches' => $otherMatches,
                'other_win_percentage' => $otherMatches ? (int) round($others->sum('wins') / $otherMatches * 100) : null,
            ]);
        });

        return [
            'standings' => $standings,
            'summary' => $summary,
            'modalityComparisons' => $modalityComparisons,
            'upcomingGames' => $ownGames->filter(fn ($game) => ! $game->is_bye && in_array($game->status, ['scheduled', 'pending'], true))
                ->sortBy(fn ($game) => [$game->scheduled_at?->timestamp ?? PHP_INT_MAX, $game->id])->values()->take(4),
            'recentGames' => $ownCompleted->sortByDesc(fn ($game) => [$game->scheduled_at?->timestamp ?? $game->updated_at->timestamp, $game->id])->values()->take(5),
            'activeTournaments' => $ownGames->pluck('tournament')->filter()->unique('id')->where('status', 'active')->count(),
        ];
    }

    private function gamesFor(Collection $games, int $roomId): Collection
    {
        return $games->filter(fn ($game) => (int) $game->home_room_id === $roomId || (int) $game->away_room_id === $roomId);
    }

    private function performance(Collection $games, int $roomId): array
    {
        $stats = ['matches_played' => $games->count(), 'wins' => 0, 'draws' => 0, 'losses' => 0, 'goals_for' => 0, 'goals_against' => 0];
        foreach ($games as $game) {
            $home = (int) $game->home_room_id === $roomId;
            $scored = (int) ($home ? $game->home_score : $game->away_score);
            $conceded = (int) ($home ? $game->away_score : $game->home_score);
            $outcome = $game->winner_room_id
                ? ((int) $game->winner_room_id === $roomId ? 'wins' : 'losses')
                : ($scored > $conceded ? 'wins' : ($scored < $conceded ? 'losses' : 'draws'));
            $stats[$outcome]++;
            $stats['goals_for'] += $scored;
            $stats['goals_against'] += $conceded;
        }
        $stats['goal_difference'] = $stats['goals_for'] - $stats['goals_against'];
        $stats['win_percentage'] = $stats['matches_played'] ? (int) round($stats['wins'] / $stats['matches_played'] * 100) : null;

        return $stats;
    }
}
