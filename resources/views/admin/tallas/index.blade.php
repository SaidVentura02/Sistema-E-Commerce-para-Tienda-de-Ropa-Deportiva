@extends('layouts.admin')

@section('title', 'Tallas')

@section('content')
    @include('admin.catalogos._catalogo', [
        'titulo' => 'Tallas',
        'subtitulo' => 'Catálogo maestro de tallas de la tienda.',
        'singular' => 'talla',
        'icono' => 'bi-rulers',
        'modo' => 'tallas',
        'rutaListado' => route('admin.tallas.listado'),
        'urlBase' => url('admin/tallas'),
    ])
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-catalogo.js') }}"></script>
@endpush