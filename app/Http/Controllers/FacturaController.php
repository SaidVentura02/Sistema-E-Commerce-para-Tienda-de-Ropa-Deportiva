<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Services\FacturaPdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class FacturaController extends Controller
{
    public function show(Request $request, $id = null)
    {
        $consulta = $this->consultaAutorizada($request);
        $factura = $id ? $consulta->findOrFail($id) : $consulta->latest('id')->firstOrFail();
        $listaFacturas = collect([$factura]);

        if ($request->query('formato') === 'termico') {
            return response()->view('tienda.factura-termica', compact('factura'))->header('Cache-Control', 'private, no-store');
        }
        return response()->view('tienda.factura_sar', compact('factura', 'listaFacturas') + $this->datosPresentacion($factura))
            ->header('Cache-Control', 'private, no-store');
    }

    public function descargarPdf(Request $request, string $id, FacturaPdfService $pdf): \Illuminate\Http\Response
    {
        // Se consulta el comprobante autorizado antes de generar cualquier archivo.
        $factura = $this->consultaAutorizada($request)
            ->whereIn('estado', ['EMITIDA', 'ANULADA'])->findOrFail($id);

        return $pdf->descargar($factura, $this->datosPresentacion($factura));
    }

    private function consultaAutorizada(Request $request): Builder
    {
        $usuario = $request->user();
        abort_unless($usuario && $usuario->activo, 403);
        $rol = $usuario->role?->nombre;
        abort_unless(in_array($rol, ['Cliente', 'Administrador', 'Operador', 'Vendedor'], true), 403);

        $consulta = Factura::with(['caiRango.tienda', 'detalles'])
            ->whereNotNull('correlativo')->whereNotNull('fecha_emision');

        if ($rol === 'Cliente') {
            $consulta->visiblesParaCliente((int) $usuario->getAuthIdentifier());
        }

        return $consulta;
    }

    private function datosPresentacion(Factura $factura): array
    {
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
        return compact('tienda','estab','punto','tipoDoc','rangoIni','rangoFin','descuentoReglaMonto','baseGravada15','pedido','numeroPedido','tipoEntrega','envio','direccionEntrega','descuentoAplicadoNombre','enLetras');
    }
}
