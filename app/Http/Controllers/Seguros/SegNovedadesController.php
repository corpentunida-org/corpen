<?php

namespace App\Http\Controllers\Seguros;

use App\Http\Controllers\Controller;
use App\Models\Seguros\SegBeneficios;
use App\Models\Seguros\SegCondicion;
use App\Models\Seguros\SegNovedades;
use App\Models\Seguros\SegAsegurado;
use App\Models\Seguros\SegPlan;
use App\Models\Seguros\SegPoliza;
use App\Models\Seguros\SegCambioEstadoNovedad;
use App\Models\Seguros\SegBeneficiario;
use App\Http\Controllers\Exequial\ComaeTerController;
use App\Models\Maestras\MaeTerceros;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\AuditoriaController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ExcelExport;

class SegNovedadesController extends Controller
{
    private function auditoria($accion)
    {
        $auditoriaController = app(AuditoriaController::class);
        $auditoriaController->create($accion, 'SEGUROS');
    }
    public function index(Request $request)
    {
        $estado = $request->query('estado', 'nuevas');
        $colecciones = [
            'nuevas' => SegNovedades::where('estado', 1)
                ->with(['tercero', 'cambiosEstado.userrelation:id,name', 'beneficiario'])
                ->get(),
            'radicado' => SegNovedades::where('estado', 2)
                ->with(['tercero', 'cambiosEstado.userrelation:id,name'])
                ->get(),
            'complementos' => SegNovedades::where('estado', 5)
                ->with(['tercero', 'cambiosEstado.userrelation:id,name'])
                ->get(),
            'aprobado' => SegNovedades::where('estado', 3)
                ->with(['tercero', 'cambiosEstado.userrelation:id,name'])
                ->latest('created_at')
                ->get(),
            'rechazado' => SegNovedades::where('estado', 4)
                ->with(['tercero', 'cambiosEstado.userrelation:id,name'])
                ->get(),
        ];

        $data = $colecciones[$estado] ?? $colecciones['nuevas'];
        return view('seguros.novedades.index', compact('data', 'estado'));
    }

    public function create()
    {

        return view('seguros.novedades.create');
    }

    public function show(Request $request)
    {
        $id = $request->query('a');
        $isactive = SegPoliza::where('seg_asegurado_id', $id)->where('seg_convenio_id', '23055455')->first();
        if (!$isactive || !$isactive->active) {
            return back()->with('error', 'La póliza no existe o está inactiva.');
        }
        $asegurado = SegAsegurado::where('cedula', $id)
            ->with(['tercero', 'terceroAF', 'polizas.plan'])
            ->first();
        $edad = date_diff(date_create($asegurado->tercero_preferido->fec_nac), date_create('today'))->y;
        $idcondicion = app(SegPlanController::class)->getCondicion($edad);
        $planes = SegPlan::where('condicion_corpen', $idcondicion)
            ->where('vigente', true)
            ->with(['convenio'])
            ->get();

        $condicion = SegCondicion::where('id', $idcondicion)->first(['descripcion']);
        $tab = $request->activeTab ?? 'generalTab';
        $grupoFamiliar = SegAsegurado::where('Titular', $asegurado->titular)->with('tercero', 'polizas.plan.coberturas')->get();
        $totalPrima = DB::table('SEG_polizas')->whereIn('seg_asegurado_id', $grupoFamiliar->pluck('cedula'))->sum('valor_prima');
        $totalPrimaCorpen = DB::table('SEG_polizas')->whereIn('seg_asegurado_id', $grupoFamiliar->pluck('cedula'))->sum('primapagar');
        //$reclamaciones = SegReclamaciones::where('cedulaAsegurado', $asegurado->cedula)->with(['cobertura', 'diagnostico'])->get();
        return view('seguros.novedades.create', compact('asegurado', 'planes', 'condicion', 'grupoFamiliar', 'totalPrima', 'totalPrimaCorpen'))->with('activeTab', $tab);
    }

