<?php

namespace App\Services\Calidad;

use App\Events\Calidad\DocumentoRegistrado;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\Calidad\EstadoDocumento;
use App\Models\Calidad\Etiqueta;
use App\Models\Calidad\HistorialCambio;
use App\Models\Calidad\Serie;
use App\Models\Calidad\TipoDocumental;
use App\Models\Calidad\Version;
use App\Models\Sgrh\Area;
use App\Models\User;
use App\Services\Calidad\Permisos\PermisosService;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Módulo Calidad · registro, versiones y edición de documentos.
 *
 *  - El PDF se guarda en el disco configurado (config/documentos.php) con nombre físico UUID:
 *    {carpeta_base}/{CODIGO_AREA}/{año}/{uuid}.pdf. El nombre original solo queda en la BD.
 *  - Radicado, documento, versión y etiquetas se crean en UNA transacción; si algo
 *    falla, se borra el archivo subido.
 *  - Después del commit se dispara DocumentoRegistrado (la indexación lo escucha).
 *  - Editar metadatos deja historial campo por campo. Los permisos NO se editan aquí: el documento
 *    hereda los de su carpeta (ver Permisos\PermisosService); cambiarlo de carpeta exige confirmar
 *    el impacto en sus permisos si con eso cambia la carpeta de la que hereda.
 *  - El área propietaria y el tipo documental no se editan: forman parte del radicado.
 */
class DocumentoService
{
    /** Campos simples del formulario que se guardan tal cual en cal_documentos. */
    public const CAMPOS = [
        'titulo', 'asunto', 'descripcion', 'carpeta_id', 'serie_id', 'estado_id', 'fecha_documento',
        'emisor', 'destinatario', 'tercero', 'referencia_externa', 'fecha_vencimiento',
        'retencion_anios', 'observaciones',
    ];

    public function __construct(private RadicadoService $radicados, private PdfInspector $pdf, private PermisosService $permisos)
    {
    }

    public function registrar(array $datos, UploadedFile $archivo, User $user): Documento
    {
        $area = Area::findOrFail($datos['area_id']);
        $info = $this->pdf->metadatos($archivo->getRealPath());
        $fisico = $this->guardarArchivo($archivo, $area);

        try {
            $this->asegurarEtiquetas($datos);

            // 3 intentos: si MySQL elige esta carga como víctima de un deadlock, se repite completa
            // (el archivo ya está guardado y las etiquetas ya existen).
            $documento = DB::transaction(function () use ($datos, $archivo, $user, $area, $info, $fisico) {
                $documento = Documento::create(array_merge(
                    $this->soloCampos($datos),
                    [
                        'radicado'           => $this->radicados->siguiente($area->id, (int) $datos['tipo_documental_id']),
                        'area_id'            => $area->id,
                        'tipo_documental_id' => (int) $datos['tipo_documental_id'],
                        'version_actual'     => 1,
                        'estado_indexacion'  => Documento::INDEX_PENDIENTE,
                        'subido_por'         => $user->id,
                    ],
                ));

                $this->crearVersion($documento, 1, $archivo, $fisico, $info, $user);
                $this->sincronizarRelaciones($documento, $datos);
                $this->actualizarTextoBusqueda($documento);

                Auditoria::registrar('documento.registrar', documento: $documento, detalle: [
                    'radicado' => $documento->radicado, 'carpeta_id' => $documento->carpeta_id,
                ], userId: $user->id);

                return $documento;
            }, 3);
        } catch (Throwable $e) {
            Storage::disk($fisico['disco'])->delete($fisico['ruta']);
            throw $e;
        }

        event(new DocumentoRegistrado($documento, $documento->versionVigente()->first()));

        return $documento;
    }

    /** Nueva versión del PDF: mismo radicado, version_actual + 1, vuelve a indexarse. */
    public function nuevaVersion(Documento $documento, UploadedFile $archivo, User $user, ?string $nota = null): Version
    {
        $info = $this->pdf->metadatos($archivo->getRealPath());
        $fisico = $this->guardarArchivo($archivo, $documento->area);

        try {
            $version = DB::transaction(function () use ($documento, $archivo, $user, $info, $fisico, $nota) {
                $doc = Documento::whereKey($documento->id)->lockForUpdate()->firstOrFail();
                $numero = $doc->version_actual + 1;

                $version = $this->crearVersion($doc, $numero, $archivo, $fisico, $info, $user);
                $doc->update([
                    'version_actual'    => $numero,
                    'estado_indexacion' => Documento::INDEX_PENDIENTE,
                    'error_indexacion'  => null,
                ]);
                HistorialCambio::create([
                    'documento_id' => $doc->id, 'user_id' => $user->id, 'campo' => 'version',
                    'valor_anterior' => (string) ($numero - 1), 'valor_nuevo' => $numero . ($nota ? " · {$nota}" : ''),
                ]);
                Auditoria::registrar('documento.nueva_version', documento: $doc, detalle: ['version' => $numero, 'nota' => $nota], userId: $user->id);

                return $version;
            });
        } catch (Throwable $e) {
            Storage::disk($fisico['disco'])->delete($fisico['ruta']);
            throw $e;
        }

        $documento->refresh();
        event(new DocumentoRegistrado($documento, $version, true));

        return $version;
    }

