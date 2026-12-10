<?php

namespace App\Services;

use App\Models\Factura;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class FacturaPdfService
{
    public function descargar(Factura $factura, array $presentacion): Response
    {
        // Dompdf se instala mediante Composer; la vista e impresion normal no dependen de el.
        abort_unless(class_exists(Dompdf::class), 503, 'El servicio PDF no esta instalado. Contacta al administrador o utiliza Imprimir / Guardar PDF.');

        $opciones = new Options();
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('isPhpEnabled', false);
        $opciones->set('isJavascriptEnabled', false);
        $opciones->set('defaultFont', 'DejaVu Sans');
        $opciones->set('chroot', [resource_path('views'), base_path('vendor/dompdf/dompdf')]);

        $documento = new Dompdf($opciones);
        $documento->setPaper('letter', 'portrait');
        $documento->loadHtml(view('tienda.factura-pdf', ['factura' => $factura] + $presentacion)->render(), 'UTF-8');
        $documento->render();

        // Solo caracteres seguros en el nombre sugerido; no se escribe ninguna factura en disco publico.
        $numero = preg_replace('/[^0-9-]/', '', $factura->numero_factura_formateado);
        $nombre = 'SportCenter_Factura_' . ($numero ?: $factura->id) . '.pdf';

        return response($documento->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
