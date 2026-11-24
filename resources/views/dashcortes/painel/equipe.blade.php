<p class="introducao">Cadastre os profissionais, vincule os serviços que cada um oferece e personalize o expediente de atendimento.</p>
<details class="cartao registro" @if($profissionais->isEmpty() || old('_painel_form') === 'profissional-novo') open @endif>
    <summary><strong>+ Novo profissional</strong></summary>
    @include('dashcortes.painel.form-profissional', ['profissional' => null])
</details>
<div class="pilha">
    @foreach($profissionais as $profissional)
        <details class="cartao registro" @if(in_array(old('_painel_form'), ['profissional-'.$profissional->id, 'horarios-'.$profissional->id], true)) open @endif>
            <summary>
                <span class="pessoa">
                    @if($profissional->imagem)<img src="{{ $profissional->imagem }}" alt="">@else<span class="avatar" aria-hidden="true">{{ mb_substr($profissional->nome, 0, 1) }}</span>@endif
                    <span><strong>{{ $profissional->nome }}</strong><small>{{ $profissional->especialidade ?: 'Profissional da loja' }}</small></span>
                </span>
                <span class="situacao @if($profissional->ativo) ativa @endif">{{ $profissional->ativo ? 'Ativo' : 'Inativo' }}</span>
            </summary>
            @include('dashcortes.painel.form-profissional')
            <details class="expediente-profissional" @if(old('_painel_form') === 'horarios-'.$profissional->id) open @endif>
                <summary><strong>Horários de {{ $profissional->nome }}</strong></summary>
                @include('dashcortes.painel.form-horarios')
            </details>
        </details>
    @endforeach
    @include('dashcortes.painel.paginacao', ['pagina' => $profissionais])
</div>
