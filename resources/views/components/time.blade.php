@props(['editorial' => false])

<section id="time" class="team-section {{ $editorial ? 'dash-team' : 'section-animate' }}" aria-labelledby="team-title">
    <div class="team-container">
        <div class="team-heading">
            @if ($editorial)
                <p class="dash-section-label"><span>05 /</span> Time</p>
                <h2 id="team-title">Especialistas para transformar ideias <span>em soluções digitais.</span></h2>
            @else
            <p class="projects-kicker">Time</p>
            <h3 class="projects-title" id="team-title">
                Especialistas para transformar ideias em solu&ccedil;&otilde;es digitais<span class="orange-dot">.</span>
            </h3>
            @endif
            <p>
                Um time enxuto, pr&oacute;ximo do cliente e focado em entregar tecnologia que funciona no dia a dia.
            </p>
        </div>

        <div class="team-grid">
            <article class="team-card {{ $editorial ? 'dash-service' : 'section-animate' }}">
                <img
                    class="team-avatar"
                    src="{{ asset('williamberg.jpeg') }}"
                    alt="Williamberg Concei&ccedil;&atilde;o Bispo"
                >

                <div class="team-card-body">
                    <h4>Williamberg Concei&ccedil;&atilde;o Bispo</h4>
                    <span>Desenvolvedor Full Stack</span>
                    <p>
                        Cria sistemas, APIs e integra&ccedil;&otilde;es com foco em performance e manuten&ccedil;&atilde;o.
                    </p>
                </div>

                <div class="team-social" aria-label="Redes de Williamberg Concei&ccedil;&atilde;o Bispo">
                    <a href="https://www.instagram.com/w.c.berg_?utm_source=qr&amp;stkn=MWFmMjNyMzRrY2Vjbw==" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="mailto:williamberg.senaidstatui@gmail.com" aria-label="E-mail">
                        <i class="fas fa-envelope"></i>
                    </a>
                    <a href="https://wa.me/5515998198163" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
            </article>

            <article class="team-card {{ $editorial ? 'dash-service' : 'section-animate' }}">
                <img
                    class="team-avatar"
                    src="{{ asset('lucas.jpeg') }}"
                    alt="Lucas Torres de Camargo"
                >

                <div class="team-card-body">
                    <h4>Lucas Torres de Camargo</h4>
                    <span>UI/UX Designer</span>
                    <p>
                        Planeja interfaces claras, responsivas e pensadas para a experi&ecirc;ncia do usu&aacute;rio.
                    </p>
                </div>

                <div class="team-social" aria-label="Redes de Lucas Rafael Torres de Camargo">
                    <a href="https://www.instagram.com/_lucastorresv?stkn=aTRvZDh0dnV5MjZj" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="mailto:lucastorres.senaidstatui@gmai.com" aria-label="E-mail">
                        <i class="fas fa-envelope"></i>
                    </a>
                    <a href="https://wa.me/5515998198163" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
            </article>

            <article class="team-card {{ $editorial ? 'dash-service' : 'section-animate' }}">
                <img
                    class="team-avatar"
                    src="{{ asset('leonardo.jpeg') }}"
                    alt="Leonardo Marin Vieira"
                >

                <div class="team-card-body">
                    <h4>Leonardo Marin Vieira</h4>
                    <span>API&acute;s & Backend</span>
                    <p>
                        Organiza escopo, prioridades e comunica&ccedil;&atilde;o para manter cada entrega no caminho certo.
                    </p>
                </div>

                <div class="team-social" aria-label="Redes de Leonardo Marin Vieira">
                    <a href="https://www.instagram.com/leomarinn.v?stkn=MTQ3dm51cm1xc2MzMg==" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="mailto:leomarin.senaidstatui@gmail.com" aria-label="E-mail">
                        <i class="fas fa-envelope"></i>
                    </a>
                    <a href="https://wa.me/5515998198163" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
            </article>

            <article class="team-card {{ $editorial ? 'dash-service' : 'section-animate' }}">
                <img
                    class="team-avatar"
                    src="{{ asset('erik.jpeg') }}"
                    alt="Eric Dias"
                >

                <div class="team-card-body">
                    <h4>Eric Dias</h4>
                    <span>Sistemas web</span>
                    <p>
                        Desenvolve aplica&ccedil;&otilde;es web modernas, integra funcionalidades e otimiza processos.
                    </p>
                </div>

                <div class="team-social" aria-label="Redes de Eric Dias">
                    <a href="https://www.instagram.com/ericdiaas0?stkn=MTZweHNkaG1md25ycA==" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="mailto:ericdias.senaidstatui@gmail.com" aria-label="E-mail">
                        <i class="fas fa-envelope"></i>
                    </a>
                    <a href="https://wa.me/5515998198163" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
            </article>
        </div>
    </div>
</section>
