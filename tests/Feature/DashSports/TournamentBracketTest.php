<?php

namespace Tests\Feature\DashSports;

use App\DashSports\Models\Game;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\Student;
use App\DashSports\Models\Teacher;
use App\DashSports\Models\TournamentPlacement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentBracketTest extends TestCase
{
    use RefreshDatabase;

    public function test_tournament_bracket_is_built_from_registered_teams_and_unpaired_teams_get_byes(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(6);
        $rooms = $modality->rooms()->orderBy('name')->get();

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                    ['home_room_id' => $rooms[2]->id, 'away_room_id' => $rooms[3]->id],
                ],
            ])
            ->assertRedirect(route('dashsports.teacher.games'));

        $games = Game::query()->whereNotNull('tournament_id')->orderBy('tournament_round')->orderBy('match_number')->get();

        $this->assertCount(8, $games);
        $this->assertSame('Quartas de final', $games[0]->round_name);
        $this->assertSame('Semifinal', $games[4]->round_name);
        $this->assertSame('Final', $games[6]->round_name);
        $this->assertTrue($games[7]->is_third_place);
        $this->assertSame('Disputa de 3º lugar', $games[7]->round_name);
        $this->assertSame(2, $games->where('is_bye', true)->count());
        $this->assertSame('bye', $games->firstWhere('is_bye', true)->status);
        $this->assertNull($games[4]->home_room_id);
        $this->assertNotNull($games[5]->home_room_id);
        $this->assertNotNull($games[5]->away_room_id);

        $this->get(route('dashsports.teacher.games'))
            ->assertOk()
            ->assertSee('Quartas de final')
            ->assertSee('Avanço automático');
    }

    public function test_tied_knockout_match_requires_a_winner_and_advances_it_to_the_next_round(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(3);
        $rooms = $modality->rooms()->orderBy('name')->get();

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                ],
            ])
            ->assertRedirect(route('dashsports.teacher.games'));

        $semiFinal = Game::query()->where('tournament_round', 1)->where('is_bye', false)->firstOrFail();
        $final = Game::query()->where('tournament_round', 2)->firstOrFail();

        $this->put(route('dashsports.teacher.games.update', $semiFinal), [
            'status' => 'finalized',
            'home_score' => 1,
            'away_score' => 1,
        ])->assertSessionHasErrors('winner_room_id');

        $this->put(route('dashsports.teacher.games.update', $semiFinal), [
            'status' => 'finalized',
            'home_score' => 1,
            'away_score' => 1,
            'winner_room_id' => $semiFinal->home_room_id,
        ])->assertRedirect();

        $this->assertDatabaseHas('dashsports_games', [
            'id' => $final->id,
            'home_room_id' => $semiFinal->home_room_id,
            'away_room_id' => $rooms[2]->id,
            'status' => 'scheduled',
        ]);
    }

    public function test_student_points_update_the_scoreboard_and_finalizing_saves_the_result(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(2);
        $modality->update(['scoring_unit' => 'points']);
        $rooms = $modality->rooms()->orderBy('name')->get();
        $students = $rooms->map(function (Room $room, int $index) use ($modality) {
            $student = Student::create([
                'name' => 'Pontuador '.$index,
                'email' => "pontuador{$index}@example.com",
                'password' => 'password123',
                'room_id' => $room->id,
                'gender' => 'Masculino',
            ]);
            $student->modalities()->sync([$modality->id]);

            return $student;
        });

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                ],
            ])->assertRedirect();

        $final = Game::query()->where('tournament_round', 1)->where('is_bye', false)->firstOrFail();
        $this->put(route('dashsports.teacher.games.update', $final), [
            'status' => 'finalized',
            'home_score' => 0,
            'away_score' => 0,
            'scores_present' => 1,
            'scores' => [
                ['room_id' => $rooms[0]->id, 'student_id' => $students[0]->id, 'points' => 4, 'goals' => 0],
                ['room_id' => $rooms[1]->id, 'student_id' => $students[1]->id, 'points' => 2, 'goals' => 0],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('dashsports_games', [
            'id' => $final->id,
            'home_score' => 4,
            'away_score' => 2,
            'status' => 'finalized',
            'winner_room_id' => $rooms[0]->id,
        ]);
        $this->assertDatabaseHas('dashsports_game_score_events', [
            'game_id' => $final->id,
            'student_id' => $students[0]->id,
            'points' => 4,
        ]);
        $this->get(route('dashsports.teacher.games'))
            ->assertOk()
            ->assertSee('Maiores pontuadores')
            ->assertSee('Pontuador 0');
    }

    public function test_tournament_game_progress_can_be_saved_reopened_and_updated_without_finalizing(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(2);
        $modality->update(['scoring_unit' => 'goals']);
        $rooms = $modality->rooms()->orderBy('name')->get();
        $student = Student::create([
            'name' => 'Jogador em andamento',
            'email' => 'jogador-andamento@example.com',
            'password' => 'password123',
            'room_id' => $rooms[0]->id,
            'gender' => 'Masculino',
        ]);
        $student->modalities()->sync([$modality->id]);
        $cardedStudent = Student::create([
            'name' => 'Jogador advertido',
            'email' => 'jogador-advertido@example.com',
            'password' => 'password123',
            'room_id' => $rooms[1]->id,
            'gender' => 'Masculino',
        ]);
        $cardedStudent->modalities()->sync([$modality->id]);

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                ],
            ])->assertRedirect();

        $game = Game::query()->where('tournament_round', 1)->where('is_bye', false)->firstOrFail();
        $this->put(route('dashsports.teacher.games.update', $game), [
            'status' => 'scheduled',
        ])->assertSessionHasErrors(['scheduled_date', 'scheduled_time']);

        $this->put(route('dashsports.teacher.games.update', $game), [
            'status' => 'scheduled',
            'scheduled_date' => '2026-11-17',
            'scheduled_time' => '10:30',
            'location' => 'Quadra coberta',
        ])->assertRedirect();
        $this->get(route('dashsports.teacher.games'))
            ->assertOk()
            ->assertSee('Agendada')
            ->assertSee('17/11/2026')
            ->assertSee('10:30');

        $progress = [
            'status' => 'in_progress',
            'scheduled_date' => '2026-11-17',
            'scheduled_time' => '10:30',
            'location' => 'Quadra coberta',
            'scores_present' => 1,
            'scores' => [
                ['room_id' => $rooms[0]->id, 'student_id' => $student->id, 'goals' => 1, 'points' => 0, 'minute' => '12min'],
            ],
            'cards_present' => 1,
            'cards' => [
                ['room_id' => $rooms[1]->id, 'student_id' => $cardedStudent->id, 'card_type' => 'yellow', 'minute' => '15min'],
            ],
        ];

        $this->put(route('dashsports.teacher.games.update', $game), $progress)->assertRedirect();
        $this->assertDatabaseHas('dashsports_games', [
            'id' => $game->id,
            'status' => 'in_progress',
            'scheduled_date' => '2026-11-17 00:00:00',
            'scheduled_time' => '10:30',
            'location' => 'Quadra coberta',
            'home_score' => 1,
            'away_score' => 0,
            'winner_room_id' => null,
        ]);
        $this->assertDatabaseHas('dashsports_game_score_events', [
            'game_id' => $game->id,
            'student_id' => $student->id,
            'minute' => '12min',
        ]);
        $this->assertDatabaseHas('dashsports_game_cards', [
            'game_id' => $game->id,
            'card_type' => 'yellow',
            'minute' => '15min',
        ]);

        $this->get(route('dashsports.teacher.games'))
            ->assertOk()
            ->assertSee('Em andamento')
            ->assertSee('Quadra coberta')
            ->assertSee('12min');

        $progress['location'] = 'Quadra externa';
        $this->put(route('dashsports.teacher.games.update', $game), $progress)->assertRedirect();
        $this->assertDatabaseHas('dashsports_games', [
            'id' => $game->id,
            'status' => 'in_progress',
            'location' => 'Quadra externa',
            'winner_room_id' => null,
        ]);
        $this->assertDatabaseHas('dashsports_game_score_events', ['game_id' => $game->id, 'student_id' => $student->id, 'goals' => 1]);
        $this->assertDatabaseHas('dashsports_game_cards', ['game_id' => $game->id, 'card_type' => 'yellow']);
    }

    public function test_student_rankings_show_modality_score_type_and_room_points_after_card_deductions(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(2);
        $modality->update(['scoring_unit' => 'goals']);
        $rooms = $modality->rooms()->orderBy('name')->get();
        $students = $rooms->map(function (Room $room, int $index) use ($modality) {
            $student = Student::create([
                'name' => 'Artilheiro '.$index,
                'email' => "artilheiro{$index}@example.com",
                'password' => 'password123',
                'room_id' => $room->id,
                'gender' => 'Masculino',
            ]);
            $student->modalities()->sync([$modality->id]);

            return $student;
        });

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                ],
            ])->assertRedirect();

        $final = Game::query()->where('tournament_round', 1)->where('is_bye', false)->firstOrFail();
        $this->put(route('dashsports.teacher.games.update', $final), [
            'status' => 'finalized',
            'home_score' => 0,
            'away_score' => 0,
            'scores_present' => 1,
            'scores' => [
                ['room_id' => $rooms[0]->id, 'student_id' => $students[0]->id, 'goals' => 3, 'points' => 0],
                ['room_id' => $rooms[1]->id, 'student_id' => $students[1]->id, 'goals' => 1, 'points' => 0],
            ],
            'cards_present' => 1,
            'cards' => [
                ['room_id' => $rooms[1]->id, 'student_id' => $students[1]->id, 'card_type' => 'yellow'],
                ['room_id' => $rooms[1]->id, 'student_id' => $students[1]->id, 'card_type' => 'red'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('dashsports_student_stats', [
            'student_id' => $students[0]->id,
            'modality_id' => $modality->id,
            'points' => 3,
        ]);
        $this->get(route('dashsports.teacher.student-rankings', ['modality_id' => $modality->id]))
            ->assertOk()
            ->assertSee('Pontuação individual por modalidade')
            ->assertSee('Gols')
            ->assertSee('Artilheiro 0')
            ->assertSee('Pontuação das salas nos campeonatos')
            ->assertSee('Pontos por colocação')
            ->assertSee('Cartões amarelos')
            ->assertSee('−8')
            ->assertSee('0</strong>', false);
    }

    public function test_duplicate_teams_cannot_be_selected_for_multiple_first_round_matches(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(6);
        $rooms = $modality->rooms()->orderBy('name')->get();

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                    ['home_room_id' => $rooms[1]->id, 'away_room_id' => $rooms[2]->id],
                ],
            ])
            ->assertSessionHasErrors('matches');

        $this->assertDatabaseCount('dashsports_tournaments', 0);
    }

    public function test_teacher_can_delete_a_match_before_later_rounds_are_disputed(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(3);
        $rooms = $modality->rooms()->orderBy('name')->get();
        $student = Student::create([
            'name' => 'Aluno da partida',
            'email' => 'aluno-partida@example.com',
            'password' => 'password123',
            'room_id' => $rooms[0]->id,
            'gender' => 'Masculino',
        ]);
        $student->modalities()->sync([$modality->id]);

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                ],
            ])->assertRedirect();

        $semiFinal = Game::query()->where('tournament_round', 1)->where('is_bye', false)->firstOrFail();
        $final = Game::query()->where('tournament_round', 2)->firstOrFail();
        $this->put(route('dashsports.teacher.games.update', $semiFinal), [
            'status' => 'finalized',
            'home_score' => 3,
            'away_score' => 0,
            'scores_present' => 1,
            'scores' => [
                ['room_id' => $rooms[0]->id, 'student_id' => $student->id, 'goals' => 0, 'points' => 3],
            ],
        ])->assertRedirect();

        $this->delete(route('dashsports.teacher.tournaments.games.destroy', $semiFinal))
            ->assertRedirect(route('dashsports.teacher.games'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('dashsports_games', ['id' => $semiFinal->id]);
        $this->assertDatabaseMissing('dashsports_game_score_events', ['game_id' => $semiFinal->id]);
        $this->assertDatabaseHas('dashsports_games', [
            'id' => $final->id,
            'home_room_id' => null,
            'away_room_id' => $rooms[2]->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('dashsports_student_stats', [
            'student_id' => $student->id,
            'modality_id' => $modality->id,
        ]);
    }

    public function test_match_deletion_is_blocked_after_a_later_round_has_been_played(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(3);
        $rooms = $modality->rooms()->orderBy('name')->get();

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                ],
            ])->assertRedirect();

        $semiFinal = Game::query()->where('tournament_round', 1)->where('is_bye', false)->firstOrFail();
        $final = Game::query()->where('tournament_round', 2)->firstOrFail();
        $this->put(route('dashsports.teacher.games.update', $semiFinal), [
            'status' => 'finalized',
            'home_score' => 1,
            'away_score' => 0,
        ])->assertRedirect();
        $this->put(route('dashsports.teacher.games.update', $final), [
            'status' => 'finalized',
            'home_score' => 1,
            'away_score' => 0,
        ])->assertRedirect();

        $this->delete(route('dashsports.teacher.tournaments.games.destroy', $semiFinal))
            ->assertRedirect(route('dashsports.teacher.games'))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('dashsports_games', [
            'id' => $semiFinal->id,
            'status' => 'finalized',
        ]);
    }

    public function test_teacher_can_delete_tournament_and_its_games(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(2);
        $rooms = $modality->rooms()->orderBy('name')->get();

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                ],
            ])->assertRedirect();

        $game = Game::query()->firstOrFail();
        $tournamentId = $game->tournament_id;
        $this->put(route('dashsports.teacher.games.update', $game), [
            'status' => 'finalized',
            'home_score' => 2,
            'away_score' => 0,
        ])->assertRedirect();

        $this->delete(route('dashsports.teacher.tournaments.destroy', $tournamentId))
            ->assertRedirect(route('dashsports.teacher.games'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('dashsports_tournaments', ['id' => $tournamentId]);
        $this->assertDatabaseMissing('dashsports_games', ['tournament_id' => $tournamentId]);
        $this->assertDatabaseMissing('dashsports_tournament_placements', ['tournament_id' => $tournamentId]);
        $this->assertDatabaseHas('dashsports_room_stats', [
            'room_id' => $rooms[0]->id,
            'modality_id' => $modality->id,
            'points' => 0,
        ]);
    }

    public function test_stage_names_follow_the_number_of_registered_teams(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(17);
        $rooms = $modality->rooms()->orderBy('name')->get();

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                ],
            ])
            ->assertRedirect(route('dashsports.teacher.games'));

        $roundNames = Game::query()
            ->whereNotNull('tournament_id')
            ->orderBy('tournament_round')
            ->get()
            ->groupBy('tournament_round')
            ->map(fn ($games) => $games->first()->round_name)
            ->values()
            ->all();

        $this->assertSame([
            '16 avos de final',
            'Oitavas de final',
            'Quartas de final',
            'Semifinal',
            'Final',
        ], $roundNames);
    }

    public function test_final_and_bronze_match_award_placement_points_and_cards_reduce_room_points(): void
    {
        $teacher = $this->createTeacher();
        $modality = $this->createModalityWithTeams(4);
        $rooms = $modality->rooms()->orderBy('name')->get();
        $students = $rooms->map(function (Room $room, int $index) use ($modality) {
            $student = Student::create([
                'name' => 'Jogador '.$index,
                'email' => "jogador{$index}@example.com",
                'password' => 'password123',
                'room_id' => $room->id,
                'gender' => 'Masculino',
            ]);
            $student->modalities()->sync([$modality->id]);

            return $student;
        });

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.tournaments.store'), [
                'modality_id' => $modality->id,
                'matches' => [
                    ['home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id],
                    ['home_room_id' => $rooms[2]->id, 'away_room_id' => $rooms[3]->id],
                ],
            ])->assertRedirect();

        $semiFinals = Game::query()->where('tournament_round', 1)->orderBy('match_number')->get();
        $this->put(route('dashsports.teacher.games.update', $semiFinals[0]), [
            'status' => 'finalized',
            'home_score' => 0,
            'away_score' => 0,
            'scores_present' => 1,
            'scores' => [
                ['room_id' => $rooms[0]->id, 'student_id' => $students[0]->id, 'goals' => 2, 'points' => 0],
            ],
            'cards_present' => 1,
            'cards' => [
                ['room_id' => $rooms[1]->id, 'student_id' => $students[1]->id, 'card_type' => 'red'],
            ],
        ])->assertRedirect();
        $this->assertDatabaseHas('dashsports_games', [
            'id' => $semiFinals[0]->id,
            'home_score' => 2,
            'away_score' => 0,
            'status' => 'finalized',
        ]);
        $this->put(route('dashsports.teacher.games.update', $semiFinals[1]), [
            'status' => 'finalized',
            'home_score' => 0,
            'away_score' => 1,
            'cards_present' => 1,
            'cards' => [
                ['room_id' => $rooms[2]->id, 'student_id' => $students[2]->id, 'card_type' => 'yellow'],
            ],
        ])->assertRedirect();

        $final = Game::query()->where('tournament_round', 2)->where('is_third_place', false)->firstOrFail();
        $bronze = Game::query()->where('is_third_place', true)->firstOrFail();
        $this->assertSame((int) $rooms[1]->id, (int) $bronze->home_room_id);
        $this->assertSame((int) $rooms[2]->id, (int) $bronze->away_room_id);

        $this->put(route('dashsports.teacher.games.update', $final), [
            'status' => 'finalized',
            'home_score' => 1,
            'away_score' => 0,
        ])->assertRedirect();
        $this->put(route('dashsports.teacher.games.update', $bronze), [
            'status' => 'finalized',
            'home_score' => 2,
            'away_score' => 1,
        ])->assertRedirect();

        $placements = TournamentPlacement::query()->get()->keyBy('room_id');
        $this->assertSame(10, $placements[$rooms[0]->id]->points);
        $this->assertSame(8, $placements[$rooms[3]->id]->points);
        $this->assertSame(6, $placements[$rooms[1]->id]->points);
        $this->assertSame(4, $placements[$rooms[2]->id]->points);
        $this->assertSame(1, $placements[$rooms[0]->id]->placement);
        $this->assertSame(2, $placements[$rooms[3]->id]->placement);
        $this->assertSame(3, $placements[$rooms[1]->id]->placement);
        $this->assertSame(4, $placements[$rooms[2]->id]->placement);
        $this->assertDatabaseHas('dashsports_room_stats', ['room_id' => $rooms[1]->id, 'modality_id' => $modality->id, 'points' => 1]);
        $this->assertDatabaseHas('dashsports_room_stats', ['room_id' => $rooms[2]->id, 'modality_id' => $modality->id, 'points' => 1]);
        $this->assertDatabaseHas('dashsports_game_score_events', ['game_id' => $semiFinals[0]->id, 'student_id' => $students[0]->id, 'goals' => 2, 'points' => 0]);
    }

    public function test_teacher_can_create_student_with_gender_eligible_modalities_and_generated_credentials(): void
    {
        $teacher = $this->createTeacher();
        $room = Room::create(['name' => 'Sala Alunos', 'level' => 'Fundamental II']);
        $male = Modality::create(['name' => 'Futsal Masculino', 'identifier' => 'MOD-M', 'category' => 'Masculino', 'education_level' => 'Fundamental II']);
        $female = Modality::create(['name' => 'Vôlei Feminino', 'identifier' => 'MOD-F', 'category' => 'Feminino', 'education_level' => 'Fundamental II']);
        $mixed = Modality::create(['name' => 'Xadrez Misto', 'identifier' => 'MOD-X', 'category' => 'Misto', 'education_level' => 'Fundamental II']);
        $male->rooms()->sync([$room->id]);
        $female->rooms()->sync([$room->id]);
        $mixed->rooms()->sync([$room->id]);

        $this->actingAs($teacher, 'dashsports_teacher')
            ->post(route('dashsports.teacher.participants.store'), [
                'name' => 'Aluna Cadastrada',
                'room_id' => $room->id,
                'gender' => 'Feminino',
                'modality_ids' => [$female->id, $mixed->id],
            ])
            ->assertRedirect(route('dashsports.teacher.participants', ['room_id' => $room->id]))
            ->assertSessionHas('new_student_credentials');

        $student = Student::where('name', 'Aluna Cadastrada')->firstOrFail();
        $this->assertSame('Feminino', $student->gender);
        $this->assertSame('alunasalaalunos@gmail.com', $student->email);
        $this->assertTrue($student->modalities->contains('id', $female->id));
        $this->assertTrue($student->modalities->contains('id', $mixed->id));
        $this->assertFalse($student->modalities->contains('id', $male->id));

        $this->post(route('dashsports.teacher.participants.store'), [
            'name' => 'Inscrição Inválida',
            'room_id' => $room->id,
            'gender' => 'Feminino',
            'modality_ids' => [$male->id],
        ])->assertSessionHasErrors('modality_ids');
    }

    public function test_student_emails_use_name_and_normalized_room_with_collision_fallbacks(): void
    {
        $teacher = $this->createTeacher();
        $room = Room::create(['name' => '3ºE.M', 'level' => 'Fundamental II']);
        $modality = Modality::create([
            'name' => 'Xadrez Misto',
            'identifier' => 'MOD-X-EMAIL',
            'category' => 'Misto',
            'education_level' => 'Fundamental II',
        ]);
        $modality->rooms()->sync([$room->id]);

        foreach ([
            ['name' => 'Guilherme Souza', 'email' => 'guilherme3em@gmail.com'],
            ['name' => 'Guilherme Silva', 'email' => 'guilhermesilva3em@gmail.com'],
            ['name' => 'Guilherme Silva', 'email' => 'guilhermesilva3em1@gmail.com'],
        ] as $studentData) {
            $this->actingAs($teacher, 'dashsports_teacher')
                ->post(route('dashsports.teacher.participants.store'), [
                    'name' => $studentData['name'],
                    'room_id' => $room->id,
                    'gender' => 'Masculino',
                    'modality_ids' => [$modality->id],
                ])
                ->assertRedirect(route('dashsports.teacher.participants', ['room_id' => $room->id]));

            $this->assertDatabaseHas('dashsports_students', [
                'name' => $studentData['name'],
                'email' => $studentData['email'],
                'room_id' => $room->id,
            ]);
        }
    }

    public function test_public_student_registration_is_removed(): void
    {
        $this->get('/aluno/cadastro')->assertNotFound();
        $this->assertFalse(app('router')->has('student.register'));
    }

    private function createTeacher(): Teacher
    {
        return Teacher::create([
            'name' => 'Professor Teste',
            'email' => 'professor-tournament@example.com',
            'password' => 'password123',
        ]);
    }

    private function createModalityWithTeams(int $teamCount): Modality
    {
        $modality = Modality::create([
            'name' => 'Futsal',
            'identifier' => 'MOD-'.$teamCount,
            'category' => 'Misto',
            'education_level' => 'Fundamental II',
            'scoring_unit' => 'goals',
        ]);

        $roomIds = [];
        for ($index = 1; $index <= $teamCount; $index++) {
            $room = Room::create([
                'name' => sprintf('Time %02d', $index),
                'level' => 'Fundamental II',
            ]);
            $roomIds[] = $room->id;
        }

        $modality->rooms()->sync($roomIds);

        return $modality;
    }
}
