@extends('layouts.tienda')

@section('titulo', 'Catálogo')

@section('content')
    <style>
        /* =========================================================
           Valores medidos en adidas.com/us/men (dic-2026)
           - Migas: 16px/24px subrayadas
           - H1: adidasFG 700, 46px/48px, +3.5px, MAYÚSCULAS; contador en gris al lado
           - Barra "Filter & Sort": CTA blanco, borde negro, 16px bold, 34px alto; badge negro 16px
           - Rejilla: 4 columnas, separación 6px
           - Tarjeta: imagen con fondo #eceff1; detalle con padding 8px, 14px/20px;
             precio bold, nombre normal, info gris #767677
           - Paginación: "Página X de Y" 16px + botones CTA 48px alto, padding 0 16px
           ========================================================= */
        .ad-plp { font-family: 'AdihausDIN', 'Barlow', Helvetica, Arial, sans-serif; color: #000; }

        .ad-crumbs { display: flex; gap: 8px; list-style: none; padding: 0; margin: 0 0 16px; font-size: 16px; line-height: 24px; }
        .ad-crumbs a { color: #000; text-decoration: underline; }
        .ad-crumbs li + li::before { content: '/'; margin-right: 8px; color: #767677; }

        .ad-plp-title {
            font-family: 'adidasFG', 'Barlow Condensed', 'Arial Narrow', sans-serif;
            font-weight: 700; font-size: 46px; line-height: 48px; letter-spacing: 3.5px;
            text-transform: uppercase; margin: 0;
        }
        .ad-plp-count { font-size: 16px; line-height: 22px; color: #767677; margin-left: 8px; vertical-align: super; }
        .ad-plp-sub { font-size: 16px; line-height: 22px; color: #000; margin: 8px 0 0; }
        @media (max-width: 767.98px) {
            .ad-plp-title { font-size: 30px; line-height: 34px; letter-spacing: 2px; }
        }

        .ad-toolbar {
            position: sticky; top: 0; z-index: 20; background: #fff;
            display: flex; justify-content: space-between; align-items: center;
            min-height: 50px; margin-top: 16px; gap: 8px;
        }
        .ad-cta {
            display: inline-flex; align-items: center; gap: 8px;
            height: 34px; padding: 0 8px; border: 1px solid #000; border-radius: 0;
            background: #fff; color: #000; font-size: 16px; line-height: 24px; font-weight: 700;
            text-decoration: none; cursor: pointer;
        }
        .ad-cta:hover { background: #000; color: #fff; }
        .ad-cta-lg { height: 48px; padding: 0 16px; }
        .ad-filter-count {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 16px; height: 16px; padding: 0 4px; background: #000; color: #fff;
            font-size: 12px; font-weight: 700; line-height: 20px;
        }
        .ad-cta:hover .ad-filter-count { background: #fff; color: #000; }
        .ad-results { font-size: 14px; line-height: 20px; color: #767677; }

        /* Panel de filtros (lateral derecho, como en adidas) */
        .ad-filters.offcanvas { width: 420px; max-width: 100vw; border-left: 0; }
        .ad-filters .offcanvas-header { padding: 16px 24px; border-bottom: 1px solid #eceff1; }
        .ad-filters .offcanvas-title {
            font-family: 'adidasFG', 'Barlow Condensed', sans-serif; font-weight: 700;
            font-size: 24px; line-height: 28px; letter-spacing: 2.5px; text-transform: uppercase;
        }
        .ad-filters .offcanvas-body { padding: 0 24px 24px; }
        .ad-filter-group { padding: 20px 0; border-bottom: 1px solid #eceff1; }
        .ad-filter-group .form-label, .ad-filter-group > span.form-label {
            font-size: 16px; line-height: 24px; font-weight: 700; text-transform: uppercase; margin-bottom: 8px;
        }
        .ad-filters .form-control, .ad-filters .form-select {
            border-radius: 0; border: 1px solid #767677; height: 48px; font-size: 16px; color: #000;
        }
        .ad-filters .form-control:focus, .ad-filters .form-select:focus { border-color: #000; box-shadow: none; }
        .ad-filters .form-check-input { border-radius: 0; border-color: #000; width: 20px; height: 20px; margin-top: 2px; }
        .ad-filters .form-check-input:checked { background-color: #000; border-color: #000; }
        .ad-filters .form-check-input:focus { box-shadow: none; }
        .ad-filters .form-check-label { font-size: 16px; line-height: 24px; margin-left: 4px; }
        .ad-filters-footer { display: flex; gap: 8px; padding: 16px 24px; border-top: 1px solid #eceff1; }
        .ad-filters-footer .ad-cta { flex: 1; justify-content: center; height: 48px; }
        .ad-cta-black { background: #000; color: #fff; }
        .ad-cta-black:hover { background: #fff; color: #000; }

        /* Rejilla: 4 columnas con 6px entre tarjetas */
        #gridProductos { --bs-gutter-x: 6px; --bs-gutter-y: 6px; margin-top: 3px; }

        /* Tarjetas que genera catalogo.js (se ajustan sin tocar el JS) */
        #gridProductos .card {
            border: 1px solid transparent; border-radius: 0; box-shadow: none !important; height: 100%;
        }
        #gridProductos .card:hover { border-color: #000; }
        #gridProductos .card-img-top, #gridProductos .card img {
            border-radius: 0; background: #eceff1; aspect-ratio: 1 / 1; object-fit: cover; width: 100%;
        }
        #gridProductos .card-body { padding: 8px; font-size: 14px; line-height: 20px; text-align: left !important; }
        #gridProductos .card-body h5, #gridProductos .card-body h6, #gridProductos .card-title {
            font-size: 14px !important; line-height: 20px; font-weight: 400 !important; margin: 2px 0 0; color: #000;
        }
        #gridProductos .card-body .text-muted, #gridProductos .card-body small { color: #767677 !important; font-size: 14px; }
        #gridProductos .card-body .text-decoration-line-through { color: #767677; font-size: 12px; }
        #gridProductos .card-body .text-danger { color: #e32b2b !important; font-weight: 700; }
        #gridProductos .card-body .fw-bold, #gridProductos .card-body strong { font-weight: 700; }
        #gridProductos .card-footer { background: #fff; border: 0; padding: 0 8px 12px; text-align: left !important; }
        #gridProductos .card .btn {
            border-radius: 0; font-size: 14px; font-weight: 700; padding: 0;
            background: none !important; border: 0; color: #000 !important; text-decoration: underline;
        }
        #gridProductos .card .btn:hover { background: #000 !important; color: #fff !important; text-decoration: none; }
        #gridProductos .badge {
            border-radius: 0 !important; background: #fff !important; color: #000 !important;
            font-size: 12px; font-weight: 700; padding: 0 6px; line-height: 20px;
        }
        #gridProductos a { color: #000; text-decoration: none; }

        /* Paginación */
        #paginacion { gap: 8px; align-items: center; margin: 48px 0 64px; }
        #paginacion .page-link {
            border: 1px solid #000 !important; border-radius: 0 !important; color: #000;
            min-width: 48px; height: 48px; padding: 0 16px; display: flex; align-items: center; justify-content: center;
            font-size: 16px; font-weight: 700; background: #fff; margin: 0;
        }
        #paginacion .page-link:hover { background: #000; color: #fff; }
        #paginacion .page-item.active .page-link { background: #000; color: #fff; }
        #paginacion .page-item.disabled .page-link { border-color: #c8cbcc !important; color: #c8cbcc; }
        #paginacion .page-link:focus { box-shadow: none; }

        #sinResultados { font-size: 16px; color: #000 !important; }
        #errorCatalogo { border-radius: 0; }
    </style>

    <section class="ad-plp pt-4" id="appCatalogo" data-url="{{ route('catalogo.listado') }}">
        <div class="container-fluid px-3 px-xl-5">
            <ol class="ad-crumbs" aria-label="Migas de pan">
                <li><a href="{{ url('/') }}">Inicio</a></li>
                <li>Catálogo</li>
            </ol>

            <h1 class="ad-plp-title">Catálogo<span class="ad-plp-count" id="contadorProductos"></span></h1>
            <p class="ad-plp-sub">Encuentra tu equipamiento deportivo con los filtros.</p>

            <div class="ad-toolbar">
                <span class="ad-results d-none d-md-inline"></span>
                <button type="button" class="ad-cta ms-auto" data-bs-toggle="offcanvas" data-bs-target="#panelFiltros" aria-controls="panelFiltros">
                    Filtrar y ordenar
                    <span class="ad-filter-count d-none" id="contadorFiltros">0</span>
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
    <div class="offcanvas offcanvas-end ad-filters ad-plp" tabindex="-1" id="panelFiltros" aria-labelledby="panelFiltrosTitulo">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title" id="panelFiltrosTitulo">Filtrar y ordenar</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>

        <div class="offcanvas-body">
            <form id="formFiltros" novalidate>
                <div class="ad-filter-group">
                    <label for="orden" class="form-label">Ordenar por</label>
                    <select class="form-select" id="orden" name="orden">
                        <option value="recientes">Más recientes</option>
                        <option value="precio_asc">Precio: menor a mayor</option>
                        <option value="precio_desc">Precio: mayor a menor</option>
                        <option value="nombre">Nombre (A-Z)</option>
                    </select>
                </div>

                <div class="ad-filter-group">
                    <label for="q" class="form-label">Buscar</label>
                    <input type="search" class="form-control" id="q" name="q" maxlength="100" placeholder="Nombre del producto">
                </div>

                <div class="ad-filter-group">
                    <label for="genero" class="form-label">Género</label>
                    <select class="form-select" id="genero" name="genero">
                        <option value="">Todos</option>
                        @foreach ($generos as $genero)
                            <option value="{{ $genero }}">{{ $genero }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ad-filter-group">
                    <label for="marca" class="form-label">Marca</label>
                    <select class="form-select" id="marca" name="marca">
                        <option value="">Todas</option>
                        @foreach ($marcas as $marca)
                            <option value="{{ $marca }}">{{ $marca }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ad-filter-group">
                    <label for="categoria" class="form-label">Categoría</label>
                    <select class="form-select" id="categoria" name="categoria">
                        <option value="">Todas</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria }}">{{ $categoria }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ad-filter-group">
                    <label for="disciplina" class="form-label">Disciplina</label>
                    <select class="form-select" id="disciplina" name="disciplina">
                        <option value="">Todas</option>
                        @foreach ($disciplinas as $disciplina)
                            <option value="{{ $disciplina }}">{{ $disciplina }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ad-filter-group">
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

                <div class="ad-filter-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="ofertas" name="ofertas" value="1">
                        <label class="form-check-label" for="ofertas">Solo ofertas</label>
                    </div>
                </div>
            </form>
        </div>

        <div class="ad-filters-footer">
            <button type="button" class="ad-cta" id="btnLimpiar">Limpiar todo</button>
            <button type="button" class="ad-cta ad-cta-black" data-bs-dismiss="offcanvas">Ver resultados</button>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/catalogo.js') }}"></script>
    <script>
        // Insignia negra con el número de filtros activos (como en adidas). No interfiere con catalogo.js.
        (function () {
            const form = document.getElementById('formFiltros');
            const badge = document.getElementById('contadorFiltros');
            if (!form || !badge) return;
            const contar = () => {
                let n = 0;
                ['q', 'genero', 'marca', 'categoria', 'disciplina', 'precio_min', 'precio_max'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el && el.value.trim() !== '') n++;
                });
                if (document.getElementById('ofertas')?.checked) n++;
                badge.textContent = n;
                badge.classList.toggle('d-none', n === 0);
            };
            form.addEventListener('input', contar);
            form.addEventListener('change', contar);
            document.getElementById('btnLimpiar')?.addEventListener('click', () => setTimeout(contar, 0));
            document.addEventListener('DOMContentLoaded', () => setTimeout(contar, 300));
            setTimeout(contar, 300);
        })();
    </script>
@endpush