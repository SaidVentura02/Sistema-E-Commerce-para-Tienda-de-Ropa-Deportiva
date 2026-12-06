<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Factura SAR {{ $factura->numero_factura_formateado }} | Sport Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;600;700&family=Barlow+Condensed:wght@700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/factura-sar.css') }}" rel="stylesheet">
</head>
<body class="py-4">
@php
    $rolUsuario = Auth::user()?->role?->nombre;
    $esPersonalInterno = in_array($rolUsuario, ['Administrador', 'Operador'], true);
    $rutaRegreso = $esPersonalInterno ? route('pedidos.index') : route('inicio');
    $textoRegreso = $esPersonalInterno ? 'Volver a pedidos' : 'Volver a la tienda';
@endphp

<div class="container" style="max-width: 860px;">

    {{-- Barra superior de navegación (oculta al imprimir) --}}
    <div class="bg-white border border-dark p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
        <a href="{{ $rutaRegreso }}" class="sc-btn-black">
            <i class="bi bi-arrow-left"></i> {{ $textoRegreso }}
        </a>

        <button type="button" onclick="window.print()" class="sc-btn-white">
            <i class="bi bi-printer"></i> Imprimir / Guardar PDF
        </button>
    </div>

    {{-- Confirmación visual de compra (solo clientes) --}}
    @unless($esPersonalInterno)
        <div class="bg-dark text-white p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2 no-print" role="alert">
            <div class="small">
                <i class="bi bi-check-circle-fill me-2"></i>
                <strong class="text-uppercase">¡Gracias por tu compra!</strong> Tu comprobante fiscal ha sido emitido correctamente.
            </div>
            <a href="{{ route('catalogo.index') }}" class="sc-btn-white py-1 px-3">Seguir comprando</a>
        </div>
    @endunless

    @php
        $tienda = $factura->caiRango->tienda ?? null;
        $estab = $tienda->codigo_establecimiento ?? '000';
        $punto = $factura->caiRango->punto_emision ?? '001';
        $tipoDoc = $factura->caiRango->tipo_documento ?? '01';
        $rangoIni = $estab . '-' . $punto . '-' . $tipoDoc . '-' . str_pad((string) ($factura->caiRango->rango_inicial ?? 1), 8, '0', STR_PAD_LEFT);
        $rangoFin = $estab . '-' . $punto . '-' . $tipoDoc . '-' . str_pad((string) ($factura->caiRango->rango_final ?? 1), 8, '0', STR_PAD_LEFT);

        $descuentoReglaMonto = round((float) ($factura->descuentos ?? 0), 2);
        $baseGravada15 = max(0, round((float) $factura->subtotal - $descuentoReglaMonto, 2));

        $pedido = $factura->pedido_id
            ? \Illuminate\Support\Facades\DB::table('pedidos')->where('id', $factura->pedido_id)->first()
            : null;

        $numeroPedido = $pedido->numero_pedido ?? null;
        $tipoEntrega = $pedido->tipo_entrega ?? null;

        $envio = \Illuminate\Support\Facades\DB::table('envios as e')
            ->join('empresas_envio as emp', 'emp.id', '=', 'e.empresa_envio_id')
            ->where('e.pedido_id', $factura->pedido_id)
            ->first(['e.numero_guia', 'e.estado', 'emp.nombre as empresa']);

        $direccionEntrega = null;
        if ($tipoEntrega === 'DOMICILIO' && !empty($pedido->direccion_id)) {
            $dirRow = \Illuminate\Support\Facades\DB::table('direcciones as dc')
                ->leftJoin('municipios as m', 'dc.municipio_id', '=', 'm.id')
                ->leftJoin('departamentos as d', 'm.departamento_id', '=', 'd.id')
                ->where('dc.id', $pedido->direccion_id)
                ->select(
                    'dc.direccion_detalle',
                    'dc.referencia',
                    'm.nombre as municipio_nombre',
                    'd.nombre as departamento_nombre'
                )
                ->first();

            if ($dirRow) {
                $partesDir = array_filter([
                    $dirRow->direccion_detalle ?? null,
                    $dirRow->municipio_nombre ?? null,
                    $dirRow->departamento_nombre ?? null,
                ]);
                $direccionEntrega = implode(', ', $partesDir);
                if (!empty($dirRow->referencia)) {
                    $direccionEntrega .= ' (Ref: ' . $dirRow->referencia . ')';
                }
            }
        }

        $descuentoAplicadoNombre = null;
        if (!empty($factura->descuento_id) && \Illuminate\Support\Facades\Schema::hasTable('descuentos')) {
            $reglaDesc = \Illuminate\Support\Facades\DB::table('descuentos')->where('id', $factura->descuento_id)->first();
            if ($reglaDesc) {
                $porcentajeFmt = rtrim(rtrim(number_format((float) $reglaDesc->porcentaje, 2), '0'), '.');
                $descuentoAplicadoNombre = str_contains($reglaDesc->nombre, '%')
                    ? $reglaDesc->nombre
                    : $reglaDesc->nombre . ' (' . $porcentajeFmt . '%)';
            }
        }

        $entero = (int) floor((float) $factura->total);
        $centavos = str_pad((string) round(((float) $factura->total - $entero) * 100), 2, '0', STR_PAD_LEFT);
        $formatter = class_exists(\NumberFormatter::class) ? new \NumberFormatter('es_HN', \NumberFormatter::SPELLOUT) : null;
        $enLetras = $formatter
            ? mb_strtoupper($formatter->format($entero)) . " LEMPIRAS CON {$centavos}/100"
            : number_format((float) $factura->total, 2) . " LEMPIRAS";
    @endphp

    {{-- Documento Fiscal SAR --}}
    <div class="invoice-sheet border border-dark p-4 p-md-5 bg-white">
        {{-- Encabezado Emisor y Datos CAI --}}
        <div class="row border-bottom border-dark pb-3 mb-3">
            <div class="col-md-7">
                <h4 class="sc-brand-title mb-1">{{ strtoupper($tienda->nombre ?? 'SPORT CENTER HONDURAS, S. DE R.L.') }}</h4>
                <p class="mb-1 small"><strong>RTN Emisor:</strong> {{ $tienda->rtn ?? '08019024123456' }}</p>
                <p class="mb-1 text-muted small">
                    <i class="bi bi-geo-alt me-1"></i>{{ $tienda->direccion ?? 'Boulevard Morazán, Tegucigalpa, M.D.C., Honduras' }}
                    @if(!empty($tienda->telefono)) · Tel: {{ $tienda->telefono }} @endif
                </p>
                <p class="mb-1 small"><strong>CAI:</strong> <span class="font-monospace">{{ $factura->caiRango->cai }}</span></p>
                <p class="mb-1 small"><strong>Rango Autorizado:</strong> <span class="font-monospace">{{ $rangoIni }}</span> al <span class="font-monospace">{{ $rangoFin }}</span></p>
                <p class="mb-0 small"><strong>Fecha Límite de Emisión:</strong> {{ $factura->caiRango->fecha_limite_emision->format('d/m/Y') }}</p>
            </div>

            <div class="col-md-5 text-md-end mt-3 mt-md-0">
                <span class="badge bg-dark rounded-0 mb-2">{{ $factura->estado }}</span>
                <div class="text-uppercase text-muted small fw-bold">Factura</div>
                <h5 class="fw-bold font-monospace text-dark mb-2">{{ $factura->numero_factura_formateado }}</h5>
                <p class="mb-1 small"><strong>Fecha y Hora:</strong> {{ $factura->fecha_emision->format('d/m/Y H:i') }}</p>
                @if($numeroPedido)
                    <p class="mb-0 small"><strong>Orden No.:</strong> <span class="font-monospace">{{ $numeroPedido }}</span></p>
                @endif
            </div>
        </div>

        {{-- Datos del Adquirente / Cliente --}}
        <div class="row p-3 mb-3 g-2 border" style="background: #eceff1;">
            <div class="col-md-7">
                <p class="mb-1 small"><strong>Nombre / Razón Social:</strong> {{ $factura->nombre_cliente }}</p>
                <p class="mb-0 small"><strong>RTN Cliente:</strong> <span class="font-monospace">{{ $factura->rtn_cliente ?: 'CONSUMIDOR FINAL' }}</span></p>
            </div>
            <div class="col-md-5 text-md-end">
                <p class="mb-1 small"><strong>No. Orden Compra Exenta:</strong> N/A</p>
                <p class="mb-1 small"><strong>No. Constancia Registro Exonerado:</strong> N/A</p>
                <p class="mb-0 small"><strong>No. Registro SAG:</strong> N/A</p>
            </div>
        </div>

        {{-- Mensaje de entrega según método (Domicilio o Retiro en Tienda) --}}
        @if($tipoEntrega === 'DOMICILIO')
            <div class="p-3 mb-4 border border-dark" style="background: #f8f9fa;">
                <div class="small fw-bold text-uppercase mb-1">
                    <i class="bi bi-truck me-1"></i> Envío a domicilio
                </div>
                @unless($esPersonalInterno)
                    <p class="small mb-1">
                        <strong>Gracias por su compra.</strong> Su pedido será enviado a la dirección:
                        <strong>{{ $direccionEntrega ?: 'Dirección registrada en su perfil' }}</strong>.
                    </p>
                @else
                    <p class="small mb-1">
                        <strong>Dirección de entrega:</strong>
                        <strong>{{ $direccionEntrega ?: 'Dirección registrada en el pedido' }}</strong>.
                    </p>
                @endunless
                <p class="small text-muted mb-0">
                    Tiempo estimado de entrega: <strong>24 a 48 horas hábiles</strong> a partir de la confirmación de su pago.
                </p>
            </div>
        @elseif($tipoEntrega === 'RETIRO_TIENDA')
            <div class="p-3 mb-4 border border-dark" style="background: #f8f9fa;">
                <div class="small fw-bold text-uppercase mb-1">
                    <i class="bi bi-shop me-1"></i> Retiro en tienda
                </div>
                @unless($esPersonalInterno)
                    <p class="small mb-1">
                        <strong>Gracias por su compra.</strong> Puede recoger su pedido en la sucursal
                        <strong>{{ $tienda->nombre ?? 'Sport Center' }}</strong>.
                    </p>
                @else
                    <p class="small mb-1">
                        <strong>Sucursal de retiro:</strong>
                        <strong>{{ $tienda->nombre ?? 'Sport Center' }}</strong>.
                    </p>
                @endunless
                <p class="small mb-0">
                    <strong>Ubicación de la tienda:</strong> {{ $tienda->direccion ?? 'Dirección de sucursal no disponible' }}
                    @if(!empty($tienda->telefono)) · <strong>Tel:</strong> {{ $tienda->telefono }} @endif
                </p>
            </div>
        @endif

        {{-- Detalle de Productos --}}
        <div class="table-responsive">
            <table class="table table-bordered border-dark align-middle mb-4">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 70px;">Cant.</th>
                        <th>Descripción</th>
                        <th class="text-end" style="width: 150px;">Precio Unit.</th>
                        <th class="text-end" style="width: 145px;">Descuento</th>
                        <th class="text-end" style="width: 140px;">Total Línea</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($factura->detalles as $detalle)
                        @php
                            $cant = (int) $detalle->cantidad;
                            $precioUnit = (float) $detalle->precio_unitario;
                            $subLinea = (float) ($detalle->subtotal ?? $detalle->importe ?? ($precioUnit * $cant));
                            $descLinea = (float) ($detalle->descuento ?? $detalle->descuentos ?? 0);

                            $precioAnterior = null;
                            if (!empty($detalle->variante_id)) {
                                $prodInfo = \Illuminate\Support\Facades\DB::table('variantes_productos as vp')
                                    ->join('productos as p', 'vp.producto_id', '=', 'p.id')
                                    ->where('vp.id', $detalle->variante_id)
                                    ->select('p.precio', 'p.precio_oferta')
                                    ->first();
                                if ($prodInfo && !empty($prodInfo->precio_oferta) && (float) $prodInfo->precio > $precioUnit) {
                                    $precioAnterior = (float) $prodInfo->precio;
                                }
                            } elseif (preg_match('/Antes:\s*L\s*([\d,]+\.\d{2})/', (string) $detalle->descripcion, $m)) {
                                $precioAnterior = (float) str_replace(',', '', $m[1]);
                            }

                            $precioMostradoUnit = $precioAnterior ?: $precioUnit;
                            $ahorroOfertaLinea = $precioAnterior
                                ? round(($precioAnterior - $precioUnit) * $cant, 2)
                                : 0.0;

                            $descLimpia = preg_replace('/\s*\[OFERTA.*?\]/', '', (string) $detalle->descripcion);
                        @endphp
                        <tr>
                            <td class="text-center">{{ $cant }}</td>
                            <td>
                                {{ $descLimpia }}
                                @if($precioAnterior)
                                    <span class="badge rounded-0 ms-1" style="background-color: #e32b2b; font-size: 9px;">OFERTA</span>
                                @endif
                            </td>
                            <td class="text-end">
                                L {{ number_format($precioMostradoUnit, 2) }}
                            </td>
                            <td class="text-end" style="color: #e32b2b;">
                                @if($descLinea > 0)
                                    <span class="fw-bold d-block">- L {{ number_format($descLinea, 2) }}</span>
                                @elseif($ahorroOfertaLinea > 0)
                                    <span class="fw-bold d-block">- L {{ number_format($ahorroOfertaLinea, 2) }}</span>
                                    <small class="text-muted d-block" style="font-size: 11px;">Ahorro oferta</small>
                                @else
                                    L 0.00
                                @endif
                            </td>
                            <td class="text-end fw-bold">L {{ number_format($subLinea - $descLinea, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($envio)
            <div class="border border-dark p-3 mb-3">
                <h6 class="fw-bold"><i class="bi bi-truck me-2"></i>Información de entrega</h6>
                <div>Transportista: <strong>{{ $envio->empresa }}</strong></div>
                <div>Número de guía interno: <strong class="font-monospace">{{ $envio->numero_guia }}</strong></div>
                <div>Cargo de entrega con ISV: <strong>L {{ number_format($pedido->costo_envio, 2) }}</strong></div>
            </div>
        @endif


        {{-- Monto en letras + Resumen Tributario SAR --}}
        <div class="row g-4 align-items-start">
            <div class="col-md-6">
                <div class="border border-dark p-3 h-100" style="background: #eceff1;">
                    <small class="text-uppercase d-block fw-bold mb-1">Valor en letras</small>
                    <p class="fw-bold small mb-3">{{ $enLetras }}</p>
                    <hr class="border-dark my-2">
                    <small class="d-block"><strong>Original:</strong> Cliente</small>
                    <small class="d-block"><strong>Copia:</strong> Obligado Tributario Emisor</small>
                </div>
            </div>

            <div class="col-md-6">
                <table class="table table-sm table-bordered border-dark mb-0">
                    <tr>
                        <td style="background: #eceff1;">Subtotal</td>
                        <td class="text-end">L {{ number_format((float) $factura->subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="background: #eceff1;">
                            Descuentos y Rebajas Otorgados
                            @if($descuentoAplicadoNombre)
                                <small class="d-block fw-bold" style="color: #e32b2b;">{{ $descuentoAplicadoNombre }}</small>
                            @endif
                        </td>
                        <td class="text-end" style="color: #e32b2b;">
                            {{ $descuentoReglaMonto > 0 ? '- L ' . number_format($descuentoReglaMonto, 2) : 'L 0.00' }}
                        </td>
                    </tr>
                    <tr>
                        <td style="background: #eceff1;">Importe Exento</td>
                        <td class="text-end">L 0.00</td>
                    </tr>
                    <tr>
                        <td style="background: #eceff1;">Importe Exonerado</td>
                        <td class="text-end">L 0.00</td>
                    </tr>
                    <tr>
                        <td style="background: #eceff1;">Importe Gravado 15%</td>
                        <td class="text-end">L {{ number_format($baseGravada15, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="background: #eceff1;">Importe Gravado 18%</td>
                        <td class="text-end">L 0.00</td>
                    </tr>
                    <tr>
                        <td style="background: #eceff1;">ISV 15%</td>
                        <td class="text-end">L {{ number_format((float) $factura->isv, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="background: #eceff1;">ISV 18%</td>
                        <td class="text-end">L 0.00</td>
                    </tr>
                    <tr class="table-dark fw-bold fs-5">
                        <td>TOTAL A PAGAR</td>
                        <td class="text-end">L {{ number_format((float) $factura->total, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="text-center text-muted small mt-4 pt-3 border-top border-dark">
            ¡Gracias por su compra en Sport Center! · ¡La Factura es beneficio de todos, exíjala!
        </div>
    </div>

    {{-- Botón inferior de navegación --}}
    <div class="text-center mt-4 no-print">
        <a href="{{ $rutaRegreso }}" class="sc-btn-black py-3 px-4">
            <i class="bi {{ $esPersonalInterno ? 'bi-box-seam' : 'bi-shop' }}"></i> {{ $textoRegreso }}
        </a>
    </div>

</div>
</body>
</html>