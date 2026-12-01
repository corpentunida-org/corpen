<?php

namespace App\Http\Controllers\Calidad;

use App\Http\Controllers\Controller;
use App\Http\Requests\Calidad\ActualizarDocumentoRequest;
use App\Http\Requests\Calidad\NuevaVersionRequest;
use App\Http\Requests\Calidad\RegistrarDocumentoRequest;
use App\Jobs\Calidad\ProcesarDocumentoJob;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\Calidad\EstadoDocumento;
use App\Models\Calidad\Etiqueta;
use App\Models\Calidad\Serie;
use App\Models\Calidad\TipoDocumental;
use App\Models\Calidad\Version;
use App\Models\Sgrh\Area;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso as A;
use App\Services\Calidad\CarpetaService;
use App\Services\Calidad\DocumentoService;
use App\Services\Calidad\PdfInspector;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\Permisos\PermisosService;
use App\Services\Calidad\Permisos\ResolvedorPermisos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Módulo Calidad · registro, ficha, edición, versiones, vista previa y descarga de documentos.
 * Toda lectura pasa por DocumentoPolicy (que usa Documento::visiblesPara) y se audita.
 * La ruta física del PDF nunca sale del servidor: vista previa y descarga usan URL firmadas
 * temporales Y vuelven a validar la Policy (una URL compartida no le sirve a otra persona).
 */
class DocumentoController extends Controller
{
    public function __construct(
        private DocumentoService $documentos,
        private ResolvedorPermisos $resolvedor,
        private PermisosService $permisosService,
    ) {
    }

    public function create(Request $request, CarpetaService $carpetas): View
    {
        Gate::authorize('create', Documento::class);

        return view('calidad.documentos.create', $this->datosFormulario($request->user(), $carpetas) + [
            'documento'  => null,
            'carpetaSel' => $request->integer('carpeta') ?: null,
        ]);
    }

    /** Analiza el PDF elegido (antes de enviar el formulario): metadatos sugeridos y duplicados. */
    public function analizarPdf(Request $request, PdfInspector $pdf): JsonResponse
    {
        Gate::authorize('create', Documento::class);
        $maxKb = (int) config('documentos.tamano_maximo_mb', 20) * 1024;
        $request->validate(['archivo' => ['required', 'file', 'mimetypes:application/pdf', "max:$maxKb"]], [
            'archivo.mimetypes' => 'El contenido del archivo no es un PDF.',
            'archivo.max'       => 'El PDF supera el tamaño máximo de ' . config('documentos.tamano_maximo_mb', 20) . ' MB.',
        ]);
        $ruta = $request->file('archivo')->getRealPath();
        if (!$pdf->esPdf($ruta)) {
            return response()->json(['message' => 'El archivo no es un PDF válido.', 'errors' => ['archivo' => ['El archivo no es un PDF válido.']]], 422);
        }
        $info = $pdf->metadatos($ruta);

        return response()->json([
            'titulo'     => $info['titulo'],
            'autor'      => $info['autor'],
            'paginas'    => $info['paginas'],
            'duplicados' => $this->documentos->duplicadosVisibles(hash_file('sha256', $ruta), $request->user())
                ->map(fn ($d) => $this->resumenDuplicado($d))->values(),
        ]);
    }

    public function store(RegistrarDocumentoRequest $request): RedirectResponse
    {
        Gate::authorize('createEnArea', [Documento::class, $request->integer('area_id')]);
        Gate::authorize('registrarEn', Carpeta::findOrFail($request->integer('carpeta_id')));

        $duplicados = $this->documentos->duplicadosVisibles(hash_file('sha256', $request->file('archivo')->getRealPath()), $request->user());
        if ($duplicados->isNotEmpty() && !$request->boolean('confirmar_duplicado')) {
            return back()->withInput()->with('duplicados', $duplicados->map(fn ($d) => $this->resumenDuplicado($d))->all())
                ->withErrors(['archivo' => 'Este mismo PDF ya está registrado (' . $duplicados->pluck('radicado')->implode(', ')
                    . '). Vuelve a seleccionar el archivo y marca la confirmación si de todas formas quieres registrarlo.']);
        }

        $documento = $this->documentos->registrar($request->validated(), $request->file('archivo'), $request->user());

        return redirect()->route('calidad.documentos.show', $documento)
            ->with('success', "Documento registrado con el radicado {$documento->radicado}.");
    }

