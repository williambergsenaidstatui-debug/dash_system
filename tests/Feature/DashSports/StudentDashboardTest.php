<?php

namespace Tests\Feature\DashSports;

use App\DashSports\Models\AppNotification;
use App\DashSports\Models\Game;
use App\DashSports\Models\GameCard;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\RoomStat;
use App\DashSports\Models\Student;
use App\DashSports\Models\Tournament;
use App\DashSports\Models\TournamentPlacement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    private Room $room;

    private Room $opponent;

    private Modality $modality;

    protected function setUp(): void
    {
        parent::setUp();
        $this->room = Room::create(['name' => '3º E.M. A', 'level' => 'Ensino Médio']);
        $this->opponent = Room::create(['name' => '2º E.M. B', 'level' => 'Ensino Médio']);
        $this->student = Student::create(['name' => 'Mateus Teste', 'email' => 'dashboard@example.test', 'password' => 'password', 'room_id' => $this->room->id, 'is_active' => true]);
        $this->modality = Modality::create(['name' => 'Basquete 3X3', 'identifier' => 'BAS-STUDENT', 'category' => 'Misto', 'education_level' => 'Ensino Médio']);
        $this->modality->rooms()->sync([$this->room->id, $this->opponent->id]);
        $this->actingAs($this->student, 'dashsports_student');
    }

    private function game(array $attributes = []): Game
    {
        return Game::create(array_merge([
            'modality_id' => $this->modality->id,
            'home_room_id' => $this->room->id,
            'away_room_id' => $this->opponent->id,
            'home_score' => 17,
            'away_score' => 9,
            'status' => 'finalized',
        ], $attributes));
    }

    public function test_dashboard_uses_results_instead_of_stale_statistics_and_reflects_edits_reopens_and_deletes(): void
    {
        RoomStat::create(['room_id' => $this->room->id, 'modality_id' => $this->modality->id, 'points' => 999, 'wins' => 99]);
        $game = $this->game();
        $url = route('dashsports.student.dashboard');
        $this->get($url)->assertOk()->assertViewHas('summary', fn ($row) => $row['points'] === 0 && $row['wins'] === 1 && $row['matches_played'] === 1 && $row['win_percentage'] === 100)
            ->assertViewHas('modalityComparisons', fn ($rows) => $rows->first()['other_win_percentage'] === 0)
            ->assertSee('Os pontos de classificação entram ao encerrar o campeonato.');
        $game->update(['home_score' => 4, 'away_score' => 9]);
        $this->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertViewHas('summary', fn ($row) => $row['wins'] === 0 && $row['losses'] === 1 && $row['win_percentage'] === 0);
        $game->update(['status' => 'scheduled']);
        $this->get($url)->assertViewHas('summary', fn ($row) => $row['matches_played'] === 0 && $row['win_percentage'] === null);
        $game->delete();
        $this->get($url)->assertViewHas('summary', fn ($row) => $row['matches_played'] === 0)
            ->assertViewHas('recentGames', fn ($games) => $games->isEmpty());
    }

    public function test_official_points_use_placements_and_card_penalties_including_negative_totals(): void
    {
        $tournament = Tournament::create(['modality_id' => $this->modality->id, 'status' => 'completed']);
        $game = $this->game(['tournament_id' => $tournament->id]);
        $placement = TournamentPlacement::create(['tournament_id' => $tournament->id, 'room_id' => $this->room->id, 'placement' => 1, 'points' => 10]);
        foreach (['yellow', 'red'] as $type) {
            GameCard::create(['game_id' => $game->id, 'room_id' => $this->room->id, 'student_id' => $this->student->id, 'card_type' => $type]);
        }
        $this->get(route('dashsports.student.dashboard'))->assertOk()
            ->assertViewHas('summary', fn ($row) => $row['points'] === 2 && $row['card_penalty'] === 8 && $row['placement_points'] === 10)
            ->assertViewHas('modalityComparisons', fn ($rows) => $rows->first()['points'] === 2);
        $placement->delete();
        $this->get(route('dashsports.student.dashboard'))->assertViewHas('summary', fn ($row) => $row['points'] === -8);
        $tournament->delete();
        $this->get(route('dashsports.student.dashboard'))->assertViewHas('summary', fn ($row) => $row['points'] === 0);
    }

    public function test_upcoming_games_are_ordered_and_exclude_results_cancellations_and_byes(): void
    {
        $this->game(['scheduled_at' => '2026-12-01 10:00']);
        $this->game(['status' => 'cancelled']);
        $this->game(['is_bye' => true, 'status' => 'finalized']);
        $this->game(['status' => 'finalized', 'away_room_id' => null]);
        $this->game(['status' => 'finalized', 'away_score' => null]);
        $undated = $this->game(['status' => 'pending', 'home_score' => null, 'away_score' => null]);
        $later = $this->game(['status' => 'scheduled', 'scheduled_at' => '2026-12-10 10:00']);
        $sooner = $this->game(['status' => 'scheduled', 'scheduled_at' => '2026-12-05 10:00']);
        $this->get(route('dashsports.student.dashboard'))->assertOk()
            ->assertViewHas('upcomingGames', fn ($games) => $games->modelKeys() === [$sooner->id, $later->id, $undated->id])
            ->assertViewHas('recentGames', fn ($games) => $games->count() === 1)
            ->assertViewHas('summary', fn ($row) => $row['matches_played'] === 1);
    }

    public function test_tiebreak_winners_and_draws_are_counted_and_other_levels_are_excluded(): void
    {
        $foreignRoom = Room::create(['name' => 'Sala de outro nível', 'level' => 'Fundamental II']);
        $this->game(['home_score' => 1, 'away_score' => 1, 'winner_room_id' => $this->room->id]);
        $this->game(['home_room_id' => $this->opponent->id, 'away_room_id' => $this->room->id, 'home_score' => 2, 'away_score' => 2, 'status' => 'played']);
        $this->game(['home_score' => 5, 'away_score' => 5, 'winner_room_id' => $this->opponent->id]);
        $this->get(route('dashsports.student.dashboard'))->assertOk()->assertDontSee($foreignRoom->name)
            ->assertViewHas('summary', fn ($row) => $row['matches_played'] === 3 && $row['wins'] === 1 && $row['draws'] === 1 && $row['losses'] === 1 && $row['win_percentage'] === 33)
            ->assertViewHas('standings', fn ($rows) => $rows->every(fn ($row) => $row['room']->level === 'Ensino Médio'))
            ->assertViewHas('modalityComparisons', fn ($rows) => $rows->first()['other_win_percentage'] === 33);
    }

    public function test_empty_states_do_not_invent_a_rank_or_percentage(): void
    {
        $this->get(route('dashsports.student.dashboard'))->assertOk()
            ->assertViewHas('summary', fn ($row) => $row['position'] === null && $row['win_percentage'] === null)
            ->assertSee('O primeiro apito ainda vem');
        $this->student->update(['room_id' => null]);
        $this->student->unsetRelation('room');
        $this->get(route('dashsports.student.dashboard'))->assertOk()->assertSee('Você ainda não possui uma sala vinculada.')
            ->assertViewHas('standings', fn ($rows) => $rows->isEmpty());
    }

    public function test_notification_badge_counts_unread_items_beyond_the_eight_visible_and_never_leaks_other_students(): void
    {
        for ($i = 0; $i < 12; $i++) {
            AppNotification::create(['student_id' => $this->student->id, 'title' => 'Partida atualizada', 'message' => 'A partida de Basquete 3X3 foi alterada. Confira a nova programação da sua sala.', 'is_read' => $i === 0]);
        }
        $other = Student::create(['name' => 'Outro Aluno', 'email' => 'other-dashboard@example.test', 'password' => 'password']);
        AppNotification::create(['student_id' => $other->id, 'title' => 'Aviso privado de outro aluno', 'message' => 'Privado']);
        $this->get(route('dashsports.student.dashboard'))->assertOk()
            ->assertViewHas('unreadNotifications', 11)
            ->assertViewHas('notifications', fn ($notifications) => $notifications->count() === 8)
            ->assertDontSee('Aviso privado de outro aluno');
    }
}
