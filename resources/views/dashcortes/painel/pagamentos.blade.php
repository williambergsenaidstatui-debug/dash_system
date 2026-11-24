<p class="introducao">Escolha como os clientes podem pagar pelos novos agendamentos.</p>
@php
    $configurado = $loja->recebimentoOnlineConfigurado();
    $chaveCadastrada = filled($loja->getRawOriginal('asaas_api_key'));
    $ambienteAsaas = \App\DashCortes\Services\AsaasService::ambienteDaChave();
    $preferencia = $loja->preferenciaPagamento();
    $opcoes = [
        'local' => ['Pagar na loja', 'O agendamento é confirmado na hora. O cliente paga no atendimento.'],
        'online' => ['Pagar no app', 'O cliente paga por Pix ou cartão. O horário é confirmado após a aprovação pelo Asaas.'],
        'ambos' => ['Cliente escolhe', 'O cliente pode pagar na loja ou escolher Pix ou cartão quando o Asaas estiver ativo.'],
    ];
@endphp
<div class="perfil-grid pagamentos-grid">
    <form class="cartao" method="post" action="{{ route('dashcortes.painel.preferencia-pagamento', $loja) }}">
        @csrf @method('PUT')
        <fieldset class="preferencias">
            <legend>Forma de pagamento</legend>
            @foreach($opcoes as $valor => [$titulo, $descricao])
                <label class="opcao-pagamento">
                    <input type="radio" name="preferencia_pagamento" value="{{ $valor }}" @checked(old('preferencia_pagamento', $preferencia) === $valor)
                        @disabled($valor === 'online' && ! $configurado) required>
                    <span><strong>{{ $titulo }}</strong><small>{{ $descricao }}</small></span>
                </label>
            @endforeach
        </fieldset>
        <div class="acoes"><button class="botao principal">Salvar preferência</button></div>
    </form>
    <aside class="cartao pagamento-asaas" aria-label="Recebimento no app">
        <h2>Recebimento no app</h2>
        <span class="situacao @if($configurado) ativa @endif">{{ $configurado ? 'Asaas conectado' : ($chaveCadastrada ? 'Chave cadastrada' : 'Asaas pendente') }}</span>
        @if($configurado)
            <p class="ajuda">Os pagamentos por Pix ou cartão são cobrados na conta Asaas da loja.</p>
        @elseif(config('dashcortes.recebimento') !== 'direto')
            <p class="ajuda">A plataforma ainda precisa habilitar o recebimento online.</p>
        @endif

        @if(session()->has('dashcortes_acesso_suporte'))
            <p class="ajuda">O responsável pela loja pode gerenciar a conexão na própria sessão.</p>
        @elseif(! $ambienteAsaas)
            <p class="ajuda">A plataforma precisa configurar o ambiente Asaas para aceitar chaves.</p>
        @elseif(! request()->isSecure() && ! (app()->environment('local') && $ambienteAsaas === 'hmlg'))
            <p class="ajuda">Abra o painel via HTTPS para conectar sua conta.</p>
        @else
            <p class="ajuda">
                Gere uma chave de {{ $ambienteAsaas === 'prod' ? 'produção' : 'teste (Sandbox)' }} na sua conta Asaas e cole abaixo.
                <a href="https://docs.asaas.com/docs/chaves-de-api" target="_blank" rel="noopener noreferrer">Como gerar a chave</a>
            </p>
            <form method="post" action="{{ route('dashcortes.painel.asaas.conectar', $loja) }}">
                @csrf @method('PUT')
                <label for="asaas-api-key">Chave de API do Asaas</label>
                <input id="asaas-api-key" name="asaas_api_key" type="password" autocomplete="new-password" spellcheck="false" maxlength="1024" required>
                <div class="acoes">
                    <button class="botao principal" type="submit">{{ $chaveCadastrada ? 'Atualizar chave Asaas' : 'Conectar conta Asaas' }}</button>
                </div>
            </form>
        @endif
    </aside>
</div>
