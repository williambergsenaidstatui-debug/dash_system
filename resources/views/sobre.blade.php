<x-dash-layout title="Sobre Nós | Dash Brasil" page-class="dash-about" :detailed-footer="true" description="A Dash Brasil une estratégia, tecnologia e experiência do usuário para criar produtos digitais com clareza e propósito.">
    <main id="conteudo">
        <section class="dash-hero dash-wrap" aria-labelledby="about-title">
            <div class="dash-hero-index dash-micro"><span><i></i> Independentes por natureza. Digitais por essência.</span><span>EST. BRASIL / TATUÍ, SP</span></div>
            <div class="dash-hero-layout">
                <div class="dash-hero-copy">
                    <p class="dash-section-label"><span>01 /</span> Sobre nós</p>
                    <h1 id="about-title">Construímos soluções digitais <em>com clareza e propósito.</em></h1>
                    <p class="dash-hero-description">A Dash Brasil une estratégia, tecnologia e experiência do usuário para criar produtos digitais que funcionam bem no dia a dia e crescem junto com o negócio.</p>
                    <div class="dash-hero-actions"><a class="dash-button" href="#time">Conheça o time</a><a class="dash-link" href="{{ route('contato') }}">Vamos conversar</a></div>
                </div>
                <div class="dash-laptop-stage" data-laptop-stage role="img" aria-label="Notebook 3D personalizado da Dash, com acabamento grafite e logo na tela"><canvas aria-hidden="true"></canvas><span class="dash-micro">DASH / IDEIAS EM CONSTRUÇÃO</span></div>
            </div>
            <div class="dash-hero-baseline dash-micro"><span>ESTRATÉGIA / TECNOLOGIA / EXPERIÊNCIA</span><a href="#missao">Nossa essência <span aria-hidden="true">↓</span></a><span>MENOS RUÍDO. MAIS DIREÇÃO.</span></div>
        </section>

        <section id="missao" class="dash-focus" aria-labelledby="mission-title">
            <div class="dash-wrap dash-blueprint">
                <div class="dash-blueprint-top dash-micro"><span>02 / Nossa essência</span><span>CLAREZA · QUALIDADE · PARCERIA</span></div>
                <div class="dash-about-mission">
                    <div class="dash-blueprint-aside"><h2 id="mission-title">Nossa missão</h2><p>Ajudamos empresas a organizar processos, criar plataformas digitais e melhorar a forma como se relacionam com seus clientes. Nosso foco é transformar ideias em sistemas simples de usar, bonitos e fáceis de manter.</p></div>
                    <div class="dash-blueprint-drawing" aria-hidden="true"><span>DASH</span><div class="dash-dimension dash-dimension-top">←────────────────────────────→</div><div class="dash-dimension dash-dimension-bottom">←────────→←────────→←────────→</div><i class="dash-blueprint-scan"></i><b class="dash-hatching"></b></div>
                </div>
                <div class="dash-blueprint-bottom dash-micro"><span>/////</span><span>DESENVOLVENDO SOLUÇÕES INTELIGENTES</span><span aria-hidden="true">⊕</span></div>
            </div>
        </section>

        <section class="dash-services dash-wrap" aria-labelledby="thinking-title">
            <div class="dash-section-heading dash-about-thinking">
                <div><p class="dash-section-label"><span>03 /</span> Como pensamos</p><h2 id="thinking-title">Um bom produto digital<br><span>não precisa ser complicado.</span></h2></div>
                <p>Ele precisa resolver o problema certo, ter uma interface clara e entregar uma experiência consistente para quem usa.</p>
            </div>
            <div class="dash-services-grid">
                <article class="dash-service"><div class="dash-service-top dash-micro"><span>NOSSOS VALORES</span><span aria-hidden="true">+</span></div><h3>Clareza</h3><p>Traduzimos necessidades reais em soluções objetivas.</p><div class="dash-value-symbol" aria-hidden="true"><svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="60" cy="60" r="34"/><circle cx="60" cy="60" r="18"/><path d="M60 10v20m0 60v20M10 60h20m60 0h20"/><circle cx="60" cy="60" r="4" fill="currentColor"/></svg></div></article>
                <article class="dash-service"><div class="dash-service-top dash-micro"><span>NOSSOS VALORES</span><span aria-hidden="true">+</span></div><h3>Qualidade</h3><p>Cuidamos da estrutura, da interface e da experiência.</p><div class="dash-value-symbol" aria-hidden="true"><svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M60 12 96 26v29c0 25-18 42-36 53-18-11-36-28-36-53V26Z"/><path d="m40 59 14 14 28-30"/></svg></div></article>
                <article class="dash-service"><div class="dash-service-top dash-micro"><span>NOSSOS VALORES</span><span aria-hidden="true">+</span></div><h3>Parceria</h3><p>Trabalhamos perto do cliente para evoluir com o projeto.</p><div class="dash-value-symbol" aria-hidden="true"><svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m16 43 22-20 22 8 22-8 22 20-22 39-22 16-22-16Z"/><path d="m38 23 22 8-21 25 12 10 23-22 22 24M38 82l12-14m1 24 12-15m1 19 12-14"/></svg></div></article>
            </div>
        </section>

        <section class="dash-method" aria-labelledby="process-title">
            <div class="dash-wrap dash-method-layout">
                <div><p class="dash-section-label"><span>04 /</span> Como trabalhamos</p><h2 id="process-title">Do diagnóstico à entrega,<br><span>cada etapa tem intenção.</span></h2></div>
                <ol class="dash-method-steps">
                    <li><span>01</span><div><h3>Diagnóstico</h3></div><span aria-hidden="true">+</span></li>
                    <li><span>02</span><div><h3>Planejamento</h3></div><span aria-hidden="true">+</span></li>
                    <li><span>03</span><div><h3>Desenvolvimento</h3></div><span aria-hidden="true">+</span></li>
                    <li><span>04</span><div><h3>Entrega</h3></div><span aria-hidden="true">+</span></li>
                </ol>
            </div>
        </section>

        <x-time :editorial="true" />
    </main>
</x-dash-layout>