    public function show(Request $request, Documento $documento): View
    {
        Gate::authorize('view', $documento);
        Auditoria::registrar('documento.ver', documento: $documento);

        $documento->load(['carpeta', 'area', 'tipoDocumental', 'serie.padre', 'estado', 'autor:id,name', 'etiquetas',
            'versiones.autor:id,name', 'historial.usuario:id,name']);
        $vigente = $documento->versiones->first();
        $minutos = (int) config('documentos.url_firmada_minutos', 10);
        $descarga = Gate::allows('download', $documento);   // «ver» no abre el PDF (ni en vista previa)
        $fuente = $this->resolvedor->fuente($documento);

        return view('calidad.documentos.show', [
            'documento' => $documento,
            'vigente'   => $vigente,
            'migas'     => $documento->carpeta ? $documento->carpeta->ancestros()->push($documento->carpeta) : collect(),
            'urlVista'  => $vigente && $descarga ? URL::temporarySignedRoute('calidad.documentos.vista-previa', now()->addMinutes($minutos), [$documento, $vigente]) : null,
            'urls'      => $descarga ? $documento->versiones->mapWithKeys(fn ($v) => [$v->id => URL::temporarySignedRoute(
                'calidad.documentos.descargar', now()->addMinutes($minutos), [$documento, $v])]) : collect(),
            'pagina'    => max(1, $request->integer('pagina', 1)),
            'nivel'     => $this->resolvedor->nivelDocumento($request->user(), $documento),
            'permisosDe' => $fuente instanceof Carpeta ? 'Hereda de ' . $this->resolvedor->ruta($fuente) : 'Permisos propios',
            'puede'     => [
                'descargar' => $descarga,
                'editar'    => Gate::allows('update', $documento),
                'eliminar'  => Gate::allows('delete', $documento),
                'version'   => Gate::allows('newVersion', $documento),
                'permisos'  => Gate::allows('permisos', $documento),
            ],
        ]);
    }

    public function edit(Request $request, Documento $documento, CarpetaService $carpetas): View
    {
        Gate::authorize('update', $documento);
        $documento->load(['etiquetas', 'carpeta']);
        $datos = $this->datosFormulario($request->user(), $carpetas);

        // Su carpeta actual siempre se ofrece (aunque no pueda registrar en ella).
        if (!$datos['carpetas']->contains('id', $documento->carpeta_id) && $documento->carpeta) {
            $datos['carpetas'] = $datos['carpetas']->push($documento->carpeta)->values();
            $datos['resumenes'][$documento->carpeta_id] = $this->permisosService->resumen($documento->carpeta);
        }

        // Si la serie o el estado actuales se desactivaron en el catálogo, se siguen ofreciendo.
        if ($documento->serie_id && !$datos['series']->contains('id', $documento->serie_id)) {
            $datos['series']->push(Serie::with('padre')->find($documento->serie_id));
        }
        if (!$datos['estados']->contains('id', $documento->estado_id)) {
            $datos['estados']->push(EstadoDocumento::find($documento->estado_id));
        }
        $datos['series'] = $datos['series']->filter()->values();
        $datos['estados'] = $datos['estados']->filter()->values();

        return view('calidad.documentos.edit', $datos + [
            'documento'  => $documento,
            'carpetaSel' => $documento->carpeta_id,
        ]);
    }

    public function update(ActualizarDocumentoRequest $request, Documento $documento): RedirectResponse
    {
        Gate::authorize('update', $documento);
        $cambios = $this->documentos->actualizar($documento, $request->validated(), $request->user());

        return redirect()->route('calidad.documentos.show', $documento)
            ->with('success', $cambios ? 'Metadatos actualizados (' . count($cambios) . ' campo(s)).' : 'No hubo cambios.');
    }

    public function nuevaVersion(NuevaVersionRequest $request, Documento $documento): RedirectResponse
    {
        Gate::authorize('newVersion', $documento);
        $version = $this->documentos->nuevaVersion($documento, $request->file('archivo'), $request->user(), $request->input('nota'));

        return redirect()->route('calidad.documentos.show', $documento)
            ->with('success', "Versión {$version->version} cargada. El radicado {$documento->radicado} se conserva.");
    }

