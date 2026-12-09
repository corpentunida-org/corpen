<?php

namespace App\Http\Controllers\Seguros;

use App\Http\Controllers\Controller;
use App\Models\Maestras\MaeTerceros;
use App\Models\Seguros\SegBeneficios;
use App\Models\Seguros\SegPoliza;
use App\Models\Seguros\SegBeneficiario;
use App\Models\Seguros\SegNovedades;
use App\Models\Seguros\SegTercero;
use App\Models\Seguros\SegAsegurado;
use App\Models\Seguros\SegReclamaciones;
use App\Models\Seguros\SegPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\AuditoriaController;
use Carbon\Carbon;
use App\Imports\ExcelImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Controllers\Exequial\ComaeTerController;
use App\Imports\PolizasImport;
use App\Imports\ExcelExport;

class SegPolizaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    private function auditoria($accion)
    {
        $auditoriaController = app(AuditoriaController::class);
        $auditoriaController->create($accion, 'SEGUROS');
    }

    public function index()
    {
        $update = SegAsegurado::where('parentesco', 'AF')->paginate(7);
        return view('seguros.polizas.index', compact('update'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('seguros.polizas.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $terceroontable = SegTercero::where('cedula', $request->tercedula)->exists();
        if ($terceroontable) {
            return redirect()->route('seguros.poliza.create')->withInput()->with('error', 'Ya existe un tercero con la cédula ingresada');
        }
        // El tercero debe existir: en la Maestra de Terceros (de ahí toman el nombre la póliza y el
        // asegurado; vale para pastores, músicos, empleados…) o, si no está ahí, en Siasoft
        // (/api/Pastors, que solo reconoce pastores). Si no aparece en ninguno, el usuario puede
        // elegir agregarlo a la Maestra con los datos del formulario (agregar_tercero=1).
        $siasoft = null;
        if (!MaeTerceros::where('cod_ter', $request->tercedula)->exists()
            && ($siasoft = $this->consultarSiasoft($request->tercedula))['codigo'] !== 200) {
            if (!$request->boolean('agregar_tercero')) {
                return redirect()->route('seguros.poliza.create')->withInput()
                    ->with('tercero_inexistente', true)
                    ->with('error', "Tercero inexistente: la cédula {$request->tercedula} no está en la Maestra de Terceros"
                        . ($siasoft['codigo'] === 503
                            ? ' y no se pudo consultar Siasoft (el token de autenticación venció o es inválido; avisa a Sistemas).'
                            : ' ni como pastor o músico en Siasoft.'));
            }
            $request->validate([
                'ter_nom1' => 'required|string|max:60', 'ter_nom2' => 'nullable|string|max:60',
                'ter_apl1' => 'required|string|max:60', 'ter_apl2' => 'nullable|string|max:60',
                'fechaNacimiento' => 'required|date|before:today',
            ], [
                'ter_nom1.required' => 'Para agregar el tercero falta el primer nombre.',
                'ter_apl1.required' => 'Para agregar el tercero falta el primer apellido.',
                'fechaNacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            ]);
            $partes = array_map(fn ($v) => mb_strtoupper(trim((string) $v)), $request->only('ter_nom1', 'ter_nom2', 'ter_apl1', 'ter_apl2'));
            $maestra = MaeTerceros::create([
                'cod_ter'  => $request->tercedula,
                'nom_ter'  => implode(' ', array_filter([$partes['ter_apl1'], $partes['ter_apl2'], $partes['ter_nom1'], $partes['ter_nom2']])),
                'nom1'     => $partes['ter_nom1'],
                'nom2'     => $partes['ter_nom2'] ?: null,
                'apl1'     => $partes['ter_apl1'],
                'apl2'     => $partes['ter_apl2'] ?: null,
                'fec_nac'  => $request->fechaNacimiento,
                'tel1'     => $request->tertelefono,
                'sexo'     => $request->tergenero,
                'cod_dist' => $request->terdistrito,
            ]);
            $this->auditoria('TERCERO AGREGADO A MAESTRA DESDE PÓLIZA ' . \App\Http\Controllers\AuditoriaController::refTercero($maestra->cod_ter));
        }

        $tercero = SegTercero::create([
            'cedula' => $request->tercedula,
            'nombre' => strtoupper($request->ternombre),
            'fechaNacimiento' => $request->fechaNacimiento,
            'telefono' => $request->tertelefono,
            'genero' => $request->tergenero,
            'distrito' => $request->terdistrito,
        ]);
        if ($request->estitular === '1') {
            $asegurado = SegAsegurado::create([
                'cedula' => $tercero->cedula,
                'parentesco' => 'AF',
                'titular' => $tercero->cedula,
            ]);
        } else {
            $asegurado = SegAsegurado::create([
                'cedula' => $tercero->cedula,
                'parentesco' => $request->parentesco,
                'titular' => $request->titularasegurado,
            ]);
        }
        
        // Reactivado: estaba comentado (regresión, no algo desactivado a propósito — el
        // formulario create.blade.php sigue pidiendo todos estos campos como obligatorios:
        // selectPlanes, valorpagaraseguradora, etc.) y el código de abajo (auditoria/redirect)
        // ya hacía referencia a $poliza como si existiera, así que también estaba roto.
        // Columnas y modelos verificados contra el esquema real antes de reactivar.
        $plan = SegPlan::find($request->selectPlanes);
        $valorPrimaFinal = $plan->prima_aseguradora;
        if ($request->extra_prima !== null && $request->extra_prima != 0) {
            $valorPrimaFinal += ($plan->prima_aseguradora * $request->extra_prima) / 100;
        }
        $poliza = SegPoliza::create([
            'seg_asegurado_id' => $asegurado->cedula,
            'seg_convenio_id' => substr((string) $plan->seg_convenio_id, 4),
            'active' => true,
            'fecha_inicio' => Carbon::now()->toDateString(),
            'seg_plan_id' => $request->selectPlanes,
            'valor_asegurado' => $plan->valor,
            'valor_prima' => $valorPrimaFinal,
            'extra_prima' => $request->extra_prima,
            'descuento' => $request->desval,
            'descuentopor' => $request->despor,
            'valorpagaraseguradora' => $request->valorpagaraseguradora,
        ]);
        if ($request->agregarbene) {
            SegBeneficios::create([
                'cedulaAsegurado' => $asegurado->cedula,
                'poliza' => $poliza->id,
                'porcentajeDescuento' => $request->despor,
                'valorDescuento' => $request->desval,
            ]);
        }

        $this->auditoria('TERCERO CREADO ' . \App\Http\Controllers\AuditoriaController::refTercero($tercero->cedula));
        $this->auditoria('ASEGURADO CREADO ' . \App\Http\Controllers\AuditoriaController::refTercero($asegurado->cedula));
        $this->auditoria('POLIZA CREADA ID ' . $poliza->id);

        return redirect()
            ->route('seguros.poliza.show', ['poliza' => 1, 'id' => $tercero->cedula])
            ->with('success', 'Se creó correctamente la póliza');
    }

    /** Siasoft (/api/Pastors): codigo 200 = encontrado, 404 = no está, 503 = no se pudo consultar. */
    private function consultarSiasoft(string $cedula): array
    {
        // app(): ComaeTerController exige ExequialApiService en su constructor.
        $r = app(ComaeTerController::class)->show($cedula);

        return ['codigo' => $r->getStatusCode(), 'nombre' => $r->getStatusCode() === 200 ? ($r->getData(true)['name'] ?? null) : null];
    }

    /**
     * Consulta rápida para el formulario de póliza: primero la Maestra de Terceros y, si no está
     * ahí, Siasoft. siasoft: 'encontrado' | 'no_encontrado' | 'sin_conexion' | null (no se consultó).
     */
    public function terceroMaestra(string $cedula)
    {
        $t = MaeTerceros::where('cod_ter', $cedula)->first(['cod_ter', 'nom_ter', 'fec_nac', 'tel1', 'sexo']);
        $siasoft = $t ? null : $this->consultarSiasoft($cedula);

        return response()->json([
            'existe'     => (bool) $t || $siasoft['codigo'] === 200,
            'origen'     => $t ? 'maestra' : ($siasoft['codigo'] === 200 ? 'siasoft' : null),
            'siasoft'    => $siasoft === null ? null : match ($siasoft['codigo']) { 200 => 'encontrado', 503 => 'sin_conexion', default => 'no_encontrado' },
            'nombre'     => $t?->nom_ter ?? ($siasoft['nombre'] ?? null),
            'fec_nac'    => $t?->fec_nac ? \Carbon\Carbon::parse($t->fec_nac)->format('Y-m-d') : null,
            'telefono'   => $t?->tel1,
            'en_seguros' => SegTercero::where('cedula', $cedula)->exists(),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $id = $request->input('id');
        $poliza = SegPoliza::where('seg_asegurado_id', $id)
            ->with(['tercero', 'asegurado', 'asegurado.terceroAF', 'plan.condicion', 'plan.coberturas', 'esreclamacion.estadoReclamacion'])
            ->first();
        if (!$poliza) {
            return redirect()->route('seguros.poliza.index')->with('warning', 'No se encontró la cédula como asegurado de una poliza');
        }

        // 1. AGREGA ESTA NUEVA VALIDACIÓN AQUÍ
        if (!$poliza->asegurado) {
            return redirect()->route('seguros.poliza.index')->with('warning', 'La póliza existe pero no tiene un asegurado relacionado en la base de datos.');
        }

        // 2. Ahora es seguro acceder a la propiedad titular
        $titularCedula = $poliza->asegurado->titular;
        $grupoFamiliar = SegAsegurado::where('Titular', $titularCedula)
            ->whereDoesntHave('reclamacion', function ($q) {
                $q->where('finReclamacion', false);
            })
            ->whereHas('polizas', function ($q) {
                $q->where('active', 1);
            })
            ->with('tercero', 'polizas.plan.coberturas')
            ->get();

        $totalPrima = DB::table('SEG_polizas')->whereIn('seg_asegurado_id', $grupoFamiliar->pluck('cedula'))->sum('valor_prima');

        if ($poliza->asegurado->parentesco === 'AF') {
            $primaAseguradora = DB::table('SEG_polizas')->whereIn('seg_asegurado_id', $grupoFamiliar->pluck('cedula'))->sum('primapagar');
            if ($poliza->valorpagaraseguradora != $primaAseguradora) {
                $poliza->update(['valorpagaraseguradora' => $primaAseguradora]);
            }
        }

        $beneficiarios = SegBeneficiario::where('id_asegurado', $id)->where('activo', 1)->with('parentescos')->get();
        $novedades = SegNovedades::where('id_asegurado', $id)->where('id_poliza', $poliza->id)->get();
        $reclamacion = SegReclamaciones::where('cedulaAsegurado', $id)->with('cambiosEstado')->get();

        if (Auth::user()->hasDirectPermission('seguros.poliza.valorpagar')) {
            $beneficios = SegBeneficios::where('cedulaAsegurado', $id)->where('poliza', $poliza->id)->where('active', true)->get();
        } else {
            $beneficios = collect();
        }

        $registrosnov = collect()->merge($novedades)->merge($reclamacion)->merge($beneficios)->sortBy('updated_at')->values();
        return view('seguros.polizas.show', compact('poliza', 'grupoFamiliar', 'totalPrima', 'beneficiarios', 'beneficios', 'registrosnov'));
    }

    /**
     * Show the form for editing the specified resource.
     */

    public function edit(SegPoliza $segPoliza)
    {
        return view('seguros.polizas.edit');
    }


    /**
     * Formulario de carga masiva de pólizas — antes vivía como closure en routes/web.php, lo
     * que impedía usar `route:cache` (Laravel no puede serializar closures).
     */
    public function viewUpload()
    {
        return view('seguros.polizas.upload');
    }

    public function uploadCreate(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        // Variables que se van a llenar en el import
        $failedRows = [];
        $updatedCount = 0;

        // Instancia del import con referencias
        $import = new PolizasImport($failedRows, $updatedCount);

        // Procesar el archivo
        Excel::import($import, $request->file('file'));

        // Redirigir con resultados
        return redirect()
            ->route('seguros.poliza.viewupload')
            ->with('success', "Se actualizaron exitosamente {$updatedCount} registros")
            ->with('failedRows', $failedRows);
    }

    public function listarPolizas()
    {
        $noActualizados = DB::table('seg_polizas_temp_no_match')->get();

        return view('seguros.convenio.listarpolizas', [
            'no_actualizados' => $noActualizados,
        ]);
    }
    public function masivamentenuevoconvenio(Request $request)
    {
        $request->validate([
            'archivo_csv' => 'required|file|mimes:csv,txt',
        ]);

        try {
            DB::beginTransaction();

            $file = $request->file('archivo_csv');

            // Crear tabla temporal si no existe
            DB::statement("
                CREATE TABLE IF NOT EXISTS seg_polizas_temp_no_match (
                    seg_asegurado_id BIGINT UNSIGNED UNIQUE,
                    fecha_novedad DATE,
                    extra_prima INT,
                    seg_plan_id INT,
                    valor_prima BIGINT,
                    valor_asegurado BIGINT,
                    valorpagaraseguradora BIGINT,
                    primapagar BIGINT
                )
            ");

            // Limpiar tabla
            DB::table('seg_polizas_temp_no_match')->truncate();

            // Leer CSV
            $handle = fopen($file->getRealPath(), 'r');

            // Saltar encabezado
            fgetcsv($handle);

            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                DB::table('seg_polizas_temp_no_match')->insertOrIgnore([
                    'seg_asegurado_id' => $data[0] ?? null,
                    'fecha_novedad' => !empty($data[1]) ? $data[1] : null,
                    'extra_prima' => !empty($data[2]) ? $data[2] : 0,
                    'seg_plan_id' => !empty($data[3]) ? $data[3] : 77,
                    'valor_prima' => trim($data[4]) === '' ? null : $data[4],
                    'valor_asegurado' => trim($data[5]) === '' ? null : $data[5],
                    'valorpagaraseguradora' => trim($data[6]) === '' ? null : $data[6],
                    'primapagar' => trim($data[7]) === '' ? null : $data[7],
                ]);
            }

            fclose($handle);

            // ACTUALIZAR POLIZAS
            $updated = DB::affectingStatement("
                UPDATE SEG_polizas p
                INNER JOIN seg_polizas_temp_no_match t
                    ON p.seg_asegurado_id = t.seg_asegurado_id
                SET
                    p.fecha_novedad = t.fecha_novedad,
                    p.extra_prima = t.extra_prima,
                    p.seg_plan_id = t.seg_plan_id,
                    p.valor_prima = t.valor_prima,
                    p.valor_asegurado = t.valor_asegurado,
                    p.valorpagaraseguradora = t.valorpagaraseguradora,
                    p.primapagar = t.primapagar,
                    p.updated_at = NOW()
            ");

            // REGISTROS QUE NO EXISTEN EN POLIZAS
            $noActualizados = DB::select("
                SELECT t.*
                FROM seg_polizas_temp_no_match t
                LEFT JOIN SEG_polizas p
                    ON p.seg_asegurado_id = t.seg_asegurado_id
                WHERE p.seg_asegurado_id IS NULL
            ");

            DB::commit();

            // Guardar en sesión para mostrarlos
            session(['noActualizados' => $noActualizados]);

            return redirect()
                ->route('seguros.poliza.listar-no-actualizadas')
                ->with('success', "Se actualizaron {$updated} pólizas");
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->route('seguros.poliza.listar-no-actualizadas')
                ->with('error', 'Error al procesar el archivo: ' . $e->getMessage());
        }
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        $file = $request->file('file');
        $import = new ExcelImport();
        $rows = Excel::toArray(new ExcelImport(), $request->file('file'))[0];

        $updatedCount = 0;
        $failedRows = [];

        foreach ($rows as $index => $row) {
            try {
                $modeloData = SegPoliza::select('id','seg_asegurado_id','primapagar','valorpagaraseguradora')->with('asegurado')->where('seg_asegurado_id', $row['cod_ter'])->first();

                if (!$modeloData) {
                    throw new \Exception('No existe póliza');
                }

                if (!$modeloData->asegurado) {
                    throw new \Exception('No existe asegurado relacionado');
                }

                $modeloData->update([
                    'primapagar' => $row['deb_mov'],
                    'valorpagaraseguradora' => $row['pagar_aco'] ?? null,
                ]);

                $grupoFamiliar = SegAsegurado::where('Titular', $modeloData->asegurado->titular)->get();

                $primaAseguradora = SegPoliza::whereIn('seg_asegurado_id', $grupoFamiliar->pluck('cedula'))->sum('primapagar');

                $polizaTitular = SegPoliza::where('seg_asegurado_id', $modeloData->asegurado->titular)->first();

                if ($polizaTitular && $polizaTitular->valorpagaraseguradora != $primaAseguradora) {
                    $polizaTitular->update([
                        'valorpagaraseguradora' => $primaAseguradora,
                    ]);
                }

                $updatedCount++;
            } catch (\Throwable $e) {
                $failedRows[] = [
                    'fila' => $index + 1,
                    'cedula' => $row['cod_ter'] ?? null,
                    'error' => $e->getMessage(),
                ];
                continue;
            }
        }
        $this->auditoria('actualizar valor a pagar polizas con carga excel');
        return view('seguros.polizas.edit', [
            'success' => 'Se actualizaron exitosamente ' . $updatedCount . ' registros',
            'failedRows' => $failedRows,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SegPoliza $segPoliza) {}

    public function exportarFormato()
    {
        $headings = ['POLIZA', 'TIP_DOC', 'NUM_DOC', 'NOMBRE', 'GENERO', 'FECHA_NAC', 'PARENTESCO', 'TITULAR', 'VALOR_ASEGURADO', 'EXTRA PRIM', 'PRIMA', 'PRIMA_CORPEN', 'VALOR_TITULAR'];
        return Excel::download(new ExcelExport([], $headings), 'POLIZAS.xlsx');
    }

    public function destroy($poliza, Request $request)
    {
        SegNovedades::create([
            'id_asegurado' => $request->input('aseguradoid'),
            'id_poliza' => $poliza,
            'estado' => 3,
            'id_plan' => true,
            'tipo' => 3,
        ]);

        SegPoliza::where('id', $poliza)->update(['active' => false]);
        $accion = 'cancelar poliza id  ' . $poliza;
        $this->auditoria($accion);
        return redirect()->route('seguros.poliza.index')->with('success', 'Se canceló el plan correctamente');
    }

    public function namesearch(Request $request)
    {
        $name = str_replace(' ', '%', $request->input('id'));
        $asegurados = SegAsegurado::with(['tercero', 'polizas'])
            ->whereHas('tercero', function ($query) use ($name) {
                $query->where('nom_ter', 'like', '%' . $name . '%');
            })
            ->get();
        return view('seguros.polizas.search', compact('asegurados'));
    }

    public function exportcxc()
    {
        $datos = SegPoliza::where('active', true)
            ->with(['tercero', 'asegurado'])
            ->get();
        $headings = ['POLIZA', 'ID', 'NOMBRE', 'NUM DOC', 'FECHA NAC', 'GENERO', 'EDAD', 'DOC AF', 'PARENTESCO', 'FEC NOVEDAD', 'VALOR ASEGURADO', 'EXTRA PRIMA', 'PRIMA PLAN', 'PRIMA CORPEN', 'VALOR TITULAR'];
        $datosFormateados = $datos->map(function ($item) {
            $fechaNacimiento = Carbon::parse($item->fecha_nacimiento);
            return [
                'poliza' => $item->seg_convenio_id,
                'id' => $item->id,
                'nombre' => $item->nombre_tercero ?? ' ',
                'num_doc' => $item->seg_asegurado_id,
                'fecha_nac' => $fechaNacimiento,
                'genero' => $item->genero ?? '',
                'edad' => $fechaNacimiento->age ?? '0',
                'doc_af' => $item->asegurado->titular ?? '',
                'parentesco' => $item->asegurado->parentesco ?? ' ',
                'fec_novedad' => $item->fecha_novedad,
                'valor_asegurado' => $item->valor_asegurado,
                'extra_prima' => $item->extra_prima,
                'prima_plan' => $item->valor_prima ?? '0',
                'prima_corpen' => (int) ($item->primapagar ?: 0),
                'valor_titular' => $item->valorpagaraseguradora ?? '',
            ];
        });
        return Excel::download(new ExcelExport($datosFormateados, $headings), 'DATOS_SEGUROS_VIDA_' . now()->format('Y-m-d') . '.xlsx');
    }

    public function sincronizarValorAcomuladoTitular()
    {
        $totales = DB::table('SEG_asegurados')->join('SEG_polizas', 'SEG_polizas.seg_asegurado_id', '=', 'SEG_asegurados.cedula')->selectRaw('SEG_asegurados.titular, SUM(SEG_polizas.primapagar) as total')->groupBy('SEG_asegurados.titular')->pluck('total', 'SEG_asegurados.titular');
        dd($totales);
        return view('seguros.polizas.upload');
    }
}
