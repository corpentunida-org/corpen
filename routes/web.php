<?php

use App\Http\Middleware\CanDirect;
use App\Http\Controllers\Auth\ForzarCambioPasswordController;
use App\Http\Controllers\Admin\ImpersonarController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\PermissionsController;
use App\Http\Controllers\Admin\AdjuntosInteraccionController;
use App\Http\Controllers\Admin\AlertasInteraccionesConfigController;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\System\SchedulerRunController;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Admin\InformeUsoController;

//CONTABILIDAD
use App\Http\Controllers\Contabilidad\ConCuentaBancariaController;
use App\Http\Controllers\Contabilidad\ConExtractoTransaccionController;
use App\Http\Controllers\Contabilidad\ExcelSyncController;
//CARTERA
use App\Http\Controllers\Cartera\CarComprobantePagoController;
use App\Http\Controllers\Cartera\ReadExelController;
//RECAUDO
use App\Http\Controllers\Recaudo\RecImputacionContableController;

use App\Http\Controllers\Exequial\ComaeTerController;
use App\Http\Controllers\Exequial\RetiroTitularController;
use App\Http\Controllers\Exequial\ComaeExCliController;
use App\Http\Controllers\Exequial\ComaeExRelParController;
use App\Http\Controllers\Exequial\ParentescosController;
use App\Http\Controllers\Exequial\MaeC_ExSerController;
use App\Http\Controllers\Exequial\PlanController;

use App\Http\Controllers\Seguros\SegPolizaController;
use App\Http\Controllers\Seguros\SegPlanController;
use App\Http\Controllers\Seguros\SegBeneficiarioController;
use App\Http\Controllers\Seguros\SegCoberturaController;
use App\Http\Controllers\Seguros\SegConvenioController;
use App\Http\Controllers\Seguros\SegReclamacionesController;
use App\Http\Controllers\Seguros\SegNovedadesController;
use App\Http\Controllers\Seguros\SegBeneficiosController;
use App\Http\Controllers\Seguros\SegCondicionesController;

use App\Http\Controllers\Cinco\TercerosController;
use App\Http\Controllers\Cinco\MoviContCincoController;
use App\Http\Controllers\Cinco\RetirosListadoController;
use App\Http\Controllers\Cinco\CondicionesRetirosController;

//RESERVAS
use App\Http\Controllers\Reservas\ResReservaController;
use App\Http\Controllers\Reservas\ResInmuebleController;
use App\Http\Controllers\Reservas\ResDashboardController;

//   MÓDULO DE RESERVAS (RSV)
use App\Http\Controllers\Rsv\AuditLogController;
use App\Http\Controllers\Rsv\BloqueoCalendarioController;
use App\Http\Controllers\Rsv\HistorialEndosoController;
use App\Http\Controllers\Rsv\HistorialEstadoController;
use App\Http\Controllers\Rsv\InmuebleMultimediaController;
use App\Http\Controllers\Rsv\ItinerarioEventoController;
use App\Http\Controllers\Rsv\MensajeController;
use App\Http\Controllers\Rsv\OrigenReservaController;
use App\Http\Controllers\Rsv\PasarelaController;
use App\Http\Controllers\Rsv\ReservaHuespedController;
use App\Http\Controllers\Rsv\ReviewController;
use App\Http\Controllers\Rsv\StatusController;
use App\Http\Controllers\Rsv\TarifaTemporadaController;
use App\Http\Controllers\Rsv\TipoReceptorController;
use App\Http\Controllers\Rsv\TransaccionFinancieraController;
use App\Http\Controllers\Rsv\TipoInmuebleController;

use App\Http\Controllers\Rsv\AdminDashboardController;
use App\Http\Controllers\Rsv\CatalogoInmuebleController;
use App\Http\Controllers\Rsv\ReservaController;

use App\Http\Controllers\Rsv\ClientePortalController;


//SGRH
use App\Http\Controllers\Sgrh\EmpleadoController as SgrhEmpleadoController;
use App\Http\Controllers\Sgrh\AreaController as SgrhAreaController;
use App\Http\Controllers\Sgrh\CargoController as SgrhCargoController;
use App\Http\Controllers\Sgrh\ContratoController as SgrhContratoController;
use App\Http\Controllers\Sgrh\TipoContratoController as SgrhTipoContratoController;
use App\Http\Controllers\Sgrh\DependienteController as SgrhDependienteController;
use App\Http\Controllers\Sgrh\EstudioController as SgrhEstudioController;
use App\Http\Controllers\Sgrh\VacacionPoliticaController as SgrhVacacionPoliticaController;
use App\Http\Controllers\Sgrh\VacacionSaldoController as SgrhVacacionSaldoController;
use App\Http\Controllers\Sgrh\VacacionColectivaController as SgrhVacacionColectivaController;
use App\Http\Controllers\Sgrh\VacacionSolicitudController as SgrhVacacionSolicitudController;
use App\Http\Controllers\Sgrh\VacacionCalendarioController as SgrhVacacionCalendarioController;
use App\Http\Controllers\Sgrh\VacacionFestivoController as SgrhVacacionFestivoController;
use App\Http\Controllers\Sgrh\PermisoTipoController as SgrhPermisoTipoController;
use App\Http\Controllers\Sgrh\PermisoSolicitudController as SgrhPermisoSolicitudController;
use App\Http\Controllers\Sgrh\PermisoTableroController as SgrhPermisoTableroController;
use App\Http\Controllers\Sgrh\VacacionTableroController as SgrhVacacionTableroController;

//ARCHIVO
use App\Http\Controllers\Archivo\GdoCargoController;
use App\Http\Controllers\Archivo\GdoAreaController;
use App\Http\Controllers\Archivo\GdoEmpleadoController;
use App\Http\Controllers\Archivo\GdoTipoDocumentoController;
use App\Http\Controllers\Archivo\GdoDocsEmpleadosController;
use App\Http\Controllers\Archivo\GdoCategoriaDocumentoController;

//MAESTRAS
use App\Http\Controllers\Maestras\MaeCongregacionController;
use App\Http\Controllers\Maestras\MaeDistritoController;
use App\Http\Controllers\Maestras\CongregacionImportController;
use App\Http\Controllers\Maestras\TerceroImportController;
use App\Http\Controllers\Maestras\ComaeTerImportController;
use App\Http\Controllers\Maestras\MaeTercerosController;
use App\Http\Controllers\Maestras\MaeTiposController;
use App\Http\Controllers\Maestras\MaeMunicipiosController;

use App\Http\Controllers\Demografia\DemografiaController;

//CREDITOS
use App\Http\Controllers\Creditos\CreditoController;
use App\Http\Controllers\Creditos\SolicitudController;
use App\Http\Controllers\Creditos\LineaCreditoController;

//INTERACCIONES
use App\Models\Maestras\MaeTerceros;
use App\Http\Controllers\Interacciones\InteractionController;
use App\Http\Controllers\Interacciones\IntChannelController;
use App\Http\Controllers\Interacciones\IntTypeController;
use App\Http\Controllers\Interacciones\IntLineaController;
use App\Http\Controllers\Interacciones\IntOutcomeController;
use App\Http\Controllers\Interacciones\IntNextActionController;
use App\Http\Controllers\Interacciones\IntMotivoNoEfectivoController;
use App\Http\Controllers\Interacciones\IntSeguimientoController;
use App\Http\Controllers\Interacciones\IntWorkspaceController;
use App\Http\Controllers\Interacciones\IntConversationController;
use App\Http\Controllers\Interacciones\IntMessageController;
use App\Http\Controllers\Interacciones\IntChatController;

// FLUJO
use App\Http\Controllers\Flujo\WorkflowController;
use App\Http\Controllers\Flujo\TaskController;
use App\Http\Controllers\Flujo\TaskHistoryController;
use App\Http\Controllers\Flujo\TaskCommentController;
use App\Http\Controllers\Flujo\TableroController;
use App\Http\Controllers\Flujo\AuditoriaProyectosController;
use App\Models\Flujo\Workflow;
use App\Models\Flujo\Task;

// SOPORTE
use App\Http\Controllers\Soportes\ScpEstadoController;
use App\Http\Controllers\Soportes\ScpPrioridadController;
use App\Http\Controllers\Soportes\ScpTipoController;
use App\Http\Controllers\Soportes\ScpTipoObservacionController;
use App\Http\Controllers\Soportes\ScpTableroParametroController;
use App\Http\Controllers\Soportes\ScpAlertaController;
use App\Http\Controllers\Soportes\ScpSoporteController;
use App\Http\Controllers\Soportes\ScpObservacionController;
use App\Http\Controllers\Soportes\ScpSubTipoController;
use App\Http\Controllers\Soportes\ScpCategoriaController;
use App\Http\Controllers\Soportes\ScpUsuarioController;
use App\Http\Controllers\Soportes\ScpNotificacionController;
use App\Http\Controllers\Soportes\ScpEstadisticaController;

//INVENTARIO
use App\Http\Controllers\Inventario\TableroInventarioController;
use App\Http\Controllers\Inventario\ActivoController;
use App\Http\Controllers\Inventario\CompraController;
use App\Http\Controllers\Inventario\MovimientoController;
use App\Http\Controllers\Inventario\MantenimientoController;
use App\Http\Controllers\Inventario\MarcaController;
use App\Http\Controllers\Inventario\BodegaController;
use App\Http\Controllers\Inventario\EstadoController;
use App\Http\Controllers\Inventario\MetodoPagoController;
use App\Http\Controllers\Inventario\ClasificacionController;

//VISITAS
use App\Http\Controllers\Vistas\VisitaCorpenController;

//QUIZ INDICATORS
use App\Http\Controllers\Indicators\QuizController;
use App\Http\Controllers\Indicators\IndicadoresController;

//CORRESPONDENCIA
use App\Http\Controllers\Correspondencia\TableroCorrespondenciaController;
use App\Http\Controllers\Correspondencia\CorrespondenciaController;
use App\Http\Controllers\Correspondencia\FlujoDeTrabajoController;
use App\Http\Controllers\Correspondencia\ProcesoController;
use App\Http\Controllers\Correspondencia\NotificacionController;
use App\Http\Controllers\Correspondencia\TrdController;
use App\Http\Controllers\Correspondencia\PlantillaController;
use App\Http\Controllers\Correspondencia\ComunicacionSalidaController;
use App\Http\Controllers\Correspondencia\CorrespondenciaProcesoController;
use App\Http\Controllers\Correspondencia\CorrEstadoController;
use App\Http\Controllers\Correspondencia\MedioRecepcionController;

//CERTIFICADOS
use App\Http\Controllers\Certificados\OperacionController;
use App\Http\Controllers\Certificados\PortalClienteController;
use App\Http\Controllers\Certificados\ConfiguracionController;
use App\Http\Controllers\Certificados\IngestaController;
use App\Http\Controllers\Certificados\AuditoriaController as AuditoriaCertificadosController;
use App\Http\Controllers\Certificados\InformeController;

//ASOCIADO
use App\Http\Controllers\Asociado\MaeAsociadoController;

//INTEGRACIONES
use App\Http\Controllers\Integraciones\PanelIntegracionController;
use App\Http\Controllers\Admin\CorpentunidaCrmConfigController;

Route::middleware(['auth'])->group(function () {
    Route::get('/', [IndexController::class, 'index'])->name('dashboard');
});

Route::get('/offline', [IndexController::class, 'offline']);

// Disparador de `schedule:run` para plataformas sin cron propio (ej. Cloud Run + Google Cloud
// Scheduler). Sin `auth` a propósito: lo llama un servicio externo a GCP, no un usuario logueado
// — la seguridad la da el token (ver SchedulerRunController). `throttle` es defensa adicional.
Route::get('/internal/schedule-run', SchedulerRunController::class)
    ->middleware('throttle:10,1')
    ->name('internal.schedule-run');

Route::get('/base', [IndexController::class, 'base']);

//ADMIN
Route::resource('users', UserController::class)
    ->names('admin.users')->middleware(['auth', 'candirect:admin.users.index']);
Route::post('users/{user}/copiar-permisos', [UserController::class, 'copiarPermisos'])
    ->name('admin.users.copiar-permisos')->middleware(['auth', 'candirect:admin.users.index']);
Route::post('users/{user}/bloquear', [UserController::class, 'bloquear'])
    ->name('admin.users.bloquear')->middleware(['auth', 'candirect:admin.users.index']);
Route::post('users/{user}/tipo', [UserController::class, 'cambiarTipo'])
    ->name('admin.users.cambiar-tipo')->middleware(['auth', 'candirect:admin.users.index']);
Route::post('users/{user}/desbloquear', [UserController::class, 'desbloquear'])
    ->name('admin.users.desbloquear')->middleware(['auth', 'candirect:admin.users.index']);
Route::post('users/{user}/impersonar', [ImpersonarController::class, 'iniciar'])
    ->name('admin.impersonar.iniciar')->middleware(['auth', 'candirect:admin.users.index']);
Route::get('users-buscar-tercero', [UserController::class, 'buscarTerceroPorCedula'])
    ->name('admin.users.buscar-tercero')->middleware(['auth', 'candirect:admin.users.index']);
// Sin candirect: mientras se está "viendo como", el usuario autenticado es el asociado (no
// tiene ese permiso) — la validez de volver se controla por la presencia de
// session('impersonador_id'), no por un permiso.
Route::post('impersonar/salir', [ImpersonarController::class, 'detener'])
    ->name('admin.impersonar.detener')->middleware(['auth']);

// Limpiar Historial de Adjuntos: ver el resumen por año requiere admin.adjuntos.index; el botón
// de limpiar de verdad requiere admin.adjuntos.limpiar aparte (ver AdjuntosInteraccionController).
Route::get('adjuntos-interacciones', [AdjuntosInteraccionController::class, 'index'])
    ->name('admin.adjuntos.index')->middleware(['auth', 'candirect:admin.adjuntos.index']);
Route::get('adjuntos-interacciones/{anio}', [AdjuntosInteraccionController::class, 'verAnio'])
    ->where('anio', '[0-9]{4}')
    ->name('admin.adjuntos.ver')->middleware(['auth', 'candirect:admin.adjuntos.index']);
Route::post('adjuntos-interacciones/{anio}/limpiar', [AdjuntosInteraccionController::class, 'limpiarAnio'])
    ->where('anio', '[0-9]{4}')
    ->name('admin.adjuntos.limpiar')->middleware(['auth', 'candirect:admin.adjuntos.limpiar']);

// Configuración de Alertas de Interacciones (Daytrack): cada cuánto sale el aviso forzado,
// días seguidos posponiendo antes de escalar al admon del área, horarios de los correos
// programados (ver AlertasInteraccionesConfigController / IntAlertaConfig).
Route::get('alertas-interacciones/config', [AlertasInteraccionesConfigController::class, 'edit'])
    ->name('admin.alertas-interacciones.config.edit')->middleware(['auth', 'candirect:admin.alertas_interacciones.config']);
Route::put('alertas-interacciones/config', [AlertasInteraccionesConfigController::class, 'update'])
    ->name('admin.alertas-interacciones.config.update')->middleware(['auth', 'candirect:admin.alertas_interacciones.config']);
Route::get('alertas-soportes/config', [AlertasInteraccionesConfigController::class, 'editSoportes'])
    ->name('admin.alertas-soportes.config.edit')->middleware(['auth', 'candirect:admin.alertas_interacciones.config']);
Route::put('alertas-soportes/config', [AlertasInteraccionesConfigController::class, 'updateSoportes'])
    ->name('admin.alertas-soportes.config.update')->middleware(['auth', 'candirect:admin.alertas_interacciones.config']);

// Agentes Omitidos — lista compartida entre Interacciones y Soportes (ver IntAlertaOmitido).
Route::post('alertas-omitidos', [AlertasInteraccionesConfigController::class, 'agregarOmitido'])
    ->name('admin.alertas-omitidos.store')->middleware(['auth', 'candirect:admin.alertas_interacciones.config']);
Route::delete('alertas-omitidos/{omitido}', [AlertasInteraccionesConfigController::class, 'quitarOmitido'])
    ->name('admin.alertas-omitidos.destroy')->middleware(['auth', 'candirect:admin.alertas_interacciones.config']);

// Pantalla obligatoria cuando un admin marcó "forzar cambio de contraseña" desde Gestión de
// Usuarios (ver App\Http\Middleware\ForzarCambioPassword) — cualquier usuario autenticado
// puede caer aquí, sin permiso especial, no depende de candirect.
Route::middleware('auth')->group(function () {
    Route::get('password/forzar', [ForzarCambioPasswordController::class, 'edit'])->name('password.forzar');
    Route::post('password/forzar', [ForzarCambioPasswordController::class, 'update'])->name('password.forzar.store');
});

Route::resource('admin', AuditoriaController::class)
    ->names('admin.auditoria')
    ->middleware(['auth', 'candirect:admin.auditoria.index']);
Route::get('informe-uso', [InformeUsoController::class, 'index'])
    ->name('admin.informeuso.index')
    ->middleware(['auth', 'candirect:admin.informeuso.index']);
Route::get('informe-uso/excel', [InformeUsoController::class, 'exportarExcel'])
    ->name('admin.informeuso.excel')
    ->middleware(['auth', 'candirect:admin.informeuso.index']);
Route::get('informe-uso/pdf', [InformeUsoController::class, 'exportarPdf'])
    ->name('admin.informeuso.pdf')
    ->middleware(['auth', 'candirect:admin.informeuso.index']);
Route::resource('roles', RoleController::class)
    ->names('admin.roles')
    ->middleware(['auth']);
Route::post('roles-areas', [RoleController::class, 'crearArea'])
    ->name('admin.roles.areas.crear')
    ->middleware(['auth']);
Route::post('roles-areas/{id}/perfiles', [RoleController::class, 'agregarPerfilesArea'])
    ->name('admin.roles.areas.perfiles')
    ->middleware(['auth']);
Route::put('roles-areas/{id}', [RoleController::class, 'renombrarArea'])
    ->name('admin.roles.areas.renombrar')
    ->middleware(['auth']);
Route::delete('roles-areas/{id}', [RoleController::class, 'eliminarArea'])
    ->name('admin.roles.areas.eliminar')
    ->middleware(['auth']);
Route::get('roles/{role}/usuarios', [RoleController::class, 'usuariosDePerfil'])
    ->name('admin.roles.usuarios')
    ->middleware(['auth']);
Route::put('roles/{role}/nombre', [RoleController::class, 'renombrar'])
    ->name('admin.roles.nombre')
    ->middleware(['auth']);
Route::delete('roles/{role}/perfil', [RoleController::class, 'eliminarPerfil'])
    ->name('admin.roles.eliminar')
    ->middleware(['auth']);
Route::put('roles/{role}/area', [RoleController::class, 'actualizarArea'])
    ->name('admin.roles.area')
    ->middleware(['auth']);
Route::get('guia-permisos', [RoleController::class, 'guia'])
    ->name('admin.guia.permisos')
    ->middleware(['auth']);
Route::get('roles-permisos', [RoleController::class, 'matriz'])
    ->name('admin.roles.matriz')
    ->middleware(['auth']);
Route::resource('permisos', PermissionsController::class)
    ->names('admin.permisos')
    ->middleware(['auth']);

