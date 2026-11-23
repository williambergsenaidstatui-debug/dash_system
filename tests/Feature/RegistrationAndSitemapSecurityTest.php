<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Sitemap\Sitemap;
use Tests\TestCase;

class RegistrationAndSitemapSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_endpoints_are_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->postJson('/register', [])->assertNotFound();
    }

    public function test_guests_cannot_generate_sitemap(): void
    {
        $this->get('/gerar-sitemap')->assertRedirect('/login');
    }

    public function test_regular_users_cannot_generate_sitemap(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/gerar-sitemap')->assertForbidden();
    }

    public function test_admin_can_generate_sitemap(): void
    {
        $sitemap = \Mockery::mock(Sitemap::class)->makePartial();
        $sitemap->shouldReceive('writeToFile')->once()
            ->with(public_path('sitemap.xml'))->andReturnSelf();
        $this->app->instance(Sitemap::class, $sitemap);

        $this->actingAs(User::factory()->create(['cargo' => 'adm']))
            ->get('/gerar-sitemap')->assertOk()->assertSee('Sitemap gerado com sucesso');
    }

    public function test_public_sitemap_remains_accessible(): void
    {
        $this->get('/sitemap.xml')->assertOk();
    }
}
