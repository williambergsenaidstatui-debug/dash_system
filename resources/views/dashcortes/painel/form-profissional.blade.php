@php
    $formulario = 'profissional-'.($profissional?->id ?? 'novo');
    $valor = fn ($campo, $padrao) => old('_painel_form') === $formulario ? old($campo, $padrao) : $padrao;
    $vinculados = $valor('servicos', $profissional?->servicos->modelKeys() ?? []);
@endphp
<form class="registro-conteudo" method="post" action="{{ $profissional ? route('dashcortes.painel.profissionais.update', [$loja, $profissional->id]) : route('dashcortes.painel.profissionais.store', $loja) }}" enctype="multipart/form-data">
    @csrf
    @if($profissional) @method('PUT') @endif
    <input type="hidden" name="_painel_form" value="{{ $formulario }}">
    <input type="hidden" name="formulario_equipe" value="1">
    <div class="campos">
        <label>Nome <input name="nome" value="{{ $valor('nome', $profissional?->nome) }}" maxlength="120" required></label>
        <label>Especialidade <input name="especialidade" value="{{ $valor('especialidade', $profissional?->especialidade) }}" maxlength="255"></label>
        <label>Ordem na vitrine <input type="number" name="ordem_vitrine" min="0" max="9999" value="{{ $valor('ordem_vitrine', $profissional?->ordem_vitrine ?? 0) }}" required><small class="ajuda">Números menores aparecem primeiro.</small></label>
        <div class="campo-completo">
            <label>Foto do profissional <input type="file" name="foto_profissional" accept="image/jpeg,image/png,image/webp"></label>
            <small class="ajuda">JPG, PNG ou WebP de até 5 MB.</small>
            @if($profissional?->imagem)
                <label class="marcacao"><input type="checkbox" name="remover_imagem" value="1" @checked($valor('remover_imagem', false))> Remover foto atual</label>
            @endif
        </div>
    </div>
    <fieldset class="vinculos">
        <legend>Serviços oferecidos</legend>
        @forelse($servicos as $item)
            <label class="marcacao"><input type="checkbox" name="servicos[]" value="{{ $item->id }}" @checked(in_array($item->id, (array) $vinculados))> {{ $item->nome }} @if(! $item->ativo) <small>(inativo)</small> @endif</label>
        @empty
            <p class="ajuda">Cadastre um serviço para vinculá-lo ao profissional.</p>
        @endforelse
    </fieldset>
    <input type="hidden" name="ativo" value="0">
    <label class="marcacao"><input type="checkbox" name="ativo" value="1" @checked($valor('ativo', $profissional?->ativo ?? true))> Exibir profissional na vitrine</label>
    <div class="acoes"><button class="botao principal">{{ $profissional ? 'Salvar profissional' : 'Cadastrar profissional' }}</button></div>
</form>
