@props(['project', 'index'])
<article @class(['service-showcase-row', 'project-showcase-row', 'is-reversed' => $index % 2 === 1]) id="project-{{ $project->id }}" tabindex="-1" aria-labelledby="project-title-{{ $project->id }}">
    <div class="service-showcase-copy">
        <p class="service-showcase-badge"><i aria-hidden="true"></i>{{ $project->category }}</p>
        <span class="service-showcase-brand dash-micro">DASH / PROJETOS DO PORTFÓLIO</span>
        <h3 id="project-title-{{ $project->id }}">{{ $project->name }}</h3>
        <p class="service-showcase-description">{{ Str::limit($project->description, 450) }}</p>
        <x-showcase-features :items="$project->technologies ?? []" :label="'Tecnologias de '.$project->name" />
        <details class="service-showcase-full project-showcase-details">
            <summary role="button">Por dentro do projeto <span aria-hidden="true">+</span></summary>
            <div class="experience-details">
                @if(mb_strlen($project->description) > 450)<p>{{ $project->description }}</p>@endif
                @if($project->delivery)<p><strong>Entrega</strong><br>{{ $project->delivery }}</p>@endif
                @foreach(array_slice($project->images ?? [], 1) as $image)
                    <img src="{{ $image }}" alt="Outra interface de {{ $project->name }}" loading="lazy" decoding="async">
                @endforeach
                @if($project->video_path)<video controls playsinline preload="none" aria-label="Demonstração de {{ $project->name }}" src="{{ $project->video_path }}"></video>@endif
            </div>
        </details>
        <div class="service-showcase-actions"><a class="dash-button" href="{{ route('contato') }}">Quero algo assim</a><a class="dash-link" href="#configurador">Explorar possibilidades</a></div>
    </div>
    <x-showcase-devices :image="$project->images[0] ?? null" :label="$project->name" :category="$project->category" :link="$project->link" />
</article>
