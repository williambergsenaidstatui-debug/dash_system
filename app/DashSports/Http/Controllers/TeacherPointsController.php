<?php

namespace App\DashSports\Http\Controllers;

use App\DashSports\Models\GameCard;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\Tournament;
use App\DashSports\Models\TournamentPlacement;
use App\DashSports\Services\StudentDashboardData;
use Illuminate\Http\Request;

class TeacherPointsController extends Controller
{
    public function __invoke(Request $request, StudentDashboardData $dashboard)
    {
        $filters = $request->validate(['modality_id' => ['nullable', 'integer', 'exists:dashsports_modalities,id']]);
        $modalityId = ! empty($filters['modality_id']) ? (int) $filters['modality_id'] : null;
        $modalities = Modality::orderBy('name')->get();
        $rooms = Room::orderBy('level')->orderBy('name')->get();
        $rankings = $rooms->groupBy('level')->map(fn ($group) => $dashboard->forRoom($group->first(), $modalityId)['standings']);
        $placements = TournamentPlacement::with('tournament.modality')
            ->when($modalityId, fn ($query) => $query->whereHas('tournament', fn ($query) => $query->where('modality_id', $modalityId)))
            ->get()->groupBy('room_id');
        $cards = GameCard::with(['student', 'game.modality', 'game.homeRoom', 'game.awayRoom'])
            ->whereHas('game', fn ($query) => $query->whereNotNull('tournament_id')
                ->when($modalityId, fn ($query) => $query->where('modality_id', $modalityId)))
            ->orderByDesc('id')->get()->groupBy('room_id');
        $pending = Tournament::with(['modality', 'games'])
            ->where('status', '!=', 'completed')
            ->when($modalityId, fn ($query) => $query->where('modality_id', $modalityId))->get();

        $rankings = $rankings->map(fn ($rows) => $rows->map(function ($row, $index) use ($rows, $placements, $cards, $pending) {
            $row['explanation'] = $this->explain($row, $index === 0 ? $rows->get(1) : $rows->get($index - 1), $index === 0);
            $row['placements'] = $placements->get($row['room']->id, collect());
            $row['cards'] = $cards->get($row['room']->id, collect())->filter(fn ($card) =>
                $card->game->homeRoom?->level === $row['room']->level || $card->game->awayRoom?->level === $row['room']->level);
            $row['pending'] = $pending->filter(fn ($tournament) => $tournament->games->contains(fn ($game) =>
                $game->home_room_id === $row['room']->id || $game->away_room_id === $row['room']->id));

            return $row;
        }));

        return view('dashsports.teacher.points', compact('modalities', 'modalityId', 'rankings'));
    }

    private function explain(array $row, ?array $other, bool $first): string
    {
        if ($row['position'] === null) {
            return 'Sem posição definida: ainda não há resultados, pontos de colocação ou cartões neste nível.';
        }
        if (! $other) {
            return 'Única sala cadastrada neste nível de ensino.';
        }
        $criteria = ['points' => 'pontos totais', 'goal_difference' => 'saldo', 'wins' => 'vitórias', 'goals_for' => 'pontos marcados nas partidas'];
        foreach ($criteria as $key => $label) {
            if ($row[$key] !== $other[$key]) {
                $relation = $first ? 'À frente de ' : 'Atrás de ';
                $reason = $key === 'points' ? 'pela pontuação total' : 'pelo desempate em '.$label;

                return $relation.$other['room']->name.' '.$reason.': '.$row[$key].' contra '.$other[$key].'.';
            }
        }

        return 'Empatada com '.$other['room']->name.' em todos os critérios: compartilham a mesma posição. A ordem de exibição entre elas é alfabética.';
    }
}
