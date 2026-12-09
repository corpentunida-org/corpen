{{-- asociados/partials/styles.blade.php --}}
<style>
    /* =========================================================
       0. VARIABLES GLOBALES
       ========================================================= */
    :root {
        --bg-main: #f8fafc;
        --bg-white: #ffffff;
        --text-dark: #0f172a;
        --text-muted: #64748b;
        --text-light-muted: #94a3b8;

        --border-color: #e2e8f0;
        --border-input: #cbd5e1;
        --shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.04);
        --shadow-md: 0 6px 16px rgba(15, 23, 42, 0.08);

        --radius-md: 6px;
        --radius-lg: 8px;
        --transition-base: all 0.15s ease-in-out;
        --font-family-base: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    }

    /* =========================================================
       1. ENVOLTURA PRINCIPAL
       ========================================================= */
    .task-index-wrapper {
        padding: 1.5rem;
        background-color: var(--bg-main);
        min-height: calc(100vh - 60px);
        font-family: var(--font-family-base);
    }

    @media (max-width: 768px) {
        .task-index-wrapper {
            padding: 1rem;
        }
    }

    /* =========================================================
       2. HEADER DEL MÓDULO
       ========================================================= */
    .index-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 1.5rem;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 0.9rem;
    }

    .system-tag {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--text-muted);
        font-weight: 700;
        display: block;
        margin-bottom: 0.35rem;
    }

    .main-title {
        font-size: 1.55rem;
        font-weight: 700;
        color: var(--text-dark);
        margin: 0 0 0.2rem 0;
        line-height: 1.2;
        letter-spacing: -0.4px;
    }

    .main-subtitle {
        font-size: 0.85rem;
        color: var(--text-muted);
        margin: 0;
    }

    .header-actions {
        display: flex;
        gap: 0.5rem;
    }

    @media (max-width: 768px) {
        .index-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.85rem;
        }
        .header-actions {
            width: 100%;
            justify-content: flex-start;
            flex-wrap: wrap;
        }
    }

    /* =========================================================
       3. BOTONES CORPORATIVOS
       ========================================================= */
    .btn-base {
        padding: 0.45rem 0.9rem;
        border-radius: var(--radius-md);
        text-decoration: none;
        font-weight: 600;
        font-size: 0.82rem;
        transition: var(--transition-base);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        cursor: pointer;
    }

    .btn-ghost-corporate {
        padding: 0.45rem 0.9rem;
        border-radius: var(--radius-md);
        text-decoration: none;
        font-weight: 600;
        font-size: 0.82rem;
        transition: var(--transition-base);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        border: 1px solid var(--border-color);
        background: var(--bg-white);
        color: #334155;
    }

    .btn-ghost-corporate:hover,
    .btn-ghost-corporate:focus {
        background: #f1f5f9;
        border-color: var(--border-input);
        color: var(--text-dark);
        outline: none;
    }

    .btn-corporate-black {
        padding: 0.45rem 1.1rem;
        border-radius: var(--radius-md);
        text-decoration: none;
        font-weight: 600;
        font-size: 0.82rem;
        transition: var(--transition-base);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        border: 1px solid var(--text-dark);
        background: var(--text-dark);
        color: var(--bg-white);
    }

    .btn-corporate-black:hover,
    .btn-corporate-black:focus {
        background: #1e293b;
        border-color: #1e293b;
        color: var(--bg-white);
        outline: none;
    }

    /* =========================================================
       4. TARJETAS DE VISUALIZACIÓN (SHOW CARDS)
       ========================================================= */
    .show-card-corp {
        background: var(--bg-white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border-color);
        overflow: hidden;
    }

    .show-header {
        padding: 1.15rem 1.5rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: #f8fafc;
    }

    .show-header h2 {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 700;
        color: var(--text-dark);
    }

    .show-body {
        padding: 1.5rem;
    }

    /* =========================================================
       5. BADGES DE ESTADO
       ========================================================= */
    .status-badge-large {
        padding: 0.35rem 0.85rem;
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.74rem;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

    .status-badge-large i {
        font-size: 0.5rem;
    }

    .st-completed { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .st-pending   { background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .st-danger    { background-color: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }

    /* =========================================================
       6. GRILLAS Y BLOQUES DE INFORMACIÓN
       ========================================================= */
    .grid-3 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1rem;
    }

    .info-block {
        margin-bottom: 0.25rem;
    }

    .info-block h4 {
        font-size: 0.68rem;
        text-transform: uppercase;
        color: var(--text-muted);
        margin-bottom: 0.25rem;
        font-weight: 700;
        letter-spacing: 0.5px;
    }

    .info-block p {
        font-size: 0.92rem;
        color: var(--text-dark);
        margin: 0;
        font-weight: 600;
    }

    /* =========================================================
       7. ITEMS DETALLADOS (CON ICONOS)
       ========================================================= */
    .detail-item {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        background-color: var(--bg-main);
        padding: 0.9rem 1rem;
        border-radius: var(--radius-md);
        border: 1px solid var(--border-color);
        transition: var(--transition-base);
    }

    .detail-item:hover {
        background-color: #f1f5f9;
        border-color: var(--border-input);
    }

    .detail-item .icon-muted {
        font-size: 1.35rem;
        color: var(--text-light-muted);
    }

    .detail-item .label {
        display: block;
        font-size: 0.72rem;
        color: var(--text-muted);
        margin-bottom: 0.1rem;
        font-weight: 600;
    }

    .detail-item strong {
        display: block;
        font-size: 0.95rem;
        color: var(--text-dark);
    }

    /* =========================================================
       8. INPUTS DEL FORMULARIO
       ========================================================= */
    .corporate-input {
        border: 1px solid var(--border-input);
        border-radius: var(--radius-md);
        padding: 0.5rem 0.75rem;
        font-size: 0.85rem;
        background-color: var(--bg-white);
        transition: var(--transition-base);
        width: 100%;
    }

    .corporate-input:focus {
        border-color: var(--text-dark);
        box-shadow: 0 0 0 0.15rem rgba(15, 23, 42, 0.12);
        outline: none;
    }

    /* =========================================================
       9. WIDGETS DASHBOARD SUPERIOR
       ========================================================= */
    .dash-widget {
        background: var(--bg-white);
        border-radius: var(--radius-lg);
        padding: 1.1rem 1.25rem;
        display: flex;
        align-items: center;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border-color);
        transition: var(--transition-base);
    }

    .dash-widget:hover {
        border-color: var(--border-input);
    }

    .widget-icon {
        width: 44px;
        height: 44px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        margin-right: 0.9rem;
        flex-shrink: 0;
    }

    .widget-details {
        display: flex;
        flex-direction: column;
    }

    .widget-number {
        font-size: 1.35rem;
        font-weight: 700;
        color: var(--text-dark);
        margin: 0;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }

    .widget-title {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--text-muted);
        letter-spacing: 0.4px;
        margin-top: 0.2rem;
    }

    /* Acentos sobrios */
    .border-bottom-primary { border-bottom: 2px solid #0284c7; }
    .bg-primary-light      { background-color: #f0f9ff; }
    .text-primary          { color: #0284c7 !important; }

    .border-bottom-success { border-bottom: 2px solid #059669; }
    .bg-success-light      { background-color: #ecfdf5; }
    .text-success          { color: #059669 !important; }

    .border-bottom-info    { border-bottom: 2px solid #0284c7; }
    .bg-info-light         { background-color: #f0f9ff; }
    .text-info             { color: #0284c7 !important; }

    .border-bottom-warning { border-bottom: 2px solid #d97706; }
    .bg-warning-light      { background-color: #fffbeb; }
    .text-warning          { color: #d97706 !important; }

    .border-bottom-danger  { border-bottom: 2px solid #e11d48; }
    .bg-danger-light       { background-color: #fff1f2; }
    .text-danger           { color: #e11d48 !important; }

    /* =========================================================
       10. TARJETA FLOTANTE DE ARCHIVO (PREVIEW CARD)
       ========================================================= */
    .archive-preview-card {
        position: fixed;
        z-index: 10400;
        width: min(320px, calc(100vw - 24px));
        background: var(--bg-white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-color);
        pointer-events: none;
        transition: opacity 0.15s ease-in-out;
        font-family: var(--font-family-base);
        overflow: hidden;
    }

    .preview-header {
        background-color: var(--text-dark);
        color: var(--bg-white);
        padding: 0.85rem 1.1rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .text-primary-corporate {
        color: #38bdf8;
        font-size: 1.25rem;
    }

    .preview-tag {
        font-size: 0.62rem;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #94a3b8;
        display: block;
        font-weight: 700;
    }

    .preview-title {
        margin: 0;
        font-size: 0.9rem;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 220px;
    }

    .preview-body {
        padding: 1rem;
        background-color: var(--bg-white);
    }

    .preview-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 0.65rem;
    }

    .p-item {
        display: flex;
        flex-direction: column;
    }

    .p-label {
        font-size: 0.65rem;
        color: var(--text-muted);
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.3px;
        margin-bottom: 0.1rem;
    }

    .p-item strong {
        font-size: 0.85rem;
        color: var(--text-dark);
        font-weight: 600;
    }

    .preview-divider {
        height: 1px;
        background-color: var(--border-color);
        margin: 0.65rem 0;
    }

    .preview-notes {
        background-color: var(--bg-main);
        border-left: 2px solid var(--border-input);
        padding: 0.45rem 0.65rem;
        margin-top: 0.6rem;
        border-radius: 0 4px 4px 0;
    }

    .preview-notes p {
        margin: 0;
        font-size: 0.74rem;
        color: #475569;
        line-height: 1.3;
        font-style: italic;
    }

    .row-hover-archive {
        transition: background-color 0.15s ease-in-out;
    }

    .row-hover-archive:hover {
        background-color: #f8fafc !important;
    }

    /* =========================================================
       11. COMPONENTES UX - MÓDULO ECM
       ========================================================= */
    .ecm-table td {
        padding: 0.75rem 0.5rem;
        vertical-align: middle;
    }

    .avatar-circle {
        width: 34px;
        height: 34px;
        background-color: var(--text-dark);
        color: var(--bg-white);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.78rem;
        letter-spacing: 0.5px;
        flex-shrink: 0;
    }

    .radicado-icon {
        width: 32px;
        height: 32px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        flex-shrink: 0;
    }

    .location-box {
        background-color: var(--bg-main);
        border: 1px solid var(--border-color);
        padding: 0.4rem 0.65rem;
        border-radius: var(--radius-md);
        font-size: 0.8rem;
    }

    .dropdown-menu {
        box-shadow: var(--shadow-md) !important;
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: 0.35rem 0;
    }

    .dropdown-item {
        font-size: 0.82rem;
        transition: background-color 0.15s ease;
    }

    .dropdown-item:hover {
        background-color: #f1f5f9;
        color: var(--text-dark);
    }

    .dropdown-header {
        text-transform: uppercase;
        font-size: 0.66rem;
        letter-spacing: 0.8px;
        font-weight: 700;
        color: var(--text-light-muted);
    }

    .progress {
        background-color: #f1f5f9;
        border-radius: 50px;
        overflow: hidden;
    }

    .progress-bar {
        transition: width 0.4s ease;
        border-radius: 50px;
    }

    /* =========================================================
       12. INTEGRACIÓN SELECT2 + BOOTSTRAP INPUT-GROUP-SM
       ========================================================= */
    .select2-premium-wrapper .select2-container--default .select2-selection--single {
        height: calc(1.5em + 0.5rem + 2px) !important;
        min-height: calc(1.5em + 0.5rem + 2px) !important;
        padding: 0.25rem 0.5rem !important;
        font-size: 0.85rem !important;
        border: 1px solid var(--border-color) !important;
        border-left: 0 !important;
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        display: flex !important;
        align-items: center !important;
        background-color: var(--bg-white);
    }

    .select2-premium-wrapper .select2-selection__rendered {
        line-height: normal !important;
        padding-left: 0 !important;
        color: #334155 !important;
    }

    .select2-premium-wrapper .select2-selection__arrow {
        height: 100% !important;
        top: 0 !important;
        right: 5px !important;
        display: flex !important;
        align-items: center !important;
    }

    .select2-premium-wrapper .input-group-text {
        border: 1px solid var(--border-color) !important;
        border-right: 0 !important;
        padding: 0.25rem 0.6rem !important;
        font-size: 0.85rem !important;
        height: calc(1.5em + 0.5rem + 2px) !important;
    }

    .select2-container--default .select2-selection--single:focus,
    .select2-premium-wrapper .select2-container--open .select2-selection--single {
        outline: none !important;
        box-shadow: none !important;
        border-color: var(--text-dark) !important;
    }
</style>
