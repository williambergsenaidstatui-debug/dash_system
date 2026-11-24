@extends('dashcortes.painel-layout')
@section('title', 'Meu perfil · DashCortes')

@section('content')
    @php
        $papel = ['empresa' => 'Responsável pela loja', 'admin' => 'Administrador', 'suporte' => 'Equipe de suporte'][$usuario->papel];
        $iniciais = collect(preg_split('/\s+/u', trim($usuario->name), -1, PREG_SPLIT_NO_EMPTY))
            ->take(2)->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->implode('');
    @endphp
    <div class="perfil-grid">
        <aside class="cartao perfil-identidade" aria-label="Resumo da conta">
            <span class="perfil-avatar" aria-hidden="true">{{ $iniciais }}</span>
            <h2>{{ $usuario->name }}</h2>
            <p class="ajuda">{{ $usuario->email }}</p>
            <span class="situacao">{{ $papel }}</span>
            @if($loja)
                <div class="perfil-loja">
                    <p class="ajuda">Estabelecimento</p>
                    <strong>{{ $loja->nome }}</strong>
                    <a href="{{ route('dashcortes.painel.index', $loja) }}">Abrir painel da loja <span aria-hidden="true">↗</span></a>
                </div>
            @endif
        </aside>
        <div class="pilha">
            <section class="cartao">
                <h2>Dados da conta</h2>
                <p class="ajuda">O e-mail é usado para entrar e recuperar a senha.</p>
                <form method="post" action="{{ route('dashcortes.perfil.update') }}">
                    @csrf @method('PATCH')
                    <div class="campos">
                        <label class="campo-completo">Nome completo <input name="name" autocomplete="name" maxlength="120" value="{{ old('name', $usuario->name) }}" required></label>
                        <label>E-mail <input name="email" type="email" autocomplete="email" maxlength="255" value="{{ old('email', $usuario->email) }}" required></label>
                        <label>Telefone <input name="telefone" type="tel" autocomplete="tel" maxlength="20" value="{{ old('telefone', $usuario->telefone) }}" required></label>
                    </div>
                    <div class="acoes"><button class="botao principal">Salvar dados</button></div>
                </form>
            </section>
            <section class="cartao">
                <h2>Alterar senha</h2>
                <p class="ajuda">Use pelo menos 8 caracteres na nova senha.</p>
                <form method="post" action="{{ route('dashcortes.perfil.senha') }}">
                    @csrf @method('PUT')
                    <div class="campos">
                        <label class="campo-completo">Senha atual <input type="password" name="current_password" autocomplete="current-password" required></label>
                        <label>Nova senha <input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
                        <label>Confirmar nova senha <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
                    </div>
                    <div class="acoes"><button class="botao secundario">Atualizar senha</button></div>
                </form>
            </section>
        </div>
    </div>
@endsection
