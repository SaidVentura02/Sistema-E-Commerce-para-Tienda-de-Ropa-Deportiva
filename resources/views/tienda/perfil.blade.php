<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mi Perfil | Sport Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;600;700&family=Barlow+Condensed:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="{{ asset('css/perfil-cliente.css') }}" rel="stylesheet">
</head>
<body class="py-4">
@php
    $rtnActual = $cliente->rtn ?? ($cliente->rtn_fiscal ?? '');
    $nombreFiscalActual = $cliente->nombre_fiscal ?? ($cliente->nombre_completo ?? $user->name);
    $correoFiscalActual = $cliente->correo_fiscal ?? $user->email;
    $telefonoActual = $cliente->telefono ?? ($user->telefono ?? '');
    $fechaNacRaw = $cliente->fecha_nacimiento ?? ($user->fecha_nacimiento ?? null);
    $fechaNacActual = $fechaNacRaw ? \Illuminate\Support\Carbon::parse($fechaNacRaw)->format('Y-m-d') : '';
    $bloqueaFechaNac = !empty($fechaNacActual);
    $dirPrincipal = $direcciones->first();
    $latInicial = (float) old('latitud', $dirPrincipal->latitud ?? 14.0723);
    $lngInicial = (float) old('longitud', $dirPrincipal->longitud ?? -87.1921);
    $dirDetInicial = old('direccion_detalle') ?: ($dirPrincipal->direccion_detalle ?? 'Tegucigalpa, Francisco Morazán, Honduras');
    $ciudadDetInicial = $dirPrincipal->municipio_nombre ?? 'Distrito Central';
    $deptoDetInicial = $dirPrincipal->departamento_nombre ?? 'Francisco Morazán';
@endphp

