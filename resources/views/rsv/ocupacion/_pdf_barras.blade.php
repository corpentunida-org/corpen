{{-- Gráfica de barras para dompdf (sin JavaScript): columnas por mes, agrupadas o apiladas.
     Variables: $etiquetas (string[]), $series ([['nombre', 'color', 'valores' => [], 'rotulo' => bool]]),
     $modo ('agrupado' | 'apilado'), $alto (px), $fmt (callable para los rótulos), $max (opcional). --}}
@php
    $alto = $alto ?? 120;
    $modo = $modo ?? 'agrupado';
    $n = count($etiquetas);
    if (!isset($max) || !$max) {
        $max = 0;
        foreach ($etiquetas as $i => $_) {
            if ($modo === 'apilado') {
                $max = max($max, array_sum(array_map(fn ($s) => (float) ($s['valores'][$i] ?? 0), $series)));
            } else {
                foreach ($series as $s) { $max = max($max, (float) ($s['valores'][$i] ?? 0)); }
            }
        }
    }
    $max = $max ?: 1;
    $h = fn ($v) => max(0, (int) round(((float) $v / $max) * $alto));
@endphp
<table class="graf">
    <tr>
        @foreach ($etiquetas as $i => $et)
            <td class="col" style="height: {{ $alto + 14 }}px;">
                @if ($modo === 'apilado')
                    @php $tot = array_sum(array_map(fn ($s) => (float) ($s['valores'][$i] ?? 0), $series)); @endphp
                    @if ($tot > 0)<div class="rot">{{ $fmt($tot) }}</div>@endif
                    @foreach (array_reverse($series) as $s)
                        @php $v = (float) ($s['valores'][$i] ?? 0); @endphp
                        @if ($h($v) > 0)<div class="seg" style="height: {{ $h($v) }}px; background: {{ $s['color'] }};"></div>@endif
                    @endforeach
                @else
                    <table class="par"><tr>
                        @foreach ($series as $s)
                            @php $v = $s['valores'][$i] ?? null; @endphp
                            <td>
                                @if (($s['rotulo'] ?? true) && $v !== null)<div class="rot">{{ $fmt($v) }}</div>@endif
                                <div class="seg" style="height: {{ max(1, $h($v ?? 0)) }}px; background: {{ $v === null ? '#e5e7eb' : $s['color'] }};"></div>
                            </td>
                        @endforeach
                    </tr></table>
                @endif
            </td>
        @endforeach
    </tr>
    <tr>@foreach ($etiquetas as $et)<td class="eje">{{ $et }}</td>@endforeach</tr>
</table>
<div class="leyenda">
    @foreach ($series as $s)<span class="mu" style="background: {{ $s['color'] }};"></span>{{ $s['nombre'] }}&nbsp;&nbsp;&nbsp;@endforeach
</div>
