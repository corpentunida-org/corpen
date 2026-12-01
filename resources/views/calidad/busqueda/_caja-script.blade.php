{{-- Autocompletado de las cajas de búsqueda .cal-busqueda (se inserta una sola vez por página). --}}
@once
    @push('scripts')
        <script>
            (() => {
                const url = @json(route('calidad.busqueda.sugerencias'));
                const fichaBase = @json(url('calidad/documentos')) + '/';
                const iconos = { radicado: 'bi-upc', titulo: 'bi-file-earmark-pdf', etiqueta: 'bi-tag' };
                const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

                document.querySelectorAll('.cal-busqueda').forEach(form => {
                    const input = form.querySelector('.js-cal-q');
                    const lista = form.querySelector('.js-cal-sugerencias');
                    let temporizador, ultima = '';

                    const cerrar = () => { lista.classList.add('d-none'); lista.innerHTML = ''; };

                    input.addEventListener('input', () => {
                        clearTimeout(temporizador);
                        const q = input.value.trim();
                        if (q.length < 2 || /[+"-]/.test(q.charAt(0))) { cerrar(); return; }
                        temporizador = setTimeout(async () => {
                            ultima = q;
                            const r = await fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                            if (!r.ok || ultima !== input.value.trim()) return;
                            const datos = await r.json();
                            if (!datos.length) { cerrar(); return; }
                            lista.innerHTML = datos.map(s => {
                                const href = s.documento_id ? fichaBase + s.documento_id : null;
                                return `<${href ? 'a href="' + href + '"' : 'button type="button" data-etiqueta="' + esc(s.texto) + '"'} class="list-group-item list-group-item-action d-flex gap-2 align-items-start">
                                    <i class="bi ${iconos[s.tipo] || 'bi-search'} text-muted mt-1"></i>
                                    <span><span class="d-block">${esc(s.texto)}</span><small class="text-muted">${esc(s.detalle)}</small></span>
                                </${href ? 'a' : 'button'}>`;
                            }).join('');
                            lista.classList.remove('d-none');
                        }, 250);
                    });

                    // Palabra clave sugerida: buscar por ella.
                    lista.addEventListener('click', e => {
                        const b = e.target.closest('[data-etiqueta]');
                        if (!b) return;
                        input.value = b.dataset.etiqueta.includes(' ') ? '"' + b.dataset.etiqueta + '"' : b.dataset.etiqueta;
                        form.submit();
                    });
                    input.addEventListener('keydown', e => { if (e.key === 'Escape') cerrar(); });
                    document.addEventListener('click', e => { if (!form.contains(e.target)) cerrar(); });
                });
            })();
        </script>
    @endpush
@endonce
