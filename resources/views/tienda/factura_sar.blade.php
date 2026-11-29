<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura SAR - {{ $factura->numero_factura_formateado }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">
<div class="container" style="max-width: 820px;">

    <div class="card mb-3 border-0 shadow-sm">
        <div class="card-body d-flex justify-content-between align-items-center">
            <span class="fw-bold text-secondary">Demo Facturación SAR (TiDB Cloud)</span>
            <select class="form-select w-auto" onchange="window.location.href='/factura-sar/' + this.value">
                @foreach($listaFacturas as $item)
                    <option value="{{ $item->id }}" {{ $item->id == $factura->id ? 'selected' : '' }}>
                        {{ $item->numero_factura_formateado }} — {{ $item->nombre_cliente }} (L {{ number_format($item->total, 2) }})
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="card border-0 shadow p-4">
        <div class="row border-bottom pb-3 mb-3">
            <div class="col-md-7">
                <h4 class="fw-bold mb-1">{{ strtoupper($factura->caiRango->tienda->nombre ?? 'SPORT CENTER HONDURAS') }}</h4>
                <p class="mb-0 text-muted small">RTN: {{ $factura->caiRango->tienda->rtn ?? '08019024123456' }} · {{ $factura->caiRango->tienda->direccion ?? 'Tegucigalpa' }}</p>
                <p class="mb-0 small"><strong>CAI:</strong> <span class="font-monospace">{{ $factura->caiRango->cai }}</span></p>
                <p class="mb-0 small">
                    <strong>Rango Autorizado:</strong>
                    {{ $factura->caiRango->tienda->codigo_establecimiento ?? '000' }}-{{ $factura->caiRango->punto_emision }}-{{ $factura->caiRango->tipo_documento }}-{{ str_pad($factura->caiRango->rango_inicial, 8, '0', STR_PAD_LEFT) }}
                    al
                    {{ $factura->caiRango->tienda->codigo_establecimiento ?? '000' }}-{{ $factura->caiRango->punto_emision }}-{{ $factura->caiRango->tipo_documento }}-{{ str_pad($factura->caiRango->rango_final, 8, '0', STR_PAD_LEFT) }}
                </p>
                <p class="mb-0 small"><strong>Fecha Límite de Emisión:</strong> {{ $factura->caiRango->fecha_limite_emision->format('d/m/Y') }}</p>
            </div>
            <div class="col-md-5 text-md-end mt-3 mt-md-0">
                <span class="badge bg-success mb-2">{{ $factura->estado }}</span>
                <h6 class="text-uppercase text-muted mb-1">Factura No.</h6>
                <h5 class="fw-bold font-monospace text-primary">{{ $factura->numero_factura_formateado }}</h5>
                <p class="mb-0 small"><strong>Fecha:</strong> {{ $factura->fecha_emision->format('d/m/Y H:i') }}</p>
            </div>
        </div>

        <div class="mb-3">
            <p class="mb-1"><strong>Cliente:</strong> {{ $factura->nombre_cliente }}</p>
            <p class="mb-0"><strong>RTN Cliente:</strong> {{ $factura->rtn_cliente ?? 'CONSUMIDOR FINAL' }}</p>
        </div>

        <table class="table table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Cant.</th>
                    <th>Descripción</th>
                    <th class="text-end">Precio Unit.</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($factura->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->cantidad }}</td>
                    <td>{{ $detalle->descripcion }}</td>
                    <td class="text-end">L {{ number_format($detalle->precio_unitario, 2) }}</td>
                    <td class="text-end">L {{ number_format($detalle->subtotal_linea, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="row justify-content-end">
            <div class="col-md-5">
                <table class="table table-sm">
                    <tr>
                        <td>Subtotal Gravado 15%:</td>
                        <td class="text-end">L {{ number_format($factura->subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Descuentos:</td>
                        <td class="text-end">L {{ number_format($factura->descuentos, 2) }}</td>
                    </tr>
                    <tr>
                        <td>ISV 15%:</td>
                        <td class="text-end">L {{ number_format($factura->isv, 2) }}</td>
                    </tr>
                    <tr class="table-active fw-bold fs-5">
                        <td>TOTAL A PAGAR:</td>
                        <td class="text-end">L {{ number_format($factura->total, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>