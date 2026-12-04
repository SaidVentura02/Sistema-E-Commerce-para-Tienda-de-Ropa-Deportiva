<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pedido confirmado #{{ $pedidoPrincipal->numero_pedido }} | Sport Center</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;600;700&family=Barlow+Condensed:wght@700&display=swap" rel="stylesheet">
  <link href="{{ asset('css/checkout-ad.css') }}" rel="stylesheet">
  <style>
    .sar-box {
      border: 1.5px solid #000;
      background: #fff;
      padding: 24px;
    }
    .sar-badge {
      background: #000;
      color: #fff;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      padding: 4px 10px;
      text-transform: uppercase;
    }
    @media print {
      .no-print { display: none !important; }
      body { background: #fff !important; }
      .sar-box { border: 1px solid #000 !important; box-shadow: none !important; }
    }
  </style>
</head>
<body>
  <div class="sc-promo no-print">Gracias por tu compra · Facturación autorizada SAR Honduras</div>

  <header class="sc-header no-print">
    <div class="container-xl d-flex justify-content-between align-items-center">
      <a class="sc-brand" href="{{ route('inicio') }}"><i class="bi bi-lightning-charge-fill me-1"></i> Sport Center</a>
      <a href="{{ route('catalogo.index') }}" class="text-dark fw-bold small text-uppercase text-decoration-underline">
        Seguir comprando <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>
  </header>

  <main class="container-xl py-4 py-lg-5">
    {{-- BANNER DE CONFIRMACIÓN --}}
    <div class="sc-box mb-4 no-print" style="border-left: 5px solid #000;">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
          <div class="small fw-bold text-uppercase text-success mb-1" style="letter-spacing: 0.08em;">
            <i class="bi bi-check-circle-fill me-1"></i> Compra procesada con éxito
          </div>
          <h1 class="sc-title mb-1">¡PEDIDO CONFIRMADO!</h1>
          <p class="text-muted mb-0">
            Hemos emitido tu comprobante fiscal SAR. Guarda o imprime este resumen para cualquier gestión o retiro en tienda.
          </p>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
          <button type="button" onclick="window.print()" class="sc-btn-white" style="height: 44px;">
            <i class="bi bi-printer me-1"></i> Imprimir factura
          </button>
          <a href="{{ route('inicio') }}" class="sc-btn-black" style="height: 44px;">
            Ir al inicio <i class="bi bi-house-door ms-1"></i>
          </a>
        </div>
      </div>
    </div>

    {{-- COMPROBANTES / FACTURAS POR PEDIDO --}}
    @foreach ($pedidosRelacionados as $pedido)
      @php
        $factura = $pedido->factura;
        $pago = $pedido->pago;
        $esDomicilio = $pedido->tipo_entrega === 'DOMICILIO';
      @endphp

      <div class="sar-box mb-4">
        {{-- ENCABEZADO EMPRESA + FACTURA SAR --}}
        <div class="row g-3 border-bottom pb-3 mb-4 align-items-start">
          <div class="col-md-7">
            <div class="d-flex align-items-center gap-2 mb-1">
              <span class="fw-bold text-uppercase fs-5">
                <i class="bi bi-lightning-charge-fill me-1"></i> {{ $pedido->tienda_razon_social ?: 'Sport Center Honduras S.A.' }}
              </span>
            </div>
            <div class="small text-dark fw-bold text-uppercase">{{ $pedido->tienda_nombre }}</div>
            <div class="small text-muted">RTN Emisor: <strong>{{ $pedido->tienda_rtn }}</strong></div>
            <div class="small text-muted">Dirección: {{ $pedido->tienda_direccion }}</div>
            @if (!empty($pedido->tienda_telefono))
              <div class="small text-muted">Tel: {{ $pedido->tienda_telefono }}</div>
            @endif
          </div>

          <div class="col-md-5 text-md-end">
            <span class="sar-badge d-inline-block mb-2">FACTURA SAR · {{ $factura->estado ?? 'EMITIDA' }}</span>
            @if ($factura)
              <div class="fw-bold fs-5 text-dark">N.° {{ $factura->numero_factura_sar }}</div>
              <div class="small text-muted">
                <strong>CAI:</strong> <span class="font-monospace">{{ $factura->cai }}</span>
              </div>
              <div class="small text-muted">
                <strong>Rango autorizado:</strong>
                {{ str_pad($pedido->tienda_codigo_establecimiento, 3, '0', STR_PAD_LEFT) }}-{{ $factura->punto_emision }}-{{ $factura->tipo_documento }}-{{ str_pad($factura->rango_inicial, 8, '0', STR_PAD_LEFT) }}
                al
                {{ str_pad($pedido->tienda_codigo_establecimiento, 3, '0', STR_PAD_LEFT) }}-{{ $factura->punto_emision }}-{{ $factura->tipo_documento }}-{{ str_pad($factura->rango_final, 8, '0', STR_PAD_LEFT) }}
              </div>
              <div class="small text-muted">
                <strong>Fecha límite emisión:</strong> {{ \Illuminate\Support\Carbon::parse($factura->fecha_limite_emision)->format('d/m/Y') }}
              </div>
            @endif
          </div>
        </div>

        {{-- DATOS DEL CLIENTE, PEDIDO Y ENTREGA --}}
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <div class="p-3 h-100" style="background: #fafafa; border: 1px solid #e5e5e5;">
              <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.08em;">Datos del cliente</div>
              <div class="small mb-1"><strong>Cliente / Razón social:</strong> {{ $factura->nombre_cliente ?? 'CONSUMIDOR FINAL' }}</div>
              <div class="small mb-1"><strong>RTN:</strong> {{ $factura->rtn_cliente ?: 'CF' }}</div>
              <div class="small mb-1">
                <strong>Fecha de emisión:</strong>
                {{ \Illuminate\Support\Carbon::parse($factura->fecha_emision ?? $pedido->created_at)->format('d/m/Y H:i') }}
              </div>
              <div class="small">
                <strong>Orden de pedido:</strong> <span class="badge bg-dark rounded-0">{{ $pedido->numero_pedido }}</span>
              </div>
            </div>
          </div>

          <div class="col-md-6">
            <div class="p-3 h-100" style="background: #fafafa; border: 1px solid #e5e5e5;">
              <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.08em;">Entrega y pago</div>
              <div class="small mb-1">
                <strong>Modalidad:</strong>
                @if ($esDomicilio)
                  <span class="text-uppercase fw-bold"><i class="bi bi-truck me-1"></i> Envío a domicilio</span>
                @else
                  <span class="text-uppercase fw-bold"><i class="bi bi-shop me-1"></i> Retiro en tienda</span>
                @endif
              </div>
              <div class="small mb-1">
                <strong>Punto de entrega:</strong>
                @if ($esDomicilio)
                  {{ $pedido->entrega_direccion ?? 'Dirección registrada' }}
                  @if (!empty($pedido->entrega_referencia))
                    <span class="text-muted">({{ $pedido->entrega_referencia }})</span>
                  @endif
                @else
                  {{ $pedido->tienda_nombre }} — {{ $pedido->tienda_direccion }}
                @endif
              </div>
              @if ($pago)
                <div class="small mb-1">
                  <strong>Método de pago:</strong> {{ $pago->metodo_nombre ?? 'Pago electrónico' }} ({{ $pago->estado }})
                </div>
                <div class="small text-muted">
                  <strong>Referencia:</strong> <span class="font-monospace">{{ $pago->referencia }}</span>
                </div>
              @endif
            </div>
          </div>
        </div>

        {{-- TABLA DE ARTÍCULOS FACTURADOS --}}
        <div class="table-responsive mb-4">
          <table class="table table-bordered align-middle mb-0" style="font-size: 14px;">
            <thead style="background: #eceff1;">
              <tr class="text-uppercase small fw-bold">
                <th>Descripción del producto</th>
                <th class="text-center" style="width: 110px;">Cant.</th>
                <th class="text-end" style="width: 140px;">Precio Unit.</th>
                <th class="text-end" style="width: 150px;">Importe</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($pedido->detalles as $det)
                <tr>
                  <td>
                    <strong class="d-block text-dark">{{ $det->producto_nombre }}</strong>
                    <small class="text-muted">
                      {{ collect([$det->talla_nombre, $det->color_nombre])->filter()->implode(' · ') }}
                    </small>
                  </td>
                  <td class="text-center fw-bold">{{ $det->cantidad }}</td>
                  <td class="text-end">L {{ number_format((float) $det->precio_unitario, 2) }}</td>
                  <td class="text-end fw-bold">L {{ number_format((float) $det->subtotal, 2) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        {{-- TOTALES FISCALES --}}
        @if ($factura)
          <div class="row justify-content-end">
            <div class="col-md-5">
              <div class="border p-3" style="background: #fafafa;">
                <div class="d-flex justify-content-between small mb-2">
                  <span>Subtotal</span>
                  <strong>L {{ number_format((float) $factura->subtotal, 2) }}</strong>
                </div>
                @if ((float) $factura->descuentos > 0)
                  <div class="d-flex justify-content-between small mb-2" style="color: #e32b2b;">
                    <span>Descuentos aplicados</span>
                    <strong>- L {{ number_format((float) $factura->descuentos, 2) }}</strong>
                  </div>
                @endif
                <div class="d-flex justify-content-between small mb-2">
                  <span>Importe gravado (15%)</span>
                  <strong>L {{ number_format((float) ($factura->subtotal - $factura->descuentos), 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                  <span>ISV (15%)</span>
                  <strong>L {{ number_format((float) $factura->isv, 2) }}</strong>
                </div>
                <hr class="my-2">
                <div class="d-flex justify-content-between align-items-baseline">
                  <span class="fw-bold text-uppercase">Total Facturado</span>
                  <strong class="fs-5">L {{ number_format((float) $factura->total, 2) }}</strong>
                </div>
              </div>
            </div>
          </div>
        @endif

        <div class="border-top mt-4 pt-3 d-flex flex-column flex-sm-row justify-content-between small text-muted">
          <span>Original: Cliente · Copia: Obligado Tributario Emisor</span>
          <span>¡La factura es beneficio de todos, exíjala!</span>
        </div>
      </div>
    @endforeach
  </main>
</body>
</html>