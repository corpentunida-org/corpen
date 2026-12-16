<?php

namespace App\Http\Controllers\Sgrh;

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Controller;
use App\Models\Sgrh\PermisoTipo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Catálogo de tipos de permiso laboral (permiso sgrh.permiso.tipo.gestionar). */
class PermisoTipoController extends Controller
{
    public function index()
    {
        $tipos = PermisoTipo::withCount('solicitudes')->orderByDesc('activo')->orderBy('orden')->orderBy('nombre')->get();

        return view('sgrh.permiso.tipo.index', compact('tipos'));
    }

    public function store(Request $request)
    {
        $tipo = PermisoTipo::create($this->validar($request));
        $this->auditoria("Tipo de permiso laboral #{$tipo->id} creado: {$tipo->nombre}");

        return back()->with('success', 'Tipo de permiso creado.');
    }

    public function update(Request $request, PermisoTipo $tipo)
    {
        $tipo->update($this->validar($request, $tipo));
        $this->auditoria("Tipo de permiso laboral #{$tipo->id} editado: {$tipo->nombre}" . ($tipo->activo ? '' : ' (inactivo)'));

        return back()->with('success', 'Tipo de permiso actualizado.');
    }

    /** Solo se elimina si nunca se usó; si tiene solicitudes se desactiva para no perder el histórico. */
    public function destroy(PermisoTipo $tipo)
    {
        if ($tipo->solicitudes()->exists()) {
            $tipo->update(['activo' => false]);
            $this->auditoria("Tipo de permiso laboral #{$tipo->id} desactivado (tiene solicitudes): {$tipo->nombre}");

            return back()->with('success', 'El tipo ya tiene solicitudes registradas: se desactivó en vez de eliminarlo.');
        }
        $tipo->delete();
        $this->auditoria("Tipo de permiso laboral #{$tipo->id} eliminado: {$tipo->nombre}");

        return back()->with('success', 'Tipo de permiso eliminado.');
    }

    private function validar(Request $request, ?PermisoTipo $tipo = null): array
    {
        $request->merge(['nombre' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('nombre')))]);
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('sgrh_permiso_tipos', 'nombre')->ignore($tipo?->id)],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        return $datos + [
            'orden' => (int) ($datos['orden'] ?? 0),
            'requiere_soporte' => $request->boolean('requiere_soporte'),
            'remunerado_sugerido' => $request->boolean('remunerado_sugerido'),
            'activo' => $request->boolean('activo'),
        ];
    }

    private function auditoria(string $accion): void
    {
        app(AuditoriaController::class)->create($accion, 'SGRH');
    }
}
