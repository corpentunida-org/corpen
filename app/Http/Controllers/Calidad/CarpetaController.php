<?php

namespace App\Http\Controllers\Calidad;

use App\Http\Controllers\Controller;
use App\Http\Requests\Calidad\GuardarCarpetaRequest;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\Sgrh\Area;
use App\Services\Calidad\CarpetaService;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\Permisos\PermisosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Módulo Calidad · explorador de carpetas (árbol lateral, breadcrumbs, contenido en lista o
 * cuadrícula) y gestión de carpetas. Cada usuario recorre solo las carpetas que puede ver (o que
 * llevan a algo que puede ver) y solo ve los documentos de Documento::visiblesPara(). Qué puede
 * hacer en cada carpeta lo decide CarpetaPolicy con su nivel efectivo.
 */
class CarpetaController extends Controller
{
    public function __construct(private CarpetaService $carpetas, private PermisosService $permisos)
    {
    }

    public function explorar(Request $request, ?Carpeta $carpeta = null): View
    {
        $user = Auth::user();
        $esAdmin = \App\Services\Calidad\CalidadAcceso::esAdministrador($user);

        // Carpetas que puede recorrer; con «ocultar vacías», solo las que llevan a documentos visibles.
        $soloIds = $this->carpetas->idsNavegables($user);
        if (config('documentos.ocultar_carpetas_vacias') && !$esAdmin) {
            $soloIds = array_values(array_intersect($soloIds ?? [], $this->carpetas->idsConDocumentosVisibles($user)));
        }
        if ($carpeta && $soloIds !== null && !in_array($carpeta->id, $soloIds, true)) {
            abort(403, 'No tienes acceso a esta carpeta.');
        }

        $subcarpetas = Carpeta::query()
            ->when($carpeta, fn ($q) => $q->where('parent_id', $carpeta->id), fn ($q) => $q->whereNull('parent_id'))
            ->when($soloIds !== null, fn ($q) => $q->whereIn('id', $soloIds ?: [0]))
            ->orderBy('nombre')->get();

        // Documentos visibles por subcarpeta (solo los que están directamente en ella).
        $conteos = Documento::visiblesPara($user)->whereIn('carpeta_id', $subcarpetas->pluck('id'))
            ->selectRaw('carpeta_id, count(*) total')->groupBy('carpeta_id')->pluck('total', 'carpeta_id');

        $documentos = Documento::visiblesPara($user)
            ->when($carpeta, fn ($q) => $q->where('carpeta_id', $carpeta->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->with(['tipoDocumental:id,nombre,codigo', 'estado:id,nombre,color', 'area:id,nombre,codigo'])
            ->orderBy('titulo')->paginate(50)->withQueryString();

        $administrables = $subcarpetas->filter(fn ($s) => Gate::allows('update', $s))->pluck('id')->all();
        $puedeCrear = $carpeta ? Gate::allows('crearEn', $carpeta) : Gate::allows('crearRaiz', Carpeta::class);

        return view('calidad.explorador.index', [
            'carpeta'        => $carpeta,
            'migas'          => $carpeta ? $carpeta->ancestros()->push($carpeta) : collect(),
            'arbol'          => $this->carpetas->arbol($soloIds),
            'abiertas'       => $carpeta ? array_map('intval', array_filter(explode('/', $carpeta->path))) : [],
            'subcarpetas'    => $subcarpetas,
            'conteos'        => $conteos,
            'documentos'     => $documentos,
            'vista'          => $request->query('vista') === 'cuadricula' ? 'cuadricula' : 'lista',
            'administrables' => $administrables,
            'puedeCrear'     => $puedeCrear,
            'puedeGestionar' => $puedeCrear || $administrables,   // incluye los modales
            'puedeSubir'     => Gate::allows('create', Documento::class) && (!$carpeta || Gate::allows('registrarEn', $carpeta)),
            'puedePermisos'  => $carpeta && Gate::allows('permisos', $carpeta),
            'areasRaiz'      => !$carpeta && $puedeCrear ? Area::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'codigo']) : collect(),
            'destinos'       => $administrables ? $this->carpetas->listaJerarquica($user, Nivel::ADMINISTRAR) : collect(),
            'moverARaiz'     => Gate::allows('crearRaiz', Carpeta::class),
        ]);
    }

    public function store(GuardarCarpetaRequest $request): RedirectResponse
    {
        $padre = $request->filled('parent_id') ? Carpeta::findOrFail($request->integer('parent_id')) : null;
        $padre ? Gate::authorize('crearEn', $padre) : Gate::authorize('crearRaiz', Carpeta::class);
        $area = $padre ? null : Area::find($request->integer('area_id'));

        $nueva = $this->carpetas->crear((string) $request->input('nombre'), $padre, $request->user(), $area);

        return redirect()->route('calidad.carpetas.explorar', $padre)
            ->with('success', "Carpeta «{$nueva->nombre}» creada" . ($padre ? ' (hereda los permisos de la carpeta).' : '.'));
    }

    public function update(GuardarCarpetaRequest $request, Carpeta $carpeta): RedirectResponse
    {
        Gate::authorize('update', $carpeta);
        $this->carpetas->renombrar($carpeta, (string) $request->input('nombre'), $request->user());

        return redirect()->route('calidad.carpetas.explorar', $carpeta->padre)
            ->with('success', "Carpeta renombrada a «{$carpeta->nombre}».");
    }

    public function mover(Request $request, Carpeta $carpeta): RedirectResponse
    {
        $destino = $this->destino($request);
        Gate::authorize('move', [$carpeta, $destino]);

        $carpeta = $this->carpetas->mover($carpeta, $destino, $request->user(), $request->boolean('confirmar_permisos'));

        return redirect()->route('calidad.carpetas.explorar', $destino)
            ->with('success', "«{$carpeta->nombre}» se movió a " . ($destino ? "«{$destino->nombre}»" : 'la raíz') . '.');
    }

    /** Qué cambia en los permisos si se mueve (para la confirmación de la ventana «Mover»). */
    public function impactoMover(Request $request, Carpeta $carpeta): JsonResponse
    {
        Gate::authorize('update', $carpeta);

        return response()->json($this->permisos->impactoMovimiento($carpeta, $this->destino($request)));
    }

    public function destroy(Request $request, Carpeta $carpeta): RedirectResponse
    {
        Gate::authorize('delete', $carpeta);
        $padre = $carpeta->padre;

        $contenido = $this->carpetas->eliminar($carpeta, $request->user(), $request->boolean('confirmar'));

        return redirect()->route('calidad.carpetas.explorar', $padre)->with('success', sprintf(
            'Carpeta «%s» eliminada%s.', $carpeta->nombre,
            $contenido['subcarpetas'] || $contenido['documentos']
                ? " junto con {$contenido['subcarpetas']} subcarpeta(s) y {$contenido['documentos']} documento(s)" : '',
        ));
    }

    /** Contenido de la carpeta (para el aviso de confirmación antes de eliminar). */
    public function contenido(Carpeta $carpeta): JsonResponse
    {
        Gate::authorize('delete', $carpeta);

        return response()->json($this->carpetas->contenido($carpeta));
    }

    private function destino(Request $request): ?Carpeta
    {
        $datos = $request->validate([
            'destino_id' => ['nullable', 'integer', Rule::exists('cal_carpetas', 'id')->whereNull('deleted_at')],
        ], ['destino_id.exists' => 'La carpeta de destino no existe o fue eliminada.']);

        return isset($datos['destino_id']) ? Carpeta::findOrFail($datos['destino_id']) : null;
    }
}
