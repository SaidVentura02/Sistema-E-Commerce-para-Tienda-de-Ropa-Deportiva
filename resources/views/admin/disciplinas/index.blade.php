@extends('layouts.admin')

@section('title', 'Disciplinas')

@section('content')
    @include('admin.catalogos._catalogo', [
        'titulo' => 'Disciplinas',
        'subtitulo' => 'Catálogo maestro de disciplinas deportivas.',
        'singular' => 'disciplina',
        'icono' => 'bi-trophy',
        'modo' => 'descripcion',
        'rutaListado' => route('admin.disciplinas.listado'),
        'urlBase' => url('admin/disciplinas'),
    ])
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-catalogo.js') }}"></script>
@endpush