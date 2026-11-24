@php
    $formulario = 'servico-'.($servico?->id ?? 'novo');
    $valor = fn ($campo, $padrao) => old('_painel_form') === $formulario ? old($campo, $padrao) : $padrao;
@endphp
<form class="registro-conteudo" method="post" action="{{ $servico ? route('dashcortes.painel.servicos.update', [$loja, $servico->id]) : route('dashcortes.painel.servicos.store', $loja) }}">
    @csrf
    @if($servico) @method('PUT') @endif
    <input type="hidden" name="_painel_form" value="{{ $formulario }}">
    <div class="campos">
        <label class="campo-completo">Nome <input name="nome" value="{{ $valor('nome', $servico?->nome) }}" maxlength="120" required></label>
        <label>Preço (R$) <input name="preco_reais" inputmode="decimal" value="{{ $valor('preco_reais', $servico ? number_format($servico->preco_centavos / 100, 2, ',', '') : '') }}" placeholder="50,00" required></label>
        <label>Duração (min) <input name="duracao_minutos" type="number" min="5" max="720" value="{{ $valor('duracao_minutos', $servico?->duracao_minutos ?? 30) }}" required></label>
        <label class="campo-completo">Descrição <textarea name="descricao" rows="3" maxlength="3000">{{ $valor('descricao', $servico?->descricao) }}</textarea></label>
    </div>
    <input type="hidden" name="ativo" value="0">
    <label class="marcacao"><input type="checkbox" name="ativo" value="1" @checked($valor('ativo', $servico?->ativo ?? true))> Exibir serviço na vitrine</label>
    <div class="acoes"><button class="botao principal">{{ $servico ? 'Salvar serviço' : 'Cadastrar serviço' }}</button></div>
</form>
