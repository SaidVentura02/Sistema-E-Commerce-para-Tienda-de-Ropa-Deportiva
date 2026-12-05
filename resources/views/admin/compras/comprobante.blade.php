<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compra - {{ $compra->numero_factura_proveedor }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    @php
        $moneda = fn($valor) => 'L ' . number_format((float) $valor, 2);
        $titulo = match($compra->estado_visible) {
            'BORRADOR' => 'Orden de compra',
            'PENDIENTE_RECEPCION' => 'Comprobante de pago',
            'RECIBIDA' => 'Comprobante de compra y recepción',
            'ANULADA' => 'Comprobante de anulación',
            default => 'Comprobante de compra'
        };
    @endphp

    <main class="container py-4">
        <div class="d-flex justify-content-between mb-3 d-print-none">
            <a href="{{ route('admin.compras.index') }}" class="btn btn-outline-dark"><i class="bi bi-arrow-left me-2"></i>Volver a compras</a>
            <button type="button" class="btn btn-dark" onclick="window.print()"><i class="bi bi-download me-2"></i>Descargar / Imprimir</button>
        </div>

        <div class="bg-white border rounded-3 p-4">
            <header class="d-flex justify-content-between flex-wrap gap-3 border-bottom pb-4 mb-4">
                <div>
                    <h2 class="fw-bold mb-1">SPORT CENTER.</h2>
                    <div class="text-muted">Departamento de compras</div>
                    <div>{{ $compra->tienda?->nombre }}</div>
                    <small>{{ $compra->tienda?->direccion }}</small>
                </div>
                <div class="text-md-end">
                    <h5 class="fw-bold">{{ $titulo }}</h5>
                    <div>Compra #{{ $compra->id }}</div>
                    <div>Factura: {{ $compra->numero_factura_proveedor }}</div>
                    <div>Fecha: {{ $compra->fecha_compra?->format('d/m/Y') }}</div>
                </div>
            </header>

            @if($compra->historica)
                <div class="alert alert-secondary">Registro histórico de inventario inicial.</div>
            @endif

            @if($compra->estado === 'ANULADA')
                <div class="alert alert-danger fw-bold text-center">COMPRA ANULADA</div>
            @endif

            <div class="row g-4 mb-4">
                <div class="col-6">
                    <h6 class="fw-bold text-uppercase border-bottom pb-2">Proveedor</h6>
                    <div class="fw-semibold">{{ $compra->proveedor?->nombre }}</div>
                    <div>RTN: {{ $compra->proveedor?->rtn ?? '—' }}</div>
                    <div>{{ $compra->proveedor?->direccion }}</div>
                    <div>{{ $compra->proveedor?->telefono }}</div>
                    <div>{{ $compra->proveedor?->correo }}</div>
                </div>
                <div class="col-6">
                    <h6 class="fw-bold text-uppercase border-bottom pb-2">Información de compra</h6>
                    <div>Sucursal: {{ $compra->tienda?->nombre }}</div>
                    <div>Estado: {{ str_replace('_', ' ', $compra->estado_visible) }}</div>
                    <div>Registrado por: {{ $compra->usuario?->name }}</div>
                    <div>Recibido por: {{ $compra->receptor?->name ?? 'Pendiente' }}</div>
                    <div>Recepción: {{ $compra->fecha_recepcion?->format('d/m/Y H:i') ?? 'Pendiente' }}</div>
                </div>
            </div>

            <h6 class="fw-bold">Detalle de mercancía</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Producto / SKU</th>
                            <th>Variante</th>
                            <th class="text-end">Cantidad</th>
                            <th class="text-end">Costo</th>
                            <th class="text-end">Descuento</th>
                            <th class="text-end">Impuesto</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($compra->detalles as $detalle)
                            <tr>
                                <td><strong>{{ $detalle->variante?->producto?->nombre }}</strong><div class="text-muted">{{ $detalle->variante?->sku }}</div></td>
                                <td>{{ $detalle->variante?->talla?->nombre }} / {{ $detalle->variante?->color?->nombre }}</td>
                                <td class="text-end">{{ $detalle->cantidad }}</td>
                                <td class="text-end">{{ $moneda($detalle->costo_unitario) }}</td>
                                <td class="text-end">{{ $moneda($detalle->descuento) }}</td>
                                <td class="text-end">{{ $moneda($detalle->impuesto) }}<div class="text-muted">{{ $detalle->tasa_impuesto }}%</div></td>
                                <td class="text-end">{{ $moneda($detalle->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="small text-muted">{{ $compra->detalles->count() }} variantes · {{ $compra->detalles->sum('cantidad') }} unidades</p>

            <div class="row g-4 mt-2">
                <div class="col-6">
                    <h6 class="fw-bold border-bottom pb-2">Información de pago</h6>
                    <div>Estado: {{ $compra->historica ? 'Apertura de inventario' : $compra->estado_pago }}</div>
                    <div>Método: {{ $compra->metodoPago?->nombre ?? '—' }}</div>
                    <div class="text-break">Referencia: {{ $compra->referencia_pago ?? '—' }}</div>
                    <div>Fecha: {{ $compra->fecha_pago?->format('d/m/Y H:i') ?? '—' }}</div>

                    <h6 class="fw-bold border-bottom pb-2 mt-4">Observaciones</h6>
                    <p class="small text-break">{{ $compra->observaciones ?? 'Sin observaciones.' }}</p>
                </div>

                <div class="col-6">
                    <table class="table table-sm">
                        <tr><td>Subtotal</td><td class="text-end">{{ $moneda($compra->subtotal) }}</td></tr>
                        <tr><td>Descuentos</td><td class="text-end">- {{ $moneda($compra->descuento) }}</td></tr>
                        <tr><td>Base neta</td><td class="text-end">{{ $moneda($compra->base_imponible) }}</td></tr>
                        <tr><td>Impuestos</td><td class="text-end">{{ $moneda($compra->impuesto) }}</td></tr>
                        <tr class="table-light fw-bold"><td>Total</td><td class="text-end">{{ $moneda($compra->total) }}</td></tr>
                    </table>
                </div>
            </div>

            <div class="row mt-5 pt-4 text-center">
                <div class="col-6"><div class="border-top pt-2">Responsable de compras</div></div>
                <div class="col-6"><div class="border-top pt-2">Responsable de recepción</div></div>
            </div>

            <footer class="text-center text-muted small border-top mt-5 pt-3">
                Sport Center · Documento de control interno<br>
                Generado el {{ now()->format('d/m/Y H:i') }}<br>
                Entorno de demostración · Sin validez fiscal
            </footer>
        </div>
    </main>
</body>
</html>