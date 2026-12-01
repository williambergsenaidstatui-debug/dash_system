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

class RoomDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_delete_an_unused_room_and_its_modality_links(): void
    {
        $teacher = Teacher::create(['name' => 'Professor', 'email' => 'rooms@example.test', 'password' => 'password']);
        $room = Room::create(['name' => 'Sala por engano', 'level' => 'Ensino Médio']);
        $modality = Modality::create(['name' => 'Basquete', 'identifier' => 'ROOM-TEST', 'category' => 'Misto']);
        $modality->rooms()->attach($room);
        RoomStat::create(['room_id' => $room->id, 'modality_id' => $modality->id]);
        $this->actingAs($teacher, 'dashsports_teacher');
        $this->get(route('dashsports.teacher.rooms'))->assertOk()->assertSee('Excluir sala');
        $this->delete(route('dashsports.teacher.rooms.destroy', $room))->assertRedirect(route('dashsports.teacher.rooms'))->assertSessionHas('success');
        $this->assertDatabaseMissing('dashsports_rooms', ['id' => $room->id]);
        $this->assertDatabaseMissing('dashsports_modality_room', ['room_id' => $room->id]);
        $this->assertDatabaseMissing('dashsports_room_stats', ['room_id' => $room->id]);
        $this->assertDatabaseHas('dashsports_modalities', ['id' => $modality->id]);
        $this->assertDatabaseHas('dashsports_activity_logs', ['action' => 'delete_room', 'subject_id' => $room->id]);
    }

    public function test_students_and_guests_cannot_delete_rooms_and_linked_students_are_preserved(): void
    {
        $room = Room::create(['name' => 'Sala com alunos', 'level' => 'Ensino Médio']);
        $url = route('dashsports.teacher.rooms.destroy', $room);
        $this->delete($url)->assertRedirect(route('dashsports.teacher.login'));
        $student = Student::create(['name' => 'Aluno', 'email' => 'room-student@example.test', 'password' => 'password', 'room_id' => $room->id, 'is_active' => true]);
        $this->actingAs($student, 'dashsports_student')->delete($url)->assertRedirect(route('dashsports.teacher.login'));
        $teacher = Teacher::create(['name' => 'Professor', 'email' => 'room-teacher@example.test', 'password' => 'password']);
        $this->actingAs($teacher, 'dashsports_teacher')->from(route('dashsports.teacher.rooms'))->delete($url)->assertSessionHasErrors('room');
        $this->assertDatabaseHas('dashsports_rooms', ['id' => $room->id]);
        $this->assertDatabaseHas('dashsports_students', ['id' => $student->id, 'room_id' => $room->id]);
    }

    public function test_rooms_with_scheduled_games_or_historical_statistics_cannot_be_deleted(): void
    {
        $teacher = Teacher::create(['name' => 'Professor', 'email' => 'room-games@example.test', 'password' => 'password']);
        $room = Room::create(['name' => 'Sala com jogos', 'level' => 'Ensino Médio']);
        $opponent = Room::create(['name' => 'Adversário', 'level' => 'Ensino Médio']);
        $modality = Modality::create(['name' => 'Futsal', 'identifier' => 'ROOM-GAME', 'category' => 'Misto']);
        $game = Game::create(['modality_id' => $modality->id, 'home_room_id' => $opponent->id, 'away_room_id' => $room->id, 'status' => 'scheduled']);
        $this->actingAs($teacher, 'dashsports_teacher')->from(route('dashsports.teacher.rooms'));
        $this->delete(route('dashsports.teacher.rooms.destroy', $room))->assertSessionHasErrors('room');
        $this->assertDatabaseHas('dashsports_games', ['id' => $game->id, 'away_room_id' => $room->id]);
        $game->delete();
        RoomStat::create(['room_id' => $room->id, 'modality_id' => $modality->id, 'wins' => 1]);
        $this->delete(route('dashsports.teacher.rooms.destroy', $room))->assertSessionHasErrors('room');
        $this->assertDatabaseHas('dashsports_rooms', ['id' => $room->id]);
    }
}
