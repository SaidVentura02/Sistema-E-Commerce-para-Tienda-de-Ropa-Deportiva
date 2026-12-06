@extends('layouts.tienda')

@section('titulo', 'Iniciar sesión | Sport Center')

@section('content')
    @include('auth.acceso', ['pestanaInicial' => 'login'])
@endsection

@push('scripts')
    <script src="{{ asset('js/auth.js') }}" defer></script>
@endpush
