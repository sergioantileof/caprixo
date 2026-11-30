<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Comunicaciones\ComunicacionService;
use Illuminate\Http\Request;

/** Enlace público (firmado) para darse de baja desde un email. */
class BajaController extends Controller
{
    public function __invoke(Request $r, ComunicacionService $svc, User $user)
    {
        $canal = $r->query('canal') === 'whatsapp' ? 'whatsapp' : 'email';
        $svc->darDeBaja($user, $canal, 'Enlace de baja del email');

        return view('publico.comunicaciones-baja', ['nombre' => ucfirst(mb_strtolower($user->name))]);
    }
}
