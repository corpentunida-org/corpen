{{--
    <x-rsv.estrellas> · estrellas de calificación (Rsv), en dos modos:

    Lectura:  <x-rsv.estrellas :valor="4.3" />                     (admite decimales: media estrella)
              <x-rsv.estrellas :valor="4" tam="sm" />
    Captura:  <x-rsv.estrellas name="r[12]" :valor="old('r.12')" etiqueta="Limpieza" required />

    Captura accesible: es un grupo de radios reales (teclado con flechas, lector de pantalla,
    táctil con área de 40px). Sin JavaScript.
--}}
@props(['valor' => 0, 'name' => null, 'etiqueta' => null, 'tam' => 'md', 'required' => false, 'max' => 5])

@php
    $uid  = 'est' . substr(md5(($name ?? '') . uniqid('', true)), 0, 8);
    $val  = (float) ($valor ?? 0);
    $px   = ['sm' => 13, 'md' => 18, 'lg' => 30][$tam] ?? 18;
@endphp

@once
    <style>
        .rsv-est { display:inline-flex; gap:1px; line-height:1; vertical-align:middle; }
        .rsv-est .bi { color:#d1d5db; }
        .rsv-est .bi.on { color:#f59e0b; }
        .rsv-est-in { border:0; padding:0; margin:0; min-width:0; }
        .rsv-est-in legend { font-size:13px; font-weight:600; color:#334155; margin-bottom:4px; float:none; width:auto; padding:0; }
        .rsv-est-in .rsv-est-op { display:inline-flex; flex-direction:row-reverse; justify-content:flex-end; gap:2px; }
        .rsv-est-in input { position:absolute; opacity:0; width:1px; height:1px; }
        .rsv-est-in label { cursor:pointer; color:#d1d5db; display:inline-flex; align-items:center; justify-content:center; min-width:40px; min-height:40px; border-radius:8px; transition:color .12s, transform .12s; }
        .rsv-est-in label:hover, .rsv-est-in label:hover ~ label,
        .rsv-est-in input:checked ~ label { color:#f59e0b; }
        .rsv-est-in label:active { transform:scale(.92); }
        .rsv-est-in input:focus-visible + label { outline:2px solid #3d7a5c; outline-offset:1px; }
        .rsv-est-in .rsv-est-txt { font-size:12px; color:#64748b; margin-left:6px; align-self:center; }
        .visually-hidden-rsv { position:absolute !important; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }
    </style>
@endonce

@if($name)
    <fieldset class="rsv-est-in" {{ $attributes->only('class') }}>
        @if($etiqueta)<legend>{{ $etiqueta }} @if($required)<span class="text-danger" aria-hidden="true">*</span>@endif</legend>@endif
        {{-- row-reverse: las estrellas se pintan de derecha a izquierda para que "~" ilumine las anteriores --}}
        <div class="rsv-est-op" role="radiogroup" aria-label="{{ $etiqueta ?? 'Calificación' }}">
            @for($i = $max; $i >= 1; $i--)
                <input type="radio" id="{{ $uid }}_{{ $i }}" name="{{ $name }}" value="{{ $i }}"
                       @checked((int) $val === $i) @if($required && $i === $max) required @endif>
                <label for="{{ $uid }}_{{ $i }}" title="{{ $i }} de {{ $max }}">
                    <i class="bi bi-star-fill" style="font-size:{{ $px }}px;" aria-hidden="true"></i>
                    <span class="visually-hidden-rsv">{{ $i }} {{ $i === 1 ? 'estrella' : 'estrellas' }}</span>
                </label>
            @endfor
        </div>
    </fieldset>
@else
    <span class="rsv-est" role="img" aria-label="{{ number_format($val, 1, ',', '') }} de {{ $max }} estrellas" {{ $attributes }}>
        @for($i = 1; $i <= $max; $i++)
            @php $cls = $val >= $i ? 'bi-star-fill on' : ($val >= $i - 0.5 ? 'bi-star-half on' : 'bi-star-fill'); @endphp
            <i class="bi {{ $cls }}" style="font-size:{{ $px }}px;" aria-hidden="true"></i>
        @endfor
    </span>
@endif
