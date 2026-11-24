@extends('dashcortes.empresa-layout')
@section('title', 'Cadastro de estabelecimento')

@section('contexto')
    <p class="eyebrow"><span></span> Para barbearias e salões</p>
    <h2>Seu negócio com uma página de agendamento</h2>
    <p>Cadastre seu estabelecimento, ative a assinatura e acesse o painel para configurar a agenda.</p>
    @php($mensalidade = \App\DashCortes\Models\PrecoAssinatura::atual())
    @if($mensalidade > 0)
        <p class="empresa-preco"><strong>R$ {{ number_format($mensalidade / 100, 2, ',', '.') }}</strong> / mês</p>
    @endif
@endsection

@section('content')
    <ol class="empresa-etapas"><li aria-current="step">1. Cadastro</li><li>2. Pagamento</li></ol>
    <h1>Cadastro de estabelecimento</h1>
    <form class="empresa-form" method="post" action="{{ route('dashcortes.empresa.cadastro.store') }}">
        @csrf
        <div class="empresa-fields">
            <label>Seu nome <input name="name" autocomplete="name" value="{{ old('name') }}" required></label>
            <label>Telefone <input name="telefone" type="tel" autocomplete="tel" value="{{ old('telefone') }}" required></label>
            <label>Nome do estabelecimento <input name="nome_loja" autocomplete="organization" value="{{ old('nome_loja') }}" required></label>
            <label>Tipo de estabelecimento <select name="tipo"><option value="barbearia" @selected(old('tipo') === 'barbearia')>Barbearia</option><option value="salao" @selected(old('tipo') === 'salao')>Salão de beleza</option></select></label>
            <label class="empresa-wide">Endereço da página <input name="slug" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" maxlength="64" placeholder="minha-barbearia" value="{{ old('slug') }}" required><small>Use letras minúsculas, números e hífens.</small></label>
            <label class="empresa-wide">E-mail <input name="email" type="email" autocomplete="email" value="{{ old('email') }}" required></label>
            <label>Senha <input name="password" type="password" autocomplete="new-password" minlength="8" required></label>
            <label>Confirme a senha <input name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required></label>
        </div>
        <button class="button button-gold" type="submit">Continuar para pagamento <span aria-hidden="true">→</span></button>
    </form>
@endsection
