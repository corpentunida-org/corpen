{{-- Tarjetas de indicadores del PDF de ocupación, en filas de 4 (carta vertical).
     $lista: [[rótulo, valor, nota, [texto delta, clase css] | null], ...] --}}
@foreach (array_chunk($lista, 4) as $fila)
    <table class="kpis">
        <tr>
            @foreach ($fila as [$rt, $v, $n, $d])
                <td><div class="r">{{ $rt }}</div><div class="v">{{ $v }}</div><div class="n">{{ $n }}</div>
                    @if ($d)<div class="d {{ str_contains($d[1], 'success') ? 'sube' : (str_contains($d[1], 'danger') ? 'baja' : 'igual') }}">{{ $d[0] }}</div>@endif</td>
            @endforeach
            @for ($i = count($fila); $i < 4; $i++)<td class="vacia"></td>@endfor
        </tr>
    </table>
@endforeach
