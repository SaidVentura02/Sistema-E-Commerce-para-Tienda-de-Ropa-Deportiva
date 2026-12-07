<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Proveedor;
use App\Models\Municipio;
use App\Models\Producto;
use App\Models\Marca;

class ProveedorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $proveedores = [
            [
                'nombre' => 'Distribuidora Deportiva de Honduras',
                'rtn' => '00000000000011',
                'municipio' => '0801',
                'telefono' => '0000-0011',
                'correo' => 'deportiva@example.com',
                'direccion' => 'Tegucigalpa, Francisco Morazán',
                'marcas' => ['Nike', 'Jordan'],
            ],
            [
                'nombre' => 'Importadora Atlética Centroamericana',
                'rtn' => '00000000000012',
                'municipio' => '0501',
                'telefono' => '0000-0012',
                'correo' => 'atletica@example.com',
                'direccion' => 'San Pedro Sula, Cortés',
                'marcas' => ['Adidas', 'Puma', 'Reebok'],
            ],
            [
                'nombre' => 'Running Performance Honduras',
                'rtn' => '00000000000013',
                'municipio' => '0801',
                'telefono' => '0000-0013',
                'correo' => 'running@example.com',
                'direccion' => 'Tegucigalpa, Francisco Morazán',
                'marcas' => ['Asics', 'New Balance', 'Brooks', 'Hoka', 'Mizuno'],
            ],
            [
                'nombre' => 'Distribuidora Fútbol Profesional',
                'rtn' => '00000000000014',
                'municipio' => '0501',
                'telefono' => '0000-0014',
                'correo' => 'futbol@example.com',
                'direccion' => 'San Pedro Sula, Cortés',
                'marcas' => ['Umbro', 'Lotto', 'Kappa'],
            ],
            [
                'nombre' => 'Outdoor Sports Honduras',
                'rtn' => '00000000000015',
                'municipio' => '0301',
                'telefono' => '0000-0015',
                'correo' => 'outdoor@example.com',
                'direccion' => 'Comayagua, Comayagua',
                'marcas' => ['Columbia'],
            ],
            [
                'nombre' => 'Distribuidora Multideportiva Nacional',
                'rtn' => '00000000000016',
                'municipio' => '0801',
                'telefono' => '0000-0016',
                'correo' => 'multideportiva@example.com',
                'direccion' => 'Tegucigalpa, Francisco Morazán',
                'marcas' => ['Under Armour', 'Champion', 'Converse', 'Fila', 'Skechers', 'Speedo'],
            ],
        ];

        DB::transaction(function () use ($proveedores) {
            foreach ($proveedores as $datos) {
                $municipio = Municipio::where('codigo', $datos['municipio'])->firstOrFail();

                $proveedor = Proveedor::firstOrCreate(
                    ['rtn' => $datos['rtn']],
                    [
                        'nombre' => $datos['nombre'],
                        'municipio_id' => $municipio->id,
                        'telefono' => $datos['telefono'],
                        'correo' => $datos['correo'],
                        'direccion' => $datos['direccion'],
                        'activo' => true,
                    ]
                );

                // Asociar las marcas distribuidas
                $marcas = Marca::whereIn('nombre', $datos['marcas'])->pluck('id');
                $proveedor->marcas()->syncWithoutDetaching($marcas->all());

                // Asociar los productos disponibles
                $productos = Producto::whereIn('marca_id', $marcas)->get();
                $proveedor->productos()->syncWithoutDetaching($productos->pluck('id')->all());

                // Registrar costos comerciales de prueba
                foreach ($productos as $producto) {
                    $asociacion = $proveedor->productos()->where('productos.id', $producto->id)->first();

                    if ($asociacion->pivot->costo_referencia === null && $producto->precio > 0) {
                        $proveedor->productos()->updateExistingPivot($producto->id, [
                            'costo_referencia' => round($producto->precio * 0.65, 2),
                            'codigo_proveedor' => 'PRV-' . $datos['rtn'] . '-' . $producto->id,
                        ]);
                    }
                }

                $this->command->info($proveedor->nombre . ': ' . $productos->count() . ' productos del catálogo.');
            }
        });
    }
}
