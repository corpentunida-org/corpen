{{--
    Caja de búsqueda rápida con autocompletado (títulos, radicados y palabras clave visibles).
    Uso: @include('calidad.busqueda._caja', ['valor' => $texto ?? '', 'conservar' => [...campos ocultos]])
--}}
<form method="GET" action="{{ route('calidad.busqueda.index') }}" class="cal-busqueda position-relative" role="search" autocomplete="off">
    @foreach ($conservar ?? [] as $campo => $v)
        @foreach ((array) $v as $item)
            <input type="hidden" name="{{ is_array($v) ? $campo . '[]' : $campo }}" value="{{ $item }}">
        @endforeach
    @endforeach
    <div class="input-group">
        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
        <input type="search" name="q" value="{{ $valor ?? '' }}" maxlength="200" class="form-control js-cal-q"
               placeholder='Radicado, título, palabra clave o texto del PDF · "frase exacta" · +obligatoria · -excluir'
               aria-label="Buscar documentos">
        <button class="btn btn-primary" type="submit">Buscar</button>
    </div>
    <div class="list-group position-absolute w-100 shadow-sm d-none js-cal-sugerencias" style="z-index: 1050; max-height: 22rem; overflow-y: auto"></div>
</form>

@include('calidad.busqueda._caja-script')
