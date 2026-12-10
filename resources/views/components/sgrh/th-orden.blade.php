{{--
    Encabezado de tabla ordenable (listados de RRHH). Un clic ordena por esa columna; otro clic
    invierte el sentido. Conserva la búsqueda y los filtros de la URL y vuelve a la página 1.
    Uso: <x-sgrh.th-orden campo="nombre" titulo="Colaborador" :orden="$orden" :dir="$dir" class="ps-4" />
--}}
@props(['campo', 'titulo', 'orden', 'dir'])
@php
    $activo = $orden === $campo;
    $nuevoDir = ($activo && $dir === 'asc') ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['orden' => $campo, 'dir' => $nuevoDir, 'page' => null]);
    $icono = !$activo ? 'bi-arrow-down-up opacity-50' : ($dir === 'asc' ? 'bi-sort-down-alt' : 'bi-sort-up');
@endphp
<th {{ $attributes }} @if ($activo) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ $url }}" class="text-reset text-decoration-none d-inline-flex align-items-center gap-1"
       title="Ordenar por {{ mb_strtolower($titulo) }}">
        {{ $titulo }} <i class="bi {{ $icono }}"></i>
    </a>
</th>
