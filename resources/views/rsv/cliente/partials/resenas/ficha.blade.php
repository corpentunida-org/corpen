{{--
    Ficha pública de calificaciones de un inmueble (buscador → modal Info, checkout).
    @include('rsv.cliente.partials.resenas.ficha', ['inm' => $inm, 'compacto' => false])
    Solo reseñas APROBADAS (calificación general + comentario). Barras = promedio por aspecto de
    todas las encuestas respondidas. Nunca muestra respuestas de mejora ni de daños.
--}}
@php
    $compacto = $compacto ?? false;
    try {
        $fichaRs = app(\App\Services\Rsv\ResenaService::class)->ficha((int) $inm->id, 1, $compacto ? 3 : 5);
    } catch (\Throwable $e) {
        $fichaRs = null;
    }
    $fichaId = 'fichaRs_' . $inm->id . ($compacto ? '_c' : '');
@endphp

@once
<style>
    .fr-box { border:1px solid #e9eef4; border-radius:10px; padding:14px; background:#fff; }
    .fr-prom { font-size:30px; font-weight:800; color:#334155; line-height:1; }
    .fr-sub { font-size:12px; color:#64748b; }
    .fr-bar { display:flex; align-items:center; gap:8px; font-size:12px; color:#475569; margin-bottom:5px; }
    .fr-bar .lbl { width:150px; flex-shrink:0; }
    .fr-bar .trk { flex:1; height:7px; background:#f1f5f9; border-radius:4px; overflow:hidden; }
    .fr-bar .fil { height:100%; background:#f59e0b; border-radius:4px; }
    .fr-bar .num { width:28px; text-align:right; font-weight:700; }
    .fr-item { border-top:1px solid #f1f5f9; padding:10px 0; }
    .fr-item:first-child { border-top:0; }
    .fr-autor { font-weight:700; font-size:13px; color:#334155; }
    .fr-com { font-size:13px; color:#475569; margin-top:3px; }
    .fr-resp { font-size:12px; background:#f0f7f3; border-left:3px solid #3d7a5c; padding:6px 9px; margin-top:6px; border-radius:4px; color:#334155; }
    .fr-mas { font-size:12px; font-weight:700; color:#3d7a5c; background:none; border:1px solid #cfe3d8; border-radius:6px; padding:5px 12px; }
    @media (max-width: 575px) { .fr-bar .lbl { width:110px; } }
</style>
@endonce

<div class="fr-box" id="{{ $fichaId }}">
    @if(!$fichaRs || ($fichaRs['total'] === 0 && $fichaRs['aspectos']->isEmpty()))
        <div class="fr-sub text-center"><i class="bi bi-star me-1"></i> Este apartamento aún no tiene reseñas. ¡Sé el primero en calificarlo después de tu estadía!</div>
    @else
        <div class="row g-3 align-items-center">
            <div class="col-12 {{ $compacto ? '' : 'col-md-4' }} text-center">
                @if($fichaRs['total'] > 0)
                    <div class="fr-prom">{{ number_format((float) $fichaRs['promedio'], 1, ',', '') }}</div>
                    <x-rsv.estrellas :valor="$fichaRs['promedio']" tam="md" />
                    <div class="fr-sub mt-1">{{ $fichaRs['total'] }} {{ $fichaRs['total'] === 1 ? 'reseña' : 'reseñas' }} de asociados</div>
                @else
                    <div class="fr-sub">Aún sin reseñas publicadas</div>
                @endif
            </div>
            @if($fichaRs['aspectos']->isNotEmpty() && !$compacto)
                <div class="col-12 col-md-8">
                    @foreach($fichaRs['aspectos'] as $a)
                        <div class="fr-bar" title="{{ $a['n'] }} calificaciones">
                            <span class="lbl">{{ $a['etiqueta'] }}</span>
                            <span class="trk"><span class="fil d-block" style="width: {{ min(100, $a['promedio'] / 5 * 100) }}%"></span></span>
                            <span class="num">{{ number_format($a['promedio'], 1, ',', '') }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if($fichaRs['resenas']->isNotEmpty())
            <div class="mt-2 js-fr-lista">
                @foreach($fichaRs['resenas'] as $r)
                    <div class="fr-item">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                            <span class="fr-autor">{{ $r['autor'] }}</span>
                            <x-rsv.estrellas :valor="$r['calificacion']" tam="sm" />
                        </div>
                        @if($r['estadia'])<div class="fr-sub">Estadía de {{ $r['estadia'] }}</div>@endif
                        <div class="fr-com">{{ $r['comentario'] }}</div>
                        @if($r['respuesta'])<div class="fr-resp"><b>Respuesta de la Asociación:</b> {{ $r['respuesta'] }}</div>@endif
                    </div>
                @endforeach
            </div>
            @if($fichaRs['hay_mas'])
                <div class="text-center mt-2">
                    <button type="button" class="fr-mas js-fr-mas" data-url="{{ route('rsv.cliente.inmueble.resenas', $inm->id) }}" data-page="2">
                        Ver más reseñas
                    </button>
                </div>
            @endif
        @endif
    @endif
</div>

@once
<script>
(function () {
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
    function estrellas(v) {
        var h = '<span class="rsv-est" role="img" aria-label="' + v + ' de 5 estrellas">';
        for (var i = 1; i <= 5; i++) h += '<i class="bi bi-star-fill' + (i <= v ? ' on' : '') + '" style="font-size:13px;" aria-hidden="true"></i>';
        return h + '</span>';
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.js-fr-mas');
        if (!b) return;
        var caja = b.closest('.fr-box'), lista = caja.querySelector('.js-fr-lista');
        b.disabled = true;
        fetch(b.getAttribute('data-url') + '?page=' + b.getAttribute('data-page'), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                (d.resenas || []).forEach(function (r) {
                    var div = document.createElement('div');
                    div.className = 'fr-item';
                    div.innerHTML = '<div class="d-flex justify-content-between align-items-center flex-wrap gap-1"><span class="fr-autor">' + esc(r.autor) + '</span>' + estrellas(r.calificacion) + '</div>'
                        + (r.estadia ? '<div class="fr-sub">Estadía de ' + esc(r.estadia) + '</div>' : '')
                        + '<div class="fr-com">' + esc(r.comentario) + '</div>'
                        + (r.respuesta ? '<div class="fr-resp"><b>Respuesta de la Asociación:</b> ' + esc(r.respuesta) + '</div>' : '');
                    lista.appendChild(div);
                });
                if (d.hay_mas) { b.setAttribute('data-page', (d.pagina || 1) + 1); b.disabled = false; } else { b.parentElement.remove(); }
            })
            .catch(function () { b.disabled = false; });
    });
})();
</script>
@endonce
