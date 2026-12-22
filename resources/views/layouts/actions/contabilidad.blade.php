@php
    $crMantenimientoActivo = filter_var(
        \Illuminate\Support\Facades\Cache::get('contabilidad_mantenimiento_active'),
        FILTER_VALIDATE_BOOLEAN
    );
    $crMenuRoute = fn (string $route) => route($crMantenimientoActivo ? 'contabilidad.mantenimiento' : $route);
    $crModuloActivo = request()->routeIs('contabilidad.*', 'recaudo.*');

    $crLinkBase = 'display:flex;align-items:center;gap:9px;padding:7px 10px 7px 12px;margin:2px 0;font-size:12.5px;line-height:1.25;border:1px solid transparent;border-radius:7px;text-decoration:none;white-space:nowrap;transition:background-color .14s ease,color .14s ease;';
    $crTextBase = 'flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;';
    $crIconBase = 'width:16px;text-align:center;font-size:13px;flex-shrink:0;';
    $crBlueStyle = 'background:#f8fafd;color:#526174;border-color:#edf1f6;';
    $crBlueActiveStyle = 'background:#eef3fa;color:#355274;border-color:#dce5f1;font-weight:600;';
    $crMintStyle = 'background:#f8faf8;color:#59695e;border-color:#edf1ed;';
    $crMintActiveStyle = 'background:#edf4ef;color:#45604c;border-color:#dfe8e1;font-weight:600;';
    $crLilacStyle = 'background:#faf9fb;color:#685f70;border-color:#f0edf2;';
    $crLilacActiveStyle = 'background:#f1eef4;color:#594d63;border-color:#e4dfe8;font-weight:600;';
    $crPillBase = 'margin-left:auto;font-size:9.5px;font-weight:700;line-height:1;padding:3px 6px;border-radius:999px;letter-spacing:.03em;flex-shrink:0;';
@endphp

