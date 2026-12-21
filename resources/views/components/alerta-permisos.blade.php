{{--
    Alerta de permisos laborales por resolver (barra superior), al estilo del Centro de Soportes:
    ícono con contador que lleva a la bandeja y, al abrir la aplicación (una vez por sesión del
    navegador), un aviso con la lista y el acceso directo a gestionar.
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
    <div class="nxl-h-item me-2" id="alertaPermisosComponent">
        <a href="{{ route('sgrh.permiso.solicitud.bandeja', ['estado' => 'pendientes']) }}" class="nxl-head-link position-relative"
            id="alertaPermisosBoton" title="Permisos laborales por aprobar" aria-label="Permisos laborales por aprobar">
            <i class="feather-calendar notification-bell"></i>
            <span class="badge bg-danger nxl-h-badge d-none" id="contadorPermisos" aria-label="Permisos por aprobar"></span>
        </a>
    </div>

    <script>
        (function () {
            const URL_ALERTAS = @json(route('sgrh.permiso.alertas'));
            const CLAVE_SESION = 'permisos_alerta_vista_{{ auth()->id() }}';
            let datos = null;

            function pintarContador(n) {
                const badge = document.getElementById('contadorPermisos');
                const boton = document.getElementById('alertaPermisosBoton');
                if (!badge || !boton) { return; }
                badge.textContent = n > 99 ? '99+' : String(n);
                badge.classList.toggle('d-none', n <= 0);
                boton.title = n > 0 ? `${n} permiso(s) laboral(es) por aprobar` : 'Permisos laborales por aprobar';
            }

            function escapar(t) {
                const d = document.createElement('div');
                d.textContent = t ?? '';
                return d.innerHTML;
            }

            // Aviso al abrir la aplicación: una vez por sesión del navegador y solo si hay pendientes.
            function avisar(intentos) {
                if (!datos || datos.pendientes_count <= 0 || typeof Swal === 'undefined') { return; }
                try { if (sessionStorage.getItem(CLAVE_SESION)) { return; } } catch (e) { /* sin almacenamiento */ }
                // Si ya hay otro aviso abierto (Soportes, Interacciones) se espera a que se cierre.
                if (Swal.isVisible && Swal.isVisible()) {
                    if (intentos < 20) { setTimeout(() => avisar(intentos + 1), 3000); }
                    return;
                }
                try { sessionStorage.setItem(CLAVE_SESION, '1'); } catch (e) { /* sin almacenamiento */ }

                const n = datos.pendientes_count;
                const items = datos.pendientes.map(p => `
                    <div style="text-align:left; padding:8px 10px; margin-bottom:6px; background:#fff; border:1px solid #f1f1f1; border-left:3px solid #FFB500; border-radius:6px;">
                        <div style="font-size:13px; font-weight:600; color:#212529;">${escapar(p.nombre)}</div>
                        <div style="font-size:11.5px; color:#6c757d; margin-top:2px;">${escapar(p.detalle)} · <span style="color:#09165D; font-weight:700;">${escapar(p.estado)}</span></div>
                    </div>`).join('');
                const mas = n > datos.pendientes.length ? `<div style="text-align:center; font-size:12px; color:#6c757d;">y ${n - datos.pendientes.length} más...</div>` : '';

                Swal.fire({
                    html: `
                        <div style="margin:-20px -24px 16px -24px; padding:16px 24px 14px 24px; background:linear-gradient(135deg,#09165D 0%,#1d3a8a 60%,#2563eb 100%); color:#fff; border-radius:8px 8px 0 0;">
                            <div style="font-weight:700; font-size:16px;">Permisos laborales</div>
                            <div style="font-size:12px; opacity:.85; margin-top:2px;">Tienes ${n} permiso(s) esperando tu aprobación</div>
                        </div>
                        <div style="max-height:240px; overflow-y:auto; padding:0 2px;">${items}${mas}</div>
                    `,
                    showConfirmButton: true,
                    confirmButtonText: 'Gestionar ahora',
                    confirmButtonColor: '#16a34a',
                    showDenyButton: true,
                    denyButtonText: 'Más tarde',
                    denyButtonColor: '#6c757d',
                    allowOutsideClick: false,
                    width: 420,
                    padding: '20px 24px 24px 24px',
                }).then((r) => {
                    if (r.isConfirmed) {
                        window.location.href = datos.unica_url || datos.bandeja_url;
                    }
                });
            }

            function consultar(conAviso) {
                fetch(URL_ALERTAS, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, silent: true })
                    .then(r => r.ok ? r.json() : null)
                    .then(d => {
                        if (!d) { return; }
                        datos = d;
                        pintarContador(d.pendientes_count || 0);
                        const boton = document.getElementById('alertaPermisosBoton');
                        if (boton && d.bandeja_url) { boton.href = d.unica_url || d.bandeja_url; }
                        if (conAviso) { setTimeout(() => avisar(0), 1500); }   // deja pasar primero los avisos de Soportes
                    })
                    .catch(() => { /* sin conexión: se reintenta en el siguiente sondeo */ });
            }

            document.addEventListener('DOMContentLoaded', function () {
                consultar(true);
                setInterval(() => consultar(false), 5 * 60 * 1000);
            });
        })();
    </script>
@endif
