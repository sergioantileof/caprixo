<?php

namespace Database\Seeders;

use App\Models\ComunicacionPlantilla;
use Illuminate\Database\Seeder;

/** Plantillas de ejemplo. Las de WhatsApp quedan PENDING hasta que Meta las apruebe (usa «Sincronizar con Meta»). */
class ComunicacionPlantillasSeeder extends Seeder
{
    public function run(): void
    {
        $base = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#243329">%s'
              . '<p style="font-size:12px;color:#7a8a7f;margin-top:28px">Caprixo · contacto@caprixo.cl%s</p></div>';
        $baja = ' · <a href="{{link_baja}}" style="color:#7a8a7f">Dejar de recibir estos correos</a>';

        $plantillas = [
            ['email', 'bienvenida', 'Bienvenida', '¡Bienvenido a Caprixo, {{nombre}}!',
                sprintf($base, '<h2>Hola {{nombre}} 👋</h2><p>Gracias por registrarte en Caprixo. Ya puedes hacer tu primer pedido desde nuestro sitio.</p>', ''),
                ['nombre'], false],
            ['email', 'promocion', 'Promoción', '{{nombre}}, esto te va a gustar',
                sprintf($base, '<h2>Hola {{nombre}},</h2><p>Esta semana tenemos novedades para ti: {{oferta}}.</p><p><a href="https://caprixo.cl">Ver en caprixo.cl</a></p>', $baja),
                ['nombre', 'oferta', 'link_baja'], true],
        ];

        foreach ($plantillas as [$canal, $codigo, $nombre, $asunto, $html, $vars, $mkt]) {
            ComunicacionPlantilla::firstOrCreate(['canal' => $canal, 'codigo' => $codigo], [
                'nombre' => $nombre, 'asunto' => $asunto, 'contenido' => $html, 'variables' => $vars, 'marketing' => $mkt, 'activo' => true,
            ]);
        }

        $wsp = [
            ['pedido_listo', 'Pedido listo', "Hola {{1}}, tu pedido en Caprixo está listo para retiro. Cualquier duda, respóndenos por aquí.", ['nombre'], 'UTILITY', false],
            ['promo_semana', 'Promo de la semana', "Hola {{1}}, esta semana en Caprixo: {{2}}. Responde BAJA si no quieres recibir más mensajes.", ['nombre', 'oferta'], 'MARKETING', true],
        ];
        foreach ($wsp as [$codigo, $nombre, $texto, $vars, $cat, $mkt]) {
            ComunicacionPlantilla::firstOrCreate(['canal' => 'whatsapp', 'codigo' => $codigo], [
                'nombre' => $nombre, 'contenido' => $texto, 'variables' => $vars, 'wsp_nombre' => $codigo, 'wsp_idioma' => 'es_CL',
                'wsp_categoria' => $cat, 'wsp_estado' => 'PENDING', 'marketing' => $mkt, 'activo' => true,
            ]);
        }
    }
}
