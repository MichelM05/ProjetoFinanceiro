@extends('layouts.app')
@section('title', ($purchase ? 'Editar compra' : 'Nova compra').' · Financeiro')
@section('content')
{{-- Página usada só quando o link é aberto direto (sem JavaScript); normalmente o formulário abre em um modal. --}}
<div class="card">
    @include('purchases._form', ['modal' => false])
</div>
@endsection
