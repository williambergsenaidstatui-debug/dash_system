@props(['items' => [], 'label'])
@if(filled($items))
    <ul class="service-showcase-features" aria-label="{{ $label }}">
        @foreach($items as $item)
            <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 12 4 4L19 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg><span>{{ $item }}</span></li>
        @endforeach
    </ul>
@endif
