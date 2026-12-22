<x-base-layout>
    @include('partials.contabilidad-recaudo-sidebar')
    @php
        $comprobante = null;
        $estadoConfig = ['tone' => 'slate', 'icon' => 'fa-question', 'text' => 'Desconocido'];

        if (isset($extracto)) {
            $comprobante = \App\Models\Cartera\CarComprobantePago::with(['user', 'obligacion', 'tercero', 'interaccion'])
                ->whereJsonContains('id_transaccion_bancaria', $extracto->id_transaccion)
                ->orWhereJsonContains('id_transaccion_bancaria', (string) $extracto->id_transaccion)
                ->first();

            $estadoConfig = match($extracto->estado_conciliacion) {
                'Recibo_Auto'   => ['tone' => 'mint',  'icon' => 'fa-robot',        'text' => 'Recibo Auto'],
                'Recibo_Manual' => ['tone' => 'sky',   'icon' => 'fa-user-check',   'text' => 'Recibo Manual'],
                'Pendiente'     => ['tone' => 'peach', 'icon' => 'fa-clock',        'text' => 'Pendiente'],
                'Anulado'       => ['tone' => 'rose',  'icon' => 'fa-times-circle', 'text' => 'Anulado'],
                default         => ['tone' => 'slate', 'icon' => 'fa-question',     'text' => 'Desconocido']
            };
        }

        $oldValor = old('valor_imputado');
        $valorVisualInicial = ($oldValor !== null && $oldValor !== '')
            ? number_format((float) $oldValor, 0, ',', '.')
            : '';
        $extractoMontoFloat = isset($extracto) ? (float) $extracto->valor_ingreso : null;
        $extractoMontoEntero = $extractoMontoFloat !== null ? (int) round($extractoMontoFloat) : null;
        $tieneCentavos = $extractoMontoFloat !== null && abs($extractoMontoFloat - $extractoMontoEntero) > 0.001;
        $refCedulaExtracto = isset($extracto) ? trim((string) ($extracto->referencia_cedula ?? '')) : '';
        $terceroComprobante = $comprobante ? trim((string) ($comprobante->cod_ter_MaeTerceros ?? '')) : '';
        $nombreTerceroComp = $comprobante ? trim((string) (optional($comprobante->tercero)->nombre_completo ?? '')) : '';
        $hasSoporte = $comprobante && !empty($comprobante->url_archivo) && $comprobante->url_archivo !== '#';
    @endphp

    <div class="rc-shell flex-grow-1 d-flex flex-column py-3 px-3 px-lg-4" id="rcRoot">

        {{-- ========================================================== --}}
        {{-- 1. BARRA SUPERIOR COMPACTA                                 --}}
        {{-- ========================================================== --}}
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <a href="{{ route('recaudo.imputaciones.index') }}"
                   class="rc-icon-btn"
                   aria-label="Volver al listado"
                   data-bs-toggle="tooltip"
                   title="Volver al listado">
                    <i class="fas fa-arrow-left"></i>
                </a>

                <span class="rc-brand-icon" aria-hidden="true">
                    <i class="fas fa-receipt"></i>
                </span>

                <div class="min-w-0">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h1 class="rc-title m-0 text-truncate">Generación de Recibo de Recaudo</h1>
                        <span class="rc-tag-sky d-none d-sm-inline-flex">Módulo de Recaudo</span>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="rc-user-pill d-none d-md-inline-flex" data-bs-toggle="tooltip" title="Usuario responsable del registro">
                    <i class="fas fa-user-shield"></i>
                    <span>{{ auth()->user()->name ?? 'Usuario Actual' }}</span>
                </span>

                <a href="{{ route('recaudo.imputaciones.index') }}" class="rc-btn-ghost">
                    <i class="fas fa-chevron-left me-1" style="font-size: 9px;"></i>Listado
                </a>
            </div>
        </header>

        {{-- ========================================================== --}}
        {{-- 2. BANNER COMPACTO DE ERRORES DE VALIDACIÓN                --}}
        {{-- ========================================================== --}}
        @if ($errors->any())
            <div class="rc-error-banner mb-3" role="alert">
                <i class="fas fa-exclamation-circle rc-error-ico" aria-hidden="true"></i>
                <div class="min-w-0">
                    <div class="rc-error-title">Revisa los campos antes de continuar</div>
                    <ul class="rc-error-list mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- ========================================================== --}}
        {{-- 3. LAYOUT DIVIDIDO: FORMULARIO (IZQ) | FICHA TÉCNICA (DER) --}}
        {{-- ========================================================== --}}
        <div class="row g-3 align-items-start">

            {{-- ------------------------------------------------------ --}}
            {{-- COLUMNA IZQUIERDA: FORMULARIO PRINCIPAL                --}}
            {{-- ------------------------------------------------------ --}}
            <div class="col-xl-7">
                <section class="rc-pane">
                    <div class="rc-pane-head">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rc-pane-title">Datos del recibo</span>
                            @if(isset($extracto))
                                <span class="rc-tag-lav rc-num">#{{ $extracto->id_transaccion }}</span>
                            @endif
                        </div>
                        <span class="rc-pane-meta">Campos obligatorios marcados con *</span>
                    </div>

                    <form action="{{ route('recaudo.imputaciones.store') }}"
                          method="POST"
                          autocomplete="off"
                          id="form-recaudo"
                          class="p-3 p-md-4">
                        @csrf

                        {{-- BLOQUE 1: VINCULACIÓN --}}
                        <div class="rc-section-label mb-2">
                            <span class="rc-step-num is-sky">1</span>
                            <span>Vinculación bancaria y tercero</span>
                        </div>

                        <div class="row g-3 mb-3">
                            {{-- ID Transacción --}}
                            <div class="col-md-6">
                                <label for="id_transaccion" class="rc-label">
                                    ID Transacción (Extracto) <span class="rc-req">*</span>
                                </label>
                                <div class="rc-field-wrap">
                                    <i class="fas fa-university rc-field-ico" aria-hidden="true"></i>
                                    <input type="number"
                                           id="id_transaccion"
                                           name="id_transaccion"
                                           class="rc-input rc-input-ico rc-num {{ request('id_transaccion') ? 'is-linked' : '' }} @error('id_transaccion') is-invalid @enderror"
                                           required
                                           value="{{ old('id_transaccion', $extracto->id_transaccion ?? request('id_transaccion')) }}"
                                           placeholder="ID del banco"
                                           {{ request('id_transaccion') ? 'readonly' : '' }}>
                                </div>
                                @error('id_transaccion')
                                    <span class="rc-err-msg">{{ $message }}</span>
                                @enderror
                            </div>

                            {{-- Tercero (Cédula/NIT) --}}
                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <label for="input_tercero" class="rc-label m-0">
                                        Tercero (Cédula / NIT) <span class="rc-req">*</span>
                                    </label>
                                    @if($terceroComprobante !== '')
                                        <button type="button"
                                                class="rc-quick-chip js-fill-tercero"
                                                data-value="{{ $terceroComprobante }}"
                                                title="Usar tercero del comprobante vinculado">
                                            Usar {{ $terceroComprobante }}
                                        </button>
                                    @elseif($refCedulaExtracto !== '')
                                        <button type="button"
                                                class="rc-quick-chip js-fill-tercero"
                                                data-value="{{ $refCedulaExtracto }}"
                                                title="Usar referencia de cédula del extracto">
                                            Usar ref.
                                        </button>
                                    @endif
                                </div>
                                <div class="rc-field-wrap">
                                    <i class="fas fa-id-card rc-field-ico" aria-hidden="true"></i>
                                    <input type="text"
                                           name="id_tercero_origen"
                                           id="input_tercero"
                                           class="rc-input rc-input-ico rc-num @error('id_tercero_origen') is-invalid @enderror"
                                           required
                                           value="{{ old('id_tercero_origen') }}"
                                           placeholder="Número de documento">
                                </div>
                                @error('id_tercero_origen')
                                    <span class="rc-err-msg">{{ $message }}</span>
                                @enderror
                            </div>

                            {{-- Código de Distrito --}}
                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <label for="id_distrito" class="rc-label m-0">
                                        Código de distrito <span class="rc-req">*</span>
                                    </label>
                                    <span id="distritoStatus" class="rc-dist-status d-none"></span>
                                </div>
                                <div class="rc-field-wrap">
                                    <i class="fas fa-map-marked-alt rc-field-ico" aria-hidden="true"></i>
                                    <input type="text"
                                           name="id_distrito"
                                           id="id_distrito"
                                           class="rc-input rc-input-ico rc-num is-readonly @error('id_distrito') is-invalid @enderror"
                                           required
                                           value="{{ old('id_distrito') }}"
                                           placeholder="Se completa automáticamente"
                                           readonly>
                                </div>
                                @error('id_distrito')
                                    <span class="rc-err-msg">{{ $message }}</span>
                                @enderror
                            </div>

                            {{-- Número de Recibo Físico --}}
                            <div class="col-md-6">
                                <label for="id_recibo" class="rc-label">
                                    Número de recibo físico <span class="rc-req">*</span>
                                </label>
                                <div class="rc-field-wrap">
                                    <i class="fas fa-file-invoice rc-field-ico" aria-hidden="true"></i>
                                    <input type="number"
                                           id="id_recibo"
                                           name="id_recibo"
                                           class="rc-input rc-input-ico rc-num @error('id_recibo') is-invalid @enderror"
                                           required
                                           value="{{ old('id_recibo') }}"
                                           placeholder="Consecutivo físico">
                                </div>
                                @error('id_recibo')
                                    <span class="rc-err-msg">{{ $message }}</span>
                                @enderror
                            </div>

                            {{-- Tipo de Imputación --}}
                            <div class="col-12">
                                <label for="select_tipo" class="rc-label">
                                    Tipo de imputación <span class="rc-req">*</span>
                                </label>
                                <div class="rc-field-wrap">
                                    <i class="fas fa-tags rc-field-ico" aria-hidden="true"></i>
                                    <select id="select_tipo"
                                            name="tipo"
                                            class="rc-input rc-select rc-input-ico @error('tipo') is-invalid @enderror"
                                            required>
                                        <option value="" disabled {{ old('tipo') ? '' : 'selected' }}>Seleccione la clasificación contable…</option>
                                        <option value="RCA" {{ old('tipo') == 'RCA' ? 'selected' : '' }}>RCA -(Daniela)</option>
                                        <option value="RC" {{ old('tipo') == 'RC' ? 'selected' : '' }}>RC -(Ruth)</option>
                                        <option value="RCS" {{ old('tipo') == 'RCS' ? 'selected' : '' }}>RCS -(Andrea)</option>
                                        <option value="RCC" {{ old('tipo') == 'RCC' ? 'selected' : '' }}>RCC -(Adderley)</option>
                                        <option value="RCCE" {{ old('tipo') == 'RCCE' ? 'selected' : '' }}>RCCE -(Adderley)</option>
                                        <option value="RCZ" {{ old('tipo') == 'RCZ' ? 'selected' : '' }}>RCZ -(Florez)</option>
                                        <option value="RCY" {{ old('tipo') == 'RCY' ? 'selected' : '' }}>RCY -(Julio)</option>
                                        <option value="RCEE" {{ old('tipo') == 'RCEE' ? 'selected' : '' }}>RCEE -(Daniela)</option>
                                    </select>
                                </div>
                                @error('tipo')
                                    <span class="rc-err-msg">{{ $message }}</span>
                                @enderror
                            </div>

                            {{-- Concepto Contable --}}
                            <div class="col-12">
                                <label for="concepto_contable" class="rc-label">
                                    Concepto contable (descripción) <span class="rc-req">*</span>
                                </label>
                                <textarea id="concepto_contable"
                                          name="concepto_contable"
                                          class="rc-input rc-textarea @error('concepto_contable') is-invalid @enderror"
                                          rows="2"
                                          required
                                          placeholder="Especifique el motivo y desglose del recaudo…">{{ old('concepto_contable') }}</textarea>
                                @error('concepto_contable')
                                    <span class="rc-err-msg">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <hr class="rc-divider my-3">

                        {{-- BLOQUE 2: CIFRAS Y ESTADO --}}
                        <div class="rc-section-label mb-2">
                            <span class="rc-step-num is-mint">2</span>
                            <span>Cifras, estado y soporte</span>
                        </div>

                        <div class="row g-3">
                            {{-- Valor Total a Imputar (Tarjeta protagonista en menta pastel) --}}
                            <div class="col-md-6">
                                <div class="rc-amount-box h-100 @error('valor_imputado') is-invalid @enderror">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <label for="valor_visual" class="rc-amount-label m-0">
                                            Valor total a imputar
                                        </label>
                                        @if($extractoMontoEntero !== null)
                                            <button type="button"
                                                    class="rc-quick-chip is-mint js-fill-valor"
                                                    data-value="{{ $extractoMontoEntero }}"
                                                    title="Copiar valor del extracto bancario">
                                                Usar extracto
                                            </button>
                                        @endif
                                    </div>

                                    <div class="d-flex align-items-baseline gap-1 mt-1">
                                        <span class="rc-amount-sign">$</span>
                                        <input type="text"
                                               id="valor_visual"
                                               inputmode="numeric"
                                               class="rc-amount-input rc-num"
                                               placeholder="0"
                                               value="{{ $valorVisualInicial }}"
                                               aria-label="Valor total a imputar">
                                        <input type="hidden" name="valor_imputado" id="valor_real" value="{{ $oldValor }}">
                                    </div>

                                    <div class="rc-amount-foot mt-2">
                                        @if($extractoMontoFloat !== null)
                                            <span id="liveDiffBadge"
                                                  class="rc-diff-pill rc-num"
                                                  data-extracto="{{ number_format($extractoMontoFloat, 2, '.', '') }}">
                                                Extracto: ${{ number_format($extractoMontoFloat, $tieneCentavos ? 2 : 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="rc-micro">Sin extracto de referencia para comparar</span>
                                        @endif
                                    </div>
                                </div>
                                @error('valor_imputado')
                                    <span class="rc-err-msg">{{ $message }}</span>
                                @enderror
                            </div>

                            {{-- Estado y Soporte ECM --}}
                            <div class="col-md-6 d-flex flex-column gap-3">
                                <div>
                                    <label for="select_estado" class="rc-label">
                                        Estado de recibo <span class="rc-req">*</span>
                                    </label>
                                    <div class="rc-field-wrap">
                                        <i class="fas fa-tasks rc-field-ico" aria-hidden="true"></i>
                                        <select id="select_estado"
                                                name="estado_conciliacion"
                                                class="rc-input rc-select rc-input-ico @error('estado_conciliacion') is-invalid @enderror"
                                                required>
                                            <option value="Pendiente" {{ old('estado_conciliacion') == 'Pendiente' ? 'selected' : '' }}>PENDIENTE</option>
                                            <option value="Recibo_Manual" {{ old('estado_conciliacion') == 'Recibo_Manual' ? 'selected' : '' }}>RECIBO MANUAL</option>
                                            <option value="Recibo_Auto" {{ old('estado_conciliacion') == 'Recibo_Auto' ? 'selected' : '' }}>RECIBO AUTO</option>
                                            <option value="Anulado" {{ old('estado_conciliacion') == 'Anulado' ? 'selected' : '' }}>ANULADO</option>
                                        </select>
                                    </div>
                                    @error('estado_conciliacion')
                                        <span class="rc-err-msg">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div>
                                    <label for="link_ecm" class="rc-label">Soporte ECM (URL carpeta mes)</label>
                                    <div class="rc-field-wrap">
                                        <i class="fas fa-paperclip rc-field-ico" aria-hidden="true"></i>
                                        <input type="url"
                                               id="link_ecm"
                                               name="link_ecm"
                                               class="rc-input rc-input-ico @error('link_ecm') is-invalid @enderror"
                                               value="{{ old('link_ecm') }}"
                                               placeholder="https://ecm.2026julio.com/…">
                                    </div>
                                    @error('link_ecm')
                                        <span class="rc-err-msg">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Auditoría discreta --}}
                        <div class="rc-audit-strip mt-3">
                            <i class="fas fa-user-shield me-2" aria-hidden="true"></i>
                            <span>
                                Quedará registrado bajo el usuario activo:
                                <strong>{{ auth()->user()->name ?? 'Usuario Actual' }}</strong>
                            </span>
                        </div>

                        {{-- Acciones --}}
                        <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 mt-3 pt-3 rc-actions-bar">
                            <button type="reset" class="rc-btn-ghost" id="btnResetForm">Limpiar datos</button>
                            <button type="submit" class="rc-btn-sky-solid flex-grow-1 flex-sm-grow-0 px-4" id="btnSubmitForm">
                                <i class="fas fa-save me-2"></i>Confirmar y registrar recibo
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            {{-- ------------------------------------------------------ --}}
            {{-- COLUMNA DERECHA: FICHA TÉCNICA DEL EXTRACTO            --}}
            {{-- ------------------------------------------------------ --}}
            <div class="col-xl-5">
                <div class="rc-sticky d-flex flex-column gap-3">
                    @if(isset($extracto) || request('id_transaccion'))

                        {{-- Tarjeta 1: Origen Bancario --}}
                        <section class="rc-pane">
                            <div class="rc-pane-head">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="rc-pane-title">Origen bancario</span>
                                    <span class="rc-tag-lav rc-num">#{{ $extracto->id_transaccion ?? request('id_transaccion') }}</span>
                                </div>
                                @if(isset($extracto))
                                    <span class="rc-status-badge is-{{ $estadoConfig['tone'] }}">
                                        <i class="fas {{ $estadoConfig['icon'] }}" style="font-size: 9px;"></i>
                                        {{ $estadoConfig['text'] }}
                                    </span>
                                @endif
                            </div>

                            <div class="p-3">
                                @if(isset($extracto))
                                    {{-- Monto Recibido --}}
                                    <div class="rc-received-bar mb-3">
                                        <div>
                                            <div class="rc-micro-upper is-mint">Importe recibido</div>
                                            <div class="rc-received-val rc-num">$ {{ number_format($extracto->valor_ingreso, 2, ',', '.') }}</div>
                                        </div>
                                        <button type="button"
                                                class="rc-quick-chip is-mint js-fill-valor"
                                                data-value="{{ $extractoMontoEntero }}"
                                                title="Copiar monto al formulario">
                                            Copiar monto
                                        </button>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-6">
                                            <div class="rc-meta-k">Entidad financiera</div>
                                            <div class="rc-meta-v text-truncate" title="{{ $extracto->cuentaBancaria->banco ?? 'N/A' }}">
                                                {{ $extracto->cuentaBancaria->banco ?? 'N/A' }}
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="rc-meta-k">N.° de cuenta</div>
                                            <div class="rc-meta-v rc-num">{{ $extracto->cuentaBancaria->numero_cuenta ?? 'N/A' }}</div>
                                        </div>
                                        <div class="col-6">
                                            <div class="rc-meta-k">Acreditación</div>
                                            <div class="rc-meta-v rc-num">{{ $extracto->fecha_movimiento->format('d/m/Y · H:i') }}</div>
                                        </div>
                                        <div class="col-6">
                                            <div class="rc-meta-k">Ref. cédula</div>
                                            <div class="d-flex align-items-center gap-1 min-w-0">
                                                <span class="rc-meta-v is-sky rc-num text-truncate">{{ $extracto->referencia_cedula ?? '—' }}</span>
                                                @if($refCedulaExtracto !== '')
                                                    <button type="button"
                                                            class="rc-copy-btn"
                                                            data-copy="{{ $refCedulaExtracto }}"
                                                            data-copy-label="Referencia copiada"
                                                            aria-label="Copiar referencia"
                                                            title="Copiar referencia">
                                                        <i class="far fa-copy"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="rc-meta-k mb-1">Hash criptográfico</div>
                                            <div class="rc-hash-row">
                                                <code class="rc-hash text-break flex-grow-1">{{ $extracto->hash_transaccion }}</code>
                                                <button type="button"
                                                        class="rc-icon-btn rc-icon-btn-xs rc-copy-btn is-always"
                                                        data-copy="{{ $extracto->hash_transaccion }}"
                                                        data-copy-label="Hash copiado"
                                                        aria-label="Copiar hash"
                                                        title="Copiar hash">
                                                    <i class="far fa-copy"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="rc-empty py-4">
                                        <div class="rc-empty-title">Sin datos cargados del extracto</div>
                                        <div class="rc-empty-sub">Verifica que el ID #{{ request('id_transaccion') }} exista en la base de datos.</div>
                                    </div>
                                @endif
                            </div>
                        </section>

                        {{-- Tarjeta 2: Integración Cartera --}}
                        @if(isset($extracto))
                            <section class="rc-pane">
                                <div class="rc-pane-head">
                                    <span class="rc-pane-title">Integración cartera</span>
                                    @if($comprobante)
                                        <span class="rc-status-badge is-mint">
                                            <i class="fas fa-link" style="font-size: 9px;"></i>Vinculado
                                        </span>
                                    @else
                                        <span class="rc-status-badge is-rose">
                                            <i class="fas fa-unlink" style="font-size: 9px;"></i>Sin vincular
                                        </span>
                                    @endif
                                </div>

                                <div class="p-3">
                                    @if($comprobante)
                                        <div class="row g-3">
                                            <div class="col-6">
                                                <div class="rc-meta-k">Tercero identificado</div>
                                                <div class="d-flex align-items-center gap-1 min-w-0">
                                                    <span class="rc-meta-v rc-num text-truncate">{{ $comprobante->cod_ter_MaeTerceros }}</span>
                                                    @if($terceroComprobante !== '')
                                                        <button type="button"
                                                                class="rc-copy-btn"
                                                                data-copy="{{ $terceroComprobante }}"
                                                                data-copy-label="Documento copiado"
                                                                aria-label="Copiar documento"
                                                                title="Copiar documento">
                                                            <i class="far fa-copy"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                                @if($nombreTerceroComp !== '')
                                                    <div class="rc-micro text-truncate" title="{{ $nombreTerceroComp }}">{{ $nombreTerceroComp }}</div>
                                                @endif
                                            </div>

                                            <div class="col-6">
                                                <div class="rc-meta-k">Línea / obligación</div>
                                                <div class="rc-meta-v is-sky text-truncate" title="{{ $comprobante->obligacion->nombre ?? 'N/A' }}">
                                                    {{ $comprobante->obligacion->nombre ?? 'N/A' }}
                                                </div>
                                            </div>

                                            <div class="col-12">
                                                <div class="rc-mini-grid">
                                                    <div class="rc-mini-cell">
                                                        <span class="rc-meta-k">Cuota N.°</span>
                                                        <span class="rc-meta-v rc-num">{{ $comprobante->numero_cuota ?? 'N/A' }}</span>
                                                    </div>
                                                    <div class="rc-mini-cell">
                                                        <span class="rc-meta-k">PR</span>
                                                        <span class="rc-meta-v rc-num">{{ $comprobante->pr ?? '0' }}</span>
                                                    </div>
                                                    <div class="rc-mini-cell">
                                                        <span class="rc-meta-k">CCO</span>
                                                        <span class="rc-meta-v rc-num">{{ $comprobante->cco ?? '0' }}</span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-12">
                                                <div class="rc-meta-k mb-1">Gestor y observaciones</div>
                                                <div class="rc-meta-v mb-1">
                                                    <i class="fas fa-user-tie me-1 rc-ico-muted"></i>{{ $comprobante->user->name ?? 'Sistema' }}
                                                </div>
                                                <div class="rc-obs">
                                                    {{ $comprobante->observacion ?? 'Sin observaciones registradas.' }}
                                                </div>
                                            </div>

                                            <div class="col-12">
                                                @if($hasSoporte)
                                                    <button type="button"
                                                            class="rc-btn-rose w-100 js-open-soporte"
                                                            data-soporte-url="{{ $comprobante->url_archivo }}"
                                                            data-soporte-title="Soporte de {{ $comprobante->cod_ter_MaeTerceros }}">
                                                        <i class="fas fa-file-pdf me-2"></i>Ver soporte original
                                                    </button>
                                                @else
                                                    <div class="rc-warn-strip">
                                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                                        Este comprobante no tiene soporte adjunto.
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <div class="rc-empty py-4">
                                            <div class="rc-empty-ico is-peach"><i class="fas fa-inbox"></i></div>
                                            <div class="rc-empty-title">No procesado aún</div>
                                            <div class="rc-empty-sub">Este extracto no tiene un comprobante de cartera vinculado.</div>
                                        </div>
                                    @endif
                                </div>
                            </section>
                        @endif

                    @else
                        {{-- Placeholder vacío --}}
                        <section class="rc-pane rc-pane-dashed d-flex flex-column align-items-center justify-content-center text-center p-4">
                            <div class="rc-empty-ico is-sky mb-3"><i class="fas fa-search-dollar"></i></div>
                            <div class="rc-empty-title">Sin extracto de origen</div>
                            <div class="rc-empty-sub mb-3">
                                Ingresa un ID de transacción válido en el formulario o selecciona un movimiento desde Extractos Bancarios.
                            </div>
                            <a href="{{ route('contabilidad.extractos.index') }}" class="rc-btn-sky">
                                <i class="fas fa-list me-2"></i>Ver Extractos Bancarios
                            </a>
                        </section>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- 4. MODAL VISOR DE SOPORTES S3                                  --}}
    {{-- ============================================================== --}}
    <div class="modal fade" id="modalVisorSoporte" tabindex="-1" aria-labelledby="visorSoporteTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content rc-modal">
                <div class="modal-header rc-modal-head">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="rc-pdf-badge"><i class="fas fa-file-pdf"></i></span>
                        <h2 id="visorSoporteTitulo" class="rc-modal-title m-0 text-truncate">Soporte documental</h2>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="#"
                           id="btnDescargarSoporte"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rc-btn-sky"
                           data-bs-toggle="tooltip"
                           title="Abrir en pestaña nueva">
                            <i class="fas fa-external-link-alt me-1"></i>Abrir externo
                        </a>
                        <button type="button" class="btn-close rc-btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                </div>
                <div class="modal-body p-0 position-relative rc-iframe-wrap">
                    <div id="iframe-loader" class="rc-iframe-loader">
                        <span class="rc-pulse-dot"></span>
                        <span>Cargando documento…</span>
                    </div>
                    <iframe id="visorSoporteFrame" src="" class="w-100 h-100 border-0 position-relative" style="z-index: 2;"></iframe>
                </div>
            </div>
        </div>
    </div>

    {{-- Toast minimalista pastel --}}
    <div id="rcToast" class="rc-toast" role="status" aria-live="polite" aria-hidden="true"></div>

    <style>
        /* ========================================================== */
        /* PALETA PASTEL SERENA · COMPACTA · ALTO CONTRASTE           */
        /* ========================================================== */
        .rc-shell {
            color-scheme: light;

            --rc-bg: #f6f7fa;
            --rc-surface: #ffffff;
            --rc-border: #e3e7ee;
            --rc-border-2: #cbd5e1;

            --rc-ink: #1e293b;
            --rc-ink-2: #475569;
            --rc-ink-3: #586577;

            /* Pastel Cielo */
            --rc-sky-bg: #e8f1ff;
            --rc-sky-bdr: #b8d1f7;
            --rc-sky-ink: #1e468a;
            --rc-sky-solid: #2b5cb0;

            /* Pastel Menta */
            --rc-mint-bg: #e6f6ee;
            --rc-mint-bdr: #abdcc4;
            --rc-mint-ink: #145c3e;
            --rc-mint-solid: #1f7a55;
            --rc-mint-dot: #2e9c6f;

            /* Pastel Lavanda */
            --rc-lav-bg: #efeafd;
            --rc-lav-bdr: #c8bbf2;
            --rc-lav-ink: #44327c;

            /* Pastel Durazno */
            --rc-peach-bg: #fdf0e6;
            --rc-peach-bdr: #e8c09d;
            --rc-peach-ink: #803f14;

            /* Pastel Rosa */
            --rc-rose-bg: #fceef0;
            --rc-rose-bdr: #f2c4cb;
            --rc-rose-ink: #9b2638;

            background-color: var(--rc-bg);
            color: var(--rc-ink);
            min-height: 92vh;
            font-size: 12.5px;
        }

        .rc-num { font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
        .rc-sticky { position: sticky; top: 14px; }
        .rc-ico-muted { color: var(--rc-ink-3); font-size: 11px; }

        /* Tooltip legible */
        .rc-tooltip .tooltip-inner {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px;
            border-radius: 7px;
            padding: 5px 9px;
        }
        .rc-tooltip .tooltip-arrow::before {
            border-top-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        /* Header */
        .rc-brand-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--rc-sky-bg);
            border: 1px solid var(--rc-sky-bdr);
            color: var(--rc-sky-ink);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .rc-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--rc-ink);
        }
        .rc-user-pill {
            align-items: center;
            gap: 6px;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--rc-ink-2);
            background: var(--rc-surface);
            border: 1px solid var(--rc-border);
            border-radius: 999px;
            padding: 3px 10px;
        }

        /* Tags y badges */
        .rc-tag-sky, .rc-tag-lav {
            font-size: 0.63rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 5px;
            letter-spacing: 0.02em;
            flex-shrink: 0;
        }
        .rc-tag-sky { background: var(--rc-sky-bg); color: var(--rc-sky-ink); border: 1px solid var(--rc-sky-bdr); }
        .rc-tag-lav { background: var(--rc-lav-bg); color: var(--rc-lav-ink); border: 1px solid var(--rc-lav-bdr); }

        .rc-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 999px;
            padding: 2px 9px;
            font-size: 0.66rem;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .rc-status-badge.is-mint { background: var(--rc-mint-bg); color: var(--rc-mint-ink); border-color: var(--rc-mint-bdr); }
        .rc-status-badge.is-sky { background: var(--rc-sky-bg); color: var(--rc-sky-ink); border-color: var(--rc-sky-bdr); }
        .rc-status-badge.is-peach { background: var(--rc-peach-bg); color: var(--rc-peach-ink); border-color: var(--rc-peach-bdr); }
        .rc-status-badge.is-rose { background: var(--rc-rose-bg); color: var(--rc-rose-ink); border-color: var(--rc-rose-bdr); }
        .rc-status-badge.is-slate { background: #f1f5f9; color: var(--rc-ink-2); border-color: var(--rc-border-2); }

        /* Error Banner */
        .rc-error-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: var(--rc-rose-bg);
            border: 1px solid var(--rc-rose-bdr);
            border-radius: 10px;
            padding: 0.7rem 0.95rem;
        }
        .rc-error-ico { color: var(--rc-rose-ink); font-size: 15px; margin-top: 2px; flex-shrink: 0; }
        .rc-error-title { font-size: 0.78rem; font-weight: 700; color: var(--rc-rose-ink); margin-bottom: 2px; }
        .rc-error-list { padding-left: 1.1rem; font-size: 0.73rem; color: var(--rc-rose-ink); font-weight: 500; }

        /* Paneles */
        .rc-pane {
            background: var(--rc-surface);
            border: 1px solid var(--rc-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .rc-pane-dashed {
            border-style: dashed;
            border-color: var(--rc-border-2);
            background: rgba(255, 255, 255, 0.75);
            min-height: 280px;
        }
        .rc-pane-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.52rem 0.85rem;
            border-bottom: 1px solid var(--rc-border);
            background: var(--rc-surface);
        }
        .rc-pane-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--rc-ink);
        }
        .rc-pane-meta { font-size: 0.68rem; color: var(--rc-ink-3); font-weight: 500; }

        /* Secciones del formulario */
        .rc-section-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--rc-ink-2);
        }
        .rc-step-num {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            font-size: 0.65rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .rc-step-num.is-sky { background: var(--rc-sky-bg); color: var(--rc-sky-ink); border: 1px solid var(--rc-sky-bdr); }
        .rc-step-num.is-mint { background: var(--rc-mint-bg); color: var(--rc-mint-ink); border: 1px solid var(--rc-mint-bdr); }
        .rc-divider { border-color: var(--rc-border); opacity: 1; }

        /* Labels e Inputs blindados contra overrides */
        .rc-label {
            display: block;
            font-size: 0.66rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--rc-ink-2);
            margin-bottom: 4px;
        }
        .rc-req { color: var(--rc-rose-ink); }

        .rc-field-wrap { position: relative; }
        .rc-field-ico {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 12px;
            color: var(--rc-ink-3);
            pointer-events: none;
            z-index: 2;
        }

        .rc-input {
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
            border: 1px solid var(--rc-border-2) !important;
            border-radius: 8px !important;
            outline: none !important;
            transition: border-color 0.14s ease, box-shadow 0.14s ease, background-color 0.14s ease;
        }
        .rc-input-ico { padding-left: 34px !important; }
        .rc-input::placeholder {
            color: #64748b !important;
            -webkit-text-fill-color: #64748b !important;
            font-weight: 500 !important;
            opacity: 1 !important;
        }
        .rc-input:focus {
            border-color: var(--rc-sky-solid) !important;
            box-shadow: 0 0 0 3px rgba(43, 92, 176, 0.14) !important;
            background-color: #ffffff !important;
        }
        .rc-input.is-linked {
            background-color: var(--rc-sky-bg) !important;
            border-color: var(--rc-sky-bdr) !important;
            color: var(--rc-sky-ink) !important;
            -webkit-text-fill-color: var(--rc-sky-ink) !important;
        }
        .rc-input.is-readonly {
            background-color: #f8fafc !important;
            border-style: dashed !important;
        }
        .rc-input.is-invalid {
            border-color: var(--rc-rose-ink) !important;
            background-color: var(--rc-rose-bg) !important;
        }

        .rc-select {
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
        .rc-select option {
            background-color: #ffffff !important;
            color: #1e293b !important;
            padding: 6px 10px;
            font-size: 12.5px;
        }

        .rc-textarea {
            height: auto !important;
            min-height: 66px !important;
            padding: 8px 11px !important;
            line-height: 1.45 !important;
            resize: vertical;
        }

        .rc-err-msg {
            display: block;
            margin-top: 4px;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--rc-rose-ink);
        }

        /* Chips rápidos y estado distrito */
        .rc-quick-chip {
            background: var(--rc-sky-bg);
            color: var(--rc-sky-ink);
            border: 1px solid var(--rc-sky-bdr);
            border-radius: 999px;
            padding: 1px 8px;
            font-size: 0.62rem;
            font-weight: 700;
            line-height: 1.45;
            cursor: pointer;
            transition: background-color 0.13s ease;
            white-space: nowrap;
        }
        .rc-quick-chip:hover { background: #d8e7ff; }
        .rc-quick-chip.is-mint {
            background: #ffffff;
            color: var(--rc-mint-ink);
            border-color: var(--rc-mint-bdr);
        }
        .rc-quick-chip.is-mint:hover { background: #d9f3e5; }

        .rc-dist-status {
            font-size: 0.62rem;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .rc-dist-status.is-loading { background: #f1f5f9; color: var(--rc-ink-2); }
        .rc-dist-status.is-ok { background: var(--rc-mint-bg); color: var(--rc-mint-ink); }
        .rc-dist-status.is-miss { background: var(--rc-peach-bg); color: var(--rc-peach-ink); }

        /* Tarjeta protagonista Valor Total a Imputar (menta pastel) */
        .rc-amount-box {
            background: var(--rc-mint-bg);
            border: 1px solid var(--rc-mint-bdr);
            border-radius: 10px;
            padding: 0.8rem 0.95rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            transition: border-color 0.14s ease, box-shadow 0.14s ease;
        }
        .rc-amount-box:focus-within {
            border-color: var(--rc-mint-solid);
            box-shadow: 0 0 0 3px rgba(31, 122, 85, 0.14);
        }
        .rc-amount-box.is-invalid {
            background: var(--rc-rose-bg);
            border-color: var(--rc-rose-ink);
        }
        .rc-amount-label {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--rc-mint-ink);
        }
        .rc-amount-sign {
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--rc-mint-ink);
        }
        .rc-amount-input {
            background: transparent;
            border: none;
            width: 100%;
            font-size: 1.75rem;
            font-weight: 700;
            line-height: 1.15;
            color: var(--rc-ink);
            outline: none;
            padding: 0;
        }
        .rc-amount-input::placeholder { color: #78a793; }

        .rc-diff-pill {
            display: inline-block;
            font-size: 0.66rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: #ffffff;
            color: var(--rc-ink-2);
            border: 1px solid var(--rc-border);
        }
        .rc-diff-pill.is-exact {
            background: var(--rc-mint-solid);
            border-color: var(--rc-mint-solid);
            color: #ffffff;
        }
        .rc-diff-pill.is-diff {
            background: var(--rc-peach-bg);
            border-color: var(--rc-peach-bdr);
            color: var(--rc-peach-ink);
        }

        /* Auditoría y Barra de Acciones */
        .rc-audit-strip {
            display: flex;
            align-items: center;
            background: var(--rc-sky-bg);
            border: 1px solid var(--rc-sky-bdr);
            color: var(--rc-sky-ink);
            border-radius: 8px;
            padding: 0.48rem 0.75rem;
            font-size: 0.72rem;
        }
        .rc-actions-bar { border-top: 1px solid var(--rc-border); }

        /* Botones */
        .rc-btn-sky {
            background: var(--rc-sky-bg);
            color: var(--rc-sky-ink);
            border: 1px solid var(--rc-sky-bdr);
            border-radius: 7px;
            height: 34px;
            padding: 0 0.85rem;
            font-size: 0.74rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.14s ease;
        }
        .rc-btn-sky:hover { background: #d8e7ff; border-color: #93b8f3; color: var(--rc-sky-ink); }

        .rc-btn-sky-solid {
            background: var(--rc-sky-solid);
            color: #ffffff;
            border: 1px solid var(--rc-sky-solid);
            border-radius: 8px;
            height: 36px;
            padding: 0 1.15rem;
            font-size: 0.77rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: filter 0.14s ease;
        }
        .rc-btn-sky-solid:hover:not(:disabled) { filter: brightness(0.92); color: #ffffff; }
        .rc-btn-sky-solid:disabled { opacity: 0.6; cursor: not-allowed; }

        .rc-btn-ghost {
            background: var(--rc-surface);
            color: var(--rc-ink);
            border: 1px solid var(--rc-border-2);
            border-radius: 8px;
            height: 34px;
            padding: 0 0.85rem;
            font-size: 0.74rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.14s ease;
        }
        .rc-btn-ghost:hover { background: #eef2f6; border-color: #94a3b8; color: var(--rc-ink); }

        .rc-btn-rose {
            background: var(--rc-rose-bg);
            color: var(--rc-rose-ink);
            border: 1px solid var(--rc-rose-bdr);
            border-radius: 8px;
            height: 36px;
            padding: 0 0.9rem;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .rc-btn-rose:hover { background: #f8dce0; border-color: #e49aa5; }

        .rc-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 7px;
            background: var(--rc-surface);
            border: 1px solid var(--rc-border-2);
            color: var(--rc-ink-2);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.14s ease;
            flex-shrink: 0;
            cursor: pointer;
        }
        .rc-icon-btn:hover { background: #eef2f6; color: var(--rc-ink); border-color: #94a3b8; }
        .rc-icon-btn-xs { width: 28px; height: 28px; font-size: 11px; }

        /* Ficha Técnica */
        .rc-received-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: var(--rc-mint-bg);
            border: 1px solid var(--rc-mint-bdr);
            border-radius: 8px;
            padding: 0.65rem 0.85rem;
        }
        .rc-received-val {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--rc-ink);
            line-height: 1.2;
        }
        .rc-micro-upper {
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .rc-micro-upper.is-mint { color: var(--rc-mint-ink); }
        .rc-micro { font-size: 0.66rem; color: var(--rc-ink-3); line-height: 1.3; }

        .rc-meta-k {
            font-size: 0.61rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--rc-ink-3);
            margin-bottom: 1px;
        }
        .rc-meta-v {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--rc-ink);
            line-height: 1.3;
        }
        .rc-meta-v.is-sky { color: var(--rc-sky-ink); }

        .rc-hash-row {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--rc-bg);
            border: 1px solid var(--rc-border);
            border-radius: 8px;
            padding: 0.42rem 0.6rem;
        }
        .rc-hash { font-size: 0.7rem; color: var(--rc-ink); background: transparent; padding: 0; }

        .rc-mini-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }
        .rc-mini-cell {
            background: var(--rc-bg);
            border: 1px solid var(--rc-border);
            border-radius: 7px;
            padding: 0.42rem 0.6rem;
            display: flex;
            flex-direction: column;
        }

        .rc-obs {
            font-size: 0.73rem;
            color: var(--rc-ink-2);
            background: var(--rc-bg);
            border-radius: 7px;
            padding: 0.48rem 0.65rem;
            font-style: italic;
        }
        .rc-warn-strip {
            background: var(--rc-peach-bg);
            border: 1px solid var(--rc-peach-bdr);
            color: var(--rc-peach-ink);
            border-radius: 8px;
            padding: 0.5rem 0.7rem;
            font-size: 0.72rem;
            font-weight: 600;
        }

        .rc-copy-btn {
            background: transparent;
            border: none;
            color: var(--rc-ink-2);
            font-size: 11px;
            padding: 0 3px;
            cursor: pointer;
            transition: color 0.12s ease;
            flex-shrink: 0;
        }
        .rc-copy-btn:hover { color: var(--rc-sky-ink); }
        .rc-copy-btn.is-copied { color: var(--rc-mint-ink); }

        .rc-empty { text-align: center; }
        .rc-empty-ico {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            margin-bottom: 0.6rem;
        }
        .rc-empty-ico.is-peach { background: var(--rc-peach-bg); color: var(--rc-peach-ink); border: 1px solid var(--rc-peach-bdr); }
        .rc-empty-ico.is-sky { background: var(--rc-sky-bg); color: var(--rc-sky-ink); border: 1px solid var(--rc-sky-bdr); }
        .rc-empty-title { font-size: 0.84rem; font-weight: 700; color: var(--rc-ink); }
        .rc-empty-sub { font-size: 0.73rem; color: var(--rc-ink-3); max-width: 300px; margin: 2px auto 0; }

        /* Modal Visor de Soportes */
        .rc-modal {
            border: 1px solid var(--rc-border);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 18px 44px rgba(30, 41, 59, 0.18);
        }
        .rc-modal-head {
            padding: 0.7rem 1rem;
            border-bottom: 1px solid var(--rc-border);
            background: var(--rc-surface);
        }
        .rc-modal-title { font-size: 0.9rem; font-weight: 700; color: var(--rc-ink); }
        .rc-pdf-badge {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: var(--rc-rose-bg);
            border: 1px solid var(--rc-rose-bdr);
            color: var(--rc-rose-ink);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }
        .rc-btn-close { filter: none !important; opacity: 0.7; }
        .rc-btn-close:hover { opacity: 1; }
        .rc-iframe-wrap { height: 76vh; background: #eef2f6; }
        .rc-iframe-loader {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--rc-ink-2);
        }
        .rc-pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--rc-sky-solid);
            animation: rcPulse 1s ease-in-out infinite;
        }
        @keyframes rcPulse {
            0%, 100% { opacity: 0.35; transform: scale(0.9); }
            50% { opacity: 1; transform: scale(1.1); }
        }

        /* Toast pastel */
        .rc-toast {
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
        .rc-toast.is-visible { opacity: 1; transform: translateY(0); }
        .rc-toast.is-error { background: var(--rc-rose-ink); }
    </style>

    <script>
        (function () {
            let modalVisor = null;
            let distAbort = null;
            let distTimer = null;
            let toastTimer = null;

            const fmtCOP = new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 });
            const fmtCOP2 = new Intl.NumberFormat('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            document.addEventListener('DOMContentLoaded', function () {
                const root = document.getElementById('rcRoot');
                const form = document.getElementById('form-recaudo');
                const vVisual = document.getElementById('valor_visual');
                const vReal = document.getElementById('valor_real');
                const liveDiffBadge = document.getElementById('liveDiffBadge');
                const inputTercero = document.getElementById('input_tercero');
                const inputDistrito = document.getElementById('id_distrito');
                const distritoStatus = document.getElementById('distritoStatus');
                const btnReset = document.getElementById('btnResetForm');
                const btnSubmit = document.getElementById('btnSubmitForm');
                const toastEl = document.getElementById('rcToast');

                const modalEl = document.getElementById('modalVisorSoporte');
                const iframeEl = document.getElementById('visorSoporteFrame');
                const iframeLoader = document.getElementById('iframe-loader');

                function showToast(msg, isError = false) {
                    if (typeof toastr !== 'undefined' && !isError) {
                        toastr.success(msg);
                        return;
                    }
                    if (!toastEl) return;
                    toastEl.textContent = msg;
                    toastEl.classList.toggle('is-error', isError);
                    toastEl.classList.add('is-visible');
                    toastEl.setAttribute('aria-hidden', 'false');
                    clearTimeout(toastTimer);
                    toastTimer = setTimeout(() => {
                        toastEl.classList.remove('is-visible');
                        toastEl.setAttribute('aria-hidden', 'true');
                    }, 1800);
                }

                // Tooltips seguros
                if (window.bootstrap && bootstrap.Tooltip && root) {
                    root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                        new bootstrap.Tooltip(el, {
                            container: 'body',
                            trigger: 'hover focus',
                            customClass: 'rc-tooltip'
                        });
                    });
                }

                // Modal visor PDF
                if (modalEl && window.bootstrap && bootstrap.Modal) {
                    modalVisor = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modalEl.addEventListener('hidden.bs.modal', function () {
                        if (iframeEl) iframeEl.setAttribute('src', '');
                        if (iframeLoader) iframeLoader.style.display = 'inline-flex';
                    });
                }
                if (iframeEl && iframeLoader) {
                    iframeEl.addEventListener('load', () => {
                        if (iframeEl.getAttribute('src')) iframeLoader.style.display = 'none';
                    });
                }

                window.abrirModalSoporte = function (url, titulo) {
                    if (!url || url === '#') {
                        showToast('El documento no está disponible.', true);
                        return;
                    }
                    const titleEl = document.getElementById('visorSoporteTitulo');
                    const extBtn = document.getElementById('btnDescargarSoporte');
                    if (titleEl) titleEl.textContent = titulo || 'Soporte documental';
                    if (extBtn) extBtn.href = url;
                    if (iframeLoader) iframeLoader.style.display = 'inline-flex';
                    if (iframeEl) iframeEl.setAttribute('src', url);
                    if (modalVisor) modalVisor.show();
                };

                window.copyToClipboard = function (text, label) {
                    if (!text || !navigator.clipboard) return;
                    navigator.clipboard.writeText(text).then(() => {
                        showToast(label || 'Copiado al portapapeles.');
                    }).catch(() => showToast('No se pudo copiar.', true));
                };

                // Formateador de valor + cuadre en vivo contra el extracto
                function syncLiveDiff() {
                    if (!liveDiffBadge || !vReal) return;
                    const extCents = Math.round((parseFloat(liveDiffBadge.dataset.extracto) || 0) * 100);
                    const valDigits = (vReal.value || '').replace(/\D/g, '');

                    if (!valDigits) {
                        liveDiffBadge.className = 'rc-diff-pill rc-num';
                        const hasCents = extCents % 100 !== 0;
                        liveDiffBadge.textContent = 'Extracto: $' + (hasCents ? fmtCOP2.format(extCents / 100) : fmtCOP.format(extCents / 100));
                        return;
                    }

                    const curCents = Number(valDigits) * 100;
                    const diffCents = curCents - extCents;

                    if (diffCents === 0) {
                        liveDiffBadge.className = 'rc-diff-pill rc-num is-exact';
                        liveDiffBadge.textContent = 'Cuadre exacto · $0';
                    } else {
                        const sign = diffCents > 0 ? '+' : '-';
                        const absCents = Math.abs(diffCents);
                        const hasCents = absCents % 100 !== 0;
                        liveDiffBadge.className = 'rc-diff-pill rc-num is-diff';
                        liveDiffBadge.textContent = 'Dif. ' + sign + '$' + (hasCents ? fmtCOP2.format(absCents / 100) : fmtCOP.format(absCents / 100));
                    }
                }

                function setValor(digits) {
                    if (!vVisual || !vReal) return;
                    const clean = String(digits ?? '').replace(/\D/g, '');
                    vReal.value = clean;
                    vVisual.value = clean ? fmtCOP.format(Number(clean)) : '';
                    syncLiveDiff();
                }

                if (vVisual && vReal) {
                    vVisual.addEventListener('input', function (e) {
                        setValor(e.target.value);
                    });
                    syncLiveDiff();
                }

                // Búsqueda automática de código de distrito en tiempo real
                const distritoBaseUrl = "{{ route('recaudo.buscar-distrito', '') }}".replace(/\/+$/, '');

                function setDistritoStatus(mode, text) {
                    if (!distritoStatus) return;
                    if (!mode) {
                        distritoStatus.className = 'rc-dist-status d-none';
                        distritoStatus.textContent = '';
                        return;
                    }
                    distritoStatus.className = 'rc-dist-status is-' + mode;
                    distritoStatus.textContent = text;
                }

                async function buscarDistrito(rawVal) {
                    const doc = String(rawVal ?? '').trim();
                    if (!inputDistrito) return;
                    if (!doc) {
                        inputDistrito.value = '';
                        setDistritoStatus(null, '');
                        return;
                    }

                    if (distAbort) distAbort.abort();
                    distAbort = new AbortController();
                    setDistritoStatus('loading', 'Buscando…');

                    try {
                        const res = await fetch(distritoBaseUrl + '/' + encodeURIComponent(doc), {
                            signal: distAbort.signal,
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) throw new Error('No encontrado');
                        const data = await res.json();
                        if (data && data.cod_dist) {
                            inputDistrito.value = data.cod_dist;
                            setDistritoStatus('ok', 'Distrito ' + data.cod_dist);
                        } else {
                            inputDistrito.value = '';
                            setDistritoStatus('miss', 'Sin distrito');
                        }
                    } catch (err) {
                        if (err.name === 'AbortError') return;
                        inputDistrito.value = '';
                        setDistritoStatus('miss', 'No encontrado');
                    }
                }

                if (inputTercero && inputDistrito) {
                    inputTercero.addEventListener('blur', function () {
                        clearTimeout(distTimer);
                        buscarDistrito(this.value);
                    });

                    inputTercero.addEventListener('input', function () {
                        const val = this.value.trim();
                        clearTimeout(distTimer);
                        if (!val) {
                            inputDistrito.value = '';
                            setDistritoStatus(null, '');
                            return;
                        }
                        if (val.length >= 5) {
                            distTimer = setTimeout(() => buscarDistrito(val), 350);
                        }
                    });
                }

                // Delegación de clics (chips rápidos, copiar, abrir soporte)
                if (root) {
                    root.addEventListener('click', function (e) {
                        const fillValorBtn = e.target.closest('.js-fill-valor');
                        if (fillValorBtn) {
                            setValor(fillValorBtn.dataset.value);
                            if (vVisual) vVisual.focus();
                            return;
                        }

                        const fillTerceroBtn = e.target.closest('.js-fill-tercero');
                        if (fillTerceroBtn && inputTercero) {
                            inputTercero.value = fillTerceroBtn.dataset.value || '';
                            inputTercero.focus();
                            buscarDistrito(inputTercero.value);
                            return;
                        }

                        const copyBtn = e.target.closest('.rc-copy-btn');
                        if (copyBtn) {
                            e.stopPropagation();
                            const text = copyBtn.dataset.copy;
                            if (text && navigator.clipboard) {
                                navigator.clipboard.writeText(text).then(() => {
                                    const ico = copyBtn.querySelector('i');
                                    if (ico) {
                                        ico.className = 'fas fa-check';
                                        copyBtn.classList.add('is-copied');
                                        setTimeout(() => {
                                            ico.className = 'far fa-copy';
                                            copyBtn.classList.remove('is-copied');
                                        }, 1100);
                                    }
                                    showToast(copyBtn.dataset.copyLabel || 'Copiado.');
                                }).catch(() => showToast('No se pudo copiar.', true));
                            }
                            return;
                        }

                        const pdfBtn = e.target.closest('.js-open-soporte');
                        if (pdfBtn) {
                            window.abrirModalSoporte(pdfBtn.dataset.soporteUrl, pdfBtn.dataset.soporteTitle);
                        }
                    });
                }

                // Limpiar estado oculto y badges al resetear
                if (btnReset) {
                    btnReset.addEventListener('click', function () {
                        setTimeout(() => {
                            if (vReal) vReal.value = '';
                            if (inputDistrito) inputDistrito.value = '';
                            setDistritoStatus(null, '');
                            syncLiveDiff();
                        }, 0);
                    });
                }

                // Evitar doble envío y asegurar sincronización final
                if (form && btnSubmit) {
                    form.addEventListener('submit', function () {
                        if (vVisual && vReal) {
                            vReal.value = vVisual.value.replace(/\D/g, '');
                        }
                        btnSubmit.disabled = true;
                        btnSubmit.textContent = 'Registrando…';
                    });
                }
            });
        })();
    </script>
</x-base-layout>
