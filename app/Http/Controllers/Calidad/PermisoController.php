<?php

namespace App\Http\Controllers\Calidad;

use App\Http\Controllers\Controller;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Permiso;
use App\Models\Sgrh\Area;
use App\Models\User;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\Permisos\PermisosService;
use App\Services\Calidad\Permisos\ResolvedorPermisos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Módulo Calidad · panel «Permisos» de una carpeta o documento: quién tiene acceso (heredado o
 * propio), agregar/cambiar/quitar, dejar de heredar / restaurar herencia y «Ver acceso efectivo»
 * de un usuario con su explicación. Todo exige «administrar» sobre el elemento.
 */
class PermisoController extends Controller
{
    public function __construct(private PermisosService $permisos, private ResolvedorPermisos $resolvedor)
    {
    }

    public function index(Request $request, string $tipo, int $id): View
    {
        $elemento = $this->elemento($tipo, $id);
        $fuente = $this->resolvedor->fuente($elemento);

        $efectivo = null;
        if ($request->filled('usuario_id')) {
            $usuario = User::findOrFail($request->integer('usuario_id'));
            $efectivo = ['usuario' => $usuario] + $this->resolvedor->explicar($usuario, $elemento);
        }

        return view('calidad.permisos.index', [
            'tipo'       => $tipo,
            'elemento'   => $elemento,
            'nombre'     => $elemento instanceof Carpeta ? $this->resolvedor->ruta($elemento) : "{$elemento->radicado} · {$elemento->titulo}",
            'volver'     => $elemento instanceof Carpeta ? route('calidad.carpetas.explorar', $elemento) : route('calidad.documentos.show', $elemento),
            'fuente'     => $fuente,
            'rutaFuente' => $fuente instanceof Carpeta ? $this->resolvedor->ruta($fuente) : null,
            'heredados'  => $elemento->hereda_permisos,
            'esRaiz'     => $elemento instanceof Carpeta && !$elemento->parent_id,
            'permisos'   => $this->permisos->vigentes($elemento),
            'niveles'    => Nivel::NOMBRES,
            'ayudas'     => Nivel::DESCRIPCIONES,
            'areas'      => Area::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'codigo']),
            'efectivo'   => $efectivo,
        ]);
    }

    public function store(Request $request, string $tipo, int $id): RedirectResponse
    {
        $elemento = $this->elemento($tipo, $id);
        $datos = $request->validate([
            'sujeto_type' => ['required', Rule::in(array_keys(Permiso::SUJETOS))],
            'sujeto_id'   => ['required_unless:sujeto_type,' . Permiso::TODOS, 'nullable', 'integer'],
            'nivel'       => ['required', 'integer', Rule::in(array_keys(Nivel::NOMBRES))],
        ], [
            'sujeto_type.required'      => 'Elige si das acceso a un área, a un usuario o a todos.',
            'sujeto_id.required_unless' => 'Elige el área o el usuario.',
            'nivel.required'            => 'Elige el nivel de permiso.',
            'nivel.in'                  => 'El nivel de permiso no es válido.',
        ]);

        $permiso = $this->permisos->asignar($elemento, $datos['sujeto_type'], $datos['sujeto_id'] ?? null, (int) $datos['nivel'], $request->user());
        $permiso->load(['area:id,nombre,codigo', 'usuario:id,name']);

        return back()->with('success', "{$permiso->sujeto_nombre}: {$permiso->nivel_nombre}.");
    }

    public function destroy(Request $request, string $tipo, int $id, Permiso $permiso): RedirectResponse
    {
        $elemento = $this->elemento($tipo, $id);
        $this->permisos->quitar($elemento, $permiso, $request->user());

        return back()->with('success', 'Acceso quitado.');
    }

    public function romper(Request $request, string $tipo, int $id): RedirectResponse
    {
        $elemento = $this->elemento($tipo, $id);
        $this->permisos->romperHerencia($elemento, $request->user());

        return back()->with('success', 'Ahora tiene permisos propios (se copiaron los que heredaba). Ya puedes modificarlos.');
    }

    public function restaurar(Request $request, string $tipo, int $id): RedirectResponse
    {
        $elemento = $this->elemento($tipo, $id);
        $this->permisos->restaurarHerencia($elemento, $request->user());

        return back()->with('success', 'Herencia restaurada: vuelve a tomar los permisos de su carpeta.');
    }

    private function elemento(string $tipo, int $id): Carpeta|Documento
    {
        $elemento = $tipo === Permiso::CARPETA ? Carpeta::findOrFail($id) : Documento::findOrFail($id);
        Gate::authorize('permisos', $elemento);

        return $elemento;
    }
}
