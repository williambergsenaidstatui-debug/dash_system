<?php

namespace Tests\Feature\DashSports;

use App\DashSports\Models\Game;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\RoomStat;
use App\DashSports\Models\Student;
use App\DashSports\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherGamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduling_accepts_times_with_and_without_seconds_and_rejects_invalid_values(): void
    {
        $teacher = Teacher::create(['name' => 'Professor', 'email' => 'schedule@example.com', 'password' => 'password123']);
        $modality = Modality::create(['name' => 'Futsal', 'identifier' => 'SCHEDULE', 'category' => 'Misto', 'education_level' => 'Fundamental II']);
        $home = Room::create(['name' => 'Sala A', 'level' => 'Fundamental II']);
        $away = Room::create(['name' => 'Sala B', 'level' => 'Fundamental II']);
        $modality->rooms()->sync([$home->id, $away->id]);
        $this->actingAs($teacher, 'dashsports_teacher');

        foreach (['10:30', '10:30:00'] as $time) {
            $this->post(route('dashsports.teacher.games.store'), [
                'modality_id' => $modality->id,
                'home_room_id' => $home->id,
                'away_room_id' => $away->id,
                'status' => 'scheduled',
                'scheduled_date' => '2026-12-03',
                'scheduled_time' => $time,
            ])->assertSessionHasNoErrors();

            $game = Game::latest('id')->firstOrFail();
            $this->assertSame('2026-12-03 10:30:00', $game->scheduled_at->format('Y-m-d H:i:s'));

            $this->put(route('dashsports.teacher.games.update', $game), [
                'status' => 'scheduled',
                'scheduled_date' => '2026-12-04',
                'scheduled_time' => $time,
            ])->assertSessionHasNoErrors();
            $this->assertSame('2026-12-04 10:30:00', $game->fresh()->scheduled_at->format('Y-m-d H:i:s'));
        }

        foreach (['25:30', '10:60:00', '10:30:99'] as $time) {
            $this->put(route('dashsports.teacher.games.update', $game), [
                'status' => 'scheduled',
                'scheduled_date' => '2026-12-04',
                'scheduled_time' => $time,
            ])->assertSessionHasErrors('scheduled_time');
        }
    }

    public function test_game_result_updates_room_statistics(): void
    {
        $teacher = Teacher::create([
            'name' => 'Professora Teste',
            'email' => 'professora2@example.com',
            'password' => 'password123',
        ]);

        $modality = Modality::create(['name' => 'Futsal', 'identifier' => 'MOD-1', 'category' => 'Misto', 'education_level' => 'Fundamental II']);
        $homeRoom = Room::create(['name' => 'Teste A', 'level' => 'Fundamental II']);
        $awayRoom = Room::create(['name' => 'Teste B', 'level' => 'Fundamental II']);
        $modality->rooms()->sync([$homeRoom->id, $awayRoom->id]);

        $this->actingAs($teacher, 'dashsports_teacher');

        $response = $this->post(route('dashsports.teacher.games.store'), [
            'modality_id' => $modality->id,
            'home_room_id' => $homeRoom->id,
            'away_room_id' => $awayRoom->id,
            'category' => 'Misto',
            'education_level' => 'Fundamental II',
            'scheduled_date' => '2026-07-01',
            'scheduled_time' => '18:00',
            'location' => 'Quadra 1',
            'status' => 'scheduled',
        ]);

        $response->assertRedirect();

        $game = Game::first();

        $this->put(route('dashsports.teacher.games.update', $game), [
            'status' => 'finalized',
            'home_score' => 3,
            'away_score' => 1,
        ]);

        $homeStats = RoomStat::where('room_id', $homeRoom->id)->first();
        $awayStats = RoomStat::where('room_id', $awayRoom->id)->first();

        $this->assertNotNull($homeStats);
        $this->assertEquals(0, $homeStats->points);
        $this->assertEquals(0, $awayStats->points);
        $this->assertEquals(1, $homeStats->wins);
        $this->assertEquals(1, $awayStats->losses);
    }

    public function test_game_cannot_be_created_with_room_outside_modality(): void
    {
        $teacher = Teacher::create([
            'name' => 'Professora Teste',
            'email' => 'professora4@example.com',
            'password' => 'password123',
        ]);

        $modality = Modality::create(['name' => 'Handebol', 'identifier' => 'MOD-2', 'category' => 'Misto', 'education_level' => 'Fundamental II']);
        $homeRoom = Room::create(['name' => 'Teste C', 'level' => 'Fundamental II']);
        $awayRoom = Room::create(['name' => 'Teste D', 'level' => 'Fundamental II']);
        $outsideRoom = Room::create(['name' => 'Teste E', 'level' => 'Fundamental II']);
        $modality->rooms()->sync([$homeRoom->id, $awayRoom->id]);

        $this->actingAs($teacher, 'dashsports_teacher');

        $response = $this->post(route('dashsports.teacher.games.store'), [
            'modality_id' => $modality->id,
            'home_room_id' => $homeRoom->id,
            'away_room_id' => $outsideRoom->id,
            'status' => 'scheduled',
        ]);

        $response->assertSessionHasErrors('home_room_id');
        $this->assertDatabaseMissing('dashsports_games', [
            'modality_id' => $modality->id,
            'away_room_id' => $outsideRoom->id,
        ]);
    }

    public function test_score_student_lookup_returns_only_active_students_from_selected_room_and_modality(): void
    {
        $teacher = Teacher::create([
            'name' => 'Professora Teste',
            'email' => 'professora5@example.com',
            'password' => 'password123',
        ]);

        $modality = Modality::create(['name' => 'Futsal Sub 15', 'identifier' => 'MOD-3', 'category' => 'Misto', 'education_level' => 'Fundamental II']);
        $homeRoom = Room::create(['name' => '3A Teste', 'level' => 'Fundamental II']);
        $awayRoom = Room::create(['name' => '2B Teste', 'level' => 'Fundamental II']);
        $modality->rooms()->sync([$homeRoom->id, $awayRoom->id]);

        $eligible = Student::create(['name' => 'João Pedro', 'email' => 'joao@example.com', 'password' => 'password123', 'room_id' => $homeRoom->id]);
        $inactive = Student::create(['name' => 'Aluno Inativo', 'email' => 'inativo@example.com', 'password' => 'password123', 'room_id' => $homeRoom->id, 'is_active' => false]);
        $otherRoom = Student::create(['name' => 'Lucas Henrique', 'email' => 'lucas@example.com', 'password' => 'password123', 'room_id' => $awayRoom->id]);
        $notInModality = Student::create(['name' => 'Sem Modalidade', 'email' => 'sem@example.com', 'password' => 'password123', 'room_id' => $homeRoom->id]);

        $eligible->modalities()->sync([$modality->id]);
        $inactive->modalities()->sync([$modality->id]);
        $otherRoom->modalities()->sync([$modality->id]);

        $game = Game::create([
            'modality_id' => $modality->id,
            'home_room_id' => $homeRoom->id,
            'away_room_id' => $awayRoom->id,
            'status' => 'scheduled',
        ]);

        $this->actingAs($teacher, 'dashsports_teacher');

        $response = $this->getJson(route('dashsports.teacher.games.scores.students', [$game, $homeRoom]));

        $response->assertOk()
            ->assertJsonPath('students.0.name', 'João Pedro')
            ->assertJsonMissing(['name' => 'Aluno Inativo'])
            ->assertJsonMissing(['name' => 'Lucas Henrique'])
            ->assertJsonMissing(['name' => 'Sem Modalidade']);
    }
}
