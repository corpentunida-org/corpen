<x-base-layout>

    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Importar contratos</h2>
            <p class="text-muted mb-0">Registra contratos desde la plantilla de Excel. Primero verás una vista previa; nada se graba hasta que confirmes.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="{{ route('sgrh.contrato.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Contratos</a>
        </div>
    </div>

    {{-- Paso 1: subir el archivo --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-7">
                    <h6 class="fw-bold mb-3">1. Sube la plantilla</h6>
                    <form method="POST" action="{{ route('sgrh.contrato.importar.analizar') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-start">
                        @csrf
                        <div class="flex-grow-1">
                            <input type="file" name="archivo" accept=".xlsx" required
                                   class="form-control @error('archivo') is-invalid @enderror">
                            @error('archivo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-search"></i> Revisar archivo</button>
                        <div class="form-check w-100 mt-1">
                            <input class="form-check-input" type="checkbox" name="crear_cargos" value="1" id="crearCargos"
                                   checked>
                            <label class="form-check-label small" for="crearCargos">
                                Crear en el catálogo los cargos que no existan (el área se toma de la columna «area» o se deduce del nombre del cargo)
                            </label>
                        </div>
                    </form>
                    <a href="{{ route('sgrh.contrato.importar.plantilla') }}" class="d-inline-block mt-3" data-no-loading>
                        <i class="bi bi-file-earmark-excel"></i> Descargar plantilla vacía
                    </a>
                    <span class="small text-muted ms-1">(trae listas desplegables con los tipos de contrato y cargos vigentes)</span>
                </div>
                <div class="col-lg-5">
                    <div class="small text-muted border-start ps-3">
                        <div class="fw-semibold text-dark mb-1">Cómo funciona</div>
                        <ul class="mb-0 ps-3">
                            <li><strong>Crea</strong> los contratos nuevos. Si un contrato ya existe y cambió, verás el antes → después y podrás elegir si se <strong>actualiza</strong> (queda en su historial).</li>
                            <li>El colaborador debe existir en SGRH (impórtalo antes en Colaboradores).</li>
                            <li>Un colaborador solo puede tener un contrato <strong>Activo</strong>.</li>
                            <li>Con un contrato Activo, el colaborador pasa a <strong>activo</strong> y su usuario queda habilitado.</li>
                            <li>Las filas con errores se omiten; las demás se graban juntas.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Paso 2: vista previa y confirmación --}}
    @if ($resultado)
        @php
            $validas = collect($resultado['filas'])->filter(fn ($r) => !$r['errores'] && $r['accion'] === 'crear');
            $cambian = collect($resultado['filas'])->filter(fn ($r) => !$r['errores'] && $r['accion'] === 'actualizar');
            $omitidas = collect($resultado['filas'])->filter(fn ($r) => $r['errores']);
            $conAvisos = $validas->merge($cambian)->filter(fn ($r) => $r['avisos']);
            $pesos = fn ($v) => $v === null ? '—' : '$ ' . number_format($v, 0, ',', '.');
            $f = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
        @endphp

        <div class="card mb-4">
            <div class="card-body">
                <h6 class="fw-bold mb-3">2. Revisa y confirma <span class="text-muted fw-normal small">· {{ $archivo }}</span></h6>
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3 mb-3">
                    <div class="col"><div class="border rounded p-3 h-100"><div class="text-muted small">Contratos a crear</div><div class="fs-3 fw-bold text-success">{{ $resultado['nuevos'] }}</div></div></div>
                    <div class="col"><div class="border rounded p-3 h-100"><div class="text-muted small">Ya existen y cambian</div><div class="fs-3 fw-bold text-info">{{ $resultado['actualizar'] }}</div></div></div>
                    <div class="col"><div class="border rounded p-3 h-100"><div class="text-muted small">Ya existen sin cambios</div><div class="fs-3 fw-bold text-secondary">{{ $resultado['iguales'] }}</div></div></div>
                    <div class="col"><div class="border rounded p-3 h-100"><div class="text-muted small">Filas omitidas</div><div class="fs-3 fw-bold text-danger">{{ $resultado['omitidas'] }}</div></div></div>
                    <div class="col"><div class="border rounded p-3 h-100"><div class="text-muted small">Colaboradores que se activan</div><div class="fs-3 fw-bold text-primary">{{ count($resultado['activan']) }}</div></div></div>
                    <div class="col"><div class="border rounded p-3 h-100"><div class="text-muted small">Avisos</div><div class="fs-3 fw-bold text-warning">{{ $resultado['avisos'] }}</div></div></div>
                </div>

                @if ($cambian->isNotEmpty())
                    <div class="border border-info rounded mb-3">
                        <div class="px-3 py-2 bg-info-subtle small fw-semibold">
                            <i class="bi bi-arrow-repeat"></i> Contratos que ya existen y traen cambios ({{ $cambian->count() }}) — al confirmar se te pregunta si los actualizas
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 small">
                                <thead class="table-light"><tr><th class="ps-3">Colaborador</th><th>Campo</th><th>Hoy</th><th></th><th>Excel</th></tr></thead>
                                <tbody>
                                    @foreach ($cambian as $r)
                                        @foreach ($r['cambios'] as $i => $c)
                                            <tr>
                                                @if ($i === 0)
                                                    <td class="ps-3 fw-semibold" rowspan="{{ count($r['cambios']) }}">
                                                        {{ $r['nombre'] ?: $r['cod_ter'] }}
                                                        <div class="text-muted fw-normal">fila {{ $r['fila'] }} · contrato #{{ $r['existente_id'] }}</div>
                                                    </td>
                                                @endif
                                                <td>{{ $c['campo'] }}</td>
                                                <td class="text-danger">{{ $c['antes'] }}</td>
                                                <td class="text-muted">→</td>
                                                <td class="text-success fw-semibold">{{ $c['despues'] }}</td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if ($resultado['desbloquean'] > 0)
                    <div class="alert alert-info small">
                        <i class="bi bi-unlock"></i> Al activarse, <strong>{{ $resultado['desbloquean'] }}</strong> cuenta(s) de usuario que hoy están bloqueadas quedarán habilitadas para iniciar sesión.
                    </div>
                @endif

                @if ($resultado['cargos_nuevos'])
                    <div class="alert alert-primary small">
                        <div class="fw-semibold mb-1"><i class="bi bi-plus-square"></i> Cargos nuevos que se crearán en el catálogo ({{ count($resultado['cargos_nuevos']) }}) — revisa el área de cada uno</div>
                        <div class="table-responsive">
                            <table class="table table-sm table-borderless mb-0 small">
                                <thead><tr><th>Cargo</th><th>Área</th><th>Filas</th></tr></thead>
                                <tbody>
                                    @foreach ($resultado['cargos_nuevos'] as $c)
                                        <tr>
                                            <td>{{ $c['nombre'] }}
                                                @if ($c['solo_actualizacion'])<span class="badge bg-info-subtle text-info ms-1">solo si actualizas</span>@endif
                                            </td>
                                            <td>{{ $c['area'] }}</td><td>{{ implode(', ', $c['filas']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-1">Si un área no es la correcta, agrega la columna <strong>area</strong> en el Excel para esa fila y vuelve a subirlo.</div>
                    </div>
                @endif

                @if ($omitidas->isNotEmpty())
                    <div class="alert alert-danger small">
                        <div class="fw-semibold mb-1"><i class="bi bi-x-octagon"></i> Filas que NO se importan (corrígelas en el Excel y vuelve a subirlo)</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($omitidas as $r)
                                <li>Fila {{ $r['fila'] }} · {{ $r['nombre'] ?: $r['cod_ter'] }}: {{ implode('; ', $r['errores']) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($conAvisos->isNotEmpty())
                    <div class="alert alert-warning small">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Avisos (se importan así)</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($conAvisos as $r)
                                <li>Fila {{ $r['fila'] }} · {{ $r['nombre'] ?: $r['cod_ter'] }}: {{ implode('; ', $r['avisos']) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($resultado['nuevos'] > 0 || $resultado['actualizar'] > 0)
                    <form method="POST" action="{{ route('sgrh.contrato.importar.confirmar') }}" id="formConfirmarContratos">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        @if ($resultado['actualizar'] > 0 && !auth()->user()->can('sgrh.contrato.update'))
                            <div class="alert alert-light border small mb-3">Hay {{ $resultado['actualizar'] }} contrato(s) existentes con cambios, pero no tienes permiso para editar contratos: solo se crearán los nuevos.</div>
                        @elseif ($resultado['actualizar'] > 0)
                            <div class="border rounded p-3 mb-3 bg-light">
                                <div class="fw-semibold small mb-2">Hay {{ $resultado['actualizar'] }} contrato(s) que ya existen con datos distintos. ¿Deseas actualizarlos?</div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="actualizar" value="0" id="actNo" checked>
                                    <label class="form-check-label small" for="actNo">No, dejarlos como están (solo crear los nuevos)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="actualizar" value="1" id="actSi">
                                    <label class="form-check-label small" for="actSi">Sí, actualizarlos con los datos del Excel (cada cambio queda en el historial del contrato)</label>
                                </div>
                            </div>
                        @endif
                        <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Confirmar importación</button>
                        <a href="{{ route('sgrh.contrato.importar') }}" class="btn btn-light ms-2">Cancelar</a>
                    </form>
                    <script>
                        document.getElementById('formConfirmarContratos').addEventListener('submit', function (e) {
                            const act = this.querySelector('input[name="actualizar"]:checked');
                            const n = {{ $resultado['nuevos'] }}, m = (act && act.value === '1') ? {{ $resultado['actualizar'] }} : 0;
                            let msg = '¿Crear ' + n + ' contrato(s)' + (m ? ' y actualizar ' + m : '') + '?';
                            @if ($resultado['omitidas']) msg += ' Las {{ $resultado['omitidas'] }} filas con errores no se importan.'; @endif
                            if (!confirm(msg)) { e.preventDefault(); }
                        });
                    </script>
                @else
                    <div class="alert alert-light border mb-0">No hay contratos para crear ni cambios para aplicar con este archivo{{ $resultado['iguales'] ? ' (los ' . $resultado['iguales'] . ' contratos ya están iguales en el sistema)' : '' }}.</div>
                @endif
            </div>
        </div>

        @if ($validas->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header bg-white"><h6 class="mb-0">Contratos que se crean ({{ $validas->count() }})</h6></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Colaborador</th><th>Tipo</th><th>Cargo · área</th><th>Inicio</th><th>Vencimiento</th>
                                <th class="text-end">Salario</th><th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($validas as $r)
                                <tr>
                                    <td class="ps-3 fw-semibold">
                                        {{ $r['nombre'] ?: $r['cod_ter'] }}
                                        <div class="small text-muted fw-normal">{{ $r['cod_ter'] }} · fila {{ $r['fila'] }}</div>
                                    </td>
                                    <td class="small">{{ $r['resumen']['tipo'] }}</td>
                                    <td class="small">{{ $r['resumen']['cargo'] }}</td>
                                    <td class="small">{{ $f($r['datos']['fecha_inicio']) }}</td>
                                    <td class="small">{{ $f($r['datos']['fecha_vencimiento']) }}</td>
                                    <td class="small text-end">{{ $pesos($r['datos']['salario_contrato']) }}</td>
                                    <td class="small">
                                        <span class="badge {{ $r['datos']['estado'] === 'Activo' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $r['datos']['estado'] }}</span>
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
