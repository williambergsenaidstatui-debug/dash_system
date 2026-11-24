@extends('dashcortes.loja-layout')
@push('scripts')
    <script src="{{ asset('dashcortes-assets/storefront/agendar.js') }}?v={{ filemtime(public_path('dashcortes-assets/storefront/agendar.js')) }}" defer></script>
@endpush

@section('content')
    @php
        $capa = $loja->capaDaVitrine();
        $hoje = now('America/Sao_Paulo')->toDateString();
        $telefone = preg_replace('/[^\d+]/', '', $loja->telefone ?? '');
        $formasPagamento = $loja->formasPagamentoDisponiveis();
        $onlineDisponivel = in_array('online', $formasPagamento, true);
        $opcoesPagamento = [];
        if ($loja->preferenciaPagamento() !== 'online') {
            $opcoesPagamento['local'] = ['Pagar na loja', 'Pague no dia do atendimento.', true];
        }
        if ($loja->pagamento_antecipado) {
            $opcoesPagamento['pix'] = ['Pix', 'Pague com QR Code ou Pix copia e cola.', $onlineDisponivel];
            $opcoesPagamento['cartao'] = ['Cartão de crédito', 'Pague na página segura do Asaas.', $onlineDisponivel];
        }
        $padraoPagamento = in_array('local', $formasPagamento, true) ? 'local' : 'pix';
        $escolhaPagamento = old('forma_pagamento', $padraoPagamento);
        if (! is_string($escolhaPagamento) || ! ($opcoesPagamento[$escolhaPagamento][2] ?? false)) {
            $escolhaPagamento = $padraoPagamento;
        }
    @endphp
    <div class="container storefront-home">
        <section class="hero {{ $capa ? 'hero-com-foto' : 'hero-sem-foto' }}">
            @if($capa)
                <img class="hero-image" src="{{ $capa }}" alt="" fetchpriority="high" style="object-position: {{ $loja->foco_capa_x ?? 50 }}% {{ $loja->foco_capa_y ?? 50 }}%">
            @endif
            <div class="hero-copy">
                <h1>{{ $loja->frase_vitrine ?: $loja->nome }}</h1>
                <p class="hero-brand-name">{{ $loja->frase_vitrine ? $loja->nome : ($loja->tipo === 'salao' ? 'Salão de beleza' : 'Barbearia') }}</p>
                @if($loja->descricao)<p>{{ $loja->descricao }}</p>@endif
                <div class="hero-actions">
                    @if($loja->servicos->isNotEmpty()) <a class="button button-gold" href="#servicos">Reservar horário <span aria-hidden="true">↗</span></a> @endif
                    @if($loja->endereco || $loja->horarios_funcionamento || $loja->profissionais->isNotEmpty() || $loja->telefone)
                        <a class="button button-outline" href="#informacoes">Informações da loja</a>
                    @endif
                </div>
            </div>
        </section>

        <div class="store-strip" id="informacoes">
            @if($loja->endereco)<span><b aria-hidden="true">⌖</b>{{ $loja->endereco }}</span>@endif
            @if($loja->horarios_funcionamento)
                @inject('horariosLoja', 'App\DashCortes\Services\HorariosLojaService')
                @php($expedienteHoje = $horariosLoja->periodos($loja, $hoje))
                <span><b aria-hidden="true">◷</b>Hoje, {{ collect($expedienteHoje)->map(fn ($p) => $p['inicio'].'–'.$p['fim'])->join(', ') ?: 'Fechado' }}</span>
            @endif
            @if($telefone)<a href="tel:{{ $telefone }}">{{ $loja->telefone }}</a>@endif
        </div>

        @if($loja->servicos->isEmpty())
            <p class="notice booking-empty" id="servicos">Nenhum serviço disponível para agendamento no momento.</p>
        @else
            <section class="showcase" id="servicos">
            <form id="agendamento" class="booking" method="post" action="{{ route('dashcortes.lojas.agendar', $loja) }}"
                data-availability="{{ route('dashcortes.lojas.disponibilidade', $loja) }}"
                data-login="{{ route('dashcortes.lojas.login', $loja) }}" data-guest="{{ auth('dashcortes')->guest() ? 'true' : 'false' }}"
                data-customer="{{ auth('dashcortes')->user()?->papel === 'cliente' ? 'true' : 'false' }}"
                data-today="{{ $hoje }}">
                @csrf
                <input type="hidden" name="profissional_id" id="profissional" value="{{ old('profissional_id') }}">
                <input type="hidden" name="inicio" id="inicio" value="{{ old('inicio') }}">
                <div class="booking-content">
                    <div class="booking-header" hidden>
                        <button class="text-button" id="voltar" type="button" aria-label="Voltar">←</button>
                        <span>Agendamento</span>
                    </div>
                    <ol class="steps" aria-label="Etapas do agendamento">
                        <li data-step="0" aria-current="step"><span>1</span> Serviços</li>
                        <li data-step="1"><span>2</span> Horário</li>
                        <li data-step="2"><span>3</span> Revisão</li>
                    </ol>

                    <section class="stage service-stage" data-stage="0">
                        <h2 tabindex="-1">Escolha seu serviço</h2>
                        <p class="muted">Selecione um serviço para ver os horários disponíveis.</p>
                        <div class="service-grid">
                            @foreach($loja->servicos as $servico)
                                <label class="service {{ $servico->id === ($loja->servicoDestaque?->id ?? $loja->servicos->first()->id) ? 'service-featured' : '' }}">
                                    <input class="choice-input" type="checkbox" name="servicos[]" value="{{ $servico->id }}" data-price="{{ $servico->preco_centavos }}"
                                        data-professionals="{{ implode(',', $profissionaisPorServico[$servico->id] ?? []) }}"
                                        data-minutes="{{ $servico->duracao_minutos }}" data-name="{{ $servico->nome }}" @checked(in_array($servico->id, old('servicos', [])))>
                                    <span class="service-info">
                                        <strong>{{ $servico->nome }}</strong>
                                        @if($servico->descricao) <span class="service-description">{{ $servico->descricao }}</span> @endif
                                        <span class="service-duration">{{ $servico->duracao_minutos }} min</span>
                                    </span>
                                    <span class="service-price">R$ {{ number_format($servico->preco_centavos / 100, 2, ',', '.') }}</span>
                                    <span class="check" aria-hidden="true"></span>
                                </label>
                            @endforeach
                        </div>
                        <button class="button button-gold" type="button" data-continuar-reserva hidden>Escolher horário →</button>
                    </section>

                    <section class="stage" data-stage="1" hidden>
                        <div class="booking-heading">
                            <h2 tabindex="-1">Escolha um horário</h2>
                            <button class="text-button" type="button" data-adicionar-servicos>＋ Adicionar serviços</button>
                        </div>
                        <p class="muted booking-selection" id="servicos-escolhidos"></p>
                        <label class="team" id="profissionais-reserva" hidden>
                            <span class="sr-only">Profissional</span>
                            <select></select>
                        </label>
                        <div class="date-field">
                            <label for="data">Data do atendimento</label>
                            <input type="date" id="data" min="{{ $hoje }}" value="{{ $hoje }}">
                        </div>
                        <div class="date-strip" id="datas" aria-label="Próximas datas"></div>
                        <div id="vagas" class="slots" role="group" aria-label="Horários disponíveis"></div>
                        <p class="muted" id="consulta" role="status" aria-live="polite"></p>
                        @error('inicio') <p class="notice" role="alert">{{ $message }}</p> @enderror
                    </section>

                    <section class="stage" data-stage="2" hidden>
                        <h2 tabindex="-1">Revise sua reserva</h2>
                        <p class="muted">Confira os dados antes de confirmar.</p>
                        <dl class="review">
                            <div><dt>Estabelecimento</dt><dd>{{ $loja->nome }}</dd></div>
                            <div><dt>Serviços</dt><dd id="revisao-servicos"></dd></div>
                            <div><dt>Profissional</dt><dd id="revisao-profissional"></dd></div>
                            <div><dt>Data e horário</dt><dd id="revisao-horario"></dd></div>
                        </dl>
                        <fieldset class="booking-payment" data-formas-pagamento data-disponivel="{{ $formasPagamento ? 'true' : 'false' }}">
                            <legend>Forma de pagamento</legend>
                            @foreach($opcoesPagamento as $valor => [$titulo, $descricao, $disponivel])
                                <label>
                                    <input type="radio" name="forma_pagamento" value="{{ $valor }}" @checked($disponivel && $escolhaPagamento === $valor) @disabled(! $disponivel) required>
                                    <span><strong>{{ $titulo }}</strong><small>{{ $disponivel ? $descricao : 'Indisponível no momento.' }}</small></span>
                                </label>
                            @endforeach
                            @if($loja->pagamento_antecipado && ! $onlineDisponivel)
                                <p class="notice">O pagamento online estará disponível quando a loja ativar o Asaas.</p>
                            @endif
                        </fieldset>
                        <p class="booking-free" data-pagamento-gratuito hidden>Agendamento gratuito.</p>
                        @guest <p class="notice">Entre ou crie uma conta para confirmar seu agendamento.</p> @endguest
                        @auth
                            @cannot('dashcortes.cliente') <p class="notice">Entre com uma conta de cliente para agendar.</p> @endcannot
                        @endauth
                    </section>
                    <noscript><p class="notice">Ative o JavaScript para consultar os horários e fazer a reserva.</p></noscript>
                </div>

                <aside class="summary" aria-label="Resumo do agendamento">
                    <div class="summary-top">
                        <span class="summary-symbol" aria-hidden="true">✂</span>
                        <div><h3>Seu agendamento</h3><p>{{ $loja->nome }}</p></div>
                    </div>
                    <ul class="summary-items" id="resumo-itens"></ul>
                    <p class="summary-empty muted" id="resumo-vazio">Selecione seus serviços para começar.</p>
                    <div class="summary-total" aria-live="polite">
                        <div><span>Total</span><small id="resumo-duracao">0 min</small></div>
                        <strong id="resumo-total">R$ 0,00</strong>
                    </div>
                    <button id="avancar" class="button button-gold" type="button" disabled>Escolher horário <span aria-hidden="true">→</span></button>
                </aside>
            </form>
            @if($loja->profissionais->isNotEmpty())
                <aside class="showcase-team" id="equipe">
                    @php($profissionalDestaque = $loja->profissionais->first())
                    @if($profissionalDestaque->imagem)
                        <img src="{{ $profissionalDestaque->imagem }}" alt="{{ $profissionalDestaque->nome }}" loading="lazy">
                    @else
                        <div class="showcase-avatar" aria-hidden="true">{{ mb_substr($profissionalDestaque->nome, 0, 1) }}</div>
                    @endif
                    <div>
                        <h3>{{ $profissionalDestaque->nome }}</h3>
                        @if($profissionalDestaque->especialidade)<p>{{ $profissionalDestaque->especialidade }}</p>@endif
                        <a href="#equipe-completa">Conhecer a equipe <span aria-hidden="true">→</span></a>
                    </div>
                </aside>
            @endif
            </section>
        @endif

        @if($loja->horarios_funcionamento || $loja->profissionais->isNotEmpty() || $loja->telefone)
            @inject('horariosLoja', 'App\DashCortes\Services\HorariosLojaService')
            <div class="store-details">
                @if($loja->horarios_funcionamento || $loja->telefone)
                    <section class="store-info store-opening">
                        @if($capa)
                            <img class="store-opening-photo" src="{{ $capa }}" alt="Ambiente de {{ $loja->nome }}" loading="lazy" style="object-position: {{ $loja->foco_capa_x ?? 50 }}% {{ $loja->foco_capa_y ?? 50 }}%">
                        @endif
                        <div class="store-opening-content">
                        @if($loja->horarios_funcionamento)
                            <h2>Horário de funcionamento</h2>
                            @include('dashcortes.loja-horarios', ['dias' => $loja->horarios_funcionamento['dias'] ?? []])
                        @endif
                        @if($loja->telefone)
                            <div class="store-contact">
                                @if($loja->horarios_funcionamento)<h3>Contato</h3>@else<h2>Contato</h2>@endif
                                @if($telefone)
                                    <a href="tel:{{ $telefone }}">{{ $loja->telefone }}</a>
                                @else
                                    <p>{{ $loja->telefone }}</p>
                                @endif
                            </div>
                        @endif
                        </div>
                    </section>
                @endif
                @if($loja->profissionais->isNotEmpty())
                    <section class="store-info team-section" id="equipe-completa">
                        <h2>Nossa equipe</h2>
                        <ul class="store-team" tabindex="0" aria-label="Profissionais da loja">
                            @foreach($loja->profissionais as $profissional)
                                <li>
                                    <div class="store-person">
                                        @if($profissional->imagem)
                                            <img src="{{ $profissional->imagem }}" alt="" loading="lazy">
                                        @else
                                            <span aria-hidden="true">{{ mb_substr($profissional->nome, 0, 1) }}</span>
                                        @endif
                                        <div>
                                            <h3>{{ $profissional->nome }}</h3>
                                            @if($profissional->especialidade)<p class="muted">{{ $profissional->especialidade }}</p>@endif
                                        </div>
                                    </div>
                                    @if($loja->horarios_funcionamento)
                                        @if($profissional->horarios_funcionamento)
                                            <details>
                                                <summary>Ver horário semanal</summary>
                                                @include('dashcortes.loja-horarios', ['dias' => $horariosLoja->expedienteSemanal($loja, $profissional)])
                                            </details>
                                        @else
                                            <p class="muted store-person-hours">Segue o horário da loja</p>
                                        @endif
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @endif
    </div>
@endsection
