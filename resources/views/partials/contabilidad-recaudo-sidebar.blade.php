@php
    $crMantenimientoActivo = filter_var(
        \Illuminate\Support\Facades\Cache::get('contabilidad_mantenimiento_active', false),
        FILTER_VALIDATE_BOOLEAN
    );

    $crQuickLinks = [
        [
            'route' => 'contabilidad.extractos.importar',
            'active' => ['contabilidad.extractos.importar', 'contabilidad.extractos.procesar-importacion'],
            'icon' => 'bi-cloud-upload',
            'label' => 'Importar extractos',
        ],
        [
            'route' => 'contabilidad.extractos.index',
            'active' => ['contabilidad.extractos.index', 'contabilidad.extractos.show'],
            'icon' => 'bi-file-earmark-ruled',
            'label' => 'Extractos Bancarios',
        ],
        [
            'route' => 'contabilidad.extractos.conciliacion',
            'active' => ['contabilidad.extractos.conciliacion'],
            'icon' => 'bi-arrow-left-right',
            'label' => 'Identificación de pagos',
        ],
        [
            'route' => 'recaudo.imputaciones.create',
            'active' => ['recaudo.imputaciones.create'],
            'icon' => 'bi-journal-plus',
            'label' => 'Nuevo Recibo de Recaudo',
        ],
        [
            'route' => 'recaudo.imputaciones.index',
            'active' => ['recaudo.imputaciones.index', 'recaudo.imputaciones.show', 'recaudo.imputaciones.edit'],
            'icon' => 'bi-check2-square',
            'label' => 'Gestión de Recaudo',
        ],
        [
            'route' => 'contabilidad.cuentas-bancarias.index',
            'active' => ['contabilidad.cuentas-bancarias.*'],
            'icon' => 'bi-credit-card-2-back',
            'label' => 'Cuentas',
        ],
        [
            'route' => 'contabilidad.sincronizar.index',
            'active' => ['contabilidad.sincronizar.*'],
            'icon' => 'bi-database-gear',
            'label' => 'Sincronizar',
        ],
        [
            'route' => 'contabilidad.mantenimiento',
            'active' => ['contabilidad.mantenimiento'],
            'icon' => 'bi-shield-check',
            'label' => 'Sistema',
        ],
    ];
@endphp

<style>
    .cr-quick-nav {
        display: flex;
        align-items: center;
        gap: 3px;
        width: calc(100% - 24px);
        margin: 0 12px 10px;
        padding: 4px 6px;
        overflow-x: auto;
        border: 1px solid #edf0f4;
        border-radius: 10px;
        background: #fbfcfe;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
    }

    .cr-quick-nav::-webkit-scrollbar {
        display: none;
    }

    .cr-quick-nav__title {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 25px;
        padding: 0;
    }

    .cr-quick-nav__title i {
        color: #5576a8;
        font-size: 14px;
    }

    .cr-quick-nav__link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        min-height: 29px;
        flex: 0 0 auto;
        padding: 4px 8px;
        border: 1px solid transparent;
        border-radius: 7px;
        color: #526174;
        font-size: 11px;
        line-height: 1;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color .14s ease, border-color .14s ease, color .14s ease;
    }

    .cr-quick-nav__link:focus-visible {
        outline: 2px solid #8ca9d5;
        outline-offset: 1px;
    }

    .cr-quick-nav__link.is-active {
        font-weight: 600;
    }

    .cr-quick-nav__link.is-group-start {
        margin-left: 6px;
    }

    .cr-quick-nav__link--blue {
        border-color: #dce8f8;
        background: #f1f6ff;
        color: #49658f;
    }

    .cr-quick-nav__link--blue:hover:not(.is-maintenance),
    .cr-quick-nav__link--blue.is-active:not(.is-maintenance) {
        border-color: #c6d9f4;
        background: #e5efff;
        color: #1e468a;
    }

    .cr-quick-nav__link--mint {
        border-color: #dceee3;
        background: #f0f8f3;
        color: #4f725b;
    }

    .cr-quick-nav__link--mint:hover:not(.is-maintenance),
    .cr-quick-nav__link--mint.is-active:not(.is-maintenance) {
        border-color: #cde7d5;
        background: #e4f3e9;
        color: #2e6642;
    }

    .cr-quick-nav__link--lilac {
        border-color: #ebe0f5;
        background: #f7f3fa;
        color: #735d87;
    }

    .cr-quick-nav__link--lilac:hover:not(.is-maintenance),
    .cr-quick-nav__link--lilac.is-active:not(.is-maintenance) {
        border-color: #dbc9e9;
        background: #efe7f5;
        color: #614978;
    }

    .cr-quick-nav__link.is-maintenance {
        border-color: #e7eaee;
        background: #f5f6f8;
        color: #9aa3af;
        cursor: pointer;
    }

    .cr-quick-nav__link i {
        font-size: 12px;
    }
</style>

<nav class="cr-quick-nav" aria-label="Accesos rápidos de Contabilidad y Recaudo">
    <span class="cr-quick-nav__title">
        <i class="bi bi-lightning-charge-fill" aria-hidden="true"></i>
    </span>
    @foreach ($crQuickLinks as $crQuickLink)
        @php
            $crQuickLinkActive = request()->routeIs(...$crQuickLink['active']);
            $crQuickLinkTone = $loop->index < 3 ? 'blue' : ($loop->index < 5 ? 'mint' : 'lilac');
            $crQuickLinkBlocked = $crMantenimientoActivo && $crQuickLink['route'] !== 'contabilidad.mantenimiento';
            $crQuickLinkClasses = [
                'cr-quick-nav__link',
                'cr-quick-nav__link--' . $crQuickLinkTone,
                'is-group-start' => in_array($loop->index, [3, 5], true),
                'is-active' => $crQuickLinkActive,
                'is-maintenance' => $crQuickLinkBlocked,
            ];
        @endphp
        <a
            href="{{ route($crQuickLinkBlocked ? 'contabilidad.mantenimiento' : $crQuickLink['route']) }}"
            @class($crQuickLinkClasses)
            @if ($crQuickLinkActive) aria-current="page" @endif
            title="{{ $crQuickLinkBlocked ? 'Ver sistema en mantenimiento' : $crQuickLink['label'] }}"
        >
            <i class="bi {{ $crQuickLink['icon'] }}" aria-hidden="true"></i>
            <span>{{ $crQuickLink['label'] }}</span>
        </a>
    @endforeach
</nav>

@if (request()->routeIs('contabilidad.*', 'recaudo.*') && !request()->routeIs('contabilidad.mantenimiento', 'contabilidad.mantenimiento.toggle'))
    <script>
        (() => {
            const estadoUrl = @json(route('contabilidad.mantenimiento'));
            const mantenimientoUrl = @json(route('contabilidad.mantenimiento'));
            let comprobando = false;

            async function comprobarMantenimiento() {
                if (comprobando || document.visibilityState !== 'visible') {
                    return;
                }

                comprobando = true;

                try {
                    const respuesta = await fetch(estadoUrl, {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });

                    if (!respuesta.ok) {
                        throw new Error(`HTTP ${respuesta.status}`);
                    }

                    const estado = await respuesta.json();

                    if (estado.active === true) {
                        window.location.replace(mantenimientoUrl);
                    }
                } catch (error) {
                    console.error('No se pudo comprobar el estado de mantenimiento.', error);
                } finally {
                    comprobando = false;
                }
            }

            window.setInterval(comprobarMantenimiento, 5000);
            document.addEventListener('visibilitychange', comprobarMantenimiento);
            comprobarMantenimiento();
        })();
    </script>
@endif