    /** Edita los metadatos y deja historial de cada campo que cambió. Devuelve los campos cambiados. */
    public function actualizar(Documento $documento, array $datos, User $user): array
    {
        // Cambiar de carpeta puede cambiar la carpeta de la que hereda permisos: se confirma viendo el impacto.
        $carpetaNueva = isset($datos['carpeta_id']) ? (int) $datos['carpeta_id'] : (int) $documento->carpeta_id;
        $impacto = null;
        if ($carpetaNueva !== (int) $documento->carpeta_id) {
            $impacto = $this->permisos->impactoMovimiento($documento, Carpeta::findOrFail($carpetaNueva));
            if ($impacto['cambia'] && empty($datos['confirmar_permisos'])) {
                throw ValidationException::withMessages(['carpeta_id' => 'Al cambiar de carpeta cambian sus permisos. ' . $impacto['texto']
                    . ' Marca «Confirmo el cambio de permisos» para continuar.']);
            }
        }

        $this->asegurarEtiquetas($datos);

        return DB::transaction(function () use ($documento, $datos, $user, $impacto) {
            $antes = $this->fotografia($documento);
            $carpetaAntes = (int) $documento->carpeta_id;

            $documento->update($this->soloCampos($datos));
            $this->sincronizarRelaciones($documento, $datos);
            $documento->refresh();
            $despues = $this->fotografia($documento);

            $cambios = [];
            foreach ($despues as $campo => $valor) {
                if (($antes[$campo] ?? null) !== $valor) {
                    $cambios[] = $campo;
                    HistorialCambio::create([
                        'documento_id' => $documento->id, 'user_id' => $user->id, 'campo' => $campo,
                        'valor_anterior' => $antes[$campo] ?? null, 'valor_nuevo' => $valor,
                    ]);
                }
            }

            if ($cambios) {
                $this->actualizarTextoBusqueda($documento);
                Auditoria::registrar('documento.editar', documento: $documento, detalle: ['campos' => $cambios], userId: $user->id);
            }
            if ((int) $documento->carpeta_id !== $carpetaAntes) {
                Auditoria::registrar('documento.mover', documento: $documento, detalle: [
                    'desde' => $antes['carpeta_id'], 'hacia' => $despues['carpeta_id'],
                    'permisos' => $impacto && $impacto['cambia'] ? ['desde' => $impacto['desde'], 'hacia' => $impacto['hacia'],
                        'ganan' => $impacto['ganan'], 'pierden' => $impacto['pierden'], 'cambian' => $impacto['cambian']] : 'sin cambios',
                ], userId: $user->id);
            }

            return $cambios;
        });
    }

    public function eliminar(Documento $documento, User $user): void
    {
        $documento->delete();
        Auditoria::registrar('documento.eliminar', documento: $documento, detalle: ['radicado' => $documento->radicado], userId: $user->id);
    }

    /** Documentos visibles para el usuario que ya contienen este mismo archivo (mismo SHA-256). */
    public function duplicadosVisibles(string $hash, User $user): Collection
    {
        $ids = Version::where('hash_sha256', $hash)->pluck('documento_id')->unique();

        return Documento::visiblesPara($user)->whereIn('id', $ids)->with('carpeta:id,nombre')
            ->get(['id', 'radicado', 'titulo', 'carpeta_id']);
    }

    /** Texto auxiliar de búsqueda por metadatos (minúsculas y sin tildes). */
    public function actualizarTextoBusqueda(Documento $documento): void
    {
        $documento->loadMissing(['tipoDocumental', 'area', 'etiquetas']);

        $texto = collect([
            $documento->radicado, $documento->titulo, $documento->asunto, $documento->descripcion,
            $documento->etiquetas->pluck('nombre')->implode(' '), $documento->emisor, $documento->destinatario,
            $documento->tercero, $documento->referencia_externa, $documento->tipoDocumental?->nombre,
            $documento->area?->nombre, $documento->area?->codigo,
        ])->filter()->implode(' ');

        $documento->forceFill(['texto_busqueda' => self::normalizar($texto)])->saveQuietly();
    }

