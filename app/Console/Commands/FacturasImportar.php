<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Facturas\FacturaCargaService;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Carga masiva del historial: php artisan facturas:importar /ruta/a/la/carpeta
 * Sube cada JPG/PNG/WEBP/PDF de la carpeta (y subcarpetas) a la cola de transcripción.
 */
class FacturasImportar extends Command
{
    protected $signature = 'facturas:importar {carpeta : Carpeta del servidor con las imágenes o PDF}
                            {--usuario= : ID del usuario que figura como autor (por defecto, el primer administrador)}
                            {--limite=0 : Máximo de archivos a subir (0 = todos). Útil para probar con 5}
                            {--sin-cola : Solo guarda los archivos; no los envía a transcribir todavía}';

    protected $description = 'Sube en lote un historial de facturas (imágenes o PDF) a la pre-carga';

    public function handle(FacturaCargaService $svc): int
    {
        $dir = rtrim((string) $this->argument('carpeta'), '/\\');
        if (!is_dir($dir)) {
            $this->error("No existe la carpeta: {$dir}");
            return self::FAILURE;
        }

        $uid = (int) ($this->option('usuario') ?: DB::table('users')->where('admin', true)->orderBy('id')->value('id'));
        if (!$uid || !User::whereKey($uid)->exists()) {
            $this->error('Indica un usuario válido con --usuario=ID.');
            return self::FAILURE;
        }

        $archivos = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && in_array(strtolower($f->getExtension()), ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
                $archivos[] = $f->getPathname();
            }
        }
        sort($archivos);
        if ($lim = (int) $this->option('limite')) {
            $archivos = array_slice($archivos, 0, $lim);
        }
        if (!$archivos) {
            $this->warn('No se encontraron imágenes ni PDF.');
            return self::SUCCESS;
        }

        $this->info(count($archivos) . ' archivo(s) por subir.');
        $bar = $this->output->createProgressBar(count($archivos));
        $res = ['nuevas' => 0, 'duplicadas' => 0, 'errores' => 0];
        $detalle = [];

        foreach ($archivos as $ruta) {
            try {
                $r = $svc->subir((string) file_get_contents($ruta), basename($ruta), $uid, !$this->option('sin-cola'));
                $res[$r['duplicada'] ? 'duplicadas' : 'nuevas']++;
            } catch (DomainException $e) {
                $res['errores']++;
                $detalle[] = basename($ruta) . ': ' . $e->getMessage();
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine(2);
        $this->table(['Nuevas', 'Ya cargadas', 'Con error'], [[$res['nuevas'], $res['duplicadas'], $res['errores']]]);
        foreach ($detalle as $d) {
            $this->warn($d);
        }
        $this->line('Sigue el avance en Admin → Compras → Facturas proveedor. Necesitas un worker corriendo: php artisan queue:work');

        return self::SUCCESS;
    }
}
