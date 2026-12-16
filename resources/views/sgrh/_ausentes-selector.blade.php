{{-- Selector del rango de "ausentes": esta semana o un mes. Conserva los filtros globales. Variables: $f, $ausentesMes. --}}
@php
    $base = array_filter(collect($f)->only(['desde', 'hasta', 'area', 'tipo', 'estado'])->all(), fn ($v) => $v !== null && $v !== '');
    $mesSel = $ausentesMes ? \Carbon\Carbon::createFromFormat('Y-m-d', $ausentesMes . '-01') : null;
@endphp
<form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
    @foreach ($base as $n => $v)
        <input type="hidden" name="{{ $n }}" value="{{ $v }}">
    @endforeach
    @if ($mesSel)
        <a href="{{ request()->url() . '?' . http_build_query($base + ['ausentes_mes' => $mesSel->copy()->subMonth()->format('Y-m')]) }}"
           class="btn btn-outline-secondary btn-sm" title="Mes anterior" aria-label="Mes anterior"><i class="bi bi-chevron-left"></i></a>
    @endif
    <input type="month" name="ausentes_mes" class="form-control form-control-sm" style="width: 11rem"
           value="{{ $ausentesMes ?? today()->format('Y-m') }}" aria-label="Mes" onchange="this.form.submit()">
    @if ($mesSel)
        <a href="{{ request()->url() . '?' . http_build_query($base + ['ausentes_mes' => $mesSel->copy()->addMonth()->format('Y-m')]) }}"
           class="btn btn-outline-secondary btn-sm" title="Mes siguiente" aria-label="Mes siguiente"><i class="bi bi-chevron-right"></i></a>
        <a href="{{ request()->url() . ($base ? '?' . http_build_query($base) : '') }}" class="btn btn-outline-primary btn-sm">Esta semana</a>
    @else
        <button class="btn btn-outline-primary btn-sm">Ver mes</button>
    @endif
</form>
