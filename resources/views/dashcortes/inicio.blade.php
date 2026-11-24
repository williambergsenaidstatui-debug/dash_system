<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101010">
    <meta name="description" content="Crie uma página de agendamento para sua barbearia ou salão. Compartilhe seu link, organize os horários e acompanhe as reservas no DashCortes.">
    <title>DashCortes | Agendamento para barbearias e salões</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('dashcortes-assets/logo-d7.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('dashcortes-assets/marketing/inicio.css') }}?v={{ filemtime(public_path('dashcortes-assets/marketing/inicio.css')) }}">
    <link rel="stylesheet" href="{{ asset('dashcortes-assets/marketing/apresentacao.css') }}?v={{ filemtime(public_path('dashcortes-assets/marketing/apresentacao.css')) }}">
</head>
<body id="topo">
@include('dashcortes.partials.acesso-suporte')
@php
    $destino = auth('dashcortes')->check() ? route('dashcortes.conta') : route('dashcortes.empresa.cadastro');
    $acao = auth('dashcortes')->check() ? 'Acessar meu painel' : 'Criar minha página';
    $mensalidade = \App\DashCortes\Models\PrecoAssinatura::atual();
@endphp
<a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="{{ route('dashcortes.inicio') }}" aria-label="DashCortes, início">
            <img class="brand-icon" src="{{ asset('dashcortes-assets/logo-d7.png') }}" alt="" width="44" height="44">
            <span><em>Dash</em>Cortes</span>
        </a>
        <div class="header-actions">
            @guest <a class="login-link" href="{{ route('dashcortes.login') }}">Entrar</a> @endguest
            <a class="header-cta" href="{{ $destino }}">{{ $acao }}</a>
        </div>
        <nav aria-label="Navegação principal">
            <a href="#recursos">Recursos</a>
            <a href="#como-funciona">Como funciona</a>
            @if($mensalidade > 0)<a href="#assinatura">Assinaturas</a>@endif
            <a href="#duvidas">Dúvidas</a>
        </nav>
    </div>
</header>
<main id="conteudo">
    <section class="hero" aria-labelledby="principal">
        <img class="hero-photo" src="{{ asset('dashcortes-assets/marketing/capa.webp') }}" alt="" fetchpriority="high" width="1536" height="1024">
        <div class="hero-content">
            <p class="eyebrow">Agendamento para barbearias e salões</p>
            <h1 id="principal"><span>Estilo não se copia</span> <em>Se cria!</em></h1>
            <p class="hero-description">Seu negócio, sua página, seus horários.<br>Compartilhe seu link e deixe seus clientes escolherem o próximo atendimento.</p>
            <div class="hero-actions">
                <a href="{{ $destino }}">{{ $acao }} <span aria-hidden="true">↗</span></a>
                <a href="#como-funciona">Ver como funciona <span aria-hidden="true">↓</span></a>
            </div>
        </div>
    </section>

    <section class="resources section" id="recursos" aria-labelledby="recursos-titulo">
        <div class="wrap resources-grid">
            <div class="resources-photo" aria-hidden="true">
                <img src="{{ asset('dashcortes-assets/storefront/manela-interior.png') }}" alt="" loading="lazy" width="1672" height="941">
                <img src="{{ asset('dashcortes-assets/storefront/manela-interior.png') }}" alt="" loading="lazy" width="1672" height="941">
                <img src="{{ asset('dashcortes-assets/storefront/manela-interior.png') }}" alt="" loading="lazy" width="1672" height="941">
                <img src="{{ asset('dashcortes-assets/storefront/manela-interior.png') }}" alt="" loading="lazy" width="1672" height="941">
            </div>
            <div class="resources-content">
                <p class="eyebrow"><span></span> Recursos</p>
                <h2 id="recursos-titulo">Tudo para seu negócio funcionar melhor</h2>
                <div class="features">
                    <article>
                        <span class="feature-icon icon-link" aria-hidden="true"></span>
                        <div><h3>Um link para seu negócio</h3><p>Mostre serviços, preços e profissionais em uma página com o nome da sua barbearia ou salão.</p></div>
                    </article>
                    <article>
                        <span class="feature-icon icon-calendar" aria-hidden="true"></span>
                        <div><h3>Agenda por profissional</h3><p>Defina horários de trabalho, intervalos e bloqueios. Seus clientes veem os horários disponíveis.</p></div>
                    </article>
                    <article>
                        <span class="feature-icon icon-card" aria-hidden="true"></span>
                        <div><h3>Pagamento antecipado opcional</h3><p>Com o Asaas configurado, receba por Pix ou cartão e confirme a reserva após o pagamento.</p></div>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="showcase section" id="como-funciona" aria-labelledby="como-titulo">
        <div class="wrap showcase-grid">
            <div>
                <p class="eyebrow"><span></span> Como funciona</p>
                <h2 id="como-titulo">Seu link pronto para compartilhar</h2>
                <ol class="process">
                    <li><div><h3>Cadastre seu estabelecimento</h3><p>Escolha o endereço da sua página e adicione os serviços que oferece.</p></div></li>
                    <li><div><h3>Configure sua agenda</h3><p>Vincule os serviços aos profissionais e defina os horários de atendimento.</p></div></li>
                    <li><div><h3>Publique e compartilhe</h3><p>Envie o link aos clientes e acompanhe as novas reservas no painel.</p></div></li>
                </ol>
                <a class="button button-gold" href="{{ $destino }}">{{ $acao }} <span aria-hidden="true">↗</span></a>
            </div>
            <figure class="pole-photo"><img src="{{ asset('dashcortes-assets/marketing/barber-pole.png') }}" alt="Poste clássico de barbearia" loading="lazy" width="480" height="640"></figure>
        </div>
    </section>

    @if($mensalidade > 0)
        <section class="plan section" id="assinatura" aria-labelledby="assinatura-titulo">
            <div class="wrap plan-grid"><div>
                <p class="eyebrow"><span></span> Assinatura</p>
                <h2 id="assinatura-titulo">Sua página e sua agenda</h2>
                <p>Página de agendamento, serviços, equipe e gestão de reservas em uma mensalidade.</p>
            </div>
            <div class="plan-action">
                <p><strong>R$ {{ number_format($mensalidade / 100, 2, ',', '.') }}</strong> por mês</p>
                <a class="button button-gold" href="{{ $destino }}">{{ $acao }} <span aria-hidden="true">↗</span></a>
            </div></div>
        </section>
    @endif

    <section class="faq section" id="duvidas" aria-labelledby="faq-titulo">
        <div class="wrap faq-grid"><div>
            <p class="eyebrow"><span></span> Dúvidas</p>
            <h2 id="faq-titulo">Perguntas frequentes</h2>
        </div>
        <div class="questions">
            <details><summary>Como os clientes fazem uma reserva?</summary><p>Eles abrem o link do estabelecimento no navegador, escolhem um horário e entram ou criam uma conta para confirmar a reserva.</p></details>
            <details><summary>Posso usar com mais de um profissional?</summary><p>Sim. Cada profissional pode ter seus próprios serviços, horários e bloqueios.</p></details>
            <details><summary>Como meus clientes encontram minha página?</summary><p>Você compartilha o link diretamente, por exemplo no WhatsApp, na bio do Instagram ou em um QR Code impresso.</p></details>
            <details><summary>O pagamento online é obrigatório?</summary><p>Você pode receber no estabelecimento. Se quiser cobrar antecipadamente, configure a integração com o Asaas para oferecer Pix ou cartão.</p></details>
        </div></div>
    </section>

    <section class="wrap closing" aria-labelledby="comecar-titulo">
        <div><h2 id="comecar-titulo">Crie o link de agendamento do seu negócio</h2><p>Comece cadastrando sua barbearia ou salão.</p></div>
        <a class="button button-gold" href="{{ $destino }}">{{ $acao }} <span aria-hidden="true">↗</span></a>
    </section>
</main>
<footer class="site-footer">
    <div class="wrap footer-inner">
        <a class="brand" href="#topo"><img class="brand-icon" src="{{ asset('dashcortes-assets/logo-d7.png') }}" alt="" width="35" height="35"><span><em>Dash</em>Cortes</span></a>
        <div class="footer-links">
            <a href="{{ route('dashcortes.privacidade') }}">Privacidade</a>
            <a href="{{ route('dashcortes.termos') }}">Termos</a>
            <a href="{{ auth('dashcortes')->check() ? route('dashcortes.conta') : route('dashcortes.login') }}">Acesso ao painel <span aria-hidden="true">↗</span></a>
        </div>
    </div>
</footer>
</body>
</html>
