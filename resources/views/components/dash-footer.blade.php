@props(['detailed' => false, 'showCta' => true])

    <footer class="dash-footer" id="contato">
        <div class="dash-wrap">
            @if($showCta)
                <div class="dash-footer-cta"><div><p class="dash-section-label">TEM UMA IDEIA EM MENTE?</p><a href="{{ route('contato') }}"><h2>VAMOS MOVER<br>O QUE VEM A SEGUIR.</h2><span aria-hidden="true">↗</span></a></div><span class="dash-footer-stamp dash-micro">ESTRATÉGIA<br>DESIGN<br>CÓDIGO<br><i>+</i></span></div>
            @endif
            @unless ($detailed)
            <div class="dash-footer-grid">
                <a class="dash-footer-brand" href="{{ route('inicio') }}" aria-label="Dash Brasil — início"><x-dash-mark /><span>dash<small>BRASIL / TECNOLOGIA</small></span></a>
                <p>Transformando ideias<br>em realidade digital.<br><span>Tatuí, SP · Brasil</span></p>
                <div><span class="dash-micro">EXPLORE</span><a href="{{ route('sobre') }}">Sobre a Dash ↗</a><a href="{{ route('servicos') }}">Nossas soluções ↗</a></div>
                <div><span class="dash-micro">VAMOS CONVERSAR</span><a href="mailto:dashbrasilds@gmail.com">dashbrasilds@gmail.com ↗</a><a href="https://wa.me/5515998198163" target="_blank" rel="noopener">WhatsApp ↗</a><a href="https://www.instagram.com/brasildash_/" target="_blank" rel="noopener">Instagram ↗</a></div>
            </div>
            @endunless
            @if ($detailed)
                <div class="dash-footer-details">
                    <div><a class="dash-footer-brand" href="{{ route('inicio') }}" aria-label="Dash Brasil — início"><x-dash-mark /><span>dash<small>BRASIL / TECNOLOGIA</small></span></a><p>Estamos focados no desenvolvimento web, automações e soluções tecnológicas sob medida para empresas. Transformando ideias em realidade digital.</p><a href="https://www.instagram.com/brasildash_/" aria-label="Instagram">Instagram</a><a href="https://wa.me/5515998198163" target="_blank" rel="noreferrer" aria-label="WhatsApp">WhatsApp</a></div>
                    <div><h3>Links Rápidos</h3><a href="{{ route('inicio') }}">Home</a><a href="{{ route('sobre') }}">Sobre</a><a href="{{ route('servicos') }}">Serviços</a><a href="{{ route('contato') }}">Contato</a></div>
                    <div><h3>Contato</h3><p>Tatuí, SP - Brasil</p><a href="mailto:dashbrasilds@gmail.com">dashbrasilds@gmail.com</a><a href="tel:+5515998198163">(15) 99819-8163</a><p>Seg-Sex: 9h às 18h</p></div>
                    <div><h3>Deixe o seu feedback</h3><p>Queremos saber o que você achou sobre nosso serviço. Ajude a nossa equipe com sua avaliação.</p>
                        <form class="dash-feedback" action="{{ route('contato') }}" method="GET">
                            <label for="feedback-message">Seu feedback</label><input id="feedback-message" type="text" placeholder="Seu feedback" required>
                            <label for="feedback-name">Seu nome completo</label><input id="feedback-name" type="text" placeholder="Seu nome completo" required>
                            <button class="dash-button" type="submit">Enviar Mensagem</button>
                        </form>
                    </div>
                </div>
                <p class="dash-footer-copyright">&copy; 2026 Todos os direitos reservados | Desenvolvido por <a href="{{ route('inicio') }}">Dash Brasil</a></p>
            @endif
            <div class="dash-footer-baseline dash-micro"><span>© {{ date('Y') }} DASH BRASIL</span><span>FEITO DE IDEIAS. MOVIDO POR PESSOAS.</span><a href="#nav">VOLTAR AO TOPO ↑</a></div>
        </div>
        <div class="dash-wrap"><x-playground-trigger /></div>
        <div class="dash-footer-landscape" aria-hidden="true">
            <svg viewBox="0 0 1440 180" preserveAspectRatio="none"><defs><pattern id="dash-terrain" width="8" height="5" patternUnits="userSpaceOnUse"><path d="M0 4L8 1" stroke="currentColor" stroke-width=".5"/></pattern></defs><path d="M0 119L65 108 114 126 180 88 218 98 300 62 350 90 420 109 496 80 556 88 634 28 678 43 710 20 760 56 810 62 860 102 930 88 980 106 1060 71 1100 83 1180 44 1245 61 1300 102 1350 96 1440 128V180H0Z" fill="url(#dash-terrain)"/><g fill="none" stroke="currentColor" stroke-width=".6"><path d="M0 119L65 108 114 126 180 88 218 98 300 62 350 90 420 109 496 80 556 88 634 28 678 43 710 20 760 56 810 62 860 102 930 88 980 106 1060 71 1100 83 1180 44 1245 61 1300 102 1350 96 1440 128"/><path d="M0 144Q200 80 420 140T850 130 1200 112 1440 148M0 155Q260 102 470 150T930 149 1440 160M0 170Q350 136 700 164T1440 174M556 88L630 108 650 82 710 20M634 28L660 65 698 79 760 56M1100 83L1180 44 1200 90 1245 61"/></g></svg>
        </div>
    </footer>
