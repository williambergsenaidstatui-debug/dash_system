<?php

namespace Tests\Feature\DashSports;

use App\DashCortes\Models\User as CortesUser;
use App\DashSports\Models\AppNotification;
use App\DashSports\Models\Game;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\Student;
use App\DashSports\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class IntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function teacher(): Teacher
    {
        return Teacher::create(['name' => 'Professor', 'email' => 'teacher@example.test', 'password' => 'password123']);
    }

    private function student(string $email = 'student@example.test'): Student
    {
        return Student::create(['name' => 'Aluno', 'email' => $email, 'password' => 'password123', 'is_active' => true]);
    }

    public function test_public_pages_assets_and_sitemap_use_the_module_prefix(): void
    {
        foreach (['', '/professor/login', '/professor/cadastro', '/aluno/login', '/paulao'] as $path) {
            $this->get('/dashsports'.$path)->assertOk()->assertSee('/dashsports', false);
        }
        $this->get('/dashsports')->assertSee('/dashsports-assets/dashesporte.png', false)
            ->assertSee(route('dashsports.home'), false)->assertSee('rel="canonical"', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/dashsports');
        $this->get('/')->assertOk();
        $this->get('/dashcortes')->assertOk();
        $this->assertSame('web', Auth::getDefaultDriver());
    }

    public function test_teacher_registration_and_login_are_separate_from_dash_accounts(): void
    {
        $dash = User::factory()->create(['email' => 'teacher@example.test']);
        $this->post('/dashsports/professor/cadastro', [
            'name' => 'Professor', 'email' => $dash->email,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors()->assertRedirect('/dashsports/professor/login');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('dashsports_teachers', 1);
        $this->withSession(['url.intended' => url('/dashboard')])
            ->post('/dashsports/professor/login', ['email' => $dash->email, 'password' => 'password123'])
            ->assertRedirect('/dashsports/professor/dashboard');
        $this->assertAuthenticated('dashsports_teacher');
        $this->assertGuest('web');
        $this->assertGuest('dashcortes');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/dashcortes/admin')->assertRedirect('/dashcortes/login');
        $this->get('/dashsports/aluno/dashboard')->assertRedirect('/dashsports/aluno/login');
    }

    public function test_dash_accounts_do_not_unlock_sports_panels_and_guests_cannot_write(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $this->get('/dashsports/professor/dashboard')->assertRedirect('/dashsports/professor/login');
        $this->get('/dashsports/aluno/dashboard')->assertRedirect('/dashsports/aluno/login');
        $this->post('/dashsports/professor/salas', ['name' => 'Blocked'])->assertRedirect('/dashsports/professor/login');
        $this->assertDatabaseMissing('dashsports_rooms', ['name' => 'Blocked']);
    }

    public function test_teacher_pages_and_nested_binding_render_with_module_data(): void
    {
        $this->actingAs($this->teacher(), 'dashsports_teacher');
        Auth::shouldUse('web');
        foreach (['dashboard', 'modalidades', 'salas', 'partidas', 'participantes', 'ranking-alunos'] as $page) {
            $this->get('/dashsports/professor/'.$page)->assertOk()->assertSee('/dashsports/logout', false);
        }
        $modality = Modality::create(['name' => 'Futsal', 'identifier' => 'FUT', 'category' => 'Misto']);
        $rooms = Room::orderBy('id')->take(2)->get();
        $modality->rooms()->sync($rooms->modelKeys());
        $game = Game::create(['modality_id' => $modality->id, 'home_room_id' => $rooms[0]->id, 'away_room_id' => $rooms[1]->id]);
        $this->get(route('dashsports.teacher.games.scores', $game))->assertOk()
            ->assertSee('/dashsports-assets/live.js', false)->assertSee('id="currentScore"', false);
        $this->getJson(route('dashsports.teacher.games.scores.students', [$game, $rooms[0]]))->assertOk();
    }

    public function test_student_pages_notifications_and_ownership_are_isolated(): void
    {
        $student = $this->student();
        $other = $this->student('other@example.test');
        $notification = AppNotification::create(['student_id' => $student->id, 'title' => 'Sua partida', 'message' => 'Hoje']);
        $foreign = AppNotification::create(['student_id' => $other->id, 'title' => 'Privada', 'message' => 'Outro aluno']);
        $this->post('/dashsports/aluno/login', ['email' => $student->email, 'password' => 'password123'])
            ->assertRedirect('/dashsports/aluno/dashboard');
        $this->get('/dashsports/aluno/dashboard')->assertOk()->assertSee('Sua partida')->assertDontSee('Privada')
            ->assertSee('data-dashsports-live', false);
        $this->get('/dashsports/aluno/perfil-esportivo')->assertOk();
        $this->get('/dashsports/professor/dashboard')->assertRedirect('/dashsports/professor/login');
        $this->post(route('dashsports.student.notifications.read', $foreign))->assertForbidden();
        $this->post(route('dashsports.student.notifications.read', $notification))->assertRedirect();
        $this->assertTrue($notification->fresh()->is_read);
        $this->delete('/dashsports/aluno/notificacoes')->assertRedirect();
        $this->assertDatabaseHas('dashsports_app_notifications', ['id' => $foreign->id]);
        $this->assertDatabaseMissing('dashsports_app_notifications', ['id' => $notification->id]);
    }

    public function test_logout_keeps_dash_and_dashcortes_session_keys(): void
    {
        $teacher = $this->teacher();
        $dash = User::factory()->create();
        $cortes = CortesUser::create(['name' => 'Cliente', 'email' => 'cortes@example.test', 'password' => 'password123']);
        Auth::guard('web')->login($dash);
        Auth::guard('dashcortes')->login($cortes);
        $webKey = Auth::guard('web')->getName();
        $cortesKey = Auth::guard('dashcortes')->getName();
        $sportsKey = Auth::guard('dashsports_teacher')->getName();
        $this->post('/dashsports/professor/login', ['email' => $teacher->email, 'password' => 'password123'])
            ->assertRedirect('/dashsports/professor/dashboard')->assertSessionHas($sportsKey, $teacher->id);
        $this->post('/dashsports/logout')->assertRedirect('/dashsports')
            ->assertSessionMissing($sportsKey)->assertSessionHas($webKey, $dash->id)->assertSessionHas($cortesKey, $cortes->id);
        Auth::forgetGuards();
        $this->assertAuthenticatedAs($dash, 'web');
        $this->assertAuthenticatedAs($cortes, 'dashcortes');
        $this->assertGuest('dashsports_teacher');
    }

    public function test_inactive_student_cannot_login_or_keep_access(): void
    {
        $student = $this->student();
        $student->update(['is_active' => false]);
        $this->post('/dashsports/aluno/login', ['email' => $student->email, 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('dashsports_student');
        $this->actingAs($student, 'dashsports_student');
        $this->get('/dashsports/aluno/dashboard')->assertRedirect('/dashsports/aluno/login');
        $this->assertGuest('dashsports_student');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/dashsports/professor/login', ['email' => 'missing@example.test', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $this->post('/dashsports/professor/login', ['email' => 'missing@example.test', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    public function test_all_module_route_names_are_unique_and_literal_references_exist(): void
    {
        $names = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'dashsports')) {
                continue;
            }
            $this->assertNotContains($route->getName(), $names);
            $names[] = $route->getName();
        }
        foreach ([app_path('DashSports'), resource_path('views/dashsports')] as $path) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path)) as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                preg_match_all('/\broute\([\'"](dashsports\.[^\'"]+)[\'"]/', file_get_contents($file->getPathname()), $matches);
                foreach ($matches[1] as $name) {
                    $this->assertTrue(Route::has($name), $file->getPathname().': '.$name);
                }
            }
        }
    }
}
