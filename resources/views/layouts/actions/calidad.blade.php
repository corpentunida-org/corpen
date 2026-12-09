{{-- Módulo Calidad (gestión documental). Se muestra con el permiso menu.calidad (ver menu-modulos). --}}
@php($calUser = auth()->user())
<li class="nxl-item nxl-hasmenu">
    <a class="nxl-link">
        <span class="nxl-micon"><i class="bi bi-folder2-open"></i></span>
        <span class="nxl-mtext">Calidad</span><span class="nxl-arrow"><i class="feather-chevron-right"></i></span>
    </a>

    <ul class="nxl-submenu">
        @if (\App\Services\Calidad\CalidadAcceso::puede($calUser, \App\Services\Calidad\CalidadAcceso::ACCEDER))
            <li class="nxl-item">
                <a class="nxl-link" href="{{ route('calidad.inicio') }}">
                    <span class="nxl-mtext">Información Documentada</span>
                </a>
            </li>
            <li class="nxl-item">
                <a class="nxl-link" href="{{ route('calidad.carpetas.explorar') }}">
                    <span class="nxl-mtext">Explorador</span>
                </a>
            </li>
            <li class="nxl-item">
                <a class="nxl-link" href="{{ route('calidad.busqueda.index') }}">
                    <span class="nxl-mtext">Búsqueda</span>
                </a>
            </li>
        @endif
        @if (\App\Services\Calidad\CalidadAcceso::puede($calUser, \App\Services\Calidad\CalidadAcceso::AREAS))
            <li class="nxl-item">
                <a class="nxl-link" href="{{ route('calidad.areas.index') }}">
                    <span class="nxl-mtext">Usuarios por área</span>
                </a>
            </li>
        @endif
        @if (\App\Services\Calidad\CalidadAcceso::puede($calUser, \App\Services\Calidad\CalidadAcceso::CATALOGOS))
            <li class="nxl-item">
                <a class="nxl-link" href="{{ route('calidad.catalogos.index') }}">
                    <span class="nxl-mtext">Catálogos</span>
                </a>
            </li>
        @endif
        @if (\App\Services\Calidad\CalidadAcceso::puede($calUser, \App\Services\Calidad\CalidadAcceso::AUDITORIA))
            <li class="nxl-item">
                <a class="nxl-link" href="{{ route('calidad.auditoria.index') }}">
                    <span class="nxl-mtext">Auditoría</span>
                </a>
            </li>
        @endif
    </ul>
</li>
