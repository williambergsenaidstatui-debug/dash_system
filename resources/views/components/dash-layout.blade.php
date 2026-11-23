@props([
    'title' => 'Dash Brasil — Ideias em movimento.',
    'description' => 'A Dash Brasil conecta estratégia, design e desenvolvimento. Sites, sistemas e automações sob medida para colocar seu negócio em movimento.',
    'pageClass' => '',
    'detailedFooter' => false,
    'footerCta' => true,
])

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title }}</title>
    <link rel="icon" href="{{ asset('pretobranco.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @if ($detailedFooter)
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @endif
    <x-playground-theme />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @unless (app('Illuminate\Foundation\Vite')->isRunningHot())
        <link rel="modulepreload" href="{{ Vite::asset('node_modules/three/build/three.module.js') }}">
        <link rel="modulepreload" href="{{ Vite::asset('node_modules/three/examples/jsm/environments/RoomEnvironment.js') }}">
    @endunless
    @if (request()->routeIs('sobre'))
        <link rel="preload" href="{{ asset('models/laptop/dash-custom.glb') }}" as="fetch" crossorigin>
        <link rel="preload" href="{{ asset('models/laptop/dash_screen.png') }}" as="image">
    @endif
</head>
<body class="swiss-home {{ $pageClass }}">
    <a class="dash-skip-link" href="#conteudo">Pular para o conteúdo</a>
    <x-navbar />

    {{ $slot }}

    <x-dash-footer :detailed="$detailedFooter" :show-cta="$footerCta" />
    <x-playground />
</body>
</html>
