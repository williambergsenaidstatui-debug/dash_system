@extends('dashcortes.empresa-layout')
@section('title', 'Acesso ao painel')
@section('main-class', 'empresa-login')

@section('contexto')
    <div class="login-cover">
        <img src="{{ asset('dashcortes-assets/marketing/capa.webp') }}" alt="" width="1536" height="1024">
        <div class="login-cover-copy">
            <p class="eyebrow"><span></span> Área do estabelecimento</p>
            <h2>Sua agenda em um só lugar</h2>
            <p>Gerencie seus serviços, sua equipe e os agendamentos do seu negócio.</p>
        </div>
    </div>
@endsection

@section('content')
    <h1>Entre na sua conta</h1>
    <p class="login-description">Use o e-mail cadastrado para acessar o painel.</p>
    <form class="empresa-form" method="post" action="{{ route('dashcortes.login.store') }}">
        @csrf
        <label for="login-email">E-mail
            <input id="login-email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required>
        </label>
        <div class="login-password">
            <label for="login-senha">Senha
                <input id="login-senha" name="password" type="password" autocomplete="current-password" required>
            </label>
            <button id="mostrar-senha" type="button" aria-controls="login-senha" hidden>Mostrar</button>
        </div>
        <div class="login-options">
            <label><input type="checkbox" name="lembrar" value="1" @checked(old('lembrar'))> Lembrar meu acesso</label>
            <a href="{{ route('dashcortes.password.request') }}">Esqueci minha senha</a>
        </div>
        <button type="submit" class="button button-gold">Entrar no painel <span aria-hidden="true">→</span></button>
    </form>
    <p class="login-register">Primeiro acesso? <a href="{{ route('dashcortes.empresa.cadastro') }}">Cadastre seu estabelecimento</a></p>
    <script>
        const toggle = document.getElementById('mostrar-senha');
        const password = document.getElementById('login-senha');
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Ocultar' : 'Mostrar';
        });
    </script>
@endsection
