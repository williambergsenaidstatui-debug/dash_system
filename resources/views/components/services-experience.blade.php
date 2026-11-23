@props(['projects', 'services'])
<div class="services-progress" aria-hidden="true"><i></i></div>
<nav class="services-explore dash-wrap" aria-label="Explore os serviços">
    <span class="dash-micro">EXPLORE A DASH</span><a href="#configurador">Seu projeto</a><a href="#trabalhos">Serviços</a><a href="#solucoes">Soluções</a><a href="#processo">Processo</a><a href="#duvidas">Dúvidas</a>
</nav>
<section id="configurador" class="experience-config" x-data="{ needs: [] }" aria-labelledby="config-title">
    <div class="dash-wrap"><div class="experience-config-header"><p class="dash-section-label"><span>02 /</span> Uma ideia começa com uma escolha</p><span class="dash-micro">SEU NEGÓCIO → SUA SOLUÇÃO</span></div>
    <div class="experience-config-grid"><div><h2 id="config-title">O QUE VOCÊ<br>QUER <span>MOVER?</span></h2><p>Seu desafio primeiro. A tecnologia depois.<br>Selecione o que faz sentido para você.</p>
        <fieldset><legend class="sr-only">Necessidades do seu negócio</legend>
            @foreach(['site' => 'Criar ou renovar meu site', 'sistema' => 'Ter um sistema personalizado', 'automacao' => 'Automatizar tarefas', 'integracao' => 'Integrar ferramentas', 'seguranca' => 'Cuidar da segurança da aplicação'] as $value => $label)
                <label><input type="checkbox" value="{{ $value }}" x-model="needs"><span>{{ $label }}</span><span aria-hidden="true">+</span></label>
            @endforeach
        </fieldset>
    </div><div class="experience-recommendation" aria-live="polite" aria-atomic="true"><div class="recommendation-top"><p class="dash-section-label">SEU PONTO DE PARTIDA</p><span class="dash-micro" x-text="String(needs.length).padStart(2, '0') + ' / 05'">00 / 05</span></div>
        <div class="recommendation-empty" x-show="needs.length === 0"><span class="recommendation-mark" aria-hidden="true"><x-dash-mark /></span><h3>Uma solução começa<br>pela sua necessidade.</h3><p>Faça suas escolhas ao lado.<br>A gente conecta os pontos aqui.</p><span class="dash-micro">ESPERANDO SEU PRIMEIRO MOVIMENTO</span></div>
        <div x-show="needs.length > 0" x-cloak class="recommendation-result">
            <h3>Seu próximo<br>movimento.</h3>
            <div class="recommendation-services">
                <p x-show="needs.includes('site') || needs.includes('sistema')"><strong>Front-End</strong><span>Interfaces para apresentar sua marca ou usar seu sistema.</span></p>
                <p x-show="needs.includes('sistema') || needs.includes('automacao')"><strong>Back-End</strong><span>Regras, dados e processos personalizados.</span></p>
                <p x-show="needs.includes('integracao') || needs.includes('automacao')"><strong>APIs</strong><span>Conexão entre ferramentas e automação de fluxos.</span></p>
                <p x-show="needs.includes('seguranca')"><strong>Segurança</strong><span>Controle de acesso, validação e proteção da aplicação.</span></p>
            </div>
            <p class="experience-config-note">Esta é uma recomendação inicial. O escopo será definido com a equipe, a partir da sua rotina.</p>
            <a class="dash-button" :href="'https://wa.me/5515998198163?text=' + encodeURIComponent('Olá! Explorei os serviços da DASH e preciso de: ' + needs.map(n => ({site:'site', sistema:'sistema personalizado', automacao:'automação', integracao:'integração', seguranca:'segurança'})[n]).join(', ') + '. Podemos conversar?')">Conversar sobre esta solução</a>
            <button type="button" class="experience-reset" @click="needs = []">Recomeçar</button>
        </div>
    </div></div></div>
</section>
<section id="trabalhos" class="dash-wrap experience-section" aria-labelledby="real-work-title">
    <div class="dash-section-heading"><div><p class="dash-section-label"><span>03 /</span> Serviços por nicho</p><h2 id="real-work-title">MENOS PROMESSA.<br><span>MAIS PROJETO REAL.</span></h2></div></div>
    <div class="services-showcase-list">
        @forelse($services as $service)
            <x-service-showcase :service="$service" :index="$loop->index" />
        @empty
            <div class="service-showcase-empty"><p>Conte o que sua empresa precisa. Vamos encontrar a solução juntos.</p><a class="dash-button" href="{{ route('contato') }}">Falar conosco</a></div>
        @endforelse
    </div>
    @if($projects->isNotEmpty())
        <details class="experience-portfolio">
            <summary role="button"><div class="portfolio-summary-copy"><span class="dash-micro">DASH / IDEIAS QUE SAÍRAM DO PAPEL</span><strong>Conheça também os projetos do portfólio</strong></div><span aria-hidden="true">+</span></summary>
            <div class="experience-portfolio-list">
                @foreach($projects as $project)
                    <x-project-showcase :project="$project" :index="$loop->index" />
                @endforeach
            </div>
        </details>
    @endif