    public static function normalizar(?string $texto): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower(Str::ascii((string) $texto))));
    }

    // ── Internos ──────────────────────────────────────────────────────────────

    /** Guarda el PDF con nombre UUID. Devuelve ['disco', 'ruta']. */
    private function guardarArchivo(UploadedFile $archivo, Area $area): array
    {
        $disco = config('documentos.disco');
        $dir = trim(config('documentos.carpeta_base'), '/') . '/' . strtoupper($area->codigo ?: 'SIN') . '/' . now()->year;
        $ruta = Storage::disk($disco)->putFileAs($dir, $archivo, Str::uuid() . '.pdf');
        if (!$ruta) {
            throw new \RuntimeException('No se pudo guardar el archivo. Intenta de nuevo.');
        }

        return ['disco' => $disco, 'ruta' => $ruta];
    }

    private function crearVersion(Documento $doc, int $numero, UploadedFile $archivo, array $fisico, array $info, User $user): Version
    {
        return Version::create([
            'documento_id'    => $doc->id,
            'version'         => $numero,
            'nombre_original' => $this->nombreSeguro($archivo->getClientOriginalName()),
            'disco'           => $fisico['disco'],
            'ruta'            => $fisico['ruta'],
            'mime'            => 'application/pdf',
            'tamano'          => $archivo->getSize(),
            'hash_sha256'     => hash_file('sha256', $archivo->getRealPath()),
            'paginas'         => $info['paginas'],
            'metadatos'       => $info['metadatos'] ?: null,
            'subido_por'      => $user->id,
        ]);
    }

    private function soloCampos(array $datos): array
    {
        $campos = array_intersect_key($datos, array_flip(self::CAMPOS));
        foreach ($campos as $k => $v) {
            if (is_string($v)) {
                $campos[$k] = trim($v) === '' ? null : trim($v);
            }
        }

        return $campos;
    }

    /** Nombres de etiqueta normalizados y únicos, tal como se guardan. */
    private function nombresEtiquetas(array $datos): \Illuminate\Support\Collection
    {
        return collect($datos['etiquetas'] ?? [])
            ->map(fn ($e) => mb_substr(Etiqueta::normalizar((string) $e), 0, 60))->filter()->unique()->values();
    }

    /**
     * Crea las etiquetas nuevas ANTES de la transacción del documento, con createOrFirst (atómico
     * frente al UNIQUE de nombre). Dentro de la transacción, dos cargas simultáneas con la misma
     * etiqueta nueva chocaban: la segunda no veía la fila de la primera y fallaba por duplicado.
     */
    private function asegurarEtiquetas(array $datos): void
    {
        $this->nombresEtiquetas($datos)->each(fn ($nombre) => Etiqueta::createOrFirst(['nombre' => $nombre]));
    }

    private function sincronizarRelaciones(Documento $documento, array $datos): void
    {
        if (array_key_exists('etiquetas', $datos)) {
            $ids = $this->nombresEtiquetas($datos)->map(fn ($nombre) => Etiqueta::firstOrCreate(['nombre' => $nombre])->id);
            $documento->etiquetas()->sync($ids->all());
        }

    }

    /** Valores legibles de los metadatos, para comparar y guardar en el historial. */
    private function fotografia(Documento $d): array
    {
        $d->load(['etiquetas']);
        $fecha = fn ($f) => $f?->format('Y-m-d');

        return [
            'titulo'             => $d->titulo,
            'asunto'             => $d->asunto,
            'descripcion'        => $d->descripcion,
            'carpeta_id'         => $d->carpeta_id ? (Carpeta::withTrashed()->find($d->carpeta_id)?->nombre ?? "#{$d->carpeta_id}") : 'Raíz',
            'serie_id'           => $d->serie_id ? (Serie::find($d->serie_id)?->nombre_completo ?? "#{$d->serie_id}") : null,
            'estado_id'          => EstadoDocumento::find($d->estado_id)?->nombre,
            'fecha_documento'    => $fecha($d->fecha_documento),
            'emisor'             => $d->emisor,
            'destinatario'       => $d->destinatario,
            'tercero'            => $d->tercero,
            'referencia_externa' => $d->referencia_externa,
            'fecha_vencimiento'  => $fecha($d->fecha_vencimiento),
            'retencion_anios'    => $d->retencion_anios !== null ? (string) $d->retencion_anios : null,
            'observaciones'      => $d->observaciones,
            'etiquetas'          => $d->etiquetas->pluck('nombre')->sort()->implode(', ') ?: null,
        ];
    }

    /** Nombre original saneado (solo se muestra; el archivo físico usa UUID). */
    private function nombreSeguro(string $nombre): string
    {
        $base = pathinfo($nombre, PATHINFO_FILENAME);
        $base = trim(preg_replace('/[^\pL\pN\s._-]+/u', '', $base)) ?: 'documento';

        return mb_substr($base, 0, 200) . '.pdf';
    }
}
