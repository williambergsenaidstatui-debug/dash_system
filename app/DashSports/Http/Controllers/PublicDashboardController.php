<?php

namespace App\DashSports\Http\Controllers;

use App\DashSports\Models\Game;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\Tournament;
use App\DashSports\Services\StudentDashboardData;
use Illuminate\Http\Request;

class PublicDashboardController extends Controller
{
    public function __invoke(Request $request, StudentDashboardData $dashboard)
    {
        $filters = $request->validate([
            'education_level' => ['nullable', 'in:EM,EF'],
            'room_id' => ['nullable', 'integer', 'exists:dashsports_rooms,id'],
            'modality_id' => ['nullable', 'integer', 'exists:dashsports_modalities,id'],
        ]);
        $educationLevel = $filters['education_level'] ?? null;
        $level = match ($educationLevel) {
            'EM' => 'Ensino Médio',
            'EF' => 'Fundamental II',
            default => null,
        };
        $rooms = Room::when($level, fn ($query) => $query->where('level', $level))->orderBy('level')->orderBy('name')->get();
        $modalities = Modality::when($level, fn ($query) => $query->where('education_level', $level))->orderBy('name')->get();
        $selectedRoom = $rooms->firstWhere('id', $filters['room_id'] ?? null);
        $modalityId = $modalities->firstWhere('id', $filters['modality_id'] ?? null)?->id;
        $games = Game::with(['modality', 'homeRoom', 'awayRoom', 'room'])
            ->where('is_bye', false)
            ->when($level, fn ($query) => $query->whereHas('modality', fn ($modality) => $modality->where('education_level', $level)))
            ->when($selectedRoom, fn ($query) => $query->where(fn ($teams) => $teams
                ->where('home_room_id', $selectedRoom->id)->orWhere('away_room_id', $selectedRoom->id)->orWhere('room_id', $selectedRoom->id)))
            ->when($modalityId, fn ($query) => $query->where('modality_id', $modalityId));

        $completed = (clone $games)->whereIn('status', ['played', 'finalized'])
            ->whereNotNull('home_score')->whereNotNull('away_score')
            ->whereNotNull('home_room_id')->whereNotNull('away_room_id');
        $upcoming = (clone $games)->whereIn('status', ['pending', 'scheduled']);
        $ongoing = (clone $games)->where('status', 'in_progress');
        $statistics = ['completed' => $completed->count(), 'upcoming' => $upcoming->count(), 'ongoing' => $ongoing->count()];
        // Keep every round visible even when filtering by a participating room.
        $tournaments = Tournament::with(['modality', 'games.homeRoom', 'games.awayRoom', 'games.winnerRoom'])
            ->whereHas('games')
            ->when($level, fn ($query) => $query->whereHas('modality', fn ($modality) => $modality->where('education_level', $level)))
            ->when($modalityId, fn ($query) => $query->where('modality_id', $modalityId))
            ->when($selectedRoom, fn ($query) => $query->whereHas('games', fn ($games) => $games
                ->where(fn ($teams) => $teams->where('home_room_id', $selectedRoom->id)->orWhere('away_room_id', $selectedRoom->id))))
            ->orderByDesc('id')->get();
        $champions = $tournaments->map(function ($tournament) {
            $final = $tournament->games->first(fn ($game) => ! $game->is_third_place
                && ! $game->is_bye && $game->next_game_id === null
                && in_array($game->status, ['played', 'finalized'], true)
                && $game->winnerRoom && $game->home_room_id && $game->away_room_id
                && $game->home_score !== null && $game->away_score !== null);

            return $final ? ['tournament' => $tournament, 'final' => $final, 'room' => $final->winnerRoom] : null;
        })->filter()->values();
        $results = $completed->orderByRaw('COALESCE(scheduled_at, updated_at) DESC')->orderByDesc('id')->paginate(12, ['*'], 'results_page')->withQueryString();
        $upcomingGames = $upcoming->orderByRaw('CASE WHEN scheduled_at IS NULL THEN 1 ELSE 0 END')->orderBy('scheduled_at')->orderBy('id')->paginate(12, ['*'], 'games_page')->withQueryString();
        $ongoingGames = $ongoing->orderBy('scheduled_at')->get();
        $rankings = $rooms->when($selectedRoom, fn ($items) => $items->where('level', $selectedRoom->level))
            ->groupBy('level')->map(fn ($items) => $dashboard->forRoom($items->first(), $modalityId)['standings']);

        return response()->view('dashsports.public.dashboard', compact(
            'rooms', 'modalities', 'selectedRoom', 'modalityId', 'statistics', 'results', 'upcomingGames', 'ongoingGames', 'rankings', 'tournaments', 'champions', 'educationLevel'
        ))->header('Cache-Control', 'no-cache, private');
    }
}
