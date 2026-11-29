@extends('layouts.admin')

@section('title', 'Marcas')

@section('content')
    @include('admin.catalogos._catalogo', [
        'titulo' => 'Marcas',
        'subtitulo' => 'Catálogo maestro de marcas de la tienda.',
        'singular' => 'marca',
        'icono' => 'bi-patch-check',
        'modo' => 'activa',
        'rutaListado' => route('admin.marcas.listado'),
        'urlBase' => url('admin/marcas'),
    ])
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-catalogo.js') }}"></script>
@endpush