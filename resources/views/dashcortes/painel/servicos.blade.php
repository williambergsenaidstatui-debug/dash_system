<p class="introducao">Cadastre preços, duração e descrição. Os serviços ativos aparecem na vitrine.</p>
<details class="cartao registro" @if($servicos->isEmpty() || old('_painel_form') === 'servico-novo') open @endif>
    <summary><strong>+ Novo serviço</strong></summary>
    @include('dashcortes.painel.form-servico', ['servico' => null])
</details>
<div class="pilha">
    @foreach($servicos as $servico)
        <details class="cartao registro" @if(old('_painel_form') === 'servico-'.$servico->id) open @endif>
            <summary>
                <span><strong>{{ $servico->nome }}</strong><small>R$ {{ number_format($servico->preco_centavos / 100, 2, ',', '.') }} · {{ $servico->duracao_minutos }} min</small></span>
                <span class="situacao @if($servico->ativo) ativa @endif">{{ $servico->ativo ? 'Ativo' : 'Inativo' }}</span>
            </summary>
            @include('dashcortes.painel.form-servico')
        </details>
    @endforeach
    @include('dashcortes.painel.paginacao', ['pagina' => $servicos])
</div>
