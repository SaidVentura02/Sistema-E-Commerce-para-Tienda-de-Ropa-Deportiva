<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UbicacionApiController extends Controller
{
    public function reverse(Request $request)
    {
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        $lat = round((float) $data['lat'], 5);
        $lng = round((float) $data['lng'], 5);

        $resultado = Cache::remember("geo_reverse_{$lat}_{$lng}", now()->addHours(24), function () use ($lat, $lng) {
            try {
                $resp = Http::withHeaders(['User-Agent' => 'TiendaDeportivaHonduras/1.0'])
                    ->timeout(6)
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format'          => 'jsonv2',
                        'lat'             => $lat,
                        'lon'             => $lng,
                        'accept-language' => 'es',
                    ]);

                if ($resp->successful()) {
                    $json = $resp->json();
                    $addr = $json['address'] ?? [];

                    return [
                        'direccion'    => $json['display_name'] ?? "Ubicación ({$lat}, {$lng})",
                        'ciudad'       => $addr['city'] ?? $addr['town'] ?? $addr['village'] ?? $addr['municipality'] ?? 'Distrito Central',
                        'departamento' => $addr['state'] ?? 'Francisco Morazán',
                    ];
                }
            } catch (\Throwable $e) {
            }

            return [
                'direccion'    => "Coordenadas ({$lat}, {$lng})",
                'ciudad'       => 'Distrito Central',
                'departamento' => 'Francisco Morazán',
            ];
        });

        return response()->json(['ok' => true, 'lat' => $lat, 'lng' => $lng, 'data' => $resultado]);
    }

    public function catalogo()
    {
        return response()->json([
            'ok'            => true,
            'departamentos' => DB::table('departamentos')->orderBy('nombre')->get(['id', 'nombre']),
            'municipios'    => DB::table('municipios')->orderBy('nombre')->get(['id', 'departamento_id', 'nombre']),
        ]);
    }

    public function misDirecciones()
    {
        $userId = Auth::id() ?? User::value('id');
        if (!$userId) {
            return response()->json(['ok' => true, 'direcciones' => []]);
        }

        $direcciones = DB::table('direcciones')
            ->join('municipios', 'direcciones.municipio_id', '=', 'municipios.id')
            ->join('departamentos', 'municipios.departamento_id', '=', 'departamentos.id')
            ->where('direcciones.user_id', $userId)
            ->orderByDesc('direcciones.es_principal')
            ->orderByDesc('direcciones.id')
            ->select(
                'direcciones.*',
                'municipios.nombre as municipio_nombre',
                'departamentos.nombre as departamento_nombre'
            )
            ->get();

        return response()->json(['ok' => true, 'direcciones' => $direcciones]);
    }

    public function guardarDireccion(Request $request)
    {
        $userId = Auth::id() ?? User::value('id');
        if (!$userId) {
            return response()->json(['ok' => false, 'mensaje' => 'No hay usuario activo.'], 401);
        }

        $data = $request->validate([
            'alias'             => 'required|string|max:60',
            'direccion_detalle' => 'required|string|max:255',
            'referencia'        => 'nullable|string|max:255',
            'departamento'      => 'required|string|max:100',
            'ciudad'            => 'required|string|max:100',
            'latitud'           => 'required|numeric|between:-90,90',
            'longitud'          => 'required|numeric|between:-180,180',
            'telefono'          => 'nullable|string|max:20',
            'es_principal'      => 'nullable|boolean',
        ]);

        $id = $this->registrarDireccion($userId, $data);

        return response()->json(['ok' => true, 'direccion_id' => $id], 201);
    }

    /**
     * Método reutilizable por la API y por CheckoutController.
     */
    public function registrarDireccion(int $userId, array $data): int
    {
        if (!empty($data['direccion_id'])) {
            $existente = DB::table('direcciones')
                ->where('id', $data['direccion_id'])
                ->where('user_id', $userId)
                ->value('id');

            if ($existente) {
                return (int) $existente;
            }
        }

        $municipioId = $this->resolverMunicipioId(
            $data['departamento'] ?? 'Francisco Morazán',
            $data['ciudad'] ?? 'Distrito Central'
        );

        $lat = isset($data['latitud']) && $data['latitud'] !== '' ? round((float) $data['latitud'], 7) : null;
        $lng = isset($data['longitud']) && $data['longitud'] !== '' ? round((float) $data['longitud'], 7) : null;
        if ($lat === null || $lng === null) {
            $lat = null;
            $lng = null;
        }

        $detalle = $data['direccion_detalle'] ?? $data['direccion_exacta'] ?? '';
        $referencia = $data['referencia'] ?? null;
        if (!$referencia && preg_match('/^(.*?)\s*\(Ref:\s*(.*?)\)$/u', $detalle, $m)) {
            $detalle = trim($m[1]);
            $referencia = trim($m[2]);
        }

        $esPrincipal = (bool) ($data['es_principal'] ?? false);
        if ($esPrincipal) {
            DB::table('direcciones')->where('user_id', $userId)->update(['es_principal' => false]);
        }

        return (int) DB::table('direcciones')->insertGetId([
            'user_id'           => $userId,
            'municipio_id'      => $municipioId,
            'alias'             => Str::limit($data['alias'] ?? ('Entrega - ' . ($data['nombre_recibe'] ?? 'Cliente')), 60, ''),
            'direccion_detalle' => Str::limit(trim($detalle), 255, ''),
            'referencia'        => $referencia ? Str::limit(trim($referencia), 255, '') : null,
            'latitud'           => $lat,
            'longitud'          => $lng,
            'telefono'          => $data['telefono'] ?? null,
            'es_principal'      => $esPrincipal,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);
    }

    private function resolverMunicipioId(string $departamento, string $ciudad): int
    {
        $nombreDepto = trim($departamento ?: 'Francisco Morazán');
        $nombreMuni  = trim($ciudad ?: 'Distrito Central');

        $municipioId = DB::table('municipios')
            ->where('nombre', 'like', "%{$nombreMuni}%")
            ->value('id') ?? DB::table('municipios')->value('id');

        if ($municipioId) {
            return (int) $municipioId;
        }

        $codigos = ['Francisco Morazán' => '08', 'Cortés' => '05', 'Atlántida' => '01', 'Comayagua' => '03'];
        $codigoDepto = $codigos[$nombreDepto] ?? strtoupper(substr(Str::slug($nombreDepto), 0, 2));

        $deptoId = DB::table('departamentos')->where('nombre', 'like', "%{$nombreDepto}%")->value('id');
        if (!$deptoId) {
            $depto = ['nombre' => $nombreDepto, 'created_at' => now(), 'updated_at' => now()];
            if (Schema::hasColumn('departamentos', 'codigo')) {
                $depto['codigo'] = $codigoDepto;
            }
            $deptoId = DB::table('departamentos')->insertGetId($depto);
        }

        $muni = ['departamento_id' => $deptoId, 'nombre' => $nombreMuni, 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('municipios', 'codigo')) {
            $muni['codigo'] = $codigoDepto . '01';
        }

        return (int) DB::table('municipios')->insertGetId($muni);
    }
}