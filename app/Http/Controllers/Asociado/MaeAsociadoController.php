<?php

namespace App\Http\Controllers\Asociado;

use App\Http\Controllers\Controller;
use App\Models\Asociado\MaeAsociado;
use App\Models\Maestras\MaeTerceros;
use App\Models\Maestras\MaeDistritos;
use App\Models\Maestras\MaeCongregacion;
use App\Models\Demografia\Ciudad;
use App\Http\Requests\StoreMaeAsociadoRequest;
use App\Services\Asociado\CorreoAsociado;
use App\Exports\Asociado\AsociadosExport;
use App\Imports\Asociado\AsociadosImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

class MaeAsociadoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // 1. Conteo global para las tarjetas
        $totalExpedientes = MaeAsociado::count();
        $expedientesActivos = MaeAsociado::where('estado', 'Activo')->count();
        $expedientesInactivos = MaeAsociado::where('estado', 'Inactivo')->count();
        $digitalizadosEcm = MaeAsociado::where('cargado_ecm', true)->count();

        $pendientesArchivo = MaeAsociado::where(function ($q) {
            $q->whereNull('radicado')->orWhere('radicado', '');
        })->count();

        // 2. Consulta base para la tabla
        $query = MaeAsociado::with(['ciudad', 'distrito']);

        // 3. Filtro por Buscador Global
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('cedula', 'LIKE', "%{$search}%")
                  ->orWhere('nombre1', 'LIKE', "%{$search}%")
                  ->orWhere('apellido1', 'LIKE', "%{$search}%")
                  ->orWhere('distrito_actual', 'LIKE', "%{$search}%")
                  ->orWhereHas('ciudad', function ($qCiudad) use ($search) {
                      $qCiudad->where('nombre', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('distrito', function ($qDistrito) use ($search) {
                      $qDistrito->where('NOM_DIST', 'LIKE', "%{$search}%");
                  });
            });
        }

        // 4. Filtro por Clic en Tarjetas
        if ($request->filled('filter')) {
            switch ($request->filter) {
                case 'activos':
                    $query->where('estado', 'Activo');
                    break;
                case 'inactivos':
                    $query->where('estado', 'Inactivo');
                    break;
                case 'ecm':
                    $query->where('cargado_ecm', true);
                    break;
                case 'pendientes':
                    $query->where(function ($q) {
                        $q->whereNull('radicado')->orWhere('radicado', '');
                    });
                    break;
            }
        }

        // 5. Paginación
        $asociados = $query->latest()->paginate(15)->withQueryString();

        return view('asociados.index', compact(
            'asociados',
            'totalExpedientes',
            'expedientesActivos',
            'expedientesInactivos',
            'digitalizadosEcm',
            'pendientesArchivo'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $ciudades = Ciudad::with('subregion:id_subregion,nombre')->get();
        $distritos = MaeDistritos::orderBy('NOM_DIST', 'asc')->get();
        $congregaciones = MaeCongregacion::orderBy('nombre', 'asc')->get();

        return view('asociados.create', compact('ciudades', 'distritos', 'congregaciones'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMaeAsociadoRequest $request)
    {
        try {
            $validated = $request->validated();

            $validated['escaneado']        = (int) $request->boolean('escaneado');
            $validated['cargado_ecm']      = (int) $request->boolean('cargado_ecm');
            $validated['validado_archivo'] = (int) $request->boolean('validado_archivo');
            $validated['estado']           = $request->input('estado', 'Activo');

            if ($msg = CorreoAsociado::conflicto($validated['cedula'] ?? null, $validated['correo_pastor'] ?? null)) {
                return back()->withInput()->withErrors(['correo_pastor' => $msg]);
            }

            $asociado = new MaeAsociado($validated);
            $asociado->aplicarSimetriaEstados();

            $cuentaActualizada = false;
            DB::transaction(function () use ($asociado, &$cuentaActualizada) {
                if (!$asociado->save()) {
                    throw new \RuntimeException('No se pudo guardar el expediente del asociado.');
                }
                $cuentaActualizada = CorreoAsociado::desdeExpediente($asociado);
            });

            return redirect()->route('asociados.maestro.index')
                ->with('success', 'Expediente del asociado creado correctamente.'
                    . ($cuentaActualizada ? ' También se actualizó el correo con el que inicia sesión en la aplicación.' : ''));

        } catch (\Exception $e) {
            Log::error('Error creando asociado: ' . $e->getMessage());
            return back()->withInput()
                ->with('error', 'Ocurrió un error interno al intentar guardar el expediente. Contacte a soporte si el problema persiste.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(MaeAsociado $maeAsociado)
    {
        $maeAsociado->load(['ciudad', 'distrito']);
        return view('asociados.show', compact('maeAsociado'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(MaeAsociado $maeAsociado)
    {
        $ciudades = Cache::remember('ciudades_list_cache', now()->addDays(7), function () {
            return Ciudad::with('subregion')->orderBy('nombre', 'asc')->get();
        });

        $distritos = Cache::remember('distritos_list_cache', now()->addDays(7), function () {
            return MaeDistritos::select('COD_DIST', 'NOM_DIST')
                ->orderBy('NOM_DIST', 'asc')
                ->get();
        });

        $congregaciones = Cache::remember('congregaciones_list_cache', now()->addDays(7), function () {
            return MaeCongregacion::select('codigo', 'nombre')
                ->orderBy('nombre', 'asc')
                ->get();
        });

        return view('asociados.edit', compact('maeAsociado', 'ciudades', 'distritos', 'congregaciones'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, MaeAsociado $maeAsociado)
    {
        $validated = $request->validate($this->getValidationRules($maeAsociado->id));

        $validated['escaneado']        = (int) $request->boolean('escaneado');
        $validated['cargado_ecm']      = (int) $request->boolean('cargado_ecm');
        $validated['validado_archivo'] = (int) $request->boolean('validado_archivo');

        // El correo del expediente también es el de inicio de sesión del asociado (CorreoAsociado):
        // si otra cuenta ya lo tiene, se avisa aquí en vez de guardar a medias.
        $correoCambia = CorreoAsociado::normalizar($validated['correo_pastor'] ?? null) !== CorreoAsociado::normalizar($maeAsociado->correo_pastor);
        if ($correoCambia && ($msg = CorreoAsociado::conflicto($validated['cedula'] ?? $maeAsociado->cedula, $validated['correo_pastor'] ?? null))) {
            return back()->withInput()->withErrors(['correo_pastor' => $msg]);
        }

        $cuentaActualizada = false;
        try {
            DB::transaction(function () use ($maeAsociado, $validated, &$cuentaActualizada) {
                $maeAsociado->fill($validated);
                $maeAsociado->aplicarSimetriaEstados();

                if (!$maeAsociado->save()) {
                    throw new \RuntimeException('No se pudo guardar el expediente del asociado.');
                }

                $cuentaActualizada = CorreoAsociado::desdeExpediente($maeAsociado);
            });
        } catch (\Exception $e) {
            Log::error('Error actualizando asociado y sincronizando tercero: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return back()->withInput()
                ->with('error', 'No se pudieron guardar los cambios ni sincronizar el registro maestro. No se guardaron cambios.');
        }

        return redirect()->route('asociados.maestro.index')
            ->with('success', 'Expediente del asociado actualizado correctamente.'
                . ($cuentaActualizada ? ' También se actualizó el correo con el que inicia sesión en la aplicación.' : ''));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MaeAsociado $maeAsociado)
    {
        $maeAsociado->delete();

        return redirect()->route('asociados.maestro.index')
            ->with('success', 'Asociado eliminado del sistema correctamente.');
    }

    public function buscarCedula($cedula)
    {
        $asociado = MaeAsociado::with(['ciudad', 'distrito'])->where('cedula', $cedula)->first();

        if (!$asociado) {
            return response()->json(['status' => 'error', 'message' => 'No se encontró el asociado en el directorio.'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'              => $asociado->id,
                'nombre_completo' => $asociado->nombre_completo,
                'celular'         => $asociado->celular_pastor,
                'distrito_cod'    => $asociado->distrito_actual,
                'distrito_nombre' => $asociado->distrito ? $asociado->distrito->NOM_DIST : null,
                'ciudad'          => $asociado->ciudad ? $asociado->ciudad->nombre : null,
                'estado'          => $asociado->estado
            ]
        ]);
    }

    public function ecmIndex(Request $request)
    {
        $digitalizadosEcm = MaeAsociado::where('cargado_ecm', true)->count();
        $pendientesArchivo = MaeAsociado::whereNull('radicado')->orWhere('radicado', '')->count();
        $validados = MaeAsociado::where('validado_archivo', true)->count();

        $query = MaeAsociado::with(['ciudad', 'distrito']);

        // 1. Búsqueda individual y exacta por Radicado
        if ($request->filled('radicado')) {
            $query->where('radicado', '=', trim($request->radicado));
        }

        // 2. Búsqueda general por Nombre o Cédula
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('cedula', 'LIKE', "%{$search}%")
                  ->orWhere('nombre1', 'LIKE', "%{$search}%")
                  ->orWhere('apellido1', 'LIKE', "%{$search}%");
            });
        }

        // 3. Filtro por Estado de Digitalización
        if ($request->filled('estado_digitalizacion')) {
            $query->where('cargado_ecm', $request->estado_digitalizacion == '1');
        }

        $asociados = $query->latest()->paginate(15)->withQueryString();

        return view('asociados.ecm', compact('asociados', 'digitalizadosEcm', 'pendientesArchivo', 'validados'));
    }

    public function dashboard(Request $request)
    {
        $isEscaneado  = "LOWER(TRIM(CAST(COALESCE(escaneado, '0') AS CHAR))) IN ('1', 'true', 'si', 'sí', 's', 'v', 'verdadero')";
        $isCargadoEcm = "LOWER(TRIM(CAST(COALESCE(cargado_ecm, '0') AS CHAR))) IN ('1', 'true', 'si', 'sí', 's', 'v', 'verdadero')";
        $isValidado   = "LOWER(TRIM(CAST(COALESCE(validado_archivo, '0') AS CHAR))) IN ('1', 'true', 'si', 'sí', 's', 'v', 'verdadero')";

        if ($request->boolean('ajax_filter') || $request->wantsJson()) {
            $kpi    = trim((string) $request->input('kpi', ''));
            $valor  = trim((string) $request->input('valor', ''));
            $search = trim((string) $request->input('search', ''));

            $query = MaeAsociado::with([
                'ciudad:id_ciudad,nombre',
                'distrito:COD_DIST,NOM_DIST',
            ]);

            switch ($kpi) {
                case 'total':
                    break;

                case 'activos':
                    $query->whereRaw("LOWER(TRIM(COALESCE(estado, ''))) IN ('activo', 'vigente', 'a', '1')");
                    break;

                case 'inactivos':
                    $query->whereRaw("LOWER(TRIM(COALESCE(estado, ''))) IN ('inactivo', 'retirado', 'suspendido', 'i', '0')");
                    break;

                case 'pastor_activo':
                    $query->whereRaw("LOWER(TRIM(COALESCE(estado_pastor, ''))) IN ('activo', 'vigente')");
                    break;

                case 'especificacion':
                    if ($valor === 'Sin Especificar') {
                        $query->where(function ($q) {
                            $q->whereNull('especificacion')->orWhereRaw("TRIM(especificacion) = ''");
                        });
                    } elseif ($valor !== '') {
                        $query->whereRaw(
                            "TRIM(REPLACE(REPLACE(REPLACE(COALESCE(especificacion, ''), '\r', ''), '\n', ''), '\t', '')) LIKE ?",
                            [$valor]
                        );
                    }
                    break;

                case 'con_licencia':
                    $query->whereNotNull('licencia')->whereRaw("TRIM(licencia) != ''");
                    break;

                case 'licencia':
                    if ($valor === 'Sin Licencia') {
                        $query->where(function ($q) {
                            $q->whereNull('licencia')->orWhereRaw("TRIM(licencia) = ''");
                        });
                    } elseif ($valor !== '') {
                        $query->whereRaw(
                            "TRIM(REPLACE(REPLACE(REPLACE(COALESCE(licencia, ''), '\r', ''), '\n', ''), '\t', '')) LIKE ?",
                            [$valor]
                        );
                    }
                    break;

                case 'con_conyuge':
                    $query->whereNotNull('cedula_esposa')->whereRaw("TRIM(cedula_esposa) != ''");
                    break;

                case 'estado_civil':
                    if ($valor === 'Sin Dato') {
                        $query->where(function ($q) {
                            $q->whereNull('estado_civil')->orWhereRaw("TRIM(estado_civil) = ''");
                        });
                    } elseif ($valor !== '') {
                        $query->whereRaw(
                            "TRIM(REPLACE(REPLACE(REPLACE(COALESCE(estado_civil, ''), '\r', ''), '\n', ''), '\t', '')) LIKE ?",
                            [$valor]
                        );
                    }
                    break;

                case 'con_nacimiento':
                    $query->whereNotNull('fecha_nacimiento');
                    break;

                case 'con_afiliacion':
                    $query->whereNotNull('fecha_afiliacion');
                    break;

                case 'con_distrito':
                    $query->whereNotNull('distrito_actual')->whereRaw("TRIM(distrito_actual) != ''");
                    break;

                case 'con_contacto':
                    $query->where(function ($q) {
                        $q->where(function ($sub) {
                            $sub->whereNotNull('whatsapp')->whereRaw("TRIM(whatsapp) != ''");
                        })->orWhere(function ($sub) {
                            $sub->whereNotNull('correo_pastor')->whereRaw("TRIM(correo_pastor) != ''");
                        });
                    });
                    break;

                case 'escaneados':
                    $query->whereRaw($isEscaneado);
                    break;

                case 'cargados_ecm':
                    $query->whereRaw($isCargadoEcm);
                    break;

                case 'validado_archivo':
                    $query->whereRaw($isValidado);
                    break;

                case 'por_validar_ecm':
                    $query->whereRaw("({$isCargadoEcm}) AND NOT ({$isValidado})");
                    break;

                case 'con_link_ecm':
                    $query->whereNotNull('ubicacion_ecm_link')->whereRaw("TRIM(ubicacion_ecm_link) != ''");
                    break;

                case 'soportes_completos':
                    $anexos = [
                        'doc_formulario_afiliacion',
                        'doc_autorizacion_datos',
                        'doc_cedula_pastor',
                        'doc_cedula_esposa',
                        'doc_licencia_pastoral',
                        'doc_registro_matrimonio',
                        'doc_id_hijos',
                    ];
                    foreach ($anexos as $col) {
                        $query->whereRaw("LOWER(TRIM(COALESCE({$col}, ''))) = 'entregado'");
                    }
                    break;

                case 'radicados':
                    $query->whereNotNull('radicado')->whereRaw("TRIM(radicado) != ''");
                    break;

                case 'sin_radicar':
                    $query->where(function ($q) {
                        $q->whereNull('radicado')->orWhereRaw("TRIM(radicado) = ''");
                    });
                    break;

                case 'con_carpeta':
                    $query->whereNotNull('ubicacion_carpeta')->whereRaw("TRIM(ubicacion_carpeta) != ''");
                    break;

                case 'con_folios':
                    $query->where('cantidad_folios', '>', 0);
                    break;

                case 'con_caja':
                    $query->whereNotNull('numero_caja')->whereRaw("TRIM(numero_caja) != ''");
                    break;

                case 'estado_bueno':
                    $query->whereRaw("LOWER(TRIM(COALESCE(estado_conservacion, ''))) LIKE 'buen%'");
                    break;

                case 'anexo_entregado':
                    $allowedAnexos = [
                        'doc_formulario_afiliacion',
                        'doc_autorizacion_datos',
                        'doc_cedula_pastor',
                        'doc_cedula_esposa',
                        'doc_licencia_pastoral',
                        'doc_registro_matrimonio',
                        'doc_id_hijos',
                    ];
                    if (in_array($valor, $allowedAnexos, true)) {
                        $query->whereRaw("LOWER(TRIM(COALESCE({$valor}, ''))) = 'entregado'");
                    }
                    break;
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('cedula', 'LIKE', "%{$search}%")
                      ->orWhere('nombre1', 'LIKE', "%{$search}%")
                      ->orWhere('nombre2', 'LIKE', "%{$search}%")
                      ->orWhere('apellido1', 'LIKE', "%{$search}%")
                      ->orWhere('apellido2', 'LIKE', "%{$search}%")
                      ->orWhere('radicado', 'LIKE', "%{$search}%")
                      ->orWhere('distrito_actual', 'LIKE', "%{$search}%")
                      ->orWhereHas('ciudad', function ($qCiudad) use ($search) {
                          $qCiudad->where('nombre', 'LIKE', "%{$search}%");
                      })
                      ->orWhereHas('distrito', function ($qDistrito) use ($search) {
                          $qDistrito->where('NOM_DIST', 'LIKE', "%{$search}%");
                      });
                });
            }

            $esModoFiltro = $kpi !== '' || $search !== '';
            $perPage = $esModoFiltro ? 10 : 5;

            $paginado = $query->latest()->paginate($perPage);

            $items = $paginado->getCollection()->map(function ($asociado) {
                return [
                    'id'              => $asociado->id,
                    'cedula'          => $asociado->cedula,
                    'nombre_completo' => $asociado->nombre_completo,
                    'distrito_nombre' => $asociado->distrito?->NOM_DIST ?? $asociado->distrito_actual ?? 'N/A',
                    'ciudad_nombre'   => $asociado->ciudad?->nombre ?? $asociado->ciudad_distrito ?? 'Sin ciudad',
                    'especificacion'  => $asociado->especificacion ?? $asociado->estado_pastor ?? 'No definido',
                    'licencia'        => $asociado->licencia,
                    'estado'          => $asociado->estado ?? 'Activo',
                    'show_url'        => route('asociados.maestro.show', $asociado->id),
                    'edit_url'        => route('asociados.maestro.edit', $asociado->id),
                    'ubicacion'       => $asociado->ubicacion_carpeta ?? 'No asignada',
                    'caja'            => $asociado->numero_caja ?? 'N/A',
                    'folios'          => $asociado->cantidad_folios ?? '0',
                    'fecha_ingreso'   => $asociado->fecha_ingreso_archivo
                        ? \Carbon\Carbon::parse($asociado->fecha_ingreso_archivo)->format('d/m/Y')
                        : 'No registrada',
                    'conservacion'    => $asociado->estado_conservacion ?? 'No evaluado',
                    'custodia'        => $asociado->custodia_actual ?? 'Archivo Central',
                    'observaciones'   => $asociado->observaciones_archivo ?? 'Sin observaciones adicionales.',
                ];
            });

            return response()->json([
                'data'         => $items,
                'current_page' => $paginado->currentPage(),
                'last_page'    => $paginado->lastPage(),
                'total'        => $paginado->total(),
                'from'         => $paginado->firstItem() ?? 0,
                'to'           => $paginado->lastItem() ?? 0,
                'is_filtered'  => $esModoFiltro,
            ]);
        }

        $metricas = MaeAsociado::selectRaw("
            COUNT(*) as total,

            SUM(CASE WHEN LOWER(TRIM(COALESCE(estado, ''))) IN ('activo', 'vigente', 'a', '1') THEN 1 ELSE 0 END) as activos_count,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(estado, ''))) IN ('inactivo', 'retirado', 'suspendido', 'i', '0') THEN 1 ELSE 0 END) as inactivos_count,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(estado_pastor, ''))) IN ('activo', 'vigente') THEN 1 ELSE 0 END) as pastor_activo_count,
            SUM(CASE WHEN licencia IS NOT NULL AND TRIM(licencia) != '' THEN 1 ELSE 0 END) as con_licencia_count,

            SUM(CASE WHEN cedula_esposa IS NOT NULL AND TRIM(cedula_esposa) != '' THEN 1 ELSE 0 END) as con_conyuge_count,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(estado_civil, ''))) LIKE 'casad%' THEN 1 ELSE 0 END) as casados_count,
            ROUND(AVG(CASE WHEN fecha_nacimiento IS NOT NULL THEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) END), 1) as edad_promedio,
            ROUND(AVG(CASE WHEN fecha_afiliacion IS NOT NULL THEN TIMESTAMPDIFF(YEAR, fecha_afiliacion, CURDATE()) END), 1) as antiguedad_promedio,

            SUM(CASE WHEN correo_pastor IS NOT NULL AND TRIM(correo_pastor) != '' THEN 1 ELSE 0 END) as con_correo_count,
            SUM(CASE WHEN whatsapp IS NOT NULL AND TRIM(whatsapp) != '' THEN 1 ELSE 0 END) as con_whatsapp_count,
            SUM(CASE WHEN celular_pastor IS NOT NULL AND TRIM(celular_pastor) != '' THEN 1 ELSE 0 END) as con_celular_count,

            COUNT(DISTINCT NULLIF(TRIM(distrito_actual), '')) as distritos_count,
            COUNT(DISTINCT NULLIF(TRIM(ciudad_distrito), '')) as ciudades_count,
            COUNT(DISTINCT NULLIF(NULLIF(TRIM(iglesia_actual), ''), '-')) as iglesias_count,

            SUM(CASE WHEN {$isEscaneado} THEN 1 ELSE 0 END) as escaneados_count,
            SUM(CASE WHEN NOT ({$isEscaneado}) THEN 1 ELSE 0 END) as pendientes_escaneo,
            SUM(CASE WHEN {$isCargadoEcm} THEN 1 ELSE 0 END) as cargados_ecm_count,
            SUM(CASE WHEN NOT ({$isCargadoEcm}) THEN 1 ELSE 0 END) as pendientes_carga_ecm,
            SUM(CASE WHEN {$isValidado} THEN 1 ELSE 0 END) as validados_archivo_count,
            SUM(CASE WHEN ({$isCargadoEcm}) AND NOT ({$isValidado}) THEN 1 ELSE 0 END) as pendientes_validar_archivo,
            SUM(CASE WHEN ubicacion_ecm_link IS NOT NULL AND TRIM(ubicacion_ecm_link) != '' THEN 1 ELSE 0 END) as con_link_ecm_count,

            SUM(CASE WHEN radicado IS NOT NULL AND TRIM(radicado) != '' THEN 1 ELSE 0 END) as radicados_count,
            SUM(CASE WHEN radicado IS NULL OR TRIM(radicado) = '' THEN 1 ELSE 0 END) as pendientes_radicado,
            SUM(CASE WHEN ubicacion_carpeta IS NOT NULL AND TRIM(ubicacion_carpeta) != '' THEN 1 ELSE 0 END) as con_carpeta_count,
            COALESCE(SUM(COALESCE(cantidad_folios, 0)), 0) as total_folios,
            COUNT(DISTINCT NULLIF(TRIM(numero_caja), '')) as total_cajas,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(estado_conservacion, ''))) LIKE 'buen%' THEN 1 ELSE 0 END) as conservacion_buena_count,
            SUM(CASE WHEN observaciones_archivo IS NOT NULL AND TRIM(observaciones_archivo) != '' AND LOWER(TRIM(observaciones_archivo)) != 'bueno' THEN 1 ELSE 0 END) as con_novedad_archivo_count,

            SUM(CASE WHEN LOWER(TRIM(COALESCE(doc_formulario_afiliacion, ''))) = 'entregado' THEN 1 ELSE 0 END) as doc_formulario_ok,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(doc_autorizacion_datos, ''))) = 'entregado' THEN 1 ELSE 0 END) as doc_autorizacion_ok,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(doc_cedula_pastor, ''))) = 'entregado' THEN 1 ELSE 0 END) as doc_cedula_pastor_ok,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(doc_cedula_esposa, ''))) = 'entregado' THEN 1 ELSE 0 END) as doc_cedula_esposa_ok,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(doc_licencia_pastoral, ''))) = 'entregado' THEN 1 ELSE 0 END) as doc_licencia_ok,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(doc_registro_matrimonio, ''))) = 'entregado' THEN 1 ELSE 0 END) as doc_matrimonio_ok,
            SUM(CASE WHEN LOWER(TRIM(COALESCE(doc_id_hijos, ''))) = 'entregado' THEN 1 ELSE 0 END) as doc_hijos_ok,
            SUM(CASE WHEN
                LOWER(TRIM(COALESCE(doc_formulario_afiliacion, ''))) = 'entregado' AND
                LOWER(TRIM(COALESCE(doc_autorizacion_datos, ''))) = 'entregado' AND
                LOWER(TRIM(COALESCE(doc_cedula_pastor, ''))) = 'entregado' AND
                LOWER(TRIM(COALESCE(doc_cedula_esposa, ''))) = 'entregado' AND
                LOWER(TRIM(COALESCE(doc_licencia_pastoral, ''))) = 'entregado' AND
                LOWER(TRIM(COALESCE(doc_registro_matrimonio, ''))) = 'entregado' AND
                LOWER(TRIM(COALESCE(doc_id_hijos, ''))) = 'entregado'
            THEN 1 ELSE 0 END) as expedientes_100_completos
        ")->first();

        $total                    = (int) ($metricas->total ?? 0);
        $activosCount             = (int) ($metricas->activos_count ?? 0);
        $inactivosCount           = (int) ($metricas->inactivos_count ?? 0);
        $pastorActivoCount        = (int) ($metricas->pastor_activo_count ?? 0);
        $conLicenciaCount         = (int) ($metricas->con_licencia_count ?? 0);

        $conConyugeCount          = (int) ($metricas->con_conyuge_count ?? 0);
        $casadosCount             = (int) ($metricas->casados_count ?? 0);
        $edadPromedio             = $metricas->edad_promedio ?? 0;
        $antiguedadPromedio       = $metricas->antiguedad_promedio ?? 0;

        $conCorreoCount           = (int) ($metricas->con_correo_count ?? 0);
        $conWhatsappCount         = (int) ($metricas->con_whatsapp_count ?? 0);
        $conCelularCount          = (int) ($metricas->con_celular_count ?? 0);

        $distritosCount           = (int) ($metricas->distritos_count ?? 0);
        $ciudadesCount            = (int) ($metricas->ciudades_count ?? 0);
        $iglesiasCount            = (int) ($metricas->iglesias_count ?? 0);

        $escaneadosCount          = (int) ($metricas->escaneados_count ?? 0);
        $pendientesEscaneo        = (int) ($metricas->pendientes_escaneo ?? 0);
        $cargadosEcmCount         = (int) ($metricas->cargados_ecm_count ?? 0);
        $pendientesCargaEcm       = (int) ($metricas->pendientes_carga_ecm ?? 0);
        $validadosArchivoCount    = (int) ($metricas->validados_archivo_count ?? 0);
        $pendientesValidarArchivo = (int) ($metricas->pendientes_validar_archivo ?? 0);
        $pendientesValidacionEcm  = $pendientesValidarArchivo;
        $conLinkEcmCount          = (int) ($metricas->con_link_ecm_count ?? 0);

        $radicadosCount           = (int) ($metricas->radicados_count ?? 0);
        $pendientesRadicado       = (int) ($metricas->pendientes_radicado ?? 0);
        $conCarpetaCount          = (int) ($metricas->con_carpeta_count ?? 0);
        $totalFolios              = (int) ($metricas->total_folios ?? 0);
        $totalCajas               = (int) ($metricas->total_cajas ?? 0);
        $conservacionBuenaCount   = (int) ($metricas->conservacion_buena_count ?? 0);
        $conNovedadArchivoCount   = (int) ($metricas->con_novedad_archivo_count ?? 0);
        $expedientes100Completos  = (int) ($metricas->expedientes_100_completos ?? 0);

        $ecmPipeline = [
            'total'      => $total,
            'escaneados' => $escaneadosCount,
            'cargados'   => $cargadosEcmCount,
            'validados'  => $validadosArchivoCount,
        ];

        $anexosStats = [
            'Formulario Afiliación' => ['ok' => (int) ($metricas->doc_formulario_ok ?? 0), 'campo' => 'doc_formulario_afiliacion'],
            'Autorización Datos'    => ['ok' => (int) ($metricas->doc_autorizacion_ok ?? 0), 'campo' => 'doc_autorizacion_datos'],
            'Cédula Pastor'         => ['ok' => (int) ($metricas->doc_cedula_pastor_ok ?? 0), 'campo' => 'doc_cedula_pastor'],
            'Cédula Cónyuge'        => ['ok' => (int) ($metricas->doc_cedula_esposa_ok ?? 0), 'campo' => 'doc_cedula_esposa'],
            'Licencia Pastoral'     => ['ok' => (int) ($metricas->doc_licencia_ok ?? 0), 'campo' => 'doc_licencia_pastoral'],
            'Registro Matrimonio'   => ['ok' => (int) ($metricas->doc_matrimonio_ok ?? 0), 'campo' => 'doc_registro_matrimonio'],
            'ID Hijos'              => ['ok' => (int) ($metricas->doc_hijos_ok ?? 0), 'campo' => 'doc_id_hijos'],
        ];

        $estadosPastor = MaeAsociado::selectRaw("
                CASE WHEN estado_pastor IS NULL OR TRIM(estado_pastor) = '' THEN 'Sin Definir' ELSE TRIM(estado_pastor) END as label,
                COUNT(*) as cantidad
            ")
            ->groupBy('label')
            ->orderByDesc('cantidad')
            ->pluck('cantidad', 'label')
            ->toArray();

        $especificaciones = MaeAsociado::selectRaw("
                CASE WHEN especificacion IS NULL OR TRIM(especificacion) = '' THEN 'Sin Especificar' ELSE TRIM(especificacion) END as label,
                COUNT(*) as cantidad
            ")
            ->groupBy('label')
            ->orderByDesc('cantidad')
            ->pluck('cantidad', 'label')
            ->toArray();

        $licencias = MaeAsociado::selectRaw("
                CASE WHEN licencia IS NULL OR TRIM(licencia) = '' THEN 'Sin Licencia' ELSE TRIM(licencia) END as label,
                COUNT(*) as cantidad
            ")
            ->groupBy('label')
            ->orderByDesc('cantidad')
            ->pluck('cantidad', 'label')
            ->toArray();

        $estadosCiviles = MaeAsociado::selectRaw("
                CASE WHEN estado_civil IS NULL OR TRIM(estado_civil) = '' THEN 'Sin Dato' ELSE TRIM(estado_civil) END as label,
                COUNT(*) as cantidad
            ")
            ->groupBy('label')
            ->orderByDesc('cantidad')
            ->pluck('cantidad', 'label')
            ->toArray();

        $estadosConservacion = MaeAsociado::selectRaw("
                CASE WHEN estado_conservacion IS NULL OR TRIM(estado_conservacion) = '' THEN 'Sin Evaluar' ELSE TRIM(estado_conservacion) END as label,
                COUNT(*) as cantidad
            ")
            ->groupBy('label')
            ->orderByDesc('cantidad')
            ->pluck('cantidad', 'label')
            ->toArray();

        $ultimosIngresos = MaeAsociado::with([
                'ciudad:id_ciudad,nombre',
                'distrito:COD_DIST,NOM_DIST',
            ])
            ->latest()
            ->take(5)
            ->get();

        return view('asociados.dashboard', compact(
            'total',
            'activosCount',
            'inactivosCount',
            'pastorActivoCount',
            'conLicenciaCount',
            'conConyugeCount',
            'casadosCount',
            'edadPromedio',
            'antiguedadPromedio',
            'conCorreoCount',
            'conWhatsappCount',
            'conCelularCount',
            'distritosCount',
            'ciudadesCount',
            'iglesiasCount',
            'escaneadosCount',
            'pendientesEscaneo',
            'cargadosEcmCount',
            'pendientesCargaEcm',
            'validadosArchivoCount',
            'pendientesValidarArchivo',
            'pendientesValidacionEcm',
            'conLinkEcmCount',
            'radicadosCount',
            'pendientesRadicado',
            'conCarpetaCount',
            'totalFolios',
            'totalCajas',
            'conservacionBuenaCount',
            'conNovedadArchivoCount',
            'expedientes100Completos',
            'ecmPipeline',
            'anexosStats',
            'estadosPastor',
            'especificaciones',
            'licencias',
            'estadosCiviles',
            'estadosConservacion',
            'ultimosIngresos'
        ));
    }

    public function buscarTerceroMaestro($cedula)
    {
        $tercero = MaeTerceros::where('cod_ter', $cedula)->first();

        if ($tercero) {
            return response()->json([
                'status' => 'success',
                'data'   => $tercero
            ]);
        }

        return response()->json(['status' => 'error', 'message' => 'Tercero no encontrado.'], 404);
    }

    public function excelIndex(Request $request)
    {
        if ($request->boolean('preview')) {
            return $this->previsualizarSincronizacion();
        }

        $conteoEstados = $this->calcularConteoEstadosTerceros();

        return view('asociados.excel-sync', compact('conteoEstados'));
    }

    public function descargarExcel()
    {
        set_time_limit(300);
        ini_set('memory_limit', '512M');

        return Excel::download(new AsociadosExport, 'maestro_asociados_' . now()->format('Y_m_d_His') . '.xlsx');
    }

    public function subirExcel(Request $request)
    {
        if ($request->boolean('consultar_progreso')) {
            return $this->progresoSubidaExcel($request);
        }

        $request->validate([
            'excel_file' => 'required|mimes:xlsx,xls,csv|max:51200',
            'progreso_token' => 'nullable|uuid',
        ]);

        $progresoToken = $request->input('progreso_token');

        try {
            set_time_limit(300);
            ini_set('memory_limit', '512M');

            $actualizarProgreso = function (
                string $estado,
                int $procesadas,
                int $total,
                int $porcentaje,
                string $mensaje
            ) use ($progresoToken): void {
                if (!$progresoToken) {
                    return;
                }

                Cache::put('asociados_excel_progreso_' . $progresoToken, [
                    'estado' => $estado,
                    'procesadas' => $procesadas,
                    'total' => $total,
                    'porcentaje' => max(0, min(100, $porcentaje)),
                    'mensaje' => $mensaje,
                ], now()->addMinutes(15));
            };

            $actualizarProgreso('iniciando', 0, 0, 0, 'Preparando el archivo...');

            $import = new AsociadosImport($actualizarProgreso);
            Excel::import($import, $request->file('excel_file'));
            $filasRaw = $import->getRows();

            if (empty($filasRaw)) {
                $actualizarProgreso('error', 0, 0, 0, 'El archivo no contiene registros para procesar.');
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'El archivo Excel seleccionado se encuentra vacío.'], 422);
                }
                return back()->with('error', 'El archivo Excel seleccionado se encuentra vacío.');
            }

            // 1. Verificar encabezados presentes en la plantilla
            $columnasEsperadas = $this->getColumnasPlantilla();
            $encabezadosArchivo = array_keys($filasRaw[0]);
            $columnasObligatorias = ['cedula', 'nombre1', 'apellido1'];
            $faltantesObligatorias = array_diff($columnasObligatorias, $encabezadosArchivo);

            if (!empty($faltantesObligatorias)) {
                $actualizarProgreso('error', 0, 0, 0, 'La plantilla no contiene las columnas obligatorias.');
                $mensaje = 'La plantilla no contiene las columnas obligatorias: ' . implode(', ', $faltantesObligatorias);
                if ($request->expectsJson()) {
                    return response()->json(['message' => $mensaje], 422);
                }
                return back()->with(
                    'error',
                    $mensaje
                );
            }

            $totalFilas = count($filasRaw);
            $actualizarProgreso('preparando', 0, $totalFilas, 30, 'Comparando con los asociados existentes...');

            // 2. Precargar catálogos y cédulas existentes en memoria
            $distritosValidos = MaeDistritos::pluck('COD_DIST')
                ->map(fn($v) => trim((string) $v))
                ->flip()
                ->toArray();

            $ciudadesValidas = Ciudad::pluck('id_ciudad')
                ->map(fn($v) => trim((string) $v))
                ->flip()
                ->toArray();

            $cedulasEnExcel = array_values(array_unique(array_filter(array_map(
                fn($f) => preg_replace('/[^0-9]/', '', (string) ($f['cedula'] ?? '')),
                $filasRaw
            ))));

            $cedulasExistentes = [];
            foreach (array_chunk($cedulasEnExcel, 1000) as $chunkCedulas) {
                $encontradas = MaeAsociado::whereIn('cedula', $chunkCedulas)->pluck('cedula')->toArray();
                $cedulasExistentes = array_merge($cedulasExistentes, $encontradas);
            }
            $cedulasMap = array_flip($cedulasExistentes);

            $reglasBase    = $this->getExcelValidationRules();
            $camposFecha   = ['fecha_nacimiento', 'fecha_expedicion', 'fecha_afiliacion', 'fecha_ingreso_archivo'];
            $camposBool    = ['escaneado', 'cargado_ecm', 'validado_archivo'];
            $camposNoTexto = array_merge($camposFecha, $camposBool, ['cantidad_folios']);

            $filasProcesadas = [];
            $filasConAdvertencias = [];
            $errores = [];
            $contadorNuevos = 0;
            $contadorActualizaciones = 0;
            $cedulasVistas = [];
            $intervaloProgreso = max(1, (int) ceil($totalFilas / 100));
            $actualizarFilaValidada = function (int $procesadas) use (
                $totalFilas,
                $intervaloProgreso,
                $actualizarProgreso
            ): void {
                if ($procesadas % $intervaloProgreso !== 0 && $procesadas !== $totalFilas) {
                    return;
                }

                $porcentaje = 30 + (int) floor(($procesadas / $totalFilas) * 65);
                $actualizarProgreso(
                    'validando',
                    $procesadas,
                    $totalFilas,
                    $porcentaje,
                    'Validando filas...'
                );
            };
            $actualizarProgreso('validando', 0, $totalFilas, 30, 'Validando filas...');

            foreach ($filasRaw as $index => $filaOriginal) {
                $numeroLinea = $index + 2;
                $erroresFila = [];

                $fila = [];
                foreach ($columnasEsperadas as $col) {
                    if (array_key_exists($col, $filaOriginal)) {
                        $val = $filaOriginal[$col];

                        if ($val !== null && !in_array($col, $camposNoTexto, true)) {
                            if (is_float($val) && floor($val) == $val) {
                                $val = number_format($val, 0, '', '');
                            } else {
                                $val = (string) $val;
                            }
                        }

                        if (is_string($val)) {
                            $val = trim($val);
                            if ($val === '' || str_starts_with($val, '#')) {
                                $val = null;
                            }
                        }

                        $fila[$col] = $val;
                    }
                }

                // Errores críticos (nunca se pueden forzar): cédula vacía o duplicada
                $cedulaOriginal = $fila['cedula'] ?? '';
                $cedulaLimpia = preg_replace('/[^0-9]/', '', (string) $cedulaOriginal);

                if ($cedulaLimpia === '') {
                    $errores[] = "Línea {$numeroLinea} [cedula]: La cédula está vacía o tiene formato inválido ('{$cedulaOriginal}').";
                    $actualizarFilaValidada($index + 1);
                    continue;
                }

                if (isset($cedulasVistas[$cedulaLimpia])) {
                    $errores[] = "Línea {$numeroLinea} [cedula]: La cédula {$cedulaLimpia} está DUPLICADA (ya apareció en la línea {$cedulasVistas[$cedulaLimpia]}).";
                    $actualizarFilaValidada($index + 1);
                    continue;
                }
                $cedulasVistas[$cedulaLimpia] = $numeroLinea;
                $fila['cedula'] = $cedulaLimpia;

                if (!empty($fila['cedula_esposa'])) {
                    $esposaLimpia = preg_replace('/[^0-9]/', '', (string) $fila['cedula_esposa']);
                    $fila['cedula_esposa'] = $esposaLimpia !== '' ? $esposaLimpia : null;
                }

                // Validar fechas
                foreach ($camposFecha as $campoFecha) {
                    if (array_key_exists($campoFecha, $fila) && $fila[$campoFecha] !== null) {
                        [$okFecha, $fechaNormalizada] = $this->parseDateStrict($fila[$campoFecha]);
                        if (!$okFecha) {
                            $erroresFila[] = "[{$campoFecha}]: fecha inválida ('{$fila[$campoFecha]}').";
                            $fila[$campoFecha] = null; // Si se fuerza, guarda null para no romper SQL
                        } else {
                            $fila[$campoFecha] = $fechaNormalizada;
                        }
                    }
                }

                // Validar booleanos
                foreach ($camposBool as $campoBool) {
                    if (array_key_exists($campoBool, $fila) && $fila[$campoBool] !== null) {
                        [$okBool, $boolNormalizado] = $this->parseBooleanStrict($fila[$campoBool]);
                        if (!$okBool) {
                            $erroresFila[] = "[{$campoBool}]: valor booleano inválido ('{$fila[$campoBool]}').";
                            $fila[$campoBool] = false;
                        } else {
                            $fila[$campoBool] = $boolNormalizado;
                        }
                    }
                }

                // Validar llaves foráneas en memoria
                if (!empty($fila['distrito_actual'])) {
                    $codDist = trim((string) $fila['distrito_actual']);
                    if (!isset($distritosValidos[$codDist])) {
                        $erroresFila[] = "[distrito_actual]: el distrito '{$codDist}' no existe en MaeDistritos.";
                    }
                    $fila['distrito_actual'] = $codDist;
                }

                if (!empty($fila['ciudad_distrito'])) {
                    $idCiudad = trim((string) $fila['ciudad_distrito']);
                    if (!isset($ciudadesValidas[$idCiudad])) {
                        $erroresFila[] = "[ciudad_distrito]: la ciudad '{$idCiudad}' no existe en geo_ciudades.";
                    }
                    $fila['ciudad_distrito'] = $idCiudad;
                }

                // Validar resto de columnas
                $reglasFila = array_intersect_key($reglasBase, $fila);
                $validator = Validator::make($fila, $reglasFila);

                if ($validator->fails()) {
                    foreach ($validator->errors()->messages() as $campo => $mensajes) {
                        $erroresFila[] = "[{$campo}]: " . implode(' ', $mensajes);
                    }
                }

                $existe = isset($cedulasMap[$fila['cedula']]);
                $fila['accion'] = $existe ? 'UPDATE' : 'CREATE';
                $fila['linea']  = $numeroLinea;

                // Si tiene advertencias, se reporta pero también se guarda en $filasConAdvertencias por si el usuario decide forzar
                if (!empty($erroresFila)) {
                    $errores[] = "Línea {$numeroLinea} (Cédula {$cedulaLimpia}): " . implode(' | ', $erroresFila);
                    if (!empty($fila['nombre1']) && !empty($fila['apellido1'])) {
                        $filasConAdvertencias[] = $fila;
                    }
                    $actualizarFilaValidada($index + 1);
                    continue;
                }

                if ($existe) {
                    $contadorActualizaciones++;
                } else {
                    $contadorNuevos++;
                }

                $filasProcesadas[] = $fila;
                $actualizarFilaValidada($index + 1);
            }

            $actualizarProgreso('resumiendo', $totalFilas, $totalFilas, 95, 'Calculando el resumen del lote...');
            $cedulasProcesables = array_values(array_unique(array_column($filasProcesadas, 'cedula')));
            $tercerosExistentesCount = 0;

            foreach (array_chunk($cedulasProcesables, 1000) as $cedulasChunk) {
                $tercerosExistentesCount += MaeTerceros::whereIn('cod_ter', $cedulasChunk)->count();
            }

            $tercerosACrearCount = count($cedulasProcesables) - $tercerosExistentesCount;
            $cantidadForzables = count($filasConAdvertencias);
            $actualizarProgreso('completado', $totalFilas, $totalFilas, 100, 'Validación completa.');

            $cacheKey = 'import_asociados_' . Auth::id();
            Cache::put($cacheKey, [
                'validas'      => $filasProcesadas,
                'advertencias' => $filasConAdvertencias,
                'previsualizacion' => [
                    'contadorNuevos' => $contadorNuevos,
                    'contadorActualizaciones' => $contadorActualizaciones,
                    'tercerosExistentesCount' => $tercerosExistentesCount,
                    'tercerosACrearCount' => $tercerosACrearCount,
                    'errores' => $errores,
                    'cantidadForzables' => $cantidadForzables,
                ],
            ], now()->addHours(2));
            session(['import_asociados_key' => $cacheKey]);

            if ($request->expectsJson()) {
                return response()->json([
                    'redirect' => route('asociados.sincronizar.index', ['preview' => 1]),
                ]);
            }

            return redirect()->route('asociados.sincronizar.index', ['preview' => 1]);

        } catch (\Exception $e) {
            if (isset($actualizarProgreso)) {
                $actualizarProgreso('error', 0, 0, 0, 'No se pudo completar el procesamiento del archivo.');
            }
            Log::error('Error procesando importación masiva: ' . $e->getMessage());
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Ocurrió un problema crítico leyendo el archivo. Verifica el formato.',
                ], 500);
            }
            return back()->with('error', 'Ocurrió un problema crítico leyendo el archivo. Verifica el formato. Detalle: ' . $e->getMessage());
        }
    }

    private function progresoSubidaExcel(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|uuid',
        ]);

        $progreso = Cache::get('asociados_excel_progreso_' . $validated['token']);
        if (!$progreso) {
            return response()->json(['estado' => 'iniciando'], 404);
        }

        return response()->json($progreso);
    }

    private function previsualizarSincronizacion()
    {
        $cacheKey = session('import_asociados_key');
        $cacheData = $cacheKey ? Cache::get($cacheKey) : null;
        $previsualizacion = $cacheData['previsualizacion'] ?? null;

        if (!$previsualizacion) {
            return redirect()->route('asociados.sincronizar.index')
                ->with('error', 'No se encontró una previsualización vigente para mostrar.');
        }

        $previsualizacion['filasProcesadas'] = $cacheData['validas'] ?? [];

        return view('asociados.excel-preview', $previsualizacion);
    }

    public function confirmarSincronizacion(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');
        DB::disableQueryLog();

        $cacheKey = session('import_asociados_key');
        $cacheData = Cache::get($cacheKey);

        if (!$cacheData) {
            return redirect()->route('asociados.sincronizar.index')
                ->with('error', 'La sesión ha expirado o no se encontraron registros listos para confirmación.');
        }

        $forzarSobreescritura = $request->boolean('forzar_sobreescritura');

        // Compatibilidad con estructura nueva ['validas', 'advertencias']
        $datos = $cacheData['validas'] ?? [];
        if ($forzarSobreescritura && !empty($cacheData['advertencias'])) {
            $datos = array_merge($datos, $cacheData['advertencias']);
        }

        $correcciones = $request->input('correcciones', []);
        if (!empty($correcciones)) {
            foreach ($datos as $key => $fila) {
                if (isset($correcciones[$key])) {
                    $datos[$key]['cedula']    = preg_replace('/[^0-9]/', '', $correcciones[$key]['cedula'] ?? $fila['cedula']);
                    $datos[$key]['nombre1']   = trim((string) ($correcciones[$key]['nombre1'] ?? $fila['nombre1']));
                    $datos[$key]['apellido1'] = trim((string) ($correcciones[$key]['apellido1'] ?? $fila['apellido1']));
                }
            }
            $datos = array_values(array_filter($datos, fn($d) => !empty($d['cedula'])));
        }

        if (count($datos) === 0) {
            return redirect()->route('asociados.sincronizar.index')
                ->with('error', 'No se encontraron registros para procesar.');
        }

        $columnasValidas = $this->getColumnasPlantilla();
        $terceroConnName = (new MaeTerceros())->getConnectionName();

        // Límites de columnas para evitar SQL "Data too long" cuando se fuerza la sobreescritura
        $limitesTexto = [
            'cedula' => 15, 'nombre1' => 100, 'nombre2' => 100, 'apellido1' => 100, 'apellido2' => 100,
            'lugar_expedicion_cedula' => 50, 'estado_civil' => 20, 'correo_pastor' => 100,
            'celular_pastor' => 15, 'whatsapp' => 15, 'distrito_actual' => 50, 'ciudad_distrito' => 100,
            'direccion_distrito' => 100, 'estado_pastor' => 20, 'especificacion' => 50, 'licencia' => 30,
            'pais' => 30, 'iglesia_actual' => 100, 'cedula_esposa' => 15, 'nombre_esposa' => 100,
            'correo_esposa' => 100, 'celular_esposa' => 15, 'doc_formulario_afiliacion' => 20,
            'doc_autorizacion_datos' => 20, 'doc_cedula_pastor' => 20, 'doc_cedula_esposa' => 20,
            'doc_licencia_pastoral' => 20, 'doc_registro_matrimonio' => 20, 'doc_id_hijos' => 20,
            'ubicacion_ecm_link' => 255, 'radicado' => 20, 'ubicacion_carpeta' => 30,
            'numero_caja' => 20, 'estado_conservacion' => 30, 'custodia_actual' => 50, 'estado' => 20,
        ];

        try {
            foreach (array_chunk($datos, 100) as $chunk) {
                $this->asegurarConexionActiva(null);
                if ($terceroConnName) {
                    $this->asegurarConexionActiva($terceroConnName);
                }

                $cedulasChunk = array_column($chunk, 'cedula');

                $asociadosExistentes = MaeAsociado::whereIn('cedula', $cedulasChunk)
                    ->get()
                    ->keyBy('cedula');

                $tercerosExistentes = MaeTerceros::whereIn('cod_ter', $cedulasChunk)
                    ->get()
                    ->keyBy('cod_ter');

                DB::beginTransaction();

                foreach ($chunk as $item) {
                    $cedula = $item['cedula'];
                    $asociado = $asociadosExistentes->get($cedula) ?? new MaeAsociado(['cedula' => $cedula]);
                    $asociado->skipTerceroSync = true;

                    $payload = [];
                    foreach ($columnasValidas as $col) {
                        if (array_key_exists($col, $item)) {
                            $val = $item[$col];

                            // Si se fuerza, asegurar que ningún string exceda el tamaño de la columna en MySQL
                            if ($forzarSobreescritura && is_string($val) && isset($limitesTexto[$col])) {
                                $val = mb_substr($val, 0, $limitesTexto[$col], 'UTF-8');
                            }
                            if ($col === 'cantidad_folios') {
                                $val = is_numeric($val) ? max(0, (int) $val) : 0;
                            }

                            $payload[$col] = $val;
                        }
                    }

                    if (!$asociado->exists) {
                        $payload['pais']             = $payload['pais'] ?? 'Colombia';
                        $payload['estado']           = $payload['estado'] ?? 'Activo';
                        $payload['cantidad_folios']  = $payload['cantidad_folios'] ?? 0;
                        $payload['escaneado']        = $payload['escaneado'] ?? !empty($payload['radicado']);
                        $payload['cargado_ecm']      = $payload['cargado_ecm'] ?? !empty($payload['ubicacion_ecm_link']);
                        $payload['validado_archivo'] = $payload['validado_archivo'] ?? false;
                    } else {
                        if (array_key_exists('cantidad_folios', $payload) && $payload['cantidad_folios'] === null) {
                            $payload['cantidad_folios'] = 0;
                        }
                        if (array_key_exists('escaneado', $payload) && $payload['escaneado'] === null) {
                            $payload['escaneado'] = !empty($payload['radicado'] ?? $asociado->radicado);
                        }
                        if (array_key_exists('cargado_ecm', $payload) && $payload['cargado_ecm'] === null) {
                            $payload['cargado_ecm'] = !empty($payload['ubicacion_ecm_link'] ?? $asociado->ubicacion_ecm_link);
                        }
                        if (array_key_exists('validado_archivo', $payload) && $payload['validado_archivo'] === null) {
                            $payload['validado_archivo'] = false;
                        }
                    }

                    foreach (['escaneado', 'cargado_ecm', 'validado_archivo'] as $campo) {
                        if (array_key_exists($campo, $payload)) {
                            $payload[$campo] = (int) (bool) $payload[$campo];
                        }
                    }

                    $asociado->fill($payload);
                    $asociado->aplicarSimetriaEstados();

                    if (!$asociado->exists || $asociado->isDirty()) {
                        if (!$asociado->save()) {
                            throw new \RuntimeException("No se pudo guardar el asociado {$cedula}.");
                        }
                    }

                    $tercero = $tercerosExistentes->get($cedula) ?? new MaeTerceros();
                    $asociado->sincronizarTerceroEnMemoria($tercero);

                    if (!$tercero->exists || $tercero->isDirty()) {
                        $tercero->saveQuietly();
                    }
                }

                DB::commit();
            }

            Cache::forget($cacheKey);
            session()->forget('import_asociados_key');

            $totalProcesados = count($datos);
            $modo = $forzarSobreescritura ? ' (saltando validaciones y sobreescribiendo)' : '';

            return redirect()->route('asociados.maestro.index')
                ->with('success', "Sincronización masiva finalizada{$modo}. Se procesaron {$totalProcesados} expedientes.");

        } catch (\Throwable $e) {
            try {
                if (DB::transactionLevel() > 0) {
                    DB::rollBack();
                }
            } catch (\Throwable $rollbackEx) {
                Log::warning('No se pudo ejecutar rollBack (conexión perdida): ' . $rollbackEx->getMessage());
            }

            Log::critical('Error en confirmación por lotes de Asociados: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('asociados.sincronizar.index')
                ->with('error', 'Error durante la sincronización: ' . $e->getMessage());
        }
    }

    private function getColumnasPlantilla(): array
    {
        return (new MaeAsociado())->getFillable();
    }

    private function getExcelValidationRules(): array
    {
        return [
            'cedula'                    => 'required|string|max:15',
            'nombre1'                   => 'required|string|max:100',
            'nombre2'                   => 'nullable|string|max:100',
            'apellido1'                 => 'required|string|max:100',
            'apellido2'                 => 'nullable|string|max:100',
            'fecha_nacimiento'          => 'nullable|date_format:Y-m-d',
            'lugar_expedicion_cedula'   => 'nullable|string|max:50',
            'fecha_expedicion'          => 'nullable|date_format:Y-m-d',
            'estado_civil'              => 'nullable|string|max:20',
            'correo_pastor'             => 'nullable|email|max:100',
            'celular_pastor'            => 'nullable|string|max:15',
            'whatsapp'                  => 'nullable|string|max:15',
            'fecha_afiliacion'          => 'nullable|date_format:Y-m-d',
            'distrito_actual'           => 'nullable|string|max:50',
            'ciudad_distrito'           => 'nullable|string|max:100',
            'direccion_distrito'        => 'nullable|string|max:100',
            'estado_pastor'             => 'nullable|string|max:20',
            'especificacion'            => 'nullable|string|max:50',
            'licencia'                  => 'nullable|string|max:30',
            'pais'                      => 'nullable|string|max:30',
            'iglesia_actual'            => 'nullable|string|max:100',
            'cedula_esposa'             => 'nullable|string|max:15',
            'nombre_esposa'             => 'nullable|string|max:100',
            'correo_esposa'             => 'nullable|email|max:100',
            'celular_esposa'            => 'nullable|string|max:15',
            'doc_formulario_afiliacion' => 'nullable|string|max:20',
            'doc_autorizacion_datos'    => 'nullable|string|max:20',
            'doc_cedula_pastor'         => 'nullable|string|max:20',
            'doc_cedula_esposa'         => 'nullable|string|max:20',
            'doc_licencia_pastoral'     => 'nullable|string|max:20',
            'doc_registro_matrimonio'   => 'nullable|string|max:20',
            'doc_id_hijos'              => 'nullable|string|max:20',
            'escaneado'                 => 'nullable|boolean',
            'cargado_ecm'               => 'nullable|boolean',
            'ubicacion_ecm_link'        => 'nullable|url|max:255',
            'validado_archivo'          => 'nullable|boolean',
            'radicado'                  => 'nullable|string|max:20',
            'ubicacion_carpeta'         => 'nullable|string|max:30',
            'numero_caja'               => 'nullable|string|max:20',
            'cantidad_folios'           => 'nullable|integer|min:0',
            'fecha_ingreso_archivo'     => 'nullable|date_format:Y-m-d',
            'estado_conservacion'       => 'nullable|string|max:30',
            'custodia_actual'           => 'nullable|string|max:50',
            'observaciones_archivo'     => 'nullable|string',
            'observaciones_generales'   => 'nullable|string',
            'estado'                    => 'nullable|string|max:20',
        ];
    }

    private function parseDateStrict($value): array
    {
        if ($value === null || $value === '') {
            return [true, null];
        }

        try {
            if (is_numeric($value)) {
                $dt = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value);
                return [true, \Carbon\Carbon::instance($dt)->format('Y-m-d')];
            }

            $str = trim((string) $value);
            foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $fmt) {
                $parsed = \DateTime::createFromFormat($fmt, $str);
                if ($parsed && $parsed->format($fmt) === $str) {
                    return [true, $parsed->format('Y-m-d')];
                }
            }

            return [true, \Carbon\Carbon::parse($str)->format('Y-m-d')];
        } catch (\Throwable $e) {
            return [false, null];
        }
    }

    private function parseBooleanStrict($value): array
    {
        if ($value === null || $value === '') {
            return [true, null];
        }
        if (is_bool($value)) {
            return [true, $value];
        }

        $norm = mb_strtoupper(trim((string) $value));
        if (in_array($norm, ['1', 'SI', 'SÍ', 'S', 'TRUE', 'VERDADERO', 'V'], true)) {
            return [true, true];
        }
        if (in_array($norm, ['0', 'NO', 'N', 'FALSE', 'FALSO', 'F'], true)) {
            return [true, false];
        }

        return [false, null];
    }

    private function asegurarConexionActiva(?string $connection = null): void
    {
        try {
            DB::connection($connection)->select('SELECT 1');
        } catch (\Throwable $e) {
            DB::purge($connection);
            DB::reconnect($connection);
        }
    }

    private function getValidationRules($id = null)
    {
        return [
            'cedula'                    => 'required|string|max:15|unique:mae_asociados,cedula,' . $id,
            'nombre1'                   => 'required|string|max:100',
            'nombre2'                   => 'nullable|string|max:100',
            'apellido1'                 => 'required|string|max:100',
            'apellido2'                 => 'nullable|string|max:100',
            'fecha_nacimiento'          => 'nullable|date',
            'lugar_expedicion_cedula'   => 'nullable|string|max:50',
            'fecha_expedicion'          => 'nullable|date',
            'estado_civil'              => 'nullable|string|max:20',
            'correo_pastor'             => 'nullable|email|max:100',
            'celular_pastor'            => 'nullable|string|max:15',
            'whatsapp'                  => 'nullable|string|max:15',
            'fecha_afiliacion'          => 'nullable|date',
            'distrito_actual'           => 'nullable|string|max:50|exists:MaeDistritos,COD_DIST',
            'ciudad_distrito'           => 'nullable|string|max:100|exists:geo_ciudades,id_ciudad',
            'direccion_distrito'        => 'nullable|string|max:100',
            'estado_pastor'             => 'nullable|string|max:20',
            'especificacion'            => 'nullable|string|max:50',
            'licencia'                  => 'nullable|string|max:30',
            'pais'                      => 'nullable|string|max:30',
            'iglesia_actual'            => 'nullable|string|max:100',
            'cedula_esposa'             => 'nullable|string|max:15',
            'nombre_esposa'             => 'nullable|string|max:100',
            'correo_esposa'             => 'nullable|email|max:100',
            'celular_esposa'            => 'nullable|string|max:15',
            'doc_formulario_afiliacion' => 'nullable|string|max:20',
            'doc_autorizacion_datos'    => 'nullable|string|max:20',
            'doc_cedula_pastor'         => 'nullable|string|max:20',
            'doc_cedula_esposa'         => 'nullable|string|max:20',
            'doc_licencia_pastoral'     => 'nullable|string|max:20',
            'doc_registro_matrimonio'   => 'nullable|string|max:20',
            'doc_id_hijos'              => 'nullable|string|max:20',
            'ubicacion_ecm_link'        => 'nullable|url|max:255',
            'radicado'                  => 'nullable|string|max:20',
            'ubicacion_carpeta'         => 'nullable|string|max:30',
            'numero_caja'               => 'nullable|string|max:20',
            'cantidad_folios'           => 'nullable|integer|min:0',
            'fecha_ingreso_archivo'     => 'nullable|date',
            'estado_conservacion'       => 'nullable|string|max:30',
            'custodia_actual'           => 'nullable|string|max:50',
            'observaciones_archivo'     => 'nullable|string',
            'observaciones_generales'   => 'nullable|string',
            'estado'                    => 'nullable|string|max:20',
        ];
    }

    public function validarEstadosTerceros()
    {
        $asociados = MaeAsociado::with(['tercero:cod_ter,estado'])
            ->select('id', 'cedula', 'nombre1', 'nombre2', 'apellido1', 'apellido2', 'estado', 'estado_pastor')
            ->get();

        $diferenciasEstado = [];
        $iguales = 0;
        $sinTercero = 0;

        foreach ($asociados as $asociado) {
            if (!$asociado->tercero) {
                $sinTercero++;
                continue;
            }

            $rawEstado = trim((string) ($asociado->tercero->estado ?? ''));
            $normalizado = $this->normalizarEstadoTercero($rawEstado);

            if ($normalizado === null) {
                $sinTercero++;
                continue;
            }

            if ((string) $asociado->estado === $normalizado) {
                $iguales++;
            } else {
                $diferenciasEstado[] = [
                    'cedula'             => $asociado->cedula,
                    'nombre'             => $asociado->nombre_completo,
                    'estado_actual'      => $asociado->estado,
                    'estado_tercero_raw' => $rawEstado,
                    'estado_normalizado' => $normalizado,
                ];
            }
        }

        $resumenEstados = [
            'diferencias' => count($diferenciasEstado),
            'sin_tercero' => $sinTercero,
            'iguales'     => $iguales,
        ];

        $conteoEstados = $this->calcularConteoEstadosTerceros();

        return view('asociados.excel-sync', compact('diferenciasEstado', 'resumenEstados', 'conteoEstados'));
    }

    public function actualizarEstadosTerceros(Request $request)
    {
        $request->validate([
            'alcance' => 'required|in:diferencias,todos',
        ]);

        set_time_limit(0);
        DB::disableQueryLog();

        $actualizados = 0;

        try {
            MaeAsociado::with(['tercero:cod_ter,estado'])
                ->select('id', 'cedula', 'estado', 'estado_pastor')
                ->chunkById(200, function ($lote) use ($request, &$actualizados) {
                    $this->asegurarConexionActiva(null);
                    DB::beginTransaction();

                    foreach ($lote as $asociado) {
                        if (!$asociado->tercero) {
                            continue;
                        }

                        $rawEstado = trim((string) ($asociado->tercero->estado ?? ''));
                        $normalizado = $this->normalizarEstadoTercero($rawEstado);

                        if ($normalizado === null) {
                            continue;
                        }

                        if ($request->alcance === 'diferencias' && (string) $asociado->estado === $normalizado) {
                            continue;
                        }

                        $asociado->estado = $normalizado;
                        $asociado->aplicarSimetriaEstados();
                        $asociado->saveQuietly();
                        $actualizados++;
                    }

                    DB::commit();
                });

            return redirect()->route('asociados.sincronizar.index')
                ->with('success', "Actualización completada: {$actualizados} expediente(s) sincronizaron su estado desde MaeTerceros.");
        } catch (\Throwable $e) {
            try {
                if (DB::transactionLevel() > 0) {
                    DB::rollBack();
                }
            } catch (\Throwable $rollbackEx) {
                Log::warning('No se pudo ejecutar rollBack en actualizarEstadosTerceros: ' . $rollbackEx->getMessage());
            }

            Log::error('Error actualizando estados desde MaeTerceros: ' . $e->getMessage());

            return back()->with('error', 'No se pudieron actualizar los estados: ' . $e->getMessage());
        }
    }

    private function calcularConteoEstadosTerceros(): array
    {
        $asociados = MaeAsociado::with(['tercero:cod_ter,estado'])
            ->select('id', 'cedula', 'estado', 'estado_pastor')
            ->get();

        $diferencias = 0;
        $conTerceroValido = 0;

        foreach ($asociados as $asociado) {
            if (!$asociado->tercero) {
                continue;
            }

            $rawEstado = trim((string) ($asociado->tercero->estado ?? ''));
            $normalizado = $this->normalizarEstadoTercero($rawEstado);

            if ($normalizado === null) {
                continue;
            }

            $conTerceroValido++;

            if ((string) $asociado->estado !== $normalizado) {
                $diferencias++;
            }
        }

        return [
            'diferencias' => $diferencias,
            'todos'       => $conTerceroValido,
        ];
    }

    private function normalizarEstadoTercero(string $valor): ?string
    {
        $upper = strtoupper(trim($valor));

        if ($upper === '') {
            return null;
        }

        if (in_array($upper, ['A', 'ACTIVO', 'ACTIVA', '1', 'TRUE', 'V', 'VIGENTE'], true)) {
            return 'Activo';
        }

        if (in_array($upper, ['I', 'INACTIVO', 'INACTIVA', '0', 'FALSE', 'RETIRADO', 'SUSPENDIDO'], true)) {
            return 'Inactivo';
        }

        return ucfirst(mb_strtolower($valor));
    }
}
