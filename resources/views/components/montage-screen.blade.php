@props(['project', 'duplicate' => false])
<a class="montage-screen" href="#project-{{ $project->id }}" aria-label="Explorar {{ $project->name }}" @if($duplicate) aria-hidden="true" tabindex="-1" @endif>
    <span class="montage-browser" aria-hidden="true"><i></i><i></i><i></i><span>DASH / WEB EXPERIENCE</span></span>
    <img src="{{ $project->images[0] }}" alt="" decoding="async" loading="lazy" width="600" height="320">
    <span class="montage-caption">{{ $project->name }}</span>
</a>
