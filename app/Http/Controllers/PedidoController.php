<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PedidoController extends Controller
{
    public function index(Request $request)
    {
        $esCliente = $request->user()->role?->nombre === 'Cliente';

        $filtros = $request->validate([
            'buscar' => 'nullable|string|max:100',
            'estado' => 'nullable|in:PENDIENTE,CONFIRMADO,PREPARANDO,DESPACHADO,LISTO_RETIRO,ENTREGADO,CANCELADO,RETRASADO',
            'tipo_entrega' => 'nullable|in:DOMICILIO,RETIRO_TIENDA',
            'tienda_id' => 'nullable|integer|exists:tiendas,id',
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d|after_or_equal:desde'
        ]);

        $fechaLimite = "CASE
            WHEN p.tipo_entrega = 'RETIRO_TIENDA' THEN DATE_ADD(p.fecha_pedido, INTERVAL 2 DAY)
            WHEN p.tipo_entrega = 'DOMICILIO' AND p.costo_envio = 80 THEN DATE_ADD(p.fecha_pedido, INTERVAL 1 DAY)
            WHEN p.tipo_entrega = 'DOMICILIO' AND p.costo_envio = 150 THEN DATE_ADD(p.fecha_pedido, INTERVAL 3 DAY)
            ELSE NULL END";

        $retrasado = "($fechaLimite) < ? AND p.estado IN ('PENDIENTE','CONFIRMADO','PREPARANDO','DESPACHADO')";

        $ahora = now()->format('Y-m-d H:i:s');

        $consulta = DB::table('pedidos as p')
            ->join('tiendas as t', 't.id', '=', 'p.tienda_id')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('envios as e', 'e.pedido_id', '=', 'p.id')
            ->leftJoin('empresas_envio as emp', 'emp.id', '=', 'e.empresa_envio_id')
            ->leftJoin('facturas as f', 'f.pedido_id', '=', 'p.id')
            ->leftJoin('direcciones as d', 'd.id', '=', 'p.direccion_id')
            ->leftJoin('municipios as m', 'm.id', '=', 'd.municipio_id')
            ->when($esCliente, fn($q) => $q->where('p.user_id', $request->user()->id));

        $resumen = [
            'total' => (clone $consulta)->distinct()->count('p.id'),
            'pendientes' => (clone $consulta)->whereIn('p.estado', ['PENDIENTE', 'CONFIRMADO', 'PREPARANDO', 'DESPACHADO', 'LISTO_RETIRO'])->distinct()->count('p.id'),
            'entregados' => (clone $consulta)->where('p.estado', 'ENTREGADO')->distinct()->count('p.id'),
            'retrasados' => (clone $consulta)->whereRaw($retrasado, [$ahora])->distinct()->count('p.id')
        ];

        if (!empty($filtros['buscar'])) {
            $buscar = '%' . $filtros['buscar'] . '%';

            $consulta->where(function ($q) use ($buscar, $esCliente) {
                $q->where('p.numero_pedido', 'like', $buscar)
                    ->orWhere('e.numero_guia', 'like', $buscar)
                    ->orWhere('emp.nombre', 'like', $buscar);

                if (!$esCliente) $q->orWhere('u.name', 'like', $buscar);
            });
        }

        if (!empty($filtros['estado'])) {
            if ($filtros['estado'] === 'RETRASADO') {
                $consulta->whereRaw($retrasado, [$ahora]);
            } else {
                $consulta->where('p.estado', $filtros['estado']);
            }
        }

        if (!empty($filtros['tienda_id'])) $consulta->where('p.tienda_id', $filtros['tienda_id']);
        if (!empty($filtros['tipo_entrega'])) $consulta->where('p.tipo_entrega', $filtros['tipo_entrega']);
        if (!empty($filtros['desde'])) $consulta->whereDate('p.fecha_pedido', '>=', $filtros['desde']);
        if (!empty($filtros['hasta'])) $consulta->whereDate('p.fecha_pedido', '<=', $filtros['hasta']);

        $pedidos = $consulta->select([
            'p.*', 't.nombre as sucursal', 'u.name as cliente',
            'emp.nombre as empresa', 'e.numero_guia', 'e.estado as estado_envio',
            'f.total', 'f.id as factura_id', 'd.direccion_detalle',
            'd.telefono', 'm.nombre as municipio'
        ])
            ->selectRaw("($fechaLimite) as fecha_limite_entrega")
            ->selectRaw("CASE WHEN $retrasado THEN 1 ELSE 0 END as retrasado", [$ahora])
            ->orderByDesc('p.fecha_pedido')->orderByDesc('p.id')
            ->paginate(15)->withQueryString();

        $tiendas = DB::table('tiendas')->orderBy('nombre')->get(['id', 'nombre']);

        return view('pedidos.index', compact('pedidos', 'esCliente', 'tiendas', 'resumen', 'filtros'));
    }

    public function actualizarEstado(Request $request, int $pedido)
    {
        $datos = $request->validate([
            'estado' => 'required|in:PREPARANDO,DESPACHADO,LISTO_RETIRO,ENTREGADO'
        ]);

        DB::transaction(function () use ($pedido, $datos) {
            $registro = DB::table('pedidos')->where('id', $pedido)->lockForUpdate()->first();
            abort_unless($registro, 404);

            $siguientes = [
                'CONFIRMADO' => 'PREPARANDO',
                'PREPARANDO' => $registro->tipo_entrega === 'DOMICILIO' ? 'DESPACHADO' : 'LISTO_RETIRO',
                'DESPACHADO' => 'ENTREGADO',
                'LISTO_RETIRO' => 'ENTREGADO'
            ];

            $estado = $datos['estado'];

            if (($siguientes[$registro->estado] ?? null) !== $estado) {
                throw ValidationException::withMessages(['estado' => 'El cambio de estado no está permitido.']);
            }

            $envio = DB::table('envios')->where('pedido_id', $pedido)->lockForUpdate()->first();

            if ($registro->tipo_entrega === 'DOMICILIO' && in_array($estado, ['DESPACHADO', 'ENTREGADO'], true)) {
                if (!$envio || !$envio->numero_guia) {
                    throw ValidationException::withMessages(['estado' => 'El pedido no tiene un envío registrado.']);
                }

                $cambios = ['estado' => $estado, 'updated_at' => now()];

                if ($estado === 'DESPACHADO') $cambios['fecha_envio'] = now();
                if ($estado === 'ENTREGADO') $cambios['fecha_entrega'] = now();

                DB::table('envios')->where('id', $envio->id)->update($cambios);

                DB::table('envio_seguimientos')->insert([
                    'envio_id' => $envio->id, 'estado' => $estado,
                    'comentario' => $estado === 'DESPACHADO' ? 'Pedido entregado al transportista.' : 'Entrega completada.',
                    'fecha' => now(), 'created_at' => now(), 'updated_at' => now()
                ]);
            }

            DB::table('pedidos')->where('id', $pedido)->update(['estado' => $estado, 'updated_at' => now()]);
        }, 3);

        return back()->with('success', 'Estado del pedido actualizado correctamente.');
    }
}