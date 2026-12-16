<x-base-layout>

    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
        $corteValor = old('corte', $resultado['corte'] ?? now()->startOfMonth()->subDay()->toDateString());
    @endphp

    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Saldo inicial de vacaciones</h2>
            <p class="text-muted mb-0">Carga los días pendientes de cada persona a una fecha de corte, para que el saldo descuente las vacaciones tomadas antes de usar la aplicación.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="{{ route('sgrh.vacacion.saldo.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Saldos</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-7">
                    <h6 class="fw-bold mb-3">1. Elige la fecha de corte, descarga la plantilla y súbela llena</h6>
                    <form method="POST" action="{{ route('sgrh.vacacion.saldo.importar.analizar') }}" enctype="multipart/form-data" id="formSaldos">
                        @csrf
                        <div class="row g-2 mb-2">
                            <div class="col-sm-5">
                                <label class="form-label small fw-semibold mb-1" for="corte">Fecha de corte</label>
                                <input type="date" name="corte" id="corte" value="{{ $corteValor }}" max="{{ now()->toDateString() }}" required
                                       class="form-control @error('corte') is-invalid @enderror">
                                @error('corte')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-sm-7 d-flex align-items-end">
                                <a href="{{ route('sgrh.vacacion.saldo.importar.plantilla') }}" id="lnkPlantilla" class="btn btn-outline-success w-100" data-no-loading>
                                    <i class="bi bi-file-earmark-excel"></i> Descargar plantilla con los colaboradores
                                </a>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-start">
                            <div class="flex-grow-1">
                                <input type="file" name="archivo" accept=".xlsx" required class="form-control @error('archivo') is-invalid @enderror">
                                @error('archivo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button class="btn btn-primary"><i class="bi bi-search"></i> Revisar archivo</button>
                        </div>
                    </form>
                </div>
                <div class="col-lg-5">
                    <div class="small text-muted border-start ps-3">
                        <div class="fw-semibold text-dark mb-1">Cómo funciona</div>
                        <ul class="mb-0 ps-3">
                            <li><strong>dias_al_corte</strong>: días hábiles pendientes por disfrutar a la fecha de corte, según los registros de RRHH.</li>
                            <li><strong>No descuentes</strong> lo que ya está en la aplicación (como las colectivas de diciembre): el sistema lo resta solo.</li>
                            <li>Después del corte el sistema suma lo que se cause y resta lo que se apruebe.</li>
                            <li>Fila vacía = esa persona no se toca. Puedes volver a importar para corregir.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($resultado)
        @php $ajustar = collect($resultado['filas'])->where('accion', 'ajustar'); @endphp
        <div class="card mb-4">
            <div class="card-body">
                <h6 class="fw-bold mb-3">2. Revisa y confirma <span class="text-muted fw-normal small">· {{ $archivo }} · corte {{ \Illuminate\Support\Carbon::parse($resultado['corte'])->format('d/m/Y') }}</span></h6>
                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-4"><div class="border rounded p-3"><div class="text-muted small">Colaboradores que se ajustan</div><div class="fs-3 fw-bold text-primary">{{ $resultado['ajustes'] }}</div></div></div>
                    <div class="col-6 col-md-4"><div class="border rounded p-3"><div class="text-muted small">Ya estaban al día</div><div class="fs-3 fw-bold text-secondary">{{ $resultado['iguales'] }}</div></div></div>
                    <div class="col-6 col-md-4"><div class="border rounded p-3"><div class="text-muted small">Avisos</div><div class="fs-3 fw-bold text-warning">{{ count($resultado['avisos']) }}</div></div></div>
                </div>

                @if ($resultado['avisos'])
                    <div class="alert alert-warning small">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Avisos (revísalos antes de confirmar)</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($resultado['avisos'] as $aviso)
                                <li>{{ $aviso }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($resultado['ajustes'] > 0)
                    <form method="POST" action="{{ route('sgrh.vacacion.saldo.importar.confirmar') }}"
                          onsubmit="return confirm('¿Crear {{ $resultado['ajustes'] }} ajustes de saldo inicial al corte {{ \Illuminate\Support\Carbon::parse($resultado['corte'])->format('d/m/Y') }}?')">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Confirmar saldos</button>
                        <a href="{{ route('sgrh.vacacion.saldo.importar') }}" class="btn btn-light ms-2">Cancelar</a>
                    </form>
                @else
                    <div class="alert alert-light border mb-0">No hay nada que grabar: los saldos del archivo ya coinciden con los registrados.</div>
                @endif
            </div>
        </div>

        @if ($ajustar->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header bg-white"><h6 class="mb-0">Así quedan los saldos ({{ $ajustar->count() }})</h6></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Colaborador</th>
                                <th>Ingreso</th>
                                <th class="text-end" title="Lo que muestra el sistema hoy">Saldo hoy</th>
                                <th class="text-end" title="Valor del archivo">Días al corte</th>
                                <th class="text-end" title="Ya aprobados en la aplicación (se restan aparte)">En la app</th>
                                <th class="text-end">Ajuste</th>
                                <th class="text-end pe-3">Saldo que queda</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ajustar as $p)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $p['nombre'] }}<div class="small text-muted fw-normal">{{ $p['cargo'] ?? 'Sin cargo' }} · fila {{ $p['fila'] }}</div></td>
                                    <td class="small">{{ \Illuminate\Support\Carbon::parse($p['ingreso'])->format('d/m/Y') }}</td>
                                    <td class="small text-end text-muted">{{ $fmt($p['saldo_hoy']) }}</td>
                                    <td class="small text-end">{{ $fmt($p['valor']) }}</td>
                                    <td class="small text-end text-muted">{{ $p['en_app'] ? '−' . $fmt($p['en_app']) : '—' }}</td>
                                    <td class="small text-end {{ $p['ajuste'] < 0 ? 'text-danger' : 'text-success' }}">{{ $p['ajuste'] > 0 ? '+' : '' }}{{ $fmt($p['ajuste']) }}</td>
                                    <td class="small text-end pe-3 fw-bold {{ $p['saldo_queda'] < 0 ? 'text-danger' : '' }}">{{ $fmt($p['saldo_queda']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white small text-muted">
                    Saldo que queda = días al corte + días causados desde el corte hasta hoy − vacaciones aprobadas en la aplicación.
                </div>
            </div>
        @endif
    @endif

    <script>
        (function () {
            const corte = document.getElementById('corte');
            const lnk = document.getElementById('lnkPlantilla');
            const base = lnk.getAttribute('href');
            const sync = () => lnk.setAttribute('href', base + (corte.value ? ('?corte=' + encodeURIComponent(corte.value)) : ''));
            corte.addEventListener('change', sync);
            sync();
        })();
    </script>

</x-base-layout>