    public function store(Request $request)
    {
        // Reactivada (estaba comentada, sin ninguna restricción de tipo/tamaño de archivo).
        // 'nullable' en vez del 'required' original: el código de abajo ya trata el archivo
        // como opcional (solo lo procesa si hasFile('formulario_nov')), así que exigirlo
        // rompería el alta de novedades sin formulario adjunto.
        // Límite 10 MB (antes 2 MB): los formularios escaneados suelen pasar de 2 MB y el rechazo
        // era silencioso — la página volvía a otra pestaña con el formulario vacío.
        $request->validate([
            'formulario_nov' => 'nullable|mimes:pdf|max:10240',
        ], [
            'formulario_nov.mimes'    => 'El formulario debe ser un archivo PDF.',
            'formulario_nov.max'      => 'El formulario no puede pesar más de 10 MB.',
            'formulario_nov.uploaded' => 'No se pudo subir el formulario: revisa que sea un PDF de máximo 10 MB.',
        ]);

        // 2. MANEJO DEL ARCHIVO
        $formulario = null;
        if ($request->hasFile('formulario_nov')) {
            $formulario = $request->file('formulario_nov');
        }
        // 3. OBTENER EL PLAN
        $plan = SegPlan::findOrFail($request->planid);
        // 4. CREAR LA NOVEDAD PRINCIPAL
        $novedad = SegNovedades::create([
            'id_poliza' => $request->id_poliza ?? null,
            'id_asegurado' => $request->asegurado,
            'tipo' => $request->tipoNovedad,
            'estado' => $request->estado ?? 1,
            'id_plan' => $plan->id,
            'valorAsegurado' => $plan->valor,
            'primaAseguradora' => $plan->prima_aseguradora,
            'primaCorpen' => $request->primacorpen,
            'extraprima' => $request->extra_prima,
        ]);
        // 5. GUARDAR ARCHIVO EN S3 SI EXISTE
        if ($formulario) {
            // store() (no put()): put() devuelve un booleano, no la ruta real del archivo.
            $ruta = $formulario->store('corpentunida/seguros_vida/' . $novedad->id, 's3');
            $novedad->update(['formulario' => $ruta]);
        }
        // 6. REGISTRAR EL CAMBIO DE ESTADO (AUDITORÍA INTERNA)
        SegCambioEstadoNovedad::create([
            'novedad' => $novedad->id,
            'estado' => $request->estado ?? 1,
            'observaciones' => strtoupper($request->observaciones),
            'fechaInicio' => Carbon::now()->toDateString(),
            'user_created' => auth()->user()->id
        ]);
        // 7. LÓGICA SEGÚN EL TIPO DE NOVEDAD

        if ($request->tipoNovedad === '1') {
            $accion = 'modificacion en poliza  ' . $request->id_poliza . ' Asegurado ' . \App\Http\Controllers\AuditoriaController::refTercero($request->asegurado) . ' novedad ID ' . $novedad->id;
        } elseif ($request->tipoNovedad === '2') {
            /*$controllerapi = new ComaeTerController();
            $terapi = $controllerapi->show($request->asegurado);
            if ($terapi->getStatusCode() === 404) {
                return redirect()->back()->with('error', 'La cédula ingresada no coincide con ningún documento en base de datos de SiaSoft.');
            }*/

            // 1. Convertimos todo a mayúsculas
            $nom1 = strtoupper($request->ternom1);
            $nom2 = strtoupper($request->ternom2);
            $apl1 = strtoupper($request->terapl1);
            $apl2 = strtoupper($request->terapl2);

            // 2. Concatenamos: Apellido 1 + Apellido 2 + Nombre 1 + Nombre 2
            // Usamos un array y array_filter para omitir los campos vacíos (por ejemplo, si no tiene segundo nombre)
            $partesNombre = array_filter([$apl1, $apl2, $nom1, $nom2]);
            $nombreCompleto = implode(' ', $partesNombre);

            // ========================================================
            // 🛑 DEPURADOR (DUMP AND DIE)
            // ========================================================
            // Esto imprimirá los datos en pantalla y detendrá el proceso
            /* dd([
                'Nombres Separados' => [
                    'Primer Apellido' => $apl1,
                    'Segundo Apellido' => $apl2,
                    'Primer Nombre' => $nom1,
                    'Segundo Nombre' => $nom2,
                ],
                'Nombre Completo Generado' => $nombreCompleto,
                'Todo el Request (Para ver qué más llegó)' => $request->all()
            ]); */
            // ========================================================

            // Verificamos si el tercero ya existe en la base de datos
            $terceroontable = MaeTerceros::where('cod_ter', $request->asegurado)->exists();

            // Si no existe, lo creamos usando el nombre concatenado que recibimos del JS
            if (!$terceroontable) {
                $terceroontable = MaeTerceros::create([
                    'cod_ter' => $request->asegurado,
                    'nom_ter' => $nombreCompleto,
                    'apl1'    => $apl1,
                    'apl2'    => $apl2,
                    'nom1'    => $nom1,
                    'nom2'    => $nom2,
                    'fec_nac' => $request->fechaNacimiento,
                    'tel1'    => $request->tertelefono,
                    'sexo'    => $request->tergenero,
                    'cod_dist'=> $request->terdistrito,
                ]);
            } else {
                $terceroontable = MaeTerceros::where('cod_ter', $request->asegurado)->first();
            }

            // Verificamos si ya está registrado como Asegurado
            $aseguradontable = SegAsegurado::where('cedula', $terceroontable->cod_ter)->first();
            if (!$aseguradontable) {
                // Evaluamos si es titular o beneficiario/afiliado
                if ($request->estitular === '1') {
                    $asegurado = SegAsegurado::create([
                        'cedula' => $terceroontable->cod_ter,
                        'parentesco' => 'AF',
                        'titular' => $terceroontable->cod_ter,
                    ]);
                } else {
                    $asegurado = SegAsegurado::create([
                        'cedula' => $terceroontable->cod_ter,
                        'parentesco' => $request->parentesco,
                        'titular' => $request->titularasegurado,
                    ]);
                }
            }
            $accion = 'TERCERO CREADO ' . \App\Http\Controllers\AuditoriaController::refTercero($terceroontable->cod_ter) . ' para la novedad ID ' . $novedad->id;
        }
        // 8. REGISTRO DE AUDITORÍA GLOBAL Y REDIRECCIÓN
        $this->auditoria($accion);
        return redirect()->route('seguros.novedades.index')->with('success', 'Novedad registrada correctamente');
    }

