{{-- Celda del mapa de procesos. $p = Proceso · $hijo = nombre del nivel de abajo (null en subproceso). --}}
<div class="d-flex align-items-center gap-1 {{ $p->nivel === \App\Models\Calidad\Proceso::TIPO ? 'justify-content-center' : 'justify-content-between' }}">
    <span class="{{ $p->activo ? 'fw-semibold' : 'text-muted text-decoration-line-through' }}">{{ $p->nombre }}</span>
    @unless ($p->activo)
        <span class="badge bg-secondary-subtle text-secondary">Inactivo</span>
    @endunless
    @if ($p->relationLoaded('areas') && $p->areas->isNotEmpty())
        <span class="badge bg-primary-subtle text-primary" title="Áreas: {{ $p->areas->map(fn ($a) => ($a->codigo ? $a->codigo . ' · ' : '') . $a->nombre)->implode(', ') }}">
            <i class="bi bi-diagram-3"></i> {{ $p->areas->count() }}
        </span>
    @endif
    <span class="cal-proc-acciones text-nowrap">
        <button type="button" class="btn btn-link btn-sm p-0 px-1 js-proc-editar" title="Editar {{ $p->nombre_nivel }}"
                data-id="{{ $p->id }}" data-nombre="{{ $p->nombre }}" data-activo="{{ $p->activo ? 1 : 0 }}"
                data-nivel="{{ $p->nombre_nivel }}" data-hijos="{{ $p->hijos->count() }}">
            <i class="bi bi-pencil"></i>
        </button>
        @if ($hijo)
            <button type="button" class="btn btn-link btn-sm p-0 px-1 js-proc-nuevo" title="Agregar {{ $hijo }} en {{ $p->nombre }}"
                    data-padre="{{ $p->id }}" data-nivel="{{ $hijo }}" data-padre-nombre="{{ $p->nombre }}">
                <i class="bi bi-plus-circle"></i>
            </button>
        @endif
    </span>
</div>
