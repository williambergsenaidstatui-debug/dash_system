<x-app-layout>
    <x-slot name="header"><div class="admin-heading-row"><div><p>Serviços por nicho</p><h1>Serviços<span class="admin-heading-dot">.</span></h1></div><a href="{{ route('admin.services.create') }}" class="admin-primary-action inline-flex px-4 py-2 text-white">Novo serviço</a></div></x-slot>
    <div class="admin-dashboard py-8"><div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
        @if(session('status')) <div class="admin-flash" role="status">{{ session('status') }}</div> @endif
        <section class="admin-project-list" x-data="{ query: '' }">
            <div class="admin-project-list__heading"><div><h2>Serviços cadastrados</h2><p>{{ $services->count() }} serviços · {{ $services->where('status', 'published')->count() }} publicados</p></div><a href="{{ route('servicos') }}" target="_blank" rel="noopener">Ver página de serviços ↗</a></div>
            <div class="admin-project-toolbar"><label class="admin-search"><span class="sr-only">Buscar serviço ou nicho</span><input type="search" x-model="query" placeholder="Buscar serviço ou nicho"></label></div>
            <div class="admin-table-shell overflow-x-auto bg-white"><table class="min-w-full"><thead><tr><th>Serviço / Nicho</th><th>Status</th><th>Ordem</th><th>Ações</th></tr></thead><tbody>
                @forelse($services as $service)
                    <tr data-search="{{ mb_strtolower($service->name.' '.$service->niche) }}" x-show="$el.dataset.search.includes(query.toLowerCase())">
                        <td><div class="admin-project-cell">@if($service->image_path)<img src="{{ $service->image_path }}" alt="">@else<div class="admin-project-cell__placeholder">D</div>@endif<div><strong>{{ $service->name }}</strong><span>{{ $service->niche }}</span></div></div></td>
                        <td><span @class(['admin-status', 'is-published' => $service->status === 'published', 'is-draft' => $service->status === 'draft'])>{{ $service->status === 'published' ? 'Publicado' : 'Rascunho' }}</span></td>
                        <td>{{ $service->sort_order }}</td>
                        <td><div class="admin-row-actions"><a href="{{ route('admin.services.edit', $service) }}">Editar</a><form method="POST" action="{{ route('admin.services.destroy', $service) }}" onsubmit="return confirm('Excluir este serviço permanentemente?')">@csrf @method('DELETE')<button>Excluir</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-10 text-center">Nenhum serviço cadastrado. Use “Novo serviço” para adicionar o primeiro nicho.</td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    </div></div>
</x-app-layout>
