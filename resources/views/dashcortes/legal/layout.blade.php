<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index,follow">
    <title>@yield('title') · DashCortes</title>
    <link rel="icon" type="image/png" href="{{ asset('dashcortes-assets/logo-d7.png') }}">
    <style>
        :root { color-scheme: light; font: 16px/1.7 system-ui, sans-serif; color: #182237; background: #f6f8fb; }
        body { max-width: 54rem; margin: auto; padding: 1.25rem; }
        header, footer { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem; padding-block: 1rem; }
        main { background: white; border: 1px solid #dce2ea; border-radius: .75rem; padding: clamp(1.25rem, 5vw, 3rem); }
        h1, h2 { line-height: 1.25; } h1 { font-size: clamp(1.8rem, 5vw, 2.5rem); }
        a { color: #17365d; } li { margin-block: .35rem; }
        .notice { border-left: 4px solid #b7791f; padding: .75rem 1rem; background: #fff8e8; }
        main { overflow-wrap: anywhere; }
        @media (max-width: 600px) {
            body { padding: 0 1rem; }
            header, footer { align-items: center; gap: 0 .875rem; padding-block: .4rem; }
            header a, footer a { display: inline-flex; align-items: center; min-height: 44px; }
            main { padding: 1rem; }
            main :is(ol,ul) { padding-inline-start: 1.3rem; }
        }
    </style>
</head>
<body>
<header><a href="{{ route('dashcortes.inicio') }}"><strong>DashCortes</strong></a><nav aria-label="Páginas legais"><a href="{{ route('dashcortes.privacidade') }}">Privacidade</a> · <a href="{{ route('dashcortes.termos') }}">Termos</a></nav></header>
<main>@yield('content')</main>
<footer><span>DashCortes</span><a href="{{ route('dashcortes.inicio') }}">Voltar ao início</a></footer>
</body>
</html>
