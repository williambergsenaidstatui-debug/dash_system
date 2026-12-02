<?php

namespace App\DashSports\Http\Controllers;

use App\DashSports\Events\GameScoreUpdated;
use App\DashSports\Events\StudentNotificationCreated;
use App\DashSports\Events\StudentRankingUpdated;
use App\DashSports\Models\ActivityLog;
use App\DashSports\Models\AppNotification;
use App\DashSports\Models\Game;
use App\DashSports\Models\GameCard;
use App\DashSports\Models\GameScoreEvent;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\RoomStat;
use App\DashSports\Models\Student;
use App\DashSports\Models\StudentStat;
use App\DashSports\Models\Teacher;
use App\DashSports\Models\Tournament;
use App\DashSports\Models\TournamentPlacement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeacherDashboardController extends Controller
{
    public function dashboard()
    {
        $modalities = Modality::query()->withCount('rooms')->orderBy('name')->get();
        $rooms = Room::query()->orderBy('name')->get();
        $games = Game::query()
            ->with(['modality', 'homeRoom', 'awayRoom', 'tournament'])
            ->whereNotNull('home_room_id')
            ->whereNotNull('away_room_id')
            ->orderByDesc('scheduled_at')
            ->get();
        $teachers = Teacher::query()->count();
        $students = Student::query()->count();
        $rankings = [
            'Fundamental II' => $this->buildRanking('Fundamental II'),
            'Ensino Médio' => $this->buildRanking('Ensino Médio'),
        ];

        return view('dashsports.teacher.dashboard', [
            'modalities' => $modalities,
            'rooms' => $rooms,
            'games' => $games,
            'teachers' => $teachers,
            'students' => $students,
            'pendingGames' => $games->whereIn('status', ['pending', 'scheduled'])->count(),
            'playedGames' => $games->whereIn('status', ['played', 'finalized'])->count(),
            'rankings' => $rankings,
            'topRooms' => collect($rankings['Fundamental II'])->take(5),
            'nextGames' => $games->whereIn('status', ['pending', 'scheduled'])->take(5),
            'todayGames' => $games->filter(fn ($game) => $game->scheduled_at && $game->scheduled_at->isToday()),
            'predefinedModalities' => $this->predefinedModalities(),
            'activityLogs' => ActivityLog::query()->with('teacher')->latest()->take(8)->get(),
        ]);
    }

    public function modalities()
    {
        return view('dashsports.teacher.modalities', [
            'modalities' => Modality::query()->with('rooms')->orderBy('name')->get(),
            'predefinedModalities' => $this->predefinedModalities(),
            'educationLevels' => ['Fundamental II', 'Ensino Médio'],
            'categories' => ['Masculino', 'Feminino', 'Misto'],
            'roomOptions' => $this->roomOptions(),
        ]);
    }

    public function storeModality(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'in:Masculino,Feminino,Misto'],
            'education_level' => ['nullable', 'in:Fundamental II,Ensino Médio'],
            'has_individual_scoring' => ['nullable', 'boolean'],
            'scoring_unit' => ['nullable', 'in:goals,points'],
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', 'exists:dashsports_rooms,id'],
        ]);

        $roomIds = $this->validRoomIdsForLevel($data['room_ids'] ?? [], $data['education_level'] ?? 'Fundamental II');

        if (count($roomIds) < 2) {
            throw ValidationException::withMessages([
                'room_ids' => 'Selecione pelo menos duas salas participantes do nível escolhido.',
            ]);
        }

        $existingModality = Modality::whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['name']))])->first();

        if ($existingModality) {
            return back()->with('warning', 'Essa modalidade já existe.');
        }

        $data['identifier'] = 'MOD-'.strtoupper(Str::random(4));
        $data['is_active'] = true;
        $data['is_predefined'] = in_array($data['name'], array_column($this->predefinedModalities(), 'name'));
        $data['education_level'] = $data['education_level'] ?? 'Fundamental II';
        $data['category'] = $data['category'] ?? 'Misto';
        $data['has_individual_scoring'] = $request->boolean('has_individual_scoring');
        $data['scoring_unit'] = $data['scoring_unit'] ?? 'points';
        unset($data['room_ids']);

        $modality = Modality::create($data);

        $modality->rooms()->sync($roomIds);

        ActivityLog::create([
            'teacher_id' => Auth::guard('dashsports_teacher')->id(),
            'action' => 'create_modality',
            'subject_type' => Modality::class,
            'subject_id' => $modality->id,
            'details' => 'Criou a modalidade '.$modality->name,
        ]);

        return back()->with('success', 'Modalidade criada com sucesso.');
    }

    public function updateModality(Request $request, Modality $modality)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'in:Masculino,Feminino,Misto'],
            'education_level' => ['nullable', 'in:Fundamental II,Ensino Médio'],
            'has_individual_scoring' => ['nullable', 'boolean'],
            'scoring_unit' => ['nullable', 'in:goals,points'],
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', 'exists:dashsports_rooms,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newRoomIds = $this->validRoomIdsForLevel($data['room_ids'] ?? [], $data['education_level'] ?? $modality->education_level);

        if (count($newRoomIds) < 2) {
            throw ValidationException::withMessages([
                'room_ids' => 'Selecione pelo menos duas salas participantes do nível escolhido.',
            ]);
        }

        $removedRoomIds = $modality->rooms()->pluck('dashsports_rooms.id')->diff($newRoomIds);
        if ($removedRoomIds->isNotEmpty()) {
            $hasGamesForRemovedRooms = Game::query()
                ->where('modality_id', $modality->id)
                ->where(function ($query) use ($removedRoomIds) {
                    $query->whereIn('home_room_id', $removedRoomIds)
                        ->orWhereIn('away_room_id', $removedRoomIds);
                })
                ->exists();

            if ($hasGamesForRemovedRooms) {
                throw ValidationException::withMessages([
                    'room_ids' => 'Não é possível remover uma sala participante que já possui partidas cadastradas nesta modalidade.',
                ]);
            }
        }

        unset($data['room_ids']);
        $data['has_individual_scoring'] = $request->boolean('has_individual_scoring');
        $data['scoring_unit'] = $data['scoring_unit'] ?? $modality->scoring_unit ?? 'points';

        $modality->update($data);
        $modality->rooms()->sync($newRoomIds);

        ActivityLog::create([
            'teacher_id' => Auth::guard('dashsports_teacher')->id(),
            'action' => 'update_modality',
            'subject_type' => Modality::class,
            'subject_id' => $modality->id,
            'details' => 'Atualizou a modalidade '.$modality->name,
        ]);

        return back()->with('success', 'Modalidade atualizada com sucesso.');
    }

    public function destroyModality(Modality $modality)
    {
        if ($modality->games()->exists()) {
            return back()->with('warning', 'Não é possível remover uma modalidade com partidas cadastradas.');
        }

        $name = $modality->name;
        $modality->delete();

        ActivityLog::create([
            'teacher_id' => Auth::guard('dashsports_teacher')->id(),
            'action' => 'delete_modality',
            'subject_type' => Modality::class,
            'subject_id' => null,
            'details' => 'Removeu a modalidade '.$name,
        ]);

        return back()->with('success', 'Modalidade removida com sucesso.');
    }

    public function rooms()
    {
        return view('dashsports.teacher.rooms', [
            'rooms' => Room::query()->withCount('students')->orderBy('name')->get(),
            'educationLevels' => ['Fundamental II', 'Ensino Médio'],
        ]);
    }

    public function games()
    {
        return view('dashsports.teacher.games', [
            'tournaments' => Tournament::query()
                ->with([
                    'modality',
                    'games.homeRoom',
                    'games.awayRoom',
                    'games.winnerRoom',
                    'games.homeRoom.students.modalities',
                    'games.awayRoom.students.modalities',
                    'games.scoreEvents.student',
                    'games.scoreEvents.room',
                    'games.cards.student',
                    'games.cards.room',
                    'placements.room',
                ])
                ->latest()
                ->get(),
            'legacyGames' => Game::query()
                ->whereNull('tournament_id')
                ->with(['modality', 'homeRoom', 'awayRoom'])
                ->latest()
                ->get(),
            'modalities' => Modality::query()->with(['rooms', 'tournaments'])->orderBy('name')->get(),
        ]);
    }

    public function storeTournament(Request $request)
    {
        $data = $request->validate([
            'modality_id' => ['required', 'integer', 'exists:dashsports_modalities,id'],
            'matches' => ['required', 'array', 'min:1'],
            'matches.*.home_room_id' => ['required', 'integer', 'exists:dashsports_rooms,id'],
            'matches.*.away_room_id' => ['required', 'integer', 'exists:dashsports_rooms,id'],
        ]);

        $modality = Modality::query()->with('rooms')->findOrFail($data['modality_id']);
        $rooms = $modality->rooms->sortBy(fn (Room $room) => mb_strtolower($room->name))->values();
        $teamCount = $rooms->count();

        if ($teamCount < 2) {
            throw ValidationException::withMessages([
                'modality_id' => 'A modalidade precisa ter pelo menos dois times inscritos.',
            ]);
        }

        $matches = array_values($data['matches']);
        $bracketSize = 1;
        while ($bracketSize < $teamCount) {
            $bracketSize *= 2;
        }

        $matchCount = $teamCount - intdiv($bracketSize, 2);
        if (count($matches) !== $matchCount) {
            throw ValidationException::withMessages([
                'matches' => "Informe exatamente {$matchCount} confronto(s); os demais times avançarão automaticamente.",
            ]);
        }

        $selectedRoomIds = collect($matches)
            ->flatMap(fn (array $match) => [$match['home_room_id'], $match['away_room_id']])
            ->map(fn ($roomId) => (int) $roomId)
            ->values();

        if ($selectedRoomIds->count() !== $selectedRoomIds->unique()->count()) {
            throw ValidationException::withMessages([
                'matches' => 'Cada time só pode aparecer uma vez na primeira rodada.',
            ]);
        }

        $participantIds = $rooms->pluck('id')->map(fn ($id) => (int) $id);
        if ($selectedRoomIds->diff($participantIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'matches' => 'Todos os confrontos devem usar times inscritos nesta modalidade.',
            ]);
        }

        $tournament = DB::transaction(function () use ($matches, $modality, $rooms, $bracketSize, $matchCount, $teamCount) {
            Modality::query()->whereKey($modality->id)->lockForUpdate()->firstOrFail();

            if (Tournament::query()->where('modality_id', $modality->id)->where('status', 'active')->exists()) {
                throw ValidationException::withMessages([
                    'modality_id' => 'Esta modalidade já possui um campeonato em andamento.',
                ]);
            }

            $tournament = Tournament::create([
                'modality_id' => $modality->id,
                'status' => 'active',
            ]);

            $roundCount = (int) log($bracketSize, 2);
            $bracketGames = [];
            for ($round = 1; $round <= $roundCount; $round++) {
                $capacity = intdiv($bracketSize, 2 ** ($round - 1));
                $gamesInRound = intdiv($bracketSize, 2 ** $round);
                for ($matchNumber = 1; $matchNumber <= $gamesInRound; $matchNumber++) {
                    $bracketGames[$round][$matchNumber] = Game::create([
                        'modality_id' => $modality->id,
                        'tournament_id' => $tournament->id,
                        'tournament_round' => $round,
                        'round_name' => $this->bracketRoundName($capacity),
                        'match_number' => $matchNumber,
                        'category' => $modality->category,
                        'education_level' => $modality->education_level,
                        'status' => 'pending',
                    ]);
                }
            }

            for ($round = 1; $round < $roundCount; $round++) {
                foreach ($bracketGames[$round] as $matchNumber => $game) {
                    $nextMatchNumber = (int) ceil($matchNumber / 2);
                    $game->update([
                        'next_game_id' => $bracketGames[$round + 1][$nextMatchNumber]->id,
                        'next_slot' => $matchNumber % 2 === 1 ? 'home' : 'away',
                    ]);
                }
            }

            if ($teamCount >= 4) {
                $bronzeMatchNumber = count($bracketGames[$roundCount]) + 1;
                $bracketGames[$roundCount][$bronzeMatchNumber] = Game::create([
                    'modality_id' => $modality->id,
                    'tournament_id' => $tournament->id,
                    'tournament_round' => $roundCount,
                    'round_name' => 'Disputa de 3º lugar',
                    'match_number' => $bronzeMatchNumber,
                    'category' => $modality->category,
                    'education_level' => $modality->education_level,
                    'status' => 'pending',
                    'is_third_place' => true,
                ]);

                foreach ($bracketGames[$roundCount - 1] as $matchNumber => $semiFinal) {
                    $semiFinal->update([
                        'loser_next_game_id' => $bracketGames[$roundCount][$bronzeMatchNumber]->id,
                        'loser_next_slot' => $matchNumber % 2 === 1 ? 'home' : 'away',
                    ]);
                }
            }

            foreach ($matches as $index => $match) {
                $bracketGames[1][$index + 1]->update([
                    'home_room_id' => $match['home_room_id'],
                    'away_room_id' => $match['away_room_id'],
                    'status' => 'scheduled',
                ]);
            }

            $pairedRoomIds = collect($matches)
                ->flatMap(fn (array $match) => [(int) $match['home_room_id'], (int) $match['away_room_id']])
                ->all();
            $byeRooms = $rooms->reject(fn (Room $room) => in_array((int) $room->id, $pairedRoomIds, true))->values();

            foreach ($byeRooms as $index => $room) {
                $byeGame = $bracketGames[1][$matchCount + $index + 1];
                $byeGame->update([
                    'home_room_id' => $room->id,
                    'winner_room_id' => $room->id,
                    'is_bye' => true,
                    'status' => 'bye',
                ]);
                $this->advanceTournamentWinner($byeGame, (int) $room->id);
            }

            ActivityLog::create([
                'teacher_id' => Auth::guard('dashsports_teacher')->id(),
                'action' => 'create_tournament',
                'subject_type' => Tournament::class,
                'subject_id' => $tournament->id,
                'details' => 'Criou a chave eliminatória de '.$modality->name,
            ]);

            return $tournament;
        });

        return redirect()->route('dashsports.teacher.games')->with('success', 'Chave do campeonato criada com sucesso.');
    }

    public function destroyTournament(Tournament $tournament)
    {
        $modalityId = (int) $tournament->modality_id;
        $modalityName = $tournament->modality?->name ?? 'modalidade';

        DB::transaction(function () use ($tournament, $modalityId, $modalityName) {
            $lockedTournament = Tournament::query()->lockForUpdate()->findOrFail($tournament->id);
            $lockedTournament->delete();

            ActivityLog::create([
                'teacher_id' => Auth::guard('dashsports_teacher')->id(),
                'action' => 'delete_tournament',
                'subject_type' => Tournament::class,
                'subject_id' => $tournament->id,
                'details' => 'Excluiu o campeonato de '.$modalityName,
            ]);

            $this->recalculateTournamentRoomStats($modalityId);
            $this->recalculateStudentStats($modalityId);
        });

        event(new StudentRankingUpdated($modalityId));

        return redirect()->route('dashsports.teacher.games')->with('success', 'Campeonato e todas as suas partidas foram excluídos.');
    }

    public function destroyTournamentGame(Game $game)
    {
        abort_unless($game->tournament_id, 404);

        $tournament = Tournament::query()->findOrFail($game->tournament_id);
        $hasLaterResult = Game::query()
            ->where('tournament_id', $tournament->id)
            ->where('tournament_round', '>', $game->tournament_round)
            ->whereIn('status', ['played', 'finalized'])
            ->exists();
        $hasFinalizedLoserDestination = $game->loser_next_game_id
            && Game::query()
                ->whereKey($game->loser_next_game_id)
                ->whereIn('status', ['played', 'finalized'])
                ->exists();

        if ($hasLaterResult || $hasFinalizedLoserDestination) {
            return redirect()->route('dashsports.teacher.games')->with('warning', 'Não é possível excluir esta partida porque um confronto posterior que depende dela já foi disputado.');
        }

        $modalityId = (int) $game->modality_id;
        $gameId = $game->id;

        DB::transaction(function () use ($game, $tournament, $modalityId) {
            $lockedGame = Game::query()->lockForUpdate()->findOrFail($game->id);
            $laterResultExists = Game::query()
                ->where('tournament_id', $tournament->id)
                ->where('tournament_round', '>', $lockedGame->tournament_round)
                ->whereIn('status', ['played', 'finalized'])
                ->exists();
            $finalizedLoserDestinationExists = $lockedGame->loser_next_game_id
                && Game::query()
                    ->whereKey($lockedGame->loser_next_game_id)
                    ->whereIn('status', ['played', 'finalized'])
                    ->exists();

            if ($laterResultExists || $finalizedLoserDestinationExists) {
                throw ValidationException::withMessages([
                    'game' => 'Não é possível excluir esta partida porque um confronto posterior que depende dela já foi disputado.',
                ]);
            }

            if ($lockedGame->winner_room_id) {
                $this->retractTournamentWinner($lockedGame, (int) $lockedGame->winner_room_id);
                $this->retractTournamentLoser($lockedGame);
            }

            $lockedGame->delete();
            $this->recalculateTournamentPlacements($tournament);
            $this->recalculateTournamentRoomStats($modalityId);
            $this->recalculateStudentStats($modalityId);

            ActivityLog::create([
                'teacher_id' => Auth::guard('dashsports_teacher')->id(),
                'action' => 'delete_tournament_game',
                'subject_type' => Game::class,
                'subject_id' => $game->id,
                'details' => 'Excluiu uma partida do campeonato de '.($tournament->modality?->name ?? 'modalidade'),
            ]);
        });

        event(new StudentRankingUpdated($modalityId));

        return redirect()->route('dashsports.teacher.games')->with('success', 'Partida excluída e estatísticas atualizadas.');
    }

    public function storeGame(Request $request)
    {
        $data = $request->validate([
            'modality_id' => ['required', 'exists:dashsports_modalities,id'],
            'home_room_id' => ['required', 'exists:dashsports_rooms,id'],
            'away_room_id' => ['required', 'exists:dashsports_rooms,id', 'different:home_room_id'],
            'category' => ['nullable', 'string', 'max:255'],
            'education_level' => ['nullable', 'in:Fundamental II,Ensino Médio'],
            'location' => ['nullable', 'string', 'max:255'],
            'scheduled_date' => ['nullable', 'date'],
            'scheduled_time' => ['nullable', 'date_format:H:i'],
            'status' => ['nullable', 'in:pending,scheduled,in_progress,played,finalized,canceled'],
            'result' => ['nullable', 'string', 'max:255'],
        ]);

        $modality = Modality::query()->with('rooms')->findOrFail($data['modality_id']);
        $participantIds = $modality->rooms->pluck('id');

        if ($participantIds->count() < 2) {
            throw ValidationException::withMessages([
                'modality_id' => 'Esta modalidade precisa ter pelo menos duas salas participantes antes de criar partidas.',
            ]);
        }

        if (! $participantIds->contains((int) $data['home_room_id']) || ! $participantIds->contains((int) $data['away_room_id'])) {
            throw ValidationException::withMessages([
                'home_room_id' => 'As turmas escolhidas precisam pertencer à modalidade selecionada.',
            ]);
        }

        $scheduledAt = null;
        if (! empty($data['scheduled_date'])) {
            $scheduledAt = $data['scheduled_date'];
            if (! empty($data['scheduled_time'])) {
                $scheduledAt .= ' '.$data['scheduled_time'];
            }
        }

        $data['scheduled_at'] = $scheduledAt ? now()->parse($scheduledAt) : null;
        $data['status'] = $data['status'] ?? 'scheduled';
        $data['category'] = $data['category'] ?? $modality->category;
        $data['education_level'] = $data['education_level'] ?? $modality->education_level;

        $game = Game::create($data);
        $this->notifyStudentsAboutGame($game, 'created');

        ActivityLog::create([
            'teacher_id' => Auth::guard('dashsports_teacher')->id(),
            'action' => 'create_game',
            'subject_type' => Game::class,
            'subject_id' => $game->id,
            'details' => 'Criou uma partida para '.($game->modality?->name ?? 'modalidade'),
        ]);

        return back()->with('success', 'Partida cadastrada com sucesso.');
    }

    public function updateGame(Request $request, Game $game)
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:pending,scheduled,in_progress,played,finalized,canceled'],
            'result' => ['nullable', 'string', 'max:255'],
            'home_score' => ['nullable', 'integer', 'min:0'],
            'away_score' => ['nullable', 'integer', 'min:0'],
            'winner_room_id' => ['nullable', 'integer', 'exists:dashsports_rooms,id'],
            'location' => ['nullable', 'string', 'max:255'],
            'scheduled_date' => ['required_if:status,scheduled', 'nullable', 'date'],
            'scheduled_time' => ['required_if:status,scheduled', 'nullable', 'date_format:H:i'],
            'scores_present' => ['nullable', 'boolean'],
            'cards_present' => ['nullable', 'boolean'],
            'scores' => ['nullable', 'array'],
            'scores.*.room_id' => ['required', 'integer', 'exists:dashsports_rooms,id'],
            'scores.*.student_id' => ['required', 'integer', 'exists:dashsports_students,id'],
            'scores.*.goals' => ['nullable', 'integer', 'min:0', 'max:99'],
            'scores.*.points' => ['nullable', 'integer', 'min:0', 'max:999'],
            'scores.*.minute' => ['nullable', 'string', 'max:20'],
            'cards' => ['nullable', 'array'],
            'cards.*.room_id' => ['required', 'integer', 'exists:dashsports_rooms,id'],
            'cards.*.student_id' => ['required', 'integer', 'exists:dashsports_students,id'],
            'cards.*.card_type' => ['required', 'in:yellow,red'],
            'cards.*.minute' => ['nullable', 'string', 'max:20'],
            'cards.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        if ($game->tournament_id && $game->is_bye) {
            throw ValidationException::withMessages([
                'game' => 'Um avanço automático não pode receber placar.',
            ]);
        }

        if ($game->tournament_id && (! $game->home_room_id || ! $game->away_room_id)) {
            throw ValidationException::withMessages([
                'game' => 'A partida só pode ser atualizada depois que os dois times forem definidos.',
            ]);
        }

        $watchedBefore = $game->only(['scheduled_date', 'scheduled_time', 'scheduled_at', 'location', 'status']);

        $homeScore = array_key_exists('home_score', $data) ? $data['home_score'] : $game->home_score;
        $awayScore = array_key_exists('away_score', $data) ? $data['away_score'] : $game->away_score;
        $scoresWereSubmitted = $request->boolean('scores_present');
        $scores = $data['scores'] ?? [];
        if ($game->tournament_id && $scoresWereSubmitted && $scores !== []) {
            $scoreField = $game->modality?->scoring_unit === 'goals' ? 'goals' : 'points';
            $homeScore = collect($scores)
                ->where('room_id', $game->home_room_id)
                ->sum(fn ($score) => (int) ($score[$scoreField] ?? 0));
            $awayScore = collect($scores)
                ->where('room_id', $game->away_room_id)
                ->sum(fn ($score) => (int) ($score[$scoreField] ?? 0));
            $data['home_score'] = $homeScore;
            $data['away_score'] = $awayScore;
        }
        $hasScores = $homeScore !== null && $awayScore !== null;

        $status = $data['status'] ?? ($hasScores ? 'finalized' : $game->status);
        $winnerRoomId = null;
        if ($game->tournament_id && $status === 'finalized') {
            if (! $hasScores) {
                throw ValidationException::withMessages([
                    'home_score' => 'Informe o placar para finalizar a partida.',
                ]);
            }

            if ($homeScore === $awayScore) {
                $winnerRoomId = isset($data['winner_room_id']) ? (int) $data['winner_room_id'] : (int) $game->winner_room_id;
                if (! in_array($winnerRoomId, [(int) $game->home_room_id, (int) $game->away_room_id], true)) {
                    throw ValidationException::withMessages([
                        'winner_room_id' => 'Em caso de empate, selecione qual time venceu o desempate.',
                    ]);
                }
            } else {
                $winnerRoomId = (int) ($homeScore > $awayScore ? $game->home_room_id : $game->away_room_id);
            }
        }

        if ($hasScores && empty($data['result'] ?? null)) {
            $data['result'] = $homeScore.'x'.$awayScore;
        }

        if (array_key_exists('scheduled_date', $data)) {
            if ($data['scheduled_date']) {
                $scheduledAt = now()->parse($data['scheduled_date'])->startOfDay();
                if (! empty($data['scheduled_time'])) {
                    $scheduledAt->setTimeFromTimeString($data['scheduled_time']);
                }
                $data['scheduled_at'] = $scheduledAt;
            } else {
                $data['scheduled_at'] = null;
            }
        }

        $cardsWereSubmitted = $request->boolean('cards_present');
        if ($game->tournament_id) {
            foreach ($data['scores'] ?? [] as $score) {
                $this->validateTournamentGameParticipant($game, $score);
            }
            foreach ($data['cards'] ?? [] as $card) {
                $this->validateTournamentGameParticipant($game, $card);
            }
        }

        $cards = $data['cards'] ?? [];
        unset($data['scores'], $data['cards'], $data['scores_present'], $data['cards_present']);

        DB::transaction(function () use ($game, $data, $status, $homeScore, $awayScore, $winnerRoomId, $scoresWereSubmitted, $cardsWereSubmitted, $scores, $cards) {
            $oldWinner = $game->winner_room_id ? (int) $game->winner_room_id : null;
            if ($game->tournament_id && $oldWinner && $oldWinner !== $winnerRoomId) {
                $laterResultExists = Game::query()
                    ->where('tournament_id', $game->tournament_id)
                    ->where('tournament_round', '>', $game->tournament_round)
                    ->where('is_bye', false)
                    ->whereIn('status', ['played', 'finalized'])
                    ->exists();
                if ($laterResultExists) {
                    throw ValidationException::withMessages([
                        'home_score' => 'Não é possível alterar este resultado porque uma rodada posterior já foi disputada.',
                    ]);
                }

                $this->retractTournamentWinner($game, $oldWinner);
                $this->retractTournamentLoser($game);
            }

            $game->fill(array_merge($data, [
                'status' => $status,
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'winner_room_id' => $game->tournament_id ? ($status === 'finalized' ? $winnerRoomId : null) : $game->winner_room_id,
            ]));
            $game->save();

            if ($game->tournament_id && $scoresWereSubmitted) {
                $game->scoreEvents()->delete();
                foreach ($scores as $score) {
                    if ((int) ($score['goals'] ?? 0) === 0 && (int) ($score['points'] ?? 0) === 0) {
                        continue;
                    }

                    GameScoreEvent::create([
                        'game_id' => $game->id,
                        'modality_id' => $game->modality_id,
                        'room_id' => $score['room_id'],
                        'student_id' => $score['student_id'],
                        'goals' => $score['goals'] ?? 0,
                        'points' => $score['points'] ?? 0,
                        'minute' => $score['minute'] ?? null,
                    ]);
                }
            }

            if ($game->tournament_id && $cardsWereSubmitted) {
                $game->cards()->delete();
                foreach ($cards as $card) {
                    GameCard::create([
                        'game_id' => $game->id,
                        'room_id' => $card['room_id'],
                        'student_id' => $card['student_id'],
                        'card_type' => $card['card_type'],
                        'minute' => $card['minute'] ?? null,
                        'description' => $card['description'] ?? null,
                    ]);
                }
            }

            if ($game->tournament_id && $status === 'finalized' && $winnerRoomId) {
                $this->advanceTournamentWinner($game, $winnerRoomId);
                if ($game->loser_next_game_id) {
                    $loserRoomId = (int) ($winnerRoomId === (int) $game->home_room_id ? $game->away_room_id : $game->home_room_id);
                    $this->advanceTournamentLoser($game, $loserRoomId);
                }
            }

            if ($game->tournament_id) {
                $this->recalculateTournamentPlacements($game->tournament);
            }
        });

        if ($hasScores && ! $game->tournament_id) {
            $this->recalculateRoomStats($game);
        }
        if ($game->tournament_id) {
            $this->recalculateTournamentRoomStats((int) $game->modality_id);
            if ($scoresWereSubmitted) {
                $this->recalculateStudentStats((int) $game->modality_id);
                event(new StudentRankingUpdated((int) $game->modality_id));
            }
            event(new GameScoreUpdated($game->fresh()));
        }

        $watchedAfter = $game->fresh()->only(['scheduled_date', 'scheduled_time', 'scheduled_at', 'location', 'status']);
        if ($watchedBefore !== $watchedAfter) {
            $this->notifyStudentsAboutGame($game->fresh(), $status === 'canceled' ? 'canceled' : 'updated');
        }

        ActivityLog::create([
            'teacher_id' => Auth::guard('dashsports_teacher')->id(),
            'action' => 'update_game',
            'subject_type' => Game::class,
            'subject_id' => $game->id,
            'details' => 'Atualizou o resultado da partida',
        ]);

        return back()->with('success', 'Partida atualizada com sucesso.');
    }

    public function participants(Request $request)
    {
        $rooms = Room::query()->orderBy('name')->get();
        $selectedRoom = $request->filled('room_id')
            ? Room::query()->find($request->integer('room_id'))
            : $rooms->first();

        $students = $selectedRoom
            ? Student::query()
                ->with('modalities')
                ->where('room_id', $selectedRoom->id)
                ->orderBy('name')
                ->get()
                ->unique('id')
                ->values()
                ->map(function (Student $student) {
                    $student->setRelation('modalities', $student->modalities->unique('id')->values());

                    return $student;
                })
            : collect();

        return view('dashsports.teacher.participants', [
            'rooms' => $rooms,
            'selectedRoom' => $selectedRoom,
            'students' => $students,
            'modalities' => Modality::query()
                ->where('education_level', $selectedRoom?->level)
                ->whereHas('rooms', fn ($query) => $query->where('dashsports_rooms.id', $selectedRoom?->id))
                ->orderBy('name')
                ->get(),
            'enrollmentOptions' => Room::query()
                ->with('modalities:id,name,category,education_level')
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (Room $room) => [
                    $room->id => [
                        'level' => $room->level,
                        'modalities' => $room->modalities->map(fn (Modality $modality) => [
                            'id' => $modality->id,
                            'name' => $modality->name,
                            'category' => $modality->category,
                            'education_level' => $modality->education_level,
                        ])->values(),
                    ],
                ]),
        ]);
    }

    public function storeParticipant(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:dashsports_students,email'],
            'password' => ['nullable', 'string', 'min:8', 'max:72', 'confirmed'],
            'room_id' => ['required', 'integer', 'exists:dashsports_rooms,id'],
            'gender' => ['required', 'in:Masculino,Feminino'],
            'modality_ids' => ['required', 'array', 'min:1'],
            'modality_ids.*' => ['integer', 'exists:dashsports_modalities,id'],
        ]);

        $room = Room::query()->findOrFail($data['room_id']);
        $eligibleModalities = Modality::query()
            ->where('education_level', $room->level)
            ->whereHas('rooms', fn ($query) => $query->where('dashsports_rooms.id', $room->id))
            ->whereIn('category', ['Misto', $data['gender']])
            ->get();
        $modalityIds = collect($data['modality_ids'] ?? [])->map(fn ($id) => (int) $id);

        if ($modalityIds->diff($eligibleModalities->pluck('id'))->isNotEmpty()) {
            throw ValidationException::withMessages([
                'modality_ids' => 'Selecione apenas modalidades compatíveis com a sala e o gênero do aluno.',
            ]);
        }

        $temporaryPassword = $data['password'] ?? Str::random(12);
        $student = Student::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? $this->generateStudentEmail($data['name'], $room),
            'password' => $temporaryPassword,
            'access_password' => $temporaryPassword,
            'room_id' => $room->id,
            'gender' => $data['gender'],
            'is_active' => true,
        ]);
        $student->modalities()->sync($modalityIds->all());

        return redirect()
            ->route('dashsports.teacher.participants', ['room_id' => $room->id])
            ->with('success', 'Aluno cadastrado com sucesso.')
            ->with('new_student_credentials', [
                'name' => $student->name,
                'email' => $student->email,
                'password' => $temporaryPassword,
            ]);
    }

    public function updateStudentPassword(Request $request, Student $student)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        DB::transaction(function () use ($student, $data) {
            $student->password = $data['password'];
            $student->access_password = $data['password'];
            $student->setRememberToken(Str::random(60));
            $student->save();

            ActivityLog::create([
                'teacher_id' => Auth::guard('dashsports_teacher')->id(),
                'action' => 'update_student_password',
                'subject_type' => Student::class,
                'subject_id' => $student->id,
                'details' => 'Alterou a senha de acesso do aluno '.$student->name,
            ]);
        });

        return redirect()->route('dashsports.teacher.participants', ['room_id' => $student->room_id])
            ->with('success', 'Senha do aluno atualizada com sucesso.')
            ->with('new_student_credentials', [
                'name' => $student->name,
                'email' => $student->email,
                'password' => $data['password'],
            ]);
    }

    protected function generateStudentEmail(string $name, Room $room): string
    {
        $normalize = fn (string $value): string => preg_replace(
            '/[^a-z0-9]/',
            '',
            Str::ascii(Str::lower(str_replace(['º', 'ª'], '', trim($value))))
        );
        $roomName = $normalize($room->name);
        $nameParts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        $firstName = $normalize($nameParts[0] ?? '');
        $fullName = $normalize($name);
        $firstNameEmail = $firstName.$roomName.'@gmail.com';

        if (! Student::query()->where('email', $firstNameEmail)->exists()) {
            return $firstNameEmail;
        }

        $fullNameEmail = $fullName.$roomName.'@gmail.com';
        if (! Student::query()->where('email', $fullNameEmail)->exists()) {
            return $fullNameEmail;
        }

        for ($number = 1; $number <= 100; $number++) {
            $numberedEmail = $fullName.$roomName.$number.'@gmail.com';
            if (! Student::query()->where('email', $numberedEmail)->exists()) {
                return $numberedEmail;
            }
        }

        throw ValidationException::withMessages([
            'name' => 'Não foi possível gerar um e-mail único para este aluno. Entre em contato com o suporte.',
        ]);
    }

    public function syncParticipants(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:dashsports_rooms,id'],
            'students' => ['nullable', 'array'],
            'students.*' => ['array'],
            'students.*.*' => ['integer', 'exists:dashsports_modalities,id'],
            'genders' => ['nullable', 'array'],
            'genders.*' => ['required', 'in:Masculino,Feminino'],
        ]);

        $room = Room::query()->with('students')->findOrFail($data['room_id']);
        $availableModalityIds = Modality::query()
            ->where('education_level', $room->level)
            ->whereHas('rooms', fn ($query) => $query->where('dashsports_rooms.id', $room->id))
            ->pluck('id');

        foreach ($room->students as $student) {
            $gender = $data['genders'][$student->id] ?? $student->gender;
            if (! in_array($gender, ['Masculino', 'Feminino'], true)) {
                throw ValidationException::withMessages([
                    'genders.'.$student->id => 'Informe o gênero do aluno.',
                ]);
            }

            if ($student->gender !== $gender) {
                $student->update(['gender' => $gender]);
            }

            $requestedIds = collect($data['students'][$student->id] ?? [])
                ->map(fn ($id) => (int) $id)
                ->intersect($availableModalityIds)
                ->intersect(Modality::query()
                    ->whereIn('id', $availableModalityIds)
                    ->whereIn('category', ['Misto', $gender])
                    ->pluck('id'))
                ->unique()
                ->values()
                ->all();

            $student->modalities()->sync($requestedIds);
        }

        return redirect()
            ->route('dashsports.teacher.participants', ['room_id' => $room->id])
            ->with('success', 'Participantes atualizados com sucesso.');
    }

    public function individualScores(Game $game)
    {
        if ($game->tournament_id) {
            return redirect()->route('dashsports.teacher.games')->with('warning', 'Selecione a partida na chave para registrar placar, pontuações e cartões.');
        }

        $game->load(['modality', 'homeRoom.students.modalities', 'awayRoom.students.modalities', 'scoreEvents.student', 'scoreEvents.room']);

        if (! $game->modality?->has_individual_scoring) {
            return back()->with('warning', 'Esta modalidade não possui registro individual de pontuação.');
        }

        return view('dashsports.teacher.individual-scores', [
            'game' => $game,
            'homeStudents' => $this->eligibleStudentsForGameRoom($game, $game->home_room_id),
            'awayStudents' => $this->eligibleStudentsForGameRoom($game, $game->away_room_id),
        ]);
    }

    public function eligibleScoreStudents(Game $game, Room $room)
    {
        if (! in_array((int) $room->id, [(int) $game->home_room_id, (int) $game->away_room_id], true)) {
            abort(404);
        }

        return response()->json([
            'students' => $this->eligibleStudentsForGameRoom($game, $room->id)
                ->map(fn (Student $student) => [
                    'id' => $student->id,
                    'name' => $student->name,
                ])
                ->values(),
        ]);
    }

    public function storeIndividualScores(Request $request, Game $game)
    {
        if ($game->tournament_id) {
            return redirect()->route('dashsports.teacher.games')->with('warning', 'Selecione a partida na chave para registrar placar, pontuações e cartões.');
        }

        $game->load(['modality', 'homeRoom', 'awayRoom']);

        if (! $game->modality?->has_individual_scoring) {
            return back()->with('warning', 'Esta modalidade não possui registro individual de pontuação.');
        }

        $data = $request->validate([
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.room_id' => ['required', 'integer', 'exists:dashsports_rooms,id'],
            'scores.*.student_id' => ['required', 'integer', 'exists:dashsports_students,id'],
            'scores.*.points' => ['nullable', 'integer', 'min:1', 'max:99'],
            'scores.*.minute' => ['nullable', 'string', 'max:20'],
            'scores.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $game) {
            $game->scoreEvents()->delete();

            foreach ($data['scores'] ?? [] as $score) {
                $roomId = (int) $score['room_id'];
                $studentId = (int) $score['student_id'];

                if (! in_array($roomId, [$game->home_room_id, $game->away_room_id], true)) {
                    throw ValidationException::withMessages(['scores' => 'A turma informada não pertence à partida.']);
                }

                $isEligible = Student::query()
                    ->where('id', $studentId)
                    ->where('room_id', $roomId)
                    ->where('is_active', true)
                    ->whereHas('modalities', fn ($query) => $query
                        ->where('dashsports_modalities.id', $game->modality_id)
                        ->where(fn ($query) => $query->where('dashsports_modalities.category', 'Misto')
                            ->orWhereColumn('dashsports_modalities.category', 'dashsports_students.gender')))
                    ->exists();

                if (! $isEligible) {
                    throw ValidationException::withMessages(['scores' => 'Somente alunos ativos da turma escolhida e inscritos na modalidade da partida podem pontuar.']);
                }

                GameScoreEvent::create([
                    'game_id' => $game->id,
                    'modality_id' => $game->modality_id,
                    'room_id' => $roomId,
                    'student_id' => $studentId,
                    'points' => $score['points'] ?? 1,
                    'minute' => $score['minute'] ?? null,
                    'description' => $score['description'] ?? null,
                ]);
            }

            $homeScore = GameScoreEvent::query()->where('game_id', $game->id)->where('room_id', $game->home_room_id)->sum('points');
            $awayScore = GameScoreEvent::query()->where('game_id', $game->id)->where('room_id', $game->away_room_id)->sum('points');

            $game->update([
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'result' => $homeScore.'x'.$awayScore,
                'status' => 'finalized',
            ]);

            $this->recalculateRoomStats($game->fresh());
            $this->recalculateStudentStats($game->modality_id);
        });

        event(new GameScoreUpdated($game->fresh()));
        event(new StudentRankingUpdated($game->modality_id));

        return redirect()->route('dashsports.teacher.games')->with('success', 'Pontuação individual registrada com sucesso.');
    }

    public function studentRankings(Request $request)
    {
        $applyFilters = function ($query) use ($request) {
            if ($request->filled('modality_id')) {
                $query->where('id', $request->integer('modality_id'));
            }
            if ($request->filled('category')) {
                $query->where('category', $request->input('category'));
            }
            if ($request->filled('education_level')) {
                $query->where('education_level', $request->input('education_level'));
            }
        };
        $modalityQuery = Modality::query()
            ->with(['rooms', 'tournaments.placements.room', 'tournaments.games.cards']);
        $applyFilters($modalityQuery);
        $modalities = $modalityQuery->orderBy('name')->get();

        $eventsByModality = GameScoreEvent::query()
            ->with(['student', 'room', 'modality'])
            ->whereHas('modality', $applyFilters)
            ->get()
            ->groupBy('modality_id');

        $rankings = $modalities->mapWithKeys(function (Modality $modality) use ($eventsByModality) {
            $scoreField = $modality->scoring_unit === 'goals' ? 'goals' : 'points';
            $studentRows = $eventsByModality->get($modality->id, collect())
                ->groupBy('student_id')
                ->map(function ($events) use ($scoreField) {
                    $firstEvent = $events->first();
                    $total = $events->sum($scoreField);
                    $gamesPlayed = $events->pluck('game_id')->unique()->count();

                    return [
                        'student' => $firstEvent->student,
                        'room' => $firstEvent->room,
                        'total' => $total,
                        'games_played' => $gamesPlayed,
                        'average' => $gamesPlayed > 0 ? $total / $gamesPlayed : 0,
                    ];
                })
                ->sortBy(fn ($row) => [-$row['total'], -$row['average'], $row['student']?->name])
                ->values();

            return [$modality->id => $studentRows];
        });

        $roomRankings = $modalities->map(function (Modality $modality) {
            $placements = $modality->tournaments->flatMap->placements;
            $cards = $modality->tournaments->flatMap->games->flatMap->cards;

            return [
                'modality' => $modality,
                'rooms' => $modality->rooms
                    ->map(function (Room $room) use ($placements, $cards) {
                        $placementPoints = $placements
                            ->where('room_id', $room->id)
                            ->sum('points');
                        $roomCards = $cards->where('room_id', $room->id);
                        $cardPenalty = $roomCards->sum(fn (GameCard $card) => $card->card_type === 'red' ? 5 : 3);

                        return [
                            'room' => $room,
                            'placement_points' => $placementPoints,
                            'card_penalty' => $cardPenalty,
                            'yellow_cards' => $roomCards->where('card_type', 'yellow')->count(),
                            'red_cards' => $roomCards->where('card_type', 'red')->count(),
                            'total' => $placementPoints - $cardPenalty,
                        ];
                    })
                    ->sortBy(fn ($row) => [-$row['total'], -$row['placement_points'], $row['room']->name])
                    ->values(),
            ];
        });

        return view('dashsports.teacher.student-rankings', [
            'rankings' => $rankings,
            'roomRankings' => $roomRankings,
            'modalities' => Modality::query()->orderBy('name')->get(),
            'categories' => ['Masculino', 'Feminino', 'Misto'],
            'educationLevels' => ['Fundamental II', 'Ensino Médio'],
            'filters' => $request->only(['modality_id', 'category', 'education_level']),
        ]);
    }

    public function storeRoom(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:dashsports_rooms,name'],
            'level' => ['required', 'string', 'max:255', 'in:Fundamental II,Ensino Médio'],
            'description' => ['nullable', 'string'],
        ]);

        $room = Room::create($data);

        ActivityLog::create([
            'teacher_id' => Auth::guard('dashsports_teacher')->id(),
            'action' => 'create_room',
            'subject_type' => Room::class,
            'subject_id' => $room->id,
            'details' => 'Criou a sala '.$room->name,
        ]);

        return back()->with('success', 'Sala cadastrada com sucesso.');
    }

    public function destroyRoom(Room $room)
    {
        DB::transaction(function () use ($room) {
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);

            if ($room->students()->exists()) {
                throw ValidationException::withMessages([
                    'room' => 'A sala '.$room->name.' possui alunos vinculados. Transfira os alunos para a sala correta antes de excluí-la.',
                ]);
            }

            $hasGames = Game::query()->where('room_id', $room->id)
                ->orWhere('home_room_id', $room->id)
                ->orWhere('away_room_id', $room->id)
                ->orWhere('winner_room_id', $room->id)->exists();

            if ($hasGames || TournamentPlacement::where('room_id', $room->id)->exists()
                || GameScoreEvent::where('room_id', $room->id)->exists()
                || GameCard::where('room_id', $room->id)->exists()
                || StudentStat::where('room_id', $room->id)->exists()
                || RoomStat::where('room_id', $room->id)->where(function ($query) {
                    foreach (['matches_played', 'wins', 'draws', 'losses', 'goals_for', 'goals_against', 'points'] as $column) {
                        $query->orWhere($column, '!=', 0);
                    }
                })->exists()) {
                throw ValidationException::withMessages([
                    'room' => 'A sala '.$room->name.' possui partidas ou resultados vinculados. Corrija esses vínculos na área de campeonatos antes de excluí-la.',
                ]);
            }

            $room->modalities()->detach();
            RoomStat::where('room_id', $room->id)->delete();
            $room->delete();

            ActivityLog::create([
                'teacher_id' => Auth::guard('dashsports_teacher')->id(),
                'action' => 'delete_room',
                'subject_type' => Room::class,
                'subject_id' => $room->id,
                'details' => 'Removeu a sala '.$room->name,
            ]);
        });

        return redirect()->route('dashsports.teacher.rooms')->with('success', 'Sala removida com sucesso.');
    }

    protected function predefinedModalities(): array
    {
        return [
            ['name' => 'Futebol de Campo'],
            ['name' => 'Futsal'],
            ['name' => 'Vôlei'],
            ['name' => 'Basquete'],
            ['name' => 'Handebol'],
            ['name' => 'Queimada'],
            ['name' => 'Tênis de Mesa'],
            ['name' => 'Atletismo'],
            ['name' => 'Xadrez'],
            ['name' => 'Damas'],
            ['name' => 'Badminton'],
            ['name' => 'Judô'],
            ['name' => 'Karatê'],
            ['name' => 'Capoeira'],
            ['name' => 'Corrida'],
            ['name' => 'Cabo de Guerra'],
            ['name' => 'Pebolim'],
            ['name' => 'Truco'],
            ['name' => 'Uno'],
            ['name' => 'Voleibol de Praia'],
            ['name' => 'Beach Tennis'],
            ['name' => 'Tênis'],
            ['name' => 'Natação'],
            ['name' => 'Canoagem'],
            ['name' => 'Rúgbi'],
            ['name' => 'Hóquei'],
            ['name' => 'Taekwondo'],
            ['name' => 'Muay Thai'],
            ['name' => 'Boxe'],
            ['name' => 'Luta Livre'],
            ['name' => 'Jiu-Jitsu'],
            ['name' => 'Ginástica'],
            ['name' => 'Voleibol Sentado'],
            ['name' => 'Futebol de Salão'],
            ['name' => 'Polo Aquático'],
            ['name' => 'Tênis de Quadra'],
            ['name' => 'Peteca'],
            ['name' => 'Bola de Gude'],
            ['name' => 'Dominó'],
            ['name' => 'Sinuca'],
            ['name' => 'Jogo de Tabuleiro'],
            ['name' => 'Mímica'],
            ['name' => 'Quebra-Cabeça'],
            ['name' => 'Ciclismo'],
        ];
    }

    protected function roomOptions(): array
    {
        return Room::query()->orderBy('name')->get(['id', 'name', 'level'])->map(fn ($room) => [
            'id' => $room->id,
            'name' => $room->name,
            'level' => $room->level,
        ])->all();
    }

    protected function validRoomIdsForLevel(array $roomIds, string $level): array
    {
        return Room::query()
            ->whereIn('id', $roomIds)
            ->where('level', $level)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected function eligibleStudentsForGameRoom(Game $game, int $roomId)
    {
        return Student::query()
            ->where('room_id', $roomId)
            ->where('is_active', true)
            ->whereHas('modalities', fn ($query) => $query
                ->where('dashsports_modalities.id', $game->modality_id)
                ->where(fn ($query) => $query->where('dashsports_modalities.category', 'Misto')
                    ->orWhereColumn('dashsports_modalities.category', 'dashsports_students.gender')))
            ->orderBy('name')
            ->get();
    }

    protected function recalculateStudentStats(int $modalityId): void
    {
        $modality = Modality::query()->findOrFail($modalityId);
        $scoreField = $modality->scoring_unit === 'goals' ? 'goals' : 'points';
        $studentIds = GameScoreEvent::query()
            ->where('modality_id', $modalityId)
            ->distinct()
            ->pluck('student_id');

        StudentStat::query()
            ->where('modality_id', $modalityId)
            ->whereNotIn('student_id', $studentIds)
            ->delete();

        foreach ($studentIds as $studentId) {
            $student = Student::query()->find($studentId);
            if (! $student) {
                continue;
            }

            $points = GameScoreEvent::query()
                ->where('modality_id', $modalityId)
                ->where('student_id', $studentId)
                ->sum($scoreField);

            $gamesPlayed = GameScoreEvent::query()
                ->where('modality_id', $modalityId)
                ->where('student_id', $studentId)
                ->distinct('game_id')
                ->count('game_id');

            StudentStat::updateOrCreate([
                'student_id' => $student->id,
                'modality_id' => $modalityId,
            ], [
                'room_id' => $student->room_id,
                'games_played' => $gamesPlayed,
                'points' => $points,
                'average' => $gamesPlayed > 0 ? round($points / $gamesPlayed, 2) : 0,
            ]);
        }
    }

    protected function notifyStudentsAboutGame(Game $game, string $action): void
    {
        $game->loadMissing(['modality', 'homeRoom', 'awayRoom']);

        $students = Student::query()
            ->whereIn('room_id', [$game->home_room_id, $game->away_room_id])
            ->whereHas('modalities', fn ($query) => $query->where('dashsports_modalities.id', $game->modality_id))
            ->get();

        foreach ($students as $student) {
            $ownRoom = $student->room_id === $game->home_room_id ? $game->homeRoom : $game->awayRoom;
            $opponent = $student->room_id === $game->home_room_id ? $game->awayRoom : $game->homeRoom;

            [$title, $message] = $this->gameNotificationText($game, $action, $ownRoom?->name, $opponent?->name);

            $notification = AppNotification::create([
                'student_id' => $student->id,
                'type' => 'game_'.$action,
                'title' => $title,
                'message' => $message,
                'data' => [
                    'game_id' => $game->id,
                    'modality' => $game->modality?->name,
                    'room' => $ownRoom?->name,
                    'opponent' => $opponent?->name,
                    'date' => $game->scheduled_at?->format('d/m/Y'),
                    'time' => $game->scheduled_at?->format('H:i'),
                    'location' => $game->location,
                ],
            ]);

            event(new StudentNotificationCreated($notification));
        }
    }

    protected function gameNotificationText(Game $game, string $action, ?string $room, ?string $opponent): array
    {
        $date = $game->scheduled_at?->format('d/m/Y') ?? 'Sem data definida';
        $time = $game->scheduled_at?->format('H:i') ?? 'Sem horário definido';
        $location = $game->location ?: 'Local a definir';

        if ($action === 'canceled') {
            return [
                'A partida foi cancelada.',
                "A partida de {$game->modality?->name} entre {$room} e {$opponent} foi cancelada.",
            ];
        }

        if ($action === 'updated') {
            return [
                "A partida de {$game->modality?->name} foi alterada.",
                "Nova data: {$date}. Novo horário: {$time}. Novo local: {$location}.",
            ];
        }

        return [
            'Nova partida agendada!',
            "Modalidade: {$game->modality?->name}. Sua turma: {$room}. Adversário: {$opponent}. Data: {$date}. Horário: {$time}. Local: {$location}.",
        ];
    }

    protected function recalculateRoomStats(Game $game): void
    {
        if ($game->is_bye || ! $game->home_room_id || ! $game->away_room_id) {
            return;
        }

        foreach ([$game->home_room_id, $game->away_room_id] as $roomId) {
            if (blank($roomId)) {
                continue;
            }

            $room = Room::find($roomId);
            if (! $room) {
                continue;
            }

            $stats = RoomStat::updateOrCreate([
                'room_id' => $room->id,
                'modality_id' => $game->modality_id,
            ], [
                'matches_played' => 0,
                'wins' => 0,
                'draws' => 0,
                'losses' => 0,
                'goals_for' => 0,
                'goals_against' => 0,
                'goal_difference' => 0,
                'points' => 0,
                'win_percentage' => 0,
            ]);

            $relevantGames = Game::query()
                ->where('modality_id', $game->modality_id)
                ->where(function ($query) use ($roomId) {
                    $query->where('home_room_id', $roomId)
                        ->orWhere('away_room_id', $roomId);
                })
                ->whereNotNull('home_score')
                ->whereNotNull('away_score')
                ->whereIn('status', ['played', 'finalized'])
                ->get();

            $matchesPlayed = 0;
            $wins = 0;
            $draws = 0;
            $losses = 0;
            $goalsFor = 0;
            $goalsAgainst = 0;
            $points = 0;

            foreach ($relevantGames as $match) {
                $isHome = $match->home_room_id === $roomId;
                $matchGoalsFor = $isHome ? ($match->home_score ?? 0) : ($match->away_score ?? 0);
                $matchGoalsAgainst = $isHome ? ($match->away_score ?? 0) : ($match->home_score ?? 0);

                if ($matchGoalsFor > $matchGoalsAgainst) {
                    $wins++;
                } elseif ($matchGoalsFor < $matchGoalsAgainst) {
                    $losses++;
                } else {
                    $draws++;
                }

                $matchesPlayed++;
                $goalsFor += $matchGoalsFor;
                $goalsAgainst += $matchGoalsAgainst;
            }

            $stats->matches_played = $matchesPlayed;
            $stats->wins = $wins;
            $stats->draws = $draws;
            $stats->losses = $losses;
            $stats->goals_for = $goalsFor;
            $stats->goals_against = $goalsAgainst;
            $stats->goal_difference = $goalsFor - $goalsAgainst;
            $stats->points = $points;
            $stats->win_percentage = $matchesPlayed > 0 ? round(($wins / $matchesPlayed) * 100, 2) : 0;
            $stats->save();
        }
    }

    protected function validateTournamentGameParticipant(Game $game, array $participant): void
    {
        if (! in_array((int) $participant['room_id'], [(int) $game->home_room_id, (int) $game->away_room_id], true)) {
            throw ValidationException::withMessages([
                'scores' => 'O aluno informado não pertence a um dos times desta partida.',
            ]);
        }

        $isEligible = Student::query()
            ->whereKey($participant['student_id'])
            ->where('room_id', $participant['room_id'])
            ->where('is_active', true)
            ->whereHas('modalities', fn ($query) => $query
                ->where('dashsports_modalities.id', $game->modality_id)
                ->where(fn ($query) => $query->where('dashsports_modalities.category', 'Misto')
                    ->orWhereColumn('dashsports_modalities.category', 'dashsports_students.gender')))
            ->exists();

        if (! $isEligible) {
            throw ValidationException::withMessages([
                'scores' => 'Somente alunos ativos, inscritos na modalidade e vinculados ao time selecionado podem ser registrados.',
            ]);
        }
    }

    protected function advanceTournamentLoser(Game $game, int $loserRoomId): void
    {
        if (! $game->loser_next_game_id || ! $game->loser_next_slot) {
            return;
        }

        $bronzeGame = Game::query()->findOrFail($game->loser_next_game_id);
        $roomColumn = $game->loser_next_slot.'_room_id';
        $currentRoomId = $bronzeGame->{$roomColumn} ? (int) $bronzeGame->{$roomColumn} : null;

        if ($currentRoomId && $currentRoomId !== $loserRoomId) {
            throw ValidationException::withMessages([
                'winner_room_id' => 'O time eliminado não corresponde ao participante já avançado para a disputa de 3º lugar.',
            ]);
        }

        $bronzeGame->{$roomColumn} = $loserRoomId;
        if ($bronzeGame->home_room_id && $bronzeGame->away_room_id) {
            $bronzeGame->status = 'scheduled';
        }
        $bronzeGame->save();
    }

    protected function retractTournamentLoser(Game $game): void
    {
        if (! $game->loser_next_game_id || ! $game->loser_next_slot) {
            return;
        }

        $bronzeGame = Game::query()->findOrFail($game->loser_next_game_id);
        $roomColumn = $game->loser_next_slot.'_room_id';
        $bronzeGame->{$roomColumn} = null;
        $bronzeGame->winner_room_id = null;
        $bronzeGame->home_score = null;
        $bronzeGame->away_score = null;
        $bronzeGame->result = null;
        $bronzeGame->status = $bronzeGame->home_room_id && $bronzeGame->away_room_id ? 'scheduled' : 'pending';
        $bronzeGame->save();
    }

    protected function recalculateTournamentPlacements(Tournament $tournament): void
    {
        $games = Game::query()
            ->where('tournament_id', $tournament->id)
            ->get();
        $final = $games->where('is_third_place', false)->whereNull('next_game_id')->first();
        $thirdPlaceGame = $games->firstWhere('is_third_place', true);
        $complete = $final?->status === 'finalized'
            && (! $thirdPlaceGame || $thirdPlaceGame->status === 'finalized');

        if (! $complete) {
            $tournament->placements()->delete();
            $tournament->update(['status' => 'active']);

            return;
        }

        $participants = $games
            ->where('tournament_round', 1)
            ->where('is_third_place', false)
            ->flatMap(fn (Game $game) => [$game->home_room_id, $game->away_room_id])
            ->filter()
            ->map(fn ($roomId) => (int) $roomId)
            ->unique()
            ->values();

        $placements = $participants->mapWithKeys(fn (int $roomId) => [
            $roomId => ['placement' => null, 'points' => 2],
        ]);
        $finalWinner = (int) $final->winner_room_id;
        $finalLoser = (int) ($finalWinner === (int) $final->home_room_id ? $final->away_room_id : $final->home_room_id);
        $placements[$finalWinner] = ['placement' => 1, 'points' => 10];
        $placements[$finalLoser] = ['placement' => 2, 'points' => 8];

        if ($thirdPlaceGame) {
            $thirdWinner = (int) $thirdPlaceGame->winner_room_id;
            $thirdLoser = (int) ($thirdWinner === (int) $thirdPlaceGame->home_room_id
                ? $thirdPlaceGame->away_room_id
                : $thirdPlaceGame->home_room_id);
            $placements[$thirdWinner] = ['placement' => 3, 'points' => 6];
            $placements[$thirdLoser] = ['placement' => 4, 'points' => 4];
        } else {
            $thirdPlaceRoomId = $participants->diff([$finalWinner, $finalLoser])->first();
            if ($thirdPlaceRoomId) {
                $placements[(int) $thirdPlaceRoomId] = ['placement' => 3, 'points' => 6];
            }
        }

        $tournament->placements()->delete();
        foreach ($placements as $roomId => $placement) {
            TournamentPlacement::create([
                'tournament_id' => $tournament->id,
                'room_id' => $roomId,
                'placement' => $placement['placement'],
                'points' => $placement['points'],
            ]);
        }

        $tournament->update(['status' => 'completed']);
    }

    protected function recalculateTournamentRoomStats(int $modalityId): void
    {
        $roomIds = Modality::query()->findOrFail($modalityId)->rooms()->pluck('dashsports_rooms.id');
        foreach ($roomIds as $roomId) {
            $roomStats = RoomStat::query()->firstOrNew([
                'room_id' => $roomId,
                'modality_id' => $modalityId,
            ]);

            $placementPoints = TournamentPlacement::query()
                ->where('room_id', $roomId)
                ->whereHas('tournament', fn ($query) => $query->where('modality_id', $modalityId))
                ->sum('points');
            $cardPenalty = GameCard::query()
                ->where('room_id', $roomId)
                ->whereHas('game', fn ($query) => $query->where('modality_id', $modalityId)->whereNotNull('tournament_id'))
                ->get()
                ->sum(fn (GameCard $card) => $card->card_type === 'red' ? 5 : 3);

            $roomStats->points = $placementPoints - $cardPenalty;
            $roomStats->save();
        }
    }

    protected function advanceTournamentWinner(Game $game, int $winnerRoomId): void
    {
        if (! $game->next_game_id || ! $game->next_slot) {
            return;
        }

        $nextGame = Game::query()->findOrFail($game->next_game_id);
        $roomColumn = $game->next_slot.'_room_id';
        $currentRoomId = $nextGame->{$roomColumn} ? (int) $nextGame->{$roomColumn} : null;

        if ($currentRoomId && $currentRoomId !== $winnerRoomId) {
            throw ValidationException::withMessages([
                'winner_room_id' => 'O time vencedor não corresponde ao participante já avançado para a próxima rodada.',
            ]);
        }

        $nextGame->{$roomColumn} = $winnerRoomId;
        if ($nextGame->home_room_id && $nextGame->away_room_id) {
            $nextGame->status = 'scheduled';
        }
        $nextGame->save();
    }

    protected function retractTournamentWinner(Game $game, int $winnerRoomId): void
    {
        if (! $game->next_game_id || ! $game->next_slot) {
            return;
        }

        $nextGame = Game::query()->findOrFail($game->next_game_id);
        $roomColumn = $game->next_slot.'_room_id';
        if ((int) $nextGame->{$roomColumn} !== $winnerRoomId) {
            return;
        }

        $nextWinner = $nextGame->winner_room_id ? (int) $nextGame->winner_room_id : null;
        if ($nextWinner) {
            $this->retractTournamentWinner($nextGame, $nextWinner);
        }

        $nextGame->{$roomColumn} = null;
        $nextGame->winner_room_id = null;
        $nextGame->home_score = null;
        $nextGame->away_score = null;
        $nextGame->result = null;
        $nextGame->status = $nextGame->home_room_id && $nextGame->away_room_id ? 'scheduled' : 'pending';
        $nextGame->save();
    }

    protected function bracketRoundName(int $capacity): string
    {
        return match ($capacity) {
            2 => 'Final',
            4 => 'Semifinal',
            8 => 'Quartas de final',
            16 => 'Oitavas de final',
            32 => '16 avos de final',
            default => ($capacity / 2).' avos de final',
        };
    }

    protected function buildRanking(string $level): array
    {
        return Room::query()
            ->where('level', $level)
            ->orderBy('name')
            ->get()
            ->map(function (Room $room) {
                $stats = RoomStat::query()->where('room_id', $room->id)->get();

                return [
                    'room' => $room,
                    'points' => $stats->sum('points'),
                    'wins' => $stats->sum('wins'),
                    'draws' => $stats->sum('draws'),
                    'losses' => $stats->sum('losses'),
                    'goals_for' => $stats->sum('goals_for'),
                    'goals_against' => $stats->sum('goals_against'),
                    'goal_difference' => $stats->sum('goal_difference'),
                    'matches_played' => $stats->sum('matches_played'),
                ];
            })
            ->sortByDesc(fn ($item) => [$item['points'], $item['goal_difference'], $item['wins'], $item['goals_for']])
            ->values()
            ->all();
    }
}
