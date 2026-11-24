@extends(isset($loja) ? 'dashcortes.loja-layout' : 'dashcortes.layout')
@section('content')
    @php
        $escopo = isset($loja) ? 'dashcortes.lojas.' : 'dashcortes.';
        $params = isset($loja) ? ['loja' => $loja] : [];
        $titulo = ['login' => 'Entrar', 'cadastro' => 'Crie sua conta', 'empresa' => 'Cadastro de estabelecimento', 'esqueci' => 'Recuperar senha', 'redefinir' => 'Redefinir senha'][$modo];
        $acao = ['login' => 'login.store', 'cadastro' => 'cadastro.store', 'empresa' => 'empresa.cadastro.store', 'esqueci' => 'password.email', 'redefinir' => 'password.update'][$modo];
    @endphp
    <section class="subpage">
        @isset($loja) <a class="text-button" href="{{ route('dashcortes.lojas.show', $loja) }}">← Voltar ao agendamento</a> @endisset
        <div class="card">
            <h1>{{ $titulo }}</h1>
            @if($modo === 'login')
                <p class="muted">{{ isset($loja) ? 'Acesse suas reservas e confirme seu horário.' : 'Acesso para estabelecimentos e equipe DashCortes.' }}</p>
            @endif
            <form class="form" method="post" action="{{ route($escopo.$acao, $params) }}">
                @csrf
                @if(in_array($modo, ['cadastro', 'empresa']))
                    <label>Nome <input name="name" autocomplete="name" value="{{ old('name') }}" required></label>
                    <label>Telefone <input type="tel" name="telefone" autocomplete="tel" value="{{ old('telefone') }}" required></label>
                @endif
                @if($modo === 'empresa')
                    <label>Nome do estabelecimento <input name="nome_loja" value="{{ old('nome_loja') }}" required></label>
                    <label>Tipo <select name="tipo"><option value="barbearia" @selected(old('tipo') === 'barbearia')>Barbearia</option><option value="salao" @selected(old('tipo') === 'salao')>Salão</option></select></label>
                    <label>Endereço da página <input name="slug" value="{{ old('slug') }}" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="minha-barbearia" required></label>
                @endif
                <label>E-mail <input type="email" name="email" autocomplete="email" value="{{ old('email', $email ?? '') }}" required></label>
                @if($modo === 'redefinir') <input type="hidden" name="token" value="{{ $token }}"> @endif
                @if($modo !== 'esqueci')
                    <label>Senha <input type="password" name="password" autocomplete="{{ $modo === 'login' ? 'current-password' : 'new-password' }}" required></label>
                @endif
                @if(in_array($modo, ['cadastro', 'empresa', 'redefinir']))
                    <label>Confirmar senha <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
                @endif
                @if($modo === 'login') <label class="inline-label"><input type="checkbox" name="lembrar" value="1"> Manter sessão</label> @endif
                <button type="submit" class="button button-gold">{{ $modo === 'esqueci' ? 'Enviar link' : $titulo }}</button>
            </form>
            @if($modo === 'login')
                <div class="card-links">
                    @isset($loja) <a href="{{ route('dashcortes.lojas.cadastro', $loja) }}">Criar conta de cliente</a> @endisset
                    <a href="{{ route($escopo.'password.request', $params) }}">Esqueci minha senha</a>
                </div>
            @elseif($modo === 'cadastro')
                <div class="card-links"><a href="{{ route('dashcortes.lojas.login', $loja) }}">Já tenho conta</a></div>
            @endif
        </div>
    </section>
@endsection
