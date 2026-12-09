{{--
    Indicadores de reservas por inmueble (Propiedades → Indicadores). Por defecto: último mes (30 días)
    por fecha de creación. El filtro consulta rsv.inmuebles-indicadores (JSON) y repinta sin recargar.
    Parámetro opcional: $indInmuebleId (vista de un solo inmueble).
--}}
@php
    $indInmuebleId = $indInmuebleId ?? null;
    [$indDesde, $indHasta] = \App\Services\Rsv\RsvIndicadoresInmuebles::rango('30d');
    $indData = \App\Services\Rsv\RsvIndicadoresInmuebles::calcular($indDesde, $indHasta, 'creacion', $indInmuebleId);
    $indUid = 'indRes' . ($indInmuebleId ?: 'G');
    // Filtro por propiedad (vista global): solo activos, alfabético
    $indProps = $indInmuebleId ? collect() : \App\Models\Rsv\CatalogoInmueble::where('active', true)->orderBy('name')->get(['id', 'name']);
@endphp
<style>
    .ind-res { background:#fff; border:1px solid #f1f5f9; border-radius:10px; padding:12px; }
    .ind-res .ind-flt select, .ind-res .ind-flt input { font-size:10.5px; height:28px; padding:2px 8px; }
    .ind-res table { width:100%; font-size:10.5px; }
    .ind-res th { font-size:8px; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8; font-weight:700; padding:6px; border-bottom:1px solid #eef2f6; white-space:nowrap; text-align:center; }
    .ind-res th:first-child, .ind-res td:first-child { text-align:left; }
    .ind-res td { padding:7px 6px; border-bottom:1px solid #f4f6f9; color:#334155; text-align:center; }
    .ind-res tfoot td { font-weight:800; background:#f8fafc; }
    .ind-res .dot { display:inline-block; width:7px; height:7px; border-radius:50%; margin-right:3px; vertical-align:middle; }
    .ind-res .cero { color:#cbd5e1; }
    .ind-res .kp { border:1px solid #eef2f6; border-radius:8px; padding:8px 10px; background:#fbfcfe; height:100%; }
    .ind-res .kp .l { font-size:8px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#94a3b8; }
    .ind-res .kp .v { font-size:17px; font-weight:800; color:#1e293b; line-height:1.2; }
    .ind-res .kp .s { font-size:9px; color:#64748b; }
</style>

<div class="ind-res mb-3" id="{{ $indUid }}" data-url="{{ route('rsv.inmuebles-indicadores') }}" data-inmueble="{{ $indInmuebleId }}">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
        <div>
            <h6 class="fw-bold mb-0" style="font-size:11px; color:#334155;"><i class="bi bi-bar-chart-line text-success me-1"></i> Indicadores de reservas</h6>
            <div style="font-size:10px; color:#334155;" class="mt-1">
                Mostrando: <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle js-ind-chip-prop" style="font-size:9.5px;">{{ $indInmuebleId ? optional(\App\Models\Rsv\CatalogoInmueble::find($indInmuebleId))->name : 'Todas las propiedades activas' }}</span>
                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle" style="font-size:9.5px;"><i class="bi bi-calendar3"></i> <span class="js-ind-texto">{{ $indData['texto'] }}</span></span>
                <span class="text-muted" style="font-size:9.5px;">· reservas <span class="js-ind-base-txt">creadas</span> en ese periodo</span>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-1 ind-flt">
            @if(!$indInmuebleId)
                <select class="form-select js-ind-prop" style="width:auto;" title="Propiedad">
                    <option value="">Todas las propiedades</option>
                    @foreach($indProps as $ip)
                        <option value="{{ $ip->id }}">{{ $ip->name }}</option>
                    @endforeach
                </select>
            @endif
            <select class="form-select js-ind-rango" style="width:auto;" title="Periodo">
                @foreach(\App\Services\Rsv\RsvIndicadoresInmuebles::RANGOS as $k => $et)
                    <option value="{{ $k }}" @selected($k === '30d')>{{ $et }}</option>
                @endforeach
            </select>
            <input type="date" class="form-control js-ind-desde d-none" style="width:auto;" value="{{ $indData['desde'] }}">
            <input type="date" class="form-control js-ind-hasta d-none" style="width:auto;" value="{{ $indData['hasta'] }}">
            <select class="form-select js-ind-base" style="width:auto;" title="Qué fecha de la reserva se usa para el periodo">
                <option value="creacion">Reservas creadas en el periodo</option>
                <option value="estadia">Llegadas (estadías) en el periodo</option>
            </select>
            <span class="js-ind-cargando d-none text-muted" style="font-size:10px;"><span class="spinner-border spinner-border-sm"></span></span>
        </div>
    </div>

    <div class="row g-2 mb-2 js-ind-kpis"></div>
    <div class="table-responsive"><table><thead class="js-ind-head"></thead><tbody class="js-ind-body"></tbody><tfoot class="js-ind-foot"></tfoot></table></div>
    <div class="text-muted mt-2" style="font-size:9px;">
        <i class="bi bi-info-circle"></i> Solo propiedades activas. <b>Vigentes</b> = reservas que ocupan fechas del inmueble; <b>Caídas</b> = reservas que liberaron las fechas (qué estados cuentan se configura en Reservas → Estados, columna «Fechas del inmueble»).
    </div>
    <script type="application/json" class="js-ind-data">@json($indData)</script>
</div>

<script>
(function () {
    var root = document.getElementById(@json($indUid));
    if (!root || root.__indInit) { return; }
    root.__indInit = true;
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function money(n) { return '$' + Math.round(n || 0).toLocaleString('es-CO'); }
    function num(n) { return n ? '<b>' + n + '</b>' : '<span class="cero">0</span>'; }
    var fijo = !!root.getAttribute('data-inmueble');     // vista de un solo inmueble
    var unSolo = fijo;

    function pintar(d) {
        var selP = root.querySelector('.js-ind-prop');
        unSolo = fijo || !!(selP && selP.value);
        root.querySelector('.js-ind-texto').textContent = d.texto;
        root.querySelector('.js-ind-base-txt').textContent = d.base === 'estadia' ? 'con llegada' : 'creadas';
        var chip = root.querySelector('.js-ind-chip-prop');
        if (chip && selP) { chip.textContent = selP.value ? selP.options[selP.selectedIndex].text : 'Todas las propiedades activas'; }
        var t = d.totales;
        var vigentes = t.total - t.liberan;
        var top = d.filas.slice().sort(function (a, b) { return b.total - a.total; })[0];
        var kp = function (l, v, s, color, tip) { return '<div class="col-6 col-md-3"><div class="kp" title="' + esc(tip || '') + '"><div class="l">' + l + '</div><div class="v" style="' + (color ? 'color:' + color : '') + '">' + v + '</div><div class="s">' + s + '</div></div></div>'; };
        root.querySelector('.js-ind-kpis').innerHTML =
            kp('Total de reservas', t.total, 'en el periodo y propiedad elegidos', '', 'Todas las reservas del periodo, en cualquier estado') +
            kp('Vigentes', vigentes, (t.total ? Math.round(vigentes * 100 / t.total) : 0) + '% · Pendiente, Confirmada, Hospedado, Completada', '#15803d', 'Reservas que ocupan fechas del inmueble') +
            kp('Caídas', t.liberan, t.pct_liberan + '% · Cancelada, Incumplida, Re asignada', t.pct_liberan >= 30 ? '#c2410c' : '#64748b', 'Reservas que liberaron las fechas') +
            (unSolo
                ? kp('Noches reservadas', t.noches, 'de las reservas vigentes', '', 'Suma de noches de las reservas que ocupan fechas')
                : kp('Más reservada', top && top.total ? esc(top.nombre) : '—', top && top.total ? top.total + ' reserva(s) en el periodo' : 'sin reservas', '', 'Propiedad con más reservas en el periodo'));

        var head = '<tr><th>' + (unSolo ? 'Inmueble' : 'Apartamento') + '</th>';
        d.estados.forEach(function (e) { head += '<th title="' + (e.libera ? 'Libera fechas' : 'Ocupa fechas') + '"><span class="dot" style="background:' + esc(e.color) + '"></span>' + esc(e.nombre) + '</th>'; });
        head += '<th>Total</th></tr>';
        root.querySelector('.js-ind-head').innerHTML = head;

        var body = '';
        d.filas.forEach(function (f) {
            body += '<tr><td><b>' + esc(f.nombre) + '</b>' + (f.activo ? '' : ' <span class="badge bg-light text-muted border" style="font-size:8px;">inactivo</span>') + '</td>';
            d.estados.forEach(function (e) { body += '<td>' + num(f.por_estado[e.id]) + '</td>'; });
            body += '<td><b>' + f.total + '</b></td></tr>';
        });
        if (!d.filas.length) { body = '<tr><td colspan="' + (d.estados.length + 2) + '" class="text-muted">Sin inmuebles activos.</td></tr>'; }
        root.querySelector('.js-ind-body').innerHTML = body;

        var foot = '';
        if (!unSolo && d.filas.length > 1) {
            foot = '<tr><td>Total</td>';
            d.estados.forEach(function (e) { foot += '<td>' + (t.por_estado[e.id] || 0) + '</td>'; });
            foot += '<td>' + t.total + '</td></tr>';
        }
        root.querySelector('.js-ind-foot').innerHTML = foot;
    }

    function consultar() {
        var rango = root.querySelector('.js-ind-rango').value;
        var custom = rango === 'custom';
        root.querySelector('.js-ind-desde').classList.toggle('d-none', !custom);
        root.querySelector('.js-ind-hasta').classList.toggle('d-none', !custom);
        var p = new URLSearchParams({ rango: rango, base: root.querySelector('.js-ind-base').value });
        if (custom) { p.set('desde', root.querySelector('.js-ind-desde').value); p.set('hasta', root.querySelector('.js-ind-hasta').value); }
        var selP = root.querySelector('.js-ind-prop');
        var idProp = fijo ? root.getAttribute('data-inmueble') : (selP ? selP.value : '');
        if (idProp) { p.set('inmueble', idProp); }
        var sp = root.querySelector('.js-ind-cargando'); sp.classList.remove('d-none');
        fetch(root.getAttribute('data-url') + '?' + p.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d && d.filas) { pintar(d); } })
            .catch(function () {})
            .finally(function () { sp.classList.add('d-none'); });
    }

    try { pintar(JSON.parse(root.querySelector('.js-ind-data').textContent)); } catch (e) {}
    root.addEventListener('change', function (e) {
        if (e.target.matches('.js-ind-prop, .js-ind-rango, .js-ind-base, .js-ind-desde, .js-ind-hasta')) { consultar(); }
    });
})();
</script>
