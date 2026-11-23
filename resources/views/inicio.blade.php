<x-dash-layout>
    <main id="conteudo">
        <section class="dash-hero dash-wrap" aria-labelledby="hero-title">
            <div class="dash-hero-index dash-micro"><span><i></i> Independentes por natureza. Digitais por essência.</span><span>EST. BRASIL / TATUÍ, SP</span></div>
            <div class="dash-hero-layout">
                <div class="dash-hero-copy">
                    <p class="dash-section-label"><span>01 /</span> Ideias em movimento</p>
                    <h1 id="hero-title">TECNOLOGIA<br>PARA MOVER<br><em>O SEU MUNDO.</em></h1>
                    <p class="dash-hero-description">Conectamos estratégia, design e código para transformar o que você imagina no que o seu negócio precisa.</p>
                    <div class="dash-hero-actions">
                        <a class="dash-button" href="{{ route('contato') }}">Vamos construir juntos <span aria-hidden="true">↗</span></a>
                        <a class="dash-link" href="{{ route('servicos') }}">Explore os serviços <span aria-hidden="true">↗</span></a>
                    </div>
                </div>
                <x-dash-logo-stage />
            </div>
            <div class="dash-hero-baseline dash-micro"><span>SITES / SISTEMAS / AUTOMAÇÕES</span><a href="#abordagem">Role para descobrir <span aria-hidden="true">↓</span></a><span>MENOS RUÍDO. MAIS DIREÇÃO.</span></div>
        </section>

        <section id="abordagem" class="dash-focus" aria-labelledby="focus-title">
            <div class="dash-wrap dash-blueprint">
                <div class="dash-blueprint-top dash-micro"><span>02 / Nosso ponto de partida</span><span>ESTRATÉGIA · DESIGN · CÓDIGO</span></div>
                <div class="dash-blueprint-layout">
                    <div class="dash-blueprint-aside"><h2 id="focus-title">TECNOLOGIA<br>QUE CONECTA<br>PESSOAS.</h2><p class="dash-blueprint-brand">DASH</p><span class="dash-micro">INOVAÇÃO · PERFORMANCE · FUTURO</span><p>Entendemos o seu mundo para construir o que vem a seguir.</p><a class="dash-link" href="{{ route('sobre') }}">Conheça a Dash ↗</a><span class="dash-micro">TECNOLOGIA<br>SEMPRE À FRENTE</span></div>
                    <div class="dash-blueprint-drawing" aria-hidden="true"><span>DASH</span><div class="dash-dimension dash-dimension-top">←────────────────────────────→</div><div class="dash-dimension dash-dimension-bottom">←────────→←────────→←────────→</div><i class="dash-blueprint-scan"></i><b class="dash-hatching"></b></div>
                </div>
                <div class="dash-blueprint-bottom dash-micro"><span>/////</span><span>DESENVOLVENDO SOLUÇÕES INTELIGENTES</span><span>⊕</span></div>
            </div>
        </section>

        <section id="solucoes" class="dash-services dash-wrap" aria-labelledby="services-title">
            <div class="dash-section-heading"><div><p class="dash-section-label"><span>03 /</span> O que fazemos</p><h2 id="services-title">SEU PRÓXIMO PASSO.<br><span>NOSSO PONTO DE CONEXÃO.</span></h2></div><p>Do primeiro clique à operação inteira.<br>Soluções pensadas para o seu momento.</p></div>
            <div class="dash-services-grid">
                <a href="{{ route('servicos') }}" class="dash-service">
                    <div class="dash-service-top dash-micro"><span>01 / PRESENÇA</span><span aria-hidden="true">↗</span></div>
                    <h3>Sites &<br>experiências digitais.</h3><p>Sua marca em uma experiência rápida, intuitiva e feita para conectar.</p>
                    <div class="dash-service-art dash-art-web" aria-hidden="true"><div class="dash-mini-browser"><span>● ● ●</span><div><i></i><b></b><b></b></div></div><div class="dash-mini-window">D /<span>IDEIAS<br>QUE CONECTAM.</span></div></div>
                    <span class="dash-service-bottom dash-micro">DESIGN / DESENVOLVIMENTO WEB <span aria-hidden="true">⊕</span></span>
                </a>
                <a href="{{ route('servicos') }}" class="dash-service">
                    <div class="dash-service-top dash-micro"><span>02 / OPERAÇÃO</span><span aria-hidden="true">↗</span></div>
                    <h3>Sistemas<br>sob medida.</h3><p>Mais controle, menos atrito. Plataformas que acompanham o seu negócio.</p>
                    <div class="dash-service-art dash-art-system" aria-hidden="true"><div class="dash-system-layer"></div><div class="dash-system-layer"></div><div class="dash-system-layer"><span>DASH / CORE</span><i>+</i></div><span class="dash-art-axis">SISTEMA CONECTADO — 02</span></div>
                    <span class="dash-service-bottom dash-micro">PLATAFORMAS / DASHBOARDS <span aria-hidden="true">⊕</span></span>
                </a>
                <a href="{{ route('servicos') }}" class="dash-service">
                    <div class="dash-service-top dash-micro"><span>03 / CONEXÃO</span><span aria-hidden="true">↗</span></div>
                    <h3>Automações<br>& integrações.</h3><p>Ferramentas conectadas. Processos fluidos. Mais tempo para o que importa.</p>
                    <div class="dash-service-art dash-art-connect" aria-hidden="true"><span class="dash-connect-node">01</span><span class="dash-connect-node">D /</span><span class="dash-connect-node">02</span><div class="dash-connect-line"></div><small>ENTRADA → CONEXÃO → POSSIBILIDADE</small></div>
                    <span class="dash-service-bottom dash-micro">INTEGRAÇÕES / FLUXOS DIGITAIS <span aria-hidden="true">⊕</span></span>
                </a>
            </div>
        </section>

        <section class="dash-work dash-wrap" aria-labelledby="work-title">
            <div class="dash-section-heading"><div><p class="dash-section-label"><span>04 /</span> Ideias que saíram do papel</p><h2 id="work-title">CÓDIGO QUE VIRA<br><span>EXPERIÊNCIA.</span></h2></div><a class="dash-button dash-button--outline" href="{{ route('servicos') }}">Conheça os serviços <span aria-hidden="true">↗</span></a></div>
            <div class="dash-project-grid">
                <a href="{{ route('servicos') }}" class="dash-project"><div class="dash-project-scene"><span class="dash-scene-label dash-micro">D / SISTEMAS DIGITAIS</span><div class="dash-screen"><div class="dash-screen-bar"><span>● ● ●</span><span>DASH / WORKSPACE</span><span>↗</span></div><img src="{{ asset('image.png') }}" alt="Interface de sistema desenvolvido pela Dash Brasil" loading="lazy"></div><span class="dash-scene-cross" aria-hidden="true">+</span></div><div class="dash-project-caption"><div><p class="dash-micro">SISTEMAS / DESENVOLVIMENTO</p><h3>Uma operação. Novas possibilidades.</h3></div><span aria-hidden="true">↗</span></div></a>
                <a href="{{ route('servicos') }}" class="dash-project"><div class="dash-project-scene dash-project-scene--light"><span class="dash-scene-label dash-micro">D / EXPERIÊNCIAS WEB</span><div class="dash-screen"><div class="dash-screen-bar"><span>● ● ●</span><span>WL CARS / WEB EXPERIENCE</span><span>↗</span></div><img src="{{ asset('wlcars.png') }}" alt="Site da WL Cars, projeto apresentado pela Dash Brasil" loading="lazy"></div><span class="dash-scene-cross" aria-hidden="true">+</span></div><div class="dash-project-caption"><div><p class="dash-micro">DESIGN / PRESENÇA DIGITAL</p><h3>Uma marca. Um novo ponto de partida.</h3></div><span aria-hidden="true">↗</span></div></a>
            </div>
        </section>

        <section class="dash-method" aria-labelledby="method-title">
            <div class="dash-wrap dash-method-layout">
                <div><p class="dash-section-label"><span>05 /</span> Do seu lado, em cada etapa</p><h2 id="method-title">PESSOAS.<br>IDEIAS.<br><span>MOVIMENTO.</span></h2><p>Sem complicar o que pode ser simples.<br>Uma conversa de cada vez, uma boa entrega de cada vez.</p></div>
                <ol class="dash-method-steps">
                    <li><span>01</span><div><h3>Primeiro, a gente escuta.</h3><p>Entendemos sua rotina, seus desafios e onde você quer chegar.</p></div><span aria-hidden="true">↗</span></li>
                    <li><span>02</span><div><h3>Depois, conecta os pontos.</h3><p>Desenhamos a experiência e definimos o caminho para construir.</p></div><span aria-hidden="true">↗</span></li>
                    <li><span>03</span><div><h3>E faz acontecer.</h3><p>Desenvolvemos, testamos e acompanhamos a solução no mundo real.</p></div><span aria-hidden="true">↗</span></li>
                </ol>
            </div>
        </section>

        <section class="dash-voices dash-wrap" aria-labelledby="voices-title">
            <div class="dash-voices-title"><p class="dash-section-label"><span>06 /</span> Conexões reais</p><h2 id="voices-title">QUEM CONSTRÓI<br><span>COM A GENTE.</span></h2></div>
            <div class="dash-voice-grid">
                <figure><span aria-hidden="true">“</span><blockquote>A Dash Brasil são muito profissionais, entregaram o projeto no prazo e com qualidade. A comunicação foi clara e eficiente, tornando a experiência de trabalhar com eles muito positiva.</blockquote><figcaption>Daniel Alves Dos Anjos</figcaption></figure>
                <figure><span aria-hidden="true">“</span><blockquote>A Dash Brasil é um exemplo de código bem aplicado e segurança em desenvolvimento web. Eles entregaram um projeto de alta qualidade, com atenção aos detalhes e seguindo as melhores práticas de programação. Recomendo fortemente seus serviços.</blockquote><figcaption>Vinicius Tardelli Leite</figcaption></figure>
                <figure><span aria-hidden="true">“</span><blockquote>A equipe foi fundamental para integrar nossas ferramentas e melhorar processos existentes. Tivemos acompanhamento do início até a entrega.</blockquote><figcaption>Carlos Oliveira</figcaption></figure>
            </div>
        </section>
    </main>

</x-dash-layout>
