@extends('layouts.app')
@section('title', 'Entrar · Financeiro')
@section('content')
<div class="card" style="max-width: 380px; margin: 10vh auto 0;">
    <h1>💸 Financeiro</h1>
    <p class="muted small">Entre para ver suas faturas e saldos.</p>
    <form method="POST" action="{{ url('/login') }}">
        @csrf
        <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
        <div class="field"><label for="password">Senha</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
        <button class="btn primary" style="width:100%">Entrar</button>
    </form>
</div>
@endsection
