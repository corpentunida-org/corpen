<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Reporte de Auditoría y Flujos de Trabajo</title>
    <style>
        @page {
            margin: 25px 25px 40px 25px;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 0;
            font-size: 11px;
            line-height: 1.4;
        }

        /* Footer fijo en todas las páginas */
        .footer {
            position: fixed;
            bottom: -25px;
            left: 0;
            right: 0;
            height: 20px;
            font-size: 9px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }

        .page-number:after {
            content: counter(page);
        }

        /* Encabezado Principal */
        .dashboard-header {
            background-color: #0f172a;
            color: #ffffff;
            padding: 18px 20px;
            border-radius: 6px;
            margin-bottom: 16px;
            border-bottom: 4px solid #3b82f6;
        }

        .dashboard-title {
            font-size: 17px;
            font-weight: bold;
            margin: 0 0 3px 0;
            letter-spacing: 0.3px;
        }

        .dashboard-subtitle {
            font-size: 10px;
            color: #94a3b8;
            margin: 0;
        }

        /* Tarjetas KPI Superiores */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 18px -8px;
        }

        .kpi-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            text-align: center;
            width: 25%;
        }

        .kpi-value {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            display: block;
        }

        .kpi-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            margin-top: 2px;
            display: block;
        }

        /* Títulos de Sección */
        .seccion-titulo {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            margin: 18px 0 10px 0;
            padding: 6px 10px;
            background-color: #f1f5f9;
            border-left: 4px solid #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        /* Tablas Generales */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        .table-dashboard {
            margin-bottom: 15px;
        }

        .table-dashboard th {
            background: #1e293b;
            color: #ffffff;
            font-size: 10px;
            padding: 8px 7px;
            text-align: left;
            text-transform: uppercase;
        }

        .table-dashboard td {
            padding: 8px 7px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .table-dashboard tr:nth-child(even) {
            background-color: #f8fafc;
        }

        /* Barra de Progreso */
        .progress-wrapper {
            width: 100%;
            background-color: #e2e8f0;
            border-radius: 4px;
            height: 7px;
            overflow: hidden;
            margin-top: 3px;
        }

        .progress-bar {
            height: 7px;
            background-color: #3b82f6;
        }

        .progress-bar-success {
            background-color: #10b981;
        }

        /* Tarjetas de Proyecto Incompleto */
        .card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin-bottom: 18px;
            page-break-inside: avoid;
        }

        .card-header {
            padding: 10px 14px;
            background: #f1f5f9;
            border-bottom: 1px solid #cbd5e1;
        }

        .card-meta {
            background: #f8fafc;
            padding: 8px 14px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10px;
            color: #475569;
        }

        .card-body {
            padding: 12px 14px;
        }

        /* Recuadros de Tareas */
        .recuadro-tarea {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #3b82f6;
            border-radius: 4px;
            padding: 10px;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .recuadro-tarea:last-child {
            margin-bottom: 0;
        }

        .tarea-header-table {
            width: 100%;
            margin-bottom: 6px;
        }

        .tarea-titulo {
            font-size: 11.5px;
            font-weight: bold;
            color: #0f172a;
        }

        /* Subtareas */
        .table-subtasks {
            margin-top: 6px;
            margin-bottom: 8px;
        }

        .table-subtasks th {
            background: #f8fafc;
            color: #475569;
            font-size: 9px;
            padding: 5px;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #cbd5e1;
            text-align: left;
            text-transform: uppercase;
        }

        .table-subtasks td {
            padding: 5px;
            font-size: 10px;
            border-bottom: 1px solid #f1f5f9;
        }

        /* Badges */
        .badge {
            padding: 3px 7px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: bold;
            display: inline-block;
            text-transform: uppercase;
            text-align: center;
        }

        .bg-success { background-color: #d1fae5; color: #065f46; }
        .bg-warning { background-color: #ffedd5; color: #c2410c; }
        .bg-danger  { background-color: #fee2e2; color: #991b1b; }
        .bg-info    { background-color: #e0f2fe; color: #0369a1; }
        .bg-dark    { background-color: #e2e8f0; color: #334155; }

        /* Historial de Eventos */
        .eventos-box {
            background-color: #f8fafc;
            padding: 6px 8px;
            border-radius: 4px;
            margin-top: 6px;
        }

        .eventos-titulo {
            font-size: 9px;
            font-weight: bold;
            color: #475569;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .evento-item {
            font-size: 9.5px;
            color: #334155;
            padding: 2px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        .evento-item:last-child {
            border-bottom: none;
        }

        .text-muted { color: #64748b; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>

<body>

    <!-- Pie de página fijo -->
    <div class="footer">
        <table style="width: 100%;">
            <tr>
                <td>Sistema de Gestión y Auditoría de Flujos de Trabajo</td>
                <td class="text-right">Generado el {{ $date }} | Página <span class="page-number"></span></td>
            </tr>
        </table>
    </div>

    <!-- Encabezado Principal -->
    <div class="dashboard-header">
        <table style="width: 100%; margin: 0;">
            <tr>
                <td>
                    <div class="dashboard-title">INFORME EJECUTIVO DE PROYECTOS Y AUDITORÍA</div>
                    <div class="dashboard-subtitle">Consolidado de estado, responsables, avance operativo y trazabilidad</div>
                </td>
                <td class="text-right" style="vertical-align: middle;">
                    <span style="background: #1e293b; border: 1px solid #334155; padding: 5px 10px; border-radius: 4px; font-size: 10px; color: #e2e8f0;">
                        Corte: <strong>{{ $date }}</strong>
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <!-- Tarjetas de KPIs -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-box">
                <span class="kpi-value">{{ $kpis['total'] }}</span>
                <span class="kpi-label">Total Proyectos</span>
            </td>
            <td class="kpi-box" style="border-bottom: 3px solid #10b981;">
                <span class="kpi-value" style="color: #059669;">{{ $kpis['completados'] }}</span>
                <span class="kpi-label">Completados</span>
            </td>
            <td class="kpi-box" style="border-bottom: 3px solid #f59e0b;">
                <span class="kpi-value" style="color: #d97706;">{{ $kpis['incompletos'] }}</span>
                <span class="kpi-label">En Ejecución / Pend.</span>
            </td>
            <td class="kpi-box" style="border-bottom: 3px solid #3b82f6;">
                <span class="kpi-value" style="color: #2563eb;">{{ $kpis['cumplimiento'] }}%</span>
                <span class="kpi-label">Tasa Cumplimiento</span>
            </td>
        </tr>
    </table>

    <!-- SECCIÓN 1: LISTADO GENERAL -->
    <div class="seccion-titulo">1. Listado General de Control (Todos los Proyectos)</div>
    <table class="table-dashboard">
        <thead>
            <tr>
                <th style="width: 8%;">ID</th>
                <th style="width: 28%;">Proyecto / Workflow</th>
                <th style="width: 20%;">Líder Responsable</th>
                <th style="width: 12%; text-align: center;">Prioridad</th>
                <th style="width: 17%;">Avance Tareas</th>
                <th style="width: 15%; text-align: center;">Estado</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($todosLosWorkflows as $proyecto)
                @php
                    $prio = strtolower($proyecto->prioridad ?? 'media');
                    $prioBadge = match($prio) {
                        'crítica', 'critica', 'alta' => 'bg-danger',
                        'media' => 'bg-info',
                        default => 'bg-dark',
                    };
                @endphp
                <tr>
                    <td><strong>#{{ $proyecto->id }}</strong></td>
                    <td>
                        <strong>{{ $proyecto->nombre }}</strong>
                        @if($proyecto->fecha_fin)
                            <br><span class="text-muted" style="font-size: 9px;">Vence: {{ \Carbon\Carbon::parse($proyecto->fecha_fin)->format('d/m/Y') }}</span>
                        @endif
                    </td>
                    <td>
                        {{ $proyecto->asignado->name ?? 'Sin líder asignado' }}
                        @if($proyecto->participantes && $proyecto->participantes->count() > 0)
                            <br><span class="text-muted" style="font-size: 9px;">+{{ $proyecto->participantes->count() }} en equipo</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $prioBadge }}">{{ ucfirst($proyecto->prioridad ?? 'Normal') }}</span>
                    </td>
                    <td>
                        <span style="font-size: 9.5px; font-weight: bold;">{{ $proyecto->progreso }}%</span>
                        <span class="text-muted" style="font-size: 9px;">({{ $proyecto->completed_tasks_count }}/{{ $proyecto->tasks_count }})</span>
                        <div class="progress-wrapper">
                            <div class="progress-bar {{ $proyecto->progreso == 100 ? 'progress-bar-success' : '' }}" style="width: {{ $proyecto->progreso }}%;"></div>
                        </div>
                    </td>
                    <td class="text-center">
                        @if (strtolower($proyecto->estado) === 'completado')
                            <span class="badge bg-success">Completado</span>
                        @elseif(in_array(strtolower($proyecto->estado), ['activo', 'en proceso']))
                            <span class="badge bg-warning">En Proceso</span>
                        @else
                            <span class="badge bg-danger">{{ ucfirst($proyecto->estado ?? 'Pendiente') }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- SECCIÓN 2: PROYECTOS COMPLETADOS -->
    <div class="seccion-titulo" style="border-left-color: #10b981;">2. Proyectos Finalizados con Éxito</div>
    @if ($workflowsCompletos->isEmpty())
        <p class="text-muted" style="font-style: italic; padding-left: 5px;">No se registran flujos finalizados en este periodo.</p>
    @else
        <table class="table-dashboard">
            <thead>
                <tr>
                    <th style="width: 8%;">ID</th>
                    <th style="width: 34%;">Nombre del Workflow</th>
                    <th style="width: 23%;">Líder Responsable</th>
                    <th style="width: 18%;">Fechas (Inicio - Fin)</th>
                    <th style="width: 17%; text-align: center;">Resultado</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($workflowsCompletos as $wf)
                    <tr>
                        <td><strong>#{{ $wf->id }}</strong></td>
                        <td><strong>{{ $wf->nombre }}</strong></td>
                        <td>{{ $wf->asignado->name ?? ($wf->creator->name ?? 'No especificado') }}</td>
                        <td style="font-size: 10px;">
                            {{ $wf->fecha_inicio ? \Carbon\Carbon::parse($wf->fecha_inicio)->format('d/m/Y') : 'N/D' }} -
                            {{ $wf->fecha_fin ? \Carbon\Carbon::parse($wf->fecha_fin)->format('d/m/Y') : 'N/D' }}
                        </td>
                        <td class="text-center"><span class="badge bg-success">100% Completado</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div style="page-break-after: always;"></div>

    <!-- SECCIÓN 3: DETALLE DE PROYECTOS INCOMPLETOS -->
    <div class="seccion-titulo" style="border-left-color: #ea580c;">3. Auditoría Detallada de Proyectos en Curso / Pendientes</div>

    @if ($workflowsIncompletos->isEmpty())
        <p class="text-muted" style="font-style: italic;">Todos los flujos de trabajo se encuentran completados.</p>
    @else
        @foreach ($workflowsIncompletos as $wf)
            <div class="card">
                <!-- Cabecera del Proyecto -->
                <div class="card-header">
                    <table style="width: 100%; margin: 0;">
                        <tr>
                            <td>
                                <span style="font-size: 12.5px; font-weight: bold; color: #0f172a;">
                                    #{{ $wf->id }} - {{ $wf->nombre }}
                                </span>
                            </td>
                            <td class="text-right">
                                <span class="badge bg-info" style="margin-right: 4px;">Avance: {{ $wf->progreso }}%</span>
                                <span class="badge bg-warning">{{ ucfirst($wf->estado ?? 'Pendiente') }}</span>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Metadatos del Proyecto: Responsable, Equipo, Fechas y Descripción -->
                <div class="card-meta">
                    <table style="width: 100%;">
                        <tr>
                            <td style="width: 35%;">
                                <strong>Líder Asignado:</strong> {{ $wf->asignado->name ?? 'Sin asignar' }}
                            </td>
                            <td style="width: 30%;">
                                <strong>Prioridad:</strong> {{ ucfirst($wf->prioridad ?? 'Media') }}
                            </td>
                            <td style="width: 35%; text-align: right;">
                                <strong>Plazo:</strong>
                                {{ $wf->fecha_inicio ? \Carbon\Carbon::parse($wf->fecha_inicio)->format('d/m/Y') : 'N/D' }}
                                al
                                {{ $wf->fecha_fin ? \Carbon\Carbon::parse($wf->fecha_fin)->format('d/m/Y') : 'Sin fecha límite' }}
                            </td>
                        </tr>
                        @if($wf->participantes && $wf->participantes->count() > 0)
                            <tr>
                                <td colspan="3" style="padding-top: 4px;">
                                    <strong>Equipo Participante:</strong>
                                    {{ $wf->participantes->pluck('name')->join(', ') }}
                                </td>
                            </tr>
                        @endif
                        @if(!empty($wf->descripcion))
                            <tr>
                                <td colspan="3" style="padding-top: 4px; color: #334155;">
                                    <strong>Objetivo / Descripción:</strong> {{ $wf->descripcion }}
                                </td>
                            </tr>
                        @endif
                    </table>
                </div>

                <!-- Tareas del Proyecto -->
                <div class="card-body">
                    @if ($wf->tasks->isEmpty())
                        <p style="margin: 0; color: #94a3b8; font-style: italic;">Este proyecto aún no tiene tareas registradas.</p>
                    @else
                        @foreach ($wf->tasks as $task)
                            @php
                                $taskStatus = strtolower($task->estado ?? 'pendiente');
                                $taskBadge = match(true) {
                                    in_array($taskStatus, ['completado', 'completada', 'finalizado']) => 'bg-success',
                                    in_array($taskStatus, ['en_proceso', 'en proceso', 'revisado']) => 'bg-warning',
                                    default => 'bg-danger',
                                };
                            @endphp
                            <div class="recuadro-tarea">
                                <!-- Cabecera de la Tarea con su Responsable -->
                                <table class="tarea-header-table">
                                    <tr>
                                        <td>
                                            <span class="tarea-titulo">{{ $task->titulo }}</span>
                                            <span class="text-muted" style="font-size: 9.5px;"> (ID: #{{ $task->id }})</span>
                                            <div style="font-size: 10px; color: #475569; margin-top: 2px;">
                                                <strong>Responsable Tarea:</strong> {{ $task->user->name ?? 'No asignado' }}
                                                @if($task->fecha_limite)
                                                    &nbsp;|&nbsp; <strong>Límite:</strong> {{ \Carbon\Carbon::parse($task->fecha_limite)->format('d/m/Y') }}
                                                @endif
                                                &nbsp;|&nbsp; <strong>Prioridad:</strong> {{ ucfirst($task->prioridad ?? 'Media') }}
                                            </div>
                                        </td>
                                        <td class="text-right" style="vertical-align: top; width: 20%;">
                                            <span class="badge {{ $taskBadge }}">{{ str_replace('_', ' ', $task->estado ?? 'Pendiente') }}</span>
                                        </td>
                                    </tr>
                                </table>

                                <!-- Subtareas (si existen en el JSON) -->
                                @if (!empty($task->subtareas_estructuradas))
                                    <table class="table-subtasks">
                                        <thead>
                                            <tr>
                                                <th>Subtarea / Entregable</th>
                                                <th style="width: 22%;">Responsable</th>
                                                <th style="width: 14%;">Tiempo</th>
                                                <th style="width: 16%; text-align: center;">Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($task->subtareas_estructuradas as $subtarea)
                                                @php
                                                    $status = strtolower($subtarea['status'] ?? 'pendiente');
                                                    if (in_array($status, ['completa', 'completado', 'completo'])) {
                                                        $badgeColor = 'bg-success';
                                                        $textoStatus = 'Completado';
                                                    } elseif (in_array($status, ['en proceso', 'proceso', 'progreso'])) {
                                                        $badgeColor = 'bg-warning';
                                                        $textoStatus = 'En Proceso';
                                                    } else {
                                                        $badgeColor = 'bg-danger';
                                                        $textoStatus = 'Pendiente';
                                                    }
                                                @endphp
                                                <tr>
                                                    <td>{{ $subtarea['descripcion'] ?? 'Sin descripción' }}</td>
                                                    <td>{{ !empty($subtarea['responsable']) ? $subtarea['responsable'] : ($task->user->name ?? 'No asignado') }}</td>
                                                    <td>{{ !empty($subtarea['tiempo']) ? $subtarea['tiempo'] : 'N/D' }}</td>
                                                    <td class="text-center">
                                                        <span class="badge {{ $badgeColor }}" style="min-width: 60px;">
                                                            {{ $textoStatus }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @elseif(!empty($task->descripcion))
                                    <!-- Si la descripción no es JSON, la muestra como texto normal -->
                                    <div style="font-size: 10px; color: #475569; margin: 5px 0; padding: 5px; background: #f8fafc; border-radius: 4px;">
                                        {{ $task->descripcion }}
                                    </div>
                                @endif

                                <!-- Historial de Eventos y Comentarios -->
                                <div class="eventos-box">
                                    <div class="eventos-titulo">Últimos Movimientos y Auditoría (Top 5)</div>
                                    @if (empty($task->events) || count($task->events) === 0)
                                        <div class="text-muted" style="font-size: 9.5px; font-style: italic;">
                                            Sin movimientos registrados recientemente.
                                        </div>
                                    @else
                                        @foreach ($task->events as $event)
                                            <div class="evento-item">
                                                <strong>[{{ \Carbon\Carbon::parse($event->created_at)->format('d/m/Y H:i') }}]</strong>
                                                {{ $event->descripcion }}
                                                @if (!empty($event->user))
                                                    <span class="text-muted">— <em>{{ $event->user->name }}</em></span>
                                                @endif
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        @endforeach
    @endif
</body>

</html>