//RUTAS DE EXEQUIALES
Route::prefix('exequiales')->group(function () {
    Route::get('asociados/{id}/generarpdf/{active}', [ComaeExCliController::class, 'generarpdf'])
        ->name('asociados.generarpdf')
        ->middleware(['auth', 'can:exequial.asociados.index']);
    Route::resource('asociados', ComaeExCliController::class)
        ->names('exequial.asociados')
        ->middleware(['auth', 'can:exequial.asociados.index']);
    Route::get('/prestarServicio/generarpdf', [MaeC_ExSerController::class, 'generarpdf'])
        ->middleware(['auth', 'can:exequial.prestarServicio.index'])
        ->name('prestarServicio.generarpdf');
    Route::get('prestarServicio/dashboard', [MaeC_ExSerController::class, 'dashboard'])
        ->name('exequial.prestarServicio.dashboard')
        ->middleware(['auth', 'can:exequial.prestarServicio.index']);
    Route::get('prestarServicio/excel', [MaeC_ExSerController::class, 'generarExcelPrestarServicio'])
        ->name('prestarServicio.generate.excel')
        ->middleware(['auth', 'can:exequial.prestarServicio.index']);
    Route::resource('prestarServicio', MaeC_ExSerController::class)
        ->names('exequial.prestarServicio')
        ->middleware(['auth', 'can:exequial.prestarServicio.index']);
    Route::get('/prestarServicio/{id}/generarpdf', [MaeC_ExSerController::class, 'reporteIndividual'])
        ->name('prestarServicio.repIndividual')
        ->middleware(['auth', 'can:exequial.prestarServicio.index']);
    // ->only(...): ComaeExRelParController nunca tuvo index()/show() (los beneficiarios se
    // gestionan en contexto del titular, vía asociados/show — no hay listado propio ni vista
    // "beneficiarios/index.blade.php"). Registrar el resource completo hacía que
    // GET /beneficiarios devolviera 500 ("Call to undefined method ...::index()").
    Route::resource('beneficiarios', ComaeExRelParController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware(['auth', 'can:exequial.beneficiarios.index'])
        ->names('exequial.beneficiarios');
    // ->only(['show']): ComaeTerController solo fue construido como un lookup JSON puntual por
    // documento (show($id)) — nunca existieron index/create/store/edit/update/destroy ni vistas
    // en resources/views/exequial/terceros (la carpeta ni existe). Igual que arriba, el resource
    // completo dejaba GET /terceros en 500.
    Route::resource('terceros', ComaeTerController::class)
        ->only(['show'])
        ->middleware(['auth', 'can:exequial.terceros.index'])
        ->names('exequial.terceros');
    Route::get('/parentescosall', [ParentescosController::class, 'index'])
        ->name('exequial.parentescosall')
        ->middleware('auth');
    Route::get('/plansall', [PlanController::class, 'index'])
        ->name('exequial.plansall')
        ->middleware('auth');
    Route::post('/prestarServicio/{id}/comentario', [MaeC_ExSerController::class, 'addComment'])
        ->name('prestarServicio.comentario.store')
        ->middleware(['auth', 'can:exequial.prestarServicio.update']);

    // Control de retiros de titulares
    Route::post('asociados/{cedula}/retiro', [RetiroTitularController::class, 'store'])
        ->middleware(['auth', 'can:exequial.retiros.store'])
        ->name('exequial.retiros.store');
    Route::post('asociados/{cedula}/reafiliar', [RetiroTitularController::class, 'reafiliar'])
        ->middleware(['auth', 'can:exequial.retiros.reafiliar'])
        ->name('exequial.retiros.reafiliar');
    Route::get('retiros', [RetiroTitularController::class, 'index'])
        ->middleware(['auth', 'can:exequial.retiros.index'])
        ->name('exequial.retiros.index');
    Route::get('retiros/excel', [RetiroTitularController::class, 'exportarExcel'])
        ->middleware(['auth', 'can:exequial.retiros.index'])
        ->name('exequial.retiros.excel');
    Route::get('retiros/pdf', [RetiroTitularController::class, 'exportarPdf'])
        ->middleware(['auth', 'can:exequial.retiros.index'])
        ->name('exequial.retiros.pdf');
    Route::patch('retiros/{retiro}/reportar', [RetiroTitularController::class, 'marcarReportado'])
        ->middleware(['auth', 'can:exequial.retiros.reportar'])
        ->name('exequial.retiros.reportar');
});

//RUTAS SEGUROS
Route::prefix('seguros')->group(function () {
    Route::get('/poliza/formato', [SegPolizaController::class, 'exportarFormato'])->name('seguros.poliza.formato');
    Route::get('/poliza-tercero/{cedula}', [SegPolizaController::class, 'terceroMaestra'])
        ->middleware(['auth', 'candirect:seguros.poliza.index'])->name('seguros.poliza.tercero');
    Route::resource('poliza', SegPolizaController::class)->names('seguros.poliza')->middleware(['auth', 'candirect:seguros.poliza.index']);
    Route::get('/polizaname/{name}', [SegPolizaController::class, 'namesearch'])->name('poliza.search');
    Route::resource('plan', SegPlanController::class)->names('seguros.planes')->middleware('auth');
    Route::resource('cobertura', SegCoberturaController::class)->names('seguros.cobertura')->middleware('auth');
    Route::resource('beneficiario', SegBeneficiarioController::class)->names('seguros.beneficiario')->middleware('auth');
    Route::resource('convenio', SegConvenioController::class)->names('seguros.convenio')->middleware(['auth', 'candirect:seguros.convenio.index']);
    Route::resource('reclamacion', SegReclamacionesController::class)->names('seguros.reclamacion')->middleware(['auth', 'candirect:seguros.reclamacion.index']);
    Route::resource('novedades', SegNovedadesController::class)->names('seguros.novedades')->middleware(['auth']);
    Route::post('/reclamacion/generarpdf', [SegReclamacionesController::class, 'generarpdf'])->middleware('auth')->name('seguros.reclamacion.generarpdf');
    Route::get('/reclamacion/informe/excel', [SegReclamacionesController::class, 'exportexcel'])->middleware('auth')->name('seguros.reclamacion.download');
    Route::post('poliza/upload', [SegPolizaController::class, 'upload'])->name('seguros.poliza.upload');
    Route::post('planes/duplicar-grupo',[SegPlanController::class,'duplicarGrupoCondicion'])->name('seguros.planes.duplicarGrupo');
    Route::post('/planes/{plan}/duplicar', [SegPlanController::class, 'duplicarPlan'])->name('seguros.planes.duplicar');
    Route::post('/seguros/condiciones/store', [SegCondicionesController::class, 'store'])->name('seguros.condiciones.store');
    Route::post('poliza/create/upload', [SegPolizaController::class, 'uploadCreate'])->name('seguros.poliza.createupload');
    Route::get('/poliza/create/upload', [SegPolizaController::class, 'viewUpload'])->name('seguros.poliza.viewupload');
    Route::post('poliza/nuevo-convenio/upload', [SegPolizaController::class, 'masivamentenuevoconvenio'])->name('seguros.poliza.nuevo-convenio');
    Route::get('/seguros/cxc', [SegPolizaController::class, 'exportcxc'])->name('seguros.poliza.download');
    Route::get('/dashboard/reclamaciones', [SegReclamacionesController::class, 'dashboard'])->name('seguros.reclamaciones.dashboard');
    Route::get('/planes/{edad}', [SegPlanController::class, 'getPlanes'])->name('seguros.planes.getplanes');
    Route::get('/polizas/polizas-no-actualizadas', [SegPolizaController::class, 'listarPolizas'])->name('seguros.poliza.listar-no-actualizadas');
    Route::resource('beneficios', SegBeneficiosController::class)->names('seguros.beneficios')->middleware(['auth', 'candirect:seguros.beneficios.index']);
    Route::post('beneficios/list', [SegBeneficiosController::class, 'listFilter'])->name('seguros.beneficios.list');
    Route::post('/seguros/filtopolizas', [SegBeneficiosController::class, 'exportFiltroPdf'])->name('seguros.poliza.filtros');
    Route::post('/seguros/filtopolizas/excel', [SegBeneficiosController::class, 'exportexcel'])->middleware('auth')->name('seguros.poliza.filtroexcel');
    Route::get('/polizas-sincronizar', [SegPolizaController::class, 'sincronizarValorAcomuladoTitular'])->name('seguros.poliza.sincronizar-valor-acumulado-titular');
    Route::prefix('seguros')->get('/reclamacion/informe-completo', [SegReclamacionesController::class, 'exportarInformeCompleto'])->name('seguros.reclamacion.exportarInformeCompleto');
    Route::get('/novedades/{id}/formulario', [SegNovedadesController::class, 'verArchivo'])->name('seguros.novedades.formulario');
    Route::get('/seguros/novedades/download', [SegNovedadesController::class, 'descargarexcel'])->name('seguros.novedades.download');
    Route::delete('/novedades/{id}/eliminar', [SegNovedadesController::class, 'eliminar'])->name('seguros.novedades.eliminar');
});

//RUTAS CINCO
Route::prefix('cinco')->group(function () {
    Route::resource('terceros', TercerosController::class)
        ->names('cinco.tercero')
        ->middleware(['auth', 'candirect:cinco.tercero.index']);
    Route::resource('cinco', MoviContCincoController::class)
        ->names('cinco.movcontables')
        ->middleware(['auth', 'candirect:cinco.movcontables.index']);
    Route::get('movcontables/{id}/reportepdf/', [MoviContCincoController::class, 'generarpdf'])->name('cinco.reportepdf');
});
Route::prefix('retiros')->group(function () {
    Route::resource('calculoretiros', RetirosListadoController::class)
        ->names('cinco.retiros')
        ->middleware(['auth', 'candirect:cinco.retiros.index']);
    Route::resource('condicionRetiros', CondicionesRetirosController::class)
        ->names('cinco.condicionRetiros')
        ->middleware(['auth', 'candirect:cinco.retiros.index']);
    Route::get('/retirosname/{name}', [RetirosListadoController::class, 'namesearch'])->name('cinco.retiros.search');
    Route::get('condicionRetiros/{id}/reportepdf/', [CondicionesRetirosController::class, 'generarpdf'])->name('cinco.liquidacionretiro');
});

/* //RUTA CARTERA MOROSOS
Route::get('cartera', [ReadExelController::class, 'index'])
    ->name('cartera.morosos.index')
    ->middleware(['auth', 'can:cartera.listamorosos.generarcarta']);
Route::post('cartera', [ReadExelController::class, 'store'])
    ->name('cartera.morosos.store')
    ->middleware(['auth', 'can:cartera.listamorosos.generarcarta']);
Route::post('/cartera/pdfMora', [ReadExelController::class, 'pdfMora'])
    ->middleware('auth')
    ->name('cartera.morosos.pdfMora'); */


// ==========================================
//   MÓDULO DE CONTABILIDAD
// ==========================================
Route::middleware(['auth', 'check.mantenimiento'])
    ->prefix('contabilidad')
    ->name('contabilidad.')
    ->group(function () {

        // ---------------------------------------------------
        // 1. GESTIÓN DE CUENTAS BANCARIAS
        // ---------------------------------------------------
        Route::resource('cuentas-bancarias', ConCuentaBancariaController::class)
            ->parameters(['cuentas-bancarias' => 'conCuentaBancaria']);


        // ---------------------------------------------------
        // 2. CONCILIACIÓN Y EXTRACTOS BANCARIOS
        // ---------------------------------------------------

        // --- FLUJO DE IMPORTACIÓN ---

        // Descarga la plantilla estructurada
        Route::get('extractos/plantilla', [ConExtractoTransaccionController::class, 'descargarPlantilla'])
            ->name('extractos.plantilla');

        // Vista del formulario inicial para subir el archivo
        Route::get('extractos/importar', [ConExtractoTransaccionController::class, 'importar'])
            ->name('extractos.importar');

        // Paso 1: Procesa el archivo y lo guarda temporalmente en la Sesión para previsualizar
        Route::post('extractos/procesar-importacion', [ConExtractoTransaccionController::class, 'procesarImportacion'])
            ->name('extractos.procesar-importacion');

        // Paso 2: Toma los datos de la Sesión y los guarda definitivamente en la Base de Datos
        Route::post('extractos/confirmar-importacion', [ConExtractoTransaccionController::class, 'confirmarImportacion'])
            ->name('extractos.confirmar-importacion');


        // --- FLUJO DE CONCILIACIÓN ---

        // Vista principal de la mesa de conciliación (Lado a Lado)
        Route::get('extractos/conciliacion', [ConExtractoTransaccionController::class, 'conciliacion'])
            ->name('extractos.conciliacion');

        // Acción: Ejecuta el cruce masivo por Hash (Banco vs Cartera)
        Route::post('extractos/conciliacion-automatica', [ConExtractoTransaccionController::class, 'conciliacionAutomatica'])
            ->name('extractos.conciliacion-automatica');

        // Acción: Vincula un movimiento bancario específico con un recibo de cartera
        Route::post('extractos/conciliacion-manual', [ConExtractoTransaccionController::class, 'conciliacionManual'])
            ->name('extractos.conciliacion-manual');


        // --- CRUD ESTÁNDAR ---
        Route::resource('extractos', ConExtractoTransaccionController::class)
            ->parameters(['extractos' => 'conExtractoTransaccion']);


        // ---------------------------------------------------
        // 3. SINCRONIZACIÓN EXCEL (AWS Master Sync)
        // ---------------------------------------------------

        // Panel de Sincronización Excel
        Route::get('sincronizar', [ExcelSyncController::class, 'index'])
            ->name('sincronizar.index');

        // Acción de descargar toda la tabla a un .xlsx
        Route::get('descargar-excel', [ExcelSyncController::class, 'descargarExcel'])
            ->name('sincronizar.descargar');

        // Acción de subir y previsualizar la base de datos (PASO 1)
        Route::post('subir-excel', [ExcelSyncController::class, 'subirExcel'])
            ->name('sincronizar.subir');
        // RUTA DE ESCAPE: Si recargan la página (F5) o expira el flujo, redirige al index con un mensaje amable
        Route::get('subir-excel', [ExcelSyncController::class, 'expirado']);

        // Acción: Confirmar y guardar masivamente el Upsert (PASO 2)
        Route::post('confirmar-sincronizacion', [ExcelSyncController::class, 'confirmarSincronizacion'])->name('sincronizar.confirmar');

        /* MODAL */
        Route::get('extractos-buscar-modal', [ConExtractoTransaccionController::class, 'buscarModalApi'])
            ->name('extractos.buscar-modal');

        // ---------------------------------------------------
        // 4. SISTEMA Y MANTENIMIENTO
        // ---------------------------------------------------

        // Vista Maestra de Mantenimiento (Ultra Profesional)
        Route::get('mantenimiento', [ConExtractoTransaccionController::class, 'mantenimiento'])
            ->name('mantenimiento');

        // Ruta para cambiar el estado del mantenimiento (vía AJAX/Switch)
        Route::post('mantenimiento/toggle', [ConExtractoTransaccionController::class, 'toggleMantenimiento'])
            ->name('mantenimiento.toggle');

    });
// FIN MÓDULO CONTABILIDAD

// ==========================================
//   MÓDULO DE CARTERA
// ==========================================
Route::middleware(['auth'])
    ->prefix('cartera')
    ->name('cartera.')
    ->group(function () {

        // ---------------------------------------------------
        // 1. GESTIÓN DE COMPROBANTES DE PAGOS
        // ---------------------------------------------------
        // El resource genera automáticamente las rutas:
        // - cartera.comprobantes.index
        // - cartera.comprobantes.create  <-- (Tu nueva vista del formulario)
        // - cartera.comprobantes.store
        // - cartera.comprobantes.show    <-- (Tu nueva vista de previsualización)
        // - cartera.comprobantes.edit
        // - cartera.comprobantes.update
        // - cartera.comprobantes.destroy
        Route::resource('comprobantes', App\Http\Controllers\Cartera\CarComprobantePagoController::class)
            ->parameters(['comprobantes' => 'carComprobantePago']);


        // ---------------------------------------------------
        // 2. GESTIÓN DE MOROSOS (Lectura de Excel)
        // ---------------------------------------------------

        // Vista principal y carga de Excel
        // URL: /cartera
        Route::get('/', [App\Http\Controllers\Cartera\ReadExelController::class, 'index'])
            ->name('morosos.index')
            ->middleware('can:cartera.listamorosos.generarcarta');

        Route::post('/', [App\Http\Controllers\Cartera\ReadExelController::class, 'store'])
            ->name('morosos.store')
            ->middleware('can:cartera.listamorosos.generarcarta');

        // Generación de PDF de Mora
        // URL: /cartera/pdfMora
        Route::post('pdfMora', [App\Http\Controllers\Cartera\ReadExelController::class, 'pdfMora'])
            ->name('morosos.pdfMora');

    });
// FIN MÓDULO CARTERA
// ==========================================
//   MÓDULO DE RECAUDO
// ==========================================
Route::middleware(['auth'])
    ->prefix('recaudo')
    ->name('recaudo.')
    ->group(function () {

        // ---------------------------------------------------
        // 1. GESTIÓN DE IMPUTACIONES CONTABLES
        // ---------------------------------------------------
        Route::resource('imputaciones', RecImputacionContableController::class)
            ->parameters(['imputaciones' => 'recImputacionContable']);
        // Se define como GET para consultar el dato del tercero
        Route::get('buscar-distrito/{terceroId}', [RecImputacionContableController::class, 'buscarDistrito'])
            ->name('buscar-distrito');
    });
// FIN MÓDULO RECAUDO

//Módulo inventario
Route::get('/inventario', [UserController::class, 'inventario'])
    ->middleware('auth')
    ->name('inventario');

//RESERVAS
Route::get('user/validation/asociado', [UserController::class, 'validarAsociadoCreate'])->name('user.validar.asociado');
Route::get('/consumir-api', [UserController::class, 'consumirEndpoint']);

// Antes duplicaba exactamente lo que ya hace UserController::validarAsociadoCreate() (usado
// arriba en user/validation/asociado) — apunta a ese mismo método en vez de repetir el closure,
// que además impedía usar `route:cache` (Laravel no puede serializar closures).
Route::get('validar/asociado', [UserController::class, 'validarAsociadoCreate'])->name('validar.asociado.form');
Route::post('validar/asociado', [UserController::class, 'validarAsociado'])->name('validar.asociado');

//RESERVAS
Route::prefix('reservas')->name('reserva.')->group(function () {
        Route::get('dashboard', [ResDashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('dashboard/exportar', [ResDashboardController::class, 'exportarInforme'])
            ->name('dashboard.exportar');
        Route::get('dashboard/pdf', [ResDashboardController::class, 'generarPdf'])->name('dashboard.pdf');
        Route::resource('reserva', ResReservaController::class)->names('reserva');
        Route::get('reservaI/{id}/create', [ResReservaController::class, 'createReserva'])->name('inmueble.create')->middleware('auth');
        Route::post('reservaI/store', [ResReservaController::class, 'storeReserva'])
            ->name('inmueble.store')
            ->middleware('auth');
        Route::get('reservaI/{id}/soporte', [ResReservaController::class, 'createSoporte'])
            ->name('inmueble.soporte.create')
            ->middleware('auth');
        Route::post('reservaI/storeSoporte', [ResReservaController::class, 'storeSoporte'])
            ->name('inmueble.soporte.store')
            ->middleware('auth');
        Route::get('verificar/comprobante', [ResReservaController::class, 'reservaspagos'])
            ->name('reservas.pago')
            ->middleware(['auth', 'candirect:reservas.Reserva.pagos']);
        Route::get('reservaI/confirmacion', [ResReservaController::class, 'indexConfirmacion'])
            ->name('inmueble.confirmacion')
            ->middleware(['auth', 'candirect:reservas.reserva.confirmadas']);
        Route::get('reservaI/cartera', [ResReservaController::class, 'indexCartera'])
            ->name('reservas.sinsoporte')
            ->middleware(['auth', 'candirect:reservas.Reserva.cartera']);
        Route::get('reservaI/confirmacion/{id}/show', [ResReservaController::class, 'showConfirmacion'])
            ->name('inmueble.confirmacion.show')
            ->middleware(['auth', 'candirect:reservas.reserva.confirmadas']);
        //Route::post('reservaI/notificar/ajuste', [ResReservaController::class, 'notificarAjuste'])->name('inmueble.notificar.ajuste');
        Route::post('reservaI/calificacion', [ResReservaController::class, 'calificacionAsociado'])
            ->name('inmueble.resenia')
            ->middleware('auth');
        Route::post('reservaI/confirmar', [ResReservaController::class, 'confirmar'])
            ->name('inmueble.confirmar')
            ->middleware('auth');
        Route::get('reservaI/historico', [ResReservaController::class, 'indexHistorico'])
            ->name('inmueble.historico')
            ->middleware(['auth', 'candirect:reservas.reserva.confirmadas']);
        Route::resource('inmueble', ResInmuebleController::class)
            ->names('crudinmuebles')
            ->middleware('auth')
            ->except(['show']);
        Route::get('inmueble/{inmueble}', [ResInmuebleController::class, 'show'])->name('crudinmuebles.show');
        Route::put('inmueble/{id}/toggle', [ResInmuebleController::class, 'toggle'])
            ->name('inmueble.toggle')
            ->middleware(['auth', 'candirect:reservas.inmueble.active']);
    });
//Route::get('/scheduler-run', function () {Artisan::call('schedule:run');return 'Scheduler ejecutado';});
Route::get('/scheduler-run', [ResReservaController::class, 'cancelarReservasSinSoportePago'])->name('reservas.cancelar.auto');


// =========================================================================
// INICIO MÓDULO DE RESERVAS (RSV)
// -------------------------------------------------------------------------
// ARQUITECTURA · 3 NIVELES DE CARGA
//   NIVEL 1 → Página completa (dashboard / portal, con KPIs)
//   NIVEL 2 → Fragmento AJAX por PESTAÑA (tab)      · partials/tab-*.blade.php
//   NIVEL 3 → MICRO-FRAGMENTO dentro de la pestaña  · partials/<dominio>/*.blade.php
//
// MAPA DEL ARCHIVO
//   1. DASHBOARDS Y PORTALES PRINCIPALES (NIVEL 1) .......... admin + cliente
//   2. PETICIONES AJAX Y FRAGMENTOS
//      · Dispatcher genérico del Portal Cliente (?tab=...)
//      · TAB 0 · INICIO (admin) .................................. NIVEL 2
//      · TAB 1 · INMUEBLES (admin) · 4 micro-fragmentos ....... NIVEL 2 + 3
//      · TAB 2 · RESERVAS (admin) · 5 micro + 1 auxiliar ...... NIVEL 2 + 3
//      · TAB 3 · CALENDARIO (admin) · 1 micro-fragmento ....... NIVEL 2 + 3
//      · TAB 4 · FINANZAS (admin) · 2 micro-fragmentos ........ NIVEL 2 + 3
//      · TAB 5 · AUDITORÍA (admin) · 1 micro-fragmento ........ NIVEL 2 + 3
//      · TAB 6 · SOPORTES (admin) · 3 micro-fragmentos ......... NIVEL 2 + 3
//      · PORTAL CLIENTE · 5 TABS (NIVEL 2) + 12 MICRO (NIVEL 3)
//   3. RUTAS ESPECÍFICAS DE ACCIÓN (acciones puntuales PATCH/POST/PUT/GET)
//   4. RUTAS CRUD (Resources) POR DOMINIO:
//      A. Inmuebles · B. Núcleo Transaccional · C. Finanzas
//      D. Comunicación y Reputación · E. Parámetros Base y Auditoría
//
// NOTAS
//   · URIs y NOMBRES de rutas intactos: no rompe ningún JS ni {{ route() }}.
//   · El bloque del PORTAL CLIENTE quedó CONSOLIDADO dentro de la sección 2
//     (antes estaba duplicado al final del grupo; el name 'cliente.fragmento'
//     repetido haría fallar `php artisan route:cache`).
//   · Patrón de nombres: rsv.admin.<tab>.fragmento / rsv.cliente.<dominio>.fragmento
// =========================================================================
// Autorización: 'rsv.autorizacion' (App\Http\Middleware\RsvAutorizacion) exige el permiso de cada
// ruta según su mapa central; lo no mapeado queda cerrado. Roles/permisos: RsvPermissionsSeeder.
Route::middleware(['auth', 'rsv.autorizacion'])
    ->prefix('rsv')
    ->name('rsv.')
    ->group(function () {

        // =====================================================================
        // INICIO 1. DASHBOARDS Y PORTALES PRINCIPALES (NIVEL 1)
        // =====================================================================
        // Panel de control general para administradores (dashboard completo)
        Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        // Panel de autogestión para clientes (portal completo con KPIs del cliente)
        Route::get('/cliente', [ClientePortalController::class, 'index'])->name('cliente.portal');
        // =====================================================================
        // FIN 1. DASHBOARDS Y PORTALES PRINCIPALES
        // =====================================================================


        // =====================================================================
        // INICIO 2. PETICIONES AJAX Y FRAGMENTOS (Sin recarga de página)
        // Carga parcial de vistas Blade agrupadas por pestaña (NIVEL 2) y sus
        // respectivos micro-fragmentos (NIVEL 3).
        // =====================================================================

        // ---------------------------------------------------------------------
        // Dispatcher genérico del PORTAL CLIENTE (compatibilidad histórica):
        // ?tab=<clave> delega a los métodos dedicados del ClientePortalController;
        // si el dedicado falla, sirve la vista whitelisted sin datos (contrato viejo).
        // ---------------------------------------------------------------------
        Route::get('cliente-fragmento', [ClientePortalController::class, 'fragmento'])->name('cliente.fragmento');

        // ---------------------------------------------------------------------
        // DASHBOARD ADMINISTRATIVO · TABS Y MICRO-FRAGMENTOS
        // ---------------------------------------------------------------------

        // --- INICIO 0. TAB INICIO / RESUMEN GENERAL (admin) ---
        Route::get('inicio-fragmento', [AdminDashboardController::class, 'inicioFragmento'])
            ->name('admin.inicio.fragmento'); // partials/tab-inicio.blade.php · NIVEL 2
        // --- FIN 0. TAB INICIO ---

        // --- INICIO 1. TAB INMUEBLES (SECCIÓN 1/5) ---
        // Contenedor principal de la pestaña (partials/tab-inmuebles.blade.php) · NIVEL 2
        Route::get('inmuebles-fragmento', [AdminDashboardController::class, 'inmueblesFragmento'])
            ->name('admin.inmuebles.fragmento');

        // Micro-fragmentos (Nivel 3)
        Route::get('inmuebles-catalogo-fragmento', [AdminDashboardController::class, 'inmueblesCatalogoFragmento'])
            ->name('admin.inmuebles.catalogo.fragmento'); // partials/inmuebles/catalogo.blade.php

        Route::get('inmuebles-tarifa-fragmento', [AdminDashboardController::class, 'inmueblesTarifaFragmento'])
            ->name('admin.inmuebles.tarifa.fragmento'); // partials/inmuebles/tarifa.blade.php

        Route::get('inmuebles-galeria-fragmento', [AdminDashboardController::class, 'inmueblesGaleriaFragmento'])
            ->name('admin.inmuebles.galeria.fragmento'); // partials/inmuebles/galeria.blade.php

        Route::get('inmuebles-tipo-fragmento', [AdminDashboardController::class, 'inmueblesTipoFragmento'])
            ->name('admin.inmuebles.tipo.fragmento'); // partials/inmuebles/tipo.blade.php
        // --- FIN 1. TAB INMUEBLES ---

        // --- INICIO 2. TAB RESERVAS (SECCIÓN 2/5) ---
        // Contenedor principal de la pestaña (partials/tab-reservas.blade.php) · NIVEL 2
        Route::get('reservas-fragmento', [AdminDashboardController::class, 'reservasFragmento'])
            ->name('admin.reservas.fragmento');

        // Micro-fragmentos (Nivel 3)
        Route::get('reservas-lista-fragmento', [AdminDashboardController::class, 'reservasListaFragmento'])
            ->name('admin.reservas.lista.fragmento'); // partials/reservas/reservas.blade.php

        Route::get('reservas-historial-fragmento', [AdminDashboardController::class, 'historialEstadoFragmento'])
            ->name('admin.reservas.historial.fragmento'); // partials/reservas/historial_estado.blade.php

        Route::get('reservas-origen-fragmento', [AdminDashboardController::class, 'origenReservaFragmento'])
            ->name('admin.reservas.origen.fragmento'); // partials/reservas/origen_reserva.blade.php

        Route::get('reservas-huespedes-fragmento', [AdminDashboardController::class, 'reservaHuespedesFragmento'])
            ->name('admin.reservas.huespedes.fragmento'); // partials/reservas/reserva_huespedt.blade.php

        Route::get('reservas-status-fragmento', [AdminDashboardController::class, 'statusFragmento'])
            ->name('admin.reservas.status.fragmento'); // partials/reservas/status.blade.php

        // Búsqueda auxiliar predictiva para el tab de reservas (usuarios/titulares)AdminDashboardController
        Route::get('usuarios-buscar', [AdminDashboardController::class, 'buscarUsuarios'])
            ->name('admin.usuarios.buscar');
        // --- FIN 2. TAB RESERVAS ---

        // --- INICIO 3. TAB CALENDARIO (SECCIÓN 3/5) ---
        // Contenedor principal de la pestaña (partials/tab-calendario.blade.php) · NIVEL 2
        Route::get('calendario-fragmento', [AdminDashboardController::class, 'calendarioFragmento'])
            ->name('admin.calendario.fragmento');

        // Micro-fragmentos (Nivel 3)
        Route::get('bloqueos-fragmento', [AdminDashboardController::class, 'bloqueosFragmento'])
            ->name('admin.bloqueos.fragmento'); // partials/calendario/bloqueos.blade.php
        // --- FIN 3. TAB CALENDARIO ---

        // --- INICIO 4. TAB FINANZAS (SECCIÓN 4/5) ---
        // Contenedor principal de la pestaña (partials/tab-finanzas.blade.php) · NIVEL 2
        Route::get('finanzas-fragmento', [AdminDashboardController::class, 'finanzasFragmento'])
            ->name('admin.finanzas.fragmento');

        // Micro-fragmentos (Nivel 3)
        Route::get('transacciones-fragmento', [AdminDashboardController::class, 'transaccionesFragmento'])
            ->name('admin.transacciones.fragmento'); // partials/finanzas/transacciones.blade.php

        Route::get('pasarelas-fragmento', [AdminDashboardController::class, 'pasarelasFragmento'])
            ->name('admin.pasarelas.fragmento'); // partials/finanzas/pasarela.blade.php
        // --- FIN 4. TAB FINANZAS ---

        // --- INICIO 5. TAB AUDITORÍA (SECCIÓN 5/5) ---
        // Contenedor principal de la pestaña (partials/auditoria-tab.blade.php) · NIVEL 2
        Route::get('auditoria-fragmento', [AdminDashboardController::class, 'auditoriaFragmento'])
            ->name('admin.auditoria.fragmento');

        // Micro-fragmentos (Nivel 3)
        Route::get('auditoria-informes-fragmento', [AdminDashboardController::class, 'auditoriaInformesFragmento'])
            ->name('admin.auditoria.informes.fragmento'); // partials/auditorias/informes.blade.php
        // --- FIN 5. TAB AUDITORÍA ---

        // --- INICIO 6. TAB SOPORTES (NIVEL 2 + MICRO-FRAGMENTOS NIVEL 3) ---
        // Contenedor principal de la pestaña (partials/tab-soportes.blade.php) · NIVEL 2
        Route::get('soportes-fragmento', [AdminDashboardController::class, 'soportesFragmento'])
            ->name('admin.soportes.fragmento');

        // Micro-fragmentos (Nivel 3)
        Route::get('soportes-sin-responder-fragmento', [AdminDashboardController::class, 'soportesSinResponderFragmento'])
            ->name('admin.soportes.sin_responder.fragmento'); // partials/soportes/sin_responder.blade.php

        Route::get('soportes-respondidos-fragmento', [AdminDashboardController::class, 'soportesRespondidosFragmento'])
            ->name('admin.soportes.respondidos.fragmento'); // partials/soportes/respondidos.blade.php

        Route::get('soportes-todos-fragmento', [AdminDashboardController::class, 'soportesTodosFragmento'])
            ->name('admin.soportes.todos.fragmento'); // partials/soportes/todos.blade.php
        // --- FIN 6. TAB SOPORTES ---

        // ---------------------------------------------------------------------
        // PORTAL CLIENTE · TABS (NIVEL 2 · SECCIÓN 1-5/5)
        // Contenedores AJAX de cada pestaña del portal (partials/*-tab.blade.php)
        // ---------------------------------------------------------------------

        // TAB 1/5 · Nueva reserva
        Route::get('cliente-nueva-reserva-fragmento', [ClientePortalController::class, 'nuevaReservaFragmento'])
            ->name('cliente.nueva-reserva.fragmento'); // partials/nueva-reserva-tab.blade.php

        // TAB 2/5 · Mis reservas
        Route::get('cliente-mis-reservas-fragmento', [ClientePortalController::class, 'misReservasFragmento'])
            ->name('cliente.mis-reservas.fragmento'); // partials/mis-reservas-tab.blade.php

        // TAB 3/5 · Historial
        Route::get('cliente-historial-fragmento', [ClientePortalController::class, 'historialFragmento'])
            ->name('cliente.historial.fragmento'); // partials/historial-tab.blade.php

        // TAB 4/5 · Chat
        Route::get('cliente-chat-fragmento', [ClientePortalController::class, 'chatFragmento'])
            ->name('cliente.chat.fragmento'); // partials/chat-tab.blade.php

        // TAB 5/5 · Pagos
        Route::get('cliente-pagos-fragmento', [ClientePortalController::class, 'pagosFragmento'])
            ->name('cliente.pagos.fragmento'); // partials/pagos-tab.blade.php

        // ---------------------------------------------------------------------
        // PORTAL CLIENTE · MICRO-FRAGMENTOS (NIVEL 3)
        // Submódulos dentro de cada tab · partials/<dominio>/<submodulo>.blade.php
        // ---------------------------------------------------------------------

        // Nueva reserva (SECCIÓN 1/5)
        Route::get('cliente-nueva-buscador-fragmento', [ClientePortalController::class, 'nuevaReservaBuscadorFragmento'])
            ->name('cliente.nueva.buscador.fragmento'); // partials/nueva-reserva/buscador.blade.php

        Route::get('cliente-nueva-checkout-fragmento', [ClientePortalController::class, 'nuevaReservaCheckoutFragmento'])
            ->name('cliente.nueva.checkout.fragmento'); // partials/nueva-reserva/checkout.blade.php

        // Mis reservas (SECCIÓN 2/5)
        Route::get('cliente-mis-activas-fragmento', [ClientePortalController::class, 'misReservasActivasFragmento'])
            ->name('cliente.mis.activas.fragmento'); // partials/mis-reservas/activas-pasadas.blade.php

        Route::get('cliente-mis-itinerario-fragmento', [ClientePortalController::class, 'misReservasItinerarioFragmento'])
            ->name('cliente.mis.itinerario.fragmento'); // partials/mis-reservas/itinerario.blade.php

        Route::get('cliente-mis-huespedes-fragmento', [ClientePortalController::class, 'misReservasHuespedesFragmento'])
            ->name('cliente.mis.huespedes.fragmento'); // partials/mis-reservas/huespedes.blade.php

        // Historial (SECCIÓN 3/5)
        Route::get('cliente-historial-estados-fragmento', [ClientePortalController::class, 'historialEstadosFragmento'])
            ->name('cliente.historial.estados.fragmento'); // partials/historial/estados.blade.php

        Route::get('cliente-historial-endosos-fragmento', [ClientePortalController::class, 'historialEndososFragmento'])
            ->name('cliente.historial.endosos.fragmento'); // partials/historial/endosos.blade.php

        // Chat (SECCIÓN 4/5)
        Route::get('cliente-chat-mensajes-fragmento', [ClientePortalController::class, 'chatMensajesFragmento'])
            ->name('cliente.chat.mensajes.fragmento'); // partials/chat/mensajes.blade.php

        Route::get('cliente-chat-receptores-fragmento', [ClientePortalController::class, 'chatReceptoresFragmento'])
            ->name('cliente.chat.receptores.fragmento'); // partials/chat/receptores.blade.php

        // Pagos (SECCIÓN 5/5)
        Route::get('cliente-pagos-transacciones-fragmento', [ClientePortalController::class, 'pagosTransaccionesFragmento'])
            ->name('cliente.pagos.transacciones.fragmento'); // partials/pagos/transacciones.blade.php

        Route::get('cliente-pagos-pasarelas-fragmento', [ClientePortalController::class, 'pagosPasarelasFragmento'])
            ->name('cliente.pagos.pasarelas.fragmento'); // partials/pagos/pasarelas.blade.php

        // Encuesta de satisfacción: destino del enlace firmado del correo (solo el titular)
        Route::get('cliente-encuesta/{encuesta}', [\App\Http\Controllers\Rsv\EncuestaController::class, 'mostrar'])
            ->name('cliente.encuesta.mostrar');
        // «Calificar» desde Mis Reservas / Pagos: abre (o crea) la encuesta de esa reserva
        Route::get('cliente-calificar/{reserva}', [\App\Http\Controllers\Rsv\EncuestaController::class, 'abrir'])
            ->whereNumber('reserva')
            ->name('cliente.encuesta.abrir');
        Route::post('cliente-encuesta/{encuesta}', [\App\Http\Controllers\Rsv\EncuestaController::class, 'responder'])
            ->middleware('throttle:10,1')
            ->name('cliente.encuesta.responder');
        // Ficha pública: calificaciones y reseñas APROBADAS del inmueble (buscador y checkout)
        Route::get('cliente-inmueble/{inmueble}/resenas', [\App\Http\Controllers\Rsv\EncuestaController::class, 'resenasInmueble'])
            ->whereNumber('inmueble')
            ->name('cliente.inmueble.resenas');

        // Panel admin · Encuestas: moderación de reseñas y novedades (permisos en RsvAutorizacion)
        Route::post('resenas/{resena}/aprobar', [\App\Http\Controllers\Rsv\EncuestaAdminController::class, 'aprobar'])->name('resenas.aprobar');
        Route::post('resenas/{resena}/rechazar', [\App\Http\Controllers\Rsv\EncuestaAdminController::class, 'rechazar'])->name('resenas.rechazar');
        Route::post('resenas/{resena}/responder', [\App\Http\Controllers\Rsv\EncuestaAdminController::class, 'responder'])->name('resenas.responder');
        Route::post('novedades/{novedad}/estado', [\App\Http\Controllers\Rsv\EncuestaAdminController::class, 'novedadEstado'])->name('novedades.estado');
        // Módulo Hospedador: llegadas y salidas de SUS inmuebles (rsv.hospedaje.operar) o de todos
        // (rsv.hospedaje.autorizar). ReservaPolicy valida cada reserva; los pagos son solo lectura.
        Route::prefix('hospedaje')->name('hospedaje.')->controller(\App\Http\Controllers\Rsv\HospedajeController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('reservas/{reserva}', 'show')->whereNumber('reserva')->name('show');
            Route::post('reservas/{reserva}/ingreso', 'ingreso')->whereNumber('reserva')->name('ingreso');
            // Verificación en vivo del documento del titular (responde solo sí/no; con límite de intentos)
            Route::post('reservas/{reserva}/verificar-documento', 'verificarDocumento')->whereNumber('reserva')
                ->middleware('throttle:30,1')->name('verificar-documento');
            Route::post('reservas/{reserva}/salida', 'salida')->whereNumber('reserva')->name('salida');
            Route::post('reservas/{reserva}/incumplida', 'incumplida')->whereNumber('reserva')->name('incumplida');
            Route::post('reservas/{reserva}/notas', 'nota')->whereNumber('reserva')->name('nota');
            Route::post('novedades', 'novedad')->name('novedad');
            Route::get('foto', 'foto')->name('foto');
            Route::post('hospedadores', 'asignar')->name('asignar');
            Route::post('hospedadores/{asignacion}/retirar', 'retirar')->whereNumber('asignacion')->name('retirar');
        });

        // Informe de ocupación (admin: todo con ingresos · hospedador: sus inmuebles, sin ingresos)
        Route::prefix('ocupacion')->name('ocupacion.')->controller(\App\Http\Controllers\Rsv\OcupacionController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('excel', 'excel')->name('excel');
            Route::get('pdf', 'pdf')->name('pdf');
        });

        // Panel admin · Encuestas → Preguntas del cuestionario (escritura: rsv.encuestas.configurar)
        Route::post('encuestas/preguntas', [\App\Http\Controllers\Rsv\EncuestaPreguntaController::class, 'store'])->name('encuestas.preguntas.store');
        Route::post('encuestas/preguntas/{pregunta}', [\App\Http\Controllers\Rsv\EncuestaPreguntaController::class, 'update'])->whereNumber('pregunta')->name('encuestas.preguntas.update');
        Route::post('encuestas/preguntas/{pregunta}/retirar', [\App\Http\Controllers\Rsv\EncuestaPreguntaController::class, 'retirar'])->whereNumber('pregunta')->name('encuestas.preguntas.retirar');

        // Panel admin · Propiedades → Indicadores: reservas por estado y por inmueble (filtro de periodo)
        Route::get('inmuebles-indicadores', \App\Http\Controllers\Rsv\InmuebleIndicadoresController::class)->name('inmuebles-indicadores');

        // Panel admin · Soportes → Motivos: lo que el asociado elige antes de WhatsApp / ticket
        Route::post('soporte-motivos', [\App\Http\Controllers\Rsv\SoporteMotivoController::class, 'store'])->name('soporte-motivos.store');
        Route::put('soporte-motivos/{motivo}', [\App\Http\Controllers\Rsv\SoporteMotivoController::class, 'update'])->whereNumber('motivo')->name('soporte-motivos.update');
        Route::post('soporte-motivos/{motivo}/toggle', [\App\Http\Controllers\Rsv\SoporteMotivoController::class, 'toggle'])->whereNumber('motivo')->name('soporte-motivos.toggle');
        // Panel admin · Soportes → Bandeja: los agentes cierran solicitudes (WhatsApp / ticket) con observación y soporte
        Route::post('soporte-solicitudes/{solicitud}/cerrar', [\App\Http\Controllers\Rsv\SoporteSolicitudController::class, 'cerrar'])->whereNumber('solicitud')->name('soporte-solicitudes.cerrar');
        Route::post('soporte-solicitudes/{solicitud}/responder', [\App\Http\Controllers\Rsv\SoporteSolicitudController::class, 'responder'])->whereNumber('solicitud')->name('soporte-solicitudes.responder');
        Route::get('soporte-solicitudes/{solicitud}/adjunto', [\App\Http\Controllers\Rsv\SoporteSolicitudController::class, 'adjunto'])->whereNumber('solicitud')->name('soporte-solicitudes.adjunto');


        // Lectura OCR del comprobante para precargar el formulario de pago (Tesseract local)
        Route::post('cliente-pagos-leer-comprobante', [ClientePortalController::class, 'leerComprobante'])
            ->middleware('throttle:20,1')
            ->name('cliente.pagos.leer-comprobante');

        Route::get('cliente-pagos-reviews-fragmento', [ClientePortalController::class, 'pagosReviewsFragmento'])
            ->name('cliente.pagos.reviews.fragmento'); // partials/pagos/reviews.blade.php

        // =====================================================================
        // FIN 2. PETICIONES AJAX Y FRAGMENTOS
        // =====================================================================


        // =====================================================================
        // INICIO 3. RUTAS ESPECÍFICAS DE ACCIÓN (Previas a los Resources)
        // Acciones puntuales que NO son CRUD completo.
        // =====================================================================

        // Acciones de Inmuebles
        Route::patch('inmuebles/{id}/cambiar-estado', [CatalogoInmuebleController::class, 'cambiarEstado'])->name('inmuebles.cambiar_estado');

        // Acciones de Reservas (Administrador)
        Route::get('reservas/fechas-ocupadas/{inmueble}', [ReservaController::class, 'fechasOcupadasAjax'])->name('reservas.fechas-ocupadas');
        Route::post('reservas/store-ajax', [ReservaController::class, 'storeAjax'])->name('reservas.store-ajax');
        Route::patch('reservas/{id}/cambiar-estado', [ReservaController::class, 'cambiarEstado'])->name('reservas.cambiar_estado');
        // Trazabilidad de "Re asignada": enlaza la reserva original con la nueva del otro titular
        Route::post('reservas/{id}/reasignacion', [ReservaController::class, 'vincularReasignacion'])->name('reservas.reasignacion');

        // [REQ check] Cambiar SOLO la clasificación (tipo) de una propiedad · la usa partials/inmuebles/tipo.blade.php
        Route::put('inmuebles/{id}/tipo', [TipoInmuebleController::class, 'asignarTipo'])->name('inmuebles.tipo.asignar');

        Route::get('reservas/{id}/comprobante-pdf', [ReservaController::class, 'descargarPdfComprobante'])->name('reservas.pdf');

        // Acciones puntuales de Soportes (responder / cambiar estado en plataforma)
        Route::post('soportes/{id}/responder', [MensajeController::class, 'responder'])->name('soportes.responder');
        Route::patch('soportes/{id}/estado', [MensajeController::class, 'cambiarEstado'])->name('soportes.estado');

        // ---------------------------------------------------------------------
        // NUEVA RUTA: API CLIENTE (Consulta disponibilidad en tiempo real)
        // ---------------------------------------------------------------------
        Route::get('cliente-api-disponibilidad/{id}', [ClientePortalController::class, 'getDisponibilidadInmueble'])
            ->name('cliente.api.disponibilidad');

        // Soporte dentro de la reserva: agente en línea → chat; si no → ticket en plataforma Soportes
        Route::get('cliente-soporte/estado', [\App\Http\Controllers\Rsv\SoporteAsociadoController::class, 'estado'])
            ->name('cliente.soporte.estado');
        Route::post('cliente-soporte/ticket', [\App\Http\Controllers\Rsv\SoporteAsociadoController::class, 'crearTicket'])
            ->name('cliente.soporte.ticket');
        // WhatsApp: registra la solicitud (motivo + agente) y devuelve el enlace wa.me prellenado
        Route::post('cliente-soporte/whatsapp', [\App\Http\Controllers\Rsv\SoporteAsociadoController::class, 'whatsapp'])
            ->middleware('throttle:30,1')
            ->name('cliente.soporte.whatsapp');
        // Latido del panel admin: mantiene sessions.last_activity al día para figurar "en línea"
        Route::get('admin/latido', fn () => response()->json(['ok' => true]))->name('admin.latido');

        // =====================================================================
        // FIN 3. RUTAS ESPECÍFICAS DE ACCIÓN
        // =====================================================================


        // =====================================================================
        // INICIO 4. RUTAS CRUD (Resources) ORGANIZADAS POR DOMINIO
        // Cada resource genera index/create/store/show/edit/update/destroy.
        // =====================================================================

        // --- A. Catálogo y Configuración de Inmuebles ---
        Route::resource('inmuebles', CatalogoInmuebleController::class)->parameters(['inmuebles' => 'rsvCatalogoInmueble']);
        Route::resource('tipos-inmuebles', TipoInmuebleController::class)->parameters(['tipos-inmuebles' => 'rsvTipoInmueble']);
        Route::resource('inmueble-multimedia', InmuebleMultimediaController::class)->parameters(['inmueble-multimedia' => 'rsvMultimedia']);
        Route::resource('tarifas-temporadas', TarifaTemporadaController::class)->parameters(['tarifas-temporadas' => 'rsvTarifa']);
        Route::resource('bloqueos-calendario', BloqueoCalendarioController::class)->parameters(['bloqueos-calendario' => 'rsvBloqueo']);

        // --- B. Núcleo Transaccional (Reservas) ---
        Route::resource('reservas', ReservaController::class)->parameters(['reservas' => 'rsvReserva']);
        Route::resource('reserva-huespedes', ReservaHuespedController::class)->parameters(['reserva-huespedes' => 'rsvHuesped']);
        Route::resource('itinerarios', ItinerarioEventoController::class)->parameters(['itinerarios' => 'rsvItinerario']);
        Route::resource('historial-endosos', HistorialEndosoController::class)->parameters(['historial-endosos' => 'rsvEndoso']);
        Route::resource('historial-estados', HistorialEstadoController::class)->parameters(['historial-estados' => 'rsvEstadoLog']);

        // --- C. Finanzas y Pasarelas de Pago ---
        // Verificación de pago en un paso: aprobar + confirmar reserva, o rechazar soporte (rsv.pagos.validar)
        Route::post('transacciones/{rsvTransaccion}/verificar', [TransaccionFinancieraController::class, 'verificar'])
            ->name('transacciones.verificar');
        // Un pago aprobado no se elimina: se anula la aprobación (vuelve a Pendiente) con observación
        Route::post('transacciones/{rsvTransaccion}/anular-aprobacion', [TransaccionFinancieraController::class, 'anularAprobacion'])
            ->name('transacciones.anular-aprobacion');
        Route::resource('transacciones', TransaccionFinancieraController::class)->parameters(['transacciones' => 'rsvTransaccion']);
        Route::resource('pasarelas', PasarelaController::class)->parameters(['pasarelas' => 'rsvPasarela']);

        // --- D. Comunicación y Reputación ---
        Route::resource('mensajes', MensajeController::class)->parameters(['mensajes' => 'rsvMensaje']);
        Route::resource('reviews', ReviewController::class)->parameters(['reviews' => 'rsvReview']);

        // --- E. Parámetros Base y Auditoría ---
        Route::resource('statuses', StatusController::class)->parameters(['statuses' => 'rsvStatus']);
        Route::resource('origen-reservas', OrigenReservaController::class)->parameters(['origen-reservas' => 'rsvOrigen']);
        Route::resource('tipo-receptor', TipoReceptorController::class)->parameters(['tipo-receptor' => 'rsvTipoReceptor']);
        Route::resource('audit-logs', AuditLogController::class)->parameters(['audit-logs' => 'rsvAuditLog']);
        // =====================================================================
        // FIN 4. RUTAS CRUD (Resources) ORGANIZADAS POR DOMINIO
        // =====================================================================

    });
// =========================================================================
// FIN MÓDULO DE RESERVAS (RSV)
// =========================================================================


//TERCEROS
Route::prefix('maestras')
    ->middleware('auth')
    ->name('maestras.')
    ->group(function () {
        // TERCEROS
        // La importación va ANTES del resource, por la misma razón que en Congregaciones: el
        // resource registra GET terceros/{tercero} (show), que si va primero se traga
        // "importar" como si fuera una cédula (route model binding falla -> 404 engañoso).
        Route::prefix('terceros/importar')
            ->name('terceros.importar.')
            ->middleware('candirect:maestras.terceros.importar')
            ->group(function () {
                Route::get('/', [TerceroImportController::class, 'index'])->name('index');
                Route::get('plantilla', [TerceroImportController::class, 'plantilla'])->name('plantilla');
                Route::post('analizar', [TerceroImportController::class, 'analizar'])->name('analizar');
                Route::post('confirmar', [TerceroImportController::class, 'confirmar'])->name('confirmar');
            });

        Route::resource('terceros', MaeTercerosController::class)
            ->except(['edit', 'update'])
            ->names('terceros')
            ->parameters(['terceros' => 'tercero']);
        Route::middleware('candirect:maestras.terceros.update')->group(function () {
            Route::get('terceros/{tercero}/edit', [MaeTercerosController::class, 'edit'])->name('terceros.edit');
            Route::match(['put', 'patch'], 'terceros/{tercero}', [MaeTercerosController::class, 'update'])->name('terceros.update');
        });
        Route::get('terceros/{tercero}/pdf', [MaeTercerosController::class, 'generarPdf'])->name('terceros.generarPdf');

        // COMAE_TER: import genérico del volcado externo de Terceros (no solo pastores). Prefijo
        // propio fuera de "terceros/" a propósito, para no depender del orden con el resource de
        // arriba.
        Route::prefix('comae-ter/importar')
            ->name('comaeter.importar.')
            ->middleware('candirect:maestras.comaeter.importar')
            ->group(function () {
                Route::get('/', [ComaeTerImportController::class, 'index'])->name('index');
                Route::get('plantilla', [ComaeTerImportController::class, 'plantilla'])->name('plantilla');
                Route::get('plantilla-importacion', [ComaeTerImportController::class, 'plantillaImportacion'])->name('plantilla-importacion');
                Route::get('plantilla-estados', [ComaeTerImportController::class, 'plantillaEstados'])->name('plantilla-estados');
                Route::post('analizar-estados', [ComaeTerImportController::class, 'analizarEstados'])->name('analizar-estados');
                Route::post('confirmar-estados', [ComaeTerImportController::class, 'confirmarEstados'])->name('confirmar-estados');
                Route::post('cancelar-estados', [ComaeTerImportController::class, 'cancelarEstados'])->name('cancelar-estados');
                Route::post('analizar', [ComaeTerImportController::class, 'analizar'])->name('analizar');
                Route::post('confirmar', [ComaeTerImportController::class, 'confirmar'])->name('confirmar');
            });

        // TIPO
        Route::resource('tipos', MaeTiposController::class)
            ->names('tipos')
            ->parameters(['tipos' => 'tipo']);

        // CONGREGACION (CORREGIDO)
        // La importación va ANTES del resource: el resource registra un GET
        // congregaciones/{congregacion} (show) que, si va primero, se traga "importar" como si
        // fuera un código de congregación (route model binding falla -> 404 engañoso).
        Route::prefix('congregaciones/importar')
            ->name('congregacion.importar.')
            ->middleware('candirect:maestras.congregaciones.importar')
            ->group(function () {
                Route::get('/', [CongregacionImportController::class, 'index'])->name('index');
                Route::get('plantilla', [CongregacionImportController::class, 'plantilla'])->name('plantilla');
                Route::post('analizar', [CongregacionImportController::class, 'analizar'])->name('analizar');
                Route::post('confirmar', [CongregacionImportController::class, 'confirmar'])->name('confirmar');
            });

        // Antes del resource: GET congregaciones/{congregacion} (show) se tragaría "exportar"
        // como si fuera un código de congregación.
        Route::get('congregaciones/exportar', [MaeCongregacionController::class, 'descargarExcel'])->name('congregacion.exportar');

        Route::resource('congregaciones', MaeCongregacionController::class)
            ->names('congregacion')
            ->parameters(['congregaciones' => 'congregacion']);

        Route::get('buscar-pastor', [MaeCongregacionController::class, 'buscarPastor'])->name('buscar.pastor');

        // DISTRITOS
        Route::get('distritos/exportar', [MaeDistritoController::class, 'descargarExcel'])->name('distrito.exportar');

        Route::resource('distritos', MaeDistritoController::class)
            ->names('distrito')
            ->parameters(['distritos' => 'distrito'])
            ->except(['show']);

        Route::get('departamentos/{region}', [MaeMunicipiosController::class, 'listadepartamentos'])->name('departamentos.listar');
        Route::get('municipios/{departamento}', [MaeMunicipiosController::class, 'listamunicipios'])->name('municipios.listar');
    });
//

//CREDITOS
// Antes del resource por la misma razón que "terceros/importar" en Maestras: el resource
// registra GET creditos/{credito} (show), que si va primero se traga "buscar-tercero" como si
// fuera un id de crédito (route model binding falla -> 404 engañoso).
Route::get('creditos/buscar-tercero', [CreditoController::class, 'buscarTerceros'])
    ->name('creditos.credito.buscar-tercero')
    ->middleware('auth');

Route::get('creditos/historial', [CreditoController::class, 'historial'])
    ->name('creditos.credito.historial')
    ->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('creditos/solicitudes/crear', [SolicitudController::class, 'create'])->name('creditos.solicitud.create');
    Route::post('creditos/solicitudes', [SolicitudController::class, 'store'])->name('creditos.solicitud.store');
    Route::get('creditos/solicitudes/tercero/{tercero}', [SolicitudController::class, 'datosTercero'])->name('creditos.solicitud.datos-tercero');
});

