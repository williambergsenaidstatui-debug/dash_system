<?php

namespace Tests\Feature\DashSports;

use App\DashSports\Models\Room;
use App\DashSports\Models\Student;
use App\DashSports\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentCredentialsPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_is_restricted_to_teachers_and_downloads_without_changing_passwords(): void
    {
        $room = Room::create(['name' => '6º A', 'level' => 'Ensino Fundamental']);
        $student = Student::create(['name' => 'João da Silva', 'email' => 'joao@example.test', 'password' => 'Sesi@024', 'access_password' => 'Sesi@024', 'room_id' => $room->id]);
        $url = route('dashsports.teacher.rooms.credentials');
        $this->get($url)->assertRedirect(route('dashsports.teacher.login'));
        $this->actingAs($student, 'dashsports_student')->get($url)->assertRedirect(route('dashsports.teacher.login'));
        $teacher = Teacher::create(['name' => 'Professor', 'email' => 'pdf@example.test', 'password' => 'password']);
        $this->actingAs($teacher, 'dashsports_teacher');
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get(route('dashsports.teacher.rooms.credentials.show', $room))->assertOk();
        $this->get(route('dashsports.teacher.rooms.credentials.show', 99999))->assertNotFound();
        $this->assertTrue(Hash::check('Sesi@024', $student->fresh()->password));
        $this->assertNotEquals('Sesi@024', $student->fresh()->getRawOriginal('access_password'));
        $this->assertArrayNotHasKey('access_password', $student->fresh()->toArray());
    }

    public function test_existing_credentials_are_prepared_once(): void
    {
        $student = Student::create(['name' => 'Antigo', 'email' => 'antigo@example.test', 'password' => 'old-password']);
        $this->artisan('dashsports:prepare-student-credentials')->expectsQuestion('Senha de acesso para os alunos antigos', 'Sesi@024')->expectsOutput('1 aluno(s) atualizado(s).')->assertSuccessful();
        $this->assertTrue(Hash::check('Sesi@024', $student->fresh()->password));
        $this->assertSame('Sesi@024', $student->fresh()->access_password);
        $this->artisan('dashsports:prepare-student-credentials')->expectsQuestion('Senha de acesso para os alunos antigos', 'different')->expectsOutput('0 aluno(s) atualizado(s).')->assertSuccessful();
        $this->assertTrue(Hash::check('Sesi@024', $student->fresh()->password));
    }

    public function test_entry_pages_do_not_offer_teacher_registration(): void
    {
        $this->get(route('dashsports.home'))->assertOk()->assertDontSee(route('dashsports.teacher.register'));
        $this->get(route('dashsports.teacher.login'))->assertOk()->assertDontSee(route('dashsports.teacher.register'));
    }
}
