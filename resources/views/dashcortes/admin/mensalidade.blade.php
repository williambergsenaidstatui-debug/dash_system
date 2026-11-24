@extends('dashcortes.admin.layout')
@section('title', 'Mensalidade')

@section('content')
    <div class="pilha">
        <section class="cartao pilha">
            <h2>Valor da assinatura</h2>
            <p>Valor atual: <strong>R$ {{ number_format($valor / 100, 2, ',', '.') }}</strong> por mês.</p>
            <p class="ajuda">O novo valor vale para todas as lojas nas próximas cobranças que forem criadas. Cobranças já geradas e períodos de acesso vigentes são preservados.</p>
            <form method="post" action="{{ route('dashcortes.admin.mensalidade.update') }}" class="pilha">
                @csrf
                @method('PATCH')
                <input type="hidden" name="valor_atual" value="{{ $valor }}">
                <div class="campos">
                    <label>Novo valor mensal em reais
                        <input name="valor_reais" inputmode="decimal" maxlength="10" placeholder="79,90"
                            value="{{ old('valor_reais', number_format($valor / 100, 2, ',', '')) }}" required>
                    </label>
                </div>
                <div class="acoes"><button type="submit" class="botao principal">Salvar novo valor</button></div>
            </form>
        </section>

        <section class="cartao pilha">
            <h2>Últimos reajustes</h2>
            @forelse($reajustes as $reajuste)
                @php($valores = json_decode($reajuste->alteracoes, true))
                <p class="admin-evento">
                    <strong>R$ {{ number_format($valores['de'] / 100, 2, ',', '.') }} → R$ {{ number_format($valores['para'] / 100, 2, ',', '.') }}</strong>
                    · {{ \Illuminate\Support\Carbon::parse($reajuste->created_at)->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}
                    · {{ $reajuste->name ?? 'Administrador' }}
                </p>
            @empty
                <p class="ajuda">Nenhum reajuste registrado.</p>
            @endforelse
        </section>
    </div>
@endsection