Route::resource('creditos', CreditoController::class)
    ->names('creditos.credito')
    ->middleware(['auth']);

// El controlador ya existía completo (crear/editar/eliminar con validación) pero nunca se había
// conectado — sin rutas, sin vistas, sin menú. ->parameters() fuerza el placeholder a
// {lineas_credito} para que calce con el binding del controlador (LineaCredito $lineas_credito)
// y con route('lineas_credito.index'...) que ya usan sus redirects.
Route::resource('lineas_credito', LineaCreditoController::class)
    ->parameters(['lineas_credito' => 'lineas_credito'])
    ->middleware(['auth']);


// =========================================================================
// MÓDULO DE GESTIÓN DOCUMENTAL (AWS S3 OPTIMIZED) ARCHIVO - TALENTO HUMANO
// =========================================================================
Route::prefix('archivo')
    ->middleware(['auth'])
    ->group(function () {
        // --- GESTIÓN DE CARGOS Y ÁREAS ---

        // Exportación de datos (Se coloca antes del resource)
        Route::get('cargos/export-csv', [GdoCargoController::class, 'exportCsv'])->name('archivo.cargo.export.csv');

        // Ruta segura para ver manuales de funciones desde S3
        Route::get('cargos/{cargo}/ver-manual', [GdoCargoController::class, 'verManual'])->name('archivo.cargo.verManual');

        Route::resource('cargos', GdoCargoController::class)
            ->names('archivo.cargo')
            ->parameters(['cargos' => 'cargo']);

        Route::resource('areas', GdoAreaController::class)
            ->names('archivo.area')
            ->parameters(['areas' => 'area']);

        // --- GESTIÓN DE EMPLEADOS (Controlador Unificado) ---
        // Rutas para el CRUD de empleados
        Route::get('empleados', [GdoEmpleadoController::class, 'index'])->name('archivo.empleado.index');

        // Prellenado del modal "Nuevo Empleado" desde MaeTerceros
        Route::get('empleados/buscar-tercero', [GdoEmpleadoController::class, 'buscarTercero'])->name('archivo.empleado.buscarTercero');

        Route::post('empleados', [GdoEmpleadoController::class, 'store'])->name('archivo.empleado.store');

        Route::put('empleados/{empleado}', [GdoEmpleadoController::class, 'update'])->name('archivo.empleado.update');

        Route::delete('empleados/{empleado}', [GdoEmpleadoController::class, 'destroy'])->name('archivo.empleado.destroy');

        // Visualización de Foto de Perfil (URL Firmada S3)
        Route::get('empleados/{id}/foto', [GdoEmpleadoController::class, 'verFoto'])->name('archivo.empleado.verFoto');

        // --- GESTIÓN DE DOCUMENTOS ADICIONALES (Implementación S3) ---
        // Subida de documentos adicionales
        Route::post('empleados/storeDocumento', [GdoEmpleadoController::class, 'storeDocumento'])->name('archivo.empleado.storeDocumento');

        // Rutas para ver y descargar documentos (ahora en GdoEmpleadoController)
        Route::get('empleados/verDocumento/{id}', [GdoEmpleadoController::class, 'verDocumento'])->name('archivo.empleado.verDocumento');

        Route::get('empleados/downloadDocumento/{id}', [GdoEmpleadoController::class, 'downloadDocumento'])->name('archivo.empleado.downloadDocumento');

        // Eliminación física y lógica de documentos adicionales
        Route::delete('empleados/documentos/{id}', [GdoEmpleadoController::class, 'destroyDocumento'])->name('archivo.empleado.destroyDocumento');

        // Ruta para el menú de navegación (apunta al mismo método index)
        Route::get('gdodocsempleados', [GdoEmpleadoController::class, 'index'])->name('archivo.gdodocsempleados.index');

        // --- CONFIGURACIONES MAESTRAS ---
        Route::resource('gdotipodocumento', GdoTipoDocumentoController::class)
            ->names('archivo.gdotipodocumento')
            ->parameters(['gdotipodocumento' => 'tipoDocumento']);

        Route::resource('categorias', GdoCategoriaDocumentoController::class)
            ->names('archivo.categorias')
            ->parameters(['categorias' => 'categoria']);

        // --- GESTIÓN DE FUNCIONES (ACTUALIZADO) ---

        // CRUD Principal de Funciones
        Route::resource('funciones', \App\Http\Controllers\Archivo\GdoFuncionController::class)
            ->names('archivo.funcion')
            ->parameters(['funciones' => 'funcion']);

        // Ruta para asignar una función a un cargo (Crear o Actualizar Pivot)
        Route::post('funciones/asignar-cargo', [\App\Http\Controllers\Archivo\GdoFuncionController::class, 'asignarCargo'])->name('archivo.funcion.asignarCargo');

        // NUEVA RUTA: Cambiar estado Activo/Inactivo (Reemplaza a desvincular)
        Route::put('funciones/{cargo}/{funcion}/estado', [\App\Http\Controllers\Archivo\GdoFuncionController::class, 'cambiarEstadoVinculo'])->name('archivo.funcion.cambiarEstadoVinculo');
    });
