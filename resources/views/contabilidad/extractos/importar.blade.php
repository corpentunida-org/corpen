<x-base-layout>
    @include('partials.contabilidad-recaudo-sidebar')
    <div class="im-shell flex-grow-1 d-flex flex-column py-3 px-3 px-lg-4" id="imRoot">

        {{-- ========================================================== --}}
        {{-- 1. BARRA SUPERIOR COMPACTA                                 --}}
        {{-- ========================================================== --}}
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <a href="{{ route('contabilidad.extractos.index') }}"
                   class="im-icon-btn"
                   aria-label="Volver a Extractos Bancarios"
                   data-bs-toggle="tooltip"
                   title="Volver a Extractos Bancarios">
                    <i class="fas fa-arrow-left"></i>
                </a>

                <span class="im-brand-icon" aria-hidden="true">
                    <i class="fas fa-cloud-upload-alt"></i>
                </span>

                <div class="min-w-0">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h1 class="im-title m-0 text-truncate">Importar extractos</h1>
                        <span class="im-tag-sky d-none d-sm-inline-flex">Carga guiada</span>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('contabilidad.extractos.plantilla') }}" class="im-btn-sky">
                    <i class="fas fa-download me-1"></i>Bajar plantilla base
                </a>
                <a href="{{ route('contabilidad.extractos.index') }}" class="im-btn-ghost">
                    <i class="fas fa-chevron-left me-1" style="font-size: 9px;"></i>Extractos Bancarios
                </a>
            </div>
        </header>

        {{-- ========================================================== --}}
        {{-- 2. ERRORES DEL SERVIDOR (SI APLICAN)                       --}}
        {{-- ========================================================== --}}
        @if ($errors->any() || session('error'))
            <div class="im-error-banner mb-3" role="alert">
                <i class="fas fa-exclamation-circle im-error-ico" aria-hidden="true"></i>
                <div class="min-w-0">
                    <div class="im-error-title">No se pudo procesar la importación</div>
                    @if (session('error'))
                        <div class="im-error-text">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <ul class="im-error-list mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif

        {{-- ========================================================== --}}
        {{-- 3. LAYOUT DIVIDIDO: FORMULARIO (IZQ) | GUÍA DETALLADA (DER)--}}
        {{-- ========================================================== --}}
        <div class="row g-3 align-items-start">

            {{-- ------------------------------------------------------ --}}
            {{-- COLUMNA IZQUIERDA: FORMULARIO DE CARGA                 --}}
            {{-- ------------------------------------------------------ --}}
            <div class="col-xl-7">
                <section class="im-pane position-relative">
                    {{-- Línea sutil de actividad al enviar (sin spinner) --}}
                    <div class="im-progress-line" id="imProgressLine" aria-hidden="true"></div>

                    <div class="im-pane-head">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="im-pane-title">Archivo a importar</span>
                            <span class="im-tag-lav">Paso a paso</span>
                        </div>
                        <span class="im-pane-meta im-num">Máx. 5 MB · .xlsx / .xls / .csv</span>
                    </div>

                    <form id="form-importacion"
                          action="{{ route('contabilidad.extractos.procesar-importacion') }}"
                          method="POST"
                          enctype="multipart/form-data"
                          class="p-3 p-md-4">
                        @csrf

                        {{-- PASO 1: CUENTA BANCARIA --}}
                        <div class="im-step-block mb-3">
                            <div class="d-flex align-items-start gap-2 mb-2">
                                <span class="im-step-pill" id="stepPill1">
                                    <span class="im-step-num">1</span>
                                    <i class="fas fa-check im-step-chk"></i>
                                </span>
                                <div>
                                    <label for="id_con_cuentas_bancaria" class="im-step-title m-0">
                                        Selecciona la cuenta bancaria <span class="im-req">*</span>
                                    </label>
                                    <p class="im-step-desc m-0">
                                        Todos los movimientos del archivo quedarán asociados a esta cuenta destino.
                                    </p>
                                </div>
                            </div>

                            <div class="im-step-body">
                                <div class="im-field-wrap">
                                    <i class="fas fa-university im-field-ico" aria-hidden="true"></i>
                                    <select name="id_con_cuentas_bancaria"
                                            id="id_con_cuentas_bancaria"
                                            class="im-input im-select im-input-ico @error('id_con_cuentas_bancaria') is-invalid @enderror"
                                            required>
                                        <option value="" disabled {{ old('id_con_cuentas_bancaria') ? '' : 'selected' }}>Elige una cuenta bancaria activa…</option>
                                        @foreach($cuentas as $cuenta)
                                            @php
                                                $numCuenta = (string) ($cuenta->numero_cuenta ?? '');
                                                $ult4 = strlen($numCuenta) >= 4 ? substr($numCuenta, -4) : $numCuenta;
                                            @endphp
                                            <option value="{{ $cuenta->id }}"
                                                    data-banco="{{ $cuenta->banco }}"
                                                    data-cuenta="{{ $numCuenta }}"
                                                    data-ult4="{{ $ult4 }}"
                                                    {{ (string) old('id_con_cuentas_bancaria') === (string) $cuenta->id ? 'selected' : '' }}>
                                                {{ $cuenta->banco }} - {{ $cuenta->numero_cuenta }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                @error('id_con_cuentas_bancaria')
                                    <span class="im-err-msg">{{ $message }}</span>
                                @enderror

                                <div id="cuentaResumen" class="im-selected-account d-none mt-2">
                                    <i class="fas fa-check-circle me-1" aria-hidden="true"></i>
                                    <span>Destino seleccionado: <strong id="cuentaResumenText"></strong></span>
                                </div>
                            </div>
                        </div>

                        <hr class="im-divider my-3">

                        {{-- PASO 2: CARGA DEL DOCUMENTO --}}
                        <div class="im-step-block">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="im-step-pill" id="stepPill2">
                                        <span class="im-step-num">2</span>
                                        <i class="fas fa-check im-step-chk"></i>
                                    </span>
                                    <div>
                                        <div class="im-step-title">
                                            Carga el archivo del banco <span class="im-req">*</span>
                                        </div>
                                        <p class="im-step-desc m-0">
                                            Arrastra el extracto aquí o selecciónalo desde tu equipo.
                                        </p>
                                    </div>
                                </div>

                                <a href="{{ route('contabilidad.extractos.plantilla') }}" class="im-inline-link mt-1">
                                    <i class="fas fa-file-excel me-1"></i>Descargar plantilla
                                </a>
                            </div>

                            <div class="im-step-body">
                                {{-- Zona de arrastre --}}
                                <div id="drop-zone" class="im-dropzone @error('archivo_extracto') is-invalid @enderror">
                                    <input type="file"
                                           id="archivo_extracto"
                                           name="archivo_extracto"
                                           class="im-file-input"
                                           accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel"
                                           aria-label="Seleccionar archivo de extracto bancario"
                                           required>

                                    {{-- Estado inicial (Vacío) --}}
                                    <div id="upload-prompt" class="im-upload-prompt">
                                        <span class="im-upload-circle">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                        </span>
                                        <div class="im-upload-title">Haz clic para buscar o arrastra el archivo aquí</div>
                                        <div class="im-upload-sub">
                                            Formatos permitidos: <strong>.XLSX</strong>, <strong>.XLS</strong> o <strong>.CSV</strong> · Peso máximo <strong>5 MB</strong>
                                        </div>
                                        <div class="d-flex flex-wrap justify-content-center gap-1 mt-2">
                                            <span class="im-col-chip">Fecha</span>
                                            <span class="im-col-chip">Cédula</span>
                                            <span class="im-col-chip">Valor</span>
                                            <span class="im-col-chip">Oficina</span>
                                        </div>
                                    </div>

                                    {{-- Estado con archivo seleccionado --}}
                                    <div id="file-preview" class="im-file-preview d-none">
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="im-file-badge" id="preview-icon-wrap">
                                                <i id="preview-icon" class="fas fa-file-excel"></i>
                                            </span>

                                            <div class="flex-grow-1 min-w-0">
                                                <div class="d-flex align-items-center gap-2 min-w-0">
                                                    <span id="preview-filename" class="im-file-name text-truncate">archivo.xlsx</span>
                                                    <span id="preview-ext-badge" class="im-tag-mint text-uppercase">XLSX</span>
                                                </div>
                                                <div class="im-file-meta im-num mt-1">
                                                    <span id="preview-filesize">0 KB</span>
                                                    <span class="im-sep">·</span>
                                                    <span id="preview-date">Listo para previsualizar</span>
                                                </div>

                                                {{-- Barra de proporción frente a 5 MB --}}
                                                <div class="im-size-track mt-2" title="Uso del límite máximo de 5 MB">
                                                    <div class="im-size-fill" id="preview-size-bar"></div>
                                                </div>
                                                <div class="im-micro im-num mt-1" id="preview-size-pct">0% del límite de 5 MB</div>
                                            </div>

                                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                <button type="button"
                                                        id="btn-change-file"
                                                        class="im-btn-ghost im-btn-xs"
                                                        title="Elegir otro archivo">
                                                    Cambiar
                                                </button>
                                                <button type="button"
                                                        id="btn-remove-file"
                                                        class="im-icon-btn im-icon-btn-xs im-btn-remove"
                                                        aria-label="Eliminar archivo"
                                                        title="Eliminar archivo">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Validación / Mini-preview instantánea para CSV (o aviso honesto para Excel) --}}
                                        <div id="preview-inspect" class="im-inspect-box d-none mt-3"></div>
                                    </div>
                                </div>

                                {{-- Error de validación en cliente --}}
                                <div id="error-message" class="im-inline-error d-none mt-2" role="alert">
                                    <i class="fas fa-exclamation-circle me-1"></i>
                                    <span id="error-text"></span>
                                </div>

                                @error('archivo_extracto')
                                    <span class="im-err-msg">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Aviso claro del siguiente paso --}}
                        <div class="im-info-strip mt-3">
                            <i class="fas fa-info-circle flex-shrink-0 mt-1" aria-hidden="true"></i>
                            <div>
                                <strong>¿Qué pasa al continuar?</strong> El siguiente paso te permite previsualizar los datos y validar posibles duplicados antes de confirmar la carga en Extractos Bancarios.
                            </div>
                        </div>

                        {{-- Botonera de Acción --}}
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 im-actions-bar">
                            <span id="submitHint" class="im-submit-hint">
                                <i class="fas fa-circle-notch me-1" style="font-size: 9px; opacity: .7;"></i>
                                Selecciona cuenta y archivo para continuar.
                            </span>

                            <div class="d-flex align-items-center gap-2 ms-auto">
                                <a href="{{ route('contabilidad.extractos.index') }}" class="im-btn-ghost">
                                    Cancelar
                                </a>
                                <button type="submit" id="btn-submit" class="im-btn-sky-solid" disabled>
                                    <i class="fas fa-eye me-1"></i>Procesar y previsualizar
                                </button>
                            </div>
                        </div>
                    </form>
                </section>

                {{-- Pie de seguridad discreto --}}
                <div class="im-trust-strip mt-2">
                    <span><i class="fas fa-lock me-1"></i>Conexión cifrada</span>
                    <span class="im-sep">·</span>
                    <span><i class="fas fa-shield-alt me-1"></i>Hash antiduplicados activo</span>
                    <span class="im-sep">·</span>
                    <span><i class="fas fa-file-check me-1"></i>Validación previa al guardado</span>
                </div>
            </div>

            {{-- ------------------------------------------------------ --}}
            {{-- COLUMNA DERECHA: GUÍA DETALLADA Y CHECKLIST EN VIVO    --}}
            {{-- ------------------------------------------------------ --}}
            <div class="col-xl-5">
                <div class="im-sticky d-flex flex-column gap-3">

                    {{-- Tarjeta 1: Estado y flujo de 3 etapas --}}
                    <section class="im-pane">
                        <div class="im-pane-head">
                            <span class="im-pane-title">Progreso de carga</span>
                            <span class="im-tag-slate im-num" id="checklistScore">0 / 2 listos</span>
                        </div>

                        <div class="p-3">
                            {{-- Mapa visual del proceso --}}
                            <div class="im-flow mb-3" aria-label="Etapas del proceso">
                                <div class="im-flow-node is-current">
                                    <span class="im-flow-dot">1</span>
                                    <span>Subir</span>
                                </div>
                                <span class="im-flow-line"></span>
                                <div class="im-flow-node">
                                    <span class="im-flow-dot">2</span>
                                    <span>Previsualizar</span>
                                </div>
                                <span class="im-flow-line"></span>
                                <div class="im-flow-node">
                                    <span class="im-flow-dot">3</span>
                                    <span>Identificar pagos</span>
                                </div>
                            </div>

                            {{-- Checklist interactivo --}}
                            <ul class="im-check-list m-0 p-0">
                                <li class="im-check-item" id="chkCuenta">
                                    <span class="im-chk-circle"><i class="fas fa-check"></i></span>
                                    <div class="min-w-0">
                                        <div class="im-chk-title">Cuenta bancaria elegida</div>
                                        <div class="im-chk-sub text-truncate" id="chkCuentaSub">Pendiente por seleccionar en el paso 1.</div>
                                    </div>
                                </li>
                                <li class="im-check-item" id="chkArchivo">
                                    <span class="im-chk-circle"><i class="fas fa-check"></i></span>
                                    <div class="min-w-0">
                                        <div class="im-chk-title">Archivo válido cargado</div>
                                        <div class="im-chk-sub text-truncate" id="chkArchivoSub">Acepta .xlsx, .xls o .csv (máximo 5 MB).</div>
                                    </div>
                                </li>
                                <li class="im-check-item" id="chkListo">
                                    <span class="im-chk-circle"><i class="fas fa-arrow-right"></i></span>
                                    <div class="min-w-0">
                                        <div class="im-chk-title">Listo para previsualizar</div>
                                        <div class="im-chk-sub" id="chkListoSub">Completa ambos pasos para habilitar el botón.</div>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </section>

                    {{-- Tarjeta 2: Estructura detallada del archivo --}}
                    <section class="im-pane">
                        <div class="im-pane-head">
                            <span class="im-pane-title">Estructura esperada</span>
                            <a href="{{ route('contabilidad.extractos.plantilla') }}" class="im-inline-link">
                                <i class="fas fa-download me-1" style="font-size: 9px;"></i>Plantilla
                            </a>
                        </div>

                        <div class="p-3">
                            <p class="im-guide-intro mb-2">
                                Tu archivo debe incluir una fila de encabezados en la parte superior y estos <strong>4 datos clave</strong> por cada movimiento:
                            </p>

                            <div class="im-ref-table-wrap">
                                <table class="im-ref-table w-100">
                                    <thead>
                                        <tr>
                                            <th style="width: 24%;">Columna</th>
                                            <th style="width: 32%;">Ejemplo</th>
                                            <th>Cómo prepararlo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><span class="im-col-chip is-sm">Fecha</span></td>
                                            <td class="im-num im-code-txt">22/12/2026</td>
                                            <td>Día/Mes/Año o AAAA-MM-DD, sin texto extra.</td>
                                        </tr>
                                        <tr>
                                            <td><span class="im-col-chip is-sm">Cédula</span></td>
                                            <td class="im-num im-code-txt">1023456789</td>
                                            <td>Documento sin puntos, comas ni espacios.</td>
                                        </tr>
                                        <tr>
                                            <td><span class="im-col-chip is-sm">Valor</span></td>
                                            <td class="im-num im-code-txt">150000</td>
                                            <td>Monto del ingreso en número (evita símbolo $).</td>
                                        </tr>
                                        <tr>
                                            <td><span class="im-col-chip is-sm">Oficina</span></td>
                                            <td class="im-code-txt">SUC. CENTRO</td>
                                            <td>Sucursal, canal o referencia del movimiento.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="im-note-soft mt-2">
                                Los nombres exactos de columna y el orden oficial están listos en la <strong>plantilla base</strong>. Si exportas desde tu banco, úsala como referencia antes de subir.
                            </div>

                            {{-- Acordeón compacto de errores frecuentes --}}
                            <div class="im-faq mt-3">
                                <button type="button"
                                        class="im-faq-toggle"
                                        id="btnToggleFaq"
                                        aria-expanded="false"
                                        aria-controls="faqPanel">
                                    <span><i class="fas fa-lightbulb me-1 im-ico-peach"></i>Consejos y errores frecuentes</span>
                                    <i class="fas fa-chevron-down im-faq-chevron" id="faqChevron"></i>
                                </button>

                                <div id="faqPanel" class="im-faq-body d-none">
                                    <ul class="im-tips-list m-0 p-0">
                                        <li>
                                            <strong>Celdas combinadas o totales:</strong> Borra encabezados decorativos, logos y filas de “Total mes” antes de importar.
                                        </li>
                                        <li>
                                            <strong>Archivo muy pesado (+5 MB):</strong> Guárdalo como <code>.csv</code> o divídelo en dos periodos más cortos.
                                        </li>
                                        <li>
                                            <strong>¿Movimientos repetidos?</strong> El hash antiduplicados ayuda a detectar registros ya importados.
                                        </li>
                                        <li>
                                            <strong>Excel vs CSV:</strong> Si tu archivo tiene tildes o separadores <code>;</code>/<code>,</code> confusos, usa <code>.xlsx</code> desde la plantilla.
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* ========================================================== */
        /* PALETA PASTEL SERENA · COMPACTA · ALTO CONTRASTE           */
        /* ========================================================== */
        .im-shell {
            color-scheme: light;

            --im-bg: #f6f7fa;
            --im-surface: #ffffff;
            --im-border: #e3e7ee;
            --im-border-2: #cbd5e1;

            --im-ink: #1e293b;
            --im-ink-2: #475569;
            --im-ink-3: #586577;

            /* Pastel Cielo */
            --im-sky-bg: #e8f1ff;
            --im-sky-bdr: #b8d1f7;
            --im-sky-ink: #1e468a;
            --im-sky-solid: #2b5cb0;

            /* Pastel Menta */
            --im-mint-bg: #e6f6ee;
            --im-mint-bdr: #abdcc4;
            --im-mint-ink: #145c3e;
            --im-mint-solid: #1f7a55;
            --im-mint-dot: #2e9c6f;

            /* Pastel Lavanda */
            --im-lav-bg: #efeafd;
            --im-lav-bdr: #c8bbf2;
            --im-lav-ink: #44327c;

            /* Pastel Durazno */
            --im-peach-bg: #fdf0e6;
            --im-peach-bdr: #e8c09d;
            --im-peach-ink: #803f14;
            --im-peach-solid: #b35c1e;

            /* Pastel Rosa */
            --im-rose-bg: #fceef0;
            --im-rose-bdr: #f2c4cb;
            --im-rose-ink: #9b2638;

            background-color: var(--im-bg);
            color: var(--im-ink);
            min-height: 92vh;
            font-size: 12.5px;
        }

        .im-num { font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
        .im-sep { color: #94a3b8; font-size: 11px; }
        .im-sticky { position: sticky; top: 14px; }
        .im-ico-peach { color: var(--im-peach-solid); }

        /* Tooltips legibles */
        .im-tooltip .tooltip-inner {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px;
            border-radius: 7px;
            padding: 5px 9px;
        }
        .im-tooltip .tooltip-arrow::before {
            border-top-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        /* Header */
        .im-brand-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--im-sky-bg);
            border: 1px solid var(--im-sky-bdr);
            color: var(--im-sky-ink);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .im-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--im-ink);
        }

        /* Tags */
        .im-tag-sky, .im-tag-mint, .im-tag-lav, .im-tag-slate {
            font-size: 0.62rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 5px;
            letter-spacing: 0.02em;
            flex-shrink: 0;
            white-space: nowrap;
        }
        .im-tag-sky { background: var(--im-sky-bg); color: var(--im-sky-ink); border: 1px solid var(--im-sky-bdr); }
        .im-tag-mint { background: var(--im-mint-bg); color: var(--im-mint-ink); border: 1px solid var(--im-mint-bdr); }
        .im-tag-lav { background: var(--im-lav-bg); color: var(--im-lav-ink); border: 1px solid var(--im-lav-bdr); }
        .im-tag-slate { background: #f1f5f9; color: var(--im-ink-2); border: 1px solid var(--im-border-2); }
        .im-tag-slate.is-done { background: var(--im-mint-bg); color: var(--im-mint-ink); border-color: var(--im-mint-bdr); }

        /* Botones */
        .im-btn-sky {
            background: var(--im-sky-bg);
            color: var(--im-sky-ink);
            border: 1px solid var(--im-sky-bdr);
            border-radius: 7px;
            height: 32px;
            padding: 0 0.82rem;
            font-size: 0.73rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.14s ease;
        }
        .im-btn-sky:hover { background: #d8e7ff; border-color: #93b8f3; color: var(--im-sky-ink); }

        .im-btn-sky-solid {
            background: var(--im-sky-solid);
            color: #ffffff;
            border: 1px solid var(--im-sky-solid);
            border-radius: 8px;
            height: 36px;
            padding: 0 1.15rem;
            font-size: 0.76rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: filter 0.14s ease, opacity 0.14s ease;
        }
        .im-btn-sky-solid:hover:not(:disabled) { filter: brightness(0.92); color: #ffffff; }
        .im-btn-sky-solid:disabled {
            background: #94a3b8;
            border-color: #94a3b8;
            color: #ffffff;
            opacity: 0.65;
            cursor: not-allowed;
        }

        .im-btn-ghost {
            background: var(--im-surface);
            color: var(--im-ink);
            border: 1px solid var(--im-border-2);
            border-radius: 7px;
            height: 32px;
            padding: 0 0.8rem;
            font-size: 0.73rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .im-btn-ghost:hover { background: #eef2f6; border-color: #94a3b8; color: var(--im-ink); }
        .im-btn-xs { height: 28px; padding: 0 0.6rem; font-size: 0.69rem; }

        .im-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 7px;
            background: var(--im-surface);
            border: 1px solid var(--im-border-2);
            color: var(--im-ink-2);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.14s ease;
            flex-shrink: 0;
        }
        .im-icon-btn:hover { background: #eef2f6; color: var(--im-ink); border-color: #94a3b8; }
        .im-icon-btn-xs { width: 28px; height: 28px; font-size: 11px; }
        .im-btn-remove:hover {
            background: var(--im-rose-bg);
            border-color: var(--im-rose-bdr);
            color: var(--im-rose-ink);
        }

        .im-inline-link {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--im-sky-ink);
            text-decoration: none;
            white-space: nowrap;
        }
        .im-inline-link:hover { text-decoration: underline; }

        /* Banner de error servidor */
        .im-error-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: var(--im-rose-bg);
            border: 1px solid var(--im-rose-bdr);
            border-radius: 10px;
            padding: 0.7rem 0.95rem;
        }
        .im-error-ico { color: var(--im-rose-ink); font-size: 15px; margin-top: 2px; flex-shrink: 0; }
        .im-error-title { font-size: 0.78rem; font-weight: 700; color: var(--im-rose-ink); margin-bottom: 2px; }
        .im-error-text { font-size: 0.73rem; color: var(--im-rose-ink); font-weight: 500; }
        .im-error-list { padding-left: 1.1rem; font-size: 0.73rem; color: var(--im-rose-ink); font-weight: 500; }

        /* Paneles */
        .im-pane {
            background: var(--im-surface);
            border: 1px solid var(--im-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .im-pane-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.52rem 0.85rem;
            border-bottom: 1px solid var(--im-border);
            background: var(--im-surface);
        }
        .im-pane-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--im-ink);
        }
        .im-pane-meta { font-size: 0.68rem; color: var(--im-ink-3); font-weight: 600; white-space: nowrap; }

        /* Línea de carga superior (sin spinner) */
        .im-progress-line {
            position: absolute;
            top: 0;
            left: 0;
            height: 2px;
            width: 100%;
            opacity: 0;
            pointer-events: none;
            z-index: 4;
            background: linear-gradient(90deg, transparent, var(--im-sky-solid), var(--im-mint-dot), transparent);
            background-size: 200% 100%;
            transition: opacity 0.15s ease;
        }
        .im-progress-line.is-active {
            opacity: 1;
            animation: imSlide 1.1s linear infinite;
        }
        @keyframes imSlide {
            0% { background-position: 150% 0; }
            100% { background-position: -150% 0; }
        }

        /* Pasos */
        .im-step-pill {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--im-sky-bg);
            border: 1px solid var(--im-sky-bdr);
            color: var(--im-sky-ink);
            font-size: 0.7rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
            transition: all 0.16s ease;
        }
        .im-step-chk { display: none; font-size: 10px; }
        .im-step-pill.is-done {
            background: var(--im-mint-solid);
            border-color: var(--im-mint-solid);
            color: #ffffff;
        }
        .im-step-pill.is-done .im-step-num { display: none; }
        .im-step-pill.is-done .im-step-chk { display: inline-block; }

        .im-step-title {
            display: block;
            font-size: 0.84rem;
            font-weight: 700;
            color: var(--im-ink);
            line-height: 1.3;
        }
        .im-step-desc {
            font-size: 0.72rem;
            color: var(--im-ink-2);
            line-height: 1.35;
        }
        .im-step-body { margin-left: 32px; }
        @media (max-width: 575.98px) {
            .im-step-body { margin-left: 0; margin-top: 8px; }
        }
        .im-req { color: var(--im-rose-ink); }
        .im-divider { border-color: var(--im-border); opacity: 1; }

        /* Inputs & Select blindados */
        .im-field-wrap { position: relative; }
        .im-field-ico {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 12px;
            color: var(--im-ink-3);
            pointer-events: none;
            z-index: 2;
        }
        .im-input {
            color-scheme: light !important;
            display: block !important;
            width: 100% !important;
            height: 36px !important;
            min-height: 36px !important;
            padding: 0 11px !important;
            line-height: 34px !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            color: #1e293b !important;
            -webkit-text-fill-color: #1e293b !important;
            background-color: #ffffff !important;
            border: 1px solid var(--im-border-2) !important;
            border-radius: 8px !important;
            outline: none !important;
            transition: border-color 0.14s ease, box-shadow 0.14s ease;
        }
        .im-input-ico { padding-left: 34px !important; }
        .im-input:focus {
            border-color: var(--im-sky-solid) !important;
            box-shadow: 0 0 0 3px rgba(43, 92, 176, 0.14) !important;
        }
        .im-input.is-invalid {
            border-color: var(--im-rose-ink) !important;
            background-color: var(--im-rose-bg) !important;
        }
        .im-select {
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            padding-right: 30px !important;
            cursor: pointer;
            text-overflow: ellipsis;
            white-space: nowrap;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 10px center !important;
            background-size: 12px 12px !important;
        }
        .im-select option {
            background-color: #ffffff !important;
            color: #1e293b !important;
            padding: 6px 10px;
            font-size: 12.5px;
        }

        .im-selected-account {
            display: inline-flex;
            align-items: center;
            font-size: 0.7rem;
            font-weight: 500;
            color: var(--im-mint-ink);
            background: var(--im-mint-bg);
            border: 1px solid var(--im-mint-bdr);
            border-radius: 6px;
            padding: 3px 9px;
        }

        /* Drop Zone */
        .im-dropzone {
            position: relative;
            background: var(--im-bg);
            border: 1.5px dashed var(--im-border-2);
            border-radius: 10px;
            padding: 1.65rem 1.25rem;
            text-align: center;
            transition: all 0.16s ease;
        }
        .im-dropzone:hover,
        .im-dropzone.dragover {
            background: var(--im-sky-bg);
            border-color: var(--im-sky-solid);
        }
        .im-dropzone.is-invalid {
            border-color: var(--im-rose-ink);
            background: var(--im-rose-bg);
        }
        .im-dropzone.has-file {
            background: var(--im-surface);
            border-style: solid;
            border-color: var(--im-mint-bdr);
            padding: 0.9rem 1rem;
            text-align: left;
        }
        .im-file-input {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 5;
        }
        .im-dropzone.has-file .im-file-input {
            pointer-events: none;
            width: 1px;
            height: 1px;
            inset: auto;
            left: 0;
            bottom: 0;
        }

        .im-upload-prompt {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .im-upload-circle {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: var(--im-surface);
            border: 1px solid var(--im-sky-bdr);
            color: var(--im-sky-solid);
            font-size: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.65rem;
            transition: transform 0.16s ease;
        }
        .im-dropzone:hover .im-upload-circle,
        .im-dropzone.dragover .im-upload-circle { transform: translateY(-2px); }

        .im-upload-title { font-size: 0.84rem; font-weight: 700; color: var(--im-ink); }
        .im-upload-sub { font-size: 0.72rem; color: var(--im-ink-2); margin-top: 2px; }

        .im-col-chip {
            display: inline-flex;
            align-items: center;
            font-size: 0.66rem;
            font-weight: 700;
            color: var(--im-ink-2);
            background: var(--im-surface);
            border: 1px solid var(--im-border-2);
            border-radius: 5px;
            padding: 2px 7px;
        }
        .im-col-chip.is-sm {
            font-size: 0.64rem;
            background: var(--im-lav-bg);
            color: var(--im-lav-ink);
            border-color: var(--im-lav-bdr);
            padding: 1px 6px;
        }

        /* File Preview Card */
        .im-file-badge {
            width: 42px;
            height: 42px;
            border-radius: 9px;
            background: var(--im-mint-bg);
            border: 1px solid var(--im-mint-bdr);
            color: var(--im-mint-ink);
            font-size: 19px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .im-file-badge.is-csv {
            background: var(--im-sky-bg);
            border-color: var(--im-sky-bdr);
            color: var(--im-sky-ink);
        }
        .im-file-name { font-size: 0.82rem; font-weight: 700; color: var(--im-ink); }
        .im-file-meta { font-size: 0.7rem; color: var(--im-ink-2); }
        .im-micro { font-size: 0.65rem; color: var(--im-ink-3); }

        .im-size-track {
            width: 100%;
            height: 5px;
            background: #eef2f6;
            border-radius: 999px;
            overflow: hidden;
        }
        .im-size-fill {
            height: 100%;
            width: 0%;
            background: var(--im-mint-dot);
            border-radius: 999px;
            transition: width 0.25s ease;
        }
        .im-size-fill.is-warn { background: var(--im-peach-solid); }

        /* Inspección / Mini-preview CSV */
        .im-inspect-box {
            border-top: 1px solid var(--im-border);
            padding-top: 0.75rem;
        }
        .im-inspect-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 0.45rem;
        }
        .im-inspect-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.66rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            border: 1px solid transparent;
        }
        .im-inspect-pill.is-ok { background: var(--im-mint-bg); color: var(--im-mint-ink); border-color: var(--im-mint-bdr); }
        .im-inspect-pill.is-warn { background: var(--im-peach-bg); color: var(--im-peach-ink); border-color: var(--im-peach-bdr); }
        .im-inspect-pill.is-info { background: var(--im-sky-bg); color: var(--im-sky-ink); border-color: var(--im-sky-bdr); }

        .im-mini-table-wrap {
            border: 1px solid var(--im-border);
            border-radius: 7px;
            overflow: auto;
            max-height: 165px;
            background: var(--im-surface);
        }
        .im-mini-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            color: var(--im-ink);
        }
        .im-mini-table th {
            background: #f1f5f9;
            color: var(--im-ink-2);
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 5px 8px;
            border-bottom: 1px solid var(--im-border);
            white-space: nowrap;
            text-align: left;
        }
        .im-mini-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #eef2f6;
            color: var(--im-ink-2);
            white-space: nowrap;
            max-width: 160px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .im-mini-table tr:last-child td { border-bottom: none; }

        /* Errores inline */
        .im-inline-error {
            background: var(--im-rose-bg);
            border: 1px solid var(--im-rose-bdr);
            color: var(--im-rose-ink);
            border-radius: 7px;
            padding: 0.42rem 0.7rem;
            font-size: 0.72rem;
            font-weight: 600;
        }
        .im-err-msg {
            display: block;
            margin-top: 4px;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--im-rose-ink);
        }

        /* Info Strip & Barra de Acciones */
        .im-info-strip {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            background: var(--im-sky-bg);
            border: 1px solid var(--im-sky-bdr);
            color: var(--im-sky-ink);
            border-radius: 8px;
            padding: 0.55rem 0.75rem;
            font-size: 0.72rem;
            line-height: 1.4;
        }
        .im-actions-bar { border-top: 1px solid var(--im-border); }
        .im-submit-hint { font-size: 0.71rem; color: var(--im-ink-3); font-weight: 500; }
        .im-submit-hint.is-ready { color: var(--im-mint-ink); font-weight: 600; }

        .im-trust-strip {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 8px;
            font-size: 0.69rem;
            color: var(--im-ink-3);
            font-weight: 500;
        }

        /* Columna Derecha: Flujo Visual */
        .im-flow {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            background: var(--im-bg);
            border: 1px solid var(--im-border);
            border-radius: 8px;
            padding: 0.5rem 0.7rem;
        }
        .im-flow-node {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.69rem;
            font-weight: 600;
            color: var(--im-ink-3);
            white-space: nowrap;
        }
        .im-flow-dot {
            width: 19px;
            height: 19px;
            border-radius: 50%;
            background: var(--im-surface);
            border: 1px solid var(--im-border-2);
            color: var(--im-ink-2);
            font-size: 0.62rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .im-flow-node.is-current { color: var(--im-sky-ink); font-weight: 700; }
        .im-flow-node.is-current .im-flow-dot {
            background: var(--im-sky-solid);
            border-color: var(--im-sky-solid);
            color: #ffffff;
        }
        .im-flow-line {
            flex: 1;
            height: 1px;
            background: var(--im-border-2);
            min-width: 10px;
        }

        /* Checklist Lateral */
        .im-check-list { list-style: none; display: flex; flex-direction: column; gap: 0.6rem; }
        .im-check-item {
            display: flex;
            align-items: flex-start;
            gap: 9px;
        }
        .im-chk-circle {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #f1f5f9;
            border: 1px solid var(--im-border-2);
            color: #94a3b8;
            font-size: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
            transition: all 0.16s ease;
        }
        .im-check-item.is-done .im-chk-circle {
            background: var(--im-mint-bg);
            border-color: var(--im-mint-bdr);
            color: var(--im-mint-ink);
        }
        .im-check-item.is-ready .im-chk-circle {
            background: var(--im-sky-solid);
            border-color: var(--im-sky-solid);
            color: #ffffff;
        }
        .im-chk-title { font-size: 0.75rem; font-weight: 700; color: var(--im-ink); line-height: 1.25; }
        .im-chk-sub { font-size: 0.69rem; color: var(--im-ink-3); line-height: 1.3; }
        .im-check-item.is-done .im-chk-sub { color: var(--im-mint-ink); }
        .im-check-item.is-ready .im-chk-sub { color: var(--im-sky-ink); }

        /* Tabla de Estructura Esperada */
        .im-guide-intro { font-size: 0.73rem; color: var(--im-ink-2); line-height: 1.4; }
        .im-ref-table-wrap {
            border: 1px solid var(--im-border);
            border-radius: 8px;
            overflow: hidden;
        }
        .im-ref-table {
            border-collapse: collapse;
            font-size: 0.7rem;
            color: var(--im-ink-2);
        }
        .im-ref-table thead th {
            background: #f1f5f9;
            color: var(--im-ink-2);
            font-size: 0.61rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 6px 8px;
            border-bottom: 1px solid var(--im-border);
            text-align: left;
        }
        .im-ref-table tbody td {
            padding: 6px 8px;
            border-bottom: 1px solid #eef2f6;
            vertical-align: middle;
            line-height: 1.35;
        }
        .im-ref-table tbody tr:last-child td { border-bottom: none; }
        .im-code-txt {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.67rem;
            font-weight: 600;
            color: var(--im-ink);
        }
        .im-note-soft {
            font-size: 0.69rem;
            color: var(--im-ink-2);
            background: var(--im-bg);
            border: 1px solid var(--im-border);
            border-radius: 7px;
            padding: 0.45rem 0.65rem;
            line-height: 1.38;
        }

        /* Acordeón de Errores Frecuentes */
        .im-faq {
            border: 1px solid var(--im-border);
            border-radius: 8px;
            overflow: hidden;
        }
        .im-faq-toggle {
            width: 100%;
            background: var(--im-bg);
            border: none;
            padding: 0.5rem 0.72rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--im-ink);
            cursor: pointer;
            transition: background-color 0.14s ease;
        }
        .im-faq-toggle:hover { background: #eef2f6; }
        .im-faq-chevron { font-size: 10px; color: var(--im-ink-3); transition: transform 0.2s ease; }
        .im-faq-chevron.rotate-180 { transform: rotate(180deg); }
        .im-faq-body {
            background: var(--im-surface);
            border-top: 1px solid var(--im-border);
            padding: 0.6rem 0.8rem;
        }
        .im-tips-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            font-size: 0.7rem;
            color: var(--im-ink-2);
            line-height: 1.38;
        }
        .im-tips-list strong { color: var(--im-ink); }
        .im-tips-list code {
            font-size: 0.66rem;
            background: #f1f5f9;
            color: var(--im-ink);
            padding: 0 4px;
            border-radius: 4px;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const root = document.getElementById('imRoot');
            const form = document.getElementById('form-importacion');
            const fileInput = document.getElementById('archivo_extracto');
            const dropZone = document.getElementById('drop-zone');
            const uploadPrompt = document.getElementById('upload-prompt');
            const filePreview = document.getElementById('file-preview');
            const previewIconWrap = document.getElementById('preview-icon-wrap');
            const previewIcon = document.getElementById('preview-icon');
            const previewFilename = document.getElementById('preview-filename');
            const previewExtBadge = document.getElementById('preview-ext-badge');
            const previewFilesize = document.getElementById('preview-filesize');
            const previewDate = document.getElementById('preview-date');
            const previewSizeBar = document.getElementById('preview-size-bar');
            const previewSizePct = document.getElementById('preview-size-pct');
            const previewInspect = document.getElementById('preview-inspect');
            const btnChangeFile = document.getElementById('btn-change-file');
            const btnRemoveFile = document.getElementById('btn-remove-file');
            const selectCuenta = document.getElementById('id_con_cuentas_bancaria');
            const cuentaResumen = document.getElementById('cuentaResumen');
            const cuentaResumenText = document.getElementById('cuentaResumenText');
            const btnSubmit = document.getElementById('btn-submit');
            const submitHint = document.getElementById('submitHint');
            const progressLine = document.getElementById('imProgressLine');
            const errorMsgContainer = document.getElementById('error-message');
            const errorText = document.getElementById('error-text');

            const stepPill1 = document.getElementById('stepPill1');
            const stepPill2 = document.getElementById('stepPill2');
            const checklistScore = document.getElementById('checklistScore');
            const chkCuenta = document.getElementById('chkCuenta');
            const chkCuentaSub = document.getElementById('chkCuentaSub');
            const chkArchivo = document.getElementById('chkArchivo');
            const chkArchivoSub = document.getElementById('chkArchivoSub');
            const chkListo = document.getElementById('chkListo');
            const chkListoSub = document.getElementById('chkListoSub');

            const btnToggleFaq = document.getElementById('btnToggleFaq');
            const faqPanel = document.getElementById('faqPanel');
            const faqChevron = document.getElementById('faqChevron');

            const maxFileSize = 5 * 1024 * 1024; // 5 MB
            const validExtensions = ['csv', 'xls', 'xlsx'];
            let activeFile = null;
            let dragDepth = 0;
            let isSubmitting = false;

            // Tooltips seguros
            if (window.bootstrap && bootstrap.Tooltip && root) {
                root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                    new bootstrap.Tooltip(el, {
                        container: 'body',
                        trigger: 'hover focus',
                        customClass: 'im-tooltip'
                    });
                });
            }

            const norm = (str) => String(str ?? '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .trim();

            function formatBytes(bytes, decimals = 2) {
                if (!bytes) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return `${parseFloat((bytes / Math.pow(k, i)).toFixed(Math.max(0, decimals)))} ${sizes[i]}`;
            }

            function formatDate(ts) {
                if (!ts) return 'Listo para previsualizar';
                try {
                    const d = new Date(ts);
                    return 'Mod. ' + d.toLocaleDateString('es-CO', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric'
                    });
                } catch (_) {
                    return 'Listo para previsualizar';
                }
            }

            function showError(msg) {
                errorText.textContent = msg;
                errorMsgContainer.classList.remove('d-none');
                dropZone.classList.add('is-invalid');
                resetDropZone(false);
            }

            function clearError() {
                errorMsgContainer.classList.add('d-none');
                errorText.textContent = '';
                dropZone.classList.remove('is-invalid');
            }

            // Sincronizar pasos, checklist lateral y botón principal
            function syncUI() {
                const hasCuenta = Boolean(selectCuenta && selectCuenta.value !== '');
                const hasFile = Boolean(activeFile && fileInput.files && fileInput.files.length > 0);
                const doneCount = (hasCuenta ? 1 : 0) + (hasFile ? 1 : 0);
                const ready = hasCuenta && hasFile;

                // Paso 1
                stepPill1?.classList.toggle('is-done', hasCuenta);
                chkCuenta?.classList.toggle('is-done', hasCuenta);
                if (hasCuenta) {
                    const opt = selectCuenta.options[selectCuenta.selectedIndex];
                    const banco = opt?.dataset.banco || opt?.textContent.trim() || 'Cuenta';
                    const ult4 = opt?.dataset.ult4 ? ` · ••••${opt.dataset.ult4}` : '';
                    cuentaResumen?.classList.remove('d-none');
                    if (cuentaResumenText) cuentaResumenText.textContent = banco + ult4;
                    if (chkCuentaSub) chkCuentaSub.textContent = banco + ult4;
                } else {
                    cuentaResumen?.classList.add('d-none');
                    if (chkCuentaSub) chkCuentaSub.textContent = 'Pendiente por seleccionar en el paso 1.';
                }

                // Paso 2
                stepPill2?.classList.toggle('is-done', hasFile);
                chkArchivo?.classList.toggle('is-done', hasFile);
                if (hasFile && chkArchivoSub) {
                    chkArchivoSub.textContent = `${activeFile.name} (${formatBytes(activeFile.size)})`;
                } else if (chkArchivoSub) {
                    chkArchivoSub.textContent = 'Acepta .xlsx, .xls o .csv (máximo 5 MB).';
                }

                // Score & Paso listo
                if (checklistScore) {
                    checklistScore.textContent = `${doneCount} / 2 listos`;
                    checklistScore.classList.toggle('is-done', ready);
                }
                chkListo?.classList.toggle('is-ready', ready);
                if (chkListoSub) {
                    chkListoSub.textContent = ready
                        ? 'Todo en orden. Haz clic en “Procesar y previsualizar”.'
                        : 'Completa ambos pasos para habilitar el botón.';
                }

                // Submit & Hint
                if (btnSubmit) btnSubmit.disabled = !ready;
                if (submitHint) {
                    submitHint.classList.toggle('is-ready', ready);
                    if (ready) {
                        submitHint.innerHTML = '<i class="fas fa-check-circle me-1"></i>Listo para previsualizar el extracto.';
                    } else if (!hasCuenta && !hasFile) {
                        submitHint.textContent = 'Selecciona cuenta y archivo para continuar.';
                    } else if (!hasCuenta) {
                        submitHint.textContent = 'Falta seleccionar la cuenta bancaria.';
                    } else {
                        submitHint.textContent = 'Falta cargar el archivo del extracto.';
                    }
                }
            }

            // Parser CSV ligero con soporte de comillas RFC-4180
            function splitCsvLine(line, sep) {
                const out = [];
                let cur = '';
                let inQuotes = false;
                for (let i = 0; i < line.length; i++) {
                    const ch = line[i];
                    if (ch === '"') {
                        if (inQuotes && line[i + 1] === '"') {
                            cur += '"';
                            i++;
                        } else {
                            inQuotes = !inQuotes;
                        }
                    } else if (ch === sep && !inQuotes) {
                        out.push(cur.trim());
                        cur = '';
                    } else {
                        cur += ch;
                    }
                }
                out.push(cur.trim());
                return out;
            }

            function renderExcelNote(ext) {
                previewInspect.className = 'im-inspect-box mt-3';
                previewInspect.innerHTML = '';

                const head = document.createElement('div');
                head.className = 'im-inspect-head mb-0';
                const pill = document.createElement('span');
                pill.className = 'im-inspect-pill is-info';
                pill.innerHTML = '<i class="fas fa-info-circle"></i>';
                pill.appendChild(document.createTextNode(`Archivo .${ext.toUpperCase()} listo`));

                const note = document.createElement('span');
                note.className = 'im-micro';
                note.textContent = 'Las columnas y filas se leerán en la vista previa del servidor.';

                head.append(pill, note);
                previewInspect.appendChild(head);
            }

            function inspectCsvSample(file) {
                const reader = new FileReader();
                reader.onload = function (ev) {
                    const raw = String(ev.target?.result || '').replace(/^\uFEFF/, '');
                    const lines = raw.split(/\r?\n/).map((l) => l.trim()).filter((l) => l.length > 0);
                    if (lines.length === 0) {
                        previewInspect.className = 'im-inspect-box mt-3';
                        previewInspect.innerHTML = '';
                        const warn = document.createElement('span');
                        warn.className = 'im-inspect-pill is-warn';
                        warn.textContent = 'El archivo CSV parece estar vacío';
                        previewInspect.appendChild(warn);
                        return;
                    }

                    // Detectar delimitador más probable
                    const first = lines[0];
                    const counts = {
                        ';': (first.match(/;/g) || []).length,
                        ',': (first.match(/,/g) || []).length,
                        '\t': (first.match(/\t/g) || []).length
                    };
                    let sep = ';';
                    let sepLabel = 'punto y coma (;)';
                    if (counts['\t'] > counts[';'] && counts['\t'] > counts[',']) {
                        sep = '\t'; sepLabel = 'tabulador';
                    } else if (counts[','] > counts[';']) {
                        sep = ','; sepLabel = 'coma (,)';
                    }

                    const headers = splitCsvLine(first, sep);
                    const sampleRows = lines.slice(1, 4).map((l) => splitCsvLine(l, sep));
                    const headerNorm = headers.map(norm);

                    const checks = [
                        { label: 'Fecha', keys: ['fecha', 'date'] },
                        { label: 'Cédula', keys: ['cedula', 'documento', 'nit', 'identificacion', 'ref', 'referencia'] },
                        { label: 'Valor', keys: ['valor', 'monto', 'importe', 'ingreso', 'credito'] },
                        { label: 'Oficina', keys: ['oficina', 'sucursal', 'origen', 'canal', 'descripcion', 'lugar'] }
                    ];
                    const missing = checks
                        .filter((c) => !headerNorm.some((h) => c.keys.some((k) => h.includes(k))))
                        .map((c) => c.label);

                    previewInspect.className = 'im-inspect-box mt-3';
                    previewInspect.innerHTML = '';

                    const head = document.createElement('div');
                    head.className = 'im-inspect-head';

                    const pill = document.createElement('span');
                    if (missing.length === 0) {
                        pill.className = 'im-inspect-pill is-ok';
                        pill.innerHTML = '<i class="fas fa-check-circle"></i>';
                        pill.appendChild(document.createTextNode('Columnas esperadas detectadas'));
                    } else {
                        pill.className = 'im-inspect-pill is-warn';
                        pill.innerHTML = '<i class="fas fa-exclamation-triangle"></i>';
                        pill.appendChild(document.createTextNode(`Revisar encabezados: ${missing.join(', ')}`));
                    }

                    const meta = document.createElement('span');
                    meta.className = 'im-micro im-num';
                    meta.textContent = `${headers.length} cols · sep: ${sepLabel}`;

                    head.append(pill, meta);
                    previewInspect.appendChild(head);

                    // Mini-tabla segura (creada con textContent para evitar XSS)
                    const maxCols = Math.min(headers.length, 6);
                    const wrap = document.createElement('div');
                    wrap.className = 'im-mini-table-wrap';
                    const table = document.createElement('table');
                    table.className = 'im-mini-table';

                    const thead = document.createElement('thead');
                    const htr = document.createElement('tr');
                    for (let i = 0; i < maxCols; i++) {
                        const th = document.createElement('th');
                        th.textContent = headers[i] || `Col ${i + 1}`;
                        htr.appendChild(th);
                    }
                    thead.appendChild(htr);
                    table.appendChild(thead);

                    if (sampleRows.length > 0) {
                        const tbody = document.createElement('tbody');
                        sampleRows.forEach((cols) => {
                            const tr = document.createElement('tr');
                            for (let i = 0; i < maxCols; i++) {
                                const td = document.createElement('td');
                                td.textContent = cols[i] ?? '';
                                tr.appendChild(td);
                            }
                            tbody.appendChild(tr);
                        });
                        table.appendChild(tbody);
                    }

                    wrap.appendChild(table);
                    previewInspect.appendChild(wrap);

                    if (headers.length > maxCols || lines.length > 4) {
                        const foot = document.createElement('div');
                        foot.className = 'im-micro mt-1';
                        foot.textContent = headers.length > maxCols
                            ? `Vista rápida de ${sampleRows.length} filas y las primeras ${maxCols} de ${headers.length} columnas.`
                            : `Vista rápida de las primeras ${sampleRows.length} filas del archivo.`;
                        previewInspect.appendChild(foot);
                    }
                };
                reader.onerror = function () {
                    renderExcelNote('csv');
                };
                // Lee únicamente los primeros 64 KB para mantener respuesta instantánea
                reader.readAsText(file.slice(0, 65536), 'UTF-8');
            }

            function handleFile(file, fromDrop = false) {
                clearError();
                if (!file) return;

                const fileName = file.name || 'archivo';
                const parts = fileName.split('.');
                const fileExt = parts.length > 1 ? parts.pop().toLowerCase() : '';

                if (!validExtensions.includes(fileExt)) {
                    showError(`Formato “.${fileExt || 'desconocido'}” no válido. Solo se permiten archivos .xlsx, .xls o .csv.`);
                    return;
                }

                if (file.size === 0) {
                    showError('El archivo está vacío (0 bytes). Verifica antes de subirlo.');
                    return;
                }

                if (file.size > maxFileSize) {
                    showError(`El archivo pesa ${formatBytes(file.size)} y supera el máximo permitido de 5 MB.`);
                    return;
                }

                // Si llegó por drop en el contenedor, asignar al input para que se envíe en POST
                if (fromDrop && typeof DataTransfer !== 'undefined') {
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        fileInput.files = dt.files;
                    } catch (_) {}
                }

                activeFile = file;

                // Actualizar tarjeta de vista previa
                uploadPrompt.classList.add('d-none');
                filePreview.classList.remove('d-none');
                dropZone.classList.add('has-file');

                previewFilename.textContent = fileName;
                previewExtBadge.textContent = fileExt.toUpperCase();
                previewFilesize.textContent = formatBytes(file.size);
                previewDate.textContent = formatDate(file.lastModified);

                const pct = Math.min(100, Math.max(2, Math.round((file.size / maxFileSize) * 100)));
                previewSizeBar.style.width = `${pct}%`;
                previewSizeBar.classList.toggle('is-warn', pct >= 80);
                previewSizePct.textContent = `${pct}% del límite de 5 MB`;

                const isCsv = fileExt === 'csv';
                previewIconWrap.classList.toggle('is-csv', isCsv);
                previewExtBadge.className = isCsv ? 'im-tag-sky text-uppercase' : 'im-tag-mint text-uppercase';
                previewIcon.className = isCsv ? 'fas fa-file-csv' : 'fas fa-file-excel';

                if (isCsv) {
                    inspectCsvSample(file);
                } else {
                    renderExcelNote(fileExt);
                }

                syncUI();
            }

            function resetDropZone(shouldClearError = true) {
                activeFile = null;
                fileInput.value = '';
                uploadPrompt.classList.remove('d-none');
                filePreview.classList.add('d-none');
                dropZone.classList.remove('has-file');
                previewInspect.classList.add('d-none');
                previewInspect.innerHTML = '';
                previewSizeBar.style.width = '0%';
                if (shouldClearError) clearError();
                syncUI();
            }

            // Listeners de cuenta y archivo
            selectCuenta?.addEventListener('change', syncUI);

            fileInput?.addEventListener('change', function () {
                if (this.files && this.files.length > 0) {
                    handleFile(this.files[0], false);
                }
            });

            btnChangeFile?.addEventListener('click', function (e) {
                e.preventDefault();
                fileInput.click();
            });

            btnRemoveFile?.addEventListener('click', function (e) {
                e.preventDefault();
                resetDropZone(true);
            });

            // Drag & Drop sin parpadeo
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
                    if (files && files.length > 0) {
                        handleFile(files[0], true);
                    }
                });
            }

            // Acordeón de consejos
            btnToggleFaq?.addEventListener('click', () => {
                const isClosed = faqPanel.classList.contains('d-none');
                faqPanel.classList.toggle('d-none', !isClosed);
                faqChevron.classList.toggle('rotate-180', isClosed);
                btnToggleFaq.setAttribute('aria-expanded', isClosed ? 'true' : 'false');
            });

            // Envío sin doble clic ni spinner
            form?.addEventListener('submit', function (e) {
                if (isSubmitting) {
                    e.preventDefault();
                    return;
                }
                if (!selectCuenta.value || !fileInput.files || fileInput.files.length === 0) {
                    e.preventDefault();
                    showError('Selecciona una cuenta bancaria y carga un archivo válido antes de continuar.');
                    return;
                }
                isSubmitting = true;
                progressLine?.classList.add('is-active');
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Subiendo y previsualizando…';
            });

            syncUI();
        });
    </script>
</x-base-layout>
