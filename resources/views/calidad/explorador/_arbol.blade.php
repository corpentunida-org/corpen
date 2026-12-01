{{-- Árbol de carpetas (recursivo). $nodos: [['carpeta' => Carpeta, 'hijas' => Collection]] --}}
<ul class="list-unstyled mb-0 {{ ($nivel ?? 0) > 0 ? 'ms-3 border-start ps-2' : '' }}">
    @foreach ($nodos as $nodo)
        @php($c = $nodo['carpeta'])
        @php($activa = $actualId === $c->id)
        <li class="my-1">
            @if ($nodo['hijas']->isNotEmpty())
                <details @if (in_array($c->id, $abiertas, true)) open @endif>
                    <summary class="cal-arbol-item {{ $activa ? 'activa' : '' }}">
                        <a href="{{ route('calidad.carpetas.explorar', $c) }}" class="text-reset text-decoration-none">
                            <i class="bi {{ $activa ? 'bi-folder2-open' : 'bi-folder' }} text-warning"></i> {{ $c->nombre }}
                        </a>
                    </summary>
                    @include('calidad.explorador._arbol', ['nodos' => $nodo['hijas'], 'nivel' => ($nivel ?? 0) + 1])
                </details>
            @else
                <a href="{{ route('calidad.carpetas.explorar', $c) }}"
                   class="cal-arbol-item d-block text-reset text-decoration-none ps-3 {{ $activa ? 'activa' : '' }}">
                    <i class="bi {{ $activa ? 'bi-folder2-open' : 'bi-folder' }} text-warning"></i> {{ $c->nombre }}
                </a>
            @endif
        </li>
    @endforeach
</ul>
