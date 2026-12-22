<x-base-layout>
    @php($editar = $editar ?? null)
    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">{{ $editar ? "Editar permiso #{$editar->id}" : "Solicitar permiso" }}</h2>
            <p class="text-muted mb-0">{{ $editar ? "Se puede cambiar mientras nadie lo haya firmado. Sigue en el mismo paso de aprobación." : "Lo aprueba tu jefe inmediato y después Talento Humano." }}</p>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="{{ $editar ? route('sgrh.permiso.solicitud.show', $editar) : route('sgrh.permiso.solicitud.mis') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> {{ $editar ? "Volver" : "Mis permisos" }}</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-4">
            <form method="POST" action="{{ $editar ? route('sgrh.permiso.solicitud.update', $editar) : route('sgrh.permiso.solicitud.store') }}" enctype="multipart/form-data" id="formPermiso">
                @csrf
                @if ($editar) @method('PUT') @endif
                <div class="row g-3">
                    @if ($colaboradores->isNotEmpty())
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-uppercase">Colaborador</label>
                            <select name="empleado_id" class="form-select @error('empleado_id') is-invalid @enderror">
                                @if ($empleado)
                                    <option value="">Yo mismo ({{ $empleado->nombre_apellidos }})</option>
                                @else
                                    <option value="" disabled selected>Selecciona…</option>
                                @endif
                                @foreach ($colaboradores as $c)
                                    @continue($empleado && $c->id === $empleado->id)
                                    <option value="{{ $c->id }}" @selected(old('empleado_id') == $c->id)>{{ $c->nombre_apellidos }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Como Talento Humano puedes registrar el permiso a nombre de otra persona.</div>
                        </div>
                    @endif

                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-uppercase">Tipo de permiso</label>
                        <select name="permiso_tipo_id" id="permiso_tipo_id" class="form-select @error('permiso_tipo_id') is-invalid @enderror" required>
                            <option value="" disabled {{ old('permiso_tipo_id', $editar?->permiso_tipo_id) ? '' : 'selected' }}>Selecciona…</option>
                            @foreach ($tipos as $t)
                                <option value="{{ $t->id }}" data-soporte="{{ $t->requiere_soporte ? 1 : 0 }}" data-descripcion="{{ $t->descripcion }}" @selected(old('permiso_tipo_id', $editar?->permiso_tipo_id) == $t->id)>{{ $t->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="form-text" id="tipoAyuda"></div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold small text-uppercase d-block">Modalidad</label>
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" name="modalidad" id="modDias" value="dias" @checked(old('modalidad', $editar?->por_horas ? 'horas' : 'dias') === 'dias')>
                            <label class="btn btn-outline-primary" for="modDias"><i class="bi bi-calendar-range"></i> Por días</label>
                            <input type="radio" class="btn-check" name="modalidad" id="modHoras" value="horas" @checked(old('modalidad', $editar?->por_horas ? 'horas' : 'dias') === 'horas')>
                            <label class="btn btn-outline-primary" for="modHoras"><i class="bi bi-clock"></i> Por horas</label>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-uppercase">Fecha de inicio</label>
                        <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control @error('fecha_inicio') is-invalid @enderror" value="{{ old('fecha_inicio', $editar?->fecha_inicio?->format('Y-m-d')) }}" required>
                        @error('fecha_inicio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-uppercase">Fecha final</label>
                        <input type="date" name="fecha_fin" id="fecha_fin" class="form-control @error('fecha_fin') is-invalid @enderror" value="{{ old('fecha_fin', $editar?->fecha_fin?->format('Y-m-d')) }}">
                        @error('fecha_fin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Vacía = el mismo día.</div>
                    </div>
                    <div class="col-md-3 campo-horas">
                        <label class="form-label fw-bold small text-uppercase">Hora de inicio</label>
                        <input type="time" name="hora_inicio" id="hora_inicio" class="form-control @error('hora_inicio') is-invalid @enderror" value="{{ old('hora_inicio', $editar?->hora_inicio ? substr($editar->hora_inicio, 0, 5) : null) }}" min="{{ \App\Services\Sgrh\PermisoLaboralService::HORA_MIN }}" max="{{ \App\Services\Sgrh\PermisoLaboralService::HORA_MAX }}">
                        @error('hora_inicio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3 campo-horas">
                        <label class="form-label fw-bold small text-uppercase">Hora final</label>
                        <input type="time" name="hora_fin" id="hora_fin" class="form-control @error('hora_fin') is-invalid @enderror" value="{{ old('hora_fin', $editar?->hora_fin ? substr($editar->hora_fin, 0, 5) : null) }}" min="{{ \App\Services\Sgrh\PermisoLaboralService::HORA_MIN }}" max="{{ \App\Services\Sgrh\PermisoLaboralService::HORA_MAX }}">
                        @error('hora_fin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 campo-horas"><span class="form-text mt-0">Horario laboral: {{ \App\Models\Sgrh\PermisoSolicitud::horaTexto(\App\Services\Sgrh\PermisoLaboralService::HORA_MIN) }} a {{ \App\Models\Sgrh\PermisoSolicitud::horaTexto(\App\Services\Sgrh\PermisoLaboralService::HORA_MAX) }}.</span></div>
                    <div class="col-12"><span class="small text-muted" id="resumen"></span></div>

                    <div class="col-12">
                        <label class="form-label fw-bold small text-uppercase">Motivo</label>
                        <textarea name="motivo" class="form-control @error('motivo') is-invalid @enderror" rows="3" maxlength="1000" required>{{ old('motivo', $editar?->motivo) }}</textarea>
                        @error('motivo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-uppercase">Soporte <span id="soporteObligatorio" class="text-danger d-none">* obligatorio para este tipo</span></label>
                        <input type="file" name="soporte" id="soporte" class="form-control @error('soporte') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                        @error('soporte')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">PDF o imagen, máximo 10 MB.@if ($editar?->soporte_ruta) Ya tiene soporte ({{ $editar->soporte_nombre }}): adjunta otro solo si quieres reemplazarlo.@endif</div>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-{{ $editar ? "check-lg" : "send" }}"></i> {{ $editar ? "Guardar cambios" : "Enviar solicitud" }}</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const tipo = document.getElementById('permiso_tipo_id');
                const ini = document.getElementById('fecha_inicio'), fin = document.getElementById('fecha_fin');
                const hIni = document.getElementById('hora_inicio'), hFin = document.getElementById('hora_fin');
                const resumen = document.getElementById('resumen');

                function hora12(v) {
                    if (!v) { return ''; }
                    const [h, m] = v.split(':').map(Number);
                    return `${(h % 12) || 12}:${String(m).padStart(2, '0')} ${h < 12 ? 'a. m.' : 'p. m.'}`;
                }

                function porHoras() { return document.getElementById('modHoras').checked; }

                function refrescar() {
                    const op = tipo.selectedOptions[0];
                    const exige = !!(op && op.dataset.soporte === '1');
                    document.getElementById('soporteObligatorio').classList.toggle('d-none', !exige);
                    document.getElementById('soporte').required = exige && !{{ $editar?->soporte_ruta ? 'true' : 'false' }};
                    document.getElementById('tipoAyuda').textContent = op ? (op.dataset.descripcion || '') : '';
                    document.querySelectorAll('.campo-horas').forEach(el => el.classList.toggle('d-none', !porHoras()));
                    hIni.required = hFin.required = porHoras();
                    if (fin.value && ini.value && fin.value < ini.value) { fin.value = ini.value; }
                    fin.min = ini.value || '';

                    let txt = '';
                    if (ini.value) {
                        const a = new Date(ini.value + 'T00:00:00'), b = new Date((fin.value || ini.value) + 'T00:00:00');
                        let dias = 0;
                        for (const c = new Date(a); c <= b; c.setDate(c.getDate() + 1)) { if (c.getDay() !== 0 && c.getDay() !== 6) dias++; }
                        if (porHoras() && hIni.value && hFin.value && a.getTime() === b.getTime()) {
                            const m = (hFin.value.split(':')[0] * 60 + +hFin.value.split(':')[1]) - (hIni.value.split(':')[0] * 60 + +hIni.value.split(':')[1]);
                            txt = m > 0 ? `De ${hora12(hIni.value)} a ${hora12(hFin.value)}: ${Math.round(m / 6) / 10} hora(s)` : 'La hora final debe ser posterior a la de inicio.';
                        } else {
                            txt = `${dias} día(s) hábil(es) aproximados (sin contar festivos)` + (porHoras() && hIni.value && hFin.value ? `, de ${hora12(hIni.value)} a ${hora12(hFin.value)} cada día` : '');
                        }
                    }
                    resumen.textContent = txt;
                }
                [tipo, ini, fin, hIni, hFin].forEach(el => el.addEventListener('change', refrescar));
                document.querySelectorAll('input[name=modalidad]').forEach(el => el.addEventListener('change', refrescar));
                refrescar();
            });
        </script>
    @endpush
    @include('sgrh.permiso._toast')
</x-base-layout>
