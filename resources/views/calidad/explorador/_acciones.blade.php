{{-- Menú de acciones de una carpeta ($c). Los datos viajan en data-* y los lee el JS de _modales. --}}
<div class="dropdown d-inline-block" style="z-index: 3">
    <a href="javascript:void(0)" class="avatar-text avatar-sm" data-bs-toggle="dropdown" data-bs-strategy="fixed" aria-label="Acciones de la carpeta">
        <i class="feather feather-more-horizontal"></i>
    </a>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item js-cal-renombrar" href="javascript:void(0)"
               data-url="{{ route('calidad.carpetas.update', $c) }}" data-nombre="{{ $c->nombre }}">
            <i class="bi bi-pencil me-2"></i>Renombrar</a></li>
        <li><a class="dropdown-item js-cal-mover" href="javascript:void(0)"
               data-url="{{ route('calidad.carpetas.mover', $c) }}" data-impacto="{{ route('calidad.carpetas.impacto-mover', $c) }}"
               data-nombre="{{ $c->nombre }}" data-path="{{ $c->path }}" data-padre="{{ $c->parent_id }}">
            <i class="bi bi-arrows-move me-2"></i>Mover</a></li>
        <li><a class="dropdown-item" href="{{ route('calidad.permisos.index', ['carpeta', $c->id]) }}">
            <i class="bi bi-shield-lock me-2"></i>Permisos{{ $c->hereda_permisos ? '' : ' (propios)' }}</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger js-cal-eliminar" href="javascript:void(0)"
               data-url="{{ route('calidad.carpetas.destroy', $c) }}" data-contenido="{{ route('calidad.carpetas.contenido', $c) }}" data-nombre="{{ $c->nombre }}">
            <i class="bi bi-trash me-2"></i>Eliminar</a></li>
    </ul>
</div>