    public function verArchivo($id)
    {
        $novedad = SegNovedades::findOrFail($id);
        if (!$novedad->formulario || !Storage::exists($novedad->formulario)) {
            abort(404);
        }
        return response()->file(storage_path('app/' . $novedad->formulario));
    }

    public function edit($id)
    {
        $actividadnov = SegCambioEstadoNovedad::where('novedad', $id)->with('estadosname')->get();
        $novedad = SegNovedades::with(['poliza', 'estadoNovedad', 'cambiosEstado'])->findOrFail($id);
        if ($novedad->estado != 1) {
            $editar = false;
            $planesGrupo = SegPlan::where('id', $novedad->id_plan)->get();
            return view('seguros.novedades.edit', compact('novedad', 'editar', 'actividadnov','planesGrupo'))->with('error', 'La novedad no esta en estado nueva solicitud. No se puede editar.');
            //return back()->with('error', 'La novedad no esta en estado nueva solicitud. No se puede editar.');
        }
        if ($novedad->tipo == 4) {
            return redirect()->route('seguros.beneficiario.edit', $novedad->beneficiario_id);
            //return redirect()->route('seguros.novedades.index')->with('error', 'La novedad de ingresar beneficiario no se puede editar.');
        }
        $planBase = SegPlan::findOrFail($novedad->id_plan);
        $planesGrupo = SegPlan::where('seg_convenio_id', $planBase->seg_convenio_id)->where('condicion_id', $planBase->condicion_id)->get();
        $editar = true;
        return view('seguros.novedades.edit', compact('novedad', 'editar', 'actividadnov','planesGrupo'));
    }

