<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EntregaService
{
    public const LOCAL = 80;
    public const NACIONAL = 150;

    public function empresas()
    {
        return DB::table('empresas_envio')->where('activa', true)->whereIn('prefijo_guia', ['PEDYA', 'SOM', 'FZA', 'C807'])->get(['id', 'nombre', 'prefijo_guia'])->map(function ($empresa) {
            $empresa->tipo = in_array($empresa->prefijo_guia, ['PEDYA', 'SOM'], true) ? 'LOCAL' : 'NACIONAL';
            return $empresa;
        });
    }

    public function cotizar(int $tienda_id, array $datos, int $user_id): array
    {
        if ($datos['tipo_entrega'] === 'RETIRO_TIENDA') {
            return ['empresa_id' => null, 'costo' => 0, 'base' => 0, 'isv' => 0, 'municipio_id' => null];
        }

        $municipioOrigen = DB::table('tiendas')->where('id', $tienda_id)->where('activa', true)->value('municipio_id');

        $municipioDestino = DB::table('municipios as m')->join('departamentos as d', 'd.id', '=', 'm.departamento_id')
            ->where('m.nombre', $datos['ciudad'] ?? '')->where('d.nombre', $datos['departamento'] ?? '')->value('m.id');

        if (!$municipioOrigen || !$municipioDestino) {
            throw ValidationException::withMessages(['ciudad' => 'Selecciona un municipio válido para la entrega.']);
        }

        if (!empty($datos['direccion_id'])) {
            $municipioGuardado = DB::table('direcciones')->where('id', $datos['direccion_id'])->where('user_id', $user_id)->value('municipio_id');

            if (!$municipioGuardado || (int) $municipioGuardado !== (int) $municipioDestino) {
                throw ValidationException::withMessages(['ciudad' => 'La dirección guardada no coincide con el municipio seleccionado. Confirma nuevamente tu ubicación.']);
            }
        }

        $local = (int) $municipioOrigen === (int) $municipioDestino;
        $tipo = $local ? 'LOCAL' : 'NACIONAL';
        $empresa = $this->empresas()->first(fn($e) => (int) $e->id === (int) ($datos['empresa_envio_id'] ?? 0) && $e->tipo === $tipo);

        if (!$empresa) {
            throw ValidationException::withMessages(['empresa_envio_id' => 'Selecciona una empresa de entrega disponible para tu ubicación.']);
        }

        $costo = $local ? self::LOCAL : self::NACIONAL;
        $base = round($costo / 1.15, 2);

        return ['empresa_id' => $empresa->id, 'costo' => $costo, 'base' => $base, 'isv' => round($costo - $base, 2), 'municipio_id' => $municipioDestino];
    }

    //ejecutar dentro de la transaccion de checkout
    public function registrar(int $pedido_id, int $empresa_id): string
    {
        $empresa = DB::table('empresas_envio')->where('id', $empresa_id)->where('activa', true)->lockForUpdate()->first();

        if (!$empresa) {
            throw ValidationException::withMessages(['empresa_envio_id' => 'La empresa de entrega no está disponible.']);
        }

        $numero = (int) $empresa->numero_actual_guia + 1;

        if ($numero > 99999999) {
            throw ValidationException::withMessages(['empresa_envio_id' => 'No hay números de guía disponibles.']);
        }

        $guia = 'SC-' . $empresa->prefijo_guia . '-' . str_pad((string) $numero, 8, '0', STR_PAD_LEFT);

        DB::table('empresas_envio')->where('id', $empresa_id)->update(['numero_actual_guia' => $numero, 'updated_at' => now()]);

        $envio_id = DB::table('envios')->insertGetId([
            'pedido_id' => $pedido_id, 'empresa_envio_id' => $empresa_id, 'numero_guia' => $guia,
            'estado' => 'PENDIENTE', 'created_at' => now(), 'updated_at' => now()
        ]);

        DB::table('envio_seguimientos')->insert([
            'envio_id' => $envio_id, 'estado' => 'PENDIENTE', 'comentario' => 'Pedido confirmado. Pendiente de despacho.',
            'fecha' => now(), 'created_at' => now(), 'updated_at' => now()
        ]);

        return $guia;
    }
}