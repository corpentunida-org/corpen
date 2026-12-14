{{-- Hospedadores del inmueble (tarjeta del catálogo). Solo administración (rsv.hospedaje.autorizar).
     Parámetros: $prop (inmueble), $hospAsignados (asignaciones vigentes de ese inmueble), $hospCandidatos. --}}
@php
    $yaIds = $hospAsignados->pluck('id_user')->map(fn ($v) => (int) $v)->all();
    $disponibles = $hospCandidatos->reject(fn ($u) => in_array((int) $u->id, $yaIds, true));
@endphp
<div class="cat-hosp mt-2" id="cat-hosp-{{ $prop->id }}">
    <div class="d-flex align-items-center justify-content-between gap-1">
        <span class="cat-hosp-lbl"><i class="bi bi-door-open"></i> Hospedador</span>
        @if ($hospAsignados->isEmpty())
            <span class="cat-hosp-vacio">Sin asignar</span>
        @endif
    </div>
    @if ($hospAsignados->isNotEmpty())
        <div class="d-flex flex-wrap gap-1 mt-1">
            @foreach ($hospAsignados as $a)
                <span class="cat-hosp-chip" title="{{ optional($a->user)->email }} · desde {{ optional($a->desde)->format('d/m/Y') }}">
                    <i class="bi bi-person-check"></i> {{ optional($a->user)->name ?: 'Usuario #' . $a->id_user }}
                    <form method="POST" action="{{ route('rsv.hospedaje.retirar', $a) }}" class="d-inline"
                          onsubmit="return confirm({{ \Illuminate\Support\Js::from('¿Retirar a ' . optional($a->user)->name . ' como hospedador de ' . $prop->name . '? Dejará de ver sus reservas (queda en el historial).') }});">
                        @csrf
                        <button class="cat-hosp-x" aria-label="Retirar hospedador">&times;</button>
                    </form>
                </span>
            @endforeach
        </div>
    @endif
    <details class="mt-1">
        <summary class="cat-hosp-add">+ Asignar hospedador</summary>
        @if ($disponibles->isEmpty())
            <div class="cat-hosp-vacio mt-1">
                {{ $hospCandidatos->isEmpty() ? 'Ningún usuario tiene el perfil «rsv.hospedador». Asígnalo primero en Roles.' : 'Todos los hospedadores ya están asignados.' }}
            </div>
        @else
            <form method="POST" action="{{ route('rsv.hospedaje.asignar') }}" class="d-flex gap-1 mt-1">
                @csrf
                <input type="hidden" name="id_rsv_catalogo_inmueble" value="{{ $prop->id }}">
                <select name="id_user" class="form-select form-select-sm cat-hosp-sel" required aria-label="Usuario hospedador">
                    <option value="" disabled selected>Seleccionar usuario…</option>
                    @foreach ($disponibles as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </select>
                <button class="btn btn-sm btn-success cat-hosp-btn">Asignar</button>
            </form>
        @endif
    </details>
</div>
