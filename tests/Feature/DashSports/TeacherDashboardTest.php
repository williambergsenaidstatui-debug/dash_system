<?php

namespace Tests\Feature\DashSports;

use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\Student;
use App\DashSports\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeacherDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_dashboard_displays_key_statistics(): void
    {
        $teacher = Teacher::create([
            'name' => 'Professora Teste',
            'email' => 'professora@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($teacher, 'dashsports_teacher');

        $response = $this->get(route('dashsports.teacher.dashboard'));

        $response->assertOk();
        $response->assertSee('Total de modalidades cadastradas');
        $response->assertSee('Total de salas participantes');
        $response->assertSee('Total de professores cadastrados');
    }

    public function test_duplicate_modality_name_is_ignored(): void
    {
        $teacher = Teacher::create([
            'name' => 'Professora Teste 2',
            'email' => 'professora3@example.com',
            'password' => 'password123',
        ]);

        Modality::create(['name' => 'Basquete', 'identifier' => 'MOD-001', 'category' => 'Masculino', 'education_level' => 'Fundamental II']);
        $roomA = Room::create(['name' => 'Teste A', 'level' => 'Fundamental II']);
        $roomB = Room::create(['name' => 'Teste B', 'level' => 'Fundamental II']);

        $this->actingAs($teacher, 'dashsports_teacher');

        $response = $this->post(route('dashsports.teacher.modalities.store'), [
            'name' => 'Basquete',
            'description' => 'Duplicata',
            'category' => 'Masculino',
            'education_level' => 'Fundamental II',
            'room_ids' => [$roomA->id, $roomB->id],
        ]);

        $response->assertRedirect();
        $this->assertSame(1, Modality::where('name', 'Basquete')->count());
    }

    public function test_syncing_participants_twice_does_not_duplicate_pivot_rows(): void
    {
        $teacher = Teacher::create([
            'name' => 'Professora Participantes',
            'email' => 'participantes@example.com',
            'password' => 'password123',
        ]);

        $room = Room::create(['name' => 'Sala Participantes', 'level' => 'Fundamental II']);
        $student = Student::create([
            'name' => 'João Pedro',
            'email' => 'joaopedro@example.com',
            'password' => 'password123',
            'room_id' => $room->id,
        ]);
        $futsal = Modality::create(['name' => 'Futsal Participantes', 'identifier' => 'MOD-P1', 'category' => 'Misto', 'education_level' => 'Fundamental II']);
        $basquete = Modality::create(['name' => 'Basquete Participantes', 'identifier' => 'MOD-P2', 'category' => 'Misto', 'education_level' => 'Fundamental II']);
        $futsal->rooms()->sync([$room->id]);
        $basquete->rooms()->sync([$room->id]);

        $this->actingAs($teacher, 'dashsports_teacher');

        $payload = [
            'room_id' => $room->id,
            'genders' => [$student->id => 'Masculino'],
            'students' => [
                $student->id => [$futsal->id, $futsal->id, $basquete->id],
            ],
        ];

        $this->post(route('dashsports.teacher.participants.sync'), $payload)->assertRedirect();
        $this->post(route('dashsports.teacher.participants.sync'), $payload)->assertRedirect();

        $this->assertSame(2, DB::table('dashsports_modality_student')->where('student_id', $student->id)->count());
        $this->assertSame(1, DB::table('dashsports_modality_student')->where('student_id', $student->id)->where('modality_id', $futsal->id)->count());
        $this->assertSame(1, DB::table('dashsports_modality_student')->where('student_id', $student->id)->where('modality_id', $basquete->id)->count());
    }
}
