@extends('layouts.admin')

@section('title', 'Colores')

@section('content')
    @include('admin.catalogos._catalogo', [
        'titulo' => 'Colores',
        'subtitulo' => 'Catálogo maestro de colores de la tienda.',
        'singular' => 'color',
        'icono' => 'bi-palette',
        'modo' => 'colores',
        'rutaListado' => route('admin.colores.listado'),
        'urlBase' => url('admin/colores'),
    ])
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-catalogo.js') }}"></script>
@endpush