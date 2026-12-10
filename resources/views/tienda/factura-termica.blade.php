<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Factura {{ $factura->numero_factura_formateado }}</title>
<style>body{font:12px/1.35 monospace;color:#111;background:white;margin:0}main{width:72mm;max-width:100%;margin:auto;padding:3mm;box-sizing:border-box}h1,h2,p{margin:4px 0}h1{font-size:15px}h2{font-size:13px}hr{border:0;border-top:1px dashed}table{width:100%;border-collapse:collapse;font-size:11px}td,th{text-align:left;padding:3px 0;vertical-align:top}td:last-child,th:last-child{text-align:right}.center{text-align:center}.small{font-size:10px;overflow-wrap:anywhere}button,a{font:inherit;margin:4px} @page{margin:2mm}@media print{.no-print{display:none}main{margin:0;padding:0;width:72mm}}</style></head>
<body><main>@php($rango = $factura->caiRango)@php($tienda = $rango?->tienda)
<div class="no-print center">
    <button type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
    <a href="{{ route('factura.sar', $factura->id) }}">Formato normal</a>
    @if(in_array($factura->estado, ['EMITIDA', 'ANULADA'], true))
        <a href="{{ route('factura.pdf', ['id' => $factura->id]) }}">Descargar PDF</a>
    @endif
    @if(Auth::user()?->role?->nombre === 'Cliente')
        <a href="{{ route('facturas.cliente.index') }}">Mis facturas</a>
    @endif
</div>
<div class="center"><h1>{{ $tienda?->razon_social ?? $tienda?->nombre }}</h1><p>{{ $tienda?->direccion }}</p><p>RTN emisor: {{ $tienda?->rtn }}</p><p>SIMULACIÓN ACADÉMICA</p><h2>FACTURA {{ $factura->estado }}</h2><strong>{{ $factura->numero_factura_formateado }}</strong><p>{{ $factura->fecha_emision?->format('d/m/Y H:i') }}</p></div>
<hr><div class="small"><p>CAI: {{ $rango?->cai }}</p><p>Rango autorizado: {{ $tienda?->codigo_establecimiento }}-{{ $rango?->punto_emision }}-{{ $rango?->tipo_documento }}-{{ str_pad((string)$rango?->rango_inicial,8,'0',STR_PAD_LEFT) }} al {{ $tienda?->codigo_establecimiento }}-{{ $rango?->punto_emision }}-{{ $rango?->tipo_documento }}-{{ str_pad((string)$rango?->rango_final,8,'0',STR_PAD_LEFT) }}</p><p>Límite: {{ $rango?->fecha_limite_emision?->format('d/m/Y') }}</p></div><hr>
<p>Cliente: {{ $factura->nombre_cliente }}</p><p>RTN: {{ $factura->rtn_cliente ?? 'CONSUMIDOR FINAL' }}</p><hr>
<table><thead><tr><th>Detalle / cantidad</th><th>Importe L</th></tr></thead><tbody>@foreach($factura->detalles as $d)<tr><td>{{ $d->descripcion }}<br>{{ $d->cantidad }} × {{ number_format($d->precio_unitario,2) }} @if($d->descuento>0)<br>Descuento {{ number_format($d->descuento,2) }}@endif</td><td>{{ number_format($d->cantidad*$d->precio_unitario-$d->descuento,2) }}</td></tr>@endforeach</tbody></table><hr>
<table><tr><td>Subtotal</td><td>{{ number_format($factura->subtotal,2) }}</td></tr><tr><td>Descuentos</td><td>{{ number_format($factura->descuentos,2) }}</td></tr><tr><td>Gravado 15%</td><td>{{ number_format($factura->subtotal-$factura->descuentos,2) }}</td></tr><tr><td>ISV 15%</td><td>{{ number_format($factura->isv,2) }}</td></tr><tr><th>TOTAL L</th><th>{{ number_format($factura->total,2) }}</th></tr></table><hr><p class="center">No válido como comprobante fiscal real.</p></main></body></html>