<div class="container"
     id="perfilConfig"
     style="max-width: 1080px;"
     data-api-reverse="{{ route('api.ubicacion.reverse') }}"
     data-lat-inicial="{{ $latInicial }}"
     data-lng-inicial="{{ $lngInicial }}"
     data-dir-inicial="{{ $dirDetInicial }}"
     data-ciudad-inicial="{{ $ciudadDetInicial }}"
     data-depto-inicial="{{ $deptoDetInicial }}">

    <div class="sc-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="sc-title mb-0"><i class="bi bi-person-badge me-2"></i>Mi Perfil · Sport Center</h4>
            <small class="text-muted">{{ $user->name }} ({{ $user->email }})</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('inicio') }}" class="sc-btn-light"><i class="bi bi-shop"></i> Ir a la tienda</a>
            <a href="{{ route('pedidos.index') }}" class="sc-btn-dark"><i class="bi bi-bag-check"></i> Mis pedidos</a>
            <a href="{{ route('facturas.cliente.index') }}" class="sc-btn-dark"><i class="bi bi-receipt"></i> Mis facturas</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success rounded-0 border-dark">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger rounded-0 border-dark">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger rounded-0 border-dark">
            <ul class="mb-0 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4 mb-4">
        {{-- Datos personales y descuento por edad/cumpleaños --}}
        <div class="col-lg-6">
            <div class="sc-card p-4 h-100">
                <h5 class="sc-title border-bottom border-dark pb-2 mb-3">Datos Personales</h5>
                <form action="{{ route('perfil.datos.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nombre completo *</label>
                        <input type="text" name="name" class="form-control rounded-0 border-dark" value="{{ old('name', $user->name) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Correo electrónico *</label>
                        <input type="email" name="email" class="form-control rounded-0 border-dark" value="{{ old('email', $user->email) }}" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold">Teléfono</label>
                            <input type="text" name="telefono" class="form-control rounded-0 border-dark" value="{{ old('telefono', $telefonoActual) }}" placeholder="9999-9999">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold">Fecha de nacimiento</label>
                            <input type="date"
                                   name="fecha_nacimiento"
                                   class="form-control rounded-0 border-dark {{ $bloqueaFechaNac ? 'bg-light' : '' }}"
                                   value="{{ old('fecha_nacimiento', $fechaNacActual) }}"
                                   {{ $bloqueaFechaNac ? 'readonly disabled' : '' }}>
                            @if($bloqueaFechaNac)
                                <small class="text-muted" style="font-size: 11px;">Ya registrada: no se puede volver a modificar.</small>
                            @else
                                <small class="text-muted" style="font-size: 11px;">Solo podrás ingresarla una vez (aplica para descuentos por edad o cumpleaños).</small>
                            @endif
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold">Nueva contraseña (opcional)</label>
                            <input type="password" name="password" class="form-control rounded-0 border-dark" autocomplete="new-password">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold">Confirmar contraseña</label>
                            <input type="password" name="password_confirmation" class="form-control rounded-0 border-dark" autocomplete="new-password">
                        </div>
                    </div>

                    <button type="submit" class="sc-btn-dark">
                        <i class="bi bi-check2-circle"></i> Guardar datos personales
                    </button>
                </form>
            </div>
        </div>

        {{-- Datos de facturación SAR (RTN) --}}
        <div class="col-lg-6">
            <div class="sc-card p-4 h-100">
                <h5 class="sc-title border-bottom border-dark pb-2 mb-3">Facturación SAR y RTN</h5>
                <form action="{{ route('perfil.fiscal.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nombre o Razón Social para Factura *</label>
                        <input type="text" name="nombre_fiscal" class="form-control rounded-0 border-dark" value="{{ old('nombre_fiscal', $nombreFiscalActual) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">RTN (Registro Tributario Nacional)</label>
                        <input type="text" name="rtn_fiscal" class="form-control rounded-0 border-dark" value="{{ old('rtn_fiscal', $rtnActual) }}" placeholder="Ej: 08011990123456 o Consumidor Final">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Correo para comprobantes</label>
                        <input type="email" name="correo_fiscal" class="form-control rounded-0 border-dark" value="{{ old('correo_fiscal', $correoFiscalActual) }}">
                    </div>

                    <button type="submit" class="sc-btn-dark">
                        <i class="bi bi-receipt"></i> Guardar datos fiscales
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Libreta de direcciones en Honduras con Mapa --}}
    <div class="sc-card p-4 mb-4">
        <h5 class="sc-title border-bottom border-dark pb-2 mb-3">Libreta de Direcciones de Entrega (Honduras)</h5>

        <div class="row g-4">
            <div class="col-lg-5">
                <form action="{{ route('perfil.direcciones.store') }}" method="POST" id="formNuevaDireccionPerfil" class="border border-dark p-3" style="background: #f8f9fa;">
                    @csrf
                    <h6 class="fw-bold text-uppercase small mb-3">Agregar nueva dirección</h6>

                    <div class="row g-2 mb-2">
                        <div class="col-sm-5">
                            <label class="form-label small fw-bold">Etiqueta</label>
                            <input type="text" name="etiqueta" class="form-control form-control-sm rounded-0 border-dark" value="{{ old('etiqueta') }}" placeholder="Casa, Oficina">
                        </div>
                        <div class="col-sm-7">
                            <label class="form-label small fw-bold">Quien recibe *</label>
                            <input type="text" name="nombre_recibe" class="form-control form-control-sm rounded-0 border-dark" value="{{ old('nombre_recibe', $user->name) }}" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold">Teléfono *</label>
                            <input type="text" name="telefono" class="form-control form-control-sm rounded-0 border-dark" value="{{ old('telefono', $telefonoActual) }}" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold">Departamento *</label>
                            <select id="selectDepartamentoNueva" class="form-select form-select-sm rounded-0 border-dark" required>
                                <option value="">Selecciona...</option>
                                @foreach($departamentos as $depto)
                                    <option value="{{ $depto->id }}" data-nombre="{{ $depto->nombre }}">{{ $depto->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Municipio / Ciudad *</label>
                        <select name="municipio_id" id="selectMunicipioNueva" class="form-select form-select-sm rounded-0 border-dark" required>
                            <option value="">Selecciona departamento primero...</option>
                            @foreach($municipios as $muni)
                                <option value="{{ $muni->id }}" data-depto="{{ $muni->departamento_id }}" data-nombre="{{ $muni->nombre }}">{{ $muni->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Ubicación exacta en el mapa *</label>
                        <div id="perfil-location-preview" class="location-preview-box {{ old('direccion_detalle') ? 'selected' : '' }}">
                            <div class="fw-bold small text-dark" id="perfil-location-title">
                                @if(old('direccion_detalle'))
                                    <i class="bi bi-check-circle-fill me-1"></i> {{ old('direccion_detalle') }}
                                @else
                                    <i class="bi bi-pin-map me-1"></i> Aún no has marcado tu ubicación en el mapa
                                @endif
                            </div>
                            <small class="text-muted d-block mt-1" id="perfil-location-coords" style="font-size: 11px;">
                                @if(old('latitud') && old('longitud'))
                                    Coordenadas: {{ old('latitud') }}, {{ old('longitud') }}
                                @else
                                    Al elegir departamento y municipio el mapa se centrará en esa zona; ábrelo para fijar el punto exacto.
                                @endif
                            </small>
                            <button type="button" class="sc-btn-dark py-1 px-2 mt-2 small" data-bs-toggle="modal" data-bs-target="#modalMapaPerfil">
                                <i class="bi bi-geo-alt-fill"></i> Abrir mapa
                            </button>
                        </div>
                        <input type="hidden" name="direccion_detalle" id="perfil_direccion_detalle" value="{{ old('direccion_detalle') }}" required>
                        <input type="hidden" name="latitud" id="perfil_latitud" value="{{ old('latitud') }}" required>
                        <input type="hidden" name="longitud" id="perfil_longitud" value="{{ old('longitud') }}" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Punto de referencia</label>
                        <input type="text" name="referencia" class="form-control form-control-sm rounded-0 border-dark" value="{{ old('referencia') }}" placeholder="Color de portón, frente a...">
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input rounded-0 border-dark" type="checkbox" name="es_principal" value="1" id="checkPrincipalNueva" {{ old('es_principal') ? 'checked' : '' }}>
                        <label class="form-check-label small" for="checkPrincipalNueva">Marcar como dirección principal</label>
                    </div>

                    <button type="submit" class="sc-btn-dark w-100 justify-content-center">
                        <i class="bi bi-plus-lg"></i> Guardar dirección
                    </button>
                </form>
            </div>

            <div class="col-lg-7">
                @forelse($direcciones as $dir)
                    @php
                        $esPrin = Schema::hasColumn('direcciones', 'es_principal') && !empty($dir->es_principal);
                        $tituloDir = $dir->alias ?? ($dir->etiqueta ?? 'Entrega');
                    @endphp
                    <div class="border {{ $esPrin ? 'border-dark border-2' : 'border-secondary' }} p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <span class="badge bg-dark rounded-0 me-1">{{ $tituloDir }}</span>
                                @if($esPrin)
                                    <span class="badge bg-success rounded-0">Principal</span>
                                @endif
                                <div class="fw-bold mt-1">{{ $dir->nombre_recibe ?? $user->name }} @if(!empty($dir->telefono)) · <span class="text-muted small">{{ $dir->telefono }}</span> @endif</div>
                                <div class="small">{{ $dir->direccion_detalle }}</div>
                                @if(isset($dir->latitud, $dir->longitud) && $dir->latitud !== null && $dir->longitud !== null)
                                    <div class="small text-muted font-monospace">Coordenadas ({{ $dir->latitud }}, {{ $dir->longitud }})</div>
                                @endif
                                <div class="small text-muted">{{ $dir->municipio_nombre ?? '' }}{{ !empty($dir->departamento_nombre) ? ', ' . $dir->departamento_nombre : '' }}</div>
                                @if(!empty($dir->referencia))
                                    <div class="small text-muted">Ref: {{ $dir->referencia }}</div>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap gap-1">
                                @if(!$esPrin)
                                    <form action="{{ route('perfil.direcciones.principal', $dir->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="sc-btn-light py-1 px-2" title="Hacer principal">Principal</button>
                                    </form>
                                @endif
                                <form action="{{ route('perfil.direcciones.destroy', $dir->id) }}" method="POST" onsubmit="return confirm('¿Eliminar esta dirección?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-0" title="Eliminar"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="border border-dark p-4 text-center text-muted">
                        Aún no tienes direcciones guardadas en tu libreta.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Seguimiento de envíos --}}
    <div class="sc-card p-4">
        <h5 class="sc-title border-bottom border-dark pb-2 mb-3">Seguimiento de Envíos y Pedidos</h5>
        <div class="table-responsive">
            <table class="table table-bordered border-dark align-middle mb-0 small">
                <thead class="table-dark">
                    <tr>
                        <th>Pedido</th>
                        <th>Entrega</th>
                        <th>Transportista / Guía</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pedidosRecientes as $ped)
                        <tr>
                            <td>
                                <strong class="font-monospace">{{ $ped->numero_pedido }}</strong><br>
                                <span class="text-muted">{{ $ped->fecha_pedido ? \Illuminate\Support\Carbon::parse($ped->fecha_pedido)->format('d/m/Y H:i') : '' }}</span>
                            </td>
                            <td>
                                @if($ped->tipo_entrega === 'DOMICILIO')
                                    <span class="badge bg-dark rounded-0">Domicilio</span>
                                    <div class="mt-1">Envío: <strong>L {{ number_format((float) $ped->costo_envio, 2) }}</strong></div>
                                @else
                                    <span class="badge bg-secondary rounded-0">Retiro en tienda</span>
                                    <div class="mt-1">{{ $ped->sucursal_nombre ?? 'Sucursal' }}</div>
                                @endif
                            </td>
                            <td>
                                <div>Transportista: <strong>{{ $ped->empresa_envio ?? ($ped->tipo_entrega === 'RETIRO_TIENDA' ? ($ped->sucursal_nombre ?? 'Tienda') : 'Por asignar') }}</strong></div>
                                <div>Guía: <strong class="font-monospace">{{ $ped->numero_guia ?? 'N/A' }}</strong></div>
                            </td>
                            <td>
                                <div>Pedido: <span class="badge bg-dark rounded-0">{{ $ped->estado_pedido }}</span></div>
                                @if(!empty($ped->estado_envio))
                                    <div class="mt-1">Envío: <span class="badge bg-info text-dark rounded-0">{{ $ped->estado_envio }}</span></div>
                                @endif
                            </td>
                            <td>
                                @if(!empty($ped->factura_id))
                                    <a href="{{ route('factura.sar', $ped->factura_id) }}" class="sc-btn-light py-1 px-2">
                                        <i class="bi bi-file-earmark-text"></i> Factura SAR
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">Aún no tienes pedidos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Mapa Interactivo --}}
<div class="modal fade" id="modalMapaPerfil" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-0 border-dark">
            <div class="modal-header border-bottom border-dark">
                <h5 class="modal-title sc-title"><i class="bi bi-geo-alt-fill me-1"></i> Selecciona tu punto exacto de entrega</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <small class="text-muted">Haz clic en el mapa o arrastra el marcador hasta tu ubicación exacta.</small>
                    <button type="button" class="sc-btn-light py-1 px-2" id="btnPerfilGps"><i class="bi bi-crosshair"></i> Usar mi ubicación GPS</button>
                </div>
                <div id="mapaPerfilEntrega"></div>
                <div class="mt-3 p-2 border border-dark" style="background: #eceff1;">
                    <small class="text-muted d-block">Dirección detectada:</small>
                    <strong id="perfilModalDireccionTexto" class="small">Mueve el marcador para detectar la dirección...</strong>
                    <div class="text-muted small mt-1" id="perfilModalCoordsTexto">
                        Lat: {{ number_format($latInicial, 6) }}, Lng: {{ number_format($lngInicial, 6) }}
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top border-dark">
                <button type="button" class="sc-btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="sc-btn-dark" id="btnPerfilConfirmarUbicacion" data-bs-dismiss="modal">
                    <i class="bi bi-check2-circle"></i> Confirmar ubicación
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="{{ asset('js/perfil-cliente.js') }}"></script>
</body>
</html>