    /** Vuelve a programar la indexación de la versión vigente (tras un error o para forzar). */
    public function reindexar(Documento $documento): RedirectResponse
    {
        Gate::authorize('update', $documento);
        $vigente = $documento->versionVigente()->first();
        abort_unless($vigente, 404);

        Documento::whereKey($documento->id)->update(['estado_indexacion' => Documento::INDEX_PENDIENTE, 'error_indexacion' => null]);
        Auditoria::registrar('documento.reindexar', documento: $documento, detalle: ['version' => $vigente->version]);
        ProcesarDocumentoJob::dispatch($vigente->id);

        return redirect()->route('calidad.documentos.show', $documento)
            ->with('success', 'Indexación programada. El estado se actualiza en unos momentos.');
    }

    public function destroy(Request $request, Documento $documento): RedirectResponse
    {
        Gate::authorize('delete', $documento);
        $carpeta = $documento->carpeta;
        $this->documentos->eliminar($documento, $request->user());

        return redirect()->route('calidad.carpetas.explorar', $carpeta)
            ->with('success', "Documento {$documento->radicado} eliminado.");
    }

    /** PDF en línea (iframe de la ficha). Ruta firmada + Policy. */
    public function vistaPrevia(Documento $documento, Version $version): StreamedResponse
    {
        return $this->entregar($documento, $version, 'inline', 'documento.vista_previa');
    }

    /** Descarga del PDF. Ruta firmada + Policy. */
    public function descargar(Documento $documento, Version $version): StreamedResponse
    {
        return $this->entregar($documento, $version, 'attachment', 'documento.descargar');
    }

    /** Autocompletado de palabras clave: solo las usadas en documentos visibles para el usuario. */
    public function etiquetas(Request $request): JsonResponse
    {
        $q = Etiqueta::normalizar((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $nombres = Etiqueta::where('nombre', 'like', "%{$q}%")
            ->whereHas('documentos', fn ($d) => $d->visiblesPara($request->user()))
            ->orderBy('nombre')->limit(15)->pluck('nombre');

        return response()->json($nombres);
    }

    /** Autocompletado de usuarios (panel de permisos y «Ver acceso efectivo»). */
    public function buscarUsuarios(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(User::query()
            ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
            ->orderBy('name')->limit(15)->get(['id', 'name', 'email']));
    }

    // ── Internos ──────────────────────────────────────────────────────────────

    private function entregar(Documento $documento, Version $version, string $disposicion, string $accion): StreamedResponse
    {
        Gate::authorize('download', $documento);
        abort_unless((int) $version->documento_id === (int) $documento->id, 404);

        $disco = Storage::disk($version->disco);
        abort_unless($disco->exists($version->ruta), 404, 'El archivo del documento no está disponible.');

        Auditoria::registrar($accion, documento: $documento, detalle: ['version' => $version->version]);

        $nombre = $documento->radicado . ' - ' . $version->nombre_original;

        return $disco->response($version->ruta, $nombre, [
            'Content-Type'           => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ], $disposicion);
    }

    private function resumenDuplicado(Documento $d): array
    {
        return [
            'radicado' => $d->radicado,
            'titulo'   => $d->titulo,
            'carpeta'  => $d->carpeta?->nombre ?? 'Raíz',
            'url'      => route('calidad.documentos.show', $d),
        ];
    }

    private function datosFormulario(User $user, CarpetaService $carpetas): array
    {
        $areasActivas = Area::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'codigo']);

        return [
            // Áreas a nombre de las que puede registrar: donde es editor/responsable (todas si es administrador).
            'areasPropias' => A::esAdministrador($user)
                ? $areasActivas
                : $areasActivas->whereIn('id', A::areasDondeEscribe($user))->values(),
            'areas'        => $areasActivas,
            'tipos'        => TipoDocumental::activos()->get(),
            'series'       => Serie::activas()->with('padre')->get(),
            'estados'      => EstadoDocumento::activos()->get(),
            // Solo carpetas donde puede registrar («editar»); el documento heredará sus permisos.
            'carpetas'     => $listaCarpetas = $carpetas->listaJerarquica($user, Nivel::EDITAR),
            'resumenes'    => $listaCarpetas->mapWithKeys(fn ($c) => [$c->id => $this->permisosService->resumen($c)])->all(),
            'maxMb'        => (int) config('documentos.tamano_maximo_mb', 20),
            'minEtiquetas' => (int) config('documentos.minimo_etiquetas', 2),
        ];
    }
}
