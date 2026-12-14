{{-- JS del detalle de hospedaje (vanilla). Todo lo que se valida aquí se repite en el backend. --}}
<script>
(function () {
    'use strict';

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const ahoraLocal = () => {
        const d = new Date(); d.setSeconds(0, 0);
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
    };
    const TITULAR = @json((string) optional($reserva->user)->name);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('#form-ingreso input[name="_token"]')?.value || '';

    /** Modal Bootstrap si está cargado; si no, confirm() nativo. */
    function confirmar(idModal, idBoton, textoAlternativo, alConfirmar) {
        const el = document.getElementById(idModal);
        if (window.bootstrap && bootstrap.Modal && el) {
            const modal = bootstrap.Modal.getOrCreateInstance(el);
            const btn = document.getElementById(idBoton);
            const nuevo = btn.cloneNode(true); // quita listeners anteriores
            btn.replaceWith(nuevo);
            nuevo.addEventListener('click', () => alConfirmar(nuevo, modal));
            modal.show();
        } else if (window.confirm(textoAlternativo)) {
            alConfirmar(null, null);
        }
    }

    function bloquear(btn, texto) {
        if (!btn) return;
        btn.disabled = true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>${esc(texto)}`;
    }

    // ── Fotos: acumula tomas de cámara, miniaturas y quitar antes de enviar ──────────────
    document.querySelectorAll('.hs-fotos').forEach((caja) => {
        const input = caja.querySelector('[data-fotos-input]');
        const prev = caja.querySelector('[data-fotos-prev]');
        const info = caja.querySelector('[data-fotos-info]');
        const max = parseInt(caja.dataset.max || '10', 10);
        const maxKb = parseInt(caja.dataset.maxKb || '5120', 10);
        const textoBase = info.textContent;
        if (typeof DataTransfer === 'undefined') return; // navegador antiguo: input normal
        let archivos = [];

        const pintar = () => {
            const dt = new DataTransfer();
            archivos.forEach((f) => dt.items.add(f));
            input.files = dt.files;
            prev.innerHTML = '';
            archivos.forEach((f, i) => {
                const fig = document.createElement('div');
                fig.className = 'hs-foto';
                const esImg = /^image\/(jpeg|png|webp|gif)$/.test(f.type);
                fig.innerHTML = (esImg ? `<img alt="">` : `<div class="hs-foto-sin"><i class="bi bi-image"></i><br>${esc(f.name.slice(-12))}</div>`)
                    + `<button type="button" class="hs-foto-x" aria-label="Quitar foto">&times;</button>`;
                if (esImg) {
                    const url = URL.createObjectURL(f);
                    const img = fig.querySelector('img');
                    img.src = url; img.onload = () => URL.revokeObjectURL(url);
                }
                fig.querySelector('button').addEventListener('click', () => { archivos.splice(i, 1); pintar(); });
                prev.appendChild(fig);
            });
            info.textContent = archivos.length ? `${archivos.length} de ${max} foto(s).` : textoBase;
        };

        input.addEventListener('change', () => {
            const avisos = [];
            Array.from(input.files).forEach((f) => {
                const tipoOk = /^image\//.test(f.type) || /\.(heic|heif)$/i.test(f.name);
                if (!tipoOk) { avisos.push(`«${f.name}» no es una imagen.`); return; }
                if (f.size > maxKb * 1024) { avisos.push(`«${f.name}» pesa más de ${Math.round(maxKb / 1024)} MB.`); return; }
                if (archivos.length >= max) { avisos.push(`Máximo ${max} fotos.`); return; }
                if (!archivos.some((a) => a.name === f.name && a.size === f.size && a.lastModified === f.lastModified)) archivos.push(f);
            });
            pintar();
            if (avisos.length) info.textContent += ' ' + [...new Set(avisos)].join(' ');
        });
        caja.contarFotos = () => archivos.length;
    });

    // ── Formularios simples: evitar doble envío ────────────────────────────────────────
    document.querySelectorAll('form[data-un-envio]').forEach((f) => {
        f.addEventListener('submit', () => {
            setTimeout(() => f.querySelectorAll('button:not([type="button"])').forEach((b) => bloquear(b, 'Enviando…')), 0);
        });
    });

    // ── Ingreso (check-in) ─────────────────────────────────────────────────────────────
    const form = document.getElementById('form-ingreso');
    if (form) {
        const capacidad = parseInt(form.dataset.capacidad || '0', 10);
        const docInput = document.getElementById('ing-documento');
        const docEstado = document.getElementById('doc-estado');
        const fecha = document.getElementById('ing-fecha');
        const lista = document.getElementById('nuevos-lista');
        const tpl = document.getElementById('tpl-nuevo');
        const btnAgregar = document.getElementById('btn-agregar-acomp');
        const cupo = document.getElementById('cupo');
        let docOk = null, docPendiente = null, docTimer = null, indice = 1000;

        // Documento del titular: se consulta al servidor (no se expone en el HTML)
        const normalizar = (v) => String(v || '').replace(/[^0-9A-Za-z]+/g, '').toUpperCase();
        const pintarDoc = () => {
            if (docOk === true) docEstado.innerHTML = '<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> Coincide con el titular</span>';
            else if (docOk === false) docEstado.innerHTML = '<span class="text-danger fw-semibold"><i class="bi bi-x-circle-fill"></i> No coincide</span>';
            else docEstado.innerHTML = normalizar(docInput.value) ? '<span class="text-muted">Verificando…</span>' : '';
            docInput.classList.toggle('is-valid', docOk === true);
            docInput.classList.toggle('is-invalid', docOk === false);
        };
        const verificarDoc = () => {
            const doc = normalizar(docInput.value);
            if (!doc) { docOk = null; pintarDoc(); return Promise.resolve(null); }
            docOk = null; pintarDoc();
            docPendiente = fetch(form.dataset.verificar, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ documento: doc }),
            }).then((r) => r.ok ? r.json() : Promise.reject(r.status))
              .then((j) => { if (normalizar(docInput.value) === doc) { docOk = !!j.coincide; pintarDoc(); } return docOk; })
              .catch(() => { docEstado.innerHTML = '<span class="text-muted">No se pudo verificar ahora; se validará al registrar.</span>'; docOk = null; return null; });
            return docPendiente;
        };
        docInput.addEventListener('input', () => { clearTimeout(docTimer); docOk = null; pintarDoc(); docTimer = setTimeout(verificarDoc, 400); });
        if (docInput.value) verificarDoc();

        // Fecha: no futura
        const actualizarMax = () => { fecha.max = ahoraLocal(); };
        fecha.addEventListener('focus', actualizarMax);
        actualizarMax();

        // Cupo en vivo: titular + acompañantes presentes + agregados
        const contar = () => 1 + form.querySelectorAll('[data-presente]:checked').length + lista.querySelectorAll('[data-nuevo]').length;
        const pintarCupo = () => {
            const n = contar();
            if (capacidad > 0) {
                const libres = Math.max(0, capacidad - n);
                cupo.innerHTML = n > capacidad
                    ? `<span class="text-danger fw-semibold">${n} de ${capacidad} personas — supera la capacidad del apartamento</span>`
                    : `<span class="${libres ? 'text-muted' : 'text-warning fw-semibold'}">${n} de ${capacidad} personas — puedes agregar hasta ${libres}</span>`;
                btnAgregar.disabled = n >= capacidad;
            } else {
                cupo.textContent = `${n} persona(s)`;
            }
        };
        btnAgregar.addEventListener('click', () => {
            if (capacidad > 0 && contar() >= capacidad) return;
            const div = document.createElement('div');
            div.innerHTML = tpl.innerHTML.replaceAll('__I__', String(indice++));
            const tarjeta = div.firstElementChild;
            lista.appendChild(tarjeta);
            tarjeta.querySelector('[data-campo="nombre"]').focus();
            pintarCupo();
        });
        lista.addEventListener('click', (e) => {
            const b = e.target.closest('[data-quitar]');
            if (b) { b.closest('[data-nuevo]').remove(); pintarCupo(); }
        });
        form.querySelectorAll('[data-presente]').forEach((c) => c.addEventListener('change', pintarCupo));
        pintarCupo();

        // Elementos entregados: detalle visible solo al marcar
        form.querySelectorAll('[data-check-item]').forEach((item) => {
            const chk = item.querySelector('[data-check]');
            const det = item.querySelector('[data-check-det]');
            const sync = () => {
                det.hidden = !chk.checked;
                det.querySelectorAll('input').forEach((i) => {
                    i.disabled = !chk.checked;
                    if (i.dataset.campo === 'cantidad' || i.dataset.campo === 'placa') i.required = chk.checked;
                });
            };
            chk.addEventListener('change', sync);
            sync();
        });
        const placa = form.querySelector('[data-campo="placa"]');
        if (placa) placa.addEventListener('input', () => { placa.value = placa.value.toUpperCase(); });

        // Resumen + confirmación
        const btnIngreso = document.getElementById('btn-ingreso');
        btnIngreso.addEventListener('click', async () => {
            actualizarMax();
            if (!form.reportValidity()) return;
            if (fecha.value && fecha.value > ahoraLocal()) { fecha.setCustomValidity('La fecha y hora de ingreso no puede ser futura.'); fecha.reportValidity(); fecha.setCustomValidity(''); return; }
            if (docOk !== true) { clearTimeout(docTimer); await verificarDoc(); }
            if (docOk === false) { docInput.focus(); docEstado.scrollIntoView({ block: 'center' }); return; }
            if (capacidad > 0 && contar() > capacidad) { cupo.scrollIntoView({ block: 'center' }); return; }

            const presentes = Array.from(form.querySelectorAll('[data-presente]:checked')).map((c) => c.dataset.nombre);
            const ausentes = Array.from(form.querySelectorAll('[data-presente]:not(:checked)')).map((c) => c.dataset.nombre);
            const agregados = Array.from(lista.querySelectorAll('[data-nuevo]')).map((t) =>
                `${t.querySelector('[data-campo="nombre"]').value} ${t.querySelector('[data-campo="apellidos"]').value}`.trim());
            const entregados = Array.from(form.querySelectorAll('[data-check-item]')).filter((it) => it.querySelector('[data-check]').checked).map((it) => {
                const etiqueta = it.querySelector('[data-check]').dataset.etiqueta;
                const val = (c) => it.querySelector(`[data-campo="${c}"]`)?.value?.trim();
                const extra = [val('cantidad') ? `×${val('cantidad')}` : '', val('placa') ? `placa ${normalizar(val('placa'))}` : '', val('numero') ? `n.º ${val('numero')}` : ''].filter(Boolean).join(' · ');
                return extra ? `${etiqueta} (${extra})` : etiqueta;
            });
            const fotos = form.querySelector('.hs-fotos')?.contarFotos?.() ?? form.querySelector('[data-fotos-input]').files.length;
            const fechaTxt = fecha.value ? new Date(fecha.value).toLocaleString('es-CO', { dateStyle: 'short', timeStyle: 'short' }) : 'ahora';
            const li = (arr, vacio) => arr.length ? `<ul class="mb-1 ps-3">${arr.map((x) => `<li>${esc(x)}</li>`).join('')}</ul>` : `<div class="text-muted mb-1">${vacio}</div>`;
            const excep = form.querySelector('[name="excepcional"]')?.checked;

            document.getElementById('resumen-ingreso').innerHTML = `
                <div class="mb-2"><div class="hs-lbl">Titular</div>${esc(TITULAR)}
                    · documento <strong>${esc(normalizar(docInput.value))}</strong>
                    ${docOk === true ? '<span class="text-success"><i class="bi bi-check-circle-fill"></i> verificado</span>' : '<span class="text-muted">(se verifica al registrar)</span>'}</div>
                <div class="mb-2"><div class="hs-lbl">Acompañantes presentes</div>${li(presentes, 'Ninguno')}
                    ${ausentes.length ? `<div class="text-muted">No llegaron: ${esc(ausentes.join(', '))}</div>` : ''}</div>
                <div class="mb-2"><div class="hs-lbl">Agregados al ingreso</div>${li(agregados, 'Ninguno')}</div>
                <div class="mb-2"><div class="hs-lbl">Total de personas</div>${contar()}${capacidad ? ` de ${capacidad}` : ''}</div>
                <div class="mb-2"><div class="hs-lbl">Fecha y hora de ingreso</div>${esc(fechaTxt)}</div>
                <div class="mb-2"><div class="hs-lbl">Elementos entregados</div>${li(entregados, 'Nada marcado')}</div>
                <div class="mb-0"><div class="hs-lbl">Fotos adjuntas</div>${fotos}</div>
                ${excep ? '<div class="alert alert-warning small mt-2 mb-0">Ingreso excepcional autorizado por administración.</div>' : ''}`;

            confirmar('modal-ingreso', 'btn-confirmar-ingreso', '¿Registrar el ingreso? La reserva quedará «Hospedado / En Curso».', (btnModal) => {
                bloquear(btnModal, 'Registrando…');
                bloquear(btnIngreso, 'Registrando…');
                form.submit();
            });
        });
    }

    // ── Incumplida: observación obligatoria + confirmación ─────────────────────────────
    const formInc = document.getElementById('form-incumplida');
    const btnInc = document.getElementById('btn-incumplida');
    if (formInc && btnInc) {
        btnInc.addEventListener('click', () => {
            if (!formInc.reportValidity()) return;
            confirmar('modal-incumplida', 'btn-confirmar-incumplida',
                '¿Confirmas que el asociado no llegó? Esta acción cambia la reserva a Incumplida y no se puede deshacer.', (btnModal) => {
                    bloquear(btnModal, 'Guardando…');
                    bloquear(btnInc, 'Guardando…');
                    formInc.submit();
                });
        });
    }
})();
</script>
