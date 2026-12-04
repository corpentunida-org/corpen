<x-base-layout>
    @section('titlepage', 'Revisar actualización de estados')
    <x-success />

    <div class="card glassmorphism-card mb-2">
        <div class="card-body py-3 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-2 mb-3 border-bottom border-light">
                <div>
                    <h5 class="fw-bold mb-1">REVISAR ACTUALIZACIÓN DE ESTADOS</h5>
                    <small class="text-muted text-break">{{ $archivoNombre }} · {{ $analisis['total'] }} cédulas analizadas</small>
                </div>
                <a href="{{ route('maestras.comaeter.importar.index') }}" class="g-pill g-pill-neutral">
                    <i class="feather-arrow-left me-1"></i><span>Volver</span>
                </a>
            </div>

            <div class="alert alert-info py-2 small" role="status">
                <strong>Vista previa:</strong> todavía no se ha modificado ningún estado.
                Revisa el resumen y confirma para actualizar únicamente <code>MaeTerceros.cod_est</code>.
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6 col-lg">
                    <div class="p-3 border rounded bg-light h-100">
                        <div class="small text-muted">Cédulas en Excel</div>
                        <div class="fs-4 fw-bold">{{ $analisis['total'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-lg">
                    <div class="p-3 border rounded bg-light h-100">
                        <div class="small text-muted">Coinciden con cod_ter</div>
                        <div class="fs-4 fw-bold">{{ $analisis['coinciden'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-lg">
                    <div class="p-3 border rounded bg-light h-100">
                        <div class="small text-muted">Quedarán activos (cod_est = 5)</div>
                        <div class="fs-4 fw-bold">{{ $analisis['activos'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-lg">
                    <div class="p-3 border rounded bg-light h-100">
                        <div class="small text-muted">Quedarán inactivos (cod_est = 1)</div>
                        <div class="fs-4 fw-bold">{{ $analisis['inactivos'] }}</div>
                    </div>
                </div>
                <div class="col-12 col-lg">
                    <div class="p-3 border rounded bg-light h-100">
                        <div class="small text-muted">Sin coincidencia</div>
                        <div class="fs-4 fw-bold">{{ $analisis['no_encontrados'] }}</div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                <strong class="small">Detalle de cambios previstos</strong>
                <span class="small text-muted">
                    Mostrando {{ min(count($analisis['registros']), 50) }} de {{ count($analisis['registros']) }} filas
                </span>
            </div>

            <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                <table class="table table-hover table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fila</th>
                            <th>Cédula</th>
                            <th>cod_est actual</th>
                            <th>Nuevo estado</th>
                            <th>Resultado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (array_slice($analisis['registros'], 0, 50) as $registro)
                            <tr>
                                <td>{{ $registro['fila'] }}</td>
                                <td class="fw-semibold">{{ $registro['cedula'] }}</td>
                                <td>{{ $registro['coincide'] ? ($registro['cod_est_actual'] ?? '—') : '—' }}</td>
                                <td>
                                    {{ $registro['estado'] === 5 ? 'Activo' : 'Inactivo' }}
                                    ({{ $registro['estado'] }})
                                </td>
                                <td>
                                    @if ($registro['coincide'])
                                        <span class="badge text-bg-success">Se actualizará</span>
                                    @else
                                        <span class="badge text-bg-secondary">No encontrada</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mt-3 pt-2 border-top border-light">
                <form action="{{ route('maestras.comaeter.importar.cancelar-estados') }}" method="POST">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button type="submit" class="g-pill g-pill-neutral">
                        <i class="feather-x me-1"></i><span>Cancelar</span>
                    </button>
                </form>

                <form action="{{ route('maestras.comaeter.importar.confirmar-estados') }}"
                      method="POST"
                      onsubmit="return confirm('¿Confirmas actualizar cod_est con los cambios mostrados?')">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button type="submit"
                            class="g-pill g-pill-green"
                            {{ $analisis['coinciden'] === 0 ? 'disabled' : '' }}>
                        <i class="feather-check me-1"></i><span>Confirmar y actualizar estados</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-base-layout>
