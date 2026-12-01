@extends('layouts.tienda')

@section('titulo', 'Catálogo')

@section('content')
    <section class="py-5" id="appCatalogo" data-url="{{ route('catalogo.listado') }}">
        <div class="container px-4 px-lg-5">
            <div class="mb-4">
                <h1 class="fw-bolder mb-1">Catálogo</h1>
                <p class="text-muted mb-0">Encuentra tu equipamiento deportivo con los filtros.</p>
            </div>

            <div class="row gx-lg-5">
                <aside class="col-lg-3 mb-4">
                    <form id="formFiltros" class="card card-body shadow-sm" novalidate>
                        <div class="mb-3">
                            <label for="q" class="form-label fw-bold">Buscar</label>
                            <input type="search" class="form-control" id="q" name="q" maxlength="100" placeholder="Nombre del producto">
                        </div>

                        <div class="mb-3">
                            <label for="genero" class="form-label fw-bold">Género</label>
                            <select class="form-select" id="genero" name="genero">
                                <option value="">Todos</option>
                                @foreach ($generos as $genero)
                                    <option value="{{ $genero }}">{{ $genero }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="marca" class="form-label fw-bold">Marca</label>
                            <select class="form-select" id="marca" name="marca">
                                <option value="">Todas</option>
                                @foreach ($marcas as $marca)
                                    <option value="{{ $marca }}">{{ $marca }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="categoria" class="form-label fw-bold">Categoría</label>
                            <select class="form-select" id="categoria" name="categoria">
                                <option value="">Todas</option>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria }}">{{ $categoria }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="disciplina" class="form-label fw-bold">Disciplina</label>
                            <select class="form-select" id="disciplina" name="disciplina">
                                <option value="">Todas</option>
                                @foreach ($disciplinas as $disciplina)
                                    <option value="{{ $disciplina }}">{{ $disciplina }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <span class="form-label fw-bold d-block">Precio (L)</span>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="number" class="form-control" id="precio_min" name="precio_min" min="0" step="1" placeholder="Mín" aria-label="Precio mínimo">
                                </div>
                                <div class="col-6">
                                    <input type="number" class="form-control" id="precio_max" name="precio_max" min="0" step="1" placeholder="Máx" aria-label="Precio máximo">
                                </div>
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="ofertas" name="ofertas" value="1">
                            <label class="form-check-label" for="ofertas">Solo ofertas</label>
                        </div>

                        <button type="button" class="btn btn-outline-dark" id="btnLimpiar">Limpiar filtros</button>
                    </form>
                </aside>

                <div class="col-lg-9">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <span class="text-muted fw-semibold" id="contadorProductos"></span>
                        <div class="d-flex align-items-center gap-2">
                            <label for="orden" class="form-label mb-0 small">Ordenar por</label>
                            <select class="form-select form-select-sm w-auto" id="orden" name="orden" form="formFiltros">
                                <option value="recientes">Más recientes</option>
                                <option value="precio_asc">Precio: menor a mayor</option>
                                <option value="precio_desc">Precio: mayor a menor</option>
                                <option value="nombre">Nombre (A-Z)</option>
                            </select>
                        </div>
                    </div>

                    <div id="errorCatalogo" class="alert alert-danger d-none" role="alert"></div>

                    <div class="row row-cols-2 row-cols-md-3 g-4" id="gridProductos"></div>

                    <div id="sinResultados" class="text-center text-muted py-5 d-none">
                        <i class="bi-search fs-1 d-block mb-2"></i>
                        No encontramos productos con esos filtros.
                    </div>

                    <nav class="mt-4" aria-label="Paginación del catálogo">
                        <ul class="pagination justify-content-center" id="paginacion"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/catalogo.js') }}"></script>
@endpush