    public function update(Request $request, $id)
    {
        if ($request->has('individual') || $request->individual) {
            $novedad = SegNovedades::findOrFail($id);
            $novedad->update([
                'primaAseguradora' => $request->primaAseguradora,
                'primaCorpen' => $request->primaPagar,
                'extraprima' => $request->extraprima,
                'id_plan' => $request->id_plan,
                'valorAsegurado' => $request->valAsegurado,
            ]);
            $segcambionov = SegCambioEstadoNovedad::create([
                'novedad' => $id,
                'estado' => $request->estado,
                'observaciones' => $request->observaciones,
                'fechaInicio' => Carbon::now()->toDateTimeString(),
                'user_created' => auth()->user()->id
            ]);
            $this->auditoria('SE EDITO UNA NOVEDAD, ID: ' . $id, ' CAMBIO NOVEDAD ID: ' . $segcambionov->id);
            return redirect()->route('seguros.novedades.index')->with('success', 'Se actualizó correctamente la novedad.');
        } else {
            foreach ($request->ids as $id) {
                $novedad = SegNovedades::findOrFail($id);
                if ($request->estado == 3) {
                    if ($novedad->tipo == 1) {
                        $poliza = SegPoliza::findOrFail($novedad->id_poliza);
                        $poliza->update([
                            'valor_prima' => $novedad->primaAseguradora,
                            'seg_plan_id' => $novedad->id_plan,
                            'extra_prima' => $novedad->extraprima,
                            'primapagar' => $novedad->primaCorpen,
                            'valor_asegurado' => $novedad->valorAsegurado,
                        ]);
                    } elseif ($novedad->tipo == 2) {
                        SegPoliza::create([
                            'seg_convenio_id' => '23055455',
                            'seg_asegurado_id' => $novedad->id_asegurado,
                            'seg_plan_id' => $novedad->id_plan,
                            'valor_prima' => $novedad->primaAseguradora,
                            'extra_prima' => $novedad->extraprima,
                            'primapagar' => $novedad->primaCorpen,
                            'valor_asegurado' => $novedad->valorAsegurado,
                            'active' => true,
                            'fecha_inicio' => Carbon::now()->toDateTimeString(),
                        ]);
                    } elseif ($novedad->tipo == 3) {
                        $poliza = SegPoliza::findOrFail($novedad->id_poliza);
                        $poliza->update(['active' => false, 'fecha_fin' => Carbon::now()->toDateTimeString()]);
                        if ($novedad->eliminargrupofamiliar) {
                            $cedulas = SegAsegurado::where('Titular', $novedad->id_asegurado)
                                ->whereDoesntHave('reclamacion', function ($q) {
                                    $q->where('finReclamacion', false);
                                })
                                ->whereHas('polizas', function ($q) {
                                    $q->where('active', 1);
                                })
                                ->pluck('cedula');

                            SegPoliza::whereIn('seg_asegurado_id', $cedulas)
                                ->where('active', 1)
                                ->update(['active' => false, 'fecha_fin' => now()]);
                        }
                    } elseif ($novedad->tipo == 4) {
                        $beneficiario = SegBeneficiario::findOrFail($novedad->beneficiario_id);
                        $beneficiario->update(['activo' => 1]);
                    }
                }
                $novedad->update([
                    'estado' => $request->estado,
                ]);
                SegCambioEstadoNovedad::create([
                    'novedad' => $id,
                    'estado' => $request->estado,
                    'observaciones' => strtoupper($request->observaciones),
                    'fechaInicio' => Carbon::now()->toDateTimeString(),
                    'fechaCierre' => Carbon::now()->toDateTimeString(),
                    'user_created' => auth()->user()->id
                ]);
                $this->auditoria('SE ACTUALIZO EL ESTADO NOVEDAD, ID: ' . $novedad->id);
            }
            return redirect()->route('seguros.novedades.index')->with('success', 'Se actualizó correctamente el cambio de estado.');
        }
    }
    public function destroy(Request $request, $id)
    {
        //registrar una novedad de retiro
        // Reactivada por el mismo motivo que en store(): 'nullable' porque el archivo se sigue
        // tratando como opcional más abajo.
        // Límite 10 MB (antes 2 MB): los formularios escaneados suelen pasar de 2 MB y el rechazo
        // era silencioso — la página volvía a otra pestaña con el formulario vacío.
        $request->validate([
            'formulario_nov' => 'nullable|mimes:pdf|max:10240',
        ], [
            'formulario_nov.mimes'    => 'El formulario debe ser un archivo PDF.',
            'formulario_nov.max'      => 'El formulario no puede pesar más de 10 MB.',
            'formulario_nov.uploaded' => 'No se pudo subir el formulario: revisa que sea un PDF de máximo 10 MB.',
        ]);
        $formulario = null;
        if ($request->hasFile('formulario_nov')) {
            // store() (no put()): put() devuelve un booleano, no la ruta real del archivo.
            $formulario = $request->file('formulario_nov')->store('corpentunida/seguros_vida/novedades/' . $id, 's3');
        }
        $novedad = SegNovedades::create([
            'id_poliza' => $request->id_poliza,
            'id_asegurado' => $id,
            'tipo' => $request->tipoNovedad,
            'estado' => 1,
            'id_plan' => $request->planid,
            'formulario' => $formulario,
            'eliminargrupofamiliar' => $request->retiroPastor === 'retirarTodos',
        ]);
        SegCambioEstadoNovedad::create([
            'novedad' => $novedad->id,
            'estado' => $request->estado,
            'observaciones' => strtoupper($request->observacionretiro),
            'fechaIncio' => Carbon::now()->toDateTimeString(),
            'user_created' => auth()->user()->id
        ]);

        return redirect()->route('seguros.novedades.index')->with('success', 'Novedad registrada correctamente');
    }
    