// FIN DE GESTIÓN DOCUMENTAL

// =============================
//   MÓDULO DE INTERACCIONES
// =============================
Route::prefix('interactions')
    ->middleware(['auth'])
    ->name('interactions.')
    ->group(function () {
        // Antes solo exigían sesión iniciada (auth): cualquier usuario del sistema, sin
        // importar su perfil, podía entrar por URL directa aunque no tuviera el módulo en su
        // menú. menu.interacciones ya es el permiso que decide si alguien ve "Daytrack" en el
        // menú (ver layouts/actions/interacciones.blade.php) — aquí se exige también para
        // entrar a las pantallas, no solo para verlas listadas.
        Route::middleware('candirect:menu.interacciones')->group(function () {
            // 📄 Página principal (lista de interacciones)
            Route::get('/', [InteractionController::class, 'index'])->name('index');

            // 🔎 Auditoría: el listado completo con filtros finos (antes la pestaña "Todos" de
            // arriba, movida aquí para no saturar la pantalla principal).
            Route::get('/auditoria', [InteractionController::class, 'auditoria'])->name('auditoria');

            // 🔎 Buscar Cliente (CRM): historial completo de un cliente puntual, sin importar
            // quién lo atendió — ver InteractionController::buscarCliente().
            Route::get('/buscar-cliente', [InteractionController::class, 'buscarCliente'])->name('buscar-cliente');

            // 🔔 Alertas propias (vencidas + pendientes) — campanita del header (fuera del
            // módulo también, ver components/alertas-interacciones.blade.php) y aviso
            // recordatorio cada 3 horas.
            Route::get('/alertas', [InteractionController::class, 'alertas'])->name('alertas.index');

            // Decisión forzada (responder/posponer) del aviso cada 3 horas — ver
            // AlertasInteraccionesService::registrarDecision().
            Route::post('/alertas/decision', [InteractionController::class, 'registrarDecisionAlerta'])->name('alertas.decision');

            // 📊 Informe / Dashboard de interacciones
            Route::get('/report', [InteractionController::class, 'report'])->name('report');

            // 📄 NUEVO: Descargar/Ver PDF del Informe de interacciones
            Route::get('/report/pdf', [InteractionController::class, 'reportPdf'])->name('report.pdf');

            // ➕ Crear nueva interacción
            Route::get('/create', [InteractionController::class, 'create'])->name('create');
            Route::post('/', [InteractionController::class, 'store'])->name('store');

            // 👁️ Mostrar detalle
            Route::get('/{interaction}/show', [InteractionController::class, 'show'])->name('show');

            // 🚀 NUEVA RUTA PARA AJAX (Punto 3): Obtener seguimientos dinámicamente
            Route::get('/{interaction}/seguimientos', [InteractionController::class, 'getSeguimientos'])->name('seguimientos.ajax');

            // ✏️ Editar / actualizar
            Route::get('/{interaction}/edit', [InteractionController::class, 'edit'])->name('edit');
            Route::put('/{interaction}', [InteractionController::class, 'update'])->name('update');

            // 🗑️ Eliminar
            Route::delete('/{interaction}', [InteractionController::class, 'destroy'])->name('destroy');

            // 📌 AJAX: Obtener datos del cliente por cod_ter
            Route::get('/cliente/{cod_ter}', [InteractionController::class, 'getCliente'])->name('cliente.show');

            // 📌 AJAX: Buscar clientes para Select2
            Route::get('/search-clients', [InteractionController::class, 'searchClients'])->name('search-clients');

            // 🆕 NUEVA RUTA: Buscar usuarios para Select2 (Delegar a otro)
            Route::get('/search-users', [InteractionController::class, 'searchUsers'])->name('searchUsers');

            // 🆕 NUEVA RUTA: Obtener el distrito de un cliente
            Route::get('/clientes/{client_id}/distrito', [InteractionController::class, 'getClientDistrict'])->name('clientes.distrito');

            // 🆕 NUEVA RUTA: Actualizar el distrito de un cliente
            Route::put('/clientes/{client_id}/actualizar-distrito', [InteractionController::class, 'updateClientDistrict'])->name('clientes.actualizar-distrito');

            // 🆕 RUTA DE SEGUIMIENTOS
            Route::post('/seguimientos/store', [IntSeguimientoController::class, 'store'])->name('seguimientos.store');
        });

        // Catálogos del módulo (canales, tipos, resultados, próximas acciones): antes también
        // solo exigían sesión iniciada. interacciones.parametros.index ya es el permiso que
        // decide si alguien ve el submenú "Parámetros" — quien no lo tiene podía igual entrar
        // por URL directa y, por ejemplo, cambiar qué resultado cuenta como "exitoso" para
        // todos los agentes.
        Route::middleware('candirect:interacciones.parametros.index')->group(function () {
            // --- 📡 GRUPO DE RUTAS PARA CANALES DE INTERACCIÓN ---
            Route::prefix('channels')
                ->name('channels.')
                ->group(function () {
                    Route::get('/', [IntChannelController::class, 'index'])->name('index');
                    Route::get('/create', [IntChannelController::class, 'create'])->name('create');
                    Route::post('/', [IntChannelController::class, 'store'])->name('store');
                    Route::get('/{channel}', [IntChannelController::class, 'show'])->name('show');
                    Route::get('/{channel}/edit', [IntChannelController::class, 'edit'])->name('edit');
                    Route::put('/{channel}', [IntChannelController::class, 'update'])->name('update');
                    Route::delete('/{channel}', [IntChannelController::class, 'destroy'])->name('destroy');
                });

            // --- 📡 GRUPO DE RUTAS PARA TIPOS DE INTERACCIÓN ---
            Route::prefix('types')
                ->name('types.')
                ->group(function () {
                    Route::get('/', [IntTypeController::class, 'index'])->name('index');
                    Route::get('/create', [IntTypeController::class, 'create'])->name('create');
                    Route::post('/', [IntTypeController::class, 'store'])->name('store');
                    Route::get('/{type}', [IntTypeController::class, 'show'])->name('show');
                    Route::get('/{type}/edit', [IntTypeController::class, 'edit'])->name('edit');
                    Route::put('/{type}', [IntTypeController::class, 'update'])->name('update');
                    Route::delete('/{type}', [IntTypeController::class, 'destroy'])->name('destroy');
                });

            // --- 📡 GRUPO DE RUTAS PARA RESULTADOS DE INTERACCIÓN ---
            Route::prefix('outcomes')
                ->name('outcomes.')
                ->group(function () {
                    Route::get('/', [IntOutcomeController::class, 'index'])->name('index');
                    Route::get('/create', [IntOutcomeController::class, 'create'])->name('create');
                    Route::post('/', [IntOutcomeController::class, 'store'])->name('store');
                    Route::get('/{outcome}', [IntOutcomeController::class, 'show'])->name('show');
                    Route::get('/{outcome}/edit', [IntOutcomeController::class, 'edit'])->name('edit');
                    Route::put('/{outcome}', [IntOutcomeController::class, 'update'])->name('update');
                    Route::delete('/{outcome}', [IntOutcomeController::class, 'destroy'])->name('destroy');
                });

            // --- 📡 GRUPO DE RUTAS PARA PRÓXIMAS ACCIONES ---
            Route::prefix('next_actions')
                ->name('next_actions.')
                ->group(function () {
                    Route::get('/', [IntNextActionController::class, 'index'])->name('index');
                    Route::get('/create', [IntNextActionController::class, 'create'])->name('create');
                    Route::post('/', [IntNextActionController::class, 'store'])->name('store');
                    Route::get('/{action}', [IntNextActionController::class, 'show'])->name('show');
                    Route::get('/{action}/edit', [IntNextActionController::class, 'edit'])->name('edit');
                    Route::put('/{action}', [IntNextActionController::class, 'update'])->name('update');
                    Route::delete('/{action}', [IntNextActionController::class, 'destroy'])->name('destroy');
                });

            // --- 📡 GRUPO DE RUTAS PARA LÍNEAS (propio de Interacciones, por área — independiente
            // de las Líneas de Crédito de Cartera, ver 2026_09_24_090000_...) ---
            Route::prefix('lineas')
                ->name('lineas.')
                ->group(function () {
                    Route::get('/', [IntLineaController::class, 'index'])->name('index');
                    Route::get('/create', [IntLineaController::class, 'create'])->name('create');
                    Route::post('/', [IntLineaController::class, 'store'])->name('store');
                    Route::get('/{linea}', [IntLineaController::class, 'show'])->name('show');
                    Route::get('/{linea}/edit', [IntLineaController::class, 'edit'])->name('edit');
                    Route::put('/{linea}', [IntLineaController::class, 'update'])->name('update');
                    Route::delete('/{linea}', [IntLineaController::class, 'destroy'])->name('destroy');
                });

            // --- 📡 GRUPO DE RUTAS PARA MOTIVOS NO EFECTIVO ---
            Route::prefix('motivos_no_efectivo')
                ->name('motivos_no_efectivo.')
                ->group(function () {
                    Route::get('/', [IntMotivoNoEfectivoController::class, 'index'])->name('index');
                    Route::get('/create', [IntMotivoNoEfectivoController::class, 'create'])->name('create');
                    Route::post('/', [IntMotivoNoEfectivoController::class, 'store'])->name('store');
                    Route::get('/{motivo}', [IntMotivoNoEfectivoController::class, 'show'])->name('show');
                    Route::get('/{motivo}/edit', [IntMotivoNoEfectivoController::class, 'edit'])->name('edit');
                    Route::put('/{motivo}', [IntMotivoNoEfectivoController::class, 'update'])->name('update');
                    Route::delete('/{motivo}', [IntMotivoNoEfectivoController::class, 'destroy'])->name('destroy');
                });
        });

        // ==========================================================
        // 💬 NUEVO: MÓDULO DE CHAT / MENSAJERÍA (CASOS DE USO)
        // ==========================================================

        // --- 🖥️ 0. RUTA PRINCIPAL (LA QUE FALTABA) ---
        Route::get('/chat', [IntChatController::class, 'index'])->name('chat.index')->middleware('auth','can:interacciones.chat.index');
        // --- 📂 1. RUTAS PARA WORKSPACES (Espacios de trabajo) ---
        Route::prefix('workspaces')
            ->name('workspaces.')
            ->group(function () {
                Route::post('/', [IntWorkspaceController::class, 'store'])->name('store');
            });

        // --- 🗣️ 2. RUTAS PARA CONVERSACIONES (Salas de Chat) ---
        Route::prefix('conversations')
            ->name('conversations.')
            ->group(function () {
                // Iniciar o recuperar chat privado (Messenger Style)
                Route::post('/private', [IntConversationController::class, 'iniciarChatPrivado'])->name('startPrivate');
                Route::get('/usuarios-disponibles', [IntConversationController::class, 'usuariosDisponibles'])->name('usuariosDisponibles');

                Route::post('/contextual', [IntConversationController::class, 'storeContextual'])->name('storeContextual');

                // RUTA: Para invitar participantes a un chat existente
                Route::post('/add-participants', [IntConversationController::class, 'addParticipants'])->name('addParticipants');
                Route::delete('/remove-participant/{participant}', [IntConversationController::class, 'removeParticipant'])->name('removeParticipant');
            });

        // --- ✉️ 3. RUTAS PARA MENSAJES (Envío e Hilos) ---
        Route::prefix('messages')
            ->name('messages.')
            ->group(function () {
                Route::post('/', [IntMessageController::class, 'store'])->name('store');
            });
    });