<li class="nxl-item nxl-hasmenu nxl-cr-root {{ $crModuloActivo ? 'active nxl-trigger' : '' }}">
    <a class="nxl-link" href="javascript:void(0)">
        <span class="nxl-micon"><i class="bi bi-bank"></i></span>
        <span class="nxl-mtext">Contabilidad y Recaudo</span>
        @if($crMantenimientoActivo)
            <span style="width:7px;height:7px;border-radius:50%;background:#b83248;box-shadow:0 0 0 3px #fceef0;margin-right:8px;flex-shrink:0;" title="Modo mantenimiento activo"></span>
        @endif
        <span class="nxl-arrow"><i class="feather-chevron-right"></i></span>
    </a>

    <ul class="nxl-submenu nxl-cr-submenu" style="padding:4px 10px 10px 10px;margin:0;list-style:none;">
        <li class="nxl-item {{ request()->routeIs('contabilidad.extractos.importar', 'contabilidad.extractos.procesar-importacion') ? 'active' : '' }}" style="list-style:none;margin:0;padding:0;">
            <a class="nxl-link"
               href="{{ $crMenuRoute('contabilidad.extractos.importar') }}"
               style="{{ $crLinkBase }} {{ request()->routeIs('contabilidad.extractos.importar', 'contabilidad.extractos.procesar-importacion') ? $crBlueActiveStyle : $crBlueStyle }}">
                <i class="bi bi-cloud-upload" style="{{ $crIconBase }}"></i>
                <span style="{{ $crTextBase }}">Importar extractos</span>
            </a>
        </li>

        <li class="nxl-item {{ request()->routeIs('contabilidad.extractos.index', 'contabilidad.extractos.show') ? 'active' : '' }}" style="list-style:none;margin:0;padding:0;">
            <a class="nxl-link"
               href="{{ $crMenuRoute('contabilidad.extractos.index') }}"
               style="{{ $crLinkBase }} {{ request()->routeIs('contabilidad.extractos.index', 'contabilidad.extractos.show') ? $crBlueActiveStyle : $crBlueStyle }}">
                <i class="bi bi-file-earmark-ruled" style="{{ $crIconBase }}"></i>
                <span style="{{ $crTextBase }}">Extractos Bancarios</span>
            </a>
        </li>

        <li class="nxl-item {{ request()->routeIs('contabilidad.extractos.conciliacion') ? 'active' : '' }}" style="list-style:none;margin:0;padding:0;">
            <a class="nxl-link"
               href="{{ $crMenuRoute('contabilidad.extractos.conciliacion') }}"
               style="{{ $crLinkBase }} {{ request()->routeIs('contabilidad.extractos.conciliacion') ? $crBlueActiveStyle : $crBlueStyle }}">
                <i class="bi bi-arrow-left-right" style="{{ $crIconBase }}"></i>
                <span style="{{ $crTextBase }}">Identificación de pagos</span>
            </a>
        </li>

        <li class="nxl-item {{ request()->routeIs('recaudo.imputaciones.create') ? 'active' : '' }}" style="list-style:none;margin:0;padding:0;">
            <a class="nxl-link"
               href="{{ $crMenuRoute('recaudo.imputaciones.create') }}"
               style="{{ $crLinkBase }} {{ request()->routeIs('recaudo.imputaciones.create') ? $crMintActiveStyle : $crMintStyle }}">
                <i class="bi bi-journal-plus" style="{{ $crIconBase }}"></i>
                <span style="{{ $crTextBase }}">Nuevo Recibo de Recaudo</span>
            </a>
        </li>

        <li class="nxl-item {{ request()->routeIs('recaudo.imputaciones.index', 'recaudo.imputaciones.show', 'recaudo.imputaciones.edit') ? 'active' : '' }}" style="list-style:none;margin:0;padding:0;">
            <a class="nxl-link"
               href="{{ $crMenuRoute('recaudo.imputaciones.index') }}"
               style="{{ $crLinkBase }} {{ request()->routeIs('recaudo.imputaciones.index', 'recaudo.imputaciones.show', 'recaudo.imputaciones.edit') ? $crMintActiveStyle : $crMintStyle }}">
                <i class="bi bi-check2-square" style="{{ $crIconBase }}"></i>
                <span style="{{ $crTextBase }}">Gestión de Recaudo</span>
            </a>
        </li>

        <li class="nxl-item {{ request()->routeIs('contabilidad.cuentas-bancarias.*') ? 'active' : '' }}" style="list-style:none;margin:0;padding:0;">
            <a class="nxl-link"
               href="{{ $crMenuRoute('contabilidad.cuentas-bancarias.index') }}"
               style="{{ $crLinkBase }} {{ request()->routeIs('contabilidad.cuentas-bancarias.*') ? $crLilacActiveStyle : $crLilacStyle }}">
                <i class="bi bi-credit-card-2-back" style="{{ $crIconBase }}"></i>
                <span style="{{ $crTextBase }}">Cuentas</span>
            </a>
        </li>

        <li class="nxl-item {{ request()->routeIs('contabilidad.sincronizar.*') ? 'active' : '' }}" style="list-style:none;margin:0;padding:0;">
            <a class="nxl-link"
               href="{{ $crMenuRoute('contabilidad.sincronizar.index') }}"
               style="{{ $crLinkBase }} {{ request()->routeIs('contabilidad.sincronizar.*') ? $crLilacActiveStyle : $crLilacStyle }}">
                <i class="bi bi-database-gear" style="{{ $crIconBase }} color:#2b5cb0;"></i>
                <span style="{{ $crTextBase }}">Sincronizar</span>
            </a>
        </li>

        <li class="nxl-item {{ request()->routeIs('contabilidad.mantenimiento') ? 'active' : '' }}" style="list-style:none;margin:0;padding:0;">
            <a class="nxl-link"
               href="{{ $crMenuRoute('contabilidad.mantenimiento') }}"
               style="{{ $crLinkBase }} {{ request()->routeIs('contabilidad.mantenimiento') ? $crLilacActiveStyle : $crLilacStyle }}">
                <i class="bi bi-shield-check" style="{{ $crIconBase }}"></i>
                <span style="{{ $crTextBase }}">Sistema</span>
                @if($crMantenimientoActivo)
                    <span style="{{ $crPillBase }} background:#fceef0;color:#9b2638;border:1px solid #f2c4cb;">Activo</span>
                @else
                    <span style="{{ $crPillBase }} background:#e6f6ee;color:#145c3e;border:1px solid #abdcc4;">Normal</span>
                @endif
            </a>
        </li>

    </ul>
</li>
