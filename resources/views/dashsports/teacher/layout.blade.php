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
        .sidebar { --bs-offcanvas-width: min(300px, 85vw); width: 260px; flex-shrink: 0; min-height: 100vh; background: var(--panel); border-right: 1px solid var(--line); }
        .teacher-content { min-width: 0; }
        .teacher-menu-toggle { min-width: 44px; min-height: 44px; flex-shrink: 0; }
        @media (max-width: 991.98px) {
            .teacher-navbar-title { font-size: 1rem; overflow-wrap: anywhere; }
            .teacher-navbar-copy { min-width: 0; }
            .sidebar { min-height: 0; }
        }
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
    <div class="flex-grow-1 teacher-content">
        <nav class="navbar navbar-expand-lg navbar-light app-navbar px-3 px-lg-4 py-3">
            <div class="d-flex justify-content-between w-100 align-items-center gap-2">
                <div class="d-flex align-items-center gap-2 teacher-navbar-copy">
                    <button type="button" class="btn btn-outline-danger d-lg-none teacher-menu-toggle" data-bs-toggle="offcanvas" data-bs-target="#teacherSidebar" aria-controls="teacherSidebar" aria-label="Abrir menu do professor">
                        <i class="bi bi-list fs-4" aria-hidden="true"></i>
                    </button>
                    <img class="d-none d-sm-block" src="{{ asset('dashsports-assets/dashesporte.png') }}" alt="Dash Esporte" height="36">
                    <div>
                        <h4 class="mb-0 teacher-navbar-title">@yield('page-title', 'Painel do Professor')</h4>
                        <small class="text-muted d-none d-sm-block">Gestão esportiva em um só lugar</small>
                    </div>
                </div>
                <form method="POST" action="{{ route('dashsports.logout') }}" class="d-inline flex-shrink-0">
                    @csrf
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Sair</button>
                </form>
            </div>
        </nav>
        <main class="p-3 p-lg-4">
            @include('dashsports.teacher.partials.toasts')
            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('dashsports.partials.delete-confirmation')
</body>
</html>