//FIN INTERACCIONES

// =============================
//   MÓDULO DE PROYECTOS
// =============================
Route::middleware('auth')
    ->prefix('flujo')
    ->name('flujo.')
    ->group(function () {
        // Rutas personalizadas de Workflows
        // 1. Generar PDF
        Route::get('workflows/{workflow}/pdf', [WorkflowController::class, 'generatePdf'])->name('workflows.pdf');

        // 2. ACTUALIZAR EQUIPO (AJAX) - ESTA ES LA RUTA NUEVA
        Route::put('workflows/{workflow}/update-team', [WorkflowController::class, 'updateTeam'])->name('workflows.updateTeam');

        // Workflows (Resource estándar)
        Route::resource('workflows', WorkflowController::class)
            ->names('workflows')
            ->parameters(['workflows' => 'workflow']);

        // Tasks
        Route::resource('tasks', TaskController::class)
            ->names('tasks')
            ->parameters(['tasks' => 'task']);

        // Histories (index, show, store, destroy)
        Route::resource('histories', TaskHistoryController::class)
            ->only(['index', 'show', 'store', 'destroy'])
            ->names('histories')
            ->parameters(['histories' => 'taskHistory']);

        // Comments
        Route::resource('comments', TaskCommentController::class)
            ->names('comments')
            ->parameters(['comments' => 'comment']);

        // Auditoría
        Route::get('/auditoria/pdf', [AuditoriaProyectosController::class, 'exportPdf'])->name('auditoria.pdf');

        Route::get('/auditoria', [AuditoriaProyectosController::class, 'index'])->name('auditoria.index');

        // Nuevo tablero principal
        Route::get('/tablero', [TableroController::class, 'index'])->name('tablero');
    });
// FIN PROYECTOS

// =============================
//   MÓDULO DE SOPORTES
// =============================
Route::middleware(['auth', 'candirect:menu.soporte'])
    ->prefix('soportes')
    ->name('soportes.')
    ->group(function () {
        // ---------------------------------------------------
        // 1. DASHBOARD Y ESTADÍSTICAS
        // ---------------------------------------------------

        // Tablero principal
        Route::get('tablero', [ScpTableroParametroController::class, 'index'])
            ->name('tablero')
            ->middleware('candirect:soporte.lista.administrador');

        // Vista de Estadísticas
        Route::get('estadisticas', [ScpEstadisticaController::class, 'index'])
            ->name('estadisticas')
            ->middleware('candirect:soporte.lista.administrador');

        // API AJAX para los gráficos — antes sin middleware ("para evitar bloqueos en fetch"),
        // pero candirect responde 404 (no redirige), así que no rompe el fetch: cualquier
        // usuario autenticado podía pedir este endpoint directo por URL y ver todos los KPIs y
        // el detalle de tickets de todo el módulo, sin pasar por el permiso que sí protege la
        // pantalla que lo consume.
        Route::get('estadisticas/data', [ScpEstadisticaController::class, 'getDashboardData'])
            ->name('estadisticas.data')
            ->middleware('candirect:soporte.lista.administrador');

        // ---------------------------------------------------
        // 2. CONFIGURACIÓN Y PARAMÉTRICAS (RESOURCES)
        // ---------------------------------------------------
        // Mismo permiso que Tablero/Estadísticas: estos CRUD son justamente lo que cuelga del
        // menú "Parámetros de Soportes", ya marcado como solo-administrador — antes cualquier
        // usuario autenticado podía crear/editar/borrar categorías, estados, prioridades, tipos,
        // subtipos, tipos de observación y agentes sin ningún permiso de por medio.
        Route::resource('categorias', ScpCategoriaController::class)
            ->parameters(['categorias' => 'scpCategoria'])
            ->middleware('candirect:soporte.lista.administrador');

        Route::resource('estados', ScpEstadoController::class)
            ->parameters(['estados' => 'scpEstado'])
            ->middleware('candirect:soporte.lista.administrador');

        Route::resource('prioridades', ScpPrioridadController::class)
            ->parameters(['prioridades' => 'scpPrioridad'])
            ->middleware('candirect:soporte.lista.administrador');

        Route::resource('tipos', ScpTipoController::class)
            ->parameters(['tipos' => 'scpTipo'])
            ->middleware('candirect:soporte.lista.administrador');

        Route::resource('subtipos', ScpSubTipoController::class)
            ->parameters(['subtipos' => 'scpSubtipo'])
            ->middleware('candirect:soporte.lista.administrador');

        Route::resource('tipoObservaciones', ScpTipoObservacionController::class)
            ->parameters(['tipoObservaciones' => 'scpTipoObservacion'])
            ->middleware('candirect:soporte.lista.administrador');

        // ---------------------------------------------------
        // 3. GESTIÓN DE USUARIOS (AGENTES)
        // ---------------------------------------------------
        // Rutas con Hash (Edit/Update) - IMPORTANTE: Deben ir antes del resource estándar
        Route::get('usuarios/{hash}/edit', [ScpUsuarioController::class, 'edit'])
            ->name('usuarios.edit')
            ->middleware('candirect:soporte.lista.administrador');

        Route::put('usuarios/{hash}', [ScpUsuarioController::class, 'update'])
            ->name('usuarios.update')
            ->middleware('candirect:soporte.lista.administrador');

        // CRUD Base de usuarios (Excluyendo lo que manejan las rutas Hash)
        Route::resource('usuarios', ScpUsuarioController::class)
            ->parameters(['usuarios' => 'scpUsuario'])
            ->except(['edit', 'update'])
            ->middleware('candirect:soporte.lista.administrador');

        // ---------------------------------------------------
        // 4. GESTIÓN PRINCIPAL DE SOPORTES
        // ---------------------------------------------------

        // --- Rutas Específicas (Deben ir ANTES del Resource 'soportes' para evitar conflictos) ---

        // 🔍 Buscador Rápido (Autocompletado JS)
        Route::get('buscar-rapido', [ScpSoporteController::class, 'quickSearch'])->name('buscar.rapido');

        // 📂 Vistas filtradas predefinidas
        Route::get('pendientes', [ScpSoporteController::class, 'pendientes'])->name('pendientes');

        Route::get('mis-soportes', [ScpSoporteController::class, 'misSoportes']) // Ver tickets asignados a mí
            ->name('mis-soportes');

        Route::get('sin-asignar', [ScpSoporteController::class, 'sinAsignar'])->name('sinAsignar');

        // ⚙️ Acciones sobre el soporte
        Route::get('descargar/{id}', [ScpSoporteController::class, 'descargarSoporte'])->name('descargar');

        Route::get('ver/{id}', [ScpSoporteController::class, 'verSoporte'])->name('ver');

        // Asignar agente y Cambiar Estado (Acciones específicas)
        Route::post('{scpSoporte}/asignar', [ScpSoporteController::class, 'asignarAgente'])->name('asignar');

        Route::post('{scpSoporte}/cambiar-estado', [ScpSoporteController::class, 'cambiarEstado'])->name('cambiarEstado');

        // --- Resource Principal (CRUD Completo) ---
        Route::resource('soportes', ScpSoporteController::class)->parameters(['soportes' => 'scpSoporte']);

        // ---------------------------------------------------
        // 5. OBSERVACIONES Y ADJUNTOS
        // ---------------------------------------------------
        Route::post('soportes/{scpSoporte}/observaciones', [ScpSoporteController::class, 'storeObservacion'])->name('observaciones.store');

        Route::delete('soportes/{scpSoporte}/observaciones/{scpObservacion}', [ScpSoporteController::class, 'destroyObservacion'])->name('observaciones.destroy');

        // Descarga de adjuntos de observaciones
        Route::get('observaciones/adjunto/{id}', [ScpSoporteController::class, 'descargarAdjuntoObservacion'])->name('observaciones.adjunto');

        // ---------------------------------------------------
        // 6. FILTROS DINÁMICOS (AJAX SELECTS)
        // ---------------------------------------------------
        Route::get('tipos/filtro/{categoria}', [ScpSoporteController::class, 'getTiposByCategoria'])->name('tipos.byCategoria');

        // ---------------------------------------------------
        // 6. FILTROS DINÁMICOS (AJAX SELECTS)
        // ---------------------------------------------------
        Route::get('tipos/filtro/{categoria}', [ScpSoporteController::class, 'getTiposByCategoria'])->name('tipos.byCategoria');

        Route::get('subtipos/filtro/{tipo}', [ScpSoporteController::class, 'getSubTipos'])->name('subtipos.byTipo');

        // ---------------------------------------------------
        // 7. NOTIFICACIONES Y CORREOS
        // ---------------------------------------------------
        // Notificaciones (JSON para la campana del navbar)
        Route::get('notificaciones', [ScpSoporteController::class, 'getNotificaciones'])->name('notificaciones');

        // Vista completa de notificaciones
        Route::get('notificaciones/detalladas', [ScpSoporteController::class, 'getNotificacionesDetalladas'])
            ->name('notificaciones.detalladas')
            ->middleware('auth');

        // Acción manual de reenvío de correo
        Route::get('enviar-correo-escalado/{id}', [ScpNotificacionController::class, 'enviarCorreoEscalado'])->name('enviarCorreoEscalado');

        // Alerta forzada (soportes asignados a mí, sin cerrar) — réplica de la de Interacciones,
        // ver ScpAlertaController / AlertasSoportesService.
        Route::get('alertas/pendientes', [ScpAlertaController::class, 'pendientes'])->name('alertas.pendientes');
        Route::post('alertas/decision', [ScpAlertaController::class, 'registrarDecision'])->name('alertas.decision');
    });
//FIN SOPORTE

