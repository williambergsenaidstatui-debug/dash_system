<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Painel do Professor')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script defer src="{{ asset('dashsports-assets/live.js') }}"></script>
    @include('dashsports.partials.app-styles')
    <style>
        body { background: var(--bg); }
        .sidebar { width: 260px; min-height: 100vh; background: var(--panel); border-right: 1px solid var(--line); }
        .sidebar .nav-link { color: var(--text); border-radius: .75rem; padding: .75rem 1rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(201,21,27,.12); color: var(--red); }
        .card-soft { border: 1px solid var(--line); box-shadow: var(--shadow-sm); border-radius: 18px; }
        .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; background: var(--panel-soft); color: var(--red); }
        .sidebar-logo { width: 44px; height: 44px; object-fit: contain; }
    </style>
</head>
<body class="bg-app">
<div class="d-flex">
    @include('dashsports.teacher.partials.sidebar')
    <div class="flex-grow-1">
        <nav class="navbar navbar-expand-lg navbar-light app-navbar px-4 py-3">
            <div class="d-flex justify-content-between w-100 align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('dashsports-assets/dashesporte.png') }}" alt="Dash Esporte" height="36">
                    <div>
                        <h4 class="mb-0">@yield('page-title', 'Painel do Professor')</h4>
                        <small class="text-muted">Gestão esportiva em um só lugar</small>
                    </div>
                </div>
                <form method="POST" action="{{ route('dashsports.logout') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Sair</button>
                </form>
            </div>
        </nav>
        <main class="p-4">
            @include('dashsports.teacher.partials.toasts')
            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('dashsports.partials.delete-confirmation')
</body>
</html>
