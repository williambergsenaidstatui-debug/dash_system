@extends('dashcortes.admin.layout')
@section('title', $loja->nome)
@section('acoes')
    <div class="admin-acoes">
        <a class="botao secundario" href="{{ route('dashcortes.admin.index') }}">Voltar às lojas</a>
        <a class="botao secundario" href="{{ route('dashcortes.admin.chamados', ['loja_id' => $loja->id]) }}">Chamados da loja</a>
        <a class="botao secundario" href="#assinatura">Assinatura</a>
        @if($loja->estaDisponivel())
            <a class="botao secundario" href="{{ route('dashcortes.lojas.show', $loja) }}">Abrir vitrine ↗</a>
        @endif
    </div>
@endsection

@section('content')
    <div class="resumo admin-resumo">
        <div class="pilha">
            <section class="cartao pilha">
                <h2>Diagnóstico da loja</h2>
                <dl class="admin-dados">
                    <div><dt>Vitrine pública</dt><dd>{{ $loja->estaDisponivel() ? 'Disponível' : 'Indisponível' }}</dd></div>
                    <div><dt>Cadastro da loja</dt><dd>{{ $loja->ativo ? 'Ativo' : 'Suspenso' }}</dd></div>
                    <div><dt>Publicação</dt><dd>{{ $loja->publicado ? 'Publicada' : 'Aguardando publicação' }}</dd></div>
                    <div><dt>Acesso ao painel</dt><dd>{{ $loja->temAcessoAoPainel() ? 'Liberado' : 'Bloqueado pela assinatura' }}</dd></div>
                    <div><dt>Serviços ativos</dt><dd>{{ $servicos_ativos }}</dd></div>
                    <div><dt>Profissionais com serviço ativo</dt><dd>{{ $profissionais_com_servicos }} de {{ $profissionais_ativos }} ativos</dd></div>
                    <div><dt>Recebimento Asaas da loja</dt><dd>{{ $recebimento_configurado ? 'Chave cadastrada' : 'Sem chave cadastrada' }}</dd></div>
                    <div><dt>Preferência de pagamento</dt><dd>{{ ['local' => 'Na loja', 'online' => 'No app', 'ambos' => 'Cliente escolhe'][$loja->preferenciaPagamento()] }}</dd></div>
                </dl>
            </section>

            <section class="cartao pilha">
                <h2>Cobranças recentes</h2>
                @if($cobrancas->isEmpty())
                    <p class="ajuda">Nenhuma cobrança registrada.</p>
                @else
                    <div class="admin-tabela"><table role="table">
                        <thead role="rowgroup"><tr role="row"><th scope="col">Cobrança</th><th scope="col">Situação</th><th scope="col">Vencimento</th><th scope="col">Valor</th></tr></thead>
                        <tbody role="rowgroup">
                            @foreach($cobrancas as $cobranca)
                                <tr role="row">
                                    <td role="cell"><strong>#{{ $cobranca->id }} · {{ $cobranca->assinatura_id ? 'Assinatura' : 'Agendamento' }}</strong><small>{{ $cobranca->asaas_payment_id }}</small></td>
                                    <td role="cell"><span class="admin-rotulo" aria-hidden="true">Situação</span>{{ match($cobranca->status) {
                                        'pago' => 'Paga', 'pendente' => 'Pendente', 'revisao' => 'Em revisão', 'emitindo' => 'Em emissão',
                                        'vencida' => 'Vencida', 'processando' => 'Em processamento', 'estornado' => 'Estornada',
                                        'cancelada' => 'Cancelada', default => $cobranca->status,
                                    } }}</td>
                                    <td role="cell"><span class="admin-rotulo" aria-hidden="true">Vencimento</span>{{ $cobranca->vencimento_em->format('d/m/Y') }}</td>
                                    <td role="cell"><span class="admin-rotulo" aria-hidden="true">Valor</span>R$ {{ number_format($cobranca->valor_centavos / 100, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @endif
            </section>

            <section class="cartao pilha">
                <h2>Reservas pagas em revisão</h2>
                @forelse($reservas_em_revisao as $reserva)
                    <p>Agendamento #{{ $reserva->id }} · {{ $reserva->inicio->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</p>
                @empty
                    <p class="ajuda">Nenhuma reserva paga em revisão.</p>
                @endforelse
            </section>
        </div>
        <div class="pilha">
            <section class="cartao pilha">
                <h2>Responsável</h2>
                <div class="admin-texto">
                    <p><strong>{{ $responsavel->name }}</strong></p>
                    <p>{{ $responsavel->email }}</p>
                    @if($responsavel->telefone)<p>{{ $responsavel->telefone }}</p>@endif
                </div>
                @can('dashcortes.administrar')
                    <form method="post" action="{{ route('dashcortes.admin.lojas.acesso-temporario', $loja) }}" onsubmit="return confirm('Entrar na conta do responsável por até 10 minutos? A senha normal não será alterada.');">
                        @csrf
                        <button class="botao secundario">Acessar conta por 10 minutos</button>
                    </form>
                    <p class="ajuda">O acesso será registrado no histórico e retornará ao admin ao encerrar ou após 10 minutos.</p>
                @endcan
            </section>
            <section class="cartao pilha" id="assinatura">
                <div class="titulo-secao"><h2>Assinatura</h2><div class="admin-vigencia">@include('dashcortes.admin.vigencia')</div></div>
                @can('dashcortes.administrar')
                    <p class="ajuda">Novos períodos começam em {{ $loja->assinatura?->inicioDaExtensao()->format('d/m/Y') ?? today('America/Sao_Paulo')->format('d/m/Y') }}.</p>
                    @if($cobranca_em_aberto)
                        <p class="alerta admin-aviso">Há uma mensalidade em aberto no Asaas. Ela continua disponível para pagamento.</p>
                    @endif
                    @include('dashcortes.admin.liberacao', ['tipo' => 'mensalidade_manual', 'titulo' => 'Registrar mês pago', 'texto' => 'Confirma um pagamento recebido fora do Asaas e acrescenta um mês de acesso.'])
                    @include('dashcortes.admin.liberacao', ['tipo' => 'cortesia', 'titulo' => 'Conceder cortesia', 'texto' => 'Estende o acesso da loja pelo período selecionado.'])
                @endcan
            </section>
            <section class="cartao pilha">
                <h2>Histórico de liberações</h2>
                @forelse($historico as $registro)
                    @php($periodo = json_decode($registro->alteracoes, true))
                    <div class="admin-evento admin-texto">
                        <strong>{{ $registro->acao === 'cortesia' ? 'Cortesia' : 'Pagamento manual' }} · {{ $periodo['meses'] }} {{ $periodo['meses'] === 1 ? 'mês' : 'meses' }}</strong>
                        <p class="ajuda">{{ \Carbon\Carbon::parse($periodo['inicio'])->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($periodo['fim'])->format('d/m/Y') }} (data de expiração)</p>
                        <p class="ajuda">{{ $registro->name ?? 'Administrador' }} · {{ \Carbon\Carbon::parse($registro->created_at)->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</p>
                        @if($periodo['observacao'])<p>{{ $periodo['observacao'] }}</p>@endif
                    </div>
                @empty
                    <p class="ajuda">Nenhum pagamento manual ou cortesia registrado.</p>
                @endforelse
            </section>
            @can('dashcortes.administrar')
                <section class="cartao pilha">
                    <h2>Situação da loja</h2>
                    <p class="ajuda">{{ $loja->ativo ? 'Suspender a loja tira a vitrine do ar.' : 'Reativar a loja permite publicar a vitrine quando a assinatura estiver vigente.' }}</p>
                    <form method="post" action="{{ route('dashcortes.admin.lojas.situacao', $loja) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="ativo" value="{{ $loja->ativo ? 0 : 1 }}">
                        <button class="botao secundario">{{ $loja->ativo ? 'Suspender loja' : 'Reativar loja' }}</button>
                    </form>
                </section>
            @endcan
        </div>
    </div>
@endsection