</section>
@php
    $solutions = [
        ['Front-End', 'A primeira impressão.<br>A próxima conexão.', 'Interfaces modernas, rápidas e responsivas com React, Vue e Tailwind CSS.', ['Sites institucionais e landing pages', 'Interfaces para sistemas', 'Experiências em desktop e celular'], 'Uma página que apresenta sua empresa e facilita o contato com seus clientes.', 'Interface / Experiência', 'SUA MARCA', 'Conteúdo claro. Navegação simples.'],
        ['Back-End', 'Por trás da tela.<br>À frente da operação.', 'Sistemas robustos utilizando PHP, Laravel e Node.js com alta performance.', ['Sistemas personalizados', 'Regras de negócio e banco de dados', 'Painéis para organizar a operação'], 'Um sistema que reúne informações e organiza processos da sua empresa.', 'Dados / Operação', 'SEU SISTEMA', 'Dados → Regras → Operação'],
        ['APIs', 'Conectar ferramentas.<br>Destravar possibilidades.', 'Integrações inteligentes para automatizar processos e conectar sistemas.', ['Conexão entre ferramentas', 'Automações de processos', 'Troca de informações entre sistemas'], 'Conectar ferramentas para evitar a repetição manual de informações.', 'Conexão / Fluxos', 'CONECTAR', 'Entrada → Integração → Destino'],
        ['Segurança', 'Cada acesso.<br>O cuidado certo.', 'Boas práticas para aplicações mais seguras e proteção de dados.', ['Autenticação e controle de acesso', 'Validação de dados', 'Proteção nas aplicações desenvolvidas'], 'Definir quem acessa cada área de um sistema e validar as informações recebidas.', 'Acesso / Proteção', 'PROTEGER', 'Identificar → Validar → Acessar'],
    ];
@endphp
<section id="solucoes" class="dash-wrap experience-section" x-data="{ active: 0 }" aria-labelledby="solutions-title">
    <div class="dash-section-heading"><div><p class="dash-section-label"><span>04 /</span> O que faz seu negócio avançar</p><h2 id="solutions-title">QUATRO FRENTES.<br><span>INFINITAS CONEXÕES.</span></h2></div><p>Escolha uma área.<br>Descubra onde ela pode levar você.</p></div>
    <div class="solutions-workspace">
        <div class="experience-choices" aria-label="Categorias de soluções">
            @foreach($solutions as $solution)<button type="button" @click="active = {{ $loop->index }}" :aria-pressed="active === {{ $loop->index }}" aria-controls="solution-{{ $loop->index }}"><span class="dash-micro">0{{ $loop->iteration }}</span>{{ $solution[0] }}<span class="solution-choice-symbol" aria-hidden="true">+</span></button>@endforeach
        </div>
        @foreach($solutions as $solution)
            <div id="solution-{{ $loop->index }}" class="experience-solution" x-show="active === {{ $loop->index }}" x-transition.opacity.duration.180ms @if(!$loop->first) x-cloak @endif>
                <div class="solution-copy"><p class="dash-section-label">{{ $solution[5] }}</p><h3>{!! $solution[1] !!}</h3><p>{{ $solution[2] }}</p><ul>@foreach($solution[3] as $application)<li>{{ $application }}</li>@endforeach</ul><p class="experience-example"><strong>NA PRÁTICA</strong>{{ $solution[4] }}</p></div>
                <div class="experience-diagram solution-art-{{ $loop->index }}" aria-label="Representação de {{ $solution[0] }}">
                    <span class="dash-micro">DASH / {{ $solution[5] }}</span>
                    @if($loop->index === 0)
                        <div class="solution-browser"><div class="solution-browser-top"><i></i><i></i><i></i></div><span>SEU PRÓXIMO</span><strong>OLÁ,<br>MUNDO.</strong><b></b><div class="solution-browser-blocks"><i></i><i></i><i></i></div></div><span class="solution-art-mobile" aria-hidden="true">D /<i></i><i></i><i></i></span>
                    @elseif($loop->index === 1)
                        <div class="solution-stack"><div>INTERFACE</div><div>REGRAS DE NEGÓCIO</div><div>DADOS <span>+</span></div></div>
                    @elseif($loop->index === 2)
                        <div class="solution-nodes"><span>SEU<br>SISTEMA</span><i></i><b>D / API</b><i></i><span>OUTRAS<br>FERRAMENTAS</span></div>
                    @else
                        <div class="solution-access"><span class="solution-lock" aria-hidden="true"></span><strong>ACESSO<br>VALIDADO.</strong><div><i></i> AUTENTICAÇÃO / PERMISSÕES</div></div>
                    @endif
                    <span class="solution-art-caption dash-micro">{{ $solution[7] }}</span>
                </div>
            </div>
        @endforeach
    </div>
