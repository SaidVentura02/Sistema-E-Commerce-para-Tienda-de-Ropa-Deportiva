@extends('layouts.tienda')

@section('titulo', 'Crear cuenta | Sport Center')

@section('content')
    @include('auth.acceso', ['pestanaInicial' => 'registro'])
@endsection

@push('scripts')
    <script src="{{ asset('js/auth.js') }}" defer></script>
@endpush
