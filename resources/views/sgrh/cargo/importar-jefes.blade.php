<x-base-layout>

    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Jefes inmediatos por cargo</h2>
            <p class="text-muted mb-0">Define quién aprueba las vacaciones y permisos de cada cargo. Primero verás una vista previa; nada se graba hasta que confirmes.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="{{ route('sgrh.cargo.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Cargos</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-7">
                    <h6 class="fw-bold mb-3">1. Descarga la plantilla, complétala y súbela</h6>
                    <a href="{{ route('sgrh.cargo.importar-jefes.plantilla') }}" class="btn btn-outline-success mb-3" data-no-loading>
                        <i class="bi bi-file-earmark-excel"></i> Descargar plantilla con los cargos actuales
                    </a>
                    <form method="POST" action="{{ route('sgrh.cargo.importar-jefes.analizar') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-start">
                        @csrf
                        <div class="flex-grow-1">
                            <input type="file" name="archivo" accept=".xlsx" required class="form-control @error('archivo') is-invalid @enderror">
                            @error('archivo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-search"></i> Revisar archivo</button>
                    </form>
                </div>
                <div class="col-lg-5">
                    <div class="small text-muted border-start ps-3">
                        <div class="fw-semibold text-dark mb-1">Cómo funciona</div>
                        <ul class="mb-0 ps-3">
                            <li>La plantilla trae cada cargo activo con quién lo ocupa y su jefe actual.</li>
                            <li>En <strong>jefe_inmediato</strong> elige el <strong>cargo</strong> del jefe (no la persona). Vacío = sin jefe: aprueba RRHH.</li>
                            <li><strong>director</strong> es opcional: puede aprobar a todo el equipo que cuelga de él.</li>
                            <li>Los cargos que no vengan en el archivo no se tocan.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($resultado)
        @php $cambian = collect($resultado['filas'])->where('accion', 'actualizar'); @endphp
        <div class="card mb-4">
            <div class="card-body">
                <h6 class="fw-bold mb-3">2. Revisa y confirma <span class="text-muted fw-normal small">· {{ $archivo }}</span></h6>
                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-3"><div class="border rounded p-3"><div class="text-muted small">Cargos que cambian</div><div class="fs-3 fw-bold text-primary">{{ $resultado['cambios'] }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="border rounded p-3"><div class="text-muted small">Sin cambios</div><div class="fs-3 fw-bold text-secondary">{{ $resultado['iguales'] }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="border rounded p-3"><div class="text-muted small">Cargos con personas sin jefe</div><div class="fs-3 fw-bold {{ count($resultado['sin_jefe']) ? 'text-danger' : 'text-success' }}">{{ count($resultado['sin_jefe']) }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="border rounded p-3"><div class="text-muted small">Avisos</div><div class="fs-3 fw-bold text-warning">{{ count($resultado['avisos']) }}</div></div></div>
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

                @if ($resultado['sin_jefe'])
                    <div class="alert alert-light border small">
                        <div class="fw-semibold mb-1">Después de grabar, estos cargos con personas seguirán sin jefe (sus solicitudes las aprueba RRHH):</div>
                        {{ implode(' · ', $resultado['sin_jefe']) }}
                    </div>
                @endif

                @if ($resultado['cambios'] > 0)
                    <form method="POST" action="{{ route('sgrh.cargo.importar-jefes.confirmar') }}"
                          onsubmit="return confirm('¿Actualizar el jefe de {{ $resultado['cambios'] }} cargos?')">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Confirmar cambios</button>
                        <a href="{{ route('sgrh.cargo.importar-jefes') }}" class="btn btn-light ms-2">Cancelar</a>
                    </form>
                @else
                    <div class="alert alert-light border mb-0">No hay nada que grabar: los jefes del archivo ya son los que están registrados.</div>
                @endif
            </div>
        </div>

        @if ($cambian->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header bg-white"><h6 class="mb-0">Cargos que cambian ({{ $cambian->count() }})</h6></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th class="ps-3">Cargo</th><th>Ocupantes</th><th>Jefe inmediato</th><th>Director</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($cambian as $r)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $r['cargo'] }}<div class="small text-muted fw-normal">{{ $r['area'] ?? 'Sin área' }} · fila {{ $r['fila'] }}</div></td>
                                    <td class="small">{{ $r['ocupantes'] ? implode(', ', $r['ocupantes']) : '—' }}</td>
                                    <td class="small">
                                        @if ($r['jefe_antes'] !== $r['jefe_despues'])
                                            <span class="text-muted text-decoration-line-through">{{ $r['jefe_antes'] ?? 'sin jefe' }}</span><br>
                                        @endif
                                        <span class="{{ $r['jefe_despues'] ? '' : 'text-danger' }}">{{ $r['jefe_despues'] ?? 'sin jefe' }}</span>
                                    </td>
                                    <td class="small">
                                        @if ($r['dir_antes'] !== $r['dir_despues'])
                                            <span class="text-muted text-decoration-line-through">{{ $r['dir_antes'] ?? '—' }}</span><br>
                                        @endif
                                        {{ $r['dir_despues'] ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

</x-base-layout>
