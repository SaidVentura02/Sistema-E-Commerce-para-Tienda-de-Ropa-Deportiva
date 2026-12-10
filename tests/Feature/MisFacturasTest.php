<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\CarritoService;
use App\Services\HistorialFacturasClienteService;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MisFacturasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Sin migraciones ni seeders del proyecto. Solo fixtures de memoria.
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || !empty(config('database.connections.sqlite.url'))) {
            $this->markTestSkipped('Ejecutar exclusivamente con SQLite :memory: y APP_ENV=testing.');
        }
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('Habilitar pdo_sqlite para las pruebas aisladas.');
        }
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32)), 'session.driver' => 'array', 'cache.default' => 'array']);
        DB::purge('sqlite');
        $db = DB::connection('sqlite');
        foreach ([
            'CREATE TABLE pedidos (id INTEGER PRIMARY KEY, user_id INTEGER, numero_pedido TEXT, tipo_entrega TEXT, direccion_id INTEGER, costo_envio NUMERIC)',
            'CREATE TABLE tiendas (id INTEGER PRIMARY KEY, nombre TEXT, razon_social TEXT, rtn TEXT, codigo_establecimiento TEXT, direccion TEXT, telefono TEXT, activa INTEGER)',
            'CREATE TABLE cai_rangos (id INTEGER PRIMARY KEY, tienda_id INTEGER, cai TEXT, punto_emision TEXT, tipo_documento TEXT, rango_inicial INTEGER, rango_final INTEGER, fecha_limite_emision TEXT)',
            'CREATE TABLE facturas (id INTEGER PRIMARY KEY, pedido_id INTEGER, cai_rango_id INTEGER, correlativo INTEGER, fecha_emision TEXT, nombre_cliente TEXT, rtn_cliente TEXT, estado TEXT, subtotal NUMERIC, descuentos NUMERIC, isv NUMERIC, total NUMERIC)',
            'CREATE TABLE factura_detalles (id INTEGER PRIMARY KEY, factura_id INTEGER, descripcion TEXT, cantidad INTEGER, precio_unitario NUMERIC, descuento NUMERIC)',
            'CREATE TABLE envios (id INTEGER PRIMARY KEY, pedido_id INTEGER, empresa_envio_id INTEGER, numero_guia TEXT, estado TEXT)',
            'CREATE TABLE empresas_envio (id INTEGER PRIMARY KEY, nombre TEXT)',
            'CREATE TABLE disciplinas (id INTEGER PRIMARY KEY, nombre TEXT)',
        ] as $sql) {
            $db->statement($sql);
        }
        foreach ([1,2] as $id) {
            $db->table('tiendas')->insert(['id'=>$id, 'nombre'=>'Sucursal '.$id, 'razon_social'=>'Sport Center Demo', 'rtn'=>'00000000000000', 'codigo_establecimiento'=>str_pad((string)$id,3,'0',STR_PAD_LEFT), 'direccion'=>'Direccion de prueba', 'activa'=>1]);
            $db->table('cai_rangos')->insert(['id'=>$id, 'tienda_id'=>$id, 'cai'=>'CAI-DEMO', 'punto_emision'=>'001','tipo_documento'=>'01','rango_inicial'=>1,'rango_final'=>100,'fecha_limite_emision'=>'2027-01-01']);
        }
        foreach ([[1,10,1,'EMITIDA',100],[2,10,2,'ANULADA',200],[3,20,1,'EMITIDA',500],[4,10,1,'BORRADOR',900],[5,10,2,'EMITIDA',300]] as [$id,$owner,$tienda,$estado,$total]) {
            $db->table('pedidos')->insert(['id'=>$id,'user_id'=>$owner,'numero_pedido'=>'PED-'.$id,'tipo_entrega'=>'RETIRO_TIENDA','costo_envio'=>0]);
            $db->table('facturas')->insert(['id'=>$id,'pedido_id'=>$id,'cai_rango_id'=>$tienda,'correlativo'=>$id,'fecha_emision'=>'2026-12-0'.$id.' 12:00:00','nombre_cliente'=>'Cliente '.$owner,'rtn_cliente'=>'00000000000000','estado'=>$estado,'subtotal'=>$total,'descuentos'=>0,'isv'=>0,'total'=>$total]);
            $db->table('factura_detalles')->insert(['id'=>$id,'factura_id'=>$id,'descripcion'=>'Prenda de prueba','cantidad'=>1,'precio_unitario'=>$total,'descuento'=>0]);
        }
        $this->app->instance(CarritoService::class, new class extends CarritoService {
            public function actual(): array { return []; }
        });
    }

    private function usuario(int $id, string $rol = 'Cliente'): User
    {
        $usuario = new User(['name'=>'Usuario de prueba','activo'=>true]);
        $usuario->forceFill(['id'=>$id]);
        $usuario->setRelation('role', new Role(['nombre'=>$rol]));
        return $usuario;
    }

    public function test_consulta_filtra_propietario_estado_sucursal_fecha_y_correlativo(): void
    {
        $servicio = app(HistorialFacturasClienteService::class);
        $consulta = $servicio->consulta(10, []);
        $this->assertSame([1,2,5], $consulta->orderBy('id')->pluck('id')->map(fn ($id) => (int)$id)->all());
        $resumen = $servicio->consultaResumen($consulta->reorder())->first();
        $this->assertSame(2, (int)$resumen->cantidad);
        $this->assertEquals(400, $resumen->total);
        $this->assertSame([5], $servicio->consulta(10, ['tienda_id'=>2,'estado'=>'EMITIDA','desde'=>'2026-12-03'])->pluck('id')->map(fn ($id) => (int)$id)->all());
        $this->assertSame([1], $servicio->consulta(10, ['correlativo'=>'001-001-01-00000001'])->pluck('id')->map(fn ($id) => (int)$id)->all());
        $this->assertSame([], $servicio->consulta(10, ['correlativo'=>'3'])->pluck('id')->map(fn ($id) => (int)$id)->all());
    }

    public function test_cliente_no_puede_descargar_ni_ver_comprobantes_ajenos_o_borradores(): void
    {
        $this->actingAs($this->usuario(10));
        foreach ([3,4,999] as $id) {
            $this->get(route('factura.sar', $id))->assertNotFound();
            $this->get(route('factura.pdf', $id))->assertNotFound();
        }
    }

    public function test_historial_esta_protegido_y_muestra_solo_los_documentos_del_cliente(): void
    {
        $this->get(route('facturas.cliente.index'))->assertRedirect(route('login'));
        $this->actingAs($this->usuario(90,'Administrador'))->get(route('facturas.cliente.index'))->assertForbidden();
        $this->actingAs($this->usuario(10))->get(route('facturas.cliente.index'))
            ->assertOk()->assertSee('001-001-01-00000001')->assertSee('002-001-01-00000005')
            ->assertDontSee('001-001-01-00000003')->assertSee('Descargar PDF');
    }

    public function test_descarga_real_pdf_de_un_comprobante_propio(): void
    {
        if (!class_exists(Dompdf::class)) {
            $this->markTestSkipped('Instalar dompdf/dompdf con Composer.');
        }
        $respuesta = $this->actingAs($this->usuario(10))->get(route('factura.pdf', 1));
        $respuesta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $respuesta->headers->get('Cache-Control'));
        $this->assertStringStartsWith('%PDF-', $respuesta->getContent());
    }
}
