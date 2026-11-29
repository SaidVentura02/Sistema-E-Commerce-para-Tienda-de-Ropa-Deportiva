@extends('layouts.admin')

@section('title', 'Categorías')

@section('content')
    @include('admin.catalogos._catalogo', [
        'titulo' => 'Categorías',
        'subtitulo' => 'Catálogo maestro de categorías de productos.',
        'singular' => 'categoría',
        'icono' => 'bi-grid-3x3-gap',
        'modo' => 'descripcion',
        'rutaListado' => route('admin.categorias.listado'),
        'urlBase' => url('admin/categorias'),
    ])
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-catalogo.js') }}"></script>
@endpush