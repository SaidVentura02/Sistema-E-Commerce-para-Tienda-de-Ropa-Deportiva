<?php

namespace Tests\Feature;

use App\Http\Requests\ApartadoRequest;
use App\Http\Requests\GaleriaFotoRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CumplimientoFinalTest extends TestCase
{
    public function test_rutas_nuevas_tienen_middleware_de_autorizacion(): void
    {
        $esperadas = [
            'apartados.index' => 'rol:Cliente', 'apartados.store' => 'rol:Cliente',
            'apartados.carrito' => 'rol:Cliente', 'apartados.comprar' => 'rol:Cliente',
            'apartados.cancelar' => 'rol:Cliente',
            'admin.inventarios.matriz' => 'rol:Administrador,Operador,Vendedor,Bodeguero',
            'admin.inventarios.matriz.ajustar' => 'rol:Administrador,Operador,Bodeguero',
            'admin.facturas.historial' => 'rol:Administrador,Operador,Vendedor',
            'admin.galeria.store' => 'rol:Administrador',
        ];
        foreach ($esperadas as $nombre => $rol) {
            $ruta = Route::getRoutes()->getByName($nombre);
            $this->assertNotNull($ruta, $nombre);
            $this->assertContains('auth', $ruta->gatherMiddleware(), $nombre);
            $this->assertContains($rol, $ruta->gatherMiddleware(), $nombre);
        }
    }

    public function test_apartado_rechaza_cantidad_invalida(): void
    {
        $reglas = (new ApartadoRequest)->rules();
        foreach ([0,-1,10000,'abc',null] as $cantidad) {
            $this->assertTrue(Validator::make(['variante_id'=>1,'cantidad'=>$cantidad],$reglas)->fails());
        }
        $this->assertTrue(Validator::make(['variante_id'=>1,'cantidad'=>1],$reglas)->passes());
    }

    public function test_formulario_galeria_limita_extensiones_y_tamano(): void
    {
        $reglas = (new GaleriaFotoRequest)->rules();
        $this->assertContains('extensions:jpg,jpeg,png,webp',$reglas['fotos.*']);
        $this->assertContains('mimetypes:image/jpeg,image/png,image/webp',$reglas['fotos.*']);
        $this->assertContains('max:4096',$reglas['fotos.*']);
        $this->assertFalse(config('sportcenter.permitir_carga_glb'));
    }
}