// ==========================================
//   MÓDULO DE INVENTARIOS
// ==========================================
Route::middleware(['auth'])
    ->prefix('inventario')
    ->name('inventario.')
    ->group(function () {
        // ---------------------------------------------------
        // 1. DASHBOARD Y ESTADÍSTICAS
        // ---------------------------------------------------

        // Tablero Principal
        Route::get('tablero', [TableroInventarioController::class, 'index'])->name('tablero');

        // ---------------------------------------------------
        // 2. GESTIÓN DE COMPRAS (Entradas)
        // ---------------------------------------------------

        // Descargar Factura PDF (Sistema)
        Route::get('compras/{id}/descargar-factura', [CompraController::class, 'descargarFactura'])->name('compras.descargar');

        // Ver Archivo Adjunto en AWS S3
        Route::get('compras/{id}/archivo', [CompraController::class, 'verArchivoS3'])->name('compras.archivo');

        // Crear nueva Referencia (Producto) desde el Modal (AJAX)
        Route::post('referencias/ajax', [CompraController::class, 'storeReferenciaAjax'])->name('referencias.ajax');

        // Actualizar Referencia existente desde el Modal (AJAX) <-- RUTA AÑADIDA
        Route::put('referencias/ajax/{id}', [CompraController::class, 'updateReferenciaAjax'])->name('referencias.ajax.update');

        // CRUD Completo de Compras
        Route::resource('compras', CompraController::class)->parameters(['compras' => 'invCompra']);

        // ---------------------------------------------------
        // 3. OPERACIONES DE MOVIMIENTOS (Actas)
        // ---------------------------------------------------

        // Generar PDF del Acta (Entrega/Devolución)
        Route::get('movimientos/{id}/pdf', [MovimientoController::class, 'generarPdf'])->name('movimientos.pdf');

        // Subir PDF Firmado a AWS S3 <-- RUTA NUEVA AGREGADA AQUÍ
        Route::post('movimientos/{id}/upload', [MovimientoController::class, 'uploadActaFirmada'])->name('movimientos.upload');

        // CRUD Completo de Movimientos
        Route::resource('movimientos', MovimientoController::class)->parameters(['movimientos' => 'invMovimiento']);

        // ---------------------------------------------------
        // 4. MANTENIMIENTOS Y REPARACIONES
        // ---------------------------------------------------

        // Subir Factura/Acta de Mantenimiento a AWS S3 <-- RUTA NUEVA AGREGADA AQUÍ
        Route::post('mantenimientos/{id}/upload', [MantenimientoController::class, 'uploadActa'])->name('mantenimientos.upload');

        Route::resource('mantenimientos', MantenimientoController::class)->parameters(['mantenimientos' => 'invMantenimiento']);
        // ---------------------------------------------------
        // 5. ALMACÉN DE ACTIVOS (Núcleo)
        // ---------------------------------------------------

        // --- Rutas Específicas ---

        // Generar Reporte PDF Profesional de Activos (Filtrado)
        Route::get('activos/reporte-pdf', [ActivoController::class, 'generarReportePdf'])->name('activos.pdf');

        // Generar Reporte Excel de Activos (Filtrado) <-- NUEVA RUTA
        Route::get('activos/reporte-excel', [ActivoController::class, 'generarReporteExcel'])->name('activos.excel');

        // Vista de Alertas (Garantías por vencer)
        Route::get('activos/alertas', [ActivoController::class, 'alertas'])->name('activos.alertas');

        // Hoja de Vida (Vista detallada para imprimir)
        Route::get('activos/{id}/hoja-vida', [ActivoController::class, 'hojaVida'])->name('activos.hoja_vida');

        // Buscador AJAX para autocompletado
        Route::get('activos/buscar', [ActivoController::class, 'buscarAjax'])->name('activos.buscar');

        // --- RUTA PARA EL MODAL DE COMPRA (AJAX) ---
        // Esta ruta conecta el botón del Edit con el método que agregamos al ActivoController
        Route::get('detalle-compra/ajax/{id}', [ActivoController::class, 'getDetalleCompraAjax'])->name('detalle-compra.ajax');

        // --- CRUD Principal ---
        Route::resource('activos', ActivoController::class)->parameters(['activos' => 'invActivo']);

        // ---------------------------------------------------
        // 6. CATÁLOGOS Y CONFIGURACIÓN
        // ---------------------------------------------------

        // Catálogos Simples
        Route::resource('marcas', MarcaController::class)->parameters(['marcas' => 'invMarca']);

        Route::resource('bodegas', BodegaController::class)->parameters(['bodegas' => 'invBodega']);

        Route::resource('estados', EstadoController::class)->parameters(['estados' => 'invEstado']);

        Route::resource('metodos-pago', MetodoPagoController::class)->parameters(['metodos-pago' => 'invMetodo']);

        // --- GESTIÓN AVANZADA DE CLASIFICACIÓN (Jerarquía) ---

        // 1. Rutas para CREAR Catálogos Base (POST)
        Route::post('clasificacion/store-grupo', [ClasificacionController::class, 'storeGrupo'])->name('clasificacion.grupo.store');
        Route::post('clasificacion/store-linea', [ClasificacionController::class, 'storeLinea'])->name('clasificacion.linea.store');
        Route::post('clasificacion/store-tipo', [ClasificacionController::class, 'storeTipo'])->name('clasificacion.tipo.store');

        // 2. Rutas para ACTUALIZAR Catálogos Base (PUT)
        Route::put('clasificacion/update-grupo/{id}', [ClasificacionController::class, 'updateGrupo'])->name('clasificacion.grupo.update');
        Route::put('clasificacion/update-linea/{id}', [ClasificacionController::class, 'updateLinea'])->name('clasificacion.linea.update');
        Route::put('clasificacion/update-tipo/{id}', [ClasificacionController::class, 'updateTipo'])->name('clasificacion.tipo.update');

        // 3. Ruta para ELIMINAR Paramétricos
        Route::delete('clasificacion/destroy-parametro/{id}/{tipo}', [ClasificacionController::class, 'destroyParametro'])->name('clasificacion.parametro.destroy');

        // 4. Resource Principal (Subgrupos - Tabla final)
        Route::resource('clasificacion', ClasificacionController::class)->parameters(['clasificacion' => 'invSubgrupo']);

        // ---------------------------------------------------
        // 7. FILTROS DINÁMICOS (AJAX)
        // ---------------------------------------------------

        // Rutas para llenar selects dependientes vía JS
        Route::get('clasificacion/lineas/{grupo_id}', [ClasificacionController::class, 'getLineasByGrupo'])->name('ajax.lineas');

        Route::get('clasificacion/subgrupos/{linea_id}', [ClasificacionController::class, 'getSubgruposByLinea'])->name('ajax.subgrupos');
    });
// FIN MÓDULO INVENTARIOS

// ==========================================
//   MÓDULO DE CORRESPONDENCIA
// ==========================================
Route::middleware(['auth'])
    ->prefix('correspondencia')
    ->name('correspondencia.')
    ->group(function () {
        // ---------------------------------------------------
        // 1. DASHBOARD (TABLERO UNIFICADO)
        // ---------------------------------------------------
        Route::get('tablero', [CorrespondenciaController::class, 'tablero'])
            ->name('tablero')
            ->middleware('candirect:correspondencia.usuario.admin');

        Route::get('tablero/pdf', [CorrespondenciaController::class, 'generarReportePdf'])
            ->name('tablero.pdf')
            ->middleware('candirect:correspondencia.usuario.admin');

        // ---------------------------------------------------
        // 2. GESTIÓN DE CORRESPONDENCIA (CRUD)
        // ---------------------------------------------------
        Route::resource('correspondencias', CorrespondenciaController::class)->parameters(['correspondencias' => 'correspondencia']);
        Route::get('correspondencias/{id}/historial-pdf', [CorrespondenciaController::class, 'descargarHistorialPdf'])->name('correspondencias.historialPdf');

        // AJAX: Consultas dinámicas para la UI
        Route::get('ajax/correspondencias-por-estado/{estado_id}', [CorrespondenciaController::class, 'getByEstado'])->name('ajax.correspondencias.estado');

        Route::get('ajax/trds-por-flujo/{flujo_id}', [CorrespondenciaController::class, 'getTrdsByFlujo'])->name('ajax.trds.flujo');

        Route::get('ajax/remitente-por-codigo/{cod_ter}', [CorrespondenciaController::class, 'getRemitenteByCodigo'])->name('ajax.remitente.codigo');

        Route::get('ajax/remitentes-buscar', [CorrespondenciaController::class, 'buscarRemitentes'])
            ->name('ajax.remitentes.buscar')
            ->middleware('candirect:correspondencia.asignar.remitente');

        // ---------------------------------------------------
        // 3. FLUJOS Y PROCESOS
        // ---------------------------------------------------
        Route::resource('flujos', FlujoDeTrabajoController::class)->parameters(['flujos' => 'flujo']);

        // --- RUTA NUEVA PARA ACCIONES MASIVAS ---
        Route::post('procesos/bulk', [ProcesoController::class, 'bulkAction'])->name('procesos.bulk');

        // CRUD de procesos
        Route::resource('procesos', ProcesoController::class)->parameters(['procesos' => 'proceso']);

        // Gestión de Usuarios en Procesos
        Route::post('procesos/{proceso}/asignar-usuario', [ProcesoController::class, 'asignarUsuario'])->name('procesos.asignarUsuario');

        // Gestión de Usuarios en Procesos
        Route::post('procesos/{proceso}/asignar-usuario', [ProcesoController::class, 'asignarUsuario'])->name('procesos.asignarUsuario');

        Route::delete('procesos/{proceso}/remover-usuario/{user_id}', [ProcesoController::class, 'removerUsuario'])->name('procesos.removerUsuario');

        // --- NUEVAS RUTAS DE ESTADOS PARA PROCESOS ---
        Route::post('procesos/{proceso}/guardar-estado', [ProcesoController::class, 'guardarEstado'])->name('procesos.guardarEstado');

        Route::delete('procesos/estado/{id}', [ProcesoController::class, 'eliminarEstado'])->name('procesos.eliminarEstado');
        // ----------------------------------------------

        Route::get('ajax/usuarios-proceso/{proceso_id}', [ProcesoController::class, 'getUsuariosByProceso'])->name('ajax.usuarios.proceso');

        // ---------------------------------------------------
        // 4. NOTIFICACIONES
        // ---------------------------------------------------
        Route::resource('notificaciones', NotificacionController::class)->parameters(['notificaciones' => 'notificacion']);

        Route::post('notificaciones/{notificacion}/marcar-leida', [NotificacionController::class, 'marcarLeida'])->name('notificaciones.marcarLeida');

        // ---------------------------------------------------
        // 5. TRD (Tablas de Retención Documental)
        // ---------------------------------------------------
        Route::resource('trds', TrdController::class)->parameters(['trds' => 'trd']);

        // ---------------------------------------------------
        // 6. PLANTILLAS
        // ---------------------------------------------------
        Route::resource('plantillas', PlantillaController::class)->parameters(['plantillas' => 'plantilla']);

        // ---------------------------------------------------
        // 7. COMUNICACIONES DE SALIDA
        // ---------------------------------------------------
        Route::resource('comunicaciones-salida', ComunicacionSalidaController::class)->parameters(['comunicaciones-salida' => 'comunicacionSalida']);

        Route::get('comunicaciones-salida/{comunicacionSalida}/descargar-pdf', [ComunicacionSalidaController::class, 'descargarPdf'])->name('comunicaciones-salida.descargar');

        // RUTA CORREGIDA: Cambiamos el parámetro a {id} y agregamos "Pdf" al nombre
        Route::get('comunicaciones-salida/{id}/descargar-pdf', [ComunicacionSalidaController::class, 'descargarPdf'])->name('comunicaciones-salida.descargarPdf');
        // ---------------------------------------------------
        // 8. TRACKING DE PROCESOS (HISTORIAL/SEGUIMIENTO)
        // ---------------------------------------------------
        Route::resource('correspondencias-procesos', CorrespondenciaProcesoController::class)->parameters(['correspondencias-procesos' => 'correspondenciaProceso']);

        Route::post('correspondencias-procesos/{correspondenciaProceso}/marcar-notificado', [CorrespondenciaProcesoController::class, 'marcarNotificado'])->name('correspondencias-procesos.marcarNotificado');

        // ---------------------------------------------------
        // 9. CONFIGURACIÓN DE ESTADOS (MAESTRO)
        // ---------------------------------------------------
        Route::resource('estados', CorrEstadoController::class)->parameters(['estados' => 'estado']);

        // ---------------------------------------------------
        // 10. MEDIOS DE RECEPCIÓN (NUEVO)
        // ---------------------------------------------------
        Route::resource('medios-recepcion', MedioRecepcionController::class)->parameters(['medios-recepcion' => 'medios_recepcion']);
    });
// FIN MÓDULO DE CORRESPONDENCIA

//VISITAS
Route::middleware('auth')
    ->prefix('visitas')
    ->name('visitas.')
    ->group(function () {
        // Buscar cliente para autocompletado
        Route::get('/cliente/buscar', [VisitaCorpenController::class, 'buscarCliente'])->name('cliente.buscar');

        // Tablero general de visitas
        Route::get('tablero', [VisitaCorpenController::class, 'index'])->name('tablero');

        // Visitas Corpen (Resource)
        Route::resource('corpen', VisitaCorpenController::class)
            ->names([
                'index' => 'corpen.index',
                'create' => 'corpen.create',
                'store' => 'corpen.store',
                'show' => 'corpen.show',
                'edit' => 'corpen.edit',
                'update' => 'corpen.update',
                'destroy' => 'corpen.destroy',
            ])
            ->parameters(['corpen' => 'visitaCorpen']);
    });

//QUIZ TI
Route::get('/indicators/quiz', [QuizController::class, 'quizinicio'])->name('indicators.quiz.inicio');
Route::get('/indicators/quiz/{prueba}/preguntas', [QuizController::class, 'generarpreguntas'])->name('indicators.quiz.preguntas');
Route::post('/indicators/validarcorreo', [QuizController::class, 'validar'])->name('indicators.validar.correo');
Route::post('/indicators/quiz/store', [QuizController::class, 'storeQuiz'])->name('indicators.quiz.store');

Route::prefix('indicators')->group(function () {
    // Ruta nueva para exportar el informe protegida con el middleware auth
    Route::get('/quiz/exportar', [QuizController::class, 'exportarInforme'])->name('indicators.quiz.exportar')->middleware('auth');

    Route::resource('quizes', QuizController::class)->names('indicators.quizes')->middleware('auth');
});


//Indicadores
Route::prefix('indicators')->group(function () {
    Route::resource('indicador', IndicadoresController::class)->names('indicators.indicadores')->middleware('auth');
    Route::post('/generar/informe', [IndicadoresController::class, 'descargarInforme'])
        ->name('indicators.indicadores.descargar')
        ->middleware('auth');
});


// ==========================================
//   MÓDULO DE ASOCIADOS (PASTORES)
// ==========================================
Route::middleware(['auth'])
    ->prefix('asociados')
    ->name('asociados.')
    ->group(function () {

        // 0. DASHBOARD E INDICADORES (Vista y filtrado AJAX de KPIs/Gráficos)
        Route::get('tablero', [MaeAsociadoController::class, 'dashboard'])
            ->name('dashboard');

        // ---------------------------------------------------
        // 1. FLUJO DE SINCRONIZACIÓN MASIVA EXCEL Y ESTADOS
        // ---------------------------------------------------
        Route::middleware(['can:ecm.sincronizacionmasiva.index'])->group(function () {

            // Vista principal del panel de carga, descarga y validación de estados
            Route::get('sincronizar', [MaeAsociadoController::class, 'excelIndex'])
                ->name('sincronizar.index');

            // Acción: Descarga la base de datos completa actual en formato .xlsx
            Route::get('descargar-excel', [MaeAsociadoController::class, 'descargarExcel'])
                ->name('sincronizar.descargar');

            // Paso 1: Procesa el archivo Excel, valida la estructura y lo aloja en Caché/Sesión
            Route::post('subir-excel', [MaeAsociadoController::class, 'subirExcel'])
                ->name('sincronizar.subir');

            // Paso 2: Ejecuta el Upsert masivo transaccional en la BD desde la mesa de validación
            Route::post('confirmar-sincronizacion', [MaeAsociadoController::class, 'confirmarSincronizacion'])
                ->name('sincronizar.confirmar');

            // Auditoría: Compara mae_asociados.estado frente a MaeTerceros.estado
            Route::post('sincronizar/validar-estados', [MaeAsociadoController::class, 'validarEstadosTerceros'])
                ->name('sincronizar.validar-estados');

            // Actualización: Sincroniza mae_asociados.estado según MaeTerceros.estado
            Route::post('sincronizar/actualizar-estados', [MaeAsociadoController::class, 'actualizarEstadosTerceros'])
                ->name('sincronizar.actualizar-estados');

        });

        // ---------------------------------------------------
        // 2. GESTIÓN DEL MAESTRO DE ASOCIADOS (CRUD)
        // ---------------------------------------------------
        Route::resource('maestro', MaeAsociadoController::class)
            ->parameters(['maestro' => 'maeAsociado']);

        // API/AJAX: Busca si ya existe el expediente de un ASOCIADO por cédula
        Route::get('buscar-cedula/{cedula}', [MaeAsociadoController::class, 'buscarCedula'])
            ->name('buscar-cedula');

        // API/AJAX: Busca en la base de datos MAESTRA DE TERCEROS para el autollenado
        Route::get('buscar-tercero/{cedula}', [MaeAsociadoController::class, 'buscarTerceroMaestro'])
            ->name('buscar-tercero');

        // ---------------------------------------------------
        // 3. GESTIÓN DOCUMENTAL (ECM Y ARCHIVO FÍSICO)
        // ---------------------------------------------------
        Route::get('ecm', [MaeAsociadoController::class, 'ecmIndex'])
            ->name('ecm.index');

    });
// FIN MÓDULO ASOCIADOS

// ==========================================
//   MÓDULO DE DEMOGRAFÍA (GEOGRAFÍA)
// ==========================================
Route::middleware(['auth'])
    ->prefix('demograficos')
    ->name('demograficos.')
    ->group(function () {

        // 0. DASHBOARD E INDICADORES
        Route::get('tablero', [DemografiaController::class, 'dashboard'])
            ->name('dashboard');

        // ---------------------------------------------------
        // 1. FLUJO DE SINCRONIZACIÓN MASIVA EXCEL (NUEVO)
        // ---------------------------------------------------
        Route::middleware(['candirect:ecm.sincronizacionmasiva.index'])
            ->group(function () {

            // Vista principal del panel de carga y descarga de plantillas
            Route::get('sincronizar', [DemografiaController::class, 'excelIndex'])
                ->name('sincronizar.index');

            // Acción: Descarga la base de datos completa actual en formato .xlsx
            Route::get('descargar-excel', [DemografiaController::class, 'descargarExcel'])
                ->name('sincronizar.descargar');

            // Paso 1: Procesa el archivo Excel, valida la estructura y lo aloja temporalmente
            Route::post('subir-excel', [DemografiaController::class, 'subirExcel'])
                ->name('sincronizar.subir');

            // Paso 2: Ejecuta el Upsert masivo transaccional en la BD (Múltiples hojas)
            Route::post('confirmar-sincronizacion', [DemografiaController::class, 'confirmarSincronizacion'])
                ->name('sincronizar.confirmar');
        });

        // ---------------------------------------------------
        // 2. GESTIÓN DEL MAESTRO DEMOGRÁFICO (CRUD)
        // ---------------------------------------------------
        // Rutas resource para listar, crear, editar y eliminar registros manualmente
        Route::resource('maestro', DemografiaController::class)
            ->parameters(['maestro' => 'demografia']);

    });

// FIN MÓDULO DEMOGRAFÍA -

// ==========================================
//   MÓDULO DE INTEGRACIONES
// ==========================================
Route::middleware(['auth'])
    ->prefix('integraciones')
    ->name('integraciones.')
    ->group(function () {

        // ---------------------------------------------------
        // 0. VISTAS PRINCIPALES (PANEL ÚNICO / DASHBOARDS)
        // ---------------------------------------------------

        // Vista principal: Dashboard con estado global e historial de logs
        Route::get('/', [PanelIntegracionController::class, 'index'])->name('index');

        // ---------------------------------------------------
        // 1. DETALLES Y SIMULADORES DE APIS
        // ---------------------------------------------------

        // Vista de detalle y simulador interactivo para la API Pastors
        Route::get('/pastors', [PanelIntegracionController::class, 'show'])->name('show.pastors');

        // (Aquí podrás agregar futuras vistas de otras APIs. Ej: /pagos, /envios)

        // ---------------------------------------------------
        // 2. EJECUCIÓN DE PRUEBAS Y CONSUMO DE ENDPOINTS
        // ---------------------------------------------------

        // Ejecuta la prueba de conexión a Pastors, mide tiempo y guarda el log
        Route::post('/test/pastors', [PanelIntegracionController::class, 'testPastors'])->name('test.pastors');

        // Configuración de credenciales del CRM Corpentunida (guarda un client_secret,
        // así que a diferencia del resto de este grupo exige permiso explícito además de auth).
        Route::get('/corpentunida-crm', [CorpentunidaCrmConfigController::class, 'edit'])
            ->middleware('candirect:admin.integraciones.corpentunida.index')
            ->name('corpentunida-crm.edit');
        Route::post('/corpentunida-crm', [CorpentunidaCrmConfigController::class, 'update'])
            ->middleware('candirect:admin.integraciones.corpentunida.index')
            ->name('corpentunida-crm.update');

    });
// FIN MÓDULO INTEGRACIONES

