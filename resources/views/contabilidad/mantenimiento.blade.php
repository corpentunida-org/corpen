{{-- View: resources/views/contabilidad/mantenimiento.blade.php --}}
<x-base-layout>
    @include('partials.contabilidad-recaudo-sidebar')

    <div class="mn-shell flex-grow-1 d-flex flex-column py-3 px-3 px-lg-4" id="mnRoot">

        {{-- ========================================================== --}}
        {{-- 1. BARRA SUPERIOR COMPACTA DE SEGURIDAD                    --}}
        {{-- ========================================================== --}}
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="mn-brand-icon" aria-hidden="true">
                    <i class="bi bi-shield-lock"></i>
                </span>

                <h1 class="mn-title m-0 text-truncate">Sistema en Mantenimiento</h1>

                <span class="mn-status-pill {{ $mtActivo ? 'is-rose' : 'is-mint' }}">
                    <span class="mn-dot {{ $mtActivo ? 'is-rose is-soft-pulse' : 'is-mint' }}"></span>
                    {{ $mtActivo ? 'Mantenimiento activo' : 'Mantenimiento inactivo' }}
                </span>
            </div>

            @if(!$mtActivo)
                <a href="{{ route('contabilidad.sincronizar.index') }}" class="mn-btn-ghost mn-btn-xs">
                    <i class="bi bi-arrow-left-right me-1"></i>Sincronizar datos
                </a>
            @endif
        </header>

        <main class="flex-grow-1 d-flex align-items-center py-3 py-lg-4">
            <section class="mn-pane w-100" aria-labelledby="mnControlTitle">
                <div class="mn-pane-head flex-wrap gap-2">
                    <h2 class="mn-pane-title m-0" id="mnControlTitle">Control de acceso</h2>
                    <span class="mn-pane-meta">Módulo Contabilidad</span>
                </div>

                <div class="p-3 p-md-4">
                    @if(session('success'))
                        <div class="mn-alert is-mint mb-3" role="status">{{ session('success') }}</div>
                    @endif

                    @error('estado')
                        <div class="mn-alert is-rose mb-3" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="mn-state-card {{ $mtActivo ? 'is-active' : '' }}">
                        <span class="mn-state-icon" aria-hidden="true">
                            <i class="bi {{ $mtActivo ? 'bi-shield-lock-fill' : 'bi-shield-check' }}"></i>
                        </span>
                        <div>
                            <h3 class="mn-state-title">{{ $mtActivo ? 'El mantenimiento está activo' : 'El sistema está disponible' }}</h3>
                            <p class="mn-state-description mb-0">
                                @if($mtActivo)
                                    Los accesos del módulo de Contabilidad están bloqueados. Desactiva el mantenimiento para restablecerlos.
                                @else
                                    Los usuarios pueden acceder al módulo de Contabilidad. Activa el mantenimiento solo cuando necesites bloquear temporalmente esos accesos.
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="mn-impact mt-3">
                        <strong>Alcance:</strong>
                        al activarlo, las pantallas de Contabilidad y Recaudo redirigen a esta página. Solo el control del sistema permanece disponible para desactivar el mantenimiento.
                    </div>

                    <form id="mnMaintenanceForm" method="POST" action="{{ route('contabilidad.mantenimiento.toggle') }}" class="mn-actions mt-4">
                        @csrf
                        <input type="hidden" name="estado" value="{{ $mtActivo ? '0' : '1' }}">
                        <button type="submit" class="mn-btn-toggle {{ $mtActivo ? 'is-active' : '' }}">
                            <i class="bi {{ $mtActivo ? 'bi-unlock' : 'bi-lock' }} me-1" aria-hidden="true"></i>
                            {{ $mtActivo ? 'Desactivar mantenimiento' : 'Activar mantenimiento' }}
                        </button>
                        <a href="/" class="mn-btn-ghost mn-btn-lg">
                            <i class="bi bi-house me-1" aria-hidden="true"></i>Volver al inicio
                        </a>
                    </form>
                </div>

                <footer class="mn-pane-foot flex-wrap gap-2">
                    <span class="mn-foot-meta">
                        Estado actual:
                        <strong class="{{ $mtActivo ? 'mn-txt-rose' : 'mn-txt-mint' }}">
                            {{ $mtActivo ? 'Mantenimiento activo' : 'Disponible' }}
                        </strong>
                    </span>
                    @if(!$mtActivo)
                        <a href="{{ route('contabilidad.sincronizar.index') }}" class="mn-foot-meta">
                            Ir a sincronización
                        </a>
                    @endif
                </footer>
            </section>
        </main>
    </div>

    <style>
        /* ========================================================== */
        /* PALETA PASTEL SERENA · COMPACTA · SCOPED (.mn-shell)       */
        /* ========================================================== */
        .mn-shell {
            color-scheme: light;

            --mn-bg: #f6f7fa;
            --mn-surface: #ffffff;
            --mn-border: #e3e7ee;
            --mn-border-2: #cbd5e1;

            --mn-ink: #1e293b;
            --mn-ink-2: #475569;
            --mn-ink-3: #586577;

            /* Pastel Cielo */
            --mn-sky-bg: #e8f1ff;
            --mn-sky-bdr: #b8d1f7;
            --mn-sky-ink: #1e468a;
            --mn-sky-solid: #2b5cb0;

            /* Pastel Menta */
            --mn-mint-bg: #e6f6ee;
            --mn-mint-bdr: #abdcc4;
            --mn-mint-ink: #145c3e;
            --mn-mint-solid: #1f7a55;
            --mn-mint-dot: #2e9c6f;

            /* Pastel Lavanda */
            --mn-lav-bg: #efeafd;
            --mn-lav-bdr: #c8bbf2;
            --mn-lav-ink: #44327c;

            /* Pastel Durazno */
            --mn-peach-bg: #fdf0e6;
            --mn-peach-bdr: #e8c09d;
            --mn-peach-ink: #803f14;

            /* Pastel Rosa */
            --mn-rose-bg: #fceef0;
            --mn-rose-bdr: #f2c4cb;
            --mn-rose-ink: #9b2638;
            --mn-rose-dot: #b83248;

            background-color: var(--mn-bg);
            color: var(--mn-ink);
            min-height: 78vh;
            font-size: 12.5px;
        }

        .mn-num { font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
        .mn-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .mn-txt-rose { color: var(--mn-rose-ink); }
        .mn-txt-mint { color: var(--mn-mint-ink); }

        .mn-tooltip .tooltip-inner {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px;
            border-radius: 7px;
            padding: 5px 9px;
        }
        .mn-tooltip .tooltip-arrow::before {
            border-top-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        /* Header */
        .mn-brand-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--mn-rose-bg);
            border: 1px solid var(--mn-rose-bdr);
            color: var(--mn-rose-ink);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .mn-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--mn-ink);
        }
        .mn-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 999px;
            padding: 2px 9px;
            font-size: 0.66rem;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .mn-status-pill.is-rose { background: var(--mn-rose-bg); color: var(--mn-rose-ink); border-color: var(--mn-rose-bdr); }
        .mn-status-pill.is-mint { background: var(--mn-mint-bg); color: var(--mn-mint-ink); border-color: var(--mn-mint-bdr); }

        .mn-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
        .mn-dot.is-rose { background: var(--mn-rose-dot); }
        .mn-dot.is-mint { background: var(--mn-mint-dot); }
        .mn-dot.is-soft-pulse { animation: mnDotPulse 2s ease-in-out infinite; }
        @keyframes mnDotPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }

        .mn-tech-chip {
            display: inline-flex;
            align-items: center;
            font-size: 0.67rem;
            font-weight: 600;
            color: var(--mn-ink-2);
            background: var(--mn-surface);
            border: 1px solid var(--mn-border);
            border-radius: 6px;
            padding: 3px 8px;
            white-space: nowrap;
        }

        /* Hero Izquierdo */
        .mn-hero-badge {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            background: var(--mn-rose-bg);
            border: 1px solid var(--mn-rose-bdr);
            color: var(--mn-rose-ink);
            font-size: 23px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .mn-tag-peach, .mn-tag-lav {
            align-items: center;
            font-size: 0.63rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 2px 8px;
            border-radius: 999px;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .mn-tag-peach { background: var(--mn-peach-bg); color: var(--mn-peach-ink); border-color: var(--mn-peach-bdr); }
        .mn-tag-lav { background: var(--mn-lav-bg); color: var(--mn-lav-ink); border-color: var(--mn-lav-bdr); }

        .mn-heading {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1.12;
            letter-spacing: -0.03em;
            color: var(--mn-ink);
        }
        @media (max-width: 575.98px) {
            .mn-heading { font-size: 1.6rem; }
        }
        .mn-lead {
            font-size: 0.86rem;
            line-height: 1.55;
            color: var(--mn-ink-2);
            max-width: 440px;
        }
        .mn-hint {
            font-size: 0.7rem;
            color: var(--mn-ink-3);
        }
        .mn-hint strong { color: var(--mn-ink-2); }

        /* Botones */
        .mn-btn-sky-solid, .mn-btn-ghost {
            border-radius: 8px;
            height: 38px;
            padding: 0 1.05rem;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.14s ease;
        }
        .mn-btn-sky-solid {
            background: var(--mn-sky-solid);
            color: #ffffff;
            border: 1px solid var(--mn-sky-solid);
        }
        .mn-btn-sky-solid:hover { filter: brightness(0.92); color: #ffffff; }
        .mn-btn-ghost {
            background: var(--mn-surface);
            color: var(--mn-ink);
            border: 1px solid var(--mn-border-2);
        }
        .mn-btn-ghost:hover { background: #eef2f6; border-color: #94a3b8; color: var(--mn-ink); }
        .mn-btn-xs { height: 28px; padding: 0 0.65rem; font-size: 0.69rem; border-radius: 7px; }
        .mn-btn-lg { height: 38px; }

        /* Panel Técnico */
        .mn-pane {
            background: var(--mn-surface);
            border: 1px solid var(--mn-border);
            border-radius: 12px;
            overflow: hidden;
        }
        .mn-pane-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.56rem 0.9rem;
            border-bottom: 1px solid var(--mn-border);
            background: var(--mn-surface);
        }
        .mn-pane-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--mn-ink);
        }
        .mn-pane-meta { font-size: 0.68rem; color: var(--mn-ink-3); font-weight: 600; }
        .mn-subhead {
            font-size: 0.64rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--mn-ink-3);
        }

        /* Métricas */
        .mn-metric-card {
            background: var(--mn-bg);
            border: 1px solid var(--mn-border);
            border-radius: 8px;
            padding: 0.58rem 0.75rem;
        }
        .mn-metric-title { font-size: 0.78rem; font-weight: 700; color: var(--mn-ink); }
        .mn-metric-sub { font-size: 0.69rem; color: var(--mn-ink-2); }

        .mn-badge {
            font-size: 0.61rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .mn-badge.is-sky { background: var(--mn-sky-bg); color: var(--mn-sky-ink); border-color: var(--mn-sky-bdr); }
        .mn-badge.is-peach { background: var(--mn-peach-bg); color: var(--mn-peach-ink); border-color: var(--mn-peach-bdr); }
        .mn-badge.is-mint { background: var(--mn-mint-bg); color: var(--mn-mint-ink); border-color: var(--mn-mint-bdr); }

        /* Consola Slate */
        .mn-terminal {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 9px;
            overflow: hidden;
            min-height: 186px;
        }
        .mn-term-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.36rem 0.65rem;
            background: #0f172a;
            border-bottom: 1px solid #334155;
        }
        .mn-term-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
        .mn-term-dot.is-rose { background: #e89aa6; }
        .mn-term-dot.is-peach { background: #e8bd92; }
        .mn-term-dot.is-mint { background: #8ed8b6; }
        .mn-term-name {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.63rem;
            color: #94a3b8;
        }
        .mn-term-copy {
            background: transparent;
            border: 1px solid #334155;
            border-radius: 5px;
            color: #cbd5e1;
            font-size: 0.61rem;
            font-weight: 600;
            padding: 1px 6px;
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .mn-term-copy:hover { background: #334155; color: #ffffff; }

        .mn-term-body {
            padding: 0.72rem 0.8rem;
            font-size: 0.71rem;
            line-height: 1.65;
            color: #cbd5e1;
        }
        .mn-log.is-mint { color: #86efac; }
        .mn-log.is-peach { color: #fcd34d; }
        .mn-log.is-sky { color: #93c5fd; }
        .mn-log-ok { color: #ffffff; font-weight: 700; }

        @keyframes mnBlink { 0%, 100% { opacity: 1; } 50% { opacity: 0; } }
        .mn-cursor { animation: mnBlink 1.1s steps(1, end) infinite; }

        /* Barra de progreso */
        .mn-progress-wrap { border-top: 1px solid var(--mn-border); }
        .mn-progress-val { font-size: 0.8rem; font-weight: 700; color: var(--mn-sky-ink); }
        .mn-progress-track {
            width: 100%;
            height: 6px;
            background: #eef2f6;
            border-radius: 999px;
            overflow: hidden;
        }
        .mn-progress-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--mn-sky-solid), var(--mn-mint-dot));
        }

        /* Footer del panel */
        .mn-pane-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.46rem 0.9rem;
            border-top: 1px solid var(--mn-border);
            background: var(--mn-bg);
        }
        .mn-foot-meta { font-size: 0.68rem; color: var(--mn-ink-2); }

        .mn-alert {
            padding: 0.65rem 0.85rem;
            border: 1px solid transparent;
            border-radius: 8px;
            font-size: 0.78rem;
        }
        .mn-alert.is-mint { color: var(--mn-mint-ink); background: var(--mn-mint-bg); border-color: var(--mn-mint-bdr); }
        .mn-alert.is-rose { color: var(--mn-rose-ink); background: var(--mn-rose-bg); border-color: var(--mn-rose-bdr); }
        .mn-state-card {
            display: flex;
            align-items: flex-start;
            gap: 0.9rem;
            padding: 1rem;
            border: 1px solid var(--mn-border);
            border-radius: 10px;
            background: var(--mn-bg);
        }
        .mn-state-card.is-active { border-color: var(--mn-rose-bdr); background: #fffafb; }
        .mn-state-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 38px;
            width: 38px;
            height: 38px;
            border-radius: 9px;
            background: var(--mn-mint-bg);
            color: var(--mn-mint-ink);
            font-size: 17px;
        }
        .mn-state-card.is-active .mn-state-icon { background: var(--mn-rose-bg); color: var(--mn-rose-ink); }
        .mn-state-title { margin: 0 0 0.25rem; font-size: 1rem; font-weight: 700; color: var(--mn-ink); }
        .mn-state-description { max-width: 700px; color: var(--mn-ink-2); font-size: 0.8rem; line-height: 1.5; }
        .mn-impact {
            padding: 0.65rem 0.85rem;
            border-left: 3px solid var(--mn-sky-bdr);
            border-radius: 0 7px 7px 0;
            background: #f8fafc;
            color: var(--mn-ink-2);
            font-size: 0.76rem;
            line-height: 1.5;
        }
        .mn-actions { display: flex; flex-wrap: wrap; gap: 0.6rem; }
        .mn-btn-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 38px;
            padding: 0 1rem;
            border: 1px solid var(--mn-sky-solid);
            border-radius: 8px;
            background: var(--mn-sky-solid);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: filter 0.14s ease, opacity 0.14s ease;
        }
        .mn-btn-toggle.is-active { border-color: var(--mn-rose-ink); background: var(--mn-rose-ink); }
        .mn-btn-toggle:hover:not(:disabled) { filter: brightness(0.92); }
        .mn-btn-toggle:disabled { opacity: 0.65; cursor: wait; }
        .mn-pane-foot a { color: var(--mn-ink-2); text-decoration: none; }
        .mn-pane-foot a:hover { color: var(--mn-sky-ink); text-decoration: underline; }
        @media (max-width: 575.98px) {
            .mn-actions > * { width: 100%; }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('mnMaintenanceForm');
            form?.addEventListener('submit', function () {
                const button = form.querySelector('button[type="submit"]');
                if (!button) return;

                button.disabled = true;
                button.textContent = 'Actualizando…';
            });
        });
    </script>
</x-base-layout>
