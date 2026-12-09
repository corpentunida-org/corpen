<x-base-layout>

    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Importar colaboradores</h2>
            <p class="text-muted mb-0">Carga o actualiza colaboradores desde la plantilla de Excel. Primero verás una vista previa; nada se graba hasta que confirmes.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="{{ route('sgrh.empleado.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Colaboradores</a>
        </div>
    </div>

    {{-- Paso 1: subir el archivo --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-7">
                    <h6 class="fw-bold mb-3">1. Sube la plantilla</h6>
                    <form method="POST" action="{{ route('sgrh.empleado.importar.analizar') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-start">
                        @csrf
                        <div class="flex-grow-1">
                            <input type="file" name="archivo" accept=".xlsx" required
                                   class="form-control @error('archivo') is-invalid @enderror">
                            @error('archivo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-search"></i> Revisar archivo</button>
                    </form>
                    <a href="{{ route('sgrh.empleado.importar.plantilla') }}" class="d-inline-block mt-3" data-no-loading>
                        <i class="bi bi-file-earmark-excel"></i> Descargar plantilla vacía
                    </a>
                </div>
                <div class="col-lg-5">
                    <div class="small text-muted border-start ps-3">
                        <div class="fw-semibold text-dark mb-1">Cómo funciona</div>
                        <ul class="mb-0 ps-3">
                            <li>Una fila por colaborador; <strong>cod_ter</strong> es la cédula y debe existir en la Maestra de Terceros.</li>
                            <li>Los nuevos quedan <strong>inactivos</strong> hasta registrarles contrato.</li>
                            <li>Si el colaborador ya existe, la plantilla <strong>reemplaza</strong> sus datos (una celda vacía borra el dato).</li>
                            <li>No cambia el estado, la fecha de retiro ni la foto.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Paso 2: vista previa y confirmación --}}
    @if ($resultado)
        @php
            $nombres = [
                'telefono_corporativo' => 'Teléfono', 'celular_corporativo' => 'Celular', 'ext_corporativo' => 'Extensión',
                'correo_corporativo' => 'Correo corporativo', 'gmail_corporativo' => 'Gmail', 'eps' => 'EPS', 'arl' => 'ARL',
                'fondo_pension' => 'Fondo de pensión', 'fondo_pension_2' => 'Fondo de pensión 2', 'tipo_sangre' => 'Tipo de sangre',
                'contacto_emergencia_nombre' => 'Contacto de emergencia', 'contacto_emergencia_telefono' => 'Teléfono de emergencia',
                'observaciones' => 'Observaciones',
            ];
            $nuevos = collect($resultado['filas'])->where('accion', 'nuevo');
            $actualizar = collect($resultado['filas'])->where('accion', 'actualizar');
        @endphp

        <div class="card mb-4">
            <div class="card-body">
                <h6 class="fw-bold mb-3">2. Revisa y confirma <span class="text-muted fw-normal small">· {{ $archivo }}</span></h6>
                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-3"><div class="border rounded p-3"><div class="text-muted small">Nuevos</div><div class="fs-3 fw-bold text-success">{{ $resultado['nuevos'] }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="border rounded p-3"><div class="text-muted small">Se actualizan</div><div class="fs-3 fw-bold text-primary">{{ $resultado['actualizados'] }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="border rounded p-3"><div class="text-muted small">Sin cambios</div><div class="fs-3 fw-bold text-secondary">{{ $resultado['iguales'] }}</div></div></div>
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

                @if ($resultado['nuevos'] + $resultado['actualizados'] > 0)
                    <form method="POST" action="{{ route('sgrh.empleado.importar.confirmar') }}"
                          onsubmit="return confirm('¿Grabar {{ $resultado['nuevos'] }} colaboradores nuevos y actualizar {{ $resultado['actualizados'] }}?')">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Confirmar importación</button>
                        <a href="{{ route('sgrh.empleado.importar') }}" class="btn btn-light ms-2">Cancelar</a>
                    </form>
                @else
                    <div class="alert alert-light border mb-0">No hay nada que grabar: todos los colaboradores del archivo ya están al día.</div>
                @endif
            </div>
        </div>

        @if ($actualizar->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header bg-white"><h6 class="mb-0">Colaboradores que se actualizan ({{ $actualizar->count() }})</h6></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th class="ps-3">Colaborador</th><th>Dato</th><th>Ahora</th><th>Queda</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($actualizar as $p)
                                @foreach ($p['cambios'] as $campo => $c)
                                    <tr>
                                        @if ($loop->first)
                                            <td class="ps-3 fw-semibold" rowspan="{{ count($p['cambios']) }}">
                                                {{ $p['nombre'] ?: $p['cod_ter'] }}
                                                <div class="small text-muted fw-normal">{{ $p['cod_ter'] }} · fila {{ $p['fila'] }}</div>
                                            </td>
                                        @endif
                                        <td class="small">{{ $nombres[$campo] ?? $campo }}</td>
                                        <td class="small text-muted">{{ $c['antes'] ?? '—' }}</td>
                                        <td class="small {{ $c['despues'] === null ? 'text-danger' : '' }}">{{ $c['despues'] ?? '(se borra)' }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($nuevos->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header bg-white"><h6 class="mb-0">Colaboradores nuevos ({{ $nuevos->count() }})</h6></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th class="ps-3">Colaborador</th><th>Correo corporativo</th><th>EPS</th><th>ARL</th><th>Fondo de pensión</th><th>Sangre</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($nuevos as $p)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $p['nombre'] ?: $p['cod_ter'] }}<div class="small text-muted fw-normal">{{ $p['cod_ter'] }}</div></td>
                                    <td class="small">{{ $p['datos']['correo_corporativo'] ?? '—' }}</td>
                                    <td class="small">{{ $p['datos']['eps'] ?? '—' }}</td>
                                    <td class="small">{{ $p['datos']['arl'] ?? '—' }}</td>
                                    <td class="small">{{ $p['datos']['fondo_pension'] ?? '—' }}</td>
                                    <td class="small">{{ $p['datos']['tipo_sangre'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

</x-base-layout>