// ==========================================
//   MÓDULO SIA CERTIFICADOS (MOTOR DE OPERACIONES)
// ==========================================
Route::middleware(['auth'])
    ->prefix('certificados')
    ->name('certificados.')
    ->group(function () {

        // ---------------------------------------------------
        // 1. GESTIÓN DE CARTERA / BACKOFFICE
        // ---------------------------------------------------
        Route::middleware('candirect:certificados.operaciones.index')->group(function () {

        // Matriz Principal del Motor de Operaciones
        Route::get('operaciones', [OperacionController::class, 'index'])->name('operaciones.index');

        // --- RUTAS ESTÁTICAS (Sin {id} - Deben ir antes) ---

        // Creación manual de operaciones (desde el modal)
        Route::post('operaciones/store', [OperacionController::class, 'store'])->name('operaciones.store');

        // Programar alerta a nivel de Lote/Bloque
        Route::post('operaciones/alerta-bloque', [OperacionController::class, 'programarAlertaBloque'])->name('operaciones.alerta_bloque');

        // Configuración de Notificaciones (Masiva, Selectiva e Individual)
        Route::post('operaciones/config/masivo', [OperacionController::class, 'configuracionMasiva'])->name('operaciones.config.masivo');
        Route::post('operaciones/config/selectivo', [OperacionController::class, 'configuracionSelectiva'])->name('operaciones.config.selectivo');
        Route::post('operaciones/config/individual', [OperacionController::class, 'configuracionIndividual'])->name('operaciones.config.individual');

        // CERTIFICADOS: Generación Masiva (CORREGIDO AL OPERACION CONTROLLER)
        Route::post('operaciones/generar-masivo', [OperacionController::class, 'generarMasivo'])->name('operaciones.pdf_masivo');

        // Proceso de creación automática de terceros faltantes
        Route::post('ingesta/crear-terceros', [IngestaController::class, 'crearTercerosFaltantes'])->name('ingesta.crear_terceros');


        // --- RUTAS DINÁMICAS (Con {id} - Deben ir después) ---

        // Detalle y trazabilidad de una operación específica (Líneas, Estados, Alertas)
        Route::get('operaciones/{id}', [OperacionController::class, 'show'])->name('operaciones.show');

        // Acciones Operativas (Transiciones, Asignaciones, Notificaciones)
        Route::post('operaciones/{id}/transicionar-estado', [OperacionController::class, 'transicionarEstado'])->name('operaciones.transicionar');
        Route::post('operaciones/{id}/asignar-tipo', [OperacionController::class, 'asignarTipo'])->name('operaciones.asignar_tipo');
        Route::post('operaciones/{id}/programar-alerta', [OperacionController::class, 'programarAlerta'])->name('operaciones.programar_alerta');
        Route::post('operaciones/{id}/toggle-notificacion', [OperacionController::class, 'toggleNotificacion'])->name('operaciones.toggle_notificacion');

        // CERTIFICADOS: Procesamiento Individual (Guarda en BD antes de mostrar PDF)
        Route::post('operaciones/{id}/procesar-individual', [OperacionController::class, 'procesarIndividual'])->name('operaciones.procesar_individual');

        // CERTIFICADOS: Generación de Gestión Manual (Un clic)
        Route::post('operaciones/{id}/gestion-manual', [OperacionController::class, 'generarCertificadoGestionManual'])->name('operaciones.gestion_manual');

        // --- Toggle para activar/inactivar configuración operativa ---
        Route::patch('operaciones/config/{id}/toggle', [OperacionController::class, 'toggleEstado'])->name('operaciones.config.toggle');

        // --- Actualizar parámetros lógicos (JSON), justificación y estado ---
        Route::put('operaciones/config/{id}/update-parametros', [OperacionController::class, 'updateParametrosJson'])->name('operaciones.config.update_parametros');

        // Actualizar líneas desde la Hoja de Cálculo (Edición Rápida)
        Route::put('operaciones/{id}/lineas', [OperacionController::class, 'actualizarLineas'])->name('operaciones.actualizar_lineas');

        // Actualizar únicamente el estado API de una factura específica dentro de un bloque/lote
        Route::put('facturas/{idFactura}/bloque/{numeroBloque}/estado-api', [OperacionController::class, 'actualizarEstadoApiPorBloque'])->name('operaciones.estado_api.bloque');

        // Actualizar datos de maestra (Tercero) desde la vista de Operación
        Route::put('operaciones/{id}/tercero', [OperacionController::class, 'actualizarTercero'])->name('operaciones.actualizar_tercero');

        // INFORME CLIENTE: Generación de reporte de comportamiento
        Route::get('operaciones/{id}/informe-cliente', [OperacionController::class, 'generarInformeCliente'])->name('operaciones.informe_cliente');

        // CERTIFICADOS: Generación Individual (CORREGIDO AL OPERACION CONTROLLER)
        Route::get('operaciones/{id}/generar-pdf', [OperacionController::class, 'generarIndividual'])->name('operaciones.pdf_individual');

        }); // fin candirect:certificados.operaciones.index


        // ---------------------------------------------------
        // 2. PORTAL DE ATENCIÓN / FRONT DESK
        // ---------------------------------------------------
        Route::middleware('candirect:certificados.frontdesk.index')->group(function () {

        // Vista de Login/Búsqueda (No protegida estrictamente por rol cliente aún, pero agrupada aquí)
        Route::get('frontdesk', [PortalClienteController::class, 'index'])->name('frontdesk.index');

        // Autenticación por NIT
        Route::post('frontdesk/autenticar', [PortalClienteController::class, 'autenticarPorNit'])->name('frontdesk.autenticar');

        // Dashboard Cliente (Consulta de Lecturas)
        Route::get('frontdesk/dashboard', [PortalClienteController::class, 'consultarLecturas'])->name('frontdesk.dashboard');

        // Cerrar sesión del portal
        Route::post('frontdesk/logout', [PortalClienteController::class, 'logout'])->name('frontdesk.logout');

        }); // fin candirect:certificados.frontdesk.index


        // ---------------------------------------------------
        // 3. CONFIGURACIÓN CENTRAL Y CATÁLOGOS
        // ---------------------------------------------------
        // catalogos.* y config.* comparten la misma pantalla (ConfiguracionController) — un
        // único permiso para las dos, ver migración crear_permisos_de_certificados.
        Route::middleware('candirect:certificados.catalogos.index')->group(function () {

        // Panel Central Unificado (Parámetros Core y Catálogos Base)
        Route::get('configuracion', [ConfiguracionController::class, 'index'])->name('config.index');

        // Alias para el menú de "Catálogos y Acciones" que apunta a la misma vista central
        Route::get('catalogos', [ConfiguracionController::class, 'index'])->name('catalogos.index');

        // Acciones de Configuración Core (JSONB y Reglas)
        Route::post('configuracion/store', [ConfiguracionController::class, 'storeConfig'])->name('config.store');

        /* // RUTAS PARA ALTERNAR ESTADOS (Toggles) */
        /* // 1. Alterna el estado de una Acción de Vencimiento (Catálogo) */
        Route::put('configuracion/accion/{id}/toggle', [ConfiguracionController::class, 'toggleAccionVencimiento'])->name('config.toggle_accion');

        // 2. Alterna el estado activo de una Configuración Core/Regla JSON
        Route::put('configuracion/estado/{id}/toggle', [ConfiguracionController::class, 'toggleEstadoConfig'])->name('config.toggle_estado');

        // Gestión de Catálogos
        Route::post('catalogos/store-accion', [ConfiguracionController::class, 'storeAccionVencimiento'])->name('catalogos.store_accion');
        Route::post('catalogos/store-tipo', [ConfiguracionController::class, 'storeTipo'])->name('catalogos.store_tipo');
        Route::post('catalogos/store-estado', [ConfiguracionController::class, 'storeEstado'])->name('catalogos.store_estado');
        Route::post('catalogos/store-tipo-alerta', [ConfiguracionController::class, 'storeTipoAlerta'])->name('catalogos.store_tipo_alerta');

        // Configuración de orígenes y eventos (Catálogos)
        Route::post('config/origen-evento', [ConfiguracionController::class, 'storeOrigenEvento'])->name('catalogos.store_origen_evento');
        Route::post('config/evento-auditoria', [ConfiguracionController::class, 'storeEventoAuditoria'])->name('catalogos.store_evento_auditoria');

        }); // fin candirect:certificados.catalogos.index


        // ---------------------------------------------------
        // 4. ÁREA TÉCNICA / BACKSTAGE - INGESTA ERP
        // ---------------------------------------------------
        Route::middleware('candirect:certificados.ingesta.index')->group(function () {

        // Panel de Lotes Crudos (Staging)
        Route::get('ingesta', [IngestaController::class, 'index'])->name('ingesta.index');

        // Crear un Periodo contable (Año/Mes)
        Route::post('ingesta/periodos', [IngestaController::class, 'storePeriodo'])->name('periodos.store');

        // Activar/Desactivar periodos (Interruptores)
        Route::put('ingesta/periodos/{id}/toggle', [IngestaController::class, 'togglePeriodo'])->name('periodos.toggle');
        Route::put('ingesta/periodos/anio/{anio}/toggle', [IngestaController::class, 'toggleAnio'])->name('periodos.toggle_anio');

        // Carga el EXCEL
        Route::post('ingesta/cargar', [IngestaController::class, 'cargarExcel'])->name('ingesta.cargar');
        Route::get('ingesta/cargar/progreso', [IngestaController::class, 'progresoCarga'])->name('ingesta.cargar.progreso');

        // Proceso de Inyección Masiva (Motor ETL)
        Route::post('ingesta/inyectar', [IngestaController::class, 'inyectarBloques'])->name('ingesta.inyectar');

        // Anulación INDIVIDUAL de un registro (Mantiene el nombre que ya usas en la vista)
        Route::put('ingesta/registro/{id}/anular', [IngestaController::class, 'anularRegistro'])->name('ingesta.anular');

        // Anulación MASIVA de todo un lote
        Route::put('ingesta/bloque/{bloque}/anular', [IngestaController::class, 'anularLote'])->name('ingesta.anular_bloque');

        }); // fin candirect:certificados.ingesta.index


        // ---------------------------------------------------
        // 5. ÁREA TÉCNICA / BACKSTAGE - AUDITORÍA
        // ---------------------------------------------------
        Route::middleware('candirect:certificados.auditoria.index')->group(function () {

        // Panel de Bitácora de Auditoría
        Route::get('auditoria', [AuditoriaCertificadosController::class, 'index'])->name('auditoria.index');

        // Registro de Nueva Transacción JSON (Permite recibir por Web/API)
        Route::post('auditoria/registrar', [AuditoriaCertificadosController::class, 'registrarTransaccion'])->name('auditoria.registrar');

        // Gestión de Catálogos Técnicos (Orígenes y Eventos) - CREACIÓN
        Route::post('auditoria/store-origen', [AuditoriaCertificadosController::class, 'storeOrigenEvento'])->name('auditoria.store_origen');
        Route::post('auditoria/store-evento', [AuditoriaCertificadosController::class, 'storeEventoAuditoria'])->name('auditoria.store_evento');

        // Gestión de Catálogos Técnicos (Orígenes y Eventos) - ACTUALIZACIÓN
        Route::put('auditoria/origen/{id}', [AuditoriaCertificadosController::class, 'updateOrigenEvento'])->name('auditoria.update_origen');
        Route::put('auditoria/evento/{id}', [AuditoriaCertificadosController::class, 'updateEventoAuditoria'])->name('auditoria.update_evento');

        }); // fin candirect:certificados.auditoria.index

        // ---------------------------------------------------
        // 6. MÓDULO DE INFORMES Y ESTADÍSTICAS
        // ---------------------------------------------------
        // Quedó por accidente dentro del candirect de Auditoría (artefacto del merge que la
        // trajo) — permiso propio, ver migración crear_permiso_certificados_informes.
        Route::middleware('candirect:certificados.informes.index')->prefix('informes')->name('informes.')->group(function () {
            Route::get('/', [InformeController::class, 'index'])->name('index');
            Route::get('/{bloque}', [InformeController::class, 'show'])->name('show'); // Dashboard del Lote (Bloque)
            Route::post('/exportar-pdf', [InformeController::class, 'exportarPdf'])->name('exportar_pdf');
            // download/configurar/programar/generar-masivo/store quedaron registradas apuntando
            // a métodos que no existen en InformeController (download/configurar/programar/
            // generarMasivo/store) — ninguna vista las usa hoy. Quitadas para no dejar rutas que
            // truenan con 500 si alguien las llega a enlazar; re-agregar cuando el controlador
            // tenga esos métodos.
        });

    });
// FIN MÓDULO SIA CERTIFICADOS

