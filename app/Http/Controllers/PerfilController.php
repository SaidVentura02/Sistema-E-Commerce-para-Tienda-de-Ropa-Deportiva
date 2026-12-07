<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\UbicacionApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PerfilController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $cliente = Schema::hasTable('clientes')
            ? DB::table('clientes')->where('user_id', $user->id)->first()
            : null;

        $orderCol = Schema::hasColumn('direcciones', 'es_principal') ? 'd.es_principal' : 'd.id';

        $direcciones = DB::table('direcciones as d')
            ->leftJoin('municipios as m', 'd.municipio_id', '=', 'm.id')
            ->leftJoin('departamentos as dep', 'm.departamento_id', '=', 'dep.id')
            ->where('d.user_id', $user->id)
            ->orderByDesc($orderCol)
            ->orderByDesc('d.id')
            ->select(
                'd.*',
                'm.nombre as municipio_nombre',
                'dep.id as departamento_id',
                'dep.nombre as departamento_nombre'
            )
            ->get();

        $departamentos = DB::table('departamentos')->orderBy('nombre')->get(['id', 'nombre']);
        $municipios = DB::table('municipios')->orderBy('nombre')->get(['id', 'departamento_id', 'nombre']);

        $pedidosRecientes = DB::table('pedidos as p')
            ->leftJoin('tiendas as t', 'p.tienda_id', '=', 't.id')
            ->leftJoin('envios as e', 'e.pedido_id', '=', 'p.id')
            ->leftJoin('empresas_envio as emp', 'e.empresa_envio_id', '=', 'emp.id')
            ->leftJoin('facturas as f', 'f.pedido_id', '=', 'p.id')
            ->where('p.user_id', $user->id)
            ->orderByDesc('p.id')
            ->limit(15)
            ->select(
                'p.id',
                'p.numero_pedido',
                'p.tipo_entrega',
                'p.estado as estado_pedido',
                'p.costo_envio',
                'p.fecha_pedido',
                't.nombre as sucursal_nombre',
                't.direccion as sucursal_direccion',
                'e.numero_guia',
                'e.estado as estado_envio',
                'emp.nombre as empresa_envio',
                'f.id as factura_id'
            )
            ->get();

        return view('tienda.perfil', compact(
            'user',
            'cliente',
            'direcciones',
            'departamentos',
            'municipios',
            'pedidosRecientes'
        ));
    }

    public function actualizarDatos(Request $request)
    {
        $user = Auth::user();

        $clienteActual = Schema::hasTable('clientes')
            ? DB::table('clientes')->where('user_id', $user->id)->first()
            : null;

        $fechaUserRaw = Schema::hasColumn('users', 'fecha_nacimiento') ? $user->fecha_nacimiento : null;
        $fechaClienteRaw = $clienteActual->fecha_nacimiento ?? null;
        $fechaExistente = $fechaClienteRaw ?: $fechaUserRaw;
        $yaTieneFechaNacimiento = !empty($fechaExistente);

        $data = $request->validate([
            'name'             => ['required', 'string', 'max:150'],
            'email'            => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'telefono'         => ['nullable', 'string', 'max:25'],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'password'         => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if ($yaTieneFechaNacimiento && $request->filled('fecha_nacimiento')) {
            $fechaNuevaNorm = Carbon::parse($request->input('fecha_nacimiento'))->toDateString();
            $fechaActualNorm = Carbon::parse($fechaExistente)->toDateString();
            if ($fechaNuevaNorm !== $fechaActualNorm) {
                return back()
                    ->withInput()
                    ->with('error', 'Tu fecha de nacimiento ya está registrada y no puede modificarse.');
            }
        }

        $userUpdate = [
            'name'       => $data['name'],
            'email'      => $data['email'],
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('users', 'telefono')) {
            $userUpdate['telefono'] = $data['telefono'] ?? null;
        }

        if (Schema::hasColumn('users', 'fecha_nacimiento') && !$yaTieneFechaNacimiento && !empty($data['fecha_nacimiento'])) {
            $userUpdate['fecha_nacimiento'] = $data['fecha_nacimiento'];
        }

        if (!empty($data['password'])) {
            $userUpdate['password'] = Hash::make($data['password']);
        }

        DB::table('users')->where('id', $user->id)->update($userUpdate);

        if (Schema::hasTable('clientes')) {
            $clienteData = ['updated_at' => now()];

            if (Schema::hasColumn('clientes', 'fecha_nacimiento')) {
                if ($yaTieneFechaNacimiento) {
                    if (empty($fechaClienteRaw) && !empty($fechaUserRaw)) {
                        $clienteData['fecha_nacimiento'] = Carbon::parse($fechaUserRaw)->toDateString();
                    }
                } elseif (!empty($data['fecha_nacimiento'])) {
                    $clienteData['fecha_nacimiento'] = $data['fecha_nacimiento'];
                }
            }

            if (Schema::hasColumn('clientes', 'telefono')) {
                $clienteData['telefono'] = $data['telefono'] ?? null;
            }
            if (Schema::hasColumn('clientes', 'nombre_completo')) {
                $clienteData['nombre_completo'] = $data['name'];
            }

            if ($clienteActual) {
                DB::table('clientes')->where('user_id', $user->id)->update($clienteData);
            } else {
                $clienteData['user_id'] = $user->id;
                $clienteData['created_at'] = now();
                DB::table('clientes')->insert($clienteData);
            }
        }

        return back()->with('success', 'Datos personales actualizados correctamente.');
    }

    public function actualizarFiscal(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'nombre_fiscal' => ['required', 'string', 'max:150'],
            'rtn_fiscal'    => ['nullable', 'string', 'max:25'],
            'correo_fiscal' => ['nullable', 'email', 'max:150'],
        ]);

        if (Schema::hasTable('clientes')) {
            $payload = ['updated_at' => now()];

            if (Schema::hasColumn('clientes', 'rtn')) {
                $payload['rtn'] = $data['rtn_fiscal'] ?: null;
            } elseif (Schema::hasColumn('clientes', 'rtn_fiscal')) {
                $payload['rtn_fiscal'] = $data['rtn_fiscal'] ?: null;
            }

            if (Schema::hasColumn('clientes', 'nombre_fiscal')) {
                $payload['nombre_fiscal'] = $data['nombre_fiscal'];
            }

            if (Schema::hasColumn('clientes', 'correo_fiscal')) {
                $payload['correo_fiscal'] = $data['correo_fiscal'] ?: $user->email;
            }

            if (DB::table('clientes')->where('user_id', $user->id)->exists()) {
                DB::table('clientes')->where('user_id', $user->id)->update($payload);
            } else {
                $payload['user_id'] = $user->id;
                $payload['created_at'] = now();
                DB::table('clientes')->insert($payload);
            }
        }

        return back()->with('success', 'Datos fiscales SAR guardados.');
    }

    public function guardarDireccion(Request $request)
    {
        $userId = Auth::id();

        $data = $request->validate([
            'etiqueta'          => ['nullable', 'string', 'max:60'],
            'nombre_recibe'     => ['required', 'string', 'max:150'],
            'telefono'          => ['required', 'string', 'max:25'],
            'municipio_id'      => ['required', 'integer', 'exists:municipios,id'],
            'direccion_detalle' => ['required', 'string', 'max:255'],
            'referencia'        => ['nullable', 'string', 'max:255'],
            'latitud'           => ['required', 'numeric', 'between:-90,90'],
            'longitud'          => ['required', 'numeric', 'between:-180,180'],
            'es_principal'      => ['nullable', 'boolean'],
        ], [
            'direccion_detalle.required' => 'Marca tu ubicación exacta en el mapa antes de guardar.',
            'latitud.required'           => 'Selecciona el punto exacto en el mapa.',
            'longitud.required'          => 'Selecciona el punto exacto en el mapa.',
        ]);

        $muniInfo = DB::table('municipios as m')
            ->leftJoin('departamentos as d', 'm.departamento_id', '=', 'd.id')
            ->where('m.id', (int) $data['municipio_id'])
            ->select('m.nombre as ciudad', 'd.nombre as departamento')
            ->first();

        $sinDirecciones = !DB::table('direcciones')->where('user_id', $userId)->exists();
        $marcarPrincipal = !empty($data['es_principal']) || $sinDirecciones;

        app(UbicacionApiController::class)->registrarDireccion($userId, [
            'alias'             => $data['etiqueta'] ?: 'Entrega',
            'nombre_recibe'     => $data['nombre_recibe'],
            'telefono'          => $data['telefono'],
            'departamento'      => $muniInfo->departamento ?? 'Francisco Morazán',
            'ciudad'            => $muniInfo->ciudad ?? 'Distrito Central',
            'direccion_detalle' => $data['direccion_detalle'],
            'referencia'        => $data['referencia'] ?? null,
            'latitud'           => $data['latitud'],
            'longitud'          => $data['longitud'],
            'es_principal'      => $marcarPrincipal,
        ]);

        return back()->with('success', 'Dirección agregada a tu libreta.');
    }

    public function actualizarDireccion(Request $request, int $direccion)
    {
        $userId = Auth::id();

        $dir = DB::table('direcciones')->where('id', $direccion)->where('user_id', $userId)->first();
        abort_if(!$dir, 404);

        $data = $request->validate([
            'etiqueta'          => ['nullable', 'string', 'max:60'],
            'nombre_recibe'     => ['required', 'string', 'max:150'],
            'telefono'          => ['required', 'string', 'max:25'],
            'municipio_id'      => ['required', 'integer', 'exists:municipios,id'],
            'direccion_detalle' => ['required', 'string', 'max:255'],
            'referencia'        => ['nullable', 'string', 'max:255'],
            'latitud'           => ['nullable', 'numeric', 'between:-90,90'],
            'longitud'          => ['nullable', 'numeric', 'between:-180,180'],
            'es_principal'      => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($userId, $direccion, $data) {
            $marcarPrincipal = !empty($data['es_principal']);

            if ($marcarPrincipal && Schema::hasColumn('direcciones', 'es_principal')) {
                DB::table('direcciones')->where('user_id', $userId)->update(['es_principal' => false]);
            }

            $update = [
                'municipio_id'      => (int) $data['municipio_id'],
                'direccion_detalle' => $data['direccion_detalle'],
                'updated_at'        => now(),
            ];

            if (Schema::hasColumn('direcciones', 'alias')) {
                $update['alias'] = $data['etiqueta'] ?: 'Entrega';
            }
            if (Schema::hasColumn('direcciones', 'etiqueta')) {
                $update['etiqueta'] = $data['etiqueta'] ?: 'Entrega';
            }
            if (Schema::hasColumn('direcciones', 'nombre_recibe')) {
                $update['nombre_recibe'] = $data['nombre_recibe'];
            }
            if (Schema::hasColumn('direcciones', 'telefono')) {
                $update['telefono'] = $data['telefono'];
            }
            if (Schema::hasColumn('direcciones', 'referencia')) {
                $update['referencia'] = $data['referencia'] ?? null;
            }
            if (Schema::hasColumn('direcciones', 'latitud') && isset($data['latitud'])) {
                $update['latitud'] = round((float) $data['latitud'], 7);
            }
            if (Schema::hasColumn('direcciones', 'longitud') && isset($data['longitud'])) {
                $update['longitud'] = round((float) $data['longitud'], 7);
            }
            if (Schema::hasColumn('direcciones', 'es_principal') && $marcarPrincipal) {
                $update['es_principal'] = true;
            }

            DB::table('direcciones')->where('id', $direccion)->where('user_id', $userId)->update($update);
        });

        return back()->with('success', 'Dirección actualizada.');
    }

    public function marcarPrincipal(int $direccion)
    {
        $userId = Auth::id();
        $dir = DB::table('direcciones')->where('id', $direccion)->where('user_id', $userId)->first();
        abort_if(!$dir, 404);

        if (Schema::hasColumn('direcciones', 'es_principal')) {
            DB::transaction(function () use ($userId, $direccion) {
                DB::table('direcciones')->where('user_id', $userId)->update(['es_principal' => false]);
                DB::table('direcciones')->where('id', $direccion)->update([
                    'es_principal' => true,
                    'updated_at'   => now(),
                ]);
            });
        }

        return back()->with('success', 'Dirección principal actualizada.');
    }

    public function eliminarDireccion(int $direccion)
    {
        $userId = Auth::id();
        $dir = DB::table('direcciones')->where('id', $direccion)->where('user_id', $userId)->first();
        abort_if(!$dir, 404);

        if (DB::table('pedidos')->where('direccion_id', $direccion)->exists()) {
            return back()->with('error', 'No puedes eliminar esta dirección porque está asociada a un pedido existente.');
        }

        DB::table('direcciones')->where('id', $direccion)->where('user_id', $userId)->delete();

        if (Schema::hasColumn('direcciones', 'es_principal') && !empty($dir->es_principal)) {
            $siguiente = DB::table('direcciones')->where('user_id', $userId)->orderByDesc('id')->first();
            if ($siguiente) {
                DB::table('direcciones')->where('id', $siguiente->id)->update(['es_principal' => true]);
            }
        }

        return back()->with('success', 'Dirección eliminada de tu libreta.');
    }
}