</section>
<section id="processo" class="dash-wrap experience-section" x-data="{ step: 0 }" aria-labelledby="process-title">
    <div class="dash-section-heading"><div><p class="dash-section-label"><span>05 /</span> Sem pular etapas</p><h2 id="process-title">DA PRIMEIRA CONVERSA.<br><span>AO PRIMEIRO CLIQUE.</span></h2></div><p>Um processo claro.<br>Você faz parte de cada etapa.</p></div>
    @php($steps = ['Entendimento' => ['Primeiro, a gente escuta.', 'Escutamos seus desafios e entendemos como sua empresa trabalha.'], 'Planejamento' => ['Conectamos os pontos.', 'Definimos o escopo, as funcionalidades e as etapas do desenvolvimento.'], 'Desenvolvimento' => ['É hora de dar forma.', 'Construímos as interfaces, as regras e as integrações previstas no projeto.'], 'Testes' => ['Cada detalhe importa.', 'Verificamos os fluxos, o comportamento responsivo e as funcionalidades antes da entrega.'], 'Entrega' => ['Seu próximo movimento.', 'Alinhamos a publicação e orientamos o uso da solução conforme o escopo combinado.']])
    <div class="experience-timeline" aria-label="Etapas do processo">@foreach($steps as $label => $content)<button type="button" @click="step = {{ $loop->index }}" :aria-pressed="step === {{ $loop->index }}" aria-controls="process-{{ $loop->index }}"><span class="timeline-node" aria-hidden="true"></span><span class="dash-micro">0{{ $loop->iteration }}</span>{{ $label }}</button>@endforeach</div>
    @foreach($steps as $label => $content)<div class="experience-step" id="process-{{ $loop->index }}" x-show="step === {{ $loop->index }}" @if(!$loop->first) x-cloak @endif><span class="step-number" aria-hidden="true">0{{ $loop->iteration }}</span><div><p class="dash-section-label">{{ $label }}</p><h3>{{ $content[0] }}</h3><p>{{ $content[1] }}</p></div></div>@endforeach
</section>
<section id="duvidas" class="dash-wrap experience-section experience-faq-layout" aria-labelledby="faq-title">
    <div class="dash-section-heading"><div><p class="dash-section-label"><span>06 /</span> Antes de começar</p><h2 id="faq-title">AINDA TEM<br><span>UMA PERGUNTA?</span></h2><p>Bom projeto começa<br>com uma boa conversa.</p><a class="dash-link" href="{{ route('contato') }}">Fale com a equipe</a></div></div>
    <div class="experience-faq">
        @foreach(['Como contrato um serviço?' => 'Entre em contato e conte o que sua empresa precisa. A equipe conversa com você para definir o escopo e preparar uma proposta.', 'A solução pode ser personalizada?' => 'Sim. Sites, sistemas, integrações e automações são definidos de acordo com as necessidades e os processos do seu negócio.', 'Já tenho um site ou sistema. Vocês podem trabalhar nele?' => 'Conte qual ferramenta você utiliza e o que precisa mudar. Primeiro avaliamos a estrutura existente e a viabilidade das alterações ou integrações.', 'Quanto tempo leva o desenvolvimento?' => 'O prazo depende do escopo, das integrações e do conteúdo necessário. As etapas e os prazos são alinhados na proposta.', 'Como funciona a entrega?' => 'A solução passa por testes e a publicação é alinhada com você. As orientações de uso, os acessos e o acompanhamento são definidos conforme o projeto.', 'Preciso saber qual tecnologia contratar?' => 'Não. Comece contando seu desafio. A equipe ajuda a escolher a combinação de serviços adequada ao que você precisa.'] as $question => $answer)
            <details name="services-faq"><summary role="button">{{ $question }}<span aria-hidden="true">+</span></summary><p>{{ $answer }}</p></details>
        @endforeach
    </div>
</section>
