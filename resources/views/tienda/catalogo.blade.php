@extends('layouts.tienda')

@section('titulo', 'Catálogo')

@section('content')
    <link href="{{ asset('css/catalogo.css') }}" rel="stylesheet">

    <section class="sc-plp pt-4" id="appCatalogo" data-url="{{ route('catalogo.listado') }}">
        <div class="container-fluid px-3 px-xl-5">
            <ol class="sc-crumbs" aria-label="Migas de pan">
                <li><a href="{{ url('/') }}">Inicio</a></li>
                <li>Catálogo</li>
            </ol>

            <h1 class="sc-plp-title">Catálogo<span class="sc-plp-count" id="contadorProductos"></span></h1>
            <p class="sc-plp-sub">Encuentra tu equipamiento deportivo con los filtros.</p>

            <div class="sc-toolbar">
                <span class="sc-results d-none d-md-inline"></span>
                <button type="button" class="sc-cta ms-auto" data-bs-toggle="offcanvas" data-bs-target="#panelFiltros" aria-controls="panelFiltros">
                    Filtrar y ordenar
                    <span class="sc-filter-count d-none" id="contadorFiltros">0</span>
                    <i class="bi bi-sliders"></i>
                </button>
            </div>

            <div id="errorCatalogo" class="alert alert-danger d-none" role="alert"></div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4" id="gridProductos"></div>

            <div id="sinResultados" class="text-center py-5 d-none">
                <i class="bi-search fs-1 d-block mb-2"></i>
                No encontramos productos con esos filtros.
            </div>

            <nav aria-label="Paginación del catálogo">
                <ul class="pagination justify-content-center" id="paginacion"></ul>
            </nav>
        </div>
    </section>

    {{-- Panel de filtros: mismos ids/nombres de campos, catalogo.js sigue funcionando --}}
    <div class="offcanvas offcanvas-end sc-filters sc-plp" tabindex="-1" id="panelFiltros" aria-labelledby="panelFiltrosTitulo">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title" id="panelFiltrosTitulo">Filtrar y ordenar</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>

        <div class="offcanvas-body">
            <form id="formFiltros" novalidate>
                <div class="sc-filter-group">
                    <label for="orden" class="form-label">Ordenar por</label>
                    <select class="form-select" id="orden" name="orden">
                        <option value="recientes">Más recientes</option>
                        <option value="precio_asc">Precio: menor a mayor</option>
                        <option value="precio_desc">Precio: mayor a menor</option>
                        <option value="nombre">Nombre (A-Z)</option>
                    </select>
                </div>

                <div class="sc-filter-group">
                    <label for="q" class="form-label">Buscar</label>
                    <input type="search" class="form-control" id="q" name="q" maxlength="100" placeholder="Nombre del producto">
                </div>

                <div class="sc-filter-group">
                    <label for="genero" class="form-label">Género</label>
                    <select class="form-select" id="genero" name="genero">
                        <option value="">Todos</option>
                        @foreach ($generos as $genero)
                            <option value="{{ $genero }}">{{ $genero }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sc-filter-group">
                    <label for="marca" class="form-label">Marca</label>
                    <select class="form-select" id="marca" name="marca">
                        <option value="">Todas</option>
                        @foreach ($marcas as $marca)
                            <option value="{{ $marca }}">{{ $marca }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sc-filter-group">
                    <label for="categoria" class="form-label">Categoría</label>
                    <select class="form-select" id="categoria" name="categoria">
                        <option value="">Todas</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria }}">{{ $categoria }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sc-filter-group">
                    <label for="disciplina" class="form-label">Disciplina</label>
                    <select class="form-select" id="disciplina" name="disciplina">
                        <option value="">Todas</option>
                        @foreach ($disciplinas as $disciplina)
                            <option value="{{ $disciplina }}">{{ $disciplina }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sc-filter-group">
                    <label for="talla_id" class="form-label">
                        Talla
                    </label>

                    <select class="form-select" id="talla_id" name="talla_id">
                        <option value="">Todas</option>

                        @foreach ($tallas as $talla)
                            <option value="{{ $talla['id'] }}">
                                {{ $talla['nombre'] }}
                            </option>
                        @endforeach
                    </select>
                </div>                

                <div class="sc-filter-group">
                    <span class="form-label d-block">Precio (L)</span>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="number" class="form-control" id="precio_min" name="precio_min" min="0" step="1" placeholder="Mín" aria-label="Precio mínimo">
                        </div>
                        <div class="col-6">
                            <input type="number" class="form-control" id="precio_max" name="precio_max" min="0" step="1" placeholder="Máx" aria-label="Precio máximo">
                        </div>
                    </div>
                </div>

                <div class="sc-filter-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="ofertas" name="ofertas" value="1">
                        <label class="form-check-label" for="ofertas">Solo ofertas</label>
                    </div>
                </div>
            </form>
        </div>

        <div class="sc-filters-footer">
            <button type="button" class="sc-cta" id="btnLimpiar">Limpiar todo</button>
            <button type="button" class="sc-cta sc-cta-black" data-bs-dismiss="offcanvas">Ver resultados</button>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/catalogo.js') }}"></script>
    <script src="{{ asset('js/catalogo-ui.js') }}"></script>
@endpush