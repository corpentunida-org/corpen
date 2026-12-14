@php($rsvSoloHospedador = \App\Services\Rsv\RsvAcceso::esSoloHospedador())
<li class="nxl-item nxl-hasmenu">
    <a class="nxl-link">
        <span class="nxl-micon"><i class="bi bi-building-fill"></i></span>
        <span class="nxl-mtext">RSV</span><span class="nxl-arrow"><i class="feather-chevron-right"></i></span>
    </a>

    <ul class="nxl-submenu">
        {{-- Panel solo para perfiles con rsv.panel.acceder (admin, contabilidad, soporte); el asociado ve solo el portal --}}
        @if (\App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::PANEL))
            <li class="nxl-item">
                <a class="nxl-link" href="{{ route('rsv.admin.dashboard') }}">
                    <span class="nxl-micon"><i class="bi bi-building-fill"></i></span>
                    <span class="nxl-mtext">Panel RSV (Admin)</span>
                </a>
            </li>
        @endif
        {{-- Hospedador: llegadas y salidas de sus inmuebles (administración ve todos) --}}
        @if (\App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::HOSPEDAJE_OPERAR, \App\Services\Rsv\RsvAcceso::HOSPEDAJE_AUTORIZAR))
            <li class="nxl-item">
                <a class="nxl-link" href="{{ route('rsv.hospedaje.index') }}">
                    <span class="nxl-micon"><i class="bi bi-door-open"></i></span>
                    <span class="nxl-mtext">{{ $rsvSoloHospedador ? 'Portal Hospedador' : 'Hospedaje (llegadas y salidas)' }}</span>
                </a>
            </li>
        @endif
        {{-- El perfil hospedador no reserva: su portal es el de hospedaje --}}
        @unless ($rsvSoloHospedador)
            <li class="nxl-item">
                <a class="nxl-link" href="{{ route('rsv.cliente.portal') }}">
                    <span class="nxl-micon"><i class="bi bi-person-badge"></i></span>
                    <span class="nxl-mtext">Portal Asociado</span>
                </a>
            </li>
        @endunless
    </ul>
</li>
