{{--
    Alerta de permisos laborales por resolver (barra superior), al estilo del Centro de Soportes:
    ícono con contador y submenú de acceso rápido (cada pendiente lleva a su solicitud); mientras haya pendientes el ícono pulsa y el contador
    late. El aviso con la lista y el acceso directo a gestionar sale al abrir la aplicación y otra vez
    cada vez que llega una solicitud nueva (ids ya vistos en sessionStorage), marcándola «Nueva».
    Solo para quien resuelve: el jefe (aprobador) y Talento Humano con sgrh.permiso.th.correo.
--}}
@php
    $mostrarAlertaPermisos = false;
    if (auth()->check()) {
        try {
            $mostrarAlertaPermisos = app(\App\Services\Sgrh\PermisoLaboralService::class)->recibeAlertas(auth()->user());
        } catch (\Throwable $e) {
            $mostrarAlertaPermisos = false;   // módulo sin tablas o sin permisos sembrados
        }
    }
@endphp
@if ($mostrarAlertaPermisos)
    <style>
        /* Mismo llamado de atención que el ícono de Soportes, en el color de permisos. */
        #alertaPermisosBoton .notification-bell { color: #c2410c; }
        @keyframes permisosPulsoAtencion {
            0%, 100% { transform: scale(1); }
            25% { transform: scale(2.4); }
            50% { transform: scale(1); }
            75% { transform: scale(2.1); }
        }
        #alertaPermisosBoton .notification-bell.pulso-atencion-permisos { display: inline-block; animation: permisosPulsoAtencion 1.4s ease-in-out 2; }
        @keyframes permisosLatido {
            0% { box-shadow: 0 0 0 0 rgba(194, 65, 12, .6); }
            70% { box-shadow: 0 0 0 8px rgba(194, 65, 12, 0); }
            100% { box-shadow: 0 0 0 0 rgba(194, 65, 12, 0); }
        }
        /* Contador con el mismo pulso naranja del de Soportes mientras haya pendientes. */
        #contadorPermisos.latido-permisos {
            background: linear-gradient(135deg, #FFD166, #F77F00) !important;
            animation: permisosLatido 2s infinite;
        }
        /* Mientras haya pendientes el calendario «timbra» cada 4 s (y crece en cada consulta). */
        @keyframes permisosTimbre {
            0%, 70%, 100% { transform: rotate(0) scale(1); }
            74% { transform: rotate(-16deg) scale(1.3); }
            78% { transform: rotate(16deg) scale(1.3); }
            82% { transform: rotate(-12deg) scale(1.25); }
            86% { transform: rotate(12deg) scale(1.2); }
            92% { transform: rotate(0) scale(1.1); }
        }
        #alertaPermisosBoton .notification-bell.con-pendientes { display: inline-block; animation: permisosTimbre 4s ease-in-out infinite; }
    </style>
    <div class="dropdown nxl-h-item me-2" id="alertaPermisosComponent">
        <div class="nxl-head-link position-relative" id="alertaPermisosBoton" data-bs-toggle="dropdown" role="button"
            aria-haspopup="true" aria-expanded="false" title="Permisos laborales por aprobar" aria-label="Permisos laborales por aprobar">
            <i class="feather-calendar notification-bell"></i>
            <span class="badge bg-danger nxl-h-badge d-none" id="contadorPermisos" aria-label="Permisos por aprobar"></span>
        </div>
        {{-- Submenú de acceso rápido: cada pendiente lleva directo a su solicitud. --}}
        <div class="dropdown-menu dropdown-menu-end nxl-h-dropdown p-0" aria-labelledby="alertaPermisosBoton" style="width: 340px; max-width: 92vw;">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                <h6 class="fw-bold mb-0">Permisos laborales</h6>
                <span class="badge bg-soft-warning text-warning" id="permisosMenuTotal">0 por aprobar</span>
            </div>
            <div id="permisosMenuLista" style="max-height: 320px; overflow-y: auto;">
                <div class="text-center text-muted small py-4">Cargando…</div>
            </div>
            <div class="d-flex border-top">
                <a href="{{ route('sgrh.permiso.solicitud.bandeja', ['estado' => 'pendientes']) }}" id="permisosMenuBandeja"
                    class="flex-fill text-center py-2 small fw-semibold text-primary">Ver todos los pendientes</a>
                <a href="{{ route('sgrh.permiso.solicitud.bandeja', ['estado' => 'todos']) }}"
                    class="flex-fill text-center py-2 small text-muted border-start">Ir a Aprobar permisos</a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const URL_ALERTAS = @json(route('sgrh.permiso.alertas'));
            // Ids de solicitudes ya avisadas en esta sesión del navegador: el aviso vuelve a salir
            // solo cuando llega una que no estaba (cada solicitud nueva se avisa una vez).
            const CLAVE_VISTOS = 'permisos_alerta_ids_{{ auth()->id() }}';
            const SONDEO_MS = 2 * 60 * 1000;
            let datos = null;
            let avisoEnCurso = false;

            function vistos() {
                try { return new Set(JSON.parse(sessionStorage.getItem(CLAVE_VISTOS) || '[]')); } catch (e) { return new Set(); }
            }
            function guardarVistos(ids) {
                try { sessionStorage.setItem(CLAVE_VISTOS, JSON.stringify(ids)); } catch (e) { /* sin almacenamiento */ }
            }

            function pintarContador(n) {
                const badge = document.getElementById('contadorPermisos');
                const boton = document.getElementById('alertaPermisosBoton');
                if (!badge || !boton) { return; }
                badge.textContent = n > 99 ? '99+' : String(n);
                badge.classList.toggle('d-none', n <= 0);
                badge.classList.toggle('latido-permisos', n > 0);
                boton.querySelector('.notification-bell')?.classList.toggle('con-pendientes', n > 0);
                boton.title = n > 0 ? `${n} permiso(s) laboral(es) por aprobar` : 'Permisos laborales por aprobar';
            }

            // Pulso del ícono (como el de Soportes) cada vez que se consulta y hay pendientes.
            function pulsar() {
                const icono = document.querySelector('#alertaPermisosBoton .notification-bell');
                if (!icono) { return; }
                icono.classList.remove('pulso-atencion-permisos');
                void icono.offsetWidth;   // reinicia la animación
                icono.classList.remove('con-pendientes');   // el pulso grande manda sobre el timbre
                icono.classList.add('pulso-atencion-permisos');
                setTimeout(() => { icono.classList.remove('pulso-atencion-permisos'); icono.classList.toggle('con-pendientes', (datos?.pendientes_count || 0) > 0); }, 3000);
            }

            // Submenú del ícono: lista de pendientes con acceso directo a cada una.
            function pintarMenu(d) {
                const lista = document.getElementById('permisosMenuLista');
                const total = document.getElementById('permisosMenuTotal');
                const bandeja = document.getElementById('permisosMenuBandeja');
                if (!lista) { return; }
                const n = d.pendientes_count || 0;
                if (total) { total.textContent = `${n} por aprobar`; }
                if (bandeja && d.bandeja_url) { bandeja.href = d.bandeja_url; }
                if (n === 0) {
                    lista.innerHTML = '<div class="text-center text-muted small py-4"><i class="feather-check-circle d-block fs-4 mb-1"></i>No tienes permisos por aprobar.</div>';
                    return;
                }
                const ya = vistos();
                lista.innerHTML = d.pendientes.map(p => `
                    <a href="${escapar(p.url)}" class="d-block px-3 py-2 border-bottom text-decoration-none" style="color:inherit;">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <span class="fw-semibold small text-dark">#${p.id} · ${escapar(p.nombre)}</span>
                            ${ya.has(p.id) ? '' : '<span class="badge" style="background:#c2410c; font-size:10px;">Nueva</span>'}
                        </div>
                        <div class="text-muted" style="font-size:11.5px;">${escapar(p.detalle)}</div>
                        <div style="font-size:11px; color:#c2410c; font-weight:600;">${escapar(p.estado)}</div>
                    </a>`).join('')
                    + (n > d.pendientes.length ? `<div class="text-center text-muted small py-2">y ${n - d.pendientes.length} más…</div>` : '');
            }

            function escapar(t) {
                const d = document.createElement('div');
                d.textContent = t ?? '';
                return d.innerHTML;
            }

            function avisar(intentos) {
                if (!datos || datos.pendientes_count <= 0 || typeof Swal === 'undefined' || avisoEnCurso) { return; }
                const ya = vistos();
                const nuevos = (datos.ids || []).filter(id => !ya.has(id));
                if (nuevos.length === 0) { return; }
                // Si ya hay otro aviso abierto (Soportes, Interacciones) se espera a que se cierre.
                if (Swal.isVisible && Swal.isVisible()) {
                    if (intentos < 20) { setTimeout(() => avisar(intentos + 1), 3000); }
                    return;
                }
                avisoEnCurso = true;
                guardarVistos(datos.ids || []);
                pintarMenu(datos);   // quita la marca «Nueva» del submenú

                const n = datos.pendientes_count;
                const esNueva = new Set(nuevos);
                const items = datos.pendientes.map(p => `
                    <div style="text-align:left; padding:8px 10px; margin-bottom:6px; background:${esNueva.has(p.id) ? '#fff7ed' : '#fff'}; border:1px solid #f1f1f1; border-left:3px solid ${esNueva.has(p.id) ? '#c2410c' : '#FFB500'}; border-radius:6px;">
                        <div style="font-size:13px; font-weight:600; color:#212529;">${escapar(p.nombre)}${esNueva.has(p.id) ? ' <span style="background:#c2410c; color:#fff; font-size:10px; padding:1px 6px; border-radius:8px; margin-left:4px;">Nueva</span>' : ''}</div>
                        <div style="font-size:11.5px; color:#6c757d; margin-top:2px;">${escapar(p.detalle)} · <span style="color:#09165D; font-weight:700;">${escapar(p.estado)}</span></div>
                    </div>`).join('');
                const mas = n > datos.pendientes.length ? `<div style="text-align:center; font-size:12px; color:#6c757d;">y ${n - datos.pendientes.length} más...</div>` : '';
                const subtitulo = nuevos.length === n
                    ? `Tienes ${n} permiso(s) esperando tu aprobación`
                    : `${nuevos.length} solicitud(es) nueva(s) · ${n} en total esperando tu aprobación`;

                Swal.fire({
                    html: `
                        <div style="margin:-20px -24px 16px -24px; padding:16px 24px 14px 24px; background:linear-gradient(135deg,#09165D 0%,#1d3a8a 60%,#2563eb 100%); color:#fff; border-radius:8px 8px 0 0;">
                            <div style="font-weight:700; font-size:16px;">Permisos laborales</div>
                            <div style="font-size:12px; opacity:.85; margin-top:2px;">${subtitulo}</div>
                        </div>
                        <div style="max-height:240px; overflow-y:auto; padding:0 2px;">${items}${mas}</div>
                    `,
                    showConfirmButton: true,
                    confirmButtonText: 'Gestionar ahora',
                    confirmButtonColor: '#16a34a',
                    // La página termina con SweetAlert 9 (lo trae vendors.min.js): sin showDenyButton ni
                    // result.isConfirmed; «Más tarde» va como botón de cancelar y se lee result.value.
                    showCancelButton: true,
                    cancelButtonText: 'Más tarde',
                    cancelButtonColor: '#6c757d',
                    allowOutsideClick: false,
                    width: 420,
                    padding: '20px 24px 24px 24px',
                }).then((r) => {
                    avisoEnCurso = false;
                    if (r && (r.isConfirmed || r.value === true)) {
                        // Una sola nueva: directo a ella; si no, a la bandeja de pendientes.
                        const una = nuevos.length === 1 ? datos.pendientes.find(p => p.id === nuevos[0]) : null;
                        window.location.href = (una && una.url) || datos.unica_url || datos.bandeja_url;
                    }
                });
            }

            function consultar() {
                fetch(URL_ALERTAS, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, silent: true })
                    .then(r => r.ok ? r.json() : null)
                    .then(d => {
                        if (!d) { return; }
                        datos = d;
                        const n = d.pendientes_count || 0;
                        pintarContador(n);
                        pintarMenu(d);
                        if (n > 0) {
                            pulsar();
                            setTimeout(() => avisar(0), 1500);   // deja pasar primero los avisos de Soportes
                        }
                    })
                    .catch(() => { /* sin conexión: se reintenta en el siguiente sondeo */ });
            }

            document.addEventListener('DOMContentLoaded', function () {
                consultar();
                setInterval(consultar, SONDEO_MS);
            });
        })();
    </script>
@endif
