<?php

namespace App\Http\Controllers\Calidad;

use App\Http\Controllers\Controller;
use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Documento;
use App\Services\Calidad\CalidadAcceso as A;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Módulo Calidad · página de inicio: mis áreas, mi rol y cuántos documentos puedo ver. */
class InicioController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::user();

        return view('calidad.inicio', [
            'misAreas'        => AreaUsuario::with('area:id,nombre,codigo')->where('user_id', $user->id)->get()
                ->sortBy(fn ($m) => $m->area?->nombre),
            'totalVisibles'   => Documento::visiblesPara($user)->count(),
            'esAdministrador' => A::esAdministrador($user),
            'puedeAreas'      => A::puede($user, A::AREAS),
        ]);
    }
}
