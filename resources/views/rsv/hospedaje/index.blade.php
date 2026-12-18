{{-- Rsv · Módulo Hospedador · Panel de llegadas y salidas (pensado para celular) --}}
<x-base-layout>
    @section('titlepage', 'Portal Hospedador')
    <x-success />
    <x-error />
    @include('rsv.hospedaje._estilos')

    @php
        $money = fn ($v) => '$' . number_format((float) $v, 0, ',', '.');
        $pagoCls = ['confirmado' => 'hs-ok', 'validacion' => 'hs-info', 'rechazado' => 'hs-bad', 'sin_soporte' => 'hs-warn'];
        $inmSel = $inmId ? $inmuebles->firstWhere('id', $inmId) : null;
        $estadosOp = ['por_limpiar' => ['Por limpiar', 'hs-warn'], 'disponible' => ['Disponible', 'hs-ok'], 'mantenimiento' => ['En mantenimiento', 'hs-bad']];
    @endphp

    <div class="hs-wrap">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h5 class="fw-bold mb-0"><i class="bi bi-door-open me-1"></i> {{ $global ? 'Hospedaje (llegadas y salidas)' : 'Portal Hospedador' }}</h5>
            @unless ($inmuebles->isEmpty())
                <a href="{{ route('rsv.ocupacion.index', $inmId ? ['inmuebles' => [$inmId]] : []) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-graph-up"></i> Informe de ocupación
                </a>
            @endunless
        </div>

        @if ($inmuebles->isEmpty())
            <div class="alert alert-warning">No tienes inmuebles asignados como hospedador. Pide a administración que te asigne.</div>
        @else
            {{-- Inmueble: todo lo de abajo (tarjetas, estados, reservas, novedades y hospedadores) es de este inmueble --}}
            <div class="hs-card hs-inm-bar mb-3">
                <div class="hs-inm-sel">
                    <label class="hs-lbl mb-1" for="sel-inmueble"><i class="bi bi-building"></i> Inmueble</label>
                    @if ($inmuebles->count() > 1)
                        <form method="GET" action="{{ route('rsv.hospedaje.index') }}">
                            <input type="hidden" name="mes" value="{{ $mes }}">
                            <select id="sel-inmueble" name="inmueble" class="form-select fw-semibold" onchange="this.form.submit()">
                                <option value="0" @selected(!$inmId)>Todos los inmuebles ({{ $inmuebles->count() }})</option>
                                @foreach ($inmuebles as $i)
                                    <option value="{{ $i->id }}" @selected($inmId === $i->id)>{{ $i->name }}{{ $i->city && !str_contains($i->name, $i->city) ? ' · ' . $i->city : '' }}{{ $i->active ? '' : ' (inactivo)' }}</option>
                                @endforeach
                            </select>
                            <noscript><button class="btn btn-sm btn-success mt-1">Ver</button></noscript>
                        </form>
                    @else
                        <div class="fs-6 fw-semibold">{{ $inmSel?->name }}</div>
                    @endif
                </div>
                @if ($inmSel)
                    <div class="hs-inm-info small">
                        <span><i class="bi bi-geo-alt"></i> {{ $inmSel->city ?: '—' }}</span>
                        <span><i class="bi bi-people"></i> Capacidad {{ $inmSel->capacidad_maxima ?: '—' }}</span>
                        @if ($op = $estadosOp[$inmSel->estado_operativo] ?? null)<span class="hs-badge {{ $op[1] }}">{{ $op[0] }}</span>@endif
                        @unless ($inmSel->active)<span class="hs-badge">Inactivo</span>@endunless
                    </div>
                @endif
            </div>
        @endif

        {{-- Tarjetas del día --}}
        <div class="hs-kpis mb-3">
            <div class="hs-kpi"><div class="lbl">Llegadas hoy</div><div class="val">{{ $resumen['llegadas_hoy'] }}</div></div>
            <div class="hs-kpi"><div class="lbl">Salidas hoy</div><div class="val">{{ $resumen['salidas_hoy'] }}</div></div>
            <div class="hs-kpi"><div class="lbl">Hospedados ahora</div><div class="val">{{ $resumen['hospedados'] }}</div></div>
            <div class="hs-kpi {{ $resumen['pago_sin_confirmar'] ? 'hs-kpi-alerta' : '' }}">
                <div class="lbl">Llegan (7 días) sin pago confirmado</div><div class="val">{{ $resumen['pago_sin_confirmar'] }}</div>
            </div>
        </div>

        {{-- Filtros --}}
        <form method="GET" action="{{ route('rsv.hospedaje.index') }}" class="hs-card mb-3">
            <div class="row g-2">
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Mes</label>
                    <input type="month" name="mes" value="{{ $mes }}" class="form-control form-control-sm">
                </div>
                <input type="hidden" name="estado" value="{{ $estado }}">
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Desde</label>
                    <input type="date" name="desde" value="{{ request('desde') }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Hasta</label>
                    <input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control form-control-sm">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small mb-0">Buscar</label>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Nombre, cédula o código">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-sm btn-success"><i class="bi bi-funnel me-1"></i> Filtrar</button>
                    <a href="{{ route('rsv.hospedaje.index') }}" class="btn btn-sm btn-light">Limpiar</a>
                    <span class="ms-auto small text-muted align-self-center">{{ $desde->format('d/m/Y') }} – {{ $hasta->format('d/m/Y') }} · {{ $reservas->count() }} reserva(s)</span>
                </div>
            </div>

            {{-- Estados: mismos chips del panel de reservas (Pendiente se parte según el soporte de pago) --}}
            @php $baseChip = request()->except(['estado', 'page']); @endphp
            <div class="hs-chips mt-2" role="group" aria-label="Filtrar por estado">
                <span class="hs-chips-lbl"><i class="bi bi-funnel-fill"></i> Estado</span>
                <a href="{{ route('rsv.hospedaje.index', $baseChip) }}" class="hs-chip {{ $estado === '' ? 'activo' : '' }}">
                    Todas <span class="hs-chip-cnt">{{ $totalSinEstado }}</span>
                </a>
                @foreach ($chipsEstado as $c)
                    <a href="{{ route('rsv.hospedaje.index', $baseChip + ['estado' => $c['clave']]) }}"
                       class="hs-chip {{ $estado === $c['clave'] ? 'activo' : '' }} {{ $c['cantidad'] ? '' : 'vacio' }}">
                        <span class="hs-chip-dot" style="background: {{ $c['color'] }};"></span>{{ $c['nombre'] }}
                        <span class="hs-chip-cnt">{{ $c['cantidad'] }}</span>
                    </a>
                @endforeach
            </div>
        </form>

        {{-- Listado --}}
        @forelse ($reservas as $r)
            @php
                $p = $pagos[$r->id];
                $noches = max(0, \Illuminate\Support\Carbon::parse($r->fecha_inicio)->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($r->fecha_fin)->startOfDay()));
                $acomp = $r->huespedes->where('es_titular', false);
                $personas = max(1, $r->huespedes->count());
                $color = optional($r->status)->color_hex ?: '#64748b';
            @endphp
            <div class="hs-card hs-res mb-2">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-bold">{{ $r->codigo_reserva }}@unless ($inmSel) <span class="text-muted fw-normal">· {{ optional($r->inmueble)->name }}</span>@endunless</div>
                        <div class="small">
                            <i class="bi bi-box-arrow-in-right"></i> {{ \Illuminate\Support\Carbon::parse($r->fecha_inicio)->format('d/m/Y') }}
                            → <i class="bi bi-box-arrow-right"></i> {{ \Illuminate\Support\Carbon::parse($r->fecha_fin)->format('d/m/Y') }}
                            · {{ $noches }} noche(s) · {{ $personas }} persona(s)
                        </div>
                    </div>
                    <span class="hs-badge" style="background: {{ $color }}1a; color: {{ $color }}; border-color: {{ $color }}55;">{{ optional($r->status)->name }}</span>
                </div>

                <div class="hs-grid mt-2">
                    <div>
                        <div class="hs-lbl">Asociado titular</div>
                        <div>{{ optional($r->user)->name }}</div>
                        <div class="small text-muted">CC {{ optional($r->user)->nid ?: '—' }}</div>
                        <div class="small">
                            @if (optional($r->user)->telefono)<a href="tel:{{ preg_replace('/\D+/', '', $r->user->telefono) }}"><i class="bi bi-telephone"></i> {{ $r->user->telefono }}</a>@endif
                            @if (optional($r->user)->email)<span class="d-block text-truncate"><i class="bi bi-envelope"></i> {{ $r->user->email }}</span>@endif
                        </div>
                    </div>
                    <div>
                        <div class="hs-lbl">Pago</div>
                        <span class="hs-badge {{ $pagoCls[$p['clave']] ?? '' }}">{{ $p['etiqueta'] }}</span>
                        <div class="small mt-1">Total {{ $money($p['total']) }} · Abonado {{ $money($p['abonado']) }} · Saldo <strong>{{ $money($p['saldo']) }}</strong></div>
                    </div>
                </div>

                @if ($acomp->isNotEmpty())
                    <details class="mt-2">
                        <summary class="small fw-semibold">Acompañantes ({{ $acomp->count() }})</summary>
                        <ul class="small mb-0 ps-3 mt-1">
                            @foreach ($acomp as $h)
                                <li>{{ trim($h->nombre . ' ' . $h->apellidos) }} · {{ $h->tipo_documento }} {{ $h->numero_documento }}{{ $h->parentesco ? ' · ' . $h->parentesco : '' }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif

                <div class="mt-2 text-end">
                    <a href="{{ route('rsv.hospedaje.show', $r) }}" class="btn btn-sm btn-outline-success">Ver detalle / registrar <i class="bi bi-chevron-right"></i></a>
                </div>
            </div>
        @empty
            <div class="hs-card text-center text-muted">No hay reservas con esos filtros.</div>
        @endforelse

        {{-- Reportar novedad / mantenimiento de un apartamento --}}
        @if ($inmuebles->isNotEmpty())
            <details class="hs-card mt-3">
                <summary class="fw-semibold"><i class="bi bi-tools me-1"></i> Reportar novedad o mantenimiento {{ $inmSel ? 'de ' . $inmSel->name : 'de un apartamento' }}</summary>
                <form method="POST" action="{{ route('rsv.hospedaje.novedad') }}" enctype="multipart/form-data" class="mt-2">
                    @csrf
                    <div class="row g-2">
                        @if ($inmSel)
                            <input type="hidden" name="id_rsv_catalogo_inmueble" value="{{ $inmSel->id }}">
                        @else
                            <div class="col-12 col-md-4">
                                <label class="form-label small mb-0">Inmueble</label>
                                <select name="id_rsv_catalogo_inmueble" class="form-select form-select-sm" required>
                                    <option value="" disabled selected>Seleccionar inmueble…</option>
                                    @foreach ($inmuebles as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-12 col-md-4">
                            <label class="form-label small mb-0">Tipo</label>
                            <select name="tipo" class="form-select form-select-sm" required>
                                <option value="" disabled selected>Seleccionar tipo…</option>
                                @foreach (\App\Models\Rsv\Novedad::TIPOS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small mb-0">Valor estimado (opcional)</label>
                            <input type="number" min="0" step="1000" name="valor_estimado" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <textarea name="descripcion" rows="2" class="form-control form-control-sm" placeholder="Describe la novedad" required></textarea>
                        </div>
                        <div class="col-12">
                            <input type="file" name="fotos[]" accept="image/*" capture="environment" multiple class="form-control form-control-sm">
                        </div>
                        <div class="col-12"><button class="btn btn-sm btn-warning">Reportar a administración</button></div>
                    </div>
                </form>
            </details>
        @endif

        {{-- Administración: hospedadores asignados --}}
        @if ($global)
            <details class="hs-card mt-3" {{ $hospedadores->isEmpty() ? 'open' : '' }}>
                <summary class="fw-semibold"><i class="bi bi-people me-1"></i> Hospedadores asignados{{ $inmSel ? ' a ' . $inmSel->name : '' }} ({{ $hospedadores->count() }})</summary>
                <div class="table-responsive mt-2">
                    <table class="table table-sm align-middle mb-2">
                        <thead><tr><th>Inmueble</th><th>Hospedador</th><th>Desde</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($hospedadores as $a)
                            <tr>
                                <td>{{ optional($a->inmueble)->name }}</td>
                                <td>{{ optional($a->user)->name }}</td>
                                <td>{{ optional($a->desde)->format('d/m/Y') }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('rsv.hospedaje.retirar', $a) }}" onsubmit="return confirm('¿Retirar a este hospedador del inmueble? Queda en el historial.');">
                                        @csrf<button class="btn btn-sm btn-light text-danger">Retirar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Ningún hospedador asignado.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <form method="POST" action="{{ route('rsv.hospedaje.asignar') }}" class="row g-2">
                    @csrf
                    <div class="col-12 col-md-5">
                        <select name="id_rsv_catalogo_inmueble" class="form-select form-select-sm" required>
                            @foreach ($inmuebles as $i)<option value="{{ $i->id }}" @selected($inmId === $i->id)>{{ $i->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-5">
                        <select name="id_user" class="form-select form-select-sm" required>
                            <option value="">— Usuario con rol hospedador —</option>
                            @foreach ($candidatos as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                        </select>
                        @if ($candidatos->isEmpty())<div class="small text-muted">Asigna primero el rol «rsv.hospedador» al usuario en Roles.</div>@endif
                    </div>
                    <div class="col-12 col-md-2"><button class="btn btn-sm btn-success w-100">Asignar</button></div>
                </form>
            </details>
        @endif
    </div>
</x-base-layout>