    /* Soft Deletes (Borrados Lógicos) */
    public function eliminar($id)
    {
        // 1. Buscamos la novedad
        $novedad = SegNovedades::findOrFail($id);

        // 2. Al ejecutar delete(), Laravel automáticamente llena el 'deleted_at'
        // porque le pusimos el trait SoftDeletes al modelo.
        $novedad->delete();

        // 3. Dejamos rastro en la auditoría
        $this->auditoria('SE ELIMINÓ (OCULTÓ) LA NOVEDAD, ID: ' . $id);

        // 4. Recargamos la página con un mensaje de éxito
        return redirect()->back()->with('success', 'El registro fue eliminado correctamente.');
    }

    public function descargarexcel()
    {
        $datos = SegNovedades::where('estado', '!=', 3)
            ->with(['tercero', 'cambiosEstado', 'asegurado'])
            ->get();
        //dd($datos);
        $headings = ['CEDULA', 'NOMBRE', 'FECHA NACIMIENTO', 'EDAD', 'FECHA SOLICITUD', 'TIPO NOVEDAD', 'VALOR ASEGURADO SOLICITADO', 'GENERO', 'PARENTESCO', 'OBSERVACIONES'];
        $datosFormateados = $datos->map(function ($item) {
            $fechaNacimiento = Carbon::parse($item->fecha_nacimiento);
            return [
                'cedula' => $item->id_asegurado,
                'nombre' => $item->nombre_tercero ?? '',
                'fecha_nacimiento' => $fechaNacimiento->format('d/m/Y'),
                'edad' => $item->edad,
                'fecha_solicitud' => $item->created_at ? $item->created_at->format('d/m/Y') : '',
                'tipo_novedad' => $item->tipoNovedad->nombre ?? '',
                'valor_asegurado' => $item->valorAsegurado ?? 0,
                'genero' => $item->tercero->sexo ?? '',
                'parentesco' => $item->asegurado->parentesco ?? '',
                'observaciones' => $item->cambiosEstado->last()->observaciones ?? '',
            ];
        });
        return Excel::download(new ExcelExport($datosFormateados, $headings), date('Y-m-d') . ' NOVEDADES.xlsx');
    }
}
