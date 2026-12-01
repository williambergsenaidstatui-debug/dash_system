<?php

namespace Tests\Feature\DashSports;

use App\DashSports\Models\ActivityLog;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\Student;
use App\DashSports\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_set_password_and_old_password_stops_working(): void
    {
        $room = Room::create(['name' => 'Credenciais', 'level' => 'Ensino Médio']);
        $student = Student::create(['name' => 'Aluno', 'email' => 'aluno@example.test', 'password' => 'old-password', 'room_id' => $room->id, 'is_active' => true]);
        $url = route('dashsports.teacher.participants.password', $student);
        $this->put($url, ['password' => 'new-password', 'password_confirmation' => 'new-password'])->assertRedirect(route('dashsports.teacher.login'));
        $this->actingAs($student, 'dashsports_student')->put($url, ['password' => 'new-password', 'password_confirmation' => 'new-password'])->assertRedirect(route('dashsports.teacher.login'));
        $teacher = Teacher::create(['name' => 'Professor', 'email' => 'credentials@example.test', 'password' => 'password']);
        $this->actingAs($teacher, 'dashsports_teacher');
        $this->get(route('dashsports.teacher.participants', ['room_id' => $room->id]))->assertOk()->assertSee($student->email)->assertDontSee($student->password);
        $this->put($url, ['password' => 'short', 'password_confirmation' => 'different'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('old-password', $student->fresh()->password));
        $this->put($url, ['password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertRedirect(route('dashsports.teacher.participants', ['room_id' => $room->id]))
            ->assertSessionHas('new_student_credentials.password', 'new-password');
        $this->assertTrue(Hash::check('new-password', $student->fresh()->password));
        $this->assertFalse(Hash::check('old-password', $student->fresh()->password));
        $this->assertStringNotContainsString('new-password', ActivityLog::where('action', 'update_student_password')->firstOrFail()->toJson());
        $this->get(route('dashsports.teacher.participants', ['room_id' => $room->id]))->assertSee('new-password');
        $this->get(route('dashsports.teacher.participants', ['room_id' => $room->id]))->assertDontSee('value="new-password"', false)->assertDontSee('<code>new-password</code>', false);
    }

    public function test_teacher_can_choose_email_and_initial_password_at_registration(): void
    {
        $teacher = Teacher::create(['name' => 'Professor', 'email' => 'create-credentials@example.test', 'password' => 'password']);
        $room = Room::create(['name' => 'Nova turma', 'level' => 'Ensino Médio']);
        $modality = Modality::create(['name' => 'Basquete', 'identifier' => 'CRED', 'category' => 'Misto', 'education_level' => 'Ensino Médio']);
        $modality->rooms()->attach($room);
        $payload = ['name' => 'Novo aluno', 'email' => 'novo@gmail.com', 'password' => 'chosen-password', 'password_confirmation' => 'chosen-password', 'room_id' => $room->id, 'gender' => 'Masculino', 'modality_ids' => [$modality->id]];
        $this->actingAs($teacher, 'dashsports_teacher')->post(route('dashsports.teacher.participants.store'), $payload)->assertSessionHasNoErrors()->assertSessionHas('new_student_credentials.password', 'chosen-password');
        $student = Student::where('email', 'novo@gmail.com')->firstOrFail();
        $this->assertTrue(Hash::check('chosen-password', $student->password));
        $this->post(route('dashsports.teacher.participants.store'), $payload)->assertSessionHasErrors('email');
    }
}
