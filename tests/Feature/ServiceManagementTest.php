<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $changes = []): array
    {
        return array_merge(['name' => 'Agenda digital', 'niche' => 'Barbearia', 'description' => 'Organize seus agendamentos.', 'status' => 'published', 'sort_order' => 0], $changes);
    }

    public function test_service_management_requires_admin(): void
    {
        $service = Service::create($this->data());
        $this->get(route('admin.services.index'))->assertRedirect('/login');
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.services.index'))->assertForbidden();
        $this->post(route('admin.services.store'), $this->data())->assertForbidden();
        $this->put(route('admin.services.update', $service), $this->data())->assertForbidden();
        $this->delete(route('admin.services.destroy', $service))->assertForbidden();
    }

    public function test_admin_can_create_edit_remove_media_and_delete_service(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['cargo' => 'adm']));
        $this->get(route('admin.services.create'))->assertOk();
        $image = UploadedFile::fake()->createWithContent('cover.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        $this->post(route('admin.services.store'), $this->data(['image' => $image]))->assertRedirect(route('admin.services.index'));
        $service = Service::firstOrFail();
        $path = substr($service->image_path, strlen('/storage/'));
        Storage::disk('public')->assertExists($path);
        $this->get(route('admin.services.index'))->assertOk()->assertSee('Agenda digital');
        $this->get(route('admin.services.edit', $service))->assertOk();
        $this->put(route('admin.services.update', $service), $this->data(['name' => 'Agenda atualizada', 'remove_image' => 1]))->assertRedirect(route('admin.services.index'));
        Storage::disk('public')->assertMissing($path);
        $this->assertNull($service->fresh()->image_path);
        $this->delete(route('admin.services.destroy', $service))->assertRedirect(route('admin.services.index'));
        $this->assertModelMissing($service);
    }

    public function test_public_services_are_published_and_ordered(): void
    {
        Service::create($this->data(['name' => 'Segundo serviço', 'sort_order' => 2]));
        Service::create($this->data(['name' => 'Primeiro serviço', 'sort_order' => 1]));
        Service::create($this->data(['name' => 'Serviço secreto', 'status' => 'draft']));
        $this->get(route('servicos'))->assertOk()->assertSeeInOrder(['Primeiro serviço', 'Segundo serviço'])->assertDontSee('Serviço secreto');
    }

    public function test_invalid_service_and_unsafe_link_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['cargo' => 'adm']))->post(route('admin.services.store'), $this->data(['name' => '', 'niche' => '', 'link' => 'javascript:alert(1)', 'status' => 'bad', 'sort_order' => -1, 'image' => UploadedFile::fake()->create('bad.svg', 2, 'image/svg+xml')]))->assertSessionHasErrors(['name', 'niche', 'link', 'status', 'sort_order', 'image']);
        $this->assertDatabaseCount('services', 0);
    }

    public function test_empty_catalog_keeps_contact_and_existing_services(): void
    {
        $this->get(route('servicos'))->assertOk()->assertSee('Falar conosco')->assertSee('Front-End')->assertDontSee('data-niche-carousel');
    }

    public function test_services_show_only_published_project_media_and_details(): void
    {
        Project::factory()->published()->create([
            'name' => 'Integração publicada',
            'images' => ['/published-interface.png'],
            'video_path' => '/published-demo.mp4',
            'link' => 'https://example.com/demo',
        ]);
        Project::factory()->create([
            'name' => 'Projeto privado',
            'images' => ['/private-interface.png'],
        ]);

        $this->get(route('servicos'))->assertOk()
            ->assertSee('Integração publicada')
            ->assertSee('/published-interface.png')
            ->assertSee('/published-demo.mp4')
            ->assertSee('https://example.com/demo')
            ->assertDontSee('Projeto privado')
            ->assertDontSee('/private-interface.png')
            ->assertDontSee('/computer.jpg');
    }

    public function test_publishing_a_service_automatically_adds_its_showcase_block(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['cargo' => 'adm']);
        $image = fn ($name) => UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        $this->actingAs($admin)->post(route('admin.services.store'), $this->data([
            'accent_color' => '#c39a4d',
            'features' => "Agendamento online\nRelatórios\nAgendamento online",
            'image' => $image('desktop.png'),
            'mobile_image' => $image('mobile.png'),
            'link' => 'https://example.com/barbearia',
        ]))->assertRedirect(route('admin.services.index'));

        $service = Service::firstOrFail();
        $this->assertSame(['Agendamento online', 'Relatórios'], $service->features);
        $this->assertSame('#c39a4d', $service->accent_color);
        Storage::disk('public')->assertExists(substr($service->mobile_image_path, strlen('/storage/')));
        $draft = Service::create($this->data(['name' => 'Novo serviço', 'status' => 'draft', 'sort_order' => 1]));
        $page = $this->get(route('servicos'))->assertOk()->assertSee('id="service-'.$service->id.'"', false)
            ->assertSee($service->image_path)->assertSee($service->mobile_image_path)
            ->assertSee('--service-accent: #c39a4d')
            ->assertSee('Agendamento online')->assertSee('https://example.com/barbearia')
            ->assertDontSee('Novo serviço');
        $this->assertSame(1, substr_count($page->getContent(), 'data-service-showcase'));

        $this->put(route('admin.services.update', $draft), $this->data(['name' => 'Novo serviço', 'sort_order' => 1]))
            ->assertRedirect(route('admin.services.index'));
        $page = $this->get(route('servicos'))->assertOk()->assertSeeInOrder(['id="service-'.$service->id.'"', 'id="service-'.$draft->id.'"'], false);
        $this->assertSame(2, substr_count($page->getContent(), 'data-service-showcase'));

        $path = substr($service->mobile_image_path, strlen('/storage/'));
        $this->delete(route('admin.services.destroy', $service))->assertRedirect(route('admin.services.index'));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_service_color_can_be_changed_and_is_preserved_when_omitted(): void
    {
        $this->actingAs(User::factory()->create(['cargo' => 'adm']));
        $service = Service::create($this->data(['accent_color' => '#16b5ce', 'image_path' => '/real-desktop.png']));

        $this->put(route('admin.services.update', $service), $this->data())
            ->assertRedirect(route('admin.services.index'));
        $this->assertSame('#16b5ce', $service->fresh()->accent_color);

        $this->put(route('admin.services.update', $service), $this->data(['accent_color' => '#8b5cf6']))
            ->assertRedirect(route('admin.services.index'));
        $this->get(route('servicos'))->assertOk()
            ->assertSee('--service-accent: #8b5cf6')
            ->assertSee('service-showcase-mobile')
            ->assertSee('Detalhe da prévia de Agenda digital')
            ->assertDontSee('Versão no celular de Agenda digital');
    }

    public function test_service_colors_reject_css_and_invalid_hex_values(): void
    {
        $this->actingAs(User::factory()->create(['cargo' => 'adm']));
        foreach (['red', '#123', '#12345678', '#2049c9; background:url(https://example.com)'] as $color) {
            $this->post(route('admin.services.store'), $this->data(['accent_color' => $color]))
                ->assertSessionHasErrors('accent_color');
        }
        $this->assertDatabaseCount('services', 0);
    }

    public function test_light_service_accents_keep_readable_button_and_label_colors(): void
    {
        $service = new Service(['accent_color' => '#ffffff']);
        $palette = $service->showcasePalette();
        $this->assertSame('#ffffff', $palette['accent']);
        $this->assertSame('#000000', $palette['on_accent']);
        $this->assertNotSame('#ffffff', $palette['text']);

        $service->accent_color = '#000000';
        $this->assertSame('#ffffff', $service->showcasePalette()['on_accent']);
        $service->accent_color = 'invalid';
        $this->assertSame('#2049c9', $service->showcasePalette()['accent']);
    }
}
