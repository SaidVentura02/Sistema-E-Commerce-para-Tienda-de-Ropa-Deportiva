<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Factura SAR {{ $factura->numero_factura_formateado }} | Sport Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
        }
    </style>
</head>
<body class="bg-light py-4">
<div class="container" style="max-width: 860px;">

    {{-- Barra superior de navegación (oculta al imprimir) --}}
    <div class="card mb-3 border-0 shadow-sm no-print">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <a href="{{ route('inicio') }}" class="btn btn-dark">
                <i class="bi bi-arrow-left me-1"></i> Volver a la tienda
            </a>

            <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-printer me-1"></i> Imprimir / Guardar PDF
            </button>
        </div>
    </div>

    {{-- Confirmación visual de compra --}}
    <div class="alert alert-success border-0 shadow-sm d-flex align-items-center justify-content-between no-print" role="alert">
        <div>
            <i class="bi bi-check-circle-fill me-2"></i>
            <strong>¡Compra confirmada!</strong> Tu comprobante fiscal ha sido emitido correctamente.
        </div>
        <a href="{{ route('catalogo.index') }}" class="btn btn-sm btn-success">Seguir comprando</a>
    </div>

    @php
        $tienda = $factura->caiRango->tienda ?? null;
        $estab = $tienda->codigo_establecimiento ?? '000';
        $punto = $factura->caiRango->punto_emision ?? '001';
        $tipoDoc = $factura->caiRango->tipo_documento ?? '01';
        $rangoIni = $estab . '-' . $punto . '-' . $tipoDoc . '-' . str_pad((string) ($factura->caiRango->rango_inicial ?? 1), 8, '0', STR_PAD_LEFT);
        $rangoFin = $estab . '-' . $punto . '-' . $tipoDoc . '-' . str_pad((string) ($factura->caiRango->rango_final ?? 1), 8, '0', STR_PAD_LEFT);
        $baseGravada15 = max(0, round((float) $factura->subtotal - (float) $factura->descuentos, 2));

        $numeroPedido = $factura->pedido_id
            ? \Illuminate\Support\Facades\DB::table('pedidos')->where('id', $factura->pedido_id)->value('numero_pedido')
            : null;

        // Conversión del total a letras (Lempiras)
        $entero = (int) floor((float) $factura->total);
        $centavos = str_pad((string) round(((float) $factura->total - $entero) * 100), 2, '0', STR_PAD_LEFT);
        $formatter = class_exists(\NumberFormatter::class) ? new \NumberFormatter('es_HN', \NumberFormatter::SPELLOUT) : null;
        $enLetras = $formatter
            ? mb_strtoupper($formatter->format($entero)) . " LEMPIRAS CON {$centavos}/100"
            : number_format((float) $factura->total, 2) . " LEMPIRAS";
    @endphp

    {{-- Documento Fiscal SAR --}}
    <div class="card border-0 shadow p-4 p-md-5 bg-white">
        {{-- Encabezado Emisor y Datos CAI --}}
        <div class="row border-bottom pb-3 mb-3">
            <div class="col-md-7">
                <h4 class="fw-bold mb-1">{{ strtoupper($tienda->nombre ?? 'SPORT CENTER HONDURAS, S. DE R.L.') }}</h4>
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
                <span class="badge {{ $factura->estado === 'EMITIDA' ? 'bg-success' : 'bg-secondary' }} mb-2">{{ $factura->estado }}</span>
                <div class="text-uppercase text-muted small fw-semibold">Factura</div>
                <h5 class="fw-bold font-monospace text-dark mb-2">{{ $factura->numero_factura_formateado }}</h5>
                <p class="mb-1 small"><strong>Fecha y Hora:</strong> {{ $factura->fecha_emision->format('d/m/Y H:i') }}</p>
                @if($numeroPedido)
                    <p class="mb-0 small"><strong>Orden No.:</strong> <span class="font-monospace">{{ $numeroPedido }}</span></p>
                @endif
            </div>
        </div>

        {{-- Datos del Adquirente / Cliente --}}
        <div class="row bg-light rounded p-3 mb-4 g-2 border">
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

        {{-- Detalle de Productos --}}
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-4">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 70px;">Cant.</th>
                        <th>Descripción</th>
                        <th class="text-end" style="width: 130px;">Precio Unit.</th>
                        <th class="text-end" style="width: 130px;">Descuento</th>
                        <th class="text-end" style="width: 140px;">Total Línea</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($factura->detalles as $detalle)
                        @php
                            $subLinea = (float) ($detalle->subtotal ?? $detalle->importe ?? ($detalle->precio_unitario * $detalle->cantidad));
                            $descLinea = (float) ($detalle->descuento ?? $detalle->descuentos ?? 0);
                        @endphp
                        <tr>
                            <td class="text-center">{{ $detalle->cantidad }}</td>
                            <td>{{ $detalle->descripcion }}</td>
                            <td class="text-end">L {{ number_format((float) $detalle->precio_unitario, 2) }}</td>
                            <td class="text-end text-success">
                                {{ $descLinea > 0 ? '- L ' . number_format($descLinea, 2) : 'L 0.00' }}
                            </td>
                            <td class="text-end fw-semibold">L {{ number_format($subLinea - $descLinea, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Monto en letras + Resumen Tributario SAR --}}
        <div class="row g-4 align-items-start">
            <div class="col-md-6">
                <div class="border rounded p-3 bg-light h-100">
                    <small class="text-muted text-uppercase d-block fw-semibold mb-1">Valor en letras</small>
                    <p class="fw-bold small mb-3">{{ $enLetras }}</p>
                    <hr class="my-2">
                    <small class="text-muted d-block"><strong>Original:</strong> Cliente</small>
                    <small class="text-muted d-block"><strong>Copia:</strong> Obligado Tributario Emisor</small>
                </div>
            </div>

            <div class="col-md-6">
                <table class="table table-sm table-bordered mb-0">
                    <tr>
                        <td class="bg-light">Subtotal</td>
                        <td class="text-end">L {{ number_format((float) $factura->subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="bg-light">Descuentos y Rebajas Otorgados</td>
                        <td class="text-end text-success">
                            {{ (float) $factura->descuentos > 0 ? '- L ' . number_format((float) $factura->descuentos, 2) : 'L 0.00' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="bg-light">Importe Exento</td>
                        <td class="text-end">L 0.00</td>
                    </tr>
                    <tr>
                        <td class="bg-light">Importe Exonerado</td>
                        <td class="text-end">L 0.00</td>
                    </tr>
                    <tr>
                        <td class="bg-light">Importe Gravado 15%</td>
                        <td class="text-end">L {{ number_format($baseGravada15, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="bg-light">Importe Gravado 18%</td>
                        <td class="text-end">L 0.00</td>
                    </tr>
                    <tr>
                        <td class="bg-light">ISV 15%</td>
                        <td class="text-end">L {{ number_format((float) $factura->isv, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="bg-light">ISV 18%</td>
                        <td class="text-end">L 0.00</td>
                    </tr>
                    <tr class="table-dark fw-bold fs-5">
                        <td>TOTAL A PAGAR</td>
                        <td class="text-end">L {{ number_format((float) $factura->total, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="text-center text-muted small mt-4 pt-3 border-top">
            ¡La Factura es beneficio de todos, exíjala! · Gracias por su compra en Sport Center.
        </div>
    </div>

    {{-- Botón inferior para volver a la tienda --}}
    <div class="text-center mt-4 no-print">
        <a href="{{ route('inicio') }}" class="btn btn-dark btn-lg px-4">
            <i class="bi bi-shop me-2"></i> Volver a la tienda
        </a>
    </div>

</div>
</body>
</html>