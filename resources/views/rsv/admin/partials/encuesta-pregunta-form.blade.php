{{--
    Formulario de una pregunta de la encuesta (crear o editar). Lo envía el JS de tab-encuestas
    (.js-enca-preg-guardar) por AJAX. Variables: $pq (EncuestaPregunta|null), $urlPreg, $botonPreg,
    $tiposPreg, $aspectosPreg.
--}}
<div class="js-enca-preg-form">
    <div class="row g-2">
        <div class="col-12">
            <input type="text" name="texto" class="form-control form-control-sm" maxlength="255"
                   value="{{ $pq->texto ?? '' }}" placeholder="Texto de la pregunta, como la verá el asociado">
        </div>
        <div class="col-6 col-md-3">
            <label class="enca-sub d-block">Tipo de respuesta</label>
            <select name="tipo" class="form-select form-select-sm">
                @foreach($tiposPreg as $k => $txt)
                    <option value="{{ $k }}" @selected(($pq->tipo ?? 'estrellas') === $k)>{{ $txt }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-4">
            <label class="enca-sub d-block">Aspecto (para indicadores)</label>
            <select name="aspecto" class="form-select form-select-sm">
                <option value="">Sin aspecto (informativa)</option>
                @foreach($aspectosPreg as $k => $txt)
                    <option value="{{ $k }}" @selected(($pq->aspecto ?? null) === $k)>{{ $txt }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-4 col-md-1">
            <label class="enca-sub d-block">Orden</label>
            <input type="number" name="orden" class="form-control form-control-sm" min="0" max="9999" value="{{ $pq->orden ?? '' }}" placeholder="auto">
        </div>
        <div class="col-8 col-md-4 d-flex flex-column justify-content-end">
            <label class="enca-sub mb-0"><input type="checkbox" name="obligatoria" value="1" @checked($pq ? $pq->obligatoria : true)> Obligatoria</label>
            <label class="enca-sub mb-0"><input type="checkbox" name="detalle_si" value="1" @checked($pq->detalle_si ?? false)> Si responde "Sí", pedir detalle</label>
        </div>
    </div>
    <button type="button" class="enca-btn enca-btn-ok mt-2 js-enca-preg-guardar" data-url="{{ $urlPreg }}"><i class="bi bi-check2"></i> {{ $botonPreg }}</button>
</div>
