<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login de Aluno</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" href="{{ asset('dashsports-assets/dashesporte.png') }}">
    @include('dashsports.partials.app-styles')
</head>
<body>
<main class="auth-page">
    @include('dashsports.auth.partials.visual')

    <section class="auth-form-panel">
        <div class="card auth-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <span class="app-kicker">Aluno</span>
                        <h2 class="page-title fw-bold mt-2 mb-0">Entrar no painel</h2>
                    </div>
                    <a href="{{ route('dashsports.home') }}" class="btn btn-outline-secondary btn-sm">Início</a>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('dashsports.student.login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">E-mail</label>
                        <input type="email" name="email" class="form-control" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Senha</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button class="btn app-btn-primary w-100 btn-lg">Entrar</button>
                </form>

                <div class="mt-4 text-center d-flex flex-column gap-2">
                    <a href="{{ route('dashsports.public.dashboard') }}">Acompanhar interclasse sem login</a>
                    <a href="{{ route('dashsports.teacher.login') }}">Entrar como professor</a>
                </div>
            </div>
        </div>
    </section>
</main>
</body>
</html>
