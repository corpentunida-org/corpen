<?php

namespace App\Http\Middleware;

use App\Services\Calidad\CalidadAcceso as A;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Módulo Calidad · autorización por ruta (aplicada a TODO el grupo /calidad).
 *
 * Mapa "prefijo del nombre de ruta → [permisos para leer, permisos para escribir]" (basta uno).
 * Lo que no esté en el mapa se NIEGA (deny-by-default): una ruta nueva queda cerrada hasta que
 * alguien la mapee aquí.
 *
 * Este middleware decide QUIÉN entra a cada pantalla. QUÉ documentos ve o modifica lo deciden la
 * DocumentoPolicy y el scope Documento::visiblesPara() en los controladores.
 */
class CalidadAutorizacion
{
    private const REGLAS = [
        'calidad.inicio'      => [[A::ACCEDER], [A::ACCEDER]],
        'calidad.carpetas.'   => [[A::ACCEDER], [A::ACCEDER]], // CarpetaPolicy según el nivel en cada carpeta
        'calidad.documentos.' => [[A::ACCEDER], [A::ACCEDER]], // la Policy valida cada documento
        'calidad.permisos.'   => [[A::ACCEDER], [A::ACCEDER]], // exige «administrar» en el elemento (Policy)
        'calidad.busqueda.'   => [[A::ACCEDER], [A::ACCEDER]],
        'calidad.areas.'      => [[A::AREAS], [A::AREAS]],
        'calidad.catalogos.'  => [[A::CATALOGOS], [A::CATALOGOS]],
        'calidad.auditoria.'  => [[A::AUDITORIA], [A::AUDITORIA]],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $nombre = (string) optional($request->route())->getName();

        foreach (self::REGLAS as $prefijo => [$lectura, $escritura]) {
            if ($nombre === $prefijo || str_starts_with($nombre, $prefijo)) {
                $permisos = $request->isMethodSafe() ? $lectura : $escritura;
                if (A::puede(Auth::user(), ...$permisos)) {
                    return $next($request);
                }

                return $this->denegar($request, $nombre, $permisos);
            }
        }

        return $this->denegar($request, $nombre, ['(ruta sin regla en CalidadAutorizacion)']);
    }

    private function denegar(Request $request, string $nombre, array $permisos): Response
    {
        Log::warning('Calidad acceso denegado', [
            'user' => Auth::id(), 'ruta' => $nombre, 'metodo' => $request->method(), 'requiere' => $permisos,
        ]);
        $msg = 'No tienes permiso para esta sección del módulo de Calidad.';
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => false, 'message' => $msg], 403);
        }
        abort(403, $msg);
    }
}
