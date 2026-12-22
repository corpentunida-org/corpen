<x-base-layout>
    @include('partials.contabilidad-recaudo-sidebar')
    @php
        // Buscamos el comprobante de cartera vinculado a este extracto
        $comprobante = \App\Models\Cartera\CarComprobantePago::with(['user', 'obligacion', 'tercero', 'interaccion'])
            ->whereJsonContains('id_transaccion_bancaria', $extracto->id_transaccion)
            ->orWhereJsonContains('id_transaccion_bancaria', (string) $extracto->id_transaccion)
            ->first();

        // Configuración visual del estado (paleta pastel)
        $estadoConfig = match($extracto->estado_conciliacion) {
            'Conciliado_Auto'   => ['tone' => 'mint',  'icon' => 'fa-robot',        'text' => 'Pago identificado automáticamente'],
            'Conciliado_Manual' => ['tone' => 'sky',   'icon' => 'fa-user-check',   'text' => 'Pago identificado manualmente'],
            'Pendiente'         => ['tone' => 'peach', 'icon' => 'fa-clock',        'text' => 'Pendiente de identificar'],
            'Anulado'           => ['tone' => 'rose',  'icon' => 'fa-times-circle', 'text' => 'Anulado'],
            default             => ['tone' => 'slate', 'icon' => 'fa-question',     'text' => 'Desconocido']
        };

        $cuentaObj = $extracto->cuentaBancaria;
        $bancoNombre = optional($cuentaObj)->banco ?? 'N/A';
        $numeroCuenta = optional($cuentaObj)->numero_cuenta ?? '';
        $fechaMov = $extracto->fecha_movimiento;
        $fechaFmt = $fechaMov ? $fechaMov->format('d/m/Y · H:i') : '—';
        $fechaCorta = $fechaMov ? $fechaMov->format('d M, Y') : 'Sin fecha';

        $montoBanco = (float) $extracto->valor_ingreso;
        $montoBancoClean = number_format($montoBanco, 0, '', '');

        $refCedulaRaw = trim((string) ($extracto->referencia_cedula ?? ''));
        $refCedulaNorm = preg_replace('/\D+/', '', $refCedulaRaw);

        $terceroCod = $comprobante ? trim((string) ($comprobante->cod_ter_MaeTerceros ?? '')) : '';
        $terceroNorm = preg_replace('/\D+/', '', $terceroCod);
        $terceroNombre = $comprobante ? trim((string) (optional($comprobante->tercero)->nombre_completo ?? '')) : '';
        $cedulaCoincide = $comprobante
            && strlen($refCedulaNorm) >= 5
            && strlen($terceroNorm) >= 5
            && $refCedulaNorm === $terceroNorm;

        $hasSoporte = $comprobante && !empty($comprobante->url_archivo) && $comprobante->url_archivo !== '#';

        // Comparativa opcional si el comprobante expone monto_pagado
        $tieneMontoCartera = $comprobante && isset($comprobante->monto_pagado);
        $montoCartera = $tieneMontoCartera ? (float) $comprobante->monto_pagado : null;
        $diffCents = $tieneMontoCartera
            ? (int) round($montoCartera * 100) - (int) round($montoBanco * 100)
            : null;
        $diffAbs = $diffCents !== null ? abs($diffCents) / 100 : 0;
        $diffDec = ($diffCents !== null && $diffCents % 100 !== 0) ? 2 : 0;
    @endphp

    <div class="ft-shell flex-grow-1 d-flex flex-column py-3 px-3 px-lg-4" id="ftRoot">

        {{-- ========================================================== --}}
        {{-- 1. BARRA SUPERIOR COMPACTA                                 --}}
        {{-- ========================================================== --}}
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <a href="{{ route('contabilidad.extractos.index') }}"
                   class="ft-icon-btn"
                   aria-label="Volver a Extractos Bancarios"
                   data-bs-toggle="tooltip"
                   title="Volver a Extractos Bancarios">
                    <i class="fas fa-arrow-left"></i>
                </a>

                <span class="ft-brand-icon" aria-hidden="true">
                    <i class="fas fa-file-invoice"></i>
                </span>

                <div class="d-flex align-items-center gap-2 flex-wrap min-w-0">
                    <h1 class="ft-title m-0 text-truncate">Ficha Técnica de Transacción</h1>
                    <button type="button"
                            class="ft-id-chip ft-num ft-copy-btn"
                            data-copy="{{ $extracto->id_transaccion }}"
                            data-copy-label="ID #{{ $extracto->id_transaccion }} copiado"
                            data-bs-toggle="tooltip"
                            title="Copiar ID del sistema">
                        #{{ $extracto->id_transaccion }}
                        <i class="far fa-copy ms-1" style="font-size: 9px;"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="ft-status-badge is-{{ $estadoConfig['tone'] }}">
                    <i class="fas {{ $estadoConfig['icon'] }}" style="font-size: 10px;"></i>
                    {{ $estadoConfig['text'] }}
                </span>

                @if($comprobante)
                    <a href="{{ route('recaudo.imputaciones.create', ['id_transaccion' => $extracto->id_transaccion]) }}"
                       class="ft-btn-mint">
                        <i class="fas fa-file-invoice-dollar me-1"></i>Hacer recibo
                    </a>
                @else
                    <a href="{{ route('contabilidad.extractos.conciliacion', ['search' => $extracto->hash_transaccion]) }}"
                       class="ft-btn-sky-solid">
                        <i class="fas fa-compress-arrows-alt me-1"></i>Identificación de pagos
                    </a>
                @endif
            </div>
        </header>

        {{-- ========================================================== --}}
        {{-- 2. CINTA DE TRAZABILIDAD (3 HITOS)                         --}}
        {{-- ========================================================== --}}
        <section class="ft-trace-bar mb-3" aria-label="Estado del ciclo de la transacción">
            <div class="ft-trace-step is-done">
                <span class="ft-trace-dot"><i class="fas fa-check"></i></span>
                <div class="min-w-0">
                    <div class="ft-trace-title">Extracto bancario</div>
                    <div class="ft-trace-sub ft-num text-truncate">{{ $fechaCorta }} · {{ $bancoNombre }}</div>
                </div>
            </div>

            <span class="ft-trace-line {{ $comprobante ? 'is-done' : '' }}" aria-hidden="true"></span>

            <div class="ft-trace-step {{ $comprobante ? 'is-done' : 'is-pending' }}">
                <span class="ft-trace-dot">
                    <i class="fas {{ $comprobante ? 'fa-check' : 'fa-clock' }}"></i>
                </span>
                <div class="min-w-0">
                    <div class="ft-trace-title">Vinculación cartera</div>
                    <div class="ft-trace-sub text-truncate">
                        @if($comprobante)
                            Tercero {{ $terceroCod ?: 'identificado' }}
                        @else
                            Pendiente en mesa de identificación
                        @endif
                    </div>
                </div>
            </div>

            <span class="ft-trace-line {{ $hasSoporte ? 'is-done' : '' }}" aria-hidden="true"></span>

            <div class="ft-trace-step {{ $hasSoporte ? 'is-done' : ($comprobante ? 'is-warn' : '') }}">
                <span class="ft-trace-dot">
                    <i class="fas {{ $hasSoporte ? 'fa-check' : ($comprobante ? 'fa-exclamation' : 'fa-minus') }}"></i>
                </span>
                <div class="min-w-0">
                    <div class="ft-trace-title">Soporte documental</div>
                    <div class="ft-trace-sub text-truncate">
                        @if($hasSoporte)
                            Archivo disponible en S3
                        @elseif($comprobante)
                            Comprobante sin archivo adjunto
                        @else
                            A la espera de vinculación
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ========================================================== --}}
        {{-- 3. PANELES SIMÉTRICOS: ORIGEN (IZQ) | CARTERA (DER)        --}}
        {{-- ========================================================== --}}
        <div class="row g-3 flex-grow-1 align-items-stretch">

            {{-- ------------------------------------------------------ --}}
            {{-- COLUMNA IZQUIERDA: ORIGEN BANCARIO                     --}}
            {{-- ------------------------------------------------------ --}}
            <div class="col-lg-6 d-flex">
                <section class="ft-pane flex-grow-1 d-flex flex-column">
                    <div class="ft-pane-head">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="ft-pane-icon is-sky" aria-hidden="true">
                                <i class="fas fa-university"></i>
                            </span>
                            <span class="ft-pane-title">Origen bancario</span>
                        </div>
                        <span class="ft-tag-sky ft-num">{{ $fechaCorta }}</span>
                    </div>

                    <div class="p-3 p-md-4 flex-grow-1 d-flex flex-column gap-3">
                        {{-- Importe recibido --}}
                        <div class="ft-received-box">
                            <div class="min-w-0">
                                <div class="ft-micro-upper is-mint">Importe recibido</div>
                                <div class="ft-received-val ft-num">$ {{ number_format($montoBanco, 2, ',', '.') }}</div>
                            </div>
                            <button type="button"
                                    class="ft-quick-chip is-mint ft-copy-btn"
                                    data-copy="{{ $montoBancoClean }}"
                                    data-copy-label="Valor copiado: ${{ number_format($montoBanco, 0, ',', '.') }}"
                                    title="Copiar valor numérico sin formato">
                                <i class="far fa-copy me-1"></i>Copiar
                            </button>
                        </div>

                        {{-- Grilla de metadatos bancarios --}}
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="ft-meta-k">Entidad financiera</div>
                                <div class="ft-meta-v text-truncate" title="{{ $bancoNombre }}">{{ $bancoNombre }}</div>
                            </div>

                            <div class="col-sm-6">
                                <div class="ft-meta-k">Número de cuenta</div>
                                <div class="d-flex align-items-center gap-1 min-w-0">
                                    <span class="ft-meta-v ft-num text-truncate">{{ $numeroCuenta !== '' ? $numeroCuenta : 'N/A' }}</span>
                                    @if($numeroCuenta !== '')
                                        <button type="button"
                                                class="ft-inline-copy ft-copy-btn"
                                                data-copy="{{ $numeroCuenta }}"
                                                data-copy-label="Número de cuenta copiado"
                                                aria-label="Copiar número de cuenta"
                                                title="Copiar cuenta">
                                            <i class="far fa-copy"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <div class="ft-meta-k">Fecha de acreditación</div>
                                <div class="ft-meta-v ft-num">{{ $fechaFmt }}</div>
                            </div>

                            <div class="col-sm-6">
                                <div class="ft-meta-k">Referencia cédula (banco)</div>
                                <div class="d-flex align-items-center gap-1 min-w-0">
                                    <span class="ft-meta-v is-sky ft-num text-truncate">
                                        {{ $refCedulaRaw !== '' ? $refCedulaRaw : 'Sin referencia' }}
                                    </span>
                                    @if($refCedulaRaw !== '')
                                        <button type="button"
                                                class="ft-inline-copy ft-copy-btn"
                                                data-copy="{{ $refCedulaRaw }}"
                                                data-copy-label="Referencia copiada"
                                                aria-label="Copiar referencia de cédula"
                                                title="Copiar referencia">
                                            <i class="far fa-copy"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="ft-meta-k">Oficina de origen</div>
                                <div class="ft-meta-v">{{ $extracto->referencia_oficina ?: 'No especificada' }}</div>
                            </div>
                        </div>

                        {{-- Hash criptográfico (anclado abajo) --}}
                        <div class="mt-auto pt-2 ft-top-rule">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="ft-meta-k m-0">Hash criptográfico de transacción</span>
                                <span class="ft-micro">Antiduplicados</span>
                            </div>
                            <div class="ft-hash-row">
                                <code class="ft-hash text-break flex-grow-1">{{ $extracto->hash_transaccion }}</code>
                                <button type="button"
                                        class="ft-icon-btn ft-icon-btn-xs ft-copy-btn"
                                        data-copy="{{ $extracto->hash_transaccion }}"
                                        data-copy-label="Hash copiado al portapapeles"
                                        aria-label="Copiar hash"
                                        data-bs-toggle="tooltip"
                                        title="Copiar hash">
                                    <i class="far fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ------------------------------------------------------ --}}
            {{-- COLUMNA DERECHA: VINCULACIÓN CARTERA                   --}}
            {{-- ------------------------------------------------------ --}}
            <div class="col-lg-6 d-flex">
                <section class="ft-pane flex-grow-1 d-flex flex-column">
                    <div class="ft-pane-head">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="ft-pane-icon is-lav" aria-hidden="true">
                                <i class="fas fa-project-diagram"></i>
                            </span>
                            <span class="ft-pane-title">Vinculación cartera</span>
                        </div>
                        @if($comprobante)
                            <span class="ft-status-badge is-mint">
                                <i class="fas fa-link" style="font-size: 9px;"></i>Vinculado
                            </span>
                        @else
                            <span class="ft-status-badge is-rose">
                                <i class="fas fa-unlink" style="font-size: 9px;"></i>Sin vincular
                            </span>
                        @endif
                    </div>

                    <div class="p-3 p-md-4 flex-grow-1 d-flex flex-column">
                        @if($comprobante)
                            <div class="d-flex flex-column gap-3 flex-grow-1">
                                {{-- Comparativa rápida Banco vs Cartera (si existe monto_pagado) --}}
                                @if($tieneMontoCartera)
                                    <div class="ft-compare-box {{ $diffCents === 0 ? 'is-exact' : 'is-diff' }}">
                                        <div class="min-w-0">
                                            <div class="ft-micro-upper {{ $diffCents === 0 ? 'is-mint' : 'is-peach' }}">
                                                Valor registrado en cartera
                                            </div>
                                            <div class="ft-compare-val ft-num">$ {{ number_format($montoCartera, 2, ',', '.') }}</div>
                                        </div>
                                        <span class="ft-diff-pill ft-num {{ $diffCents === 0 ? 'is-exact' : 'is-diff' }}">
                                            @if($diffCents === 0)
                                                <i class="fas fa-check me-1" style="font-size: 9px;"></i>Cuadre exacto
                                            @else
                                                Dif. {{ $diffCents > 0 ? '+' : '-' }}${{ number_format($diffAbs, $diffDec, ',', '.') }}
                                            @endif
                                        </span>
                                    </div>
                                @endif

                                {{-- Tercero y Obligación --}}
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <div class="ft-meta-k">Tercero identificado (Mae)</div>
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <span class="ft-meta-v ft-num">{{ $terceroCod ?: '—' }}</span>
                                            @if($terceroCod !== '')
                                                <button type="button"
                                                        class="ft-inline-copy ft-copy-btn"
                                                        data-copy="{{ $terceroCod }}"
                                                        data-copy-label="Documento del tercero copiado"
                                                        aria-label="Copiar documento del tercero"
                                                        title="Copiar documento">
                                                    <i class="far fa-copy"></i>
                                                </button>
                                            @endif
                                            @if($cedulaCoincide)
                                                <span class="ft-tag-lav" data-bs-toggle="tooltip" title="Coincide con la referencia de cédula del banco">
                                                    C.C. coincide
                                                </span>
                                            @endif
                                        </div>
                                        @if($terceroNombre !== '')
                                            <div class="ft-micro text-truncate mt-1" title="{{ $terceroNombre }}">{{ $terceroNombre }}</div>
                                        @endif
                                    </div>

                                    <div class="col-sm-6">
                                        <div class="ft-meta-k">Línea / obligación</div>
                                        <div class="ft-meta-v is-sky text-truncate" title="{{ optional($comprobante->obligacion)->nombre ?? 'N/A' }}">
                                            {{ optional($comprobante->obligacion)->nombre ?? 'N/A' }}
                                        </div>
                                    </div>
                                </div>

                                {{-- Mini-grid: Cuota / PR / CCO --}}
                                <div class="ft-mini-grid">
                                    <div class="ft-mini-cell">
                                        <span class="ft-meta-k">Cuota N.°</span>
                                        <span class="ft-meta-v ft-num">{{ $comprobante->numero_cuota ?? 'N/A' }}</span>
                                    </div>
                                    <div class="ft-mini-cell">
                                        <span class="ft-meta-k">PR</span>
                                        <span class="ft-meta-v ft-num">{{ $comprobante->pr ?? '0' }}</span>
                                    </div>
                                    <div class="ft-mini-cell">
                                        <span class="ft-meta-k">CCO</span>
                                        <span class="ft-meta-v ft-num">{{ $comprobante->cco ?? '0' }}</span>
                                    </div>
                                </div>

                                {{-- Usuario gestor y Tipo de pago --}}
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <div class="ft-meta-k">Usuario gestor</div>
                                        <div class="ft-meta-v text-truncate" title="{{ optional($comprobante->user)->name ?? 'Sistema' }}">
                                            <i class="fas fa-user-tie me-1 ft-ico-muted"></i>{{ optional($comprobante->user)->name ?? 'Sistema' }}
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="ft-meta-k">Tipo de pago</div>
                                        <div>
                                            <span class="ft-tag-lav text-uppercase">
                                                {{ $comprobante->tipo_pago ?? 'N/A' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Observaciones --}}
                                <div>
                                    <div class="ft-meta-k mb-1">Observaciones de cartera</div>
                                    <div class="ft-obs">
                                        {{ $comprobante->observacion ?: 'No se registraron observaciones durante la identificación de pagos.' }}
                                    </div>
                                </div>

                                {{-- Soporte Documental (anclado abajo) --}}
                                <div class="mt-auto pt-2 ft-top-rule">
                                    @if($hasSoporte)
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button"
                                                    class="ft-btn-rose flex-grow-1 js-open-soporte"
                                                    data-soporte-url="{{ $comprobante->url_archivo }}"
                                                    data-soporte-title="Soporte de {{ $terceroCod ?: 'Pago' }}">
                                                <i class="fas fa-file-pdf me-2"></i>Ver soporte documental original
                                            </button>
                                            <a href="{{ $comprobante->url_archivo }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="ft-icon-btn"
                                               style="height: 36px; width: 36px;"
                                               aria-label="Abrir soporte en pestaña nueva"
                                               data-bs-toggle="tooltip"
                                               title="Abrir en pestaña nueva">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </div>
                                    @else
                                        <div class="ft-warn-strip d-flex align-items-start gap-2">
                                            <i class="fas fa-exclamation-triangle mt-1 flex-shrink-0" aria-hidden="true"></i>
                                            <div>
                                                <div class="ft-warn-title">Sin soporte físico</div>
                                                <div class="ft-warn-sub">Este comprobante no tiene un archivo adjunto en S3.</div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @else
                            {{-- Estado vacío (pago no identificado) --}}
                            <div class="ft-empty flex-grow-1 d-flex flex-column align-items-center justify-content-center text-center py-4">
                                <span class="ft-empty-ico is-peach mb-3">
                                    <i class="fas fa-inbox"></i>
                                </span>
                                <h2 class="ft-empty-title mb-1">Movimiento no procesado</h2>
                                <p class="ft-empty-sub mb-3">
                                    Este extracto bancario sigue en la mesa de identificación. Aún no tiene un comprobante de pago vinculado en cartera.
                                </p>

                                <div class="d-flex flex-wrap justify-content-center gap-2">
                                    <a href="{{ route('contabilidad.extractos.conciliacion', ['search' => $extracto->hash_transaccion]) }}"
                                       class="ft-btn-sky-solid">
                                        <i class="fas fa-compress-arrows-alt me-1"></i>Identificación de pagos
                                    </a>

                                    @if($refCedulaRaw !== '')
                                        <a href="{{ route('contabilidad.extractos.conciliacion', ['search' => $refCedulaRaw]) }}"
                                           class="ft-btn-ghost">
                                            Buscar por C.C.
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- 4. MODAL VISOR DE SOPORTES S3                                  --}}
    {{-- ============================================================== --}}
    <div class="modal fade" id="modalVisorSoporte" tabindex="-1" aria-labelledby="visorSoporteTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content ft-modal">
                <div class="modal-header ft-modal-head">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="ft-pdf-badge"><i class="fas fa-file-pdf"></i></span>
                        <h2 id="visorSoporteTitulo" class="ft-modal-title m-0 text-truncate">Soporte documental</h2>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="#"
                           id="btnDescargarSoporte"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="ft-btn-sky"
                           data-bs-toggle="tooltip"
                           title="Abrir en pestaña nueva">
                            <i class="fas fa-external-link-alt me-1"></i>Abrir externo
                        </a>
                        <button type="button" class="btn-close ft-btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                </div>
                <div class="modal-body p-0 position-relative ft-iframe-wrap">
                    <div id="iframe-loader" class="ft-iframe-loader">
                        <span class="ft-pulse-dot"></span>
                        <span>Cargando documento…</span>
                    </div>
                    <iframe id="visorSoporteFrame" src="" class="w-100 h-100 border-0 position-relative" style="z-index: 2;"></iframe>
                </div>
            </div>
        </div>
    </div>

    {{-- Toast minimalista pastel --}}
    <div id="ftToast" class="ft-toast" role="status" aria-live="polite" aria-hidden="true"></div>

    @push('scripts')
    <style>
        /* ========================================================== */
        /* PALETA PASTEL SERENA · COMPACTA · ALTO CONTRASTE           */
        /* ========================================================== */
        .ft-shell {
            color-scheme: light;

            --ft-bg: #f6f7fa;
            --ft-surface: #ffffff;
            --ft-border: #e3e7ee;
            --ft-border-2: #cbd5e1;

            --ft-ink: #1e293b;
            --ft-ink-2: #475569;
            --ft-ink-3: #586577;

            /* Pastel Cielo */
            --ft-sky-bg: #e8f1ff;
            --ft-sky-bdr: #b8d1f7;
            --ft-sky-ink: #1e468a;
            --ft-sky-solid: #2b5cb0;

            /* Pastel Menta */
            --ft-mint-bg: #e6f6ee;
            --ft-mint-bdr: #abdcc4;
            --ft-mint-ink: #145c3e;
            --ft-mint-solid: #1f7a55;
            --ft-mint-dot: #2e9c6f;

            /* Pastel Lavanda */
            --ft-lav-bg: #efeafd;
            --ft-lav-bdr: #c8bbf2;
            --ft-lav-ink: #44327c;

            /* Pastel Durazno */
            --ft-peach-bg: #fdf0e6;
            --ft-peach-bdr: #e8c09d;
            --ft-peach-ink: #803f14;
            --ft-peach-solid: #b35c1e;

            /* Pastel Rosa */
            --ft-rose-bg: #fceef0;
            --ft-rose-bdr: #f2c4cb;
            --ft-rose-ink: #9b2638;

            background-color: var(--ft-bg);
            color: var(--ft-ink);
            min-height: 92vh;
            font-size: 12.5px;
        }

        .ft-num { font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
        .ft-ico-muted { color: var(--ft-ink-3); font-size: 11px; }
        .ft-top-rule { border-top: 1px solid var(--ft-border); }

        /* Tooltip legible */
        .ft-tooltip .tooltip-inner {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px;
            border-radius: 7px;
            padding: 5px 9px;
        }
        .ft-tooltip .tooltip-arrow::before {
            border-top-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        /* Header */
        .ft-brand-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--ft-sky-bg);
            border: 1px solid var(--ft-sky-bdr);
            color: var(--ft-sky-ink);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ft-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--ft-ink);
        }
        .ft-id-chip {
            display: inline-flex;
            align-items: center;
            background: var(--ft-lav-bg);
            color: var(--ft-lav-ink);
            border: 1px solid var(--ft-lav-bdr);
            border-radius: 6px;
            padding: 2px 8px;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.13s ease;
        }
        .ft-id-chip:hover { background: #e3dbfa; }

        /* Tags & Status Badges */
        .ft-tag-sky, .ft-tag-lav {
            display: inline-flex;
            align-items: center;
            font-size: 0.62rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 5px;
            letter-spacing: 0.02em;
            flex-shrink: 0;
            white-space: nowrap;
        }
        .ft-tag-sky { background: var(--ft-sky-bg); color: var(--ft-sky-ink); border: 1px solid var(--ft-sky-bdr); }
        .ft-tag-lav { background: var(--ft-lav-bg); color: var(--ft-lav-ink); border: 1px solid var(--ft-lav-bdr); }

        .ft-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 0.68rem;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .ft-status-badge.is-mint { background: var(--ft-mint-bg); color: var(--ft-mint-ink); border-color: var(--ft-mint-bdr); }
        .ft-status-badge.is-sky { background: var(--ft-sky-bg); color: var(--ft-sky-ink); border-color: var(--ft-sky-bdr); }
        .ft-status-badge.is-peach { background: var(--ft-peach-bg); color: var(--ft-peach-ink); border-color: var(--ft-peach-bdr); }
        .ft-status-badge.is-rose { background: var(--ft-rose-bg); color: var(--ft-rose-ink); border-color: var(--ft-rose-bdr); }
        .ft-status-badge.is-slate { background: #f1f5f9; color: var(--ft-ink-2); border-color: var(--ft-border-2); }

        /* Cinta de trazabilidad */
        .ft-trace-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--ft-surface);
            border: 1px solid var(--ft-border);
            border-radius: 10px;
            padding: 0.62rem 0.95rem;
        }
        .ft-trace-step {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            flex: 1 1 0;
        }
        .ft-trace-dot {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #f1f5f9;
            border: 1px solid var(--ft-border-2);
            color: var(--ft-ink-3);
            font-size: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ft-trace-step.is-done .ft-trace-dot {
            background: var(--ft-mint-bg);
            border-color: var(--ft-mint-bdr);
            color: var(--ft-mint-ink);
        }
        .ft-trace-step.is-pending .ft-trace-dot,
        .ft-trace-step.is-warn .ft-trace-dot {
            background: var(--ft-peach-bg);
            border-color: var(--ft-peach-bdr);
            color: var(--ft-peach-ink);
        }
        .ft-trace-title {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--ft-ink);
            line-height: 1.2;
        }
        .ft-trace-sub {
            font-size: 0.65rem;
            color: var(--ft-ink-3);
            line-height: 1.25;
        }
        .ft-trace-line {
            width: 36px;
            height: 1.5px;
            background: var(--ft-border-2);
            flex-shrink: 0;
        }
        .ft-trace-line.is-done { background: var(--ft-mint-dot); }

        @media (max-width: 767.98px) {
            .ft-trace-bar { flex-direction: column; align-items: stretch; gap: 8px; }
            .ft-trace-line { display: none; }
        }

        /* Paneles */
        .ft-pane {
            background: var(--ft-surface);
            border: 1px solid var(--ft-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .ft-pane-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.56rem 0.9rem;
            border-bottom: 1px solid var(--ft-border);
            background: var(--ft-surface);
        }
        .ft-pane-icon {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ft-pane-icon.is-sky { background: var(--ft-sky-bg); color: var(--ft-sky-ink); border: 1px solid var(--ft-sky-bdr); }
        .ft-pane-icon.is-lav { background: var(--ft-lav-bg); color: var(--ft-lav-ink); border: 1px solid var(--ft-lav-bdr); }
        .ft-pane-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--ft-ink);
        }

        /* Botones */
        .ft-btn-sky {
            background: var(--ft-sky-bg);
            color: var(--ft-sky-ink);
            border: 1px solid var(--ft-sky-bdr);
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
        .ft-btn-sky:hover { background: #d8e7ff; border-color: #93b8f3; color: var(--ft-sky-ink); }

        .ft-btn-sky-solid {
            background: var(--ft-sky-solid);
            color: #ffffff;
            border: 1px solid var(--ft-sky-solid);
            border-radius: 7px;
            height: 32px;
            padding: 0 0.9rem;
            font-size: 0.73rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: filter 0.14s ease;
        }
        .ft-btn-sky-solid:hover { filter: brightness(0.92); color: #ffffff; }

        .ft-btn-mint {
            background: var(--ft-mint-solid);
            color: #ffffff;
            border: 1px solid var(--ft-mint-solid);
            border-radius: 7px;
            height: 32px;
            padding: 0 0.88rem;
            font-size: 0.73rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: filter 0.14s ease;
        }
        .ft-btn-mint:hover { filter: brightness(0.92); color: #ffffff; }

        .ft-btn-ghost {
            background: var(--ft-surface);
            color: var(--ft-ink);
            border: 1px solid var(--ft-border-2);
            border-radius: 7px;
            height: 32px;
            padding: 0 0.8rem;
            font-size: 0.73rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.14s ease;
        }
        .ft-btn-ghost:hover { background: #eef2f6; border-color: #94a3b8; color: var(--ft-ink); }

        .ft-btn-rose {
            background: var(--ft-rose-bg);
            color: var(--ft-rose-ink);
            border: 1px solid var(--ft-rose-bdr);
            border-radius: 8px;
            height: 36px;
            padding: 0 0.95rem;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .ft-btn-rose:hover { background: #f8dce0; border-color: #e49aa5; }

        .ft-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 7px;
            background: var(--ft-surface);
            border: 1px solid var(--ft-border-2);
            color: var(--ft-ink-2);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.14s ease;
            flex-shrink: 0;
        }
        .ft-icon-btn:hover { background: #eef2f6; color: var(--ft-ink); border-color: #94a3b8; }
        .ft-icon-btn-xs { width: 28px; height: 28px; font-size: 11px; }

        /* Cajas de monto y comparativa */
        .ft-received-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: var(--ft-mint-bg);
            border: 1px solid var(--ft-mint-bdr);
            border-radius: 9px;
            padding: 0.78rem 0.95rem;
        }
        .ft-received-val {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--ft-ink);
            line-height: 1.15;
            letter-spacing: -0.02em;
        }

        .ft-compare-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-radius: 9px;
            padding: 0.65rem 0.9rem;
            border: 1px solid transparent;
        }
        .ft-compare-box.is-exact {
            background: var(--ft-mint-bg);
            border-color: var(--ft-mint-bdr);
        }
        .ft-compare-box.is-diff {
            background: var(--ft-peach-bg);
            border-color: var(--ft-peach-bdr);
        }
        .ft-compare-val {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--ft-ink);
            line-height: 1.2;
        }

        .ft-diff-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 2px 9px;
            font-size: 0.66rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .ft-diff-pill.is-exact {
            background: var(--ft-mint-solid);
            color: #ffffff;
        }
        .ft-diff-pill.is-diff {
            background: #ffffff;
            color: var(--ft-peach-ink);
            border: 1px solid var(--ft-peach-bdr);
        }

        .ft-quick-chip {
            background: #ffffff;
            color: var(--ft-mint-ink);
            border: 1px solid var(--ft-mint-bdr);
            border-radius: 999px;
            padding: 2px 9px;
            font-size: 0.65rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.13s ease;
        }
        .ft-quick-chip:hover { background: #d9f3e5; }

        /* Metadatos */
        .ft-micro-upper {
            font-size: 0.61rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .ft-micro-upper.is-mint { color: var(--ft-mint-ink); }
        .ft-micro-upper.is-peach { color: var(--ft-peach-ink); }
        .ft-micro { font-size: 0.66rem; color: var(--ft-ink-3); line-height: 1.3; }

        .ft-meta-k {
            font-size: 0.61rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--ft-ink-3);
            margin-bottom: 2px;
        }
        .ft-meta-v {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--ft-ink);
            line-height: 1.3;
        }
        .ft-meta-v.is-sky { color: var(--ft-sky-ink); }

        .ft-inline-copy {
            background: transparent;
            border: none;
            color: var(--ft-ink-3);
            font-size: 11px;
            padding: 0 3px;
            cursor: pointer;
            transition: color 0.12s ease;
            flex-shrink: 0;
        }
        .ft-inline-copy:hover { color: var(--ft-sky-ink); }
        .ft-copy-btn.is-copied { color: var(--ft-mint-ink) !important; }

        /* Hash */
        .ft-hash-row {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--ft-bg);
            border: 1px solid var(--ft-border);
            border-radius: 8px;
            padding: 0.45rem 0.62rem;
        }
        .ft-hash {
            font-size: 0.7rem;
            color: var(--ft-ink);
            background: transparent;
            padding: 0;
            line-height: 1.4;
        }

        /* Mini-grid Cuota / PR / CCO */
        .ft-mini-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }
        .ft-mini-cell {
            background: var(--ft-bg);
            border: 1px solid var(--ft-border);
            border-radius: 7px;
            padding: 0.45rem 0.65rem;
            display: flex;
            flex-direction: column;
        }

        /* Observaciones y Advertencia */
        .ft-obs {
            font-size: 0.74rem;
            color: var(--ft-ink-2);
            background: var(--ft-bg);
            border: 1px solid var(--ft-border);
            border-radius: 7px;
            padding: 0.55rem 0.72rem;
            font-style: italic;
            line-height: 1.42;
        }
        .ft-warn-strip {
            background: var(--ft-peach-bg);
            border: 1px dashed var(--ft-peach-bdr);
            color: var(--ft-peach-ink);
            border-radius: 8px;
            padding: 0.55rem 0.75rem;
        }
        .ft-warn-title { font-size: 0.74rem; font-weight: 700; line-height: 1.25; }
        .ft-warn-sub { font-size: 0.68rem; color: var(--ft-peach-ink); opacity: 0.9; }

        /* Estado vacío */
        .ft-empty-ico {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }
        .ft-empty-ico.is-peach {
            background: var(--ft-peach-bg);
            color: var(--ft-peach-ink);
            border: 1px solid var(--ft-peach-bdr);
        }
        .ft-empty-title { font-size: 0.9rem; font-weight: 700; color: var(--ft-ink); }
        .ft-empty-sub { font-size: 0.75rem; color: var(--ft-ink-2); max-width: 340px; line-height: 1.45; }

        /* Modal Visor de Soportes */
        .ft-modal {
            border: 1px solid var(--ft-border);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 18px 44px rgba(30, 41, 59, 0.18);
        }
        .ft-modal-head {
            padding: 0.7rem 1rem;
            border-bottom: 1px solid var(--ft-border);
            background: var(--ft-surface);
        }
        .ft-modal-title { font-size: 0.9rem; font-weight: 700; color: var(--ft-ink); }
        .ft-pdf-badge {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: var(--ft-rose-bg);
            border: 1px solid var(--ft-rose-bdr);
            color: var(--ft-rose-ink);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }
        .ft-btn-close { filter: none !important; opacity: 0.7; }
        .ft-btn-close:hover { opacity: 1; }
        .ft-iframe-wrap { height: 76vh; background: #eef2f6; }
        .ft-iframe-loader {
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
            color: var(--ft-ink-2);
        }
        .ft-pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--ft-sky-solid);
            animation: ftPulse 1s ease-in-out infinite;
        }
        @keyframes ftPulse {
            0%, 100% { opacity: 0.35; transform: scale(0.9); }
            50% { opacity: 1; transform: scale(1.1); }
        }

        /* Toast pastel */
        .ft-toast {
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
        .ft-toast.is-visible { opacity: 1; transform: translateY(0); }
        .ft-toast.is-error { background: var(--ft-rose-ink); }
    </style>

    <script>
        (function () {
            let modalVisor = null;
            let toastTimer = null;

            document.addEventListener('DOMContentLoaded', function () {
                const root = document.getElementById('ftRoot');
                const toastEl = document.getElementById('ftToast');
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
                            customClass: 'ft-tooltip'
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
                        if (iframeEl.getAttribute('src')) {
                            iframeLoader.style.display = 'none';
                        }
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
                    if (!text || !navigator.clipboard) {
                        showToast('No se pudo copiar.', true);
                        return;
                    }
                    navigator.clipboard.writeText(text).then(() => {
                        showToast(label || 'Copiado al portapapeles.');
                    }).catch(() => showToast('No se pudo copiar.', true));
                };

                // Delegación de clics (copiado y apertura de soporte)
                if (root) {
                    root.addEventListener('click', function (e) {
                        const pdfBtn = e.target.closest('.js-open-soporte');
                        if (pdfBtn) {
                            window.abrirModalSoporte(pdfBtn.dataset.soporteUrl, pdfBtn.dataset.soporteTitle);
                            return;
                        }

                        const copyBtn = e.target.closest('.ft-copy-btn');
                        if (copyBtn) {
                            const text = copyBtn.dataset.copy;
                            if (!text || !navigator.clipboard) {
                                showToast('No se pudo copiar.', true);
                                return;
                            }
                            navigator.clipboard.writeText(text).then(() => {
                                const ico = copyBtn.querySelector('i.fa-copy');
                                if (ico) {
                                    ico.classList.remove('far', 'fa-copy');
                                    ico.classList.add('fas', 'fa-check');
                                    copyBtn.classList.add('is-copied');
                                    setTimeout(() => {
                                        ico.classList.remove('fas', 'fa-check');
                                        ico.classList.add('far', 'fa-copy');
                                        copyBtn.classList.remove('is-copied');
                                    }, 1100);
                                }
                                showToast(copyBtn.dataset.copyLabel || 'Copiado al portapapeles.');
                            }).catch(() => showToast('No se pudo copiar.', true));
                        }
                    });
                }
            });
        })();
    </script>
    @endpush
</x-base-layout>
