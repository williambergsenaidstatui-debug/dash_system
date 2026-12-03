<?php

namespace Tests\Feature\DashSports;

use App\DashSports\Models\Game;
use App\DashSports\Models\GameCard;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\Student;
use App\DashSports\Models\Teacher;
use App\DashSports\Models\Tournament;
use App\DashSports\Models\TournamentPlacement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherPointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_points_are_private_and_empty_state_renders(): void
    {
        $this->get(route('dashsports.teacher.points'))->assertRedirect(route('dashsports.teacher.login'));
        $this->loginTeacher();
        $this->get(route('dashsports.teacher.points'))->assertOk()->assertSee('Como a classificação funciona');
        $this->getJson(route('dashsports.teacher.points', ['modality_id' => 999999]))->assertUnprocessable();
    }

    public function test_points_explain_cards_pending_awards_filters_and_ties(): void
    {
        $this->loginTeacher();
        Room::query()->delete();
        $a = Room::create(['name' => 'Turma A', 'level' => 'Ensino Médio']);
        $b = Room::create(['name' => 'Turma B', 'level' => 'Ensino Médio']);
        $modality = Modality::create(['name' => 'Basquete', 'identifier' => 'POINTS', 'category' => 'Misto', 'education_level' => 'Ensino Médio']);
        $other = Modality::create(['name' => 'Vôlei', 'identifier' => 'OTHER-POINTS', 'category' => 'Misto', 'education_level' => 'Ensino Médio']);
        $student = Student::create(['name' => 'Aluno do cartão', 'email' => 'card@example.test', 'password' => 'password', 'room_id' => $b->id]);
        $tournament = Tournament::create(['modality_id' => $modality->id, 'status' => 'active']);
        $game = Game::create(['modality_id' => $modality->id, 'tournament_id' => $tournament->id, 'home_room_id' => $a->id,
            'away_room_id' => $b->id, 'status' => 'finalized', 'home_score' => 1, 'away_score' => 3, 'round_name' => 'Final']);
        Game::create(['modality_id' => $modality->id, 'tournament_id' => $tournament->id, 'is_third_place' => true, 'status' => 'scheduled']);
        GameCard::create(['game_id' => $game->id, 'room_id' => $b->id, 'student_id' => $student->id, 'card_type' => 'yellow', 'minute' => 5, 'description' => 'Reclamação registrada']);
        $url = route('dashsports.teacher.points');
        $this->get($url)->assertOk()->assertSee('Aluno do cartão')->assertSee('Reclamação registrada')->assertSee('Minuto 5')
            ->assertSee('0 pts por colocação − 3 pts em cartões = -3 pts')
            ->assertSee('À frente de Turma B pela pontuação total: 0 contra -3.')
            ->assertSee('Disputa de 3º lugar ainda não finalizada')
            ->assertViewHas('rankings', fn ($rankings) => $rankings['Ensino Médio']->first()['room']->id === $a->id);

        $tournament->update(['status' => 'completed']);
        TournamentPlacement::create(['tournament_id' => $tournament->id, 'room_id' => $a->id, 'placement' => 2, 'points' => 8]);
        TournamentPlacement::create(['tournament_id' => $tournament->id, 'room_id' => $b->id, 'placement' => 1, 'points' => 10]);
        $this->get($url)->assertOk()->assertSee('10 pts por colocação − 3 pts em cartões = 7 pts')
            ->assertDontSee('Pontuação de colocação pendente')->assertSee('À frente de Turma B pela pontuação total: 8 contra 7.');
        $this->get(route('dashsports.teacher.points', ['modality_id' => $other->id]))->assertOk()
            ->assertDontSee('Aluno do cartão')->assertDontSee('Reclamação registrada');

        // Equal total points use the match score differential as the first tiebreaker.
        TournamentPlacement::where('room_id', $a->id)->update(['points' => 7]);
        $this->get($url)->assertSee('À frente de Turma A pelo desempate em saldo: 2 contra -2.');
        $game->update(['home_score' => 3]);
        $this->get($url)->assertSee('compartilham a mesma posição')
            ->assertViewHas('rankings', fn ($rankings) => $rankings['Ensino Médio']->whereIn('room.id', [$a->id, $b->id])->pluck('position')->unique()->count() === 1);
        $this->get(route('dashsports.teacher.dashboard'))->assertOk()->assertSee('Entender pontos e classificação');
    }

    private function loginTeacher(): void
    {
        $teacher = Teacher::create(['name' => 'Professor', 'email' => 'points@example.test', 'password' => 'password']);
        $this->actingAs($teacher, 'dashsports_teacher');
    }
}
