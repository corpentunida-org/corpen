{{-- Rsv · Módulo Hospedador · Detalle de la reserva, ingreso, salida e incumplida (mobile-first) --}}
<x-base-layout>
    @section('titlepage', 'Hospedaje · ' . $reserva->codigo_reserva)
    <x-success />
    <x-error />
    @include('rsv.hospedaje._estilos')

    @php
        $money = fn ($v) => '$' . number_format((float) $v, 0, ',', '.');
        $pagoCls = ['confirmado' => 'hs-ok', 'validacion' => 'hs-info', 'rechazado' => 'hs-bad', 'sin_soporte' => 'hs-warn'];
        $color = optional($reserva->status)->color_hex ?: '#64748b';
        $fi = \Illuminate\Support\Carbon::parse($reserva->fecha_inicio);
        $ff = \Illuminate\Support\Carbon::parse($reserva->fecha_fin);
        $noches = max(0, $fi->copy()->startOfDay()->diffInDays($ff->copy()->startOfDay()));
        $titular = $reserva->huespedes->firstWhere('es_titular', true);
        $acomp = $reserva->huespedes->where('es_titular', false);
        $est = $reserva->estadia;
        $ahora = now()->format('Y-m-d\TH:i');
        $capacidad = (int) (optional($reserva->inmueble)->capacidad_maxima ?: 0);
        $oldCheck = old('checklist', []);
        $entrega = (array) optional($est)->checklist_entrega;
    @endphp

    <div class="hs-wrap">
        <a href="{{ route('rsv.hospedaje.index') }}" class="small"><i class="bi bi-arrow-left"></i> Volver al panel</a>

        {{-- Encabezado --}}
        <div class="hs-card mt-2 mb-2">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <h5 class="fw-bold mb-0">{{ $reserva->codigo_reserva }}</h5>
                    <div class="text-muted">{{ optional($reserva->inmueble)->name }} · {{ optional($reserva->inmueble)->city }}</div>
                </div>
                <div class="text-end">
                    <span class="hs-badge" style="background: {{ $color }}1a; color: {{ $color }}; border-color: {{ $color }}55;">{{ optional($reserva->status)->name }}</span>
                    @if ($aviso)<div class="mt-1"><span class="hs-badge {{ $aviso[1] }}">{{ $aviso[0] }}</span></div>@endif
                </div>
            </div>
            <div class="hs-grid mt-2">
                <div>
                    <div class="hs-lbl">Reservado</div>
                    <div>{{ $fi->format('d/m/Y') }} → {{ $ff->format('d/m/Y') }} · {{ $noches }} noche(s)</div>
                    <div class="small text-muted">Check-in desde las {{ $horaCheckin }}</div>
                    <div class="small text-muted">{{ max(1, $reserva->huespedes->count()) }} persona(s) · capacidad {{ $capacidad ?: '—' }}</div>
                </div>
                <div>
                    <div class="hs-lbl">Asociado titular</div>
                    <div>{{ optional($reserva->user)->name }}</div>
                    <div class="small">CC {{ $documentoOculto }}</div>
                    @if ($telefono || optional($reserva->user)->email)
                        <div class="hs-contacto mt-1">
                            @if ($telefono)
                                <a class="btn btn-sm btn-outline-primary" href="tel:{{ $telefono }}"><i class="bi bi-telephone"></i> {{ $reserva->user->telefono }}</a>
                            @endif
                            @if ($whatsapp)
                                <a class="btn btn-sm btn-outline-success" href="{{ $whatsapp }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                            @endif
                            @if (optional($reserva->user)->email)
                                <a class="btn btn-sm btn-outline-secondary text-truncate" href="mailto:{{ $reserva->user->email }}"><i class="bi bi-envelope"></i> {{ $reserva->user->email }}</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            @if ($acomp->isNotEmpty())
                <div class="mt-2">
                    <div class="hs-lbl">Acompañantes</div>
                    <ul class="small mb-0 ps-3">
                        @foreach ($acomp as $h)
                            <li>{{ trim($h->nombre . ' ' . $h->apellidos) }} · {{ $h->tipo_documento }} {{ $h->numero_documento }}{{ $h->parentesco ? ' · ' . $h->parentesco : '' }}
                                @if ($h->asistio === true)<span class="hs-badge hs-ok">llegó</span>@elseif ($h->asistio === false)<span class="hs-badge">no llegó</span>@endif
                                @if ($h->agregado_en_ingreso)<span class="hs-badge hs-info">agregado al ingreso</span>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Pago: solo lectura --}}
        <div class="hs-card mb-2">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="hs-lbl">Pago (lo verifica Contabilidad)</div>
                <span class="hs-badge {{ $pagoCls[$pago['clave']] ?? '' }}">{{ $pago['etiqueta'] }}</span>
            </div>
            @if ($pago['clave'] === 'confirmado' && $pago['confirmado_por'])
                <div class="small mt-1">Confirmado por {{ $pago['confirmado_por'] }}{{ $pago['confirmado_at'] ? ' · ' . $pago['confirmado_at']->format('d/m/Y H:i') : '' }}</div>
            @endif
            <div class="small mt-1">Total {{ $money($pago['total']) }} · Abonado {{ $money($pago['abonado']) }}
                @if ((float) $pago['saldo'] <= 0) · Saldo <strong>{{ $money($pago['saldo']) }}</strong>@endif
            </div>
            @if ((float) $pago['saldo'] > 0)
                <div class="hs-saldo mt-1"><i class="bi bi-exclamation-circle"></i> Saldo pendiente: {{ $money($pago['saldo']) }}</div>
            @endif
            @foreach ($pago['soportes'] as $tx)
                <div class="small mt-1">
                    <a href="{{ $tx->url_soporte_pago }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-image"></i> Ver / descargar soporte #{{ $tx->id }}</a>
                    · {{ $money($tx->monto) }} · {{ $tx->estado_pago === '0' ? 'Sistema anterior' : $tx->estado_pago }}
                </div>
            @endforeach
        </div>

        {{-- Estadía real --}}
        @if ($est && ($est->ingreso_at || $est->salida_at))
            <div class="hs-card mb-2">
                <div class="hs-lbl">Estadía real</div>
                @if ($est->ingreso_at)
                    <div class="small">Ingreso: <strong>{{ $est->ingreso_at->format('d/m/Y H:i') }}</strong> por {{ optional($est->registroIngreso)->name }}
                        @if ($est->ingreso_anticipado)<span class="hs-badge hs-warn">anticipado</span>@endif
                        @if ($est->ingreso_excepcional)<span class="hs-badge hs-bad">excepcional · {{ optional($est->autorizador)->name }}</span>@endif
                    </div>
                    <div class="small text-muted">Entregado: {{ \App\Models\Rsv\Estadia::describirChecklist($est->checklist_entrega) ?: 'nada marcado' }}</div>
                    @if ($est->observacion_ingreso)<div class="small">Obs.: {{ $est->observacion_ingreso }}</div>@endif
                    @if ($est->justificacion_excepcion)<div class="small">Justificación: {{ $est->justificacion_excepcion }}</div>@endif
                    @foreach ($est->fotos_ingreso ?? [] as $f)
                        @if ($u = \App\Services\Rsv\Hospedaje\HospedajeService::urlFoto($f))<a href="{{ $u }}" target="_blank" class="small me-2"><i class="bi bi-image"></i> foto</a>@endif
                    @endforeach
                @endif
                @if ($est->salida_at)
                    <div class="small mt-1">Salida: <strong>{{ $est->salida_at->format('d/m/Y H:i') }}</strong> por {{ optional($est->registroSalida)->name }}
                        @if ($est->salida_anticipada)<span class="hs-badge hs-warn">anticipada</span>@endif
                    </div>
                    <div class="small text-muted">Recibido: {{ \App\Models\Rsv\Estadia::describirChecklist($est->checklist_recepcion) ?: 'nada marcado' }} · Apartamento: {{ $est->estado_apartamento }}</div>
                    <div class="small">Obs.: {{ $est->observacion_salida }}</div>
                @endif
            </div>
        @endif

        {{-- INGRESO (check-in) --}}
        @if ($puedeIngreso)
            <details class="hs-card mb-2" open>
                <summary class="fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i> Registrar ingreso</summary>
                @if ($clave !== 'confirmada')
                    <div class="alert alert-warning small mt-2 mb-2">
                        <strong>No se puede registrar el ingreso:</strong> la reserva está «{{ optional($reserva->status)->name }}» y el pago está «{{ $pago['etiqueta'] }}».
                        Contabilidad debe confirmar el pago.
                        @if ($puedeAutorizar) Como administrador puedes autorizar un ingreso excepcional con justificación. @endif
                    </div>
                @endif
                @if ($anticipado)
                    <div class="alert {{ $disponibleAnticipado ? 'alert-info' : 'alert-danger' }} small mt-2 mb-2">
                        Llegada anticipada: la reserva empieza el {{ $fi->format('d/m/Y') }}.
                        {{ $disponibleAnticipado
                            ? (config('rsv.hospedaje.anticipado_requiere_autorizacion') ? 'El apartamento está libre, pero se requiere autorización de un administrador.' : 'El apartamento está libre: se puede recibir (quedará la alerta en el historial).')
                            : 'El apartamento NO está libre antes de esa fecha.' }}
                    </div>
                @endif
                @if ($clave === 'confirmada' || $puedeAutorizar)
                    <form method="POST" action="{{ route('rsv.hospedaje.ingreso', $reserva) }}" enctype="multipart/form-data" class="mt-2"
                          id="form-ingreso" data-capacidad="{{ $capacidad }}" data-verificar="{{ route('rsv.hospedaje.verificar-documento', $reserva) }}">
                        @csrf
                        <input type="hidden" name="_accion" value="ingreso">
                        <div class="row g-2">
                            <div class="col-12 col-md-6">
                                <label class="form-label small mb-0" for="ing-documento">Documento del titular (verificar)</label>
                                <input type="text" id="ing-documento" inputmode="numeric" autocomplete="off" name="documento" value="{{ old('documento') }}"
                                       class="form-control form-control-sm" required>
                                <div class="small mt-1" id="doc-estado" aria-live="polite"></div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small mb-0" for="ing-fecha">Fecha y hora real de ingreso</label>
                                <input type="datetime-local" id="ing-fecha" name="ingreso_at" value="{{ old('ingreso_at', $ahora) }}" max="{{ $ahora }}" class="form-control form-control-sm">
                            </div>

                            {{-- Acompañantes registrados en la reserva --}}
                            <div class="col-12">
                                <div class="form-label small mb-1">Personas que ingresan</div>
                                <div class="hs-persona"><i class="bi bi-person-check"></i> {{ optional($reserva->user)->name }} <span class="text-muted">(titular)</span></div>
                                @foreach ($acomp as $h)
                                    <label class="hs-persona">
                                        <input type="checkbox" name="presentes[]" value="{{ $h->id }}" class="form-check-input me-1" data-presente
                                               data-nombre="{{ trim($h->nombre . ' ' . $h->apellidos) }}"
                                               @checked(old('_accion') === 'ingreso' ? in_array($h->id, (array) old('presentes', [])) : true)>
                                        {{ trim($h->nombre . ' ' . $h->apellidos) }} <span class="text-muted">{{ $h->parentesco ? '· ' . $h->parentesco : '' }}</span>
                                    </label>
                                @endforeach
                            </div>

                            {{-- Acompañantes no registrados --}}
                            <div class="col-12">
                                <div id="nuevos-lista">
                                    @foreach ((array) old('nuevos', []) as $i => $n)
                                        @include('rsv.hospedaje._nuevo_acompanante', ['i' => $i, 'n' => $n])
                                    @endforeach
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm w-100 mt-1" id="btn-agregar-acomp">
                                    <i class="bi bi-person-plus"></i> Agregar acompañante
                                </button>
                                <div class="small mt-1" id="cupo" aria-live="polite"></div>
                                <template id="tpl-nuevo">@include('rsv.hospedaje._nuevo_acompanante', ['i' => '__I__', 'n' => []])</template>
                                <datalist id="lista-parentescos">
                                    <option value="Cónyuge"><option value="Hijo/a"><option value="Padre/Madre"><option value="Hermano/a"><option value="Otro">
                                </datalist>
                            </div>

                            {{-- Elementos entregados --}}
                            <div class="col-12">
                                <div class="form-label small mb-1">Entregado</div>
                                <div class="hs-checklist">
                                    @foreach ($checklist as $k => $v)
                                        @php($det = \App\Models\Rsv\Estadia::CHECKLIST_DETALLE[$k] ?? [])
                                        <div class="hs-check-item" data-check-item>
                                            <label class="d-flex align-items-center gap-2">
                                                <input type="checkbox" class="form-check-input m-0" name="checklist[{{ $k }}][entregado]" value="1" data-check
                                                       data-etiqueta="{{ $v }}" @checked(!empty($oldCheck[$k]['entregado']))>
                                                <span>{{ $v }}</span>
                                            </label>
                                            <div class="hs-check-det row g-1 mt-1" data-check-det>
                                                @if (in_array('cantidad', $det))
                                                    <div class="col-4 col-md-3">
                                                        <input type="number" min="1" max="50" step="1" inputmode="numeric" name="checklist[{{ $k }}][cantidad]"
                                                               value="{{ $oldCheck[$k]['cantidad'] ?? 1 }}" class="form-control form-control-sm" placeholder="Cant." aria-label="Cantidad de {{ $v }}" data-campo="cantidad">
                                                    </div>
                                                @endif
                                                @if (in_array('placa', $det))
                                                    <div class="col-6 col-md-4">
                                                        <input type="text" name="checklist[{{ $k }}][placa]" value="{{ $oldCheck[$k]['placa'] ?? '' }}" maxlength="8"
                                                               class="form-control form-control-sm text-uppercase" placeholder="Placa (ABC123)" aria-label="Placa del vehículo" data-campo="placa"
                                                               pattern="[A-Za-z]{3}[\s\-]?[0-9]{2}[A-Za-z0-9]?">
                                                    </div>
                                                @endif
                                                @if (in_array('numero', $det))
                                                    <div class="{{ in_array('placa', $det) ? 'col-6 col-md-4' : 'col-8 col-md-5' }}">
                                                        <input type="text" name="checklist[{{ $k }}][numero]" value="{{ $oldCheck[$k]['numero'] ?? '' }}" maxlength="30"
                                                               class="form-control form-control-sm" placeholder="{{ $k === 'parqueadero' ? 'N.º parqueadero' : 'N.º de tarjeta' }}" data-campo="numero">
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="col-12"><textarea name="observacion" rows="2" class="form-control form-control-sm" placeholder="Observación de ingreso (opcional)">{{ old('_accion') === 'ingreso' ? old('observacion') : '' }}</textarea></div>
                            <div class="col-12">@include('rsv.hospedaje._fotos_input', ['name' => 'fotos', 'label' => 'Fotos del estado inicial (opcional)'])</div>
                            @if ($puedeAutorizar)
                                <div class="col-12">
                                    <label class="small"><input type="checkbox" name="excepcional" value="1" @checked(old('excepcional'))> Ingreso excepcional autorizado por administración</label>
                                    <textarea name="justificacion" rows="2" class="form-control form-control-sm mt-1" placeholder="Justificación (obligatoria si es excepcional)">{{ old('justificacion') }}</textarea>
                                </div>
                            @endif
                            <div class="col-12"><button type="button" class="btn btn-success w-100" id="btn-ingreso">Registrar ingreso</button></div>
                        </div>
                    </form>
                @endif
            </details>
        @endif

        {{-- SALIDA (check-out) --}}
        @if ($clave === 'hospedado')
            <details class="hs-card mb-2" open>
                <summary class="fw-semibold"><i class="bi bi-box-arrow-right me-1"></i> Cerrar estadía (salida)</summary>
                @if (now()->startOfDay()->lt($ff->copy()->startOfDay()))
                    <div class="alert alert-info small mt-2 mb-2">Salida anticipada: la reserva termina el {{ $ff->format('d/m/Y') }}. Indica el motivo en la observación.</div>
                @endif
                <form method="POST" action="{{ route('rsv.hospedaje.salida', $reserva) }}" enctype="multipart/form-data" class="mt-2" data-un-envio>
                    @csrf
                    <input type="hidden" name="_accion" value="salida">
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <label class="form-label small mb-0">Fecha y hora real de salida</label>
                            <input type="datetime-local" name="salida_at" value="{{ old('salida_at', $ahora) }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small mb-0">Estado del apartamento</label>
                            <select name="estado_apartamento" class="form-select form-select-sm">
                                <option value="bueno">Bueno</option><option value="regular">Regular</option><option value="con_novedad">Con novedad</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-label small mb-1">Devuelto</div>
                            <div class="hs-checklist">
                                @foreach ($checklist as $k => $v)
                                    @php($ent = \App\Models\Rsv\Estadia::describirChecklist([$k => $entrega[$k] ?? false]))
                                    <label class="hs-check-item d-flex align-items-center gap-2">
                                        <input type="checkbox" class="form-check-input m-0" name="checklist[{{ $k }}]" value="1">
                                        <span>{{ $v }} @if ($ent)<span class="small text-muted">· entregado: {{ $ent }}</span>@endif</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="small"><input type="checkbox" name="hay_danos" value="1" @checked(old('hay_danos'))> Hay novedades o daños</label>
                            <textarea name="danos_descripcion" rows="2" class="form-control form-control-sm mt-1" placeholder="Descripción de los daños">{{ old('danos_descripcion') }}</textarea>
                            <div class="row g-1 mt-1">
                                <div class="col-12 col-md-4"><input type="number" min="0" step="1000" name="danos_valor" value="{{ old('danos_valor') }}" class="form-control form-control-sm" placeholder="Valor estimado"></div>
                                <div class="col-12 col-md-8">@include('rsv.hospedaje._fotos_input', ['name' => 'fotos_danos', 'label' => 'Fotos de los daños'])</div>
                            </div>
                        </div>
                        <div class="col-12"><textarea name="observacion" rows="2" class="form-control form-control-sm" placeholder="Observación de cierre (obligatoria)" required>{{ old('_accion') === 'salida' ? old('observacion') : '' }}</textarea></div>
                        <div class="col-12"><button class="btn btn-primary w-100" onclick="return confirm('¿Cerrar la estadía? La reserva quedará Completada y se enviará la encuesta.');">Cerrar estadía</button></div>
                    </div>
                </form>
            </details>
        @endif

        {{-- Notas internas --}}
        <details class="hs-card mb-2" {{ $reserva->notas->isNotEmpty() ? 'open' : '' }}>
            <summary class="fw-semibold"><i class="bi bi-sticky me-1"></i> Notas internas ({{ $reserva->notas->count() }})</summary>
            @foreach ($reserva->notas as $n)
                <div class="small border-bottom py-1">{{ $n->nota }}<div class="text-muted">{{ optional($n->user)->name }} · {{ $n->rol }} · {{ $n->created_at->format('d/m/Y H:i') }}</div></div>
            @endforeach
            <form method="POST" action="{{ route('rsv.hospedaje.nota', $reserva) }}" class="mt-2 hs-form-linea">
                @csrf
                <input name="nota" class="form-control form-control-sm" placeholder="Agregar nota" required>
                <button class="btn btn-sm btn-light">Agregar</button>
            </form>
        </details>

        {{-- Novedades de la reserva --}}
        <details class="hs-card mb-2" {{ $errors->has('tipo') || $errors->has('descripcion') ? 'open' : '' }}>
            <summary class="fw-semibold"><i class="bi bi-tools me-1"></i> Novedades ({{ $reserva->novedades->count() }})</summary>
            @foreach ($reserva->novedades as $nv)
                <div class="small border-bottom py-1">
                    <span class="hs-badge">{{ \App\Models\Rsv\Novedad::TIPOS[$nv->tipo] ?? 'Encuesta' }}</span>
                    {{ $nv->descripcion }}{{ $nv->valor_estimado ? ' · ' . $money($nv->valor_estimado) : '' }} · {{ \App\Models\Rsv\Novedad::ESTADOS[$nv->estado] ?? $nv->estado }}
                    @foreach ($nv->urlsFotos() as $u)<a href="{{ $u }}" target="_blank" class="ms-1"><i class="bi bi-image"></i></a>@endforeach
                </div>
            @endforeach
            <form method="POST" action="{{ route('rsv.hospedaje.novedad') }}" enctype="multipart/form-data" class="mt-2" data-un-envio>
                @csrf
                <input type="hidden" name="id_rsv_catalogo_inmueble" value="{{ $reserva->id_rsv_catalogo_inmueble }}">
                <input type="hidden" name="id_rsv_reservas" value="{{ $reserva->id }}">
                <div class="row g-1">
                    <div class="col-12 col-md-6">
                        <select name="tipo" class="form-select form-select-sm" required>
                            <option value="" disabled @selected(!old('tipo'))>Seleccionar tipo…</option>
                            @foreach ($tiposNovedad as $k => $v)<option value="{{ $k }}" @selected(old('tipo') === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6"><input type="number" min="0" step="1000" name="valor_estimado" class="form-control form-control-sm" placeholder="Valor (opcional)"></div>
                    <div class="col-12"><textarea name="descripcion" rows="2" class="form-control form-control-sm" placeholder="Descripción" required></textarea></div>
                    <div class="col-12">@include('rsv.hospedaje._fotos_input', ['name' => 'fotos', 'label' => 'Fotos (opcional)'])</div>
                    <div class="col-12"><button class="btn btn-sm btn-warning w-100">Reportar novedad</button></div>
                </div>
            </form>
        </details>

        {{-- Historial --}}
        <details class="hs-card mb-2">
            <summary class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Historial de estados ({{ $reserva->historialEstados->count() }})</summary>
            @foreach ($reserva->historialEstados as $h)
                <div class="small border-bottom py-1">
                    <strong>{{ optional($h->estadoAnterior)->name ?: '—' }} → {{ optional($h->estadoNuevo)->name }}</strong>
                    <div class="text-muted">{{ optional($h->user)->name ?: 'Sistema' }}{{ $h->rol ? ' · ' . $h->rol : '' }} · {{ optional($h->created_at)->format('d/m/Y H:i') }}</div>
                    @if ($h->comentario)<div>{{ $h->comentario }}</div>@endif
                </div>
            @endforeach
        </details>

        {{-- INCUMPLIDA: al final, colapsada y con confirmación --}}
        @if ($puedeIncumplida)
            <details class="hs-card mb-4 hs-peligro" {{ $errors->has('observacion') && old('_accion') === 'incumplida' ? 'open' : '' }}>
                <summary class="fw-semibold text-danger"><i class="bi bi-person-x me-1"></i> El asociado no llegó (marcar Incumplida)</summary>
                <form method="POST" action="{{ route('rsv.hospedaje.incumplida', $reserva) }}" class="mt-2" id="form-incumplida">
                    @csrf
                    <input type="hidden" name="_accion" value="incumplida">
                    <textarea name="observacion" rows="2" class="form-control form-control-sm" placeholder="Observación (obligatoria)" required
                              @disabled(!$incumplidaHabilitada)>{{ old('_accion') === 'incumplida' ? old('observacion') : '' }}</textarea>
                    @if ($incumplidaHabilitada)
                        <button type="button" class="btn btn-outline-danger w-100 mt-2" id="btn-incumplida">Marcar Incumplida</button>
                    @else
                        <button type="button" class="btn btn-outline-secondary w-100 mt-2" disabled>
                            Disponible a partir de {{ $limiteLlegada->format('d/m/Y H:i') }}
                        </button>
                    @endif
                </form>
            </details>
        @else
            <div class="mb-4"></div>
        @endif
    </div>

    {{-- Modal: resumen antes de registrar el ingreso --}}
    <div class="modal fade" id="modal-ingreso" tabindex="-1" aria-labelledby="modal-ingreso-titulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="modal-ingreso-titulo">Confirmar ingreso · {{ $reserva->codigo_reserva }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body small" id="resumen-ingreso"></div>
                <div class="modal-footer hs-modal-botones">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Volver</button>
                    <button type="button" class="btn btn-success" id="btn-confirmar-ingreso">Confirmar ingreso</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: confirmar Incumplida --}}
    <div class="modal fade" id="modal-incumplida" tabindex="-1" aria-labelledby="modal-incumplida-titulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-danger" id="modal-incumplida-titulo">Marcar Incumplida</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    ¿Confirmas que el asociado no llegó? Esta acción cambia la reserva a Incumplida y no se puede deshacer.
                </div>
                <div class="modal-footer hs-modal-botones">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Volver</button>
                    <button type="button" class="btn btn-danger" id="btn-confirmar-incumplida">Sí, marcar Incumplida</button>
                </div>
            </div>
        </div>
    </div>

    @include('rsv.hospedaje._show_js')
</x-base-layout>
