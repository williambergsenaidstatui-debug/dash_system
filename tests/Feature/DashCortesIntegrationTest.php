<?php

namespace Tests\Feature;

use App\DashCortes\Models\LojaModel;
use App\DashCortes\Models\User as CortesUser;
use App\DashCortes\Notifications\ResetPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DashCortesIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function loja(string $slug = 'barbearia-teste'): LojaModel
    {
        $owner = CortesUser::create(['name' => 'Responsável', 'email' => $slug.'@example.test', 'password' => 'password']);
        $owner->forceFill(['papel' => 'empresa'])->save();
        $loja = $owner->loja()->create([
            'nome' => 'Barbearia Teste', 'slug' => $slug, 'tipo' => 'barbearia', 'publicado' => true,
            'galeria' => ['/dashcortes-assets/storefront/manela-interior.png'],
            'horarios_funcionamento' => ['intervalo_minutos' => 30, 'dias' => array_fill(0, 7, [['inicio' => '09:00', 'fim' => '17:00']]), 'datas_fechadas' => []],
        ]);
        $loja->assinatura()->create(['status' => 'ativa', 'ativa_ate' => today()->addMonth()]);

        return $loja;
    }

    public function test_public_pages_render_under_the_prefix(): void
    {
        foreach (['', '/login', '/empresa/cadastro', '/esqueci-senha', '/legal/privacidade', '/legal/termos'] as $path) {
            $this->get('/dashcortes'.$path)->assertOk();
        }
        $this->get('/dashcortes')->assertSee('/dashcortes-assets/marketing/inicio.css', false)
            ->assertSee('/dashcortes/empresa/cadastro', false);
        $this->get('/')->assertOk();
        $this->assertSame('web', Auth::getDefaultDriver());
    }

    public function test_registration_uses_separate_tables_and_guard(): void
    {
        User::factory()->create(['email' => 'owner@example.test']);
        $this->post('/dashcortes/empresa/cadastro', [
            'name' => 'Responsável', 'email' => 'owner@example.test', 'telefone' => '15999999999',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'nome_loja' => 'Minha Barbearia', 'tipo' => 'barbearia', 'slug' => 'minha-barbearia',
        ])->assertSessionHasNoErrors()->assertRedirect('/dashcortes/painel/minha-barbearia/assinatura');
        $this->assertDatabaseHas('dashcortes_users', ['email' => 'owner@example.test', 'papel' => 'empresa']);
        $this->assertDatabaseCount('users', 1);
        $this->assertAuthenticated('dashcortes');
        $this->assertGuest('web');
        $this->get('/dashcortes/painel/minha-barbearia/assinatura')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dash_login_does_not_unlock_dashcortes(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $this->get('/dashcortes/admin')->assertRedirect('/dashcortes/login');
        $this->get('/dashcortes/login')->assertOk();
    }

    public function test_owner_pages_and_storefront_render_and_other_owner_is_denied(): void
    {
        $loja = $this->loja();
        foreach (['', '/portfolio', '/entrar', '/cadastro', '/esqueci-senha'] as $path) {
            $this->get('/dashcortes/'.$loja->slug.$path)->assertOk();
        }
        $this->actingAs($loja->responsavel, 'dashcortes');
        Auth::shouldUse('web');
        foreach (['', '/gestao/vitrine', '/gestao/servicos', '/gestao/equipe', '/gestao/horarios', '/gestao/pagamentos', '/assinatura', '/suporte'] as $path) {
            $this->get('/dashcortes/painel/'.$loja->slug.$path)->assertOk();
        }
        $this->get('/dashcortes/conta/perfil')->assertOk();
        $this->get('/dashcortes/admin')->assertForbidden();
        $other = $this->loja('outra');
        $this->get('/dashcortes/painel/'.$other->slug)->assertForbidden();
    }

    public function test_admin_pages_and_support_queries_use_module_tables(): void
    {
        $loja = $this->loja();
        $admin = CortesUser::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password']);
        $admin->forceFill(['papel' => 'admin'])->save();
        $this->actingAs($admin, 'dashcortes');
        Auth::shouldUse('web');
        foreach (['', '/lojas/'.$loja->slug, '/mensalidade', '/integracoes', '/suporte', '/historico'] as $path) {
            $this->get('/dashcortes/admin'.$path)->assertOk();
        }
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_reset_password_stays_inside_dashcortes(): void
    {
        Notification::fake();
        $loja = $this->loja();
        $user = $loja->responsavel;
        $this->post('/dashcortes/esqueci-senha', ['email' => $user->email])->assertSessionHasNoErrors();
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);
            $this->assertStringContainsString('/dashcortes/redefinir-senha/', $mail->viewData['urlRedefinicao']);
            return true;
        });
        $token = Password::broker('dashcortes')->createToken($user);
        $this->get('/dashcortes/redefinir-senha/'.$token.'?email='.urlencode($user->email))->assertOk();
        $this->post('/dashcortes/redefinir-senha', [
            'token' => $token, 'email' => $user->email,
            'password' => 'new-password123', 'password_confirmation' => 'new-password123',
        ])->assertSessionHasNoErrors()->assertRedirect('/dashcortes/login');
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_login_and_logout_preserve_the_dash_session(): void
    {
        $loja = $this->loja();
        $dash = User::factory()->create();
        $this->actingAs($dash, 'web');
        $this->post('/dashcortes/login', ['email' => $loja->responsavel->email, 'password' => 'password'])->assertRedirect('/dashcortes/conta');
        $this->assertAuthenticatedAs($loja->responsavel, 'dashcortes');
        $this->post('/dashcortes/logout')->assertRedirect('/dashcortes');
        $this->assertGuest('dashcortes');
        $this->assertAuthenticatedAs($dash, 'web');
    }

    public function test_webhook_requires_its_token(): void
    {
        config(['dashcortes.asaas.webhook_token' => 'test-webhook-token']);
        $this->postJson('/dashcortes/webhooks/asaas', ['payment' => ['id' => 'unknown']])->assertUnauthorized();
        $this->withHeader('asaas-access-token', 'test-webhook-token')
            ->postJson('/dashcortes/webhooks/asaas', ['payment' => ['id' => 'unknown']])->assertNoContent();
    }

    public function test_customer_books_a_slot_and_other_customers_cannot_read_it(): void
    {
        $loja = $this->loja();
        $servico = $loja->servicos()->create(['nome' => 'Corte', 'preco_centavos' => 3500, 'duracao_minutos' => 30]);
        $profissional = $loja->profissionais()->create(['nome' => 'Barbeiro']);
        $profissional->servicos()->attach($servico);
        $cliente = CortesUser::create(['name' => 'Cliente', 'email' => 'cliente@example.test', 'password' => 'password']);
        $this->actingAs($cliente, 'dashcortes');
        Auth::shouldUse('web');
        $url = '/dashcortes/'.$loja->slug;
        $data = now('America/Sao_Paulo')->addDays(2)->toDateString();
        $response = $this->getJson($url.'/disponibilidade?'.http_build_query(['data' => $data, 'servicos' => [$servico->id]]))->assertOk();
        $inicio = $response->json('profissionais.0.vagas.0.inicio');
        $this->assertNotNull($inicio);
        $dados = ['servicos' => [$servico->id], 'profissional_id' => $profissional->id, 'inicio' => $inicio, 'forma_pagamento' => 'local'];
        $reserva = $this->postJson($url.'/agendar', $dados)->assertCreated()->assertJsonPath('status', 'confirmado');
        $id = $reserva->json('id');
        $this->get($url.'/agendamentos/'.$id)->assertOk();
        $this->get($url.'/agendamentos/'.$id.'/calendario')->assertOk();
        $this->postJson($url.'/agendar', $dados)->assertUnprocessable();
        $this->postJson($url.'/agendar', [...$dados, 'servicos' => ['invalid']])->assertUnprocessable();
        $other = CortesUser::create(['name' => 'Outro', 'email' => 'outro@example.test', 'password' => 'password']);
        $this->actingAs($other, 'dashcortes');
        Auth::shouldUse('web');
        $this->get($url.'/agendamentos/'.$id)->assertNotFound();
        $this->assertDatabaseCount('dashcortes_agendamentos', 1);
    }

    public function test_support_impersonation_returns_to_module_admin(): void
    {
        $loja = $this->loja();
        $admin = CortesUser::create(['name' => 'Admin', 'email' => 'support@example.test', 'password' => 'password']);
        $admin->forceFill(['papel' => 'admin'])->save();
        $this->actingAs($admin, 'dashcortes');
        Auth::shouldUse('web');
        $this->post('/dashcortes/admin/lojas/'.$loja->slug.'/acesso-temporario')->assertRedirect('/dashcortes/painel/'.$loja->slug);
        $this->assertAuthenticatedAs($loja->responsavel, 'dashcortes');
        $this->get('/dashcortes/painel/'.$loja->slug)->assertOk();
        $this->post('/dashcortes/acesso-suporte/encerrar')->assertRedirect('/dashcortes/admin');
        $this->assertAuthenticatedAs($admin, 'dashcortes');
        $this->assertDatabaseCount('dashcortes_auditoria_admin', 2);
    }

    public function test_all_literal_module_route_references_exist(): void
    {
        $paths = [app_path('DashCortes'), resource_path('views/dashcortes')];
        foreach ($paths as $path) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path)) as $file) {
                if (! $file->isFile()) continue;
                preg_match_all('/\broute\([\'"](dashcortes\.[^\'"]+)[\'"]/', file_get_contents($file->getPathname()), $matches);
                foreach ($matches[1] as $name) {
                    $this->assertTrue(Route::has($name), $file->getPathname().': '.$name);
                }
            }
        }
    }
}
