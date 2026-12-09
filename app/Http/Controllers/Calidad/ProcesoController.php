<?php

namespace App\Http\Controllers\Calidad;

use App\Http\Controllers\Controller;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Proceso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Módulo Calidad · mapa de procesos (tipo de proceso → proceso → subproceso), en la pantalla de
 * Usuarios por área. Permiso: calidad.areas.gestionar (rutas calidad.areas.procesos.*).
 * Solo se elimina lo que no tiene elementos debajo; lo demás se desactiva.
 */
class ProcesoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'padre_id' => ['nullable', 'integer', Rule::exists('cal_procesos', 'id')->where(fn ($q) => $q->where('nivel', '<', Proceso::SUBPROCESO))],
            'nombre'   => ['required', 'string', 'max:150'],
        ], $this->mensajes());

        $padre = isset($datos['padre_id']) ? Proceso::find($datos['padre_id']) : null;
        $nivel = $padre ? $padre->nivel + 1 : Proceso::TIPO;
        $nombre = $this->normalizar($datos['nombre']);
        $this->validarUnico($nombre, $padre?->id);

        $proceso = Proceso::create([
            'padre_id' => $padre?->id,
            'nivel'    => $nivel,
            'nombre'   => $nombre,
            'orden'    => (int) Proceso::where('padre_id', $padre?->id)->max('orden') + 10,
        ]);

        Auditoria::registrar('proceso.crear', detalle: [
            'id' => $proceso->id, 'nivel' => $proceso->nombre_nivel, 'nombre' => $nombre, 'padre' => $padre?->nombre,
        ]);

        return $this->volver($request, ucfirst($proceso->nombre_nivel) . " «{$nombre}» agregado.");
    }

    public function update(Request $request, Proceso $proceso): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'activo' => ['nullable', 'boolean'],
        ], $this->mensajes());

        $nombre = $this->normalizar($datos['nombre']);
        $this->validarUnico($nombre, $proceso->padre_id, $proceso->id);

        $antes = $proceso->only(['nombre', 'activo']);
        $proceso->update(['nombre' => $nombre, 'activo' => $request->boolean('activo')]);

        Auditoria::registrar('proceso.editar', detalle: [
            'id' => $proceso->id, 'nivel' => $proceso->nombre_nivel, 'antes' => $antes, 'despues' => $proceso->only(['nombre', 'activo']),
        ]);

        return $this->volver($request, "«{$nombre}» actualizado.");
    }

    public function destroy(Request $request, Proceso $proceso): RedirectResponse
    {
        if ($proceso->hijos()->exists()) {
            throw ValidationException::withMessages([
                'proceso' => "«{$proceso->nombre}» tiene elementos debajo: elimínalos primero o desactívalo.",
            ]);
        }
        if ($n = $proceso->areas()->count()) {
            throw ValidationException::withMessages([
                'proceso' => "«{$proceso->nombre}» está asignado a {$n} área(s): cámbiales el proceso primero o desactívalo.",
            ]);
        }

        $proceso->delete();
        Auditoria::registrar('proceso.eliminar', detalle: [
            'id' => $proceso->id, 'nivel' => $proceso->nombre_nivel, 'nombre' => $proceso->nombre,
        ]);

        return $this->volver($request, "«{$proceso->nombre}» eliminado.");
    }

    /** Espacios de más fuera; se guarda en mayúsculas como el resto del mapa. */
    private function normalizar(string $nombre): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', ' ', trim($nombre)), 'UTF-8');
    }

    private function validarUnico(string $nombre, ?int $padreId, ?int $ignorar = null): void
    {
        $existe = Proceso::where('padre_id', $padreId)
            ->whereRaw('UPPER(nombre) = ?', [$nombre])
            ->when($ignorar, fn ($q) => $q->whereKeyNot($ignorar))
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages(['nombre' => 'Ya existe un elemento con ese nombre en el mismo nivel.']);
        }
    }

    private function mensajes(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre.',
            'nombre.max'      => 'El nombre admite máximo 150 caracteres.',
            'padre_id.exists' => 'El elemento superior no existe o ya es un subproceso (no se admite un cuarto nivel).',
        ];
    }

    private function volver(Request $request, string $mensaje): RedirectResponse
    {
        return redirect()->route('calidad.areas.index', array_filter(['area' => $request->input('area')]))
            ->withFragment('mapa-procesos')
            ->with('success', $mensaje);
    }
}
