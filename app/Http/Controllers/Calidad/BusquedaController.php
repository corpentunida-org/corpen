<?php

namespace App\Http\Controllers\Calidad;

use App\Exports\Calidad\ResultadosBusquedaExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Calidad\BuscarDocumentosRequest;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Documento;
use App\Models\Calidad\EstadoDocumento;
use App\Models\Calidad\Serie;
use App\Models\Calidad\TipoDocumental;
use App\Models\Sgrh\Area;
use App\Models\User;
use App\Services\Calidad\Busqueda\BuscadorDocumentos;
use App\Services\Calidad\Busqueda\CriteriosBusqueda;
use App\Services\Calidad\CarpetaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Búsqueda rápida y avanzada, autocompletado y exportación a Excel (todo filtrado por visibilidad). */
class BusquedaController extends Controller
{
    public const POR_PAGINA = 15;
    public const MAX_EXPORTAR = 5000;

    public function __construct(private BuscadorDocumentos $buscador)
    {
    }

    public function index(BuscarDocumentosRequest $request, CarpetaService $carpetas): View|RedirectResponse
    {
        $criterios = $request->criterios();
        $user = $request->user();

        // Radicado exacto (y visible): directo a la ficha.
        if ($criterios->texto !== '' && !$criterios->tieneFiltros() && ($doc = $this->buscador->porRadicado($criterios->texto, $user))) {
            Auditoria::registrar('busqueda', detalle: $criterios->paraAuditoria() + ['directo' => $doc->radicado]);

            return redirect()->route('calidad.documentos.show', $doc);
        }

        $resultados = null;
        if ($criterios->tieneAlgo()) {
            $resultados = $this->buscador->buscar($criterios, $user, self::POR_PAGINA, $request->integer('page', 1))->withQueryString();
            if ($resultados->currentPage() === 1) {
                Auditoria::registrar('busqueda', detalle: $criterios->paraAuditoria() + ['total' => $resultados->total()]);
            }
        }

        return view('calidad.busqueda.index', [
            'criterios'  => $criterios,
            'resultados' => $resultados,
            'areas'      => Area::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'codigo']),
            'tipos'      => TipoDocumental::activos()->get(),
            'series'     => Serie::activas()->with('padre')->get(),
            'estados'    => EstadoDocumento::activos()->get(),
            // Solo carpetas que puede recorrer (no se revelan nombres de carpetas ajenas).
            'carpetas'   => ($nav = $carpetas->idsNavegables($user)) === null ? $carpetas->listaJerarquica() : $carpetas->listaJerarquica()->whereIn('id', $nav)->values(),
            'ordenes'    => CriteriosBusqueda::ORDENES,
            // Solo personas que subieron documentos que este usuario puede ver.
            'autores'    => User::whereIn('id', Documento::visiblesPara($user)->select('subido_por')->distinct())
                ->orderBy('name')->get(['id', 'name']),
            'diasAlerta' => (int) config('documentos.alerta_vencimiento_dias', 30),
        ]);
    }

    public function sugerencias(Request $request): JsonResponse
    {
        return response()->json($this->buscador->sugerencias((string) $request->query('q', ''), $request->user()));
    }

    public function exportar(BuscarDocumentosRequest $request): BinaryFileResponse|RedirectResponse
    {
        $criterios = $request->criterios();
        if (!$criterios->tieneAlgo()) {
            return back()->with('error', 'Busca o filtra antes de exportar.');
        }

        $documentos = $this->buscador->exportar($criterios, $request->user(), self::MAX_EXPORTAR);
        Auditoria::registrar('busqueda.exportar', detalle: $criterios->paraAuditoria() + ['total' => $documentos->count()]);

        return Excel::download(new ResultadosBusquedaExport($documentos), 'documentos_' . now()->format('Y_m_d_His') . '.xlsx');
    }
}
