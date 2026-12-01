<?php

namespace App\Http\Controllers\Calidad;

use App\Http\Controllers\Controller;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Documento;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Consulta de la auditoría del módulo (permiso calidad.auditoria.ver). Solo lectura: los
 * registros no se editan ni se borran desde la aplicación.
 */
class AuditoriaController extends Controller
{
    public const POR_PAGINA = 50;

    public function index(Request $request): View
    {
        $f = $request->validate([
            'accion'       => ['nullable', 'string', 'max:40'],
            'usuario'      => ['nullable', 'string', 'max:100'],
            'radicado'     => ['nullable', 'string', 'max:40'],
            'documento_id' => ['nullable', 'integer'],
            'desde'        => ['nullable', 'date'],
            'hasta'        => ['nullable', 'date', 'after_or_equal:desde'],
            'ip'           => ['nullable', 'string', 'max:45'],
        ], [
            'hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
            '*.date'               => 'Escribe una fecha válida.',
        ]);
        $like = fn (string $v) => '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($v)) . '%';

        $q = Auditoria::query()->with(['usuario:id,name,email', 'documento:id,radicado,titulo', 'carpeta:id,nombre']);

        if (!empty($f['accion'])) {
            // "documento" filtra todas las acciones documento.*; "documento.ver" solo esa.
            str_contains($f['accion'], '.') || isset(Auditoria::ACCIONES[$f['accion']])
                ? $q->where('accion', $f['accion'])
                : $q->where('accion', 'like', $f['accion'] . '.%');
        }
        if (!empty($f['usuario'])) {
            $q->whereIn('user_id', User::where('name', 'like', $like($f['usuario']))->orWhere('email', 'like', $like($f['usuario']))->select('id'));
        }
        if (!empty($f['documento_id'])) {
            $q->where('documento_id', $f['documento_id']);
        }
        if (!empty($f['radicado'])) {
            $q->whereIn('documento_id', Documento::withTrashed()->where('radicado', 'like', $like($f['radicado']))->select('id'));
        }
        if (!empty($f['desde'])) {
            $q->where('created_at', '>=', $f['desde'] . ' 00:00:00');
        }
        if (!empty($f['hasta'])) {
            $q->where('created_at', '<=', $f['hasta'] . ' 23:59:59');
        }
        if (!empty($f['ip'])) {
            $q->where('ip', 'like', trim($f['ip']) . '%');
        }

        return view('calidad.auditoria.index', [
            'registros' => $q->latest('id')->paginate(self::POR_PAGINA)->withQueryString(),
            'filtros'   => $f,
            'acciones'  => Auditoria::ACCIONES,
            'grupos'    => ['documento' => 'Documentos (todas)', 'carpeta' => 'Carpetas (todas)', 'area' => 'Áreas (todas)', 'catalogo' => 'Catálogos (todas)'],
            'documento' => !empty($f['documento_id']) ? Documento::withTrashed()->find($f['documento_id'], ['id', 'radicado', 'titulo']) : null,
        ]);
    }
}
