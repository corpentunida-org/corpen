{{-- Fotos desde la cámara con miniaturas y opción de quitar antes de enviar (JS en show.blade.php).
     Parámetros: $name (sin []), $label. Límites: config rsv.hospedaje (validados también en el backend). --}}
@php
    $maxFotos = (int) config('rsv.hospedaje.max_fotos', 10);
    $maxMb = round((int) config('rsv.hospedaje.max_foto_kb', 5120) / 1024);
@endphp
<div class="hs-fotos" data-max="{{ $maxFotos }}" data-max-kb="{{ (int) config('rsv.hospedaje.max_foto_kb', 5120) }}">
    <label class="form-label small mb-0">{{ $label }}</label>
    <label class="btn btn-outline-secondary btn-sm w-100 hs-fotos-btn">
        <i class="bi bi-camera"></i> Tomar o elegir foto
        <input type="file" name="{{ $name }}[]" accept="image/*" capture="environment" multiple class="d-none" data-fotos-input>
    </label>
    <div class="hs-fotos-prev" data-fotos-prev></div>
    <div class="small text-muted" data-fotos-info>Hasta {{ $maxFotos }} fotos de máximo {{ $maxMb }} MB (JPG, PNG, WEBP o HEIC).</div>
</div>
