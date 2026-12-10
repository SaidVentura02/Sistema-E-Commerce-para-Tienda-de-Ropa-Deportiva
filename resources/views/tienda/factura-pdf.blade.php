<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura {{ $factura->numero_factura_formateado }}</title>
    <style>
        @page { size: letter portrait; margin: 32pt 36pt 40pt; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #151922; line-height: 1.4; }
        h1, h2, p { margin: 0 0 5pt; }
        h1 { font-size: 20pt; line-height: 1.15; }
        h2 { font-size: 11pt; margin-top: 12pt; }
        .academic { font-weight: bold; font-size: 8pt; text-align: center; padding: 6pt; background: #eef0f3; margin-bottom: 12pt; }
        .brand { font-size: 10pt; letter-spacing: 1pt; font-weight: bold; color: #151922; }
        .header { border-bottom: 2pt solid #151922; padding-bottom: 10pt; margin-bottom: 11pt; }
        .muted { color: #475569; }
        .number { font-size: 12pt; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { vertical-align: top; padding: 5pt 6pt; overflow-wrap: break-word; }
        .head td { padding: 0; }
        .right { text-align: right; }
        .state { font-weight: bold; font-size: 10pt; padding: 4pt 7pt; background: #e8ebef; }
        .annulled { color: #a11c26; }
        .panel { background: #f4f5f7; padding: 9pt 10pt; margin: 8pt 0 12pt; page-break-inside: avoid; }
        .lines th { background: #151922; color: white; text-align: left; font-size: 8pt; }
        .lines th.right { text-align: right; }
        .lines td { border-bottom: 0.5pt solid #c9ced7; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .totals { page-break-inside: avoid; margin-top: 12pt; }
        .totals td { padding: 3pt 5pt; border-bottom: 0.5pt solid #c9ced7; }
        .total td { font-size: 12pt; font-weight: bold; color: white; background: #151922; padding: 8pt 5pt; }
        .note { font-size: 8pt; margin-top: 10pt; color: #475569; }
    </style>
</head>
<body>
<div class="academic">SIMULACIÓN ACADÉMICA · No válido como comprobante fiscal real</div>
<div class="header">
    <table class="head"><tr>
        <td style="width:55%">
            <p class="brand">SPORT CENTER</p>
            <h1>{{ $tienda?->razon_social ?? $tienda?->nombre ?? 'Sport Center' }}</h1>
            <p><strong>RTN emisor:</strong> {{ $tienda?->rtn ?? 'No registrado' }}</p>
            <p class="muted">{{ $tienda?->direccion ?? 'Dirección no registrada' }} @if($tienda?->telefono) · Tel. {{ $tienda->telefono }} @endif</p>
        </td>
        <td class="right" style="width:45%">
            <p class="state {{ $factura->estado === 'ANULADA' ? 'annulled' : '' }}">{{ $factura->estado }}</p>
            <p class="muted">FACTURA SAR</p>
            <p class="number">{{ $factura->numero_factura_formateado }}</p>
            <p><strong>Fecha de emisión:</strong> {{ $factura->fecha_emision?->format('d/m/Y H:i') }}</p>
            @if($numeroPedido)<p><strong>Pedido:</strong> {{ $numeroPedido }}</p>@endif
        </td>
    </tr></table>
</div>
<p><strong>CAI:</strong> {{ $factura->caiRango?->cai ?? 'No registrado' }}</p>
<p><strong>Rango autorizado:</strong> {{ $rangoIni }} al {{ $rangoFin }}</p>
<p><strong>Fecha límite de emisión:</strong> {{ $factura->caiRango?->fecha_limite_emision?->format('d/m/Y') ?? 'No registrada' }}</p>
<div class="panel">
    <p><strong>Cliente / razón social:</strong> {{ $factura->nombre_cliente }}</p>
    <p><strong>RTN cliente:</strong> {{ $factura->rtn_cliente ?: 'CONSUMIDOR FINAL' }}</p>
    <p>Orden de compra exenta: N/A · Registro exonerado: N/A · Registro SAG: N/A</p>
    @if($tipoEntrega === 'DOMICILIO')<p><strong>Entrega a domicilio:</strong> {{ $direccionEntrega ?: 'Dirección registrada en el pedido' }}</p>@endif
    @if($tipoEntrega === 'RETIRO_TIENDA')<p><strong>Retiro en tienda:</strong> {{ $tienda?->nombre ?? 'Sucursal registrada' }}</p>@endif
    @if($envio)<p><strong>Transportista:</strong> {{ $envio->empresa }} · <strong>Guía:</strong> {{ $envio->numero_guia }}</p><p><strong>Cargo de entrega con ISV:</strong> L {{ number_format((float) ($pedido->costo_envio ?? 0), 2) }}</p>@endif
</div>
@if($factura->estado === 'ANULADA')<p class="state annulled">COMPROBANTE ANULADO · No representa un importe exigible.</p>@endif
<h2>Detalle de productos</h2>
<table class="lines">
    <thead><tr><th style="width:9%">Cant.</th><th style="width:43%">Descripción</th><th class="right" style="width:16%">Precio unit. L</th><th class="right" style="width:16%">Descuento L</th><th class="right" style="width:16%">Importe L</th></tr></thead>
    <tbody>
    @forelse($factura->detalles as $detalle)
        <tr><td>{{ $detalle->cantidad }}</td><td>{{ $detalle->descripcion }}</td><td class="right">{{ number_format((float) $detalle->precio_unitario, 2) }}</td><td class="right">{{ number_format((float) $detalle->descuento, 2) }}</td><td class="right">{{ number_format($detalle->subtotal_linea, 2) }}</td></tr>
    @empty
        <tr><td colspan="5">No hay líneas de detalle registradas.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="totals">
    <table class="head"><tr>
        <td style="width:42%;padding-right:13pt">
            <p class="muted"><strong>Valor en letras</strong></p><p>{{ $enLetras }}</p>
            <p class="note">Original: Cliente<br>Copia: Obligado tributario emisor</p>
        </td>
        <td style="width:58%">
            <table>
                <tr><td>Subtotal</td><td class="right">L {{ number_format((float) $factura->subtotal, 2) }}</td></tr>
                <tr><td>Descuentos y rebajas @if($descuentoAplicadoNombre)<br><span class="muted">{{ $descuentoAplicadoNombre }}</span>@endif</td><td class="right">L {{ number_format((float) $descuentoReglaMonto, 2) }}</td></tr>
                <tr><td>Importe exento</td><td class="right">L 0.00</td></tr>
                <tr><td>Importe exonerado</td><td class="right">L 0.00</td></tr>
                <tr><td>Importe gravado 15%</td><td class="right">L {{ number_format((float) $baseGravada15, 2) }}</td></tr>
                <tr><td>Importe gravado 18%</td><td class="right">L 0.00</td></tr>
                <tr><td>ISV 15%</td><td class="right">L {{ number_format((float) $factura->isv, 2) }}</td></tr>
                <tr><td>ISV 18%</td><td class="right">L 0.00</td></tr>
                <tr class="total"><td>{{ $factura->estado === 'ANULADA' ? 'TOTAL ANULADO' : 'TOTAL' }}</td><td class="right">L {{ number_format((float) $factura->total, 2) }}</td></tr>
            </table>
        </td>
    </tr></table>
</div>
<p class="note" style="text-align:center;border-top:1pt solid #c9ced7;padding-top:8pt">Comprobante descargado del sistema Sport Center · Simulación académica</p>
</body>
</html>
