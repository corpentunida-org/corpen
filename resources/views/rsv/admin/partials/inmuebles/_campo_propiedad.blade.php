{{-- Campo «Propiedad» del inmueble (edificio / sede que agrupa apartamentos). Se escribe el nombre:
     si no existe en esa ciudad se crea al guardar; vacío = sin propiedad (se agrupa por ciudad).
     Variables: $propId (id del input), $propValor. --}}
@php
    try {
        $rsvPropiedadesLista = \App\Models\Rsv\Propiedad::orderBy('ciudad')->orderBy('nombre')->get(['nombre', 'ciudad']);
    } catch (\Throwable $e) {
        $rsvPropiedadesLista = collect(); // migración aún no aplicada
    }
@endphp
<label class="d-block mt-1" for="{{ $propId }}" style="font-size: 7.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #94a3b8; margin-bottom: 2px;">
    Propiedad <span class="fw-normal text-lowercase">(opcional · edificio o sede)</span>
</label>
<input type="text" class="form-control form-control-sm shadow-none border" name="propiedad" id="{{ $propId }}" value="{{ $propValor }}"
       list="{{ $propId }}-lista" maxlength="150" autocomplete="off" placeholder="Ej. Edificio Mar Azul"
       style="font-size: 9.5px; color: #334155; border-color: #e9eef4 !important; border-radius: 4px; padding: 4px 8px;">
<datalist id="{{ $propId }}-lista">
    @foreach ($rsvPropiedadesLista as $p)
        <option value="{{ $p->nombre }}">{{ $p->ciudad }}</option>
    @endforeach
</datalist>
