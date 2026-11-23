@php
    $visualProjects = $projects->filter(fn ($project) => !empty($project->images))->values();
    $orderedProjects = $visualProjects->concat($projects->filter(fn ($project) => empty($project->images)))->values();
    // Fill the visible area even with a short catalog; always finish a sequence
    // before repeating it, keeping the two-column seam aligned for odd counts.
    $montageRepeats = (int) ceil(6 / max(1, $visualProjects->count()));
    if (($visualProjects->count() * $montageRepeats) % 2 !== 0) $montageRepeats *= 2;
    $montageDuration = max(36, $visualProjects->count() * $montageRepeats / 2 * 12);
@endphp
<x-dash-layout title="Serviços | Dash Brasil" page-class="dash-services-page" :detailed-footer="true" :footer-cta="false">
    <main id="conteudo">
        <section class="services-hero" aria-labelledby="services-hero-title">
            <div class="dash-wrap">
                <div class="dash-hero-index dash-micro"><span><i></i> Independentes por natureza. Digitais por essência.</span><span>DASH / SERVIÇOS DIGITAIS</span></div>
                <div class="services-hero-grid">
                    <div class="services-hero-copy">
                        <p class="dash-section-label"><span>01 /</span> Ideias em movimento</p>
                        <h1 id="services-hero-title">CADA NEGÓCIO.<br><em>UM NOVO<br>MOVIMENTO.</em></h1>
                        <p class="services-hero-description">Seu próximo site. Um sistema que faz sentido. Ferramentas que se conectam.<br>O movimento começa pelo que você precisa.</p>
                        <div class="dash-hero-actions"><a class="dash-button" href="#configurador">Encontrar minha solução</a><a class="dash-link" href="#trabalhos">Explorar serviços</a></div>
                        <div class="services-hero-disciplines dash-micro"><span>SITES</span><span>SISTEMAS</span><span>AUTOMAÇÕES</span><span>INTEGRAÇÕES</span></div>
                    </div>
                    <div class="services-montage" data-services-montage aria-label="Interfaces reais desenvolvidas pela Dash" style="--montage-duration: {{ $montageDuration }}s;">
                        <span class="montage-coordinate dash-micro">ESTRATÉGIA + DESIGN + CÓDIGO</span>
                        <div class="montage-window">
                            <div class="montage-plane">
                                @if($visualProjects->isNotEmpty())
                                    <div class="montage-reel">
                                        @for($copy = 0; $copy < 2; $copy++)
                                            <div class="montage-sequence" @if($copy > 0) aria-hidden="true" @endif>
                                                @for($repeat = 0; $repeat < $montageRepeats; $repeat++)
                                                    @foreach($visualProjects as $project)
                                                        <x-montage-screen :project="$project" :duplicate="$copy > 0 || $repeat > 0" />
                                                    @endforeach
                                                @endfor
                                            </div>
                                        @endfor
                                    </div>
                                @else
                                    <div class="montage-empty"><x-dash-mark /><span>IDEIAS.<br>CÓDIGO.<br>MOVIMENTO.</span><a class="dash-button" href="{{ route('contato') }}">Falar conosco</a></div>
                                @endif
                            </div>
                        </div>
                        <div class="montage-note dash-micro"><i></i><span>IDEIAS QUE JÁ SAÍRAM DO PAPEL</span>@if($visualProjects->isNotEmpty())<button type="button" data-montage-pause aria-pressed="false" aria-label="Pausar movimento das imagens">Pausar</button>@endif</div>
                        <span class="montage-cross" aria-hidden="true">+</span>
                    </div>
                </div>
                <div class="services-hero-baseline dash-micro"><span>DO PRIMEIRO CLIQUE À OPERAÇÃO INTEIRA.</span><a href="#trabalhos">Explore o que vem a seguir <span aria-hidden="true">↓</span></a></div>
            </div>
        </section>
        <x-services-experience :projects="$orderedProjects" :services="$services" />
        <section class="services-final dash-wrap" aria-labelledby="services-final-title">
            <p class="dash-section-label"><span>07 /</span> Seu próximo movimento</p>
            <div class="services-final-grid"><div><h2 id="services-final-title">VOCÊ TRAZ O DESAFIO.<br><span>A GENTE<br>CONSTRÓI JUNTO.</span></h2><p>Conte como sua empresa funciona.<br>Vamos encontrar o próximo passo.</p></div><a class="services-final-contact" href="{{ route('contato') }}"><span class="dash-micro">DA IDEIA À CONVERSA</span><strong>Vamos<br>conversar.</strong><span class="services-contact-symbol" aria-hidden="true">↗</span></a></div>
        </section>
    </main>
</x-dash-layout>
