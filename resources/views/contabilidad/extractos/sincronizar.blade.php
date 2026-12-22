{{-- View: resources/views/contabilidad/extractos/sincronizar.blade.php --}}
<x-base-layout>
    @include('partials.contabilidad-recaudo-sidebar')

    <div class="sm-shell flex-grow-1 d-flex flex-column py-3 px-3 px-lg-4" id="smRoot">

        @if(!isset($registrosPrevia))
            {{-- ======================================================== --}}
            {{-- PASO 1: VISTA PRINCIPAL (EXPORTAR / IMPORTAR)            --}}
            {{-- ======================================================== --}}

            <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <a href="{{ route('contabilidad.extractos.index') }}"
                       class="sm-icon-btn"
                       aria-label="Volver a extractos"
                       data-bs-toggle="tooltip"
                       title="Volver a extractos">
                        <i class="fas fa-arrow-left"></i>
                    </a>

                    <span class="sm-brand-icon" aria-hidden="true">
                        <i class="fas fa-database"></i>
                    </span>

                    <div class="d-flex align-items-center gap-2 flex-wrap min-w-0">
                        <h1 class="sm-title m-0 text-truncate">Sincronización Maestra</h1>
                        <span class="sm-tag-lav d-none d-sm-inline-flex">Super Admin</span>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('contabilidad.sincronizar.descargar') }}"
                       data-no-loading
                       class="sm-btn-sky">
                        <i class="fas fa-download me-1"></i>Descargar backup
                    </a>
                    <a href="{{ route('contabilidad.extractos.index') }}" class="sm-btn-ghost">
                        <i class="fas fa-chevron-left me-1" style="font-size: 9px;"></i>Extractos
                    </a>
                </div>
            </header>

            @if(session('success'))
                <div class="sm-alert is-mint mb-3" role="status">
                    <i class="fas fa-check-circle flex-shrink-0 mt-1" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <div class="sm-alert-title">Sincronización completada</div>
                        <div class="sm-alert-text">{{ session('success') }}</div>
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="sm-alert is-rose mb-3" role="alert">
                    <i class="fas fa-exclamation-circle flex-shrink-0 mt-1" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <div class="sm-alert-title">No se pudo leer el archivo</div>
                        <div class="sm-alert-text">{{ $errors->first() }}</div>
                    </div>
                </div>
            @endif

            <div class="row g-3 align-items-start">
                {{-- Columna izquierda: Exportar + Importar --}}
                <div class="col-xl-7">
                    <section class="sm-pane position-relative">
                        <div class="sm-progress-line" id="smProgressLine1" aria-hidden="true"></div>

                        <div class="sm-pane-head">
                            <div class="d-flex align-items-center gap-2">
                                <span class="sm-pane-title">Operaciones Excel (AWS)</span>
                                <span class="sm-tag-sky">Bidireccional</span>
                            </div>
                            <span class="sm-pane-meta">.xlsx / .xls</span>
                        </div>

                        <div class="p-3 p-md-4">
                            {{-- 1. Exportar backup --}}
                            <div class="sm-export-box d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                                <div class="d-flex align-items-start gap-2 min-w-0">
                                    <span class="sm-step-pill is-sky">
                                        <span class="sm-step-num">1</span>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="sm-step-title">Exportar copia de seguridad</div>
                                        <p class="sm-step-desc m-0">
                                            Descarga la tabla completa desde AWS antes de realizar ediciones o cargas masivas.
                                        </p>
                                    </div>
                                </div>

                                <a href="{{ route('contabilidad.sincronizar.descargar') }}"
                                   data-no-loading
                                   class="sm-btn-mint flex-shrink-0">
                                    <i class="fas fa-download me-1"></i>Descargar backup
                                </a>
                            </div>

                            <hr class="sm-divider my-3">

                            {{-- 2. Restaurar / Importar desde Excel --}}
                            <form id="sync-form-1"
                                  action="{{ route('contabilidad.sincronizar.subir') }}"
                                  method="POST"
                                  enctype="multipart/form-data">
                                @csrf

                                <div class="d-flex align-items-start gap-2 mb-2">
                                    <span class="sm-step-pill is-sky" id="stepPillUpload">
                                        <span class="sm-step-num">2</span>
                                        <i class="fas fa-check sm-step-chk"></i>
                                    </span>
                                    <div>
                                        <div class="sm-step-title">Restaurar o importar desde Excel</div>
                                        <p class="sm-step-desc m-0">
                                            Sube un archivo validado para revisar cambios y detectar conflictos de hash antes de escribir en AWS.
                                        </p>
                                    </div>
                                </div>

                                <div class="sm-step-body">
                                    <div id="drop-zone-sync" class="sm-dropzone">
                                        <input type="file"
                                               id="archivo_excel"
                                               name="archivo_excel"
                                               class="sm-file-input"
                                               accept=".xlsx, .xls"
                                               aria-label="Seleccionar archivo Excel para sincronización"
                                               required>

                                        <div id="sync-upload-prompt" class="sm-upload-prompt">
                                            <span class="sm-upload-circle">
                                                <i class="fas fa-file-excel"></i>
                                            </span>
                                            <div class="sm-upload-title">Haz clic para buscar o arrastra el archivo Excel</div>
                                            <div class="sm-upload-sub">Formatos soportados: <strong>.XLSX</strong> y <strong>.XLS</strong></div>
                                        </div>

                                        <div id="sync-file-preview" class="sm-file-preview d-none">
                                            <div class="d-flex align-items-center gap-3">
                                                <span class="sm-file-badge">
                                                    <i class="fas fa-file-excel"></i>
                                                </span>
                                                <div class="flex-grow-1 min-w-0">
                                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                                        <span id="sync-preview-name" class="sm-file-name text-truncate">backup.xlsx</span>
                                                        <span id="sync-preview-ext" class="sm-tag-mint text-uppercase">XLSX</span>
                                                    </div>
                                                    <div class="sm-micro sm-num mt-1" id="sync-preview-size">0 KB</div>
                                                </div>
                                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                    <button type="button" id="btn-change-sync" class="sm-btn-ghost sm-btn-xs">Cambiar</button>
                                                    <button type="button"
                                                            id="btn-remove-sync"
                                                            class="sm-icon-btn sm-icon-btn-xs sm-btn-remove"
                                                            aria-label="Quitar archivo"
                                                            title="Quitar archivo">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="sync-file-error" class="sm-alert is-rose d-none mt-2 py-2 px-3" role="alert">
                                        <i class="fas fa-exclamation-circle flex-shrink-0" aria-hidden="true"></i>
                                        <span class="sm-alert-text" id="sync-file-error-text"></span>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 sm-actions-bar">
                                        <span id="sync-submit-hint" class="sm-micro">
                                            Selecciona un archivo .xlsx o .xls para analizar.
                                        </span>
                                        <button type="submit" id="btn-submit-sync-1" class="sm-btn-sky-solid" disabled>
                                            <i class="fas fa-search me-1"></i>Leer archivo y validar
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>

                {{-- Columna derecha: Guía y precauciones --}}
                <div class="col-xl-5">
                    <div class="sm-sticky d-flex flex-column gap-3">
                        <section class="sm-pane">
                            <div class="sm-pane-head">
                                <span class="sm-pane-title">Flujo de sincronización</span>
                                <span class="sm-tag-slate">Upsert seguro</span>
                            </div>

                            <div class="p-3">
                                <div class="sm-flow mb-3">
                                    <div class="sm-flow-node is-current">
                                        <span class="sm-flow-dot">1</span>
                                        <span>Subir Excel</span>
                                    </div>
                                    <span class="sm-flow-line"></span>
                                    <div class="sm-flow-node">
                                        <span class="sm-flow-dot">2</span>
                                        <span>Validar hashes</span>
                                    </div>
                                    <span class="sm-flow-line"></span>
                                    <div class="sm-flow-node">
                                        <span class="sm-flow-dot">3</span>
                                        <span>Upsert AWS</span>
                                    </div>
                                </div>

                                <ul class="sm-guide-list m-0 p-0">
                                    <li>
                                        <strong>Sin escritura inmediata:</strong> primero verás una tabla editable paginada para corregir fechas, cédulas o montos antes de confirmar.
                                    </li>
                                    <li>
                                        <strong>Detección de duplicados:</strong> cada fila recalcula su hash único en tiempo real y consulta la base de datos antes de subir.
                                    </li>
                                    <li>
                                        <strong>Modo Upsert:</strong> inserta movimientos nuevos y actualiza los existentes que coincidan en la base de datos.
                                    </li>
                                </ul>
                            </div>
                        </section>

                        <div class="sm-warn-card">
                            <i class="fas fa-shield-alt flex-shrink-0 mt-1" aria-hidden="true"></i>
                            <div>
                                <div class="sm-warn-title">Recomendación de respaldo</div>
                                <div class="sm-warn-sub">
                                    Descarga siempre el backup actual de AWS antes de confirmar cambios masivos y no cierres la ventana mientras se ejecuta el proceso.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const root = document.getElementById('smRoot');
                    const form1 = document.getElementById('sync-form-1');
                    const fileInput = document.getElementById('archivo_excel');
                    const dropZone = document.getElementById('drop-zone-sync');
                    const uploadPrompt = document.getElementById('sync-upload-prompt');
                    const filePreview = document.getElementById('sync-file-preview');
                    const previewName = document.getElementById('sync-preview-name');
                    const previewExt = document.getElementById('sync-preview-ext');
                    const previewSize = document.getElementById('sync-preview-size');
                    const btnChange = document.getElementById('btn-change-sync');
                    const btnRemove = document.getElementById('btn-remove-sync');
                    const btnSubmit = document.getElementById('btn-submit-sync-1');
                    const submitHint = document.getElementById('sync-submit-hint');
                    const stepPill = document.getElementById('stepPillUpload');
                    const progressLine = document.getElementById('smProgressLine1');
                    const errorBox = document.getElementById('sync-file-error');
                    const errorText = document.getElementById('sync-file-error-text');

                    const validExts = ['xlsx', 'xls'];
                    let dragDepth = 0;
                    let isSubmitting = false;

                    if (window.bootstrap && bootstrap.Tooltip && root) {
                        root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                            new bootstrap.Tooltip(el, {
                                container: 'body',
                                trigger: 'hover focus',
                                customClass: 'sm-tooltip'
                            });
                        });
                    }

                    function formatBytes(bytes) {
                        if (!bytes) return '0 Bytes';
                        const k = 1024;
                        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                        const i = Math.floor(Math.log(bytes) / Math.log(k));
                        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
                    }

                    function showError(msg) {
                        errorText.textContent = msg;
                        errorBox.classList.remove('d-none');
                        dropZone.classList.add('is-invalid');
                    }

                    function clearError() {
                        errorBox.classList.add('d-none');
                        errorText.textContent = '';
                        dropZone.classList.remove('is-invalid');
                    }

                    function resetFile() {
                        fileInput.value = '';
                        uploadPrompt.classList.remove('d-none');
                        filePreview.classList.add('d-none');
                        dropZone.classList.remove('has-file');
                        stepPill?.classList.remove('is-done');
                        btnSubmit.disabled = true;
                        submitHint.textContent = 'Selecciona un archivo .xlsx o .xls para analizar.';
                        submitHint.classList.remove('is-ready');
                    }

                    function handleFile(file, fromDrop) {
                        clearError();
                        if (!file) return;

                        const name = file.name || 'archivo';
                        const ext = name.includes('.') ? name.split('.').pop().toLowerCase() : '';
                        if (!validExts.includes(ext)) {
                            resetFile();
                            showError('Formato no válido. Solo se permiten archivos .xlsx o .xls.');
                            return;
                        }
                        if (file.size === 0) {
                            resetFile();
                            showError('El archivo está vacío (0 bytes).');
                            return;
                        }

                        if (fromDrop && typeof DataTransfer !== 'undefined') {
                            try {
                                const dt = new DataTransfer();
                                dt.items.add(file);
                                fileInput.files = dt.files;
                            } catch (_) {}
                        }

                        uploadPrompt.classList.add('d-none');
                        filePreview.classList.remove('d-none');
                        dropZone.classList.add('has-file');
                        stepPill?.classList.add('is-done');

                        previewName.textContent = name;
                        previewExt.textContent = ext.toUpperCase();
                        previewSize.textContent = formatBytes(file.size) + ' · Listo para validar';

                        btnSubmit.disabled = false;
                        submitHint.textContent = 'Listo para leer y validar registros.';
                        submitHint.classList.add('is-ready');
                    }

                    fileInput?.addEventListener('change', function () {
                        if (this.files && this.files.length > 0) handleFile(this.files[0], false);
                    });

                    btnChange?.addEventListener('click', (e) => {
                        e.preventDefault();
                        fileInput.click();
                    });

                    btnRemove?.addEventListener('click', (e) => {
                        e.preventDefault();
                        clearError();
                        resetFile();
                    });

                    if (dropZone) {
                        ['dragenter', 'dragover'].forEach((evt) => {
                            dropZone.addEventListener(evt, (e) => {
                                e.preventDefault();
                                e.stopPropagation();
                                if (evt === 'dragenter') dragDepth++;
                                dropZone.classList.add('dragover');
                            });
                        });
                        dropZone.addEventListener('dragleave', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            dragDepth = Math.max(0, dragDepth - 1);
                            if (dragDepth === 0) dropZone.classList.remove('dragover');
                        });
                        dropZone.addEventListener('drop', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            dragDepth = 0;
                            dropZone.classList.remove('dragover');
                            const files = e.dataTransfer?.files;
                            if (files && files.length > 0) handleFile(files[0], true);
                        });
                    }

                    form1?.addEventListener('submit', function (e) {
                        if (isSubmitting) {
                            e.preventDefault();
                            return;
                        }
                        if (!fileInput.files || fileInput.files.length === 0) {
                            e.preventDefault();
                            showError('Selecciona un archivo Excel válido antes de continuar.');
                            return;
                        }
                        isSubmitting = true;
                        progressLine?.classList.add('is-active');
                        btnSubmit.disabled = true;
                        btnSubmit.textContent = 'Analizando archivo…';
                        submitHint.textContent = 'Procesando registros. No cierres esta ventana.';
                    });
                });
            </script>

        @else
            {{-- ======================================================== --}}
            {{-- PASO 2: VALIDACIÓN, EDICIÓN Y RESOLUCIÓN DE HASHES       --}}
            {{-- ======================================================== --}}

            {{-- Overlay limpio esmerilado durante Upsert masivo (sin spinner ni bounce) --}}
            <div id="loading-overlay-2" class="sm-overlay" style="display: none;" role="status" aria-live="polite">
                <div class="sm-loader-card">
                    <span class="sm-loader-icon" aria-hidden="true">
                        <i class="fas fa-database"></i>
                    </span>
                    <h2 class="sm-loader-title m-0 mt-3">Sincronizando con AWS</h2>
                    <p id="loading-message" class="sm-loader-sub m-0 mt-1">Aplicando Upsert masivo (Insert / Update)…</p>

                    <div class="sm-loader-track mt-3" aria-hidden="true">
                        <div class="sm-loader-fill"></div>
                    </div>

                    <div class="sm-timer-box mt-3">
                        <span class="sm-meta-k d-block mb-1">Tiempo estimado</span>
                        <div class="d-flex align-items-baseline justify-content-center gap-1">
                            <span id="countdown-timer" class="sm-timer-val sm-num">0</span>
                            <span class="sm-timer-unit">seg</span>
                        </div>
                    </div>
                </div>
            </div>

            <form id="form-sincronizar-2"
                  action="{{ route('contabilidad.sincronizar.confirmar') }}"
                  method="POST"
                  class="d-flex flex-column flex-grow-1">
                @csrf
                <input type="hidden" name="registros_json" id="input_registros_json">

                {{-- 1. Cabecera superior compacta --}}
                <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <a href="{{ route('contabilidad.sincronizar.index') }}"
                           class="sm-icon-btn"
                           aria-label="Volver a cargar archivo"
                           data-bs-toggle="tooltip"
                           title="Cancelar y volver">
                            <i class="fas fa-arrow-left"></i>
                        </a>

                        <span class="sm-brand-icon" aria-hidden="true">
                            <i class="fas fa-database"></i>
                        </span>

                        <div class="d-flex align-items-center gap-2 flex-wrap min-w-0">
                            <h1 class="sm-title m-0 text-truncate">Sincronización Maestra (AWS)</h1>
                            <span class="sm-tag-sky">Modo Upsert</span>
                            <span class="sm-tag-lav d-none d-sm-inline-flex">Super Admin</span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button type="button"
                                id="btn-fix-duplicados"
                                class="sm-btn-peach"
                                title="Añade segundos secuenciales a los registros con hash duplicado">
                            <i class="fas fa-magic me-1"></i>Resolver horas duplicadas
                        </button>

                        <button type="button"
                                id="btn-toggle-duplicados"
                                class="sm-btn-rose-outline"
                                aria-pressed="false">
                            <i class="fas fa-filter me-1"></i>Solo duplicados
                        </button>

                        <a href="{{ route('contabilidad.sincronizar.index') }}" class="sm-btn-ghost">
                            Cancelar
                        </a>

                        <button type="submit" id="btn-confirm-sync" class="sm-btn-sky-solid">
                            <i class="fas fa-cloud-upload-alt me-1"></i>Confirmar sincronización
                        </button>
                    </div>
                </header>

                {{-- 2. Cinta compacta de KPIs interactivos --}}
                <section class="sm-kpi-strip mb-2" aria-label="Resumen de validación">
                    <button type="button"
                            class="sm-kpi-item js-kpi-mode is-active"
                            data-mode="all"
                            aria-pressed="true">
                        <span class="sm-kpi-label">Total registros</span>
                        <div class="sm-kpi-value-row">
                            <span class="sm-kpi-value sm-num" id="kpiTotal">{{ number_format(count($registrosPrevia), 0, ',', '.') }}</span>
                            <span class="sm-kpi-meta">Por sincronizar</span>
                        </div>
                    </button>

                    <button type="button"
                            class="sm-kpi-item js-kpi-mode"
                            data-mode="ok"
                            aria-pressed="false">
                        <span class="sm-kpi-label">Válidos (OK)</span>
                        <div class="sm-kpi-value-row">
                            <span class="sm-kpi-value is-mint sm-num" id="kpiOk">0</span>
                            <span class="sm-kpi-meta">Hash único</span>
                        </div>
                    </button>

                    <button type="button"
                            class="sm-kpi-item js-kpi-mode"
                            data-mode="duplicates"
                            aria-pressed="false">
                        <span class="sm-kpi-label">Duplicados</span>
                        <div class="sm-kpi-value-row">
                            <span class="sm-kpi-value is-rose sm-num" id="kpiDup">0</span>
                            <span class="sm-kpi-meta">Conflicto hash</span>
                        </div>
                    </button>

                    <div class="sm-kpi-item is-static">
                        <span class="sm-kpi-label">Validación BD</span>
                        <div class="sm-kpi-value-row">
                            <span class="sm-valid-pill is-mint" id="kpiValidPill">
                                <span class="sm-dot is-mint"></span>Al día
                            </span>
                            <span class="sm-kpi-meta sm-num" id="kpiFilteredMeta">100 / pág.</span>
                        </div>
                    </div>
                </section>

                {{-- 3. Alertas dinámicas compactas --}}
                <div id="js-alerta-duplicados" class="sm-alert is-rose mb-2" style="display: none;">
                    <i class="fas fa-exclamation-triangle flex-shrink-0 mt-1" aria-hidden="true"></i>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 flex-grow-1">
                        <div>
                            <div class="sm-alert-title">Conflicto de hash detectado</div>
                            <div class="sm-alert-text">
                                Hay <strong id="js-conteo-duplicados">0</strong> registro(s) con hash idéntico. Puedes diferenciarlos sumando segundos automáticamente o editar la fila.
                            </div>
                        </div>
                        <button type="button" id="btn-fix-inline" class="sm-btn-peach sm-btn-xs flex-shrink-0">
                            <i class="fas fa-magic me-1"></i>Resolver ahora
                        </button>
                    </div>
                </div>

                <div id="js-estado-validacion-hash" class="sm-alert is-sky mb-2" style="display: none;" role="status"></div>

                {{-- 4. Panel de hoja editable --}}
                <section class="sm-pane d-flex flex-column flex-grow-1 overflow-hidden position-relative">
                    <div class="sm-progress-line" id="smProgressLine2" aria-hidden="true"></div>

                    {{-- Cabecera + buscador en vivo --}}
                    <div class="sm-pane-head flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="sm-pane-title">DB_Restore_Previa</span>
                            <span class="sm-tag-mint" id="badgeViewMode">Todos</span>
                            <span class="sm-micro d-none d-md-inline">· Celdas editables con recálculo de hash en vivo</span>
                        </div>

                        <div class="sm-search-wrap" style="min-width: 240px; max-width: 340px; flex: 1 1 240px;">
                            <i class="fas fa-search sm-search-ico" aria-hidden="true"></i>
                            <input type="text"
                                   id="smSearchInput"
                                   class="sm-input sm-search-input w-100"
                                   style="height: 30px !important; min-height: 30px !important; line-height: 28px !important;"
                                   placeholder="Buscar ID, cédula, oficina o hash..."
                                   autocomplete="off">
                            <button type="button" id="smSearchClear" class="sm-search-clear d-none" aria-label="Borrar búsqueda">
                                <i class="fas fa-times"></i>
                            </button>
                            <kbd class="sm-kbd d-none d-lg-inline-flex" id="smSearchKbd">/</kbd>
                        </div>
                    </div>

                    <div class="table-responsive flex-grow-1 sm-scroll" id="resizable-container">
                        <table class="sm-table w-100" id="main-table">
                            <thead>
                                <tr>
                                    <th class="sm-sticky-col text-center" style="width: 76px;">ID</th>
                                    <th style="width: 196px;">Fecha y hora</th>
                                    <th style="width: 132px;">Cédula / ref</th>
                                    <th style="width: 126px;" class="text-end">Valor ingreso</th>
                                    <th style="width: 126px;">Oficina</th>
                                    <th style="width: 78px;" class="text-center">Cuenta</th>
                                    <th style="width: 175px;">Estado</th>
                                    <th style="width: 265px;">Hash único (AWS)</th>
                                    <th style="width: 88px;" class="text-center">Validación</th>
                                </tr>
                            </thead>
                            <tbody id="table-body"></tbody>
                        </table>
                    </div>

                    <footer class="sm-pane-foot flex-wrap gap-2">
                        <div class="sm-foot-count sm-num">
                            Total a sincronizar: <strong id="js-total">{{ count($registrosPrevia) }}</strong>
                            <span class="sm-sep mx-1">·</span>
                            Duplicados: <strong id="js-total-duplicados-footer" class="sm-txt-rose">0</strong>
                            <span class="sm-sep mx-1 d-none" id="filteredCountSep">·</span>
                            <span class="d-none" id="filteredCountWrap">Mostrando <strong id="filteredCountVal">0</strong></span>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <button type="button" id="btn-page-previous" class="sm-btn-ghost sm-btn-xs">
                                <i class="fas fa-chevron-left me-1" style="font-size: 9px;"></i>Anterior
                            </button>
                            <span class="sm-foot-count sm-num">
                                Pág. <strong id="js-page">1</strong> de <strong id="js-page-count">1</strong>
                            </span>
                            <button type="button" id="btn-page-next" class="sm-btn-ghost sm-btn-xs">
                                Siguiente<i class="fas fa-chevron-right ms-1" style="font-size: 9px;"></i>
                            </button>
                        </div>
                    </footer>
                </section>
            </form>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const root = document.getElementById('smRoot');
                    const registros = @json($registrosPrevia);
                    const hashesExistentes = new Set(@json($hashesExistentes ?? []));
                    const hashValidationUrl = @json(route('contabilidad.sincronizar.validar-hashes'));
                    const csrfToken = document.querySelector('#form-sincronizar-2 input[name="_token"]').value;
                    const pageSize = 100;

                    const tableBody = document.getElementById('table-body');
                    const btnToggleDup = document.getElementById('btn-toggle-duplicados');
                    const btnFix = document.getElementById('btn-fix-duplicados');
                    const btnFixInline = document.getElementById('btn-fix-inline');
                    const searchInput = document.getElementById('smSearchInput');
                    const searchClear = document.getElementById('smSearchClear');
                    const searchKbd = document.getElementById('smSearchKbd');
                    const progressLine = document.getElementById('smProgressLine2');
                    const badgeViewMode = document.getElementById('badgeViewMode');
                    const kpiOk = document.getElementById('kpiOk');
                    const kpiDup = document.getElementById('kpiDup');
                    const kpiValidPill = document.getElementById('kpiValidPill');
                    const filteredCountSep = document.getElementById('filteredCountSep');
                    const filteredCountWrap = document.getElementById('filteredCountWrap');
                    const filteredCountVal = document.getElementById('filteredCountVal');
                    const toastEl = document.getElementById('smToast');

                    const duplicateRowsByHash = new Map();
                    const duplicateIndexes = new Set();
                    const visibleRows = new Map();
                    const pendingHashChecks = new Set();

                    let viewMode = 'all';
                    let searchQuery = '';
                    let currentPage = 1;
                    let hashCheckTimer = null;
                    let hashCheckPromise = null;
                    let hashCheckError = false;
                    let toastTimer = null;

                    if (window.bootstrap && bootstrap.Tooltip && root) {
                        root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                            new bootstrap.Tooltip(el, {
                                container: 'body',
                                trigger: 'hover focus',
                                customClass: 'sm-tooltip'
                            });
                        });
                    }

                    const normText = (str) => String(str ?? '')
                        .toLowerCase()
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '')
                        .trim();

                    function showToast(msg, tone = 'dark') {
                        if (typeof toastr !== 'undefined' && tone === 'ok') {
                            toastr.success(msg);
                            return;
                        }
                        if (!toastEl) return;
                        toastEl.textContent = msg;
                        toastEl.className = 'sm-toast is-visible' + (tone === 'rose' ? ' is-error' : (tone === 'mint' ? ' is-ok' : ''));
                        toastEl.setAttribute('aria-hidden', 'false');
                        clearTimeout(toastTimer);
                        toastTimer = setTimeout(() => {
                            toastEl.classList.remove('is-visible');
                            toastEl.setAttribute('aria-hidden', 'true');
                        }, 2100);
                    }

                    function setValidPill(tone, label) {
                        if (!kpiValidPill) return;
                        kpiValidPill.className = `sm-valid-pill is-${tone}`;
                        kpiValidPill.innerHTML = `<span class="sm-dot is-${tone}"></span>`;
                        kpiValidPill.appendChild(document.createTextNode(label));
                    }

                    function mostrarEstadoValidacion(message, isError = false) {
                        const status = document.getElementById('js-estado-validacion-hash');
                        if (!status) return;
                        if (!message) {
                            status.style.display = 'none';
                            status.textContent = '';
                            progressLine?.classList.remove('is-active');
                            setValidPill('mint', 'Al día');
                            return;
                        }
                        status.className = `sm-alert ${isError ? 'is-rose' : 'is-sky'} mb-2`;
                        status.textContent = message;
                        status.style.display = 'flex';
                        if (isError) {
                            progressLine?.classList.remove('is-active');
                            setValidPill('rose', 'Error BD');
                        } else {
                            progressLine?.classList.add('is-active');
                            setValidPill('sky', 'Validando…');
                        }
                    }

                    function actualizarUI() {
                        const total = registros.length;
                        const totalDuplicados = duplicateIndexes.size;
                        const totalOk = Math.max(0, total - totalDuplicados);

                        const alerta = document.getElementById('js-alerta-duplicados');
                        if (totalDuplicados > 0) {
                            alerta.style.display = 'flex';
                            document.getElementById('js-conteo-duplicados').textContent = totalDuplicados;
                        } else {
                            alerta.style.display = 'none';
                        }

                        document.getElementById('js-total-duplicados-footer').textContent = totalDuplicados;
                        if (kpiOk) kpiOk.textContent = totalOk.toLocaleString('es-CO');
                        if (kpiDup) kpiDup.textContent = totalDuplicados.toLocaleString('es-CO');

                        document.querySelectorAll('.js-kpi-mode').forEach((btn) => {
                            const act = btn.dataset.mode === viewMode;
                            btn.classList.toggle('is-active', act);
                            btn.setAttribute('aria-pressed', act ? 'true' : 'false');
                        });

                        const isDupOnly = viewMode === 'duplicates';
                        btnToggleDup?.classList.toggle('is-active', isDupOnly);
                        btnToggleDup?.setAttribute('aria-pressed', isDupOnly ? 'true' : 'false');

                        if (badgeViewMode) {
                            if (viewMode === 'duplicates') {
                                badgeViewMode.className = 'sm-tag-rose';
                                badgeViewMode.textContent = 'Solo duplicados';
                            } else if (viewMode === 'ok') {
                                badgeViewMode.className = 'sm-tag-mint';
                                badgeViewMode.textContent = 'Solo válidos';
                            } else {
                                badgeViewMode.className = 'sm-tag-sky';
                                badgeViewMode.textContent = 'Todos';
                            }
                        }
                    }

                    function calcularHash(registro) {
                        const idCuenta = String(registro.id_con_cuentas_bancaria ?? '').trim();
                        const fechaInput = String(registro.fecha_movimiento ?? '').trim();
                        if (!fechaInput || !idCuenta) return null;

                        let datePart = fechaInput.replace(/[-T: ]/g, '');
                        if (datePart.length === 12) datePart += '00';
                        if (datePart.length > 14) datePart = datePart.substring(0, 14);

                        const valor = parseFloat(registro.valor_ingreso) || 0;
                        const cedula = String(registro.referencia_cedula ?? '').trim();
                        return `${idCuenta}-${datePart}-${valor}-${cedula}`;
                    }

                    function agregarHash(hash, index) {
                        const key = String(hash ?? '');
                        const current = duplicateRowsByHash.get(key);
                        if (current === undefined) {
                            duplicateRowsByHash.set(key, index);
                        } else if (current instanceof Set) {
                            current.add(index);
                        } else {
                            duplicateRowsByHash.set(key, new Set([current, index]));
                        }
                    }

                    function quitarHash(hash, index) {
                        const key = String(hash ?? '');
                        const current = duplicateRowsByHash.get(key);
                        if (current instanceof Set) {
                            current.delete(index);
                            if (current.size === 0) duplicateRowsByHash.delete(key);
                            else if (current.size === 1) duplicateRowsByHash.set(key, current.values().next().value);
                        } else if (current === index) {
                            duplicateRowsByHash.delete(key);
                        }
                    }

                    function makeBadge(isDuplicate) {
                        const span = document.createElement('span');
                        span.className = isDuplicate ? 'sm-badge-rose' : 'sm-badge-mint';
                        span.innerHTML = isDuplicate
                            ? '<i class="fas fa-times" style="font-size:8px;"></i> Error'
                            : '<i class="fas fa-check" style="font-size:8px;"></i> OK';
                        return span;
                    }

                    function actualizarFilaVisible(index) {
                        const row = visibleRows.get(index);
                        if (!row) return;

                        const isDuplicate = duplicateIndexes.has(index);
                        row.classList.toggle('is-duplicate', isDuplicate);
                        const badgeCell = row.querySelector('.container-badge');
                        if (badgeCell) badgeCell.replaceChildren(makeBadge(isDuplicate));
                    }

                    function actualizarDuplicados(hash) {
                        const key = String(hash ?? '');
                        const bucket = duplicateRowsByHash.get(key);
                        const isDuplicate = hashesExistentes.has(key) || bucket instanceof Set;
                        const indices = bucket instanceof Set ? bucket : bucket === undefined ? [] : [bucket];
                        indices.forEach((index) => {
                            if (isDuplicate) duplicateIndexes.add(index);
                            else duplicateIndexes.delete(index);
                            actualizarFilaVisible(index);
                        });
                        actualizarUI();
                    }

                    async function procesarHashesPendientes() {
                        if (hashCheckPromise) return hashCheckPromise;

                        hashCheckError = false;
                        hashCheckPromise = (async function () {
                            while (pendingHashChecks.size > 0) {
                                const hashes = Array.from(pendingHashChecks).slice(0, 500);
                                hashes.forEach((hash) => pendingHashChecks.delete(hash));
                                let data;

                                try {
                                    const response = await fetch(hashValidationUrl, {
                                        method: 'POST',
                                        headers: {
                                            'Accept': 'application/json',
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': csrfToken
                                        },
                                        body: JSON.stringify({ hashes })
                                    });
                                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                                    data = await response.json();
                                    if (!Array.isArray(data.hashes)) throw new Error('Respuesta de validación inválida.');
                                } catch (error) {
                                    hashes.forEach((hash) => pendingHashChecks.add(hash));
                                    hashCheckError = true;
                                    console.error('No se pudieron validar los hashes editados.', error);
                                    mostrarEstadoValidacion('No fue posible validar algunos hashes con la base de datos. Reintenta antes de confirmar.', true);
                                    return;
                                }

                                const existingHashes = new Set(data.hashes);
                                hashes.forEach((hash) => {
                                    if (existingHashes.has(hash)) hashesExistentes.add(hash);
                                    else hashesExistentes.delete(hash);
                                    actualizarDuplicados(hash);
                                });
                                if (viewMode !== 'all') renderizarPagina();
                            }

                            mostrarEstadoValidacion('');
                        })();

                        try {
                            await hashCheckPromise;
                        } finally {
                            hashCheckPromise = null;
                        }
                    }

                    function programarValidacionHash(hash) {
                        if (!hash || hashesExistentes.has(hash)) return;
                        pendingHashChecks.add(hash);
                        mostrarEstadoValidacion('Validando los cambios con la base de datos…');
                        clearTimeout(hashCheckTimer);
                        hashCheckTimer = setTimeout(() => procesarHashesPendientes(), 300);
                    }

                    function reconstruirIndiceHashes() {
                        duplicateRowsByHash.clear();
                        duplicateIndexes.clear();

                        registros.forEach((registro, index) => {
                            agregarHash(registro.hash_transaccion, index);
                        });

                        duplicateRowsByHash.forEach((bucket, hash) => {
                            if (hashesExistentes.has(hash) || bucket instanceof Set) {
                                const indices = bucket instanceof Set ? bucket : [bucket];
                                indices.forEach((index) => duplicateIndexes.add(index));
                            }
                        });
                    }

                    function crearCelda(clase, contenido) {
                        const cell = document.createElement('td');
                        if (clase) cell.className = clase;
                        if (contenido) cell.appendChild(contenido);
                        return cell;
                    }

                    function crearInput(tipo, valor, clase, readonly = false) {
                        const input = document.createElement('input');
                        input.type = tipo;
                        input.value = valor ?? '';
                        input.className = `sm-cell-input ${clase}`;
                        input.readOnly = readonly;
                        return input;
                    }

                    function crearFila(index) {
                        const registro = registros[index];
                        const row = document.createElement('tr');
                        row.dataset.index = index;
                        row.className = 'data-row';

                        row.appendChild(crearCelda('sm-sticky-col sm-cell-readonly', crearInput('text', registro.id_transaccion, 'field-id text-center sm-num', true)));

                        const fechaVal = String(registro.fecha_movimiento ?? '').replace(' ', 'T');
                        const fecha = crearInput('datetime-local', fechaVal, 'input-rehash field-fecha-hora sm-num');
                        fecha.step = '1';
                        row.appendChild(crearCelda('sm-cell-editable', fecha));

                        row.appendChild(crearCelda('sm-cell-editable', crearInput('text', registro.referencia_cedula, 'input-rehash field-cedula fw-semibold sm-num')));
                        row.appendChild(crearCelda('sm-cell-editable', crearInput('text', registro.valor_ingreso, 'input-rehash field-valor text-end fw-semibold sm-num sm-txt-mint')));
                        row.appendChild(crearCelda('sm-cell-editable', crearInput('text', registro.referencia_oficina, 'field-oficina')));
                        row.appendChild(crearCelda('sm-cell-editable', crearInput('text', registro.id_con_cuentas_bancaria, 'input-rehash field-cuenta text-center fw-semibold sm-num')));

                        const estado = document.createElement('select');
                        estado.className = 'sm-cell-input sm-cell-select field-estado';
                        const estadosIdentificacion = {
                            Pendiente: 'Pendiente de identificar',
                            Conciliado_Auto: 'Identificado auto',
                            Conciliado_Manual: 'Identificado manual',
                            Anulado: 'Anulado'
                        };
                        Object.entries(estadosIdentificacion).forEach(([value, label]) => {
                            const option = document.createElement('option');
                            option.value = value;
                            option.textContent = label;
                            estado.appendChild(option);
                        });
                        estado.value = Object.prototype.hasOwnProperty.call(estadosIdentificacion, registro.estado_conciliacion)
                            ? registro.estado_conciliacion
                            : 'Pendiente';
                        row.appendChild(crearCelda('sm-cell-editable', estado));

                        const hashWrap = document.createElement('div');
                        hashWrap.className = 'sm-hash-cell';
                        const hashInput = crearInput('text', registro.hash_transaccion, 'field-hash sm-mono', true);
                        hashInput.title = String(registro.hash_transaccion ?? '');
                        const copyBtn = document.createElement('button');
                        copyBtn.type = 'button';
                        copyBtn.className = 'sm-copy-hash-btn';
                        copyBtn.title = 'Copiar hash';
                        copyBtn.setAttribute('aria-label', 'Copiar hash');
                        copyBtn.innerHTML = '<i class="far fa-copy"></i>';
                        hashWrap.append(hashInput, copyBtn);
                        row.appendChild(crearCelda('sm-cell-readonly', hashWrap));

                        const isDuplicate = duplicateIndexes.has(index);
                        row.classList.toggle('is-duplicate', isDuplicate);
                        const badgeCell = crearCelda('text-center container-badge');
                        badgeCell.appendChild(makeBadge(isDuplicate));
                        row.appendChild(badgeCell);

                        return row;
                    }

                    function getFilteredIndexes() {
                        const qNorm = normText(searchQuery);
                        const useMode = viewMode !== 'all';
                        if (!useMode && !qNorm) return null;

                        const out = [];
                        for (let i = 0; i < registros.length; i++) {
                            if (viewMode === 'duplicates' && !duplicateIndexes.has(i)) continue;
                            if (viewMode === 'ok' && duplicateIndexes.has(i)) continue;
                            if (qNorm) {
                                const r = registros[i];
                                const hay = normText([
                                    r.id_transaccion,
                                    r.fecha_movimiento,
                                    r.referencia_cedula,
                                    r.valor_ingreso,
                                    r.referencia_oficina,
                                    r.id_con_cuentas_bancaria,
                                    r.estado_conciliacion,
                                    r.hash_transaccion
                                ].join(' '));
                                if (!hay.includes(qNorm)) continue;
                            }
                            out.push(i);
                        }
                        return out;
                    }

                    function renderizarPagina() {
                        const filteredIndexes = getFilteredIndexes();
                        const total = filteredIndexes ? filteredIndexes.length : registros.length;
                        const pageCount = Math.max(1, Math.ceil(total / pageSize));
                        currentPage = Math.min(currentPage, pageCount);
                        const start = (currentPage - 1) * pageSize;
                        const pageIndexes = filteredIndexes
                            ? filteredIndexes.slice(start, start + pageSize)
                            : Array.from({ length: Math.max(0, Math.min(pageSize, total - start)) }, (_, offset) => start + offset);

                        visibleRows.clear();

                        if (pageIndexes.length === 0) {
                            const emptyTr = document.createElement('tr');
                            const emptyTd = document.createElement('td');
                            emptyTd.colSpan = 9;
                            emptyTd.className = 'sm-empty';
                            emptyTd.textContent = viewMode === 'duplicates'
                                ? 'No hay conflictos de hash para mostrar.'
                                : 'No se encontraron registros con los filtros actuales.';
                            emptyTr.appendChild(emptyTd);
                            tableBody.replaceChildren(emptyTr);
                        } else {
                            const pageRows = pageIndexes.map((index) => {
                                const row = crearFila(index);
                                visibleRows.set(index, row);
                                return row;
                            });
                            tableBody.replaceChildren(...pageRows);
                        }

                        document.getElementById('js-page').textContent = currentPage;
                        document.getElementById('js-page-count').textContent = pageCount;
                        document.getElementById('btn-page-previous').disabled = currentPage === 1;
                        document.getElementById('btn-page-next').disabled = currentPage === pageCount;

                        const showFiltered = Boolean(filteredIndexes);
                        filteredCountSep?.classList.toggle('d-none', !showFiltered);
                        filteredCountWrap?.classList.toggle('d-none', !showFiltered);
                        if (filteredCountVal) filteredCountVal.textContent = total.toLocaleString('es-CO');

                        actualizarUI();
                    }

                    function guardarCambio(control) {
                        const row = control.closest('.data-row');
                        if (!row) return;

                        const index = Number(row.dataset.index);
                        const registro = registros[index];
                        const field = control.classList;
                        const oldHash = registro.hash_transaccion;

                        if (field.contains('field-fecha-hora')) registro.fecha_movimiento = control.value;
                        else if (field.contains('field-cedula')) registro.referencia_cedula = control.value;
                        else if (field.contains('field-valor')) registro.valor_ingreso = control.value;
                        else if (field.contains('field-oficina')) registro.referencia_oficina = control.value;
                        else if (field.contains('field-cuenta')) registro.id_con_cuentas_bancaria = control.value;
                        else if (field.contains('field-estado')) registro.estado_conciliacion = control.value;

                        if (!field.contains('input-rehash')) return;
                        const newHash = calcularHash(registro);
                        if (!newHash || newHash === oldHash) return;

                        quitarHash(oldHash, index);
                        agregarHash(newHash, index);
                        registro.hash_transaccion = newHash;
                        const hashInput = row.querySelector('.field-hash');
                        if (hashInput) {
                            hashInput.value = newHash;
                            hashInput.title = newHash;
                        }
                        actualizarDuplicados(oldHash);
                        actualizarDuplicados(newHash);
                        programarValidacionHash(newHash);
                    }

                    function resolverDuplicados() {
                        const duplicateIndexesAtStart = Array.from(duplicateIndexes).sort((a, b) => a - b);
                        if (duplicateIndexesAtStart.length === 0) {
                            showToast('No hay conflictos de hash que resolver.', 'mint');
                            return;
                        }

                        let secondOffset = 1;
                        let modificados = 0;
                        const hashesPorValidar = [];

                        duplicateIndexesAtStart.forEach((index) => {
                            const registro = registros[index];
                            const rawFecha = String(registro.fecha_movimiento || '').trim();
                            const parts = rawFecha.split(/[T ]/);
                            if (parts.length !== 2) return;

                            const [Y, M, D] = parts[0].split('-').map(Number);
                            const timeParts = parts[1].split(':').map(Number);
                            const h = timeParts[0] || 0;
                            const m = timeParts[1] || 0;
                            const s = timeParts[2] || 0;

                            const dObj = new Date(Y, M - 1, D, h, m, s);
                            if (Number.isNaN(dObj.getTime())) return;

                            dObj.setSeconds(dObj.getSeconds() + secondOffset);
                            secondOffset++;

                            const pad = (n) => String(n).padStart(2, '0');
                            registro.fecha_movimiento = `${dObj.getFullYear()}-${pad(dObj.getMonth() + 1)}-${pad(dObj.getDate())}T${pad(dObj.getHours())}:${pad(dObj.getMinutes())}:${pad(dObj.getSeconds())}`;
                            const nuevoHash = calcularHash(registro);
                            if (nuevoHash) {
                                registro.hash_transaccion = nuevoHash;
                                hashesPorValidar.push(nuevoHash);
                            }
                            modificados++;
                        });

                        reconstruirIndiceHashes();
                        renderizarPagina();
                        hashesPorValidar.forEach((h) => programarValidacionHash(h));

                        showToast(
                            modificados > 0
                                ? `Se ajustaron ${modificados} registro(s). Verificando hashes en BD…`
                                : 'No había fechas válidas para ajustar.',
                            modificados > 0 ? 'mint' : 'rose'
                        );
                    }

                    function setViewMode(mode) {
                        viewMode = (viewMode === mode && mode !== 'all') ? 'all' : mode;
                        currentPage = 1;
                        renderizarPagina();
                    }

                    // Controles de navegación y filtros
                    document.getElementById('btn-page-previous').addEventListener('click', () => {
                        if (currentPage > 1) {
                            currentPage--;
                            renderizarPagina();
                        }
                    });
                    document.getElementById('btn-page-next').addEventListener('click', () => {
                        currentPage++;
                        renderizarPagina();
                    });

                    btnFix?.addEventListener('click', resolverDuplicados);
                    btnFixInline?.addEventListener('click', resolverDuplicados);
                    btnToggleDup?.addEventListener('click', () => setViewMode('duplicates'));

                    document.querySelectorAll('.js-kpi-mode').forEach((btn) => {
                        btn.addEventListener('click', () => setViewMode(btn.dataset.mode || 'all'));
                    });

                    let searchTimer = null;
                    searchInput?.addEventListener('input', () => {
                        const hasText = searchInput.value.trim().length > 0;
                        searchClear?.classList.toggle('d-none', !hasText);
                        searchKbd?.classList.toggle('d-lg-none', hasText);
                        clearTimeout(searchTimer);
                        searchTimer = setTimeout(() => {
                            searchQuery = searchInput.value;
                            currentPage = 1;
                            renderizarPagina();
                        }, 160);
                    });

                    searchClear?.addEventListener('click', () => {
                        searchInput.value = '';
                        searchQuery = '';
                        searchClear.classList.add('d-none');
                        searchKbd?.classList.remove('d-lg-none');
                        currentPage = 1;
                        renderizarPagina();
                        searchInput.focus();
                    });

                    // Delegación en la tabla (edición + copiado de hash)
                    tableBody.addEventListener('input', (event) => {
                        if (event.target.matches('.sm-cell-input')) guardarCambio(event.target);
                    });
                    tableBody.addEventListener('change', (event) => {
                        if (event.target.matches('.sm-cell-input')) {
                            guardarCambio(event.target);
                            if (viewMode !== 'all') renderizarPagina();
                        }
                    });
                    tableBody.addEventListener('click', (event) => {
                        const copyBtn = event.target.closest('.sm-copy-hash-btn');
                        if (!copyBtn) return;
                        const row = copyBtn.closest('.data-row');
                        const val = row?.querySelector('.field-hash')?.value;
                        if (!val || !navigator.clipboard) return;
                        navigator.clipboard.writeText(val).then(() => {
                            const ico = copyBtn.querySelector('i');
                            if (ico) {
                                ico.className = 'fas fa-check';
                                setTimeout(() => { ico.className = 'far fa-copy'; }, 1000);
                            }
                            showToast('Hash copiado al portapapeles.', 'mint');
                        }).catch(() => showToast('No se pudo copiar.', 'rose'));
                    });

                    // Atajos de teclado ("/" enfocar búsqueda, "Esc" limpiar búsqueda)
                    document.addEventListener('keydown', (e) => {
                        const tag = (document.activeElement?.tagName || '').toLowerCase();
                        const typing = tag === 'input' || tag === 'textarea' || tag === 'select';
                        if (e.key === '/' && !typing && searchInput) {
                            e.preventDefault();
                            searchInput.focus();
                        } else if (e.key === 'Escape' && document.activeElement === searchInput && searchInput.value !== '') {
                            searchInput.value = '';
                            searchQuery = '';
                            searchClear?.classList.add('d-none');
                            searchKbd?.classList.remove('d-lg-none');
                            currentPage = 1;
                            renderizarPagina();
                        }
                    });

                    reconstruirIndiceHashes();
                    renderizarPagina();

                    document.getElementById('form-sincronizar-2').addEventListener('submit', async function (e) {
                        e.preventDefault();
                        const submitButton = document.getElementById('btn-confirm-sync');
                        submitButton.disabled = true;
                        clearTimeout(hashCheckTimer);
                        await procesarHashesPendientes();

                        if (hashCheckError || pendingHashChecks.size > 0) {
                            submitButton.disabled = false;
                            return;
                        }

                        document.getElementById('input_registros_json').value = JSON.stringify(registros, [
                            'id_transaccion',
                            'fecha_movimiento',
                            'referencia_cedula',
                            'valor_ingreso',
                            'referencia_oficina',
                            'id_con_cuentas_bancaria',
                            'estado_conciliacion',
                            'hash_transaccion'
                        ]);
                        document.getElementById('loading-overlay-2').style.display = 'flex';

                        let time = Math.max(1, Math.ceil(registros.length / 500));
                        document.getElementById('countdown-timer').textContent = time;

                        const timer = setInterval(() => {
                            time--;
                            if (time > 0) document.getElementById('countdown-timer').textContent = time;
                            else clearInterval(timer);
                        }, 1000);

                        this.submit();
                    });
                });
            </script>
        @endif
    </div>

    <div id="smToast" class="sm-toast" role="status" aria-live="polite" aria-hidden="true"></div>

    <style>
        .sm-shell {
            color-scheme: light;

            --sm-bg: #f6f7fa;
            --sm-surface: #ffffff;
            --sm-border: #e3e7ee;
            --sm-border-2: #cbd5e1;

            --sm-ink: #1e293b;
            --sm-ink-2: #475569;
            --sm-ink-3: #586577;

            --sm-sky-bg: #e8f1ff;
            --sm-sky-bdr: #b8d1f7;
            --sm-sky-ink: #1e468a;
            --sm-sky-solid: #2b5cb0;

            --sm-mint-bg: #e6f6ee;
            --sm-mint-bdr: #abdcc4;
            --sm-mint-ink: #145c3e;
            --sm-mint-solid: #1f7a55;
            --sm-mint-dot: #2e9c6f;

            --sm-lav-bg: #efeafd;
            --sm-lav-bdr: #c8bbf2;
            --sm-lav-ink: #44327c;

            --sm-peach-bg: #fdf0e6;
            --sm-peach-bdr: #e8c09d;
            --sm-peach-ink: #803f14;
            --sm-peach-solid: #b35c1e;

            --sm-rose-bg: #fceef0;
            --sm-rose-row: #fef2f4;
            --sm-rose-bdr: #f2c4cb;
            --sm-rose-ink: #9b2638;

            background-color: var(--sm-bg);
            color: var(--sm-ink);
            min-height: 92vh;
            font-size: 12.5px;
        }

        .sm-num { font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
        .sm-sep { color: #94a3b8; font-size: 11px; }
        .sm-sticky { position: sticky; top: 14px; }
        .sm-txt-rose { color: var(--sm-rose-ink); }
        .sm-txt-mint { color: var(--sm-mint-ink) !important; }

        .sm-tooltip .tooltip-inner {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px;
            border-radius: 7px;
            padding: 5px 9px;
        }
        .sm-tooltip .tooltip-arrow::before {
            border-top-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        .sm-brand-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--sm-sky-bg);
            border: 1px solid var(--sm-sky-bdr);
            color: var(--sm-sky-ink);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .sm-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--sm-ink);
        }

        .sm-tag-sky, .sm-tag-mint, .sm-tag-lav, .sm-tag-rose, .sm-tag-slate {
            display: inline-flex;
            align-items: center;
            font-size: 0.62rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 5px;
            letter-spacing: 0.02em;
            flex-shrink: 0;
            white-space: nowrap;
            border: 1px solid transparent;
        }
        .sm-tag-sky { background: var(--sm-sky-bg); color: var(--sm-sky-ink); border-color: var(--sm-sky-bdr); }
        .sm-tag-mint { background: var(--sm-mint-bg); color: var(--sm-mint-ink); border-color: var(--sm-mint-bdr); }
        .sm-tag-lav { background: var(--sm-lav-bg); color: var(--sm-lav-ink); border-color: var(--sm-lav-bdr); }
        .sm-tag-rose { background: var(--sm-rose-bg); color: var(--sm-rose-ink); border-color: var(--sm-rose-bdr); }
        .sm-tag-slate { background: #f1f5f9; color: var(--sm-ink-2); border-color: var(--sm-border-2); }

        .sm-btn-sky, .sm-btn-sky-solid, .sm-btn-mint, .sm-btn-peach, .sm-btn-rose-outline, .sm-btn-ghost {
            border-radius: 7px;
            height: 32px;
            padding: 0 0.82rem;
            font-size: 0.73rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.14s ease;
        }
        .sm-btn-xs { height: 28px; padding: 0 0.6rem; font-size: 0.69rem; }

        .sm-btn-sky { background: var(--sm-sky-bg); color: var(--sm-sky-ink); border: 1px solid var(--sm-sky-bdr); }
        .sm-btn-sky:hover { background: #d8e7ff; border-color: #93b8f3; color: var(--sm-sky-ink); }
        .sm-btn-sky-solid { background: var(--sm-sky-solid); color: #ffffff; border: 1px solid var(--sm-sky-solid); }
        .sm-btn-sky-solid:hover:not(:disabled) { filter: brightness(0.92); color: #ffffff; }
        .sm-btn-sky-solid:disabled { background: #94a3b8; border-color: #94a3b8; opacity: 0.7; cursor: not-allowed; }
        .sm-btn-mint { background: var(--sm-mint-bg); color: var(--sm-mint-ink); border: 1px solid var(--sm-mint-bdr); }
        .sm-btn-mint:hover { background: #d6f0e3; border-color: #82cca9; color: var(--sm-mint-ink); }
        .sm-btn-peach { background: var(--sm-peach-bg); color: var(--sm-peach-ink); border: 1px solid var(--sm-peach-bdr); }
        .sm-btn-peach:hover { background: #fae4d2; border-color: #dfa97a; }
        .sm-btn-rose-outline { background: var(--sm-surface); color: var(--sm-rose-ink); border: 1px solid var(--sm-rose-bdr); }
        .sm-btn-rose-outline:hover,
        .sm-btn-rose-outline.is-active { background: var(--sm-rose-bg); border-color: #dc9aa5; }
        .sm-btn-ghost { background: var(--sm-surface); color: var(--sm-ink); border: 1px solid var(--sm-border-2); }
        .sm-btn-ghost:hover:not(:disabled) { background: #eef2f6; border-color: #94a3b8; color: var(--sm-ink); }
        .sm-btn-ghost:disabled { opacity: 0.45; cursor: not-allowed; }

        .sm-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 7px;
            background: var(--sm-surface);
            border: 1px solid var(--sm-border-2);
            color: var(--sm-ink-2);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.14s ease;
            flex-shrink: 0;
        }
        .sm-icon-btn:hover { background: #eef2f6; color: var(--sm-ink); border-color: #94a3b8; }
        .sm-icon-btn-xs { width: 28px; height: 28px; font-size: 11px; }
        .sm-btn-remove:hover { background: var(--sm-rose-bg); border-color: var(--sm-rose-bdr); color: var(--sm-rose-ink); }

        .sm-alert {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            border-radius: 9px;
            padding: 0.6rem 0.85rem;
            border: 1px solid transparent;
            font-size: 0.74rem;
        }
        .sm-alert.is-mint { background: var(--sm-mint-bg); border-color: var(--sm-mint-bdr); color: var(--sm-mint-ink); }
        .sm-alert.is-rose { background: var(--sm-rose-bg); border-color: var(--sm-rose-bdr); color: var(--sm-rose-ink); }
        .sm-alert.is-sky { background: var(--sm-sky-bg); border-color: var(--sm-sky-bdr); color: var(--sm-sky-ink); }
        .sm-alert-title { font-weight: 700; font-size: 0.77rem; line-height: 1.25; }
        .sm-alert-text { font-size: 0.72rem; line-height: 1.38; }

        .sm-pane {
            background: var(--sm-surface);
            border: 1px solid var(--sm-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .sm-pane-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.5rem 0.85rem;
            border-bottom: 1px solid var(--sm-border);
            background: var(--sm-surface);
        }
        .sm-pane-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--sm-ink);
        }
        .sm-pane-meta { font-size: 0.68rem; color: var(--sm-ink-3); font-weight: 600; }

        .sm-progress-line {
            position: absolute;
            top: 0;
            left: 0;
            height: 2px;
            width: 100%;
            opacity: 0;
            pointer-events: none;
            z-index: 6;
            background: linear-gradient(90deg, transparent, var(--sm-sky-solid), var(--sm-mint-dot), transparent);
            background-size: 200% 100%;
            transition: opacity 0.15s ease;
        }
        .sm-progress-line.is-active {
            opacity: 1;
            animation: smSlide 1.1s linear infinite;
        }
        @keyframes smSlide {
            0% { background-position: 150% 0; }
            100% { background-position: -150% 0; }
        }

        .sm-export-box {
            background: var(--sm-bg);
            border: 1px solid var(--sm-border);
            border-radius: 9px;
            padding: 0.8rem 0.9rem;
        }
        .sm-divider { border-color: var(--sm-border); opacity: 1; }
        .sm-step-pill {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            font-size: 0.7rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
            transition: all 0.16s ease;
        }
        .sm-step-pill.is-sky { background: var(--sm-sky-bg); color: var(--sm-sky-ink); border: 1px solid var(--sm-sky-bdr); }
        .sm-step-chk { display: none; font-size: 10px; }
        .sm-step-pill.is-done { background: var(--sm-mint-solid); border-color: var(--sm-mint-solid); color: #ffffff; }
        .sm-step-pill.is-done .sm-step-num { display: none; }
        .sm-step-pill.is-done .sm-step-chk { display: inline-block; }
        .sm-step-title { font-size: 0.84rem; font-weight: 700; color: var(--sm-ink); line-height: 1.25; }
        .sm-step-desc { font-size: 0.72rem; color: var(--sm-ink-2); line-height: 1.38; }
        .sm-step-body { margin-left: 32px; }
        @media (max-width: 575.98px) { .sm-step-body { margin-left: 0; margin-top: 8px; } }

        .sm-dropzone {
            position: relative;
            background: var(--sm-bg);
            border: 1.5px dashed var(--sm-border-2);
            border-radius: 10px;
            padding: 1.6rem 1.2rem;
            text-align: center;
            transition: all 0.16s ease;
        }
        .sm-dropzone:hover, .sm-dropzone.dragover { background: var(--sm-sky-bg); border-color: var(--sm-sky-solid); }
        .sm-dropzone.is-invalid { background: var(--sm-rose-bg); border-color: var(--sm-rose-ink); }
        .sm-dropzone.has-file {
            background: var(--sm-surface);
            border-style: solid;
            border-color: var(--sm-mint-bdr);
            padding: 0.85rem 1rem;
            text-align: left;
        }
        .sm-file-input {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 5;
        }
        .sm-dropzone.has-file .sm-file-input { pointer-events: none; width: 1px; height: 1px; inset: auto; left: 0; bottom: 0; }
        .sm-upload-prompt { display: flex; flex-direction: column; align-items: center; }
        .sm-upload-circle {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--sm-surface);
            border: 1px solid var(--sm-mint-bdr);
            color: var(--sm-mint-ink);
            font-size: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.6rem;
        }
        .sm-upload-title { font-size: 0.83rem; font-weight: 700; color: var(--sm-ink); }
        .sm-upload-sub { font-size: 0.72rem; color: var(--sm-ink-2); margin-top: 2px; }
        .sm-file-badge {
            width: 40px;
            height: 40px;
            border-radius: 9px;
            background: var(--sm-mint-bg);
            border: 1px solid var(--sm-mint-bdr);
            color: var(--sm-mint-ink);
            font-size: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .sm-file-name { font-size: 0.8rem; font-weight: 700; color: var(--sm-ink); }
        .sm-actions-bar { border-top: 1px solid var(--sm-border); }
        .sm-micro { font-size: 0.67rem; color: var(--sm-ink-3); }
        .sm-micro.is-ready { color: var(--sm-mint-ink); font-weight: 600; }

        .sm-flow {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            background: var(--sm-bg);
            border: 1px solid var(--sm-border);
            border-radius: 8px;
            padding: 0.5rem 0.7rem;
        }
        .sm-flow-node { display: inline-flex; align-items: center; gap: 6px; font-size: 0.69rem; font-weight: 600; color: var(--sm-ink-3); white-space: nowrap; }
        .sm-flow-dot {
            width: 19px;
            height: 19px;
            border-radius: 50%;
            background: var(--sm-surface);
            border: 1px solid var(--sm-border-2);
            color: var(--sm-ink-2);
            font-size: 0.62rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .sm-flow-node.is-current { color: var(--sm-sky-ink); font-weight: 700; }
        .sm-flow-node.is-current .sm-flow-dot { background: var(--sm-sky-solid); border-color: var(--sm-sky-solid); color: #ffffff; }
        .sm-flow-line { flex: 1; height: 1px; background: var(--sm-border-2); min-width: 10px; }

        .sm-guide-list { list-style: none; display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.72rem; color: var(--sm-ink-2); line-height: 1.4; }
        .sm-guide-list strong { color: var(--sm-ink); }
        .sm-warn-card {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            background: var(--sm-peach-bg);
            border: 1px solid var(--sm-peach-bdr);
            color: var(--sm-peach-ink);
            border-radius: 10px;
            padding: 0.7rem 0.85rem;
        }
        .sm-warn-title { font-size: 0.76rem; font-weight: 700; line-height: 1.25; }
        .sm-warn-sub { font-size: 0.7rem; line-height: 1.38; opacity: 0.94; }

        .sm-kpi-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            background: var(--sm-surface);
            border: 1px solid var(--sm-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .sm-kpi-item {
            background: transparent;
            border: none;
            border-right: 1px solid var(--sm-border);
            padding: 0.58rem 0.85rem;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.14s ease, box-shadow 0.14s ease;
        }
        .sm-kpi-item.is-static { cursor: default; }
        .sm-kpi-item:last-child { border-right: none; }
        .sm-kpi-item:not(.is-static):hover { background: #f8fafc; }
        .sm-kpi-item.is-active { background: var(--sm-sky-bg); box-shadow: inset 0 -2px 0 var(--sm-sky-solid); }
        .sm-kpi-label { display: block; font-size: 0.61rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--sm-ink-3); margin-bottom: 2px; }
        .sm-kpi-value-row { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .sm-kpi-value { font-size: 1.12rem; font-weight: 700; color: var(--sm-ink); line-height: 1.15; }
        .sm-kpi-value.is-mint { color: var(--sm-mint-ink); }
        .sm-kpi-value.is-rose { color: var(--sm-rose-ink); }
        .sm-kpi-meta { font-size: 0.66rem; color: var(--sm-ink-2); }

        .sm-valid-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            border: 1px solid transparent;
        }
        .sm-valid-pill.is-mint { background: var(--sm-mint-bg); color: var(--sm-mint-ink); border-color: var(--sm-mint-bdr); }
        .sm-valid-pill.is-sky { background: var(--sm-sky-bg); color: var(--sm-sky-ink); border-color: var(--sm-sky-bdr); }
        .sm-valid-pill.is-rose { background: var(--sm-rose-bg); color: var(--sm-rose-ink); border-color: var(--sm-rose-bdr); }
        .sm-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
        .sm-dot.is-mint { background: var(--sm-mint-dot); }
        .sm-dot.is-sky { background: var(--sm-sky-solid); }
        .sm-dot.is-rose { background: var(--sm-rose-ink); }

        @media (max-width: 991.98px) {
            .sm-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sm-kpi-item:nth-child(2) { border-right: none; }
            .sm-kpi-item:nth-child(1), .sm-kpi-item:nth-child(2) { border-bottom: 1px solid var(--sm-border); }
        }

        .sm-input {
            color-scheme: light !important;
            display: block !important;
            width: 100% !important;
            height: 34px !important;
            padding: 0 10px !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            color: #1e293b !important;
            -webkit-text-fill-color: #1e293b !important;
            background-color: #ffffff !important;
            border: 1px solid var(--sm-border-2) !important;
            border-radius: 7px !important;
            outline: none !important;
        }
        .sm-input:focus { border-color: var(--sm-sky-solid) !important; box-shadow: 0 0 0 3px rgba(43, 92, 176, 0.14) !important; }
        .sm-search-wrap { position: relative; }
        .sm-search-ico { position: absolute; left: 9px; top: 50%; transform: translateY(-50%); font-size: 10.5px; color: var(--sm-ink-3); pointer-events: none; z-index: 2; }
        .sm-search-input { padding: 0 30px 0 27px !important; }
        .sm-search-clear {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            border: none;
            border-radius: 50%;
            background: transparent;
            color: var(--sm-ink-2);
            font-size: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .sm-search-clear:hover { background: #e2e8f0; color: var(--sm-ink); }
        .sm-kbd {
            position: absolute;
            right: 7px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 9.5px;
            font-family: inherit;
            color: var(--sm-ink-2);
            background: #f1f5f9;
            border: 1px solid var(--sm-border-2);
            border-radius: 4px;
            padding: 0 5px;
            line-height: 1.45;
            pointer-events: none;
        }

        .sm-scroll {
            overflow: auto;
            max-height: 62vh;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }
        .sm-scroll::-webkit-scrollbar { width: 7px; height: 7px; }
        .sm-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }

        .sm-table {
            min-width: 1260px;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            font-size: 12px;
            color: var(--sm-ink);
        }
        .sm-table thead th {
            position: sticky;
            top: 0;
            z-index: 4;
            background: #f1f5f9;
            color: var(--sm-ink-2);
            font-size: 0.61rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.46rem 0.55rem;
            border-bottom: 1px solid var(--sm-border);
            white-space: nowrap;
        }
        .sm-sticky-col { position: sticky; left: 0; z-index: 2; }
        .sm-table thead th.sm-sticky-col { z-index: 6; background: #f1f5f9; }
        .sm-table tbody td {
            border-bottom: 1px solid #eef2f6;
            border-right: 1px solid #f4f6f9;
            padding: 0;
            height: 32px;
            vertical-align: middle;
            background-color: var(--sm-surface);
        }
        .sm-table tbody td:last-child { border-right: none; }
        .sm-cell-readonly { background-color: #f8fafc !important; }
        .sm-cell-editable:focus-within {
            box-shadow: inset 0 0 0 2px var(--sm-sky-solid);
            background-color: #f5f9ff !important;
            position: relative;
            z-index: 2;
        }

        .sm-table tbody tr.is-duplicate td { background-color: var(--sm-rose-row) !important; }
        .sm-table tbody tr.is-duplicate td:first-child { box-shadow: inset 3px 0 0 var(--sm-rose-ink); }

        .sm-cell-input {
            color-scheme: light !important;
            width: 100%;
            height: 31px;
            border: none;
            background: transparent;
            padding: 0 7px;
            font-size: 11.8px;
            color: #1e293b !important;
            -webkit-text-fill-color: #1e293b !important;
            outline: none;
        }
        .sm-cell-input[readonly] { color: #586577 !important; -webkit-text-fill-color: #586577 !important; }
        .sm-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 10.5px !important;
        }
        .sm-cell-select {
            appearance: none !important;
            -webkit-appearance: none !important;
            padding-right: 22px !important;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='11' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 6px center !important;
            background-size: 11px 11px !important;
        }
        .sm-cell-select option { background: #ffffff !important; color: #1e293b !important; }

        .sm-hash-cell { display: flex; align-items: center; gap: 2px; padding-right: 4px; }
        .sm-copy-hash-btn {
            border: none;
            background: transparent;
            color: var(--sm-ink-3);
            font-size: 10.5px;
            padding: 3px 5px;
            border-radius: 5px;
            cursor: pointer;
            flex-shrink: 0;
        }
        .sm-copy-hash-btn:hover { background: var(--sm-sky-bg); color: var(--sm-sky-ink); }

        .sm-badge-mint, .sm-badge-rose {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.62rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            border: 1px solid transparent;
        }
        .sm-badge-mint { background: var(--sm-mint-bg); color: var(--sm-mint-ink); border-color: var(--sm-mint-bdr); }
        .sm-badge-rose { background: var(--sm-rose-bg); color: var(--sm-rose-ink); border-color: var(--sm-rose-bdr); }

        .sm-empty { text-align: center; padding: 3rem 1rem !important; font-size: 0.78rem; color: var(--sm-ink-3); }
        .sm-pane-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.44rem 0.85rem;
            border-top: 1px solid var(--sm-border);
            background: var(--sm-surface);
        }
        .sm-foot-count { font-size: 0.7rem; color: var(--sm-ink-2); }
        .sm-foot-count strong { color: var(--sm-ink); }

        .sm-overlay {
            position: fixed;
            inset: 0;
            background: rgba(246, 247, 250, 0.82);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }
        .sm-loader-card {
            background: #ffffff;
            border: 1px solid var(--sm-border);
            border-radius: 14px;
            padding: 1.75rem 1.9rem;
            width: 100%;
            max-width: 390px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            box-shadow: 0 18px 44px rgba(30, 41, 59, 0.14);
        }
        .sm-loader-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: var(--sm-sky-bg);
            border: 1px solid var(--sm-sky-bdr);
            color: var(--sm-sky-ink);
            font-size: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .sm-loader-title { font-size: 1.02rem; font-weight: 700; color: var(--sm-ink); }
        .sm-loader-sub { font-size: 0.76rem; color: var(--sm-sky-ink); font-weight: 600; }
        .sm-loader-track {
            width: 100%;
            height: 4px;
            background: #eef2f6;
            border-radius: 999px;
            overflow: hidden;
        }
        .sm-loader-fill {
            width: 45%;
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--sm-sky-solid), var(--sm-mint-dot));
            animation: smBar 1.25s ease-in-out infinite;
        }
        @keyframes smBar {
            0% { transform: translateX(-110%); }
            100% { transform: translateX(240%); }
        }
        .sm-timer-box {
            width: 100%;
            background: var(--sm-bg);
            border: 1px solid var(--sm-border);
            border-radius: 10px;
            padding: 0.7rem 1rem;
        }
        .sm-meta-k { font-size: 0.61rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--sm-ink-3); }
        .sm-timer-val { font-size: 2rem; font-weight: 700; color: var(--sm-ink); line-height: 1; }
        .sm-timer-unit { font-size: 0.85rem; font-weight: 600; color: var(--sm-ink-2); }

        .sm-toast {
            position: fixed;
            bottom: 18px;
            right: 20px;
            z-index: 1090;
            background: #1e293b;
            color: #ffffff;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 0.48rem 0.9rem;
            border-radius: 8px;
            box-shadow: 0 10px 28px rgba(30, 41, 59, 0.22);
            opacity: 0;
            transform: translateY(10px);
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.18s ease;
        }
        .sm-toast.is-visible { opacity: 1; transform: translateY(0); }
        .sm-toast.is-ok { background: var(--sm-mint-solid); }
        .sm-toast.is-error { background: var(--sm-rose-ink); }
    </style>
</x-base-layout>
