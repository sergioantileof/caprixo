<?php

namespace App\Services\Comunicaciones;

use App\Models\ComunicacionEnvio;
use App\Models\ComunicacionEvento;
use App\Models\ComunicacionPlantilla;
use App\Models\ComunicacionPreferencia;
use App\Models\User;
use App\Models\WspConversacion;
use App\Models\WspMensaje;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class ComunicacionService
{
    /* ------------------------------------------------------------------ */
    /*  Variables, destinatarios y consentimiento                          */
    /* ------------------------------------------------------------------ */

    /** Variables disponibles en toda plantilla ({{nombre}}, {{link_baja}}...). */
    public function variablesUsuario(User $u, array $extra = []): array
    {
        return array_merge([
            'nombre'          => trim(ucwords(mb_strtolower((string) $u->name))),
            'apellido'        => trim(ucwords(mb_strtolower((string) $u->lastname))),
            'nombre_completo' => trim(ucwords(mb_strtolower($u->name . ' ' . $u->lastname))),
            'codigo'          => (string) $u->codigo,
            'email'           => (string) $u->email,
            'celular'         => (string) $u->celular,
            'link_baja'       => URL::signedRoute('comunicaciones.baja', ['user' => $u->id, 'canal' => 'email']),
        ], $extra);
    }

    public function destino(User $u, string $canal): ?string
    {
        if ($canal === 'email') {
            $e = trim((string) $u->email);

            return filter_var($e, FILTER_VALIDATE_EMAIL) ? mb_strtolower($e) : null;
        }

        return Telefono::normalizar($u->celular, config('comunicaciones.pais'));
    }

    /** @return null|string motivo por el que NO se puede enviar, o null si está permitido */
    public function bloqueo(User $u, string $canal, bool $marketing): ?string
    {
        $p = ComunicacionPreferencia::where('user_id', $u->id)->first();
        $bajaCol = $canal === 'email' ? 'baja_email_at' : 'baja_wsp_at';
        $okCol = $canal === 'email' ? 'email_ok' : 'wsp_ok';

        if ($p && $p->{$bajaCol}) {
            return 'El cliente se dio de baja de este canal';
        }
        if ($marketing && !($p && $p->{$okCol})) {
            return 'Sin consentimiento (opt-in) para mensajes comerciales';
        }

        return null;
    }

    public function darDeBaja(?User $u, string $canal, ?string $motivo = null): void
    {
        if (!$u) {
            return;
        }
        $p = ComunicacionPreferencia::firstOrNew(['user_id' => $u->id]);
        if ($canal === 'email') {
            $p->email_ok = false;
            $p->baja_email_at = now();
        } else {
            $p->wsp_ok = false;
            $p->baja_wsp_at = now();
        }
        $p->motivo_baja = $motivo;
        $p->save();
    }

    public function darDeAlta(User $u, string $canal, string $origen = 'admin'): void
    {
        $p = ComunicacionPreferencia::firstOrNew(['user_id' => $u->id]);
        if ($canal === 'email') {
            $p->email_ok = true;
            $p->email_ok_at = now();
            $p->baja_email_at = null;
        } else {
            $p->wsp_ok = true;
            $p->wsp_ok_at = now();
            $p->baja_wsp_at = null;
        }
        $p->origen = $origen;
        $p->save();
    }

    /* ------------------------------------------------------------------ */
    /*  Creación de envíos                                                 */
    /* ------------------------------------------------------------------ */

    /**
     * Registra el envío (siempre, también cuando se bloquea) y devuelve la fila.
     * Estado inicial: en_cola, o cancelado con el motivo en `error`.
     */
    public function crearEnvio(User $u, ComunicacionPlantilla $pl, array $extra = [], string $tipo = 'individual', ?int $campanaId = null, ?int $enviadoPor = null): ComunicacionEnvio
    {
        $canal = $pl->canal;
        $vars = $this->variablesUsuario($u, $extra);
        $destino = $this->destino($u, $canal);

        if ($canal === 'email') {
            $asunto = Texto::render((string) $pl->asunto, $vars);
            $contenido = Texto::render($pl->contenido, $vars, true);
        } else {
            $asunto = null;
            $contenido = Texto::cuerpoWsp($pl->contenido, Texto::parametrosWsp($pl->variables ?? [], $vars));
        }

        $motivo = null;
        if (!$pl->activo) {
            $motivo = 'La plantilla está inactiva';
        } elseif ($canal === 'whatsapp' && $pl->wsp_estado !== 'APPROVED') {
            $motivo = 'La plantilla de WhatsApp no está aprobada por Meta (' . ($pl->wsp_estado ?: 'sin estado') . ')';
        } elseif (!$destino) {
            $motivo = $canal === 'email' ? 'El cliente no tiene un email válido' : 'El cliente no tiene un celular válido para WhatsApp';
        } else {
            $motivo = $this->bloqueo($u, $canal, (bool) $pl->marketing);
        }

        $envio = ComunicacionEnvio::create([
            'user_id'      => $u->id,
            'campana_id'   => $campanaId,
            'plantilla_id' => $pl->id,
            'canal'        => $canal,
            'tipo'         => $tipo,
            'destino'      => $destino ?? ($canal === 'email' ? $u->email : $u->celular),
            'asunto'       => $asunto,
            'contenido'    => $contenido,
            'estado'       => $motivo ? 'cancelado' : 'en_cola',
            'error'        => $motivo,
            'enviado_por'  => $enviadoPor,
        ]);

        return $envio;
    }

    /* ------------------------------------------------------------------ */
    /*  Estados (webhooks)                                                 */
    /* ------------------------------------------------------------------ */

    /** Aplica un evento de entrega a un envío: avanza el estado y completa las fechas. */
    public function registrarEstado(ComunicacionEnvio $envio, string $estado, ?Carbon $fecha = null, ?string $error = null, bool $clic = false): void
    {
        $fecha ??= now();

        // Las fechas se completan siempre, aunque el evento llegue desordenado (p. ej. "leído" antes que "entregado")
        if (in_array($estado, ['enviado', 'entregado', 'leido'], true)) {
            $envio->enviado_at ??= $fecha;
        }
        if (in_array($estado, ['entregado', 'leido'], true)) {
            $envio->entregado_at ??= $fecha;
        }
        if ($estado === 'leido') {
            $envio->leido_at ??= $fecha;
        }
        if ($clic) {
            $envio->clics = (int) $envio->clics + 1;
            $envio->clic_at ??= $fecha;
        }

        $nuevo = Estados::transicion($envio->estado, $estado);
        if ($nuevo) {
            $envio->estado = $nuevo;
            if (in_array($nuevo, ['fallido', 'rebotado'], true) && $error) {
                $envio->error = mb_substr($error, 0, 500);
            }
        }
        $envio->save();
    }

    /** Procesa los eventos de Brevo ya interpretados. */
    public function procesarBrevo(array $eventos, array $payloadCrudo = []): void
    {
        foreach ($eventos as $e) {
            $envio = $e['message_id'] ? ComunicacionEnvio::where('canal', 'email')->where('proveedor_id', $e['message_id'])->first() : null;

            ComunicacionEvento::create([
                'canal'        => 'email',
                'evento'       => $e['evento'],
                'proveedor_id' => $e['message_id'],
                'envio_id'     => $envio?->id,
                'payload'      => $e,
                'procesado'    => (bool) $envio,
            ]);

            $mapa = Estados::desdeBrevo($e['evento']);
            if (!$mapa) {
                continue;
            }

            if ($envio) {
                if (isset($mapa['estado'])) {
                    $this->registrarEstado($envio, $mapa['estado'], $e['fecha'], $e['motivo'] ?? $e['evento'], !empty($mapa['clic']));
                }
            }

            if (!empty($mapa['baja'])) {
                $user = $envio?->usuario ?? ($e['email'] ? User::whereRaw('LOWER(email) = ?', [mb_strtolower($e['email'])])->first() : null);
                $this->darDeBaja($user, 'email', 'Brevo: ' . $e['evento']);
            }
        }
    }

    /** Procesa estados y mensajes entrantes de WhatsApp ya interpretados. */
    public function procesarWhatsapp(array $parsed): void
    {
        foreach ($parsed['estados'] as $s) {
            $nuevo = Estados::desdeWhatsapp($s['estado']);
            $envio = $s['wamid'] ? ComunicacionEnvio::where('canal', 'whatsapp')->where('proveedor_id', $s['wamid'])->first() : null;

            ComunicacionEvento::create([
                'canal'        => 'whatsapp',
                'evento'       => $s['estado'],
                'proveedor_id' => $s['wamid'],
                'envio_id'     => $envio?->id,
                'payload'      => $s,
                'procesado'    => (bool) $envio,
            ]);

            if (!$nuevo) {
                continue;
            }
            if ($envio) {
                $this->registrarEstado($envio, $nuevo, $s['fecha'], $s['error']);
            }

            $msg = $s['wamid'] ? WspMensaje::where('wamid', $s['wamid'])->first() : null;
            if ($msg) {
                if (in_array($nuevo, ['enviado', 'entregado', 'leido'], true)) {
                    $msg->enviado_at ??= $s['fecha'];
                }
                if (in_array($nuevo, ['entregado', 'leido'], true)) {
                    $msg->entregado_at ??= $s['fecha'];
                }
                if ($nuevo === 'leido') {
                    $msg->leido_at ??= $s['fecha'];
                }
                $est = Estados::transicion($msg->estado ?: 'en_cola', $nuevo);
                if ($est) {
                    $msg->estado = $est;
                    if ($est === 'fallido') {
                        $msg->error = $s['error'] ? mb_substr($s['error'], 0, 500) : $msg->error;
                    }
                }
                $msg->save();
            }
        }

        foreach ($parsed['mensajes'] as $m) {
            $this->recibirMensaje($m);
        }
    }

    private function recibirMensaje(array $m): void
    {
        if (!$m['wamid'] || !$m['telefono']) {
            return;
        }
        // Idempotencia: Meta reintenta los webhooks
        if (WspMensaje::where('wamid', $m['wamid'])->exists()) {
            return;
        }

        $conv = $this->conversacionPara($m['telefono'], $m['nombre']);

        WspMensaje::create([
            'conversacion_id' => $conv->id,
            'direccion'       => 'entrante',
            'tipo'            => $m['tipo'],
            'contenido'       => $m['texto'],
            'wamid'           => $m['wamid'],
            'media_id'        => $m['media_id'],
            'estado'          => 'recibido',
            'user_id'         => $conv->user_id,
            'enviado_at'      => $m['fecha'],
        ]);

        $conv->ultimo_mensaje_at = $m['fecha'];
        $conv->ultimo_entrante_at = $m['fecha'];
        $conv->no_leidos = (int) $conv->no_leidos + 1;
        if ($conv->estado === 'cerrada') {
            $conv->estado = 'abierta';
        }
        $conv->save();

        // Baja por palabra clave ("STOP", "BAJA"...)
        $texto = mb_strtolower(trim((string) $m['texto']));
        if ($texto !== '' && in_array($texto, config('comunicaciones.palabras_baja'), true)) {
            $this->darDeBaja($conv->usuario, 'whatsapp', 'Respondió «' . $m['texto'] . '»');
        }
    }

    /** Conversación del número (la crea si no existe) enlazada con el cliente cuando coincide su celular. */
    public function conversacionPara(string $telefono, ?string $nombre = null): WspConversacion
    {
        $conv = WspConversacion::firstOrNew(['telefono' => $telefono]);

        if (!$conv->exists) {
            $conv->estado = 'abierta';
            $conv->no_leidos = 0;
        }
        if ($nombre && !$conv->nombre_contacto) {
            $conv->nombre_contacto = $nombre;
        }
        if (!$conv->user_id) {
            $conv->user_id = $this->usuarioPorTelefono($telefono)?->id;
        }
        $conv->save();

        return $conv;
    }

    public function usuarioPorTelefono(string $e164): ?User
    {
        return User::whereIn('celular', Telefono::candidatos($e164, config('comunicaciones.pais')))->orderByDesc('activo')->first();
    }

    /* ------------------------------------------------------------------ */
    /*  Chat: envío de texto libre                                         */
    /* ------------------------------------------------------------------ */

    /** Envía texto libre dentro de la ventana de 24 h. Lanza excepción si no se puede. */
    public function enviarChat(WspConversacion $conv, string $texto, ?int $adminId): WspMensaje
    {
        if (!$conv->ventanaAbierta()) {
            throw new \RuntimeException('Pasaron más de 24 h desde el último mensaje del cliente: solo puedes enviar una plantilla aprobada.');
        }

        $envio = ComunicacionEnvio::create([
            'user_id'     => $conv->user_id,
            'canal'       => 'whatsapp',
            'tipo'        => 'chat',
            'destino'     => $conv->telefono,
            'contenido'   => $texto,
            'estado'      => 'en_cola',
            'enviado_por' => $adminId,
        ]);

        try {
            $wamid = app(WhatsappCloudService::class)->enviarTexto($conv->telefono, $texto);
        } catch (\Throwable $e) {
            $envio->update(['estado' => 'fallido', 'error' => mb_substr($e->getMessage(), 0, 500)]);
            throw $e;
        }

        $envio->update(['estado' => 'enviado', 'proveedor_id' => $wamid, 'enviado_at' => now()]);

        $msg = WspMensaje::create([
            'conversacion_id' => $conv->id,
            'direccion'       => 'saliente',
            'tipo'            => 'text',
            'contenido'       => $texto,
            'wamid'           => $wamid,
            'estado'          => 'enviado',
            'envio_id'        => $envio->id,
            'user_id'         => $adminId,
            'enviado_at'      => now(),
        ]);
        $conv->update(['ultimo_mensaje_at' => now()]);

        return $msg;
    }

    /* ------------------------------------------------------------------ */
    /*  Audiencia (envíos masivos)                                         */
    /* ------------------------------------------------------------------ */

    public static function filtrosPorDefecto(): array
    {
        return ['solo_activos' => true, 'pedido' => '', 'dias' => 90, 'cumple_mes' => '', 'busqueda' => '', 'solo_consentidos' => true];
    }

    /** Clientes que cumplen los filtros y tienen destino utilizable y permiso para el canal. */
    public function audiencia(array $f, string $canal, bool $marketing = true): Builder
    {
        $f = array_merge(self::filtrosPorDefecto(), $f);
        $q = User::query();

        if ($f['solo_activos']) {
            $q->where('users.activo', true);
        }

        // Destino
        if ($canal === 'email') {
            $q->whereNotNull('users.email')->where('users.email', 'like', '%@%');
        } else {
            $q->whereNotNull('users.celular')->where('users.celular', '<>', '');
        }

        // Consentimiento
        $okCol = $canal === 'email' ? 'email_ok' : 'wsp_ok';
        $bajaCol = $canal === 'email' ? 'baja_email_at' : 'baja_wsp_at';
        if ($marketing) {
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('comunicacion_preferencias as cp')
                ->whereColumn('cp.user_id', 'users.id')->where("cp.{$okCol}", true)->whereNull("cp.{$bajaCol}"));
        } else {
            $q->whereNotExists(fn ($s) => $s->select(DB::raw(1))->from('comunicacion_preferencias as cp')
                ->whereColumn('cp.user_id', 'users.id')->whereNotNull("cp.{$bajaCol}"));
        }

        // Pedidos
        $confirmados = config('comunicaciones.pedidos_confirmados');
        $pedidos = fn ($s) => $s->select(DB::raw(1))->from('pedido_encabezados as pe')
            ->whereColumn('pe.user_id', 'users.id')->whereIn('pe.estado_id', $confirmados);
        $dias = max(1, (int) $f['dias']);
        match ($f['pedido']) {
            'con'      => $q->whereExists($pedidos),
            'sin'      => $q->whereNotExists($pedidos),
            'reciente' => $q->whereExists(fn ($s) => $pedidos($s)->where('pe.created_at', '>=', now()->subDays($dias))),
            'inactivo' => $q->whereExists($pedidos)->whereNotExists(fn ($s) => $pedidos($s)->where('pe.created_at', '>=', now()->subDays($dias))),
            default    => null,
        };

        if ($f['cumple_mes'] !== '' && $f['cumple_mes'] !== null) {
            $q->whereNotNull('users.fecha_nacimiento')->whereRaw('EXTRACT(MONTH FROM users.fecha_nacimiento) = ?', [(int) $f['cumple_mes']]);
        }

        if (trim((string) $f['busqueda']) !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($f['busqueda']))) . '%';
            $q->where(fn ($w) => $w->whereRaw('LOWER(users.name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(users.lastname) LIKE ?', [$like])
                ->orWhereRaw('LOWER(users.email) LIKE ?', [$like])
                ->orWhere('users.celular', 'like', $like));
        }

        return $q;
    }

    /* ------------------------------------------------------------------ */
    /*  Métricas                                                           */
    /* ------------------------------------------------------------------ */

    /** @return array{resumen: array, diario: array, plantillas: array} */
    public function metricas(?string $desde, ?string $hasta, ?string $canal = null): array
    {
        $base = fn () => DB::table('comunicacion_envios')
            ->when($desde, fn ($q) => $q->where('comunicacion_envios.created_at', '>=', $desde . ' 00:00:00'))
            ->when($hasta, fn ($q) => $q->where('comunicacion_envios.created_at', '<=', $hasta . ' 23:59:59'))
            ->when($canal, fn ($q) => $q->where('comunicacion_envios.canal', $canal));

        $agg = "COUNT(*) AS total, COUNT(enviado_at) AS enviados, COUNT(entregado_at) AS entregados, COUNT(leido_at) AS leidos,"
            . " COALESCE(SUM(CASE WHEN estado IN ('fallido','rebotado') THEN 1 ELSE 0 END),0) AS fallidos,"
            . " COALESCE(SUM(CASE WHEN estado = 'cancelado' THEN 1 ELSE 0 END),0) AS cancelados,"
            . " COUNT(clic_at) AS clics";

        $resumen = [];
        foreach ($base()->selectRaw("canal, $agg")->groupBy('canal')->get() as $r) {
            $resumen[$r->canal] = (array) $r;
        }

        $diario = $base()->selectRaw("DATE(created_at) AS dia, canal, COUNT(enviado_at) AS enviados, COUNT(entregado_at) AS entregados, COUNT(leido_at) AS leidos")
            ->groupByRaw('DATE(created_at), canal')->orderBy('dia')->get()->map(fn ($r) => (array) $r)->all();

        $plantillas = $base()->leftJoin('comunicacion_plantillas as p', 'p.id', '=', 'comunicacion_envios.plantilla_id')
            ->selectRaw("COALESCE(p.nombre, 'Chat / sin plantilla') AS plantilla, comunicacion_envios.canal, COUNT(*) AS total, COUNT(comunicacion_envios.entregado_at) AS entregados, COUNT(comunicacion_envios.leido_at) AS leidos")
            ->groupByRaw("COALESCE(p.nombre, 'Chat / sin plantilla'), comunicacion_envios.canal")
            ->orderByDesc('total')->limit(15)->get()->map(fn ($r) => (array) $r)->all();

        return compact('resumen', 'diario', 'plantillas');
    }
}
