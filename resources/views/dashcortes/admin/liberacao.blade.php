<details class="admin-liberacao" @if(old('tipo') === $tipo) open @endif>
    <summary>{{ $titulo }}</summary>
    <form method="post" action="{{ route('dashcortes.admin.lojas.assinatura', $loja) }}" class="pilha">
        @csrf
        <input type="hidden" name="tipo" value="{{ $tipo }}">
        <input type="hidden" name="vigencia_manual" value="{{ $loja->assinatura?->liberada_ate?->toDateString() ?? 'inicial' }}">
        <p class="ajuda">{{ $texto }}</p>
        @if($tipo === 'cortesia')
            <label>Duração da cortesia
                <select name="meses" required>
                    @for($mes = 1; $mes <= 12; $mes++)
                        <option value="{{ $mes }}" @selected((int) old('meses', 1) === $mes)>{{ $mes }} {{ $mes === 1 ? 'mês' : 'meses' }}</option>
                    @endfor
                </select>
            </label>
        @endif
        <label>Observação (opcional)
            <textarea name="observacao" maxlength="500" rows="2">{{ old('tipo') === $tipo ? old('observacao') : '' }}</textarea>
        </label>
        <button class="botao principal">{{ $titulo }}</button>
    </form>
</details>
