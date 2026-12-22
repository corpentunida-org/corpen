@php($s = $solicitud)
<x-base-layout>
    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Permiso #{{ $s->id }} · {{ $s->tipo->nombre }}</h2>
            <p class="text-muted mb-0">{{ $s->empleado->nombre_completo }} · {{ $s->empleado->contratoActivo?->cargo?->nombre ?? 'Sin cargo activo' }}</p>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="javascript:history.back()" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <p class="text-muted small text-uppercase mb-1">Fechas</p>
                    <p class="fw-bold mb-0">{{ $s->fechas_texto }}</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small text-uppercase mb-1">{{ $s->por_horas ? 'Horario' : 'Duración' }}</p>
                    <p class="fw-bold mb-0">{{ $s->duracion_texto }}</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small text-uppercase mb-1">Soporte</p>
                    @if ($s->soporte_ruta)
                        <a href="{{ route('sgrh.permiso.solicitud.soporte', $s) }}" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> {{ $s->soporte_nombre ?: 'Ver soporte' }}</a>
                    @elseif ($s->tipo->requiere_soporte)
                        <span class="badge bg-warning-subtle text-warning">Falta (exigido)</span>
                    @else
                        <span class="text-muted">No exigido</span>
                    @endif
                </div>
                <div class="col-md-3">
                    <p class="text-muted small text-uppercase mb-1">Estado</p>
                    @include('sgrh.permiso._estado', ['s' => $s])
                </div>
                <div class="col-12">
                    <p class="text-muted small text-uppercase mb-1">Motivo</p>
                    <p class="mb-0" style="white-space: pre-line;">{{ $s->motivo }}</p>
                </div>
                @if ($s->creado_por_user_id && $s->creadoPor && $s->empleado->user?->id !== $s->creado_por_user_id)
                    <div class="col-12 small text-muted">Registrado por {{ $s->creadoPor->name }} el {{ $s->created_at->format('d/m/Y H:i') }}.</div>
                @endif

                <div class="col-12"><hr class="my-1"></div>
                <div class="col-md-4">
                    <p class="text-muted small text-uppercase mb-1">1. Jefe inmediato</p>
                    @if ($s->jefe_fecha)
                        <p class="mb-0 small">{{ $s->rechazada_en === 'jefe' ? 'Rechazó' : 'Aprobó' }} {{ $s->jefe->name ?? '—' }} ({{ $s->jefe_rol === 'director' ? 'director' : 'jefe inmediato' }}) el {{ $s->jefe_fecha->format('d/m/Y H:i') }}</p>
                    @elseif ($s->estado === 'pendiente_jefe')
                        <p class="mb-0 small">Pendiente{{ $aprobadorJefe ? ' de ' . $aprobadorJefe->name : '' }}.</p>
                    @else
                        <p class="mb-0 small text-muted">—</p>
                    @endif
                    @if ($s->jefe_observacion)<p class="mb-0 small text-muted">{{ $s->jefe_observacion }}</p>@endif
                </div>
                <div class="col-md-4">
                    <p class="text-muted small text-uppercase mb-1">2. Director</p>
                    @if ($s->director_fecha)
                        <p class="mb-0 small">{{ $s->rechazada_en === 'director' ? 'Rechazó' : 'Aprobó' }} {{ $s->director->name ?? '—' }} el {{ $s->director_fecha->format('d/m/Y H:i') }}</p>
                    @elseif (in_array($s->estado, ['pendiente_jefe', 'pendiente_director'], true) && $aprobadorDirector && $aprobadorDirector->id !== ($aprobadorJefe?->id ?? $s->jefe_user_id))
                        <p class="mb-0 small">Pendiente de {{ $aprobadorDirector->name }}.</p>
                    @else
                        <p class="mb-0 small text-muted">{{ $s->jefe_rol === 'director' ? 'Firmó como jefe.' : '—' }}</p>
                    @endif
                    @if ($s->director_observacion)<p class="mb-0 small text-muted">{{ $s->director_observacion }}</p>@endif
                </div>
                <div class="col-md-4">
                    <p class="text-muted small text-uppercase mb-1">3. Talento Humano</p>
                    @if ($s->th_fecha)
                        <p class="mb-0 small">{{ $s->rechazada_en === 'th' ? 'Rechazó' : 'Aprobó' }} {{ $s->talentoHumano->name ?? '—' }} el {{ $s->th_fecha->format('d/m/Y H:i') }}</p>
                    @elseif ($s->estado === 'pendiente_th')
                        <p class="mb-0 small">Pendiente.</p>
                    @else
                        <p class="mb-0 small text-muted">—</p>
                    @endif
                    @if ($s->th_observacion)<p class="mb-0 small text-muted">{{ $s->th_observacion }}</p>@endif
                </div>
                @if ($s->estado === 'rechazada' && $s->motivo_rechazo)
                    <div class="col-12"><p class="text-danger small mb-0">Motivo del rechazo: {{ $s->motivo_rechazo }}</p></div>
                @endif
                @if ($s->estado === 'cancelada')
                    <div class="col-12"><p class="text-secondary small mb-0">
                        Cancelado por el colaborador{{ $s->canceladaTrasAprobar() ? ' después de aprobado' : '' }}{{ $s->cancelada_fecha ? ' el ' . $s->cancelada_fecha->format('d/m/Y H:i') : '' }}{{ $s->motivo_cancelacion ? ': ' . $s->motivo_cancelacion : '.' }}
                    </p></div>
                @endif
            </div>
        </div>
    </div>

    @if ($puedeAdjuntar)
        <div class="card mb-4">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('sgrh.permiso.solicitud.soporte.store', $s) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-8">
                        <label class="form-label fw-bold small text-uppercase">{{ $s->soporte_ruta ? 'Reemplazar soporte' : 'Adjuntar soporte' }}</label>
                        <input type="file" name="soporte" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text">PDF o imagen, máximo 10 MB.</div>
                    </div>
                    <div class="col-md-4"><button class="btn btn-outline-primary w-100"><i class="bi bi-upload"></i> Subir</button></div>
                </form>
            </div>
        </div>
    @endif

    @if ($puedeJefe || $puedeDirector || $puedeTh || $puedeCancelar || $puedeEditar)
        <div class="card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Acciones</h5>
                @if ($puedeEditar)
                    <a href="{{ route('sgrh.permiso.solicitud.edit', $s) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
                @endif
                @if ($puedeJefe)
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalAprobarJefe"><i class="bi bi-check-circle"></i> Aprobar (jefe)</button>
                @endif
                @if ($puedeDirector)
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalAprobarJefe"><i class="bi bi-check-circle"></i> Aprobar (director)</button>
                @endif
                @if ($puedeTh)
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalAprobarTh" @disabled($s->tipo->requiere_soporte && !$s->soporte_ruta)><i class="bi bi-check-circle"></i> Aprobar (Talento Humano)</button>
                    @if ($s->tipo->requiere_soporte && !$s->soporte_ruta)
                        <span class="small text-warning ms-2">Falta el soporte: adjúntalo arriba o pídelo al colaborador.</span>
                    @endif
                @endif
                @if ($puedeJefe || $puedeDirector || $puedeTh)
                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalRechazar"><i class="bi bi-x-circle"></i> Rechazar</button>
                @endif
                @if ($puedeCancelar)
                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalCancelar"><i class="bi bi-x-lg"></i> {{ $s->estado === 'aprobada' ? 'Cancelar mi permiso' : 'Cancelar mi solicitud' }}</button>
                @endif
            </div>
        </div>
    @endif

    @if ($puedeJefe || $puedeDirector)
        <div class="modal fade" id="modalAprobarJefe" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <form method="POST" action="{{ route('sgrh.permiso.solicitud.aprobar-jefe', $s) }}">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Aprobar como {{ $puedeDirector ? 'director' : 'jefe' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <p class="small text-muted">{{ ($puedeJefe && $aprobadorDirector && $aprobadorDirector->id !== auth()->id()) ? 'Después pasa al director y luego a Talento Humano para la aprobación final.' : 'Después pasa a Talento Humano para la aprobación final.' }}</p>
                        <label class="form-label fw-bold small text-uppercase">Observación (opcional)</label>
                        <textarea name="observacion" class="form-control" rows="2" maxlength="1000"></textarea>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-success">Aprobar</button></div>
                </form>
            </div></div>
        </div>
    @endif

    @if ($puedeTh)
        <div class="modal fade" id="modalAprobarTh" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <form method="POST" action="{{ route('sgrh.permiso.solicitud.aprobar-th', $s) }}">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Aprobar (Talento Humano)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <label class="form-label fw-bold small text-uppercase d-block">¿El permiso es remunerado?</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="remunerado" id="remSi" value="1" @checked($s->tipo->remunerado_sugerido) required>
                            <label class="form-check-label" for="remSi">Sí, remunerado</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="remunerado" id="remNo" value="0" @checked(!$s->tipo->remunerado_sugerido)>
                            <label class="form-check-label" for="remNo">No remunerado</label>
                        </div>
                        <div class="form-text mb-3">Sugerido por el tipo «{{ $s->tipo->nombre }}»: {{ $s->tipo->remunerado_sugerido ? 'remunerado' : 'no remunerado' }}.</div>
                        <label class="form-label fw-bold small text-uppercase">Observación (opcional)</label>
                        <textarea name="observacion" class="form-control" rows="2" maxlength="1000"></textarea>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-success">Aprobar</button></div>
                </form>
            </div></div>
        </div>
    @endif

    @if ($puedeJefe || $puedeDirector || $puedeTh)
        <div class="modal fade" id="modalRechazar" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <form method="POST" action="{{ route('sgrh.permiso.solicitud.rechazar', $s) }}">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Rechazar permiso</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <label class="form-label fw-bold small text-uppercase">Motivo del rechazo</label>
                        <textarea name="motivo_rechazo" class="form-control" rows="3" maxlength="1000" required></textarea>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-danger">Rechazar</button></div>
                </form>
            </div></div>
        </div>
    @endif
    @if ($puedeCancelar)
        <div class="modal fade" id="modalCancelar" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <form method="POST" action="{{ route('sgrh.permiso.solicitud.cancelar', $s) }}">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Cancelar permiso #{{ $s->id }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            @if ($s->estado === 'aprobada')
                                El permiso ya está aprobado. Al cancelarlo deja de contar como ausencia y se avisa a Talento Humano y a tu jefe. Si necesitas permiso en otra fecha, crea una solicitud nueva.
                            @else
                                La solicitud sale de la bandeja de aprobación y se avisa a quien la tenía pendiente.
                            @endif
                        </p>
                        <label class="form-label fw-bold small text-uppercase">Motivo de la cancelación</label>
                        <textarea name="motivo_cancelacion" class="form-control" rows="3" maxlength="1000" required placeholder="Ej.: la reunión se movió para otra fecha"></textarea>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Volver</button><button class="btn btn-danger">Cancelar el permiso</button></div>
                </form>
            </div></div>
        </div>
    @endif
    @include('sgrh.permiso._toast')
</x-base-layout>
