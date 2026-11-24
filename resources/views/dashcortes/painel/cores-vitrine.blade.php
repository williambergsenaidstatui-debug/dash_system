@php
    $salvas = $loja->coresDaVitrine();
    $destaque = old('cor', $salvas->destaque);
    $fundo = old('cor_fundo', $salvas->fundo);
    $texto = old('cor_texto', $salvas->texto);
    $texto = is_string($texto) && preg_match(\App\DashCortes\Services\CoresVitrine::HEX, $texto) ? strtolower($texto) : $salvas->texto;
    $cores = new \App\DashCortes\Services\CoresVitrine(
        is_string($destaque) ? $destaque : $salvas->destaque,
        is_string($fundo) ? $fundo : $salvas->fundo,
        $texto,
    );
@endphp
<form class="cartao" id="cores" method="post" action="{{ route('dashcortes.painel.loja', $loja) }}" data-cores-vitrine>
    @csrf @method('PATCH')
    <h2>Cores do site</h2>
    <p class="ajuda">Personalize fundo, destaque e texto. Para manter a leitura, texto e fundo precisam ter contraste de pelo menos 4,5:1.</p>
    <div class="editor-cores">
        <div class="controles-cores">
            <label class="campo-cor">
                <input type="color" name="cor" value="{{ $cores->destaque }}" data-padrao="{{ $cores::DESTAQUE_PADRAO }}">
                <span><strong>Cor de destaque</strong><small>Botões, links e detalhes</small></span>
                <output aria-hidden="true">{{ strtoupper($cores->destaque) }}</output>
            </label>
            <label class="campo-cor">
                <input type="color" name="cor_fundo" value="{{ $cores->fundo }}" data-padrao="{{ $cores::FUNDO_PADRAO }}">
                <span><strong>Cor de fundo</strong><small>Página e cartões</small></span>
                <output aria-hidden="true">{{ strtoupper($cores->fundo) }}</output>
            </label>
            <label class="campo-cor">
                <input type="color" name="cor_texto" value="{{ $texto }}" data-padrao="{{ $cores::TEXTO_PADRAO }}" aria-describedby="contraste-cores">
                <span><strong>Cor do texto</strong><small>Títulos e textos da vitrine</small></span>
                <output aria-hidden="true">{{ strtoupper($texto) }}</output>
            </label>
            <p id="contraste-cores" class="ajuda" role="status" hidden>Contraste insuficiente. Ajuste a cor do texto ou do fundo para salvar.</p>
            <button type="button" class="botao discreto" data-restaurar-cores hidden>Restaurar cores padrão</button>
        </div>
        <div class="previa-cores" style="{{ $cores->css() }}" data-previa-cores aria-label="Prévia das cores">
            <span class="previa-cores-rotulo">Prévia da vitrine</span>
            <div class="previa-cores-cartao">
                <strong>{{ $loja->nome }}</strong>
                <span class="previa-cores-link">Ver serviços</span>
                <span class="previa-cores-botao">Agendar horário</span>
            </div>
        </div>
    </div>
    <div class="acoes"><button type="submit" class="botao principal">Salvar cores</button></div>
</form>