// =============================
// MÓDULO SGRH (Recursos Humanos)
// =============================
// Bloque A (Núcleo): colaboradores + consulta/edición de terceros + cargos y áreas.
Route::prefix('sgrh')
    ->name('sgrh.')
    ->middleware(['auth'])
    ->group(function () {
        // Colaboradores: permisos por acción (sgrh.empleado.index|store|update), igual criterio
        // que sgrh.contrato.* — index es de solo lectura (para poder darle acceso a alguien
        // únicamente para consultar, ej. auditoría, sin poder editar nada). No hay
        // sgrh.empleado.destroy: no existe una acción de borrar colaboradores.
        Route::middleware('can:sgrh.empleado.index')->group(function () {
            Route::get('empleados', [SgrhEmpleadoController::class, 'index'])->name('empleado.index');
            Route::get('empleados/{empleado}/edit', [SgrhEmpleadoController::class, 'edit'])->name('empleado.edit');
        });
        Route::middleware('can:sgrh.empleado.store')->group(function () {
            Route::get('empleados/create', [SgrhEmpleadoController::class, 'create'])->name('empleado.create');
            Route::get('empleados/buscar-tercero', [SgrhEmpleadoController::class, 'buscarTercero'])->name('empleado.buscarTercero');
            Route::post('empleados', [SgrhEmpleadoController::class, 'store'])->name('empleado.store');
        });
        // Importar colaboradores desde Excel (crea y actualiza: exige store y update)
        Route::middleware(['can:sgrh.empleado.store', 'can:sgrh.empleado.update'])
            ->controller(\App\Http\Controllers\Sgrh\ImportarColaboradoresController::class)->group(function () {
                Route::get('empleados/importar', 'form')->name('empleado.importar');
                Route::get('empleados/importar/plantilla', 'plantilla')->name('empleado.importar.plantilla');
                Route::post('empleados/importar', 'analizar')->name('empleado.importar.analizar');
                Route::post('empleados/importar/confirmar', 'confirmar')->name('empleado.importar.confirmar');
            });
        Route::middleware('can:sgrh.empleado.update')->group(function () {
            Route::put('empleados/{empleado}', [SgrhEmpleadoController::class, 'update'])->name('empleado.update');

            // Dependientes económicos: se gestionan inline desde la ficha del colaborador
            // (modal en sgrh.empleado.edit), sin páginas propias de index/create/edit — es
            // parte de "editar" al colaborador, mismo permiso.
            Route::post('empleados/{empleado}/dependientes', [SgrhDependienteController::class, 'store'])->name('dependiente.store');
            Route::put('dependientes/{dependiente}', [SgrhDependienteController::class, 'update'])->name('dependiente.update');
            Route::delete('dependientes/{dependiente}', [SgrhDependienteController::class, 'destroy'])->name('dependiente.destroy');

            // Estudios: mismo patrón que dependientes — inline desde la ficha del colaborador.
            Route::post('empleados/{empleado}/estudios', [SgrhEstudioController::class, 'store'])->name('estudio.store');
            Route::put('estudios/{estudio}', [SgrhEstudioController::class, 'update'])->name('estudio.update');
            Route::delete('estudios/{estudio}', [SgrhEstudioController::class, 'destroy'])->name('estudio.destroy');
        });

        // Consulta/edición acotada del tercero (solo Identificación/Información Personal/
        // Ubicación/Contacto) para RR. HH. — no usa el editor genérico de Maestras/Terceros,
        // que trae secciones (Financiera, Comercial, Tributaria) que no aplican aquí.
        // Permisos separados: sgrh.tercero.show (solo consulta) y sgrh.tercero.edit (edita).
        // Se usa `can:` (no `candirect`) para que funcione tanto si el permiso se asigna
        // directo al usuario como si se hereda de un rol.
        Route::get('terceros/{tercero}', [SgrhEmpleadoController::class, 'showTercero'])
            ->name('tercero.show')->middleware('can:sgrh.tercero.show');
        Route::get('terceros/{tercero}/edit', [SgrhEmpleadoController::class, 'editTercero'])
            ->name('tercero.edit')->middleware('can:sgrh.tercero.edit');
        Route::put('terceros/{tercero}', [SgrhEmpleadoController::class, 'updateTercero'])
            ->name('tercero.update')->middleware('can:sgrh.tercero.edit');

        // Cargos y Áreas: catálogos propios de SGRH (sgrh_areas/sgrh_cargos), poblados una
        // sola vez con los datos reales de gdo_area/gdo_cargo (módulo Archivo/"Gestión") vía
        // la migración 2026_08_31_210002_migrate_gdo_area_cargo_data_to_sgrh — gdo_area/
        // gdo_cargo siguen activos aparte, no quedan enlazados a estas tablas.
        // Sin 'show': el índice ya lista todo con acciones de editar/eliminar.
        // Catálogos de estructura (Áreas, Cargos con su jefe inmediato/director, Tipos de
        // contrato): solo con sgrh.catalogos.gestionar. Antes bastaba con iniciar sesión, y
        // cualquier usuario podía cambiar la cadena de aprobación de vacaciones y permisos.
        Route::middleware('can:sgrh.catalogos.gestionar')->group(function () {
            Route::resource('areas', SgrhAreaController::class)->except('show')->names('area')->parameters(['areas' => 'area']);
            // Jefe inmediato / director de cada cargo desde Excel. Antes del resource para que
            // «importar-jefes» no se lea como {cargo}.
            Route::controller(\App\Http\Controllers\Sgrh\ImportarJefesController::class)->group(function () {
                Route::get('cargos/importar-jefes', 'form')->name('cargo.importar-jefes');
                Route::get('cargos/importar-jefes/plantilla', 'plantilla')->name('cargo.importar-jefes.plantilla');
                Route::post('cargos/importar-jefes', 'analizar')->name('cargo.importar-jefes.analizar');
                Route::post('cargos/importar-jefes/confirmar', 'confirmar')->name('cargo.importar-jefes.confirmar');
            });
            Route::resource('cargos', SgrhCargoController::class)->except('show')->names('cargo')->parameters(['cargos' => 'cargo']);
            Route::resource('tipos-contrato', SgrhTipoContratoController::class)->except('show')->names('tipo-contrato')->parameters(['tipos-contrato' => 'tipo_contrato']);
        });

        // Gestión contractual: historial de contratos por colaborador + alertas de vencimiento
        // (30/60 días). Sin 'show': se edita o se consulta desde el índice/alertas/colaborador.
        // Permisos por acción (sgrh.contrato.index|store|update|destroy), combinables al armar
        // roles en Admin > Roles: solo lectura = solo index; "solo nuevo" = index+store; editar
        // sin eliminar = index+store+update; admin con CRUD completo = los 4. Igual criterio que
        // sgrh.tercero.show/edit más arriba: se usa `can:` (no `candirect`) para que funcione
        // tanto si el permiso se asigna directo al usuario como si se hereda de un rol.
        Route::middleware('can:sgrh.contrato.index')->group(function () {
            Route::get('contratos', [SgrhContratoController::class, 'index'])->name('contrato.index');
            Route::get('contratos/alertas', [SgrhContratoController::class, 'alertas'])->name('contrato.alertas');
            Route::get('contrato-modificaciones/{modificacion}/ver', [SgrhContratoController::class, 'verModificacion'])->name('contrato.modificacion.ver');
            Route::get('empleados/{empleado}/historial-contratos/imprimir', [SgrhContratoController::class, 'imprimirHistorialEmpleado'])->name('contrato.historial.imprimir');
        });
        Route::middleware('can:sgrh.contrato.store')->group(function () {
            Route::get('contratos/create', [SgrhContratoController::class, 'create'])->name('contrato.create');
            Route::post('contratos', [SgrhContratoController::class, 'store'])->name('contrato.store');
            // Importar contratos desde Excel (crea; actualiza existentes solo si se confirma; ver ImportadorContratos)
            Route::controller(\App\Http\Controllers\Sgrh\ImportarContratosController::class)->group(function () {
                Route::get('contratos/importar', 'form')->name('contrato.importar');
                Route::get('contratos/importar/plantilla', 'plantilla')->name('contrato.importar.plantilla');
                Route::post('contratos/importar', 'analizar')->name('contrato.importar.analizar');
                Route::post('contratos/importar/confirmar', 'confirmar')->name('contrato.importar.confirmar');
            });
        });
        Route::middleware('can:sgrh.contrato.update')->group(function () {
            Route::get('contratos/{contrato}/edit', [SgrhContratoController::class, 'edit'])->name('contrato.edit');
            Route::put('contratos/{contrato}', [SgrhContratoController::class, 'update'])->name('contrato.update');
            Route::put('contratos/{contrato}/renovar', [SgrhContratoController::class, 'renovar'])->name('contrato.renovar');
        });
        // Eliminar (contrato completo o un registro puntual de su historial de modificaciones):
        // única acción que, por decisión del usuario, queda reservada al rol admin con CRUD
        // completo — los contratos son historial legal/laboral, no se borran salvo excepción.
        Route::middleware('can:sgrh.contrato.destroy')->group(function () {
            Route::delete('contratos/{contrato}', [SgrhContratoController::class, 'destroy'])->name('contrato.destroy');
            Route::delete('contrato-modificaciones/{modificacion}', [SgrhContratoController::class, 'destroyModificacion'])->name('contrato.modificacion.destroy');
        });

        // Vacaciones: permisos por acción, mismo criterio que sgrh.contrato.*. El vínculo
        // usuario logueado -> Empleado se resuelve por correo (ver Empleado::getUserAttribute())
        // dentro de cada controller, no hace falta pasarlo por ruta.
        Route::middleware('can:sgrh.vacacion.politica.index')->group(function () {
            Route::get('vacaciones/politicas', [SgrhVacacionPoliticaController::class, 'index'])->name('vacacion.politica.index');
        });
        Route::middleware('can:sgrh.vacacion.politica.store')->group(function () {
            Route::post('vacaciones/politicas', [SgrhVacacionPoliticaController::class, 'store'])->name('vacacion.politica.store');
        });

        // Saldo inicial por persona a una fecha de corte (crea ajustes). Antes de saldos/{empleado}.
        Route::middleware(['can:sgrh.vacacion.saldo.index', 'can:sgrh.vacacion.ajuste.store'])
            ->controller(\App\Http\Controllers\Sgrh\ImportarSaldosVacacionesController::class)->group(function () {
                Route::get('vacaciones/saldos/importar', 'form')->name('vacacion.saldo.importar');
                Route::get('vacaciones/saldos/importar/plantilla', 'plantilla')->name('vacacion.saldo.importar.plantilla');
                Route::post('vacaciones/saldos/importar', 'analizar')->name('vacacion.saldo.importar.analizar');
                Route::post('vacaciones/saldos/importar/confirmar', 'confirmar')->name('vacacion.saldo.importar.confirmar');
            });
        Route::middleware('can:sgrh.vacacion.saldo.index')->group(function () {
            Route::get('vacaciones/saldos', [SgrhVacacionSaldoController::class, 'index'])->name('vacacion.saldo.index');
            Route::get('vacaciones/saldos/{empleado}', [SgrhVacacionSaldoController::class, 'show'])->name('vacacion.saldo.show');
        });
        Route::middleware('can:sgrh.vacacion.ajuste.store')->group(function () {
            Route::post('vacaciones/saldos/{empleado}/ajustes', [SgrhVacacionSaldoController::class, 'storeAjuste'])->name('vacacion.ajuste.store');
        });

        Route::middleware('can:sgrh.vacacion.colectiva.index')->group(function () {
            Route::get('vacaciones/colectivas', [SgrhVacacionColectivaController::class, 'index'])->name('vacacion.colectiva.index');
        });
        Route::middleware('can:sgrh.vacacion.colectiva.store')->group(function () {
            Route::get('vacaciones/colectivas/create', [SgrhVacacionColectivaController::class, 'create'])->name('vacacion.colectiva.create');
            Route::post('vacaciones/colectivas', [SgrhVacacionColectivaController::class, 'store'])->name('vacacion.colectiva.store');
        });
        Route::middleware('can:sgrh.vacacion.colectiva.destroy')->group(function () {
            Route::delete('vacaciones/colectivas/{colectiva}', [SgrhVacacionColectivaController::class, 'destroy'])->name('vacacion.colectiva.destroy');
        });

        // 'create' debe registrarse ANTES que la ruta dinámica {solicitud} de más abajo: Laravel
        // resuelve las rutas GET en el orden en que se definen, así que si {solicitud} quedara
        // primero, "create" haría match ahí (Route Model Binding intentando buscar una
        // VacacionSolicitud con id "create") y fallaría con 404 en vez de abrir el formulario.
        Route::middleware('can:sgrh.vacacion.solicitud.store')->group(function () {
            Route::get('vacaciones/solicitudes/create', [SgrhVacacionSolicitudController::class, 'create'])->name('vacacion.solicitud.create');
            Route::post('vacaciones/solicitudes', [SgrhVacacionSolicitudController::class, 'store'])->name('vacacion.solicitud.store');
        });
        // Solicitud.index cubre tanto "mis solicitudes" (colaborador) como "aprobaciones" (jefe/
        // director/RRHH) — el propio resolver filtra qué ve cada quien, es el mismo permiso
        // base para cualquiera con acceso a Vacaciones. Mismo motivo de orden que arriba:
        // "mias"/"aprobaciones" van antes que la ruta dinámica {solicitud}.
        Route::middleware('can:sgrh.vacacion.solicitud.index')->group(function () {
            Route::get('vacaciones/solicitudes/mias', [SgrhVacacionSolicitudController::class, 'mis'])->name('vacacion.solicitud.mis');
            Route::get('vacaciones/solicitudes/aprobaciones', [SgrhVacacionSolicitudController::class, 'aprobaciones'])->name('vacacion.solicitud.aprobaciones');
            Route::get('vacaciones/solicitudes/{solicitud}', [SgrhVacacionSolicitudController::class, 'show'])->name('vacacion.solicitud.show');
            Route::put('vacaciones/solicitudes/{solicitud}/cancelar', [SgrhVacacionSolicitudController::class, 'cancelar'])->name('vacacion.solicitud.cancelar');
        });
        Route::middleware('can:sgrh.vacacion.solicitud.resolver')->group(function () {
            Route::put('vacaciones/solicitudes/{solicitud}/aprobar', [SgrhVacacionSolicitudController::class, 'aprobar'])->name('vacacion.solicitud.aprobar');
            Route::put('vacaciones/solicitudes/{solicitud}/rechazar', [SgrhVacacionSolicitudController::class, 'rechazar'])->name('vacacion.solicitud.rechazar');
        });
        Route::middleware('can:sgrh.vacacion.solicitud.destroy')->group(function () {
            Route::delete('vacaciones/solicitudes/{solicitud}', [SgrhVacacionSolicitudController::class, 'destroy'])->name('vacacion.solicitud.destroy');
        });

        // Tablero de vacaciones: el controlador exige solicitud.index o saldo.index y limita el alcance.
        Route::get('vacaciones/tablero', [SgrhVacacionTableroController::class, 'index'])->name('vacacion.tablero');
        Route::get('vacaciones/tablero/pdf', [SgrhVacacionTableroController::class, 'pdf'])->name('vacacion.tablero.pdf');
        Route::get('vacaciones/tablero/excel', [SgrhVacacionTableroController::class, 'excel'])->name('vacacion.tablero.excel');

        Route::middleware('can:sgrh.vacacion.calendario.index')->group(function () {
            Route::get('vacaciones/calendario', [SgrhVacacionCalendarioController::class, 'index'])->name('vacacion.calendario.index');
            Route::get('vacaciones/calendario/eventos', [SgrhVacacionCalendarioController::class, 'eventos'])->name('vacacion.calendario.eventos');
        });

        Route::middleware('can:sgrh.vacacion.alertas.index')->group(function () {
            Route::get('vacaciones/alertas', [SgrhVacacionSolicitudController::class, 'alertas'])->name('vacacion.alertas.index');
        });

        // Festivos colombianos: se calculan solos por año (FestivoColombiaCalculador); esto
        // solo administra las excepciones puntuales que RRHH agregue o excluya.
        // 'fechas' (JSON, para pintar los calendarios de selección) no exige el permiso de
        // gestión de festivos — solo el 'auth' general del grupo padre: cualquier usuario del
        // módulo puede consultar qué días son festivos, no es información sensible.
        Route::get('vacaciones/festivos/fechas', [SgrhVacacionFestivoController::class, 'fechas'])->name('vacacion.festivo.fechas');
        Route::middleware('can:sgrh.vacacion.festivo.index')->group(function () {
            Route::get('vacaciones/festivos', [SgrhVacacionFestivoController::class, 'index'])->name('vacacion.festivo.index');
        });
        Route::middleware('can:sgrh.vacacion.festivo.store')->group(function () {
            Route::post('vacaciones/festivos', [SgrhVacacionFestivoController::class, 'store'])->name('vacacion.festivo.store');
        });
        Route::middleware('can:sgrh.vacacion.festivo.destroy')->group(function () {
            Route::delete('vacaciones/festivos/{festivo}', [SgrhVacacionFestivoController::class, 'destroy'])->name('vacacion.festivo.destroy');
        });

        // Permisos laborales (sgrh.permiso.*). Flujo: colaborador → jefe inmediato → Talento
        // Humano (elige remunerado sí/no). El servicio PermisoLaboralService valida quién ve y
        // quién resuelve cada solicitud; por eso show/soporte/rechazar solo exigen 'auth' aquí.
        // Rutas fijas antes de {permiso}, mismo motivo que en vacaciones.
        Route::middleware('can:sgrh.permiso.tipo.gestionar')->group(function () {
            Route::get('permisos/tipos', [SgrhPermisoTipoController::class, 'index'])->name('permiso.tipo.index');
            Route::post('permisos/tipos', [SgrhPermisoTipoController::class, 'store'])->name('permiso.tipo.store');
            Route::put('permisos/tipos/{tipo}', [SgrhPermisoTipoController::class, 'update'])->name('permiso.tipo.update');
            Route::delete('permisos/tipos/{tipo}', [SgrhPermisoTipoController::class, 'destroy'])->name('permiso.tipo.destroy');
        });
        Route::middleware('can:sgrh.permiso.solicitud.store')->group(function () {
            Route::get('permisos/solicitar', [SgrhPermisoSolicitudController::class, 'create'])->name('permiso.solicitud.create');
            Route::post('permisos', [SgrhPermisoSolicitudController::class, 'store'])->name('permiso.solicitud.store');
        });
        Route::middleware('can:sgrh.permiso.solicitud.index')->group(function () {
            Route::get('permisos/mios', [SgrhPermisoSolicitudController::class, 'mis'])->name('permiso.solicitud.mis');
        });
        // Tablero: colaborador (lo suyo), jefe (su equipo) o Talento Humano (todo); el servicio
        // limita el alcance. Requiere solicitud.index o permiso.th (se valida en el controlador).
        Route::get('permisos/tablero', [SgrhPermisoTableroController::class, 'index'])->name('permiso.tablero');
        Route::get('permisos/tablero/pdf', [SgrhPermisoTableroController::class, 'pdf'])->name('permiso.tablero.pdf');
        Route::get('permisos/tablero/excel', [SgrhPermisoTableroController::class, 'excel'])->name('permiso.tablero.excel');
        Route::get('permisos/bandeja', [SgrhPermisoSolicitudController::class, 'bandeja'])->name('permiso.solicitud.bandeja');
        Route::get('permisos/alertas', [SgrhPermisoSolicitudController::class, 'alertas'])->name('permiso.alertas');
        Route::get('permisos/{permiso}', [SgrhPermisoSolicitudController::class, 'show'])->whereNumber('permiso')->name('permiso.solicitud.show');
        Route::get('permisos/{permiso}/editar', [SgrhPermisoSolicitudController::class, 'edit'])->whereNumber('permiso')->name('permiso.solicitud.edit');
        Route::put('permisos/{permiso}', [SgrhPermisoSolicitudController::class, 'update'])->whereNumber('permiso')->name('permiso.solicitud.update');
        Route::put('permisos/{permiso}/cancelar',[SgrhPermisoSolicitudController::class, 'cancelar'])->whereNumber('permiso')->name('permiso.solicitud.cancelar');
        Route::put('permisos/{permiso}/rechazar', [SgrhPermisoSolicitudController::class, 'rechazar'])->whereNumber('permiso')->name('permiso.solicitud.rechazar');
        Route::get('permisos/{permiso}/soporte', [SgrhPermisoSolicitudController::class, 'verSoporte'])->whereNumber('permiso')->name('permiso.solicitud.soporte');
        Route::post('permisos/{permiso}/soporte', [SgrhPermisoSolicitudController::class, 'adjuntarSoporte'])->whereNumber('permiso')->name('permiso.solicitud.soporte.store');
        Route::put('permisos/{permiso}/aprobar-jefe', [SgrhPermisoSolicitudController::class, 'aprobarJefe'])->whereNumber('permiso')
            ->middleware('can:sgrh.permiso.solicitud.resolver')->name('permiso.solicitud.aprobar-jefe');
        Route::put('permisos/{permiso}/aprobar-th', [SgrhPermisoSolicitudController::class, 'aprobarTh'])->whereNumber('permiso')
            ->middleware('can:sgrh.permiso.th')->name('permiso.solicitud.aprobar-th');
    });
// FIN MÓDULO SGRH

// =========================================================================
// MÓDULO CALIDAD · GESTIÓN DOCUMENTAL (prefijo /calidad, nombres calidad.*)
// =========================================================================
// Autorización: 'calidad.autorizacion' (App\Http\Middleware\CalidadAutorizacion) exige el permiso
// de cada ruta según su mapa; lo no mapeado queda cerrado. Qué DOCUMENTOS ve cada quien lo deciden
// la DocumentoPolicy y Documento::visiblesPara(). Permisos/roles: CalidadPermissionsSeeder.
Route::middleware(['auth', 'calidad.autorizacion'])
    ->prefix('calidad')
    ->name('calidad.')
    ->group(function () {
        Route::get('/', \App\Http\Controllers\Calidad\InicioController::class)->name('inicio');

        // Explorador y gestión de carpetas (calidad.acceder; qué puede hacer en cada carpeta lo decide CarpetaPolicy)
        Route::get('explorador/{carpeta?}', [\App\Http\Controllers\Calidad\CarpetaController::class, 'explorar'])->name('carpetas.explorar');
        Route::get('carpetas/{carpeta}/contenido', [\App\Http\Controllers\Calidad\CarpetaController::class, 'contenido'])->name('carpetas.contenido');
        Route::post('carpetas', [\App\Http\Controllers\Calidad\CarpetaController::class, 'store'])->name('carpetas.store');
        Route::patch('carpetas/{carpeta}', [\App\Http\Controllers\Calidad\CarpetaController::class, 'update'])->name('carpetas.update');
        Route::patch('carpetas/{carpeta}/mover', [\App\Http\Controllers\Calidad\CarpetaController::class, 'mover'])->name('carpetas.mover');
        Route::delete('carpetas/{carpeta}', [\App\Http\Controllers\Calidad\CarpetaController::class, 'destroy'])->name('carpetas.destroy');
        Route::get('carpetas/{carpeta}/impacto-mover', [\App\Http\Controllers\Calidad\CarpetaController::class, 'impactoMover'])->name('carpetas.impacto-mover');

        // Permisos por herencia de una carpeta o documento: panel, acceso efectivo, asignar/quitar y
        // herencia. Exige «administrar» sobre el elemento (lo valida PermisoController con la Policy).
        Route::controller(\App\Http\Controllers\Calidad\PermisoController::class)->prefix('permisos/{tipo}/{id}')->name('permisos.')
            ->where(['tipo' => 'carpeta|documento', 'id' => '[0-9]+'])->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::delete('{permiso}', 'destroy')->whereNumber('permiso')->name('destroy');
                Route::post('romper', 'romper')->name('romper');
                Route::post('restaurar', 'restaurar')->name('restaurar');
            });

        // Documentos: formulario de registro, ficha, edición, versiones. La DocumentoPolicy valida
        // cada documento; vista previa y descarga además exigen URL firmada temporal.
        Route::controller(\App\Http\Controllers\Calidad\DocumentoController::class)->prefix('documentos')->name('documentos.')->group(function () {
            Route::get('nuevo', 'create')->name('create');
            Route::post('analizar', 'analizarPdf')->name('analizar');
            Route::get('etiquetas', 'etiquetas')->name('etiquetas');
            Route::get('usuarios', 'buscarUsuarios')->name('buscar-usuarios');
            Route::post('/', 'store')->name('store');
            Route::get('{documento}', 'show')->whereNumber('documento')->name('show');
            Route::get('{documento}/editar', 'edit')->whereNumber('documento')->name('edit');
            Route::put('{documento}', 'update')->whereNumber('documento')->name('update');
            Route::delete('{documento}', 'destroy')->whereNumber('documento')->name('destroy');
            Route::post('{documento}/versiones', 'nuevaVersion')->whereNumber('documento')->name('nueva-version');
            Route::post('{documento}/reindexar', 'reindexar')->whereNumber('documento')->name('reindexar');
            Route::get('{documento}/versiones/{version}/vista', 'vistaPrevia')->middleware('signed')->name('vista-previa');
            Route::get('{documento}/versiones/{version}/descargar', 'descargar')->middleware('signed')->name('descargar');
        });

        // Búsqueda rápida y avanzada (todo filtrado por Documento::visiblesPara)
        Route::get('busqueda', [\App\Http\Controllers\Calidad\BusquedaController::class, 'index'])->name('busqueda.index');
        Route::get('busqueda/sugerencias', [\App\Http\Controllers\Calidad\BusquedaController::class, 'sugerencias'])->name('busqueda.sugerencias');
        Route::get('busqueda/exportar', [\App\Http\Controllers\Calidad\BusquedaController::class, 'exportar'])->name('busqueda.exportar');

        // Configuración: catálogos (tipos, series, estados) y consulta de la auditoría
        Route::controller(\App\Http\Controllers\Calidad\CatalogoController::class)->prefix('catalogos')->name('catalogos.')->group(function () {
            Route::get('{catalogo?}', 'index')->whereIn('catalogo', ['tipos', 'series', 'estados'])->name('index');
            Route::post('{catalogo}', 'store')->whereIn('catalogo', ['tipos', 'series', 'estados'])->name('store');
            Route::put('{catalogo}/{id}', 'update')->whereIn('catalogo', ['tipos', 'series', 'estados'])->whereNumber('id')->name('update');
            Route::delete('{catalogo}/{id}', 'destroy')->whereIn('catalogo', ['tipos', 'series', 'estados'])->whereNumber('id')->name('destroy');
        });
        Route::get('auditoria', [\App\Http\Controllers\Calidad\AuditoriaController::class, 'index'])->name('auditoria.index');

        // Usuarios por área (rol consulta / editor / responsable) y código del área
        Route::get('areas',[\App\Http\Controllers\Calidad\AreaUsuarioController::class, 'index'])->name('areas.index');
        Route::get('areas/buscar-usuarios', [\App\Http\Controllers\Calidad\AreaUsuarioController::class, 'buscarUsuarios'])->name('areas.buscar-usuarios');
        // Mapa de procesos (tipo → proceso → subproceso), en la misma pantalla y con el mismo permiso
        Route::post('areas/procesos', [\App\Http\Controllers\Calidad\ProcesoController::class, 'store'])->name('areas.procesos.store');
        Route::patch('areas/procesos/{proceso}', [\App\Http\Controllers\Calidad\ProcesoController::class, 'update'])->whereNumber('proceso')->name('areas.procesos.update');
        Route::delete('areas/procesos/{proceso}', [\App\Http\Controllers\Calidad\ProcesoController::class, 'destroy'])->whereNumber('proceso')->name('areas.procesos.destroy');
        Route::post('areas/miembros', [\App\Http\Controllers\Calidad\AreaUsuarioController::class, 'store'])->name('areas.miembros.store');
        Route::patch('areas/miembros/{miembro}', [\App\Http\Controllers\Calidad\AreaUsuarioController::class, 'update'])->name('areas.miembros.update');
        Route::delete('areas/miembros/{miembro}', [\App\Http\Controllers\Calidad\AreaUsuarioController::class, 'destroy'])->name('areas.miembros.destroy');
        Route::patch('areas/{area}/codigo', [\App\Http\Controllers\Calidad\AreaUsuarioController::class, 'actualizarCodigo'])->name('areas.codigo');
        Route::patch('areas/{area}/proceso', [\App\Http\Controllers\Calidad\AreaUsuarioController::class, 'actualizarProceso'])->name('areas.proceso');
    });
// FIN MÓDULO CALIDAD
