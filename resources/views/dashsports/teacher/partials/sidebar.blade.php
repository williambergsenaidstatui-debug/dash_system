<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="teacherSidebar" aria-labelledby="teacherSidebarTitle">
    <div class="offcanvas-header d-flex align-items-center gap-2 p-3">
        <img class="sidebar-logo" src="{{ asset('dashsports-assets/dashesporte.png') }}" alt="Dash Esporte">
        <div>
            <h5 class="mb-0" id="teacherSidebarTitle">Dash Esporte</h5>
            <small class="text-muted">Professor</small>
        </div>
        <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#teacherSidebar" aria-label="Fechar menu do professor"></button>
    </div>
    <div class="offcanvas-body d-block p-3 pt-0">
    <nav class="nav flex-column gap-1" aria-label="Menu do professor">
        <a class="nav-link {{ request()->routeIs('dashsports.teacher.points') ? 'active' : '' }}" href="{{ route('dashsports.teacher.points') }}">
            <i class="bi bi-list-check me-2"></i> Pontos e classificação
        </a>
        <a class="nav-link {{ request()->routeIs('dashsports.teacher.dashboard') ? 'active' : '' }}" href="{{ route('dashsports.teacher.dashboard') }}">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
        <a class="nav-link {{ request()->routeIs('dashsports.teacher.modalities*') ? 'active' : '' }}" href="{{ route('dashsports.teacher.modalities') }}">
            <i class="bi bi-diagram-3 me-2"></i> Modalidades
        </a>
        <a class="nav-link {{ request()->routeIs('dashsports.teacher.rooms*') ? 'active' : '' }}" href="{{ route('dashsports.teacher.rooms') }}">
            <i class="bi bi-house-door me-2"></i> Salas
        </a>
        <a class="nav-link {{ request()->routeIs('dashsports.teacher.games*') ? 'active' : '' }}" href="{{ route('dashsports.teacher.games') }}">
            <i class="bi bi-trophy me-2"></i> Partidas
        </a>
        <a class="nav-link {{ request()->routeIs('dashsports.teacher.participants*') ? 'active' : '' }}" href="{{ route('dashsports.teacher.participants') }}">
            <i class="bi bi-person-check me-2"></i> Participantes
        </a>
        <a class="nav-link {{ request()->routeIs('dashsports.teacher.student-rankings') ? 'active' : '' }}" href="{{ route('dashsports.teacher.student-rankings') }}">
            <i class="bi bi-bar-chart me-2"></i> Ranking dos Alunos
        </a>
        <a class="nav-link" href="{{ route('dashsports.paulao.inicio') }}">
            <i class="bi bi-eye me-2"></i> Ver projeto
        </a>
    </nav>
    </div>
</aside>
