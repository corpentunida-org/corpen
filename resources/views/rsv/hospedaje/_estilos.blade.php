{{-- Estilos del módulo Hospedador (mobile-first) --}}
<style>
    .hs-wrap { max-width: 1100px; margin: 0 auto; padding: 0 4px; font-size: 14px; }
    .hs-card { background: #fff; border: 1px solid #e5e9f0; border-radius: 10px; padding: 12px; }
    .hs-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
    .hs-kpi { background: #fff; border: 1px solid #e5e9f0; border-radius: 10px; padding: 10px; }
    .hs-kpi .lbl { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: .03em; }
    .hs-kpi .val { font-size: 22px; font-weight: 700; color: #0f172a; }
    .hs-kpi-alerta { border-color: #f59e0b; background: #fffbeb; }
    .hs-kpi-alerta .val { color: #b45309; }
    .hs-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .hs-lbl { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: .03em; }
    .hs-badge { display: inline-block; font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 99px; border: 1px solid #cbd5e1; background: #f1f5f9; color: #334155; white-space: nowrap; }
    .hs-ok { background: #dcfce7; color: #15803d; border-color: #86efac; }
    .hs-info { background: #e0f2fe; color: #0369a1; border-color: #7dd3fc; }
    .hs-warn { background: #fef3c7; color: #b45309; border-color: #fcd34d; }
    .hs-bad { background: #fee2e2; color: #b91c1c; border-color: #fca5a5; }
    .hs-wrap details > summary { cursor: pointer; }
    .hs-wrap .btn { min-height: 34px; }
    /* Detalle: contacto, saldo, personas, acompañantes agregados, entregas, fotos */
    .hs-contacto { display: flex; flex-wrap: wrap; gap: 6px; }
    .hs-contacto .btn { max-width: 100%; }
    .hs-saldo { display: inline-block; font-weight: 700; color: #b91c1c; background: #fee2e2; border: 1px solid #fca5a5; border-radius: 8px; padding: 4px 10px; }
    .hs-persona { display: flex; align-items: center; gap: 4px; padding: 6px 8px; border: 1px solid #e5e9f0; border-radius: 8px; margin-bottom: 4px; }
    .hs-nuevo { border: 1px dashed #93c5fd; background: #f8fbff; border-radius: 8px; padding: 8px; margin-bottom: 6px; }
    .hs-checklist { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
    .hs-check-item { border: 1px solid #e5e9f0; border-radius: 8px; padding: 8px; margin: 0; }
    .hs-fotos-prev { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
    .hs-foto { position: relative; width: 72px; height: 72px; border-radius: 8px; overflow: hidden; border: 1px solid #e5e9f0; background: #f8fafc; }
    .hs-foto img { width: 100%; height: 100%; object-fit: cover; }
    .hs-foto-sin { font-size: 10px; text-align: center; padding-top: 14px; color: #64748b; }
    .hs-foto-x { position: absolute; top: 2px; right: 2px; width: 24px; height: 24px; line-height: 20px; border: 0; border-radius: 50%; background: rgba(15, 23, 42, .75); color: #fff; font-size: 16px; padding: 0; }
    .hs-form-linea { display: flex; gap: 8px; }
    .hs-peligro { border-color: #fecaca; }
    /* Selector de inmueble (arriba): todo el panel queda acotado a él */
    .hs-inm-bar { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px 20px; border-left: 4px solid #16a34a; }
    .hs-inm-sel { flex: 1 1 280px; max-width: 480px; }
    .hs-inm-info { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; color: #475569; padding-bottom: 6px; }
    /* Chips de estado (mismos del panel de reservas); en celular se desplazan de lado */
    .hs-chips { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .hs-chips-lbl { font-size: 11px; font-weight: 600; letter-spacing: .05em; color: #94a3b8; text-transform: uppercase; margin-right: 2px; }
    .hs-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border: 1px solid #e2e8f0; border-radius: 99px; background: #fff; color: #334155; font-size: 13px; white-space: nowrap; text-decoration: none; }
    .hs-chip:hover { border-color: #94a3b8; color: #0f172a; }
    .hs-chip.activo { background: #ecfdf5; border-color: #16a34a; color: #166534; font-weight: 600; }
    .hs-chip.vacio { opacity: .6; }
    .hs-chip-dot { width: 8px; height: 8px; border-radius: 50%; flex: 0 0 8px; }
    .hs-chip-cnt { background: #f1f5f9; color: #475569; border-radius: 99px; padding: 0 7px; font-size: 12px; font-weight: 600; }
    .hs-chip.activo .hs-chip-cnt { background: #16a34a; color: #fff; }
    /* El tema pone los botones en mayúsculas y letra pequeña: en celular se leen mal */
    .hs-wrap .btn, .hs-modal-botones .btn { text-transform: none; font-size: 14px; letter-spacing: normal; font-weight: 600; }
    @media (max-width: 767.98px) {
        .hs-checklist { grid-template-columns: 1fr; }
        .hs-chips { flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; -webkit-overflow-scrolling: touch; }
        .hs-chip { padding: 7px 12px; }
        .hs-form-linea { flex-direction: column; }
        .hs-form-linea .btn, .hs-contacto .btn, .hs-modal-botones .btn { width: 100%; }
        .hs-modal-botones { flex-direction: column-reverse; align-items: stretch; }
        .hs-modal-botones > * { margin: 4px 0 !important; }
        .hs-persona { padding: 10px; }
        .hs-wrap .form-check-input { width: 1.3em; height: 1.3em; }
        .hs-foto-x { width: 28px; height: 28px; }
        .hs-kpis { grid-template-columns: repeat(2, 1fr); }
        .hs-grid { grid-template-columns: 1fr; }
        .hs-wrap { font-size: 15px; }
        .hs-wrap .form-control, .hs-wrap .form-select { font-size: 16px; } /* evita el zoom de iOS */
        .hs-wrap .btn { min-height: 42px; }
    }
</style>
