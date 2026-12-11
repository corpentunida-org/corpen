<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Models\Inventario\InvActivo;
use App\Models\Inventario\InvMarca;
use App\Models\Inventario\InvSubgrupo;
use App\Models\Inventario\InvBodega;
use App\Models\Inventario\InvEstado;
use App\Models\Inventario\InvReferencia;
use App\Models\Maestras\MaeMunicipios;
use App\Models\Inventario\InvDetalleCompra;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ActivoController extends Controller
{
    /**
     * Listado principal con filtros de búsqueda en tiempo real
     */
    public function index(Request $request)
    {
        // SE USA EL MOTOR DE FILTROS UNIFICADO PARA MANTENER CONSISTENCIA
        $query = $this->aplicarFiltros($request);

        // Paginación y Obtención de resultados filtrados
        $activos = $query->latest()->paginate(15)->withQueryString();

        // Catalogos
        $bodegas = InvBodega::orderBy('nombre')->get();
        $marcas = InvMarca::orderBy('nombre')->get();
        $subgrupos = InvSubgrupo::orderBy('nombre')->get();

        // Lógica de anidación de estados
        $estados = collect();
        if($request->filled('bodega_id')) {
            $estados = InvEstado::where('id_bodega', $request->bodega_id)
                                ->orderBy('nombre')
                                ->get();
        } else {
            $estados = InvEstado::orderBy('nombre')->get(); 
        }

        // =================================================================
        // 📊 ESTADÍSTICAS PARA EL DASHBOARD (CHART.JS)
        // =================================================================
        
        // 1. Estadísticas de Estados Físicos (Relación directa)
        $statsEstados = InvActivo::select('id_Estado', DB::raw('count(*) as total'))
            ->groupBy('id_Estado')
            ->get()
            ->map(function($item) {
                $estado = InvEstado::find($item->id_Estado);
                $colores = [1 => '#188038', 2 => '#1a73e8', 3 => '#d93025', 4 => '#f9ab00'];
                return [
                    'id' => $item->id_Estado,
                    'label' => $estado ? $estado->nombre : 'N/D',
                    'count' => $item->total,
                    'color' => $colores[$item->id_Estado] ?? '#5f6368'
                ];
            });

        // 2. Estadísticas de Categorías (Subgrupos vía Referencia)
        $statsCategorias = [];
        $coloresCat = ['#059669', '#2563eb', '#d97706', '#dc2626', '#8b5cf6'];
        
        // Conteos por subgrupo y por bodega en una consulta cada uno (antes una por subgrupo/bodega)
        $conteoPor = fn (string $col) => InvActivo::query()
            ->join('inv_referencias', 'inv_referencias.id', '=', 'inv_activos.invReferencias_id')
            ->groupBy("inv_referencias.$col")
            ->selectRaw("inv_referencias.$col AS k, COUNT(*) AS n")
            ->pluck('n', 'k');
        $porSubgrupo = $conteoPor('id_InvSubGrupos');
        $porBodega   = $conteoPor('id_InvBodegas');

        foreach ($subgrupos as $index => $subgrupo) {
            // Activos que pertenecen a esta categoría a través de la referencia
            $count = (int) ($porSubgrupo[$subgrupo->id] ?? 0);

            if ($count > 0) {
                $statsCategorias[] = [
                    'id' => $subgrupo->id,
                    'label' => $subgrupo->nombre,
                    'count' => $count,
                    'color' => $coloresCat[$index % count($coloresCat)]
                ];
            }
        }

        // 3. Estadísticas de Bodegas (vía Referencia)
        $statsBodegas = [];
        foreach ($bodegas as $bodega) {
            $count = (int) ($porBodega[$bodega->id] ?? 0);

            if ($count > 0) {
                $statsBodegas[] = [
                    'id' => $bodega->id,
                    'label' => $bodega->nombre,
                    'count' => $count
                ];
            }
        }

        return view('inventario.activos.index', compact(
            'activos', 'estados', 'marcas', 'subgrupos', 'bodegas',
            'statsEstados', 'statsCategorias', 'statsBodegas'
        ));
    }

    /**
     * Generar Reporte PDF Profesional (CON LOS MISMOS FILTROS QUE EL INDEX)
     */
    public function generarReportePdf(Request $request)
    {
        // 1. USAMOS EL MISMO MOTOR DE FILTROS QUE EL INDEX PARA QUE EL PDF SEA EXACTO
        $query = $this->aplicarFiltros($request);

        // Obtenemos todos los resultados filtrados (sin paginar para el reporte completo)
        $activos = $query->latest()->get();
        
        // Calculamos totales para el encabezado del PDF
        $totalValor = $activos->sum(function($item) {
            return $item->detalleCompra->precio_unitario ?? 0;
        });

        // Generamos el PDF usando la vista profesional
        $pdf = Pdf::loadView('inventario.activos.pdf', [
            'activos' => $activos,
            'totalValor' => $totalValor,
            'fecha' => now()->format('d/m/Y h:i A'),
            'filtros' => $request->all()
        ])->setPaper('letter', 'landscape'); // Formato horizontal para más columnas

        return $pdf->download('Reporte_Inventario_'.now()->format('Ymd').'.pdf');
    }
    /**
     * Generar Reporte Excel (CSV nativo compatible con MS Excel) 
     * MANTIENE LOS MISMOS FILTROS
     */
    public function generarReporteExcel(Request $request)
    {
        // 1. Aplicamos tu motor de filtros unificado para que la data sea exacta
        $query = $this->aplicarFiltros($request);
        $activos = $query->latest()->get();

        // 2. Crear una nueva instancia de Spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Inventario Activos');

        // 3. Definir los nombres de las columnas
        $columnas = [
            'Descripción', 'Marca', 'Categoría', 'Código/Placa', 'Serial', 
            'Bodega', 'Municipio', 'Estado', 'Fin Garantía', 'Responsable'
        ];

        // Escribir los encabezados en la Fila 1
        foreach ($columnas as $key => $columna) {
            $sheet->setCellValueByColumnAndRow($key + 1, 1, $columna);
        }

        // Estilo minimalista para la fila de encabezados (Negrita y Autoajuste)
        $sheet->getStyle('A1:J1')->getFont()->setBold(true);

        // 4. Llenar el archivo con la información de los activos
        $fila = 2;
        foreach ($activos as $activo) {
            $sheet->setCellValueByColumnAndRow(1, $fila, $activo->nombre);
            $sheet->setCellValueByColumnAndRow(2, $fila, $activo->marca->nombre ?? 'N/A');
            $sheet->setCellValueByColumnAndRow(3, $fila, $activo->subgrupo->nombre ?? 'N/A');
            $sheet->setCellValueByColumnAndRow(4, $fila, $activo->codigo_activo);
            $sheet->setCellValueByColumnAndRow(5, $fila, $activo->serial ?? 'S/R');
            $sheet->setCellValueByColumnAndRow(6, $fila, $activo->referencia->bodega->nombre ?? 'Sin Bodega');
            $sheet->setCellValueByColumnAndRow(7, $fila, $activo->municipio->nombre ?? 'Local');
            $sheet->setCellValueByColumnAndRow(8, $fila, $activo->estado->nombre ?? 'N/D');
            $sheet->setCellValueByColumnAndRow(9, $fila, $activo->fecha_fin_garantia ? \Carbon\Carbon::parse($activo->fecha_fin_garantia)->format('d/m/Y') : 'N/A');
            $sheet->setCellValueByColumnAndRow(10, $fila, $activo->usuarioAsignado->name ?? 'DISPONIBLE');
            $fila++;
        }

        // 5. Autoajustar el ancho de todas las columnas dinámicamente para que no se corte el texto
        foreach (range(1, 10) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        // 6. Preparar el nombre del archivo final
        $fileName = 'Reporte_Inventario_' . now()->format('Ymd_Hi') . '.xlsx';

        // 7. Retornar la descarga en streaming con las cabeceras correctas para .xlsx
        return response()->streamDownload(function() use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
    /**
     * MOTOR DE FILTROS UNIFICADO (MEJORA AGREGADA)
     * Esta función centraliza la lógica para que el INDEX y el PDF funcionen igual
     */
    private function aplicarFiltros(Request $request)
    {
        $query = InvActivo::with(['marca', 'estado', 'usuarioAsignado', 'municipio', 'subgrupo', 'referencia.bodega']);

        // 1. Filtro por Búsqueda de Texto
        if($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                ->orWhere('codigo_activo', 'like', "%{$search}%")
                ->orWhere('serial', 'like', "%{$search}%")
                ->orWhereHas('usuarioAsignado', function($qUser) use ($search) {
                    $qUser->where('name', 'like', "%{$search}%");
                });
            });
        }

        // 2. Filtro por Bodega
        if($request->filled('bodega_id')) {
            $query->whereHas('referencia', function($q) use ($request) {
                $q->where('id_InvBodegas', $request->bodega_id);
            });
        }

        // 3. Filtro por Estado (Solo si hay bodega seleccionada)
        if($request->filled('bodega_id') && $request->filled('estado_id')) {
            $query->where('id_Estado', $request->estado_id);
        }

        // 4. Filtros de Marca
        if($request->filled('marca_id')) {
            $query->whereHas('marca', function($q) use ($request) {
                $q->where('id', $request->marca_id);
            });
        }

        // 5. Filtro de Subgrupo
        if($request->filled('subgrupo_id')) {
            $query->whereHas('subgrupo', function($q) use ($request) {
                $q->where('id', $request->subgrupo_id);
            });
        }

        return $query;
    }

    /**
     * Formulario de edición: Carga el expediente completo
     */
    public function edit($id)
    {
        // 1. Cargar el activo
        $activo = InvActivo::with([
            'detalleCompra.compra', 
            'detalleCompra.referencia',
            'usuarioRegistro',
            'referencia.marca',
            'referencia.subgrupo'
        ])->findOrFail($id);
        
        // 2. LA SOLUCIÓN AL N+1 (Versión Segura)
        // Traemos las referencias con sus relaciones para evitar las 15,000 consultas,
        // pero dejamos que traiga todas las columnas para evitar errores de SQL.
        $referencias = InvReferencia::with(['marca', 'subgrupo', 'bodega'])
            ->orderBy('referencia')
            ->get(); 

        // 3. DIETA DE MEMORIA para el resto de catálogos
        $marcas = InvMarca::select('id', 'nombre')->orderBy('nombre')->get();
        $subgrupos = InvSubgrupo::select('id', 'nombre')->orderBy('nombre')->get();
        $estados = InvEstado::select('id', 'nombre', 'id_bodega')->get();
        $bodegas = DB::table('inv_bodegas')->select('id', 'nombre')->orderBy('nombre')->get(); 
        $municipios = MaeMunicipios::select('id', 'nombre')->orderBy('nombre')->get();
        $usuarios = User::select('id', 'name')->orderBy('name')->get();

        return view('inventario.activos.edit', compact(
            'activo', 'marcas', 'subgrupos', 'estados', 
            'municipios', 'referencias', 'usuarios', 'bodegas'
        ));
    }

    /**
     * Actualizar los datos del activo (Expediente Técnico)
     */
    public function update(Request $request, $id)
    {
        $activo = InvActivo::findOrFail($id);
        
        // Validación aumentada para cubrir los campos técnicos del modelo
        $request->validate([
            'nombre'            => 'required|string|max:255',
            'codigo_activo'     => 'required|string|unique:inv_activos,codigo_activo,'.$id,
            'invReferencias_id' => 'required|exists:inv_referencias,id',
            'id_Estado'         => 'required',
            'fecha_inicio_garantia' => 'nullable|date',
            'fecha_fin_garantia'    => 'nullable|date|after_or_equal:fecha_inicio_garantia',
            'vida_util_meses'       => 'nullable|integer|min:0',
        ]);

        // Actualización masiva de campos (nombre, serial, descripción, fechas, etc.)
        $activo->update($request->all());
        
        return redirect()->route('inventario.activos.show', $activo->id)
                         ->with('success', 'Expediente del activo actualizado con éxito');
    }

    /**
     * Hoja de Vida detallada para visualización e impresión
     */
    public function show($id)
    {
        $activo = InvActivo::with([
            'marca', 'estado', 'municipio', 'referencia', 
            'subgrupo', 'usuarioAsignado', 'mantenimientos', 'movimientos'
        ])->findOrFail($id);

        return view('inventario.activos.show', compact('activo'));
    }

    /**
     * Eliminar activo (Usa SoftDeletes definido en el modelo)
     */
    public function destroy($id)
    {
        $activo = InvActivo::findOrFail($id);
        $activo->delete();
        
        return redirect()->route('inventario.activos.index')
                         ->with('success', 'Activo enviado a la papelera');
    }

    /**
     * Mini-API AJAX para consultar el detalle de compra desde el Edit
     * Devuelve JSON para el modal minimalista
     */
    public function getDetalleCompraAjax($id)
    {
        // Cargamos relaciones para que el modal muestre nombre de referencia y factura maestra
        $detalle = InvDetalleCompra::with(['compra', 'referencia'])->find($id);

        if (!$detalle) {
            return response()->json([
                'success' => false, 
                'message' => 'El registro de compra no existe.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $detalle
        ]);
    }

    /**
     * Muestra el panel de alertas (ej. Garantías por vencer)
     */
    public function alertas(Request $request)
    {
        // 1. Consulta base: Activos con garantía que ya venció o vence en <= 30 días
        $query = InvActivo::whereNotNull('fecha_fin_garantia')
            ->whereDate('fecha_fin_garantia', '<=', now()->addDays(30));

        // --- FILTROS ---
        $query->when($request->search, function ($q) use ($request) {
            $q->where(function ($sub) use ($request) {
                $sub->where('nombre', 'like', "%{$request->search}%")
                    ->orWhere('codigo_activo', 'like', "%{$request->search}%");
            });
        });

        $query->when($request->estado_garantia, function ($q) use ($request) {
            if ($request->estado_garantia == 'vencido') {
                $q->whereDate('fecha_fin_garantia', '<', now());
            } elseif ($request->estado_garantia == 'por_vencer') {
                $q->whereDate('fecha_fin_garantia', '>=', now());
            }
        });

        // 2. Clonamos la consulta para el Dashboard
        $queryDashboard = clone $query;
        $todasAlertas = $queryDashboard->get();

        // Calculamos los totales usando colecciones de Carbon
        $totalVencidos = $todasAlertas->filter(function($item) {
            return Carbon::parse($item->fecha_fin_garantia)->isPast();
        })->count();

        $totalPorVencer = $todasAlertas->filter(function($item) {
            return !Carbon::parse($item->fecha_fin_garantia)->isPast();
        })->count();

        // Datos para el gráfico de Chart.js
        $chartLabels = ['Garantías Vencidas', 'Por Vencer (< 30 días)'];
        $chartData = [$totalVencidos, $totalPorVencer];

        // 3. Paginamos los resultados (Ordenados por los más urgentes/vencidos primero)
        $alertas = $query->orderBy('fecha_fin_garantia', 'asc')->paginate(15);

        return view('inventario.activos.alertas', compact(
            'alertas', 
            'totalVencidos', 
            'totalPorVencer', 
            'chartLabels', 
            'chartData'
        ));
    }
}