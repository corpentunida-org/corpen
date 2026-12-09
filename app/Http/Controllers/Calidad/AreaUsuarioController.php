<?php

namespace App\Http\Controllers\Calidad;

use App\Http\Controllers\Controller;
use App\Http\Requests\Calidad\AsignarUsuarioAreaRequest;
use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Proceso;
use App\Models\Sgrh\Area;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Módulo Calidad · usuarios por área. Define quién pertenece a cada área (sgrh_areas) y con qué
 * rol (consulta / editor / responsable): de eso depende qué documentos ve y en nombre de qué área
 * sube. Todos los cambios quedan en la auditoría del módulo.
 */
class AreaUsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $areas = Area::where('activo', true)
            ->with('calidadProceso.padre.padre')
            ->withCount(['calidadUsuarios as miembros_count'])
            ->orderBy('nombre')->get();

        $areaSel = $request->filled('area') ? $areas->firstWhere('id', (int) $request->area) : $areas->first();

        $miembros = $areaSel
            ? AreaUsuario::with('usuario:id,name,email')->where('area_id', $areaSel->id)
                ->get()->sortBy(fn ($m) => [array_search($m->rol, ['responsable', 'editor', 'consulta']), $m->usuario?->name])
            : collect();

        return view('calidad.areas.index', [
            'areas'    => $areas,
            'areaSel'  => $areaSel,
            'miembros' => $miembros,
            'roles'    => AreaUsuario::ROLES,
            'procesos' => \App\Models\Calidad\Proceso::arbol(),
        ]);
    }

    public function store(AsignarUsuarioAreaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $fila  = AreaUsuario::firstOrNew(['area_id' => $datos['area_id'], 'user_id' => $datos['user_id']]);
        $antes = $fila->exists ? $fila->rol : null;
        $fila->rol = $datos['rol'];
        $fila->save();
        CalidadAcceso::olvidar((int) $datos['user_id']);

        Auditoria::registrar($antes ? 'area.cambiar_rol' : 'area.asignar', detalle: [
            'area_id' => (int) $datos['area_id'], 'user_id' => (int) $datos['user_id'],
            'rol_anterior' => $antes, 'rol_nuevo' => $datos['rol'],
        ]);

        $usuario = User::find($datos['user_id']);

        return redirect()->route('calidad.areas.index', ['area' => $datos['area_id']])
            ->with('success', $antes
                ? "Rol de {$usuario->name} actualizado a «{$datos['rol']}»."
                : "{$usuario->name} quedó asignado como «{$datos['rol']}».");
    }

    public function update(Request $request, AreaUsuario $miembro): RedirectResponse
    {
        $datos = $request->validate(['rol' => ['required', Rule::in(AreaUsuario::ROLES)]], [
            'rol.in' => 'El rol debe ser consulta, editor o responsable.',
        ]);
        $antes = $miembro->rol;
        $miembro->update(['rol' => $datos['rol']]);
        CalidadAcceso::olvidar($miembro->user_id);

        Auditoria::registrar('area.cambiar_rol', detalle: [
            'area_id' => $miembro->area_id, 'user_id' => $miembro->user_id, 'rol_anterior' => $antes, 'rol_nuevo' => $datos['rol'],
        ]);

        return redirect()->route('calidad.areas.index', ['area' => $miembro->area_id])
            ->with('success', 'Rol actualizado.');
    }

    public function destroy(AreaUsuario $miembro): RedirectResponse
    {
        $miembro->delete();
        CalidadAcceso::olvidar($miembro->user_id);

        Auditoria::registrar('area.quitar', detalle: [
            'area_id' => $miembro->area_id, 'user_id' => $miembro->user_id, 'rol_anterior' => $miembro->rol,
        ]);

        return redirect()->route('calidad.areas.index', ['area' => $miembro->area_id])
            ->with('success', 'Usuario retirado del área.');
    }

    /** Código del área (entra en el radicado: SIS-MAN-2026-0001). */
    public function actualizarCodigo(Request $request, Area $area): RedirectResponse
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('sgrh_areas', 'codigo')->ignore($area->id)],
        ], [
            'codigo.required' => 'Escribe el código del área.',
            'codigo.regex'    => 'El código solo puede tener letras y números, sin espacios.',
            'codigo.unique'   => 'Ese código ya lo usa otra área.',
            'codigo.max'      => 'El código admite máximo 10 caracteres.',
        ]);
        $antes = $area->codigo;
        $area->update(['codigo' => strtoupper($datos['codigo'])]);

        Auditoria::registrar('area.codigo', detalle: ['area_id' => $area->id, 'anterior' => $antes, 'nuevo' => $area->codigo]);

        return redirect()->route('calidad.areas.index', ['area' => $area->id])
            ->with('success', "Código del área actualizado a {$area->codigo}.");
    }

    /**
     * Proceso del área en el mapa de procesos: se elige un proceso (obligatorio) y, si aplica, un
     * subproceso suyo; se guarda el más bajo. Vacío = el área queda sin proceso.
     */
    public function actualizarProceso(Request $request, Area $area): RedirectResponse
    {
        $datos = $request->validate([
            'proceso_id'    => ['nullable', 'integer', Rule::exists('cal_procesos', 'id')->where('nivel', Proceso::PROCESO)],
            'subproceso_id' => ['nullable', 'integer', Rule::exists('cal_procesos', 'id')
                ->where('nivel', Proceso::SUBPROCESO)->where('padre_id', $request->integer('proceso_id'))],
        ], [
            'proceso_id.exists'    => 'Elige un proceso válido del mapa de procesos.',
            'subproceso_id.exists' => 'El subproceso no pertenece al proceso elegido.',
        ]);

        if (empty($datos['proceso_id']) && !empty($datos['subproceso_id'])) {
            return back()->withErrors(['proceso_id' => 'Elige primero el proceso.']);
        }

        $nuevo = $datos['subproceso_id'] ?? $datos['proceso_id'] ?? null;
        $elegido = $nuevo ? Proceso::find($nuevo) : null;
        $actual = $area->cal_proceso_id ? Proceso::find($area->cal_proceso_id) : null;
        // Un proceso inactivo solo se acepta si el área ya lo tenía (no se asignan nuevos inactivos).
        if ($elegido && !$elegido->activo && $elegido->id !== $actual?->id) {
            return back()->withErrors(['proceso_id' => "«{$elegido->nombre}» está inactivo en el mapa de procesos."]);
        }

        $area->update(['cal_proceso_id' => $elegido?->id]);

        Auditoria::registrar('area.proceso', detalle: [
            'area_id' => $area->id, 'anterior' => $actual?->ruta, 'nuevo' => $elegido?->ruta,
        ]);

        return redirect()->route('calidad.areas.index', ['area' => $area->id])
            ->with('success', $elegido ? "Proceso del área: {$elegido->ruta}." : 'El área quedó sin proceso asignado.');
    }

    /** Autocompletado de usuarios para asignar (nombre, correo o cédula). */
    public function buscarUsuarios(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $usuarios = User::query()
            ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('nid', 'like', "{$q}%"))
            ->orderBy('name')->limit(15)->get(['id', 'name', 'email']);

        return response()->json($usuarios);
    }
}
