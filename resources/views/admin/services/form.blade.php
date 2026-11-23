@php($editing = isset($service))
<x-app-layout>
    <x-slot name="header"><p>Serviços por nicho</p><h1>{{ $editing ? 'Editar serviço' : 'Novo serviço' }}</h1></x-slot>
    <div class="admin-editor-page py-8">
        <form method="POST" action="{{ $editing ? route('admin.services.update', $service) : route('admin.services.store') }}" enctype="multipart/form-data" class="admin-editor mx-auto max-w-6xl">
            @csrf
            @if($editing) @method('PUT') @endif
            <div class="grid gap-8 lg:grid-cols-2">
                <section class="space-y-5">
                    <h2 class="text-lg font-semibold">Informações do serviço</h2>
                    @foreach(['name' => 'Nome do serviço', 'niche' => 'Nicho (ex.: Barbearia, Petshop)'] as $field => $label)
                        <div><label for="{{ $field }}" class="block text-sm font-medium">{{ $label }} *</label>
                        <input id="{{ $field }}" name="{{ $field }}" required maxlength="{{ $field === 'name' ? 120 : 100 }}" value="{{ old($field, ($service ?? null)?->{$field} ?? '') }}" class="mt-1 block w-full rounded-md border-gray-300">
                        <x-input-error :messages="$errors->get($field)" /></div>
                    @endforeach
                    <div><label for="description" class="block text-sm font-medium">Descrição *</label>
                    <textarea id="description" name="description" required maxlength="5000" rows="7" class="mt-1 block w-full rounded-md border-gray-300">{{ old('description', $service->description ?? '') }}</textarea>
                    <x-input-error :messages="$errors->get('description')" /></div>
                    <div><label for="features" class="block text-sm font-medium">Destaques do serviço (opcional)</label>
                    <textarea id="features" name="features" maxlength="1000" rows="4" placeholder="Agendamento online&#10;Relatórios&#10;Integração com WhatsApp" class="mt-1 block w-full rounded-md border-gray-300">{{ old('features', implode("\n", $service->features ?? [])) }}</textarea>
                    <p class="mt-2 text-sm text-gray-500">Um destaque por linha. Cadastre apenas funcionalidades que este serviço oferece.</p>
                    <x-input-error :messages="$errors->get('features')" /></div>
                    <div><label for="link" class="block text-sm font-medium">Link de destino (opcional)</label>
                    <input id="link" name="link" type="url" maxlength="2048" value="{{ old('link', $service->link ?? '') }}" placeholder="https://" class="mt-1 block w-full rounded-md border-gray-300">
                    <p class="mt-2 text-sm text-gray-500">Sem link, o botão abre uma conversa sobre este serviço no WhatsApp.</p>
                    <x-input-error :messages="$errors->get('link')" /></div>
                </section>
                <aside class="space-y-5">
                    <h2 class="text-lg font-semibold">Publicação e imagem</h2>
                    <div x-data="{ color: @js(old('accent_color', $service->accent_color ?? '#2049c9')) }">
                        <label for="accent_color" class="block text-sm font-medium">Cor de destaque do serviço</label>
                        <div class="mt-2 flex items-center gap-3">
                            <input type="color" x-model="color" aria-label="Escolher cor do serviço" class="h-11 w-14 cursor-pointer rounded border-gray-300 p-1">
                            <input id="accent_color" name="accent_color" x-model="color" pattern="#[0-9a-fA-F]{6}" maxlength="7" required class="block min-w-0 flex-1 rounded-md border-gray-300" placeholder="#2049c9">
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2" aria-label="Cores sugeridas">
                            @foreach(['#2049c9' => 'Azul DASH', '#c39a4d' => 'Dourado', '#16b5ce' => 'Ciano', '#8b5cf6' => 'Violeta', '#16856b' => 'Verde'] as $hex => $name)
                                <button type="button" @click="color = '{{ $hex }}'" :aria-pressed="color === '{{ $hex }}'" aria-label="{{ $name }}" title="{{ $name }}" class="h-9 w-9 rounded-full border-2 border-gray-300 focus:ring-2 focus:ring-gray-700" style="background-color: {{ $hex }}"></button>
                            @endforeach
                        </div>
                        <p class="mt-2 text-sm text-gray-500">A cor aparece no selo, nos destaques, nos botões e nas molduras. O contraste dos textos é ajustado automaticamente.</p>
                        <x-input-error :messages="$errors->get('accent_color')" />
                    </div>
                    <div><label for="status" class="block text-sm font-medium">Status *</label>
                    <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300">
                        <option value="draft" @selected(old('status', $service->status ?? 'draft') === 'draft')>Rascunho</option>
                        <option value="published" @selected(old('status', $service->status ?? '') === 'published')>Publicado</option>
                    </select><x-input-error :messages="$errors->get('status')" /></div>
                    <div><label for="sort_order" class="block text-sm font-medium">Ordem de exibição *</label>
                    <input id="sort_order" name="sort_order" type="number" required min="0" max="9999" value="{{ old('sort_order', $service->sort_order ?? 0) }}" class="mt-1 block w-full rounded-md border-gray-300">
                    <x-input-error :messages="$errors->get('sort_order')" /></div>
                    <div><label for="image" class="block text-sm font-medium">Imagem do serviço</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm">
                    <p class="mt-2 text-sm text-gray-500">JPG, PNG ou WebP, até 5 MB. Use uma captura real da versão desktop. Ela aparecerá na prévia grande do serviço.</p>
                    <x-input-error :messages="$errors->get('image')" /></div>
                    @if($service->image_path ?? null)
                        <img src="{{ $service->image_path }}" alt="Imagem atual" class="h-48 w-full object-cover">
                        <label class="flex items-center gap-2"><input type="checkbox" name="remove_image" value="1"> Remover imagem atual</label>
                    @endif
                    <div><label for="mobile_image" class="block text-sm font-medium">Prévia no celular (opcional)</label>
                    <input id="mobile_image" name="mobile_image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm">
                    <p class="mt-2 text-sm text-gray-500">Captura vertical da versão mobile, até 5 MB. Ela será exibida no pequeno celular sobreposto. Sem esse arquivo, o celular mostra um recorte da imagem principal.</p>
                    <x-input-error :messages="$errors->get('mobile_image')" /></div>
                    @if($service->mobile_image_path ?? null)
                        <img src="{{ $service->mobile_image_path }}" alt="Prévia mobile atual" class="h-48 object-contain">
                        <label class="flex items-center gap-2"><input type="checkbox" name="remove_mobile_image" value="1"> Remover prévia mobile atual</label>
                    @endif
                    <p class="text-sm text-gray-500">Ao publicar, este serviço ganha um bloco próprio na página de serviços, seguindo a ordem de exibição.</p>
                </aside>
            </div>
            <div class="admin-editor__actions mt-8 flex gap-4 border-t pt-6">
                <x-primary-button>{{ $editing ? 'Salvar alterações' : 'Criar serviço' }}</x-primary-button>
                <a href="{{ route('admin.services.index') }}" class="px-4 py-2">Cancelar</a>
            </div>
        </form>
    </div>
</x-app-layout>
