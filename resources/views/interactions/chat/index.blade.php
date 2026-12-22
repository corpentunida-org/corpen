{{-- View file: resources/views/interactions/chat/index.blade.php --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Chat{{ isset($activeWorkspace) ? ' — ' . $activeWorkspace->name : '' }}</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    @stack('styles')

    <style>
        /* Ajustes base del modo independiente (sin layout base) */
        body.wa-standalone-body {
            margin: 0;
            background-color: #f4f6f8;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        .wa-standalone-wrap {
            height: 100dvh;
            padding: 10px 14px 12px;
            box-sizing: border-box;
            overflow: hidden;
        }

        body.wa-standalone-body .chat-app-container {
            width: 100%;
            height: calc(100dvh - 58px);
        }

        body.wa-standalone-body .chat-app-container.is-mobile-preview {
            width: 100%;
            max-width: 410px;
            margin: 0 auto;
        }

        /* Equivalentes de utilidades de Metronic usadas en el chat, modales y parciales */
        body.wa-standalone-body .flex-center { display: flex; justify-content: center; align-items: center; }
        body.wa-standalone-body .fs-6 { font-size: 1rem; }
        body.wa-standalone-body .fs-7 { font-size: 0.9rem; }
        body.wa-standalone-body .fs-8 { font-size: 0.8rem; }
        body.wa-standalone-body .fs-9 { font-size: 0.72rem; }
        body.wa-standalone-body .fs-2x { font-size: 2rem; }
        body.wa-standalone-body .fs-3x { font-size: 3rem; }
        body.wa-standalone-body .fs-4x { font-size: 4rem; }

        body.wa-standalone-body .mw-450px { max-width: 450px; }
        body.wa-standalone-body .mw-500px { max-width: 500px; }
        body.wa-standalone-body .mw-550px { max-width: 550px; }
        body.wa-standalone-body .mw-600px { max-width: 600px; }
        body.wa-standalone-body .mw-650px { max-width: 650px; }
        body.wa-standalone-body .mh-300px { max-height: 300px; }
        body.wa-standalone-body .mh-400px { max-height: 400px; }

        body.wa-standalone-body .p-5 { padding: 1.25rem !important; }
        body.wa-standalone-body .p-6 { padding: 1.5rem !important; }
        body.wa-standalone-body .p-7 { padding: 1.75rem !important; }
        body.wa-standalone-body .px-5 { padding-left: 1.25rem !important; padding-right: 1.25rem !important; }
        body.wa-standalone-body .px-6 { padding-left: 1.5rem !important; padding-right: 1.5rem !important; }
        body.wa-standalone-body .py-4 { padding-top: 1rem !important; padding-bottom: 1rem !important; }
        body.wa-standalone-body .py-5 { padding-top: 1.25rem !important; padding-bottom: 1.25rem !important; }
        body.wa-standalone-body .py-6 { padding-top: 1.5rem !important; padding-bottom: 1.5rem !important; }
        body.wa-standalone-body .py-8 { padding-top: 2rem !important; padding-bottom: 2rem !important; }
        body.wa-standalone-body .py-10 { padding-top: 2.5rem !important; padding-bottom: 2.5rem !important; }
        body.wa-standalone-body .py-12 { padding-top: 3rem !important; padding-bottom: 3rem !important; }
        body.wa-standalone-body .pb-5 { padding-bottom: 1.25rem !important; }
        body.wa-standalone-body .pb-6 { padding-bottom: 1.5rem !important; }

        body.wa-standalone-body .text-gray-400 { color: #b5b5c3; }
        body.wa-standalone-body .text-gray-500 { color: #a1a5b7; }
        body.wa-standalone-body .text-gray-600 { color: #7e8299; }
        body.wa-standalone-body .text-gray-700 { color: #5e6278; }
        body.wa-standalone-body .text-gray-800 { color: #3f4254; }
        body.wa-standalone-body .text-gray-900 { color: #181c32; }

        body.wa-standalone-body .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            width: 32px;
            height: 32px;
        }
        body.wa-standalone-body .btn-active-light:hover { background-color: #f0f2f5; }
        body.wa-standalone-body .bg-light-warning-soft { background-color: rgba(255, 199, 0, 0.16) !important; transition: background-color 0.6s ease; }

        /* Select2 limpio en modales sin Metronic */
        body.wa-standalone-body .select2-container .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d7db;
            border-radius: 10px;
            display: flex;
            align-items: center;
            padding: 0 10px;
        }
        body.wa-standalone-body .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 0;
            color: #111b21;
        }
        body.wa-standalone-body .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
            right: 8px;
        }
        body.wa-standalone-body .select2-dropdown {
            border: 1px solid #e9edef;
            border-radius: 12px;
            box-shadow: 0 10px 28px rgba(11, 20, 26, 0.12);
            overflow: hidden;
        }

        @media (max-width: 991.98px) {
            .wa-standalone-wrap {
                padding: 0;
            }
            body.wa-standalone-body .chat-app-container,
            body.wa-standalone-body .chat-app-container.is-mobile-preview {
                height: 100dvh;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }
        }
    </style>
</head>
<body class="wa-standalone-body">
<div class="wa-standalone-wrap">
    <style>
        :root {
            --wa-rail-bg: #f7f5f3;
            --wa-white: #ffffff;
            --wa-border: #e9edef;
            --wa-chat-bg: #efeae2;
            --wa-accent: #1daa61;
            --wa-accent-soft: #d9fdd3;
            --wa-text-main: #111b21;
            --wa-text-muted: #667781;
            --wa-panel-radius: 12px;
            --wa-panel-gap: 10px;
        }

        /* BLOQUEO DE SCROLL EXTERNO: SOLO EL CHAT SCROLLEA INTERNAMENTE */
        html,
        body {
            height: 100dvh !important;
            overflow: hidden !important;
        }

        #kt_app_footer,
        #kt_footer,
        .app-footer {
            display: none !important;
        }

        #kt_app_content,
        #kt_content,
        .app-content,
        .post {
            padding-bottom: 0 !important;
            margin-bottom: 0 !important;
        }

        /* BARRA SUTIL SUPERIOR (SOLO ESCRITORIO: ICONO WHATSAPP + MODO PC/CELULAR) */
        .wa-desktop-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
            padding: 0 4px;
            user-select: none;
            flex-shrink: 0;
        }

        .wa-brand-subtle {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--wa-text-muted);
            font-size: 0.85rem;
            font-weight: 600;
        }

        .wa-brand-subtle i {
            color: var(--wa-accent);
            font-size: 1.15rem;
            line-height: 1;
        }

        .wa-mode-switch {
            display: inline-flex;
            align-items: center;
            background-color: #f0f2f5;
            border: 1px solid var(--wa-border);
            border-radius: 999px;
            padding: 2px;
            gap: 2px;
            opacity: 0.72;
            transition: opacity 0.2s ease;
        }

        .wa-mode-switch:hover {
            opacity: 1;
        }

        .wa-mode-btn {
            border: none;
            background: transparent;
            color: #667781;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
        }

        .wa-mode-btn:hover {
            color: #111b21;
        }

        .wa-mode-btn.is-active {
            background-color: #ffffff;
            color: #111b21;
            box-shadow: 0 1px 3px rgba(11, 20, 26, 0.1);
        }

        .wa-mode-btn.is-active i {
            color: var(--wa-accent);
        }

        /* CONTENEDOR PRINCIPAL */
        .chat-app-container {
            display: flex;
            flex-direction: column;
            height: calc(100dvh - 150px);
            min-height: 0;
            overflow: hidden;
            background-color: var(--wa-white);
            border: 1px solid var(--wa-border);
            border-radius: 16px;
            box-shadow: 0 2px 14px rgba(11, 20, 26, 0.06);
            color: var(--wa-text-main);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            transition: max-width 0.25s ease, border-radius 0.25s ease, box-shadow 0.25s ease;
        }

        /* LAYOUT DE 3 COLUMNAS CON SIMETRÍA UNIFORME */
        .chat-layout {
            display: flex;
            height: 100%;
            width: 100%;
            padding: var(--wa-panel-gap);
            gap: var(--wa-panel-gap);
            overflow: hidden;
            position: relative;
            box-sizing: border-box;
        }

        /* COLUMNA 1: RAIL IZQUIERDO */
        .col-workspaces-nav {
            width: 64px;
            flex-shrink: 0;
            background-color: var(--wa-rail-bg);
            border: 1px solid var(--wa-border);
            border-radius: var(--wa-panel-radius);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 4px 6px 10px;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
        }

        /* COLUMNA 2: LISTA DE CONVERSACIONES */
        .col-conversations-list {
            width: 350px;
            flex-shrink: 0;
            background-color: var(--wa-white);
            border: 1px solid var(--wa-border);
            border-radius: var(--wa-panel-radius);
            display: flex;
            flex-direction: column;
            min-height: 0;
            padding: 0 14px 10px;
            overflow-x: hidden;
        }

        /* COLUMNA 3: VENTANA DE CHAT (FONDO WHATSAPP) */
        .col-main-chat {
            flex: 1 1 auto;
            min-width: 0;
            min-height: 0;
            background-color: var(--wa-chat-bg);
            background-image: url("data:image/svg+xml,%3Csvg width='120' height='120' viewBox='0 0 120 120' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%238c857b' stroke-width='1.1' stroke-opacity='0.14'%3E%3Crect x='14' y='14' width='18' height='14' rx='4'/%3E%3Cpath d='M18 28l-3 4 6-2'/%3E%3Ccircle cx='78' cy='22' r='7'/%3E%3Cpath d='M75 22h6M78 19v6'/%3E%3Cpath d='M22 76l8-8 8 8-8 8z'/%3E%3Crect x='72' y='70' width='14' height='18' rx='2'/%3E%3Cpath d='M76 76h6M76 81h6'/%3E%3Ccircle cx='48' cy='50' r='4'/%3E%3Cpath d='M98 46l6 6-6 6'/%3E%3C/g%3E%3C/svg%3E");
            border: 1px solid var(--wa-border);
            border-radius: var(--wa-panel-radius);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        /* HEADER SUPERIOR DEL CHAT (59px exactos) */
        .chat-main-header {
            height: 59px;
            min-height: 59px;
            background-color: var(--wa-white);
            border-bottom: 1px solid var(--wa-border);
            z-index: 10;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            padding: 0 16px;
        }

        /* ÁREA DE MENSAJES (SIN DOBLE SCROLL) */
        .chat-window-host {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }

        /* FOOTER DEL INPUT FLOTANTE */
        .chat-main-footer {
            flex-shrink: 0;
            padding: 8px 18px 12px;
            background-color: transparent;
            z-index: 10;
        }

        /* ESTADO VACÍO ESTILO WHATSAPP WEB */
        .chat-empty-shell {
            position: relative;
            background-color: #f8f9fa;
            background-image:
                radial-gradient(circle at 50% 34%, rgba(29, 170, 97, 0.08), transparent 58%),
                url("data:image/svg+xml,%3Csvg width='120' height='120' viewBox='0 0 120 120' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%238c857b' stroke-width='1' stroke-opacity='0.08'%3E%3Crect x='14' y='14' width='18' height='14' rx='4'/%3E%3Ccircle cx='78' cy='22' r='7'/%3E%3Cpath d='M22 76l8-8 8 8-8 8z'/%3E%3Crect x='72' y='70' width='14' height='18' rx='2'/%3E%3C/g%3E%3C/svg%3E");
            border-bottom: 6px solid var(--wa-accent);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 28px 24px 20px;
            height: 100%;
            text-align: center;
        }

        .wa-empty-card {
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(6px);
            border: 1px solid var(--wa-border);
            border-radius: 20px;
            padding: 32px 28px;
            box-shadow: 0 10px 30px rgba(11, 20, 26, 0.06);
        }

        .wa-empty-hero {
            position: relative;
            width: 84px;
            height: 84px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: linear-gradient(145deg, #e7f8ef, #ffffff);
            border: 1px solid rgba(29, 170, 97, 0.22);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(29, 170, 97, 0.14);
        }

        .wa-empty-hero i {
            font-size: 2.5rem;
            color: var(--wa-accent);
            line-height: 1;
        }

        .wa-empty-badge {
            position: absolute;
            right: -2px;
            bottom: 2px;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background-color: var(--wa-white);
            border: 1px solid var(--wa-border);
            color: var(--wa-text-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            box-shadow: 0 2px 6px rgba(11, 20, 26, 0.08);
        }

        .wa-empty-steps {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 18px;
        }

        .wa-empty-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            background-color: #f0f2f5;
            color: #54656f;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .wa-empty-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 22px;
        }

        .wa-empty-btn-primary {
            border: none;
            border-radius: 999px;
            background-color: var(--wa-accent);
            color: #ffffff;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 9px 18px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            transition: background-color 0.16s ease, transform 0.12s ease;
        }

        .wa-empty-btn-primary:hover {
            background-color: #178f52;
            transform: translateY(-1px);
        }

        .wa-empty-btn-secondary {
            border: 1px solid var(--wa-border);
            border-radius: 999px;
            background-color: var(--wa-white);
            color: var(--wa-text-main);
            font-size: 0.84rem;
            font-weight: 600;
            padding: 9px 16px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            transition: background-color 0.16s ease, border-color 0.16s ease;
        }

        .wa-empty-btn-secondary:hover {
            background-color: #f0f2f5;
            border-color: #d1d7db;
        }

        .wa-empty-footer {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--wa-text-muted);
            font-size: 0.76rem;
            font-weight: 500;
            margin-top: 16px;
        }

        /* BOTÓN VOLVER EN MÓVIL */
        .wa-mobile-back-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            background: transparent;
            color: #54656f;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            text-decoration: none;
            flex-shrink: 0;
            transition: background-color 0.15s ease;
        }
        .wa-mobile-back-btn:hover,
        .wa-mobile-back-btn:active {
            background-color: #f0f2f5;
            color: #111b21;
        }

        /* SCROLLBAR DISCRETO */
        .scroll-clean {
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: rgba(11, 20, 26, 0.16) transparent;
        }
        .scroll-clean::-webkit-scrollbar { width: 6px; }
        .scroll-clean::-webkit-scrollbar-track { background: transparent; }
        .scroll-clean::-webkit-scrollbar-thumb {
            background: rgba(11, 20, 26, 0.16);
            border-radius: 10px;
        }
        .scroll-clean::-webkit-scrollbar-thumb:hover {
            background: rgba(11, 20, 26, 0.28);
        }

        /* =========================================================
           AJUSTE FINO DE MINI SIMETRÍAS (PIXEL-PERFECT WHATSAPP)
           ========================================================= */

        /* Eje superior unificado a 59px en las 3 columnas */
        .col-workspaces-nav .wa-rail-wrapper > div:first-of-type {
            height: 54px;
            justify-content: center;
            margin-bottom: 0 !important;
        }
        .col-workspaces-nav .wa-rail-divider:first-of-type {
            width: 100%;
            margin: 0 0 12px 0 !important;
            background-color: var(--wa-border);
        }

        .col-conversations-list .wa-list-wrapper > div:first-child {
            height: 59px;
            margin-bottom: 6px !important;
            padding-left: 2px !important;
            padding-right: 2px !important;
        }

        /* Buscador fino exacto (36px de alto) */
        .wa-search-box {
            height: 36px !important;
            min-height: 36px !important;
            max-height: 36px !important;
            padding: 0 14px !important;
            margin-bottom: 10px !important;
            box-sizing: border-box !important;
        }
        .wa-search-box input {
            height: 34px !important;
            min-height: 34px !important;
            line-height: 34px !important;
            padding: 0 !important;
            margin: 0 !important;
            font-size: 0.84rem !important;
        }

        /* Eje vertical izquierdo limpio en lista de chats */
        .wa-filter-pills {
            padding: 0 2px 2px !important;
            margin-bottom: 10px !important;
        }
        .wa-chat-row {
            padding: 9px 10px !important;
            margin: 0 -2px;
        }
        .wa-chat-avatar {
            width: 44px !important;
            height: 44px !important;
        }

        /* Input inferior perfectamente centrado */
        .wa-input-pill {
            min-height: 48px !important;
            padding: 5px 8px !important;
            align-items: center !important;
        }
        .wa-icon-btn,
        .wa-send-btn {
            width: 36px !important;
            height: 36px !important;
        }
        .wa-textarea {
            min-height: 36px !important;
            padding: 8px 6px !important;
            line-height: 1.35 !important;
            margin: 0 !important;
        }

        /* Simetría de burbujas y margen lateral */
        .wa-messages-viewport {
            padding: 14px 28px 10px !important;
        }
        .wa-bubble {
            padding: 7px 10px 7px 11px !important;
        }
        .wa-msg-meta {
            right: 9px !important;
            bottom: 5px !important;
        }

        /* MODO CELULAR ACTIVADO DESDE ESCRITORIO */
        .chat-app-container.is-mobile-preview {
            max-width: 410px;
            margin: 0 auto;
            border-radius: 26px;
            border: 6px solid #1e293b;
            box-shadow: 0 20px 45px -12px rgba(15, 23, 42, 0.25);
        }

        .chat-app-container.is-mobile-preview .chat-layout {
            padding: 0;
            gap: 0;
        }

        .chat-app-container.is-mobile-preview .col-workspaces-nav,
        .chat-app-container.is-mobile-preview .col-conversations-list,
        .chat-app-container.is-mobile-preview .col-main-chat {
            width: 100%;
            border: none;
            border-radius: 0;
        }

        .chat-app-container.is-mobile-preview .col-workspaces-nav {
            align-items: stretch;
            padding: 14px 16px;
            background-color: var(--wa-white);
        }

        .chat-app-container.is-mobile-preview .col-conversations-list {
            padding: 8px 14px;
        }

        .chat-app-container.is-mobile-preview .chat-main-header {
            padding: 6px 10px;
            height: 56px;
            min-height: 56px;
        }

        .chat-app-container.is-mobile-preview .chat-main-footer {
            padding: 6px 10px 10px;
        }

        .chat-app-container.is-mobile-preview .wa-messages-viewport {
            padding: 10px 14px 8px !important;
        }

        .chat-app-container.is-mobile-preview .wa-empty-shell {
            padding: 18px 14px;
        }

        .chat-app-container.is-mobile-preview .wa-empty-card {
            padding: 24px 18px;
        }

        .chat-app-container.is-mobile-preview .col-mobile-hidden {
            display: none !important;
        }

        .chat-app-container.is-mobile-preview .col-mobile-visible {
            display: flex !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
        }

        .chat-app-container.is-mobile-preview .wa-mobile-only-nav {
            display: flex !important;
        }

        /* LAPTOPS MEDIANAS */
        @media (max-width: 1280px) and (min-width: 992px) {
            .col-conversations-list { width: 300px; }
        }

        /* MODO CELULAR NATIVO (< 992px) */
        @media (max-width: 991.98px) {
            .chat-app-container,
            .chat-app-container.is-mobile-preview {
                max-width: 100%;
                min-height: 0;
                border-radius: 0;
                border: none;
                box-shadow: none;
                margin: -12px;
            }

            .chat-layout {
                padding: 0;
                gap: 0;
            }

            .col-workspaces-nav,
            .col-conversations-list,
            .col-main-chat {
                width: 100%;
                border: none;
                border-radius: 0;
            }

            .col-workspaces-nav {
                align-items: stretch;
                padding: 14px 16px;
                background-color: var(--wa-white);
            }

            .col-conversations-list {
                padding: 8px 12px;
            }

            .chat-main-header {
                padding: 6px 10px;
                height: 56px;
                min-height: 56px;
            }

            .chat-main-footer {
                padding: 6px 8px calc(8px + env(safe-area-inset-bottom));
            }

            .wa-messages-viewport {
                padding: 10px 14px 8px !important;
            }

            .wa-empty-shell {
                padding: 18px 14px;
            }

            .wa-empty-card {
                padding: 24px 18px;
            }

            .col-mobile-hidden {
                display: none !important;
            }

            .col-mobile-visible {
                display: flex !important;
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                animation: waMobileSlide 0.18s ease-out;
            }
        }

        @keyframes waMobileSlide {
            from { transform: translateX(14px); opacity: 0.7; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>

    {{-- BARRA SUPERIOR SUTIL (SOLO ESCRITORIO) --}}
    <div class="wa-desktop-toolbar d-none d-lg-flex">
        <div class="wa-brand-subtle">
            <i class="bi bi-whatsapp"></i>
            <span>WhatsApp</span>
        </div>

        <div class="wa-mode-switch" role="group" aria-label="Cambiar vista entre PC y Celular">
            <button type="button" class="wa-mode-btn is-active" data-view-mode="desktop" title="Vista de escritorio">
                <i class="bi bi-laptop"></i>
                <span>PC</span>
            </button>
            <button type="button" class="wa-mode-btn" data-view-mode="mobile" title="Vista compacta tipo celular">
                <i class="bi bi-phone"></i>
                <span>Celular</span>
            </button>
        </div>
    </div>

    <div class="chat-app-container" id="chat-app-shell">
        <div class="chat-layout">

            {{-- COLUMNA 1: RAIL DE EQUIPOS --}}
            <aside class="col-workspaces-nav scroll-clean
                {{ isset($activeWorkspace) || isset($activeConversation) ? 'col-mobile-hidden' : 'col-mobile-visible' }}">
                @include('interactions.chat.workspaces._sidebar_list')
            </aside>

            {{-- COLUMNA 2: LISTA DE CONVERSACIONES --}}
            <aside class="col-conversations-list scroll-clean
                {{ isset($activeConversation) ? 'col-mobile-hidden' : (isset($activeWorkspace) ? 'col-mobile-visible' : 'd-none d-lg-flex') }}">

                @if(isset($activeWorkspace))
                    {{-- Barra volver a Equipos (visible en celular y en modo celular de escritorio) --}}
                    <div class="d-flex d-lg-none wa-mobile-only-nav align-items-center gap-2 mb-2 pb-2 border-bottom">
                        <a href="{{ route('interactions.chat.index') }}" class="wa-mobile-back-btn" aria-label="Volver a equipos">
                            <i class="bi bi-arrow-left"></i>
                        </a>
                        <span class="fw-semibold fs-7" style="color: #54656f;">Equipos</span>
                    </div>

                    @include('interactions.chat.conversations._list')
                @else
                    <div class="d-flex flex-column flex-center text-center my-auto px-4 opacity-75">
                        <i class="bi bi-diagram-3 fs-2x text-gray-500 mb-3"></i>
                        <span class="text-muted fs-7">Selecciona un equipo para ver sus conversaciones.</span>
                    </div>
                @endif
            </aside>

            {{-- COLUMNA 3: VENTANA PRINCIPAL DE CHAT --}}
            <main class="col-main-chat
                {{ isset($activeConversation) ? 'col-mobile-visible' : 'd-none d-lg-flex' }}">

                @if(isset($activeConversation))
                    {{-- Header --}}
                    <header class="chat-main-header">
                        <div class="d-flex align-items-center gap-2 w-100 min-w-0">
                            <a href="{{ route('interactions.chat.index', ['workspace_id' => $activeWorkspace->id]) }}"
                               class="wa-mobile-back-btn d-lg-none wa-mobile-only-nav"
                               aria-label="Volver a conversaciones">
                                <i class="bi bi-arrow-left"></i>
                            </a>
                            <div class="flex-grow-1 min-w-0">
                                @include('interactions.chat.conversations._header')
                            </div>
                        </div>
                    </header>

                    {{-- Mensajes --}}
                    <section class="chat-window-host" id="chat-messages-scroll-container">
                        @include('interactions.chat.messages._window')
                    </section>

                    {{-- Input flotante --}}
                    <footer class="chat-main-footer">
                        @include('interactions.chat.messages._input')
                    </footer>
                @else
                    {{-- Estado sin chat abierto --}}
                    <div class="chat-empty-shell">
                        <div class="my-auto w-100 d-flex justify-content-center">
                            <div class="wa-empty-card">
                                <div class="wa-empty-hero">
                                    <i class="bi bi-whatsapp"></i>
                                    <span class="wa-empty-badge" title="Canal corporativo">
                                        <i class="bi bi-shield-lock-fill"></i>
                                    </span>
                                </div>

                                <h4 class="fw-bold mb-2" style="color: #111b21; letter-spacing: -0.02em;">
                                    {{ isset($activeWorkspace) ? $activeWorkspace->name : 'Tu espacio de trabajo' }}
                                </h4>

                                <p class="mb-0 fs-7" style="color: #667781; line-height: 1.55;">
                                    @if(isset($activeWorkspace))
                                        Elige una conversación de la lista. Para hablar con una persona, inicia un mensaje directo.
                                    @else
                                        Selecciona un equipo en el panel izquierdo y abre una conversación para empezar a colaborar.
                                    @endif
                                </p>

                                <div class="wa-empty-steps">
                                    <span class="wa-empty-chip">
                                        <i class="bi bi-people" style="color: #1daa61;"></i> Equipos
                                    </span>
                                    <span class="wa-empty-chip">
                                        <i class="bi bi-paperclip" style="color: #1daa61;"></i> Adjuntos y citas
                                    </span>
                                    <span class="wa-empty-chip">
                                        <i class="bi bi-clock-history" style="color: #1daa61;"></i> Historial por conversación
                                    </span>
                                </div>

                                <div class="wa-empty-actions">
                                    @if(isset($activeWorkspace))
                                        <button type="button"
                                                class="wa-empty-btn-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalContextChat">
                                            <i class="bi bi-plus-lg"></i>
                                            <span>Nueva sala</span>
                                        </button>
                                    @else
                                        <button type="button"
                                                class="wa-empty-btn-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalCreateWorkspace">
                                            <i class="bi bi-diagram-3"></i>
                                            <span>Crear equipo</span>
                                        </button>
                                    @endif

                                    <button type="button"
                                            class="wa-empty-btn-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalStartDirectMessage">
                                        <i class="bi bi-person-plus"></i>
                                        <span>Mensaje directo</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="wa-empty-footer">
                            <i class="bi bi-lock-fill"></i>
                            <span>Mensajería interna protegida para tu equipo</span>
                        </div>
                    </div>
                @endif
            </main>

        </div>
    </div>

    {{-- Modales --}}
    @include('interactions.chat.workspaces._modal_create')
    @if(isset($activeWorkspace))
        @include('interactions.chat.conversations._modal_context')
    @endif
    @if(isset($activeConversation))
        @include('interactions.chat.conversations._modal_invite')
    @endif

    @push('scripts')
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const shell = document.getElementById('chat-app-shell');
            const modeButtons = document.querySelectorAll('.wa-mode-btn');
            const STORAGE_KEY = 'wa_chat_view_mode';

            // 1. Control de scroll inteligente
            const getScrollTarget = () =>
                document.getElementById('chat-messages-container') ||
                document.getElementById('chat-messages-scroll-container');

            const scrollToBottom = (smooth = false) => {
                const el = getScrollTarget();
                if (!el) return;
                el.scrollTo({
                    top: el.scrollHeight,
                    behavior: smooth ? 'smooth' : 'auto'
                });
            };

            const isNearBottom = () => {
                const el = getScrollTarget();
                if (!el) return true;
                return (el.scrollHeight - el.scrollTop - el.clientHeight) < 120;
            };

            // 2. Ajuste exacto al alto visible (cero scroll externo)
            const fitChatHeight = () => {
                if (!shell) return;
                const vh = window.visualViewport ? window.visualViewport.height : window.innerHeight;
                const topOffset = Math.max(0, shell.getBoundingClientRect().top);
                const bottomGap = window.innerWidth >= 992 ? 12 : 0;
                const available = Math.max(280, Math.floor(vh - topOffset - bottomGap));
                shell.style.height = available + 'px';
            };

            // 3. Selector sutil PC / Celular (con persistencia en localStorage)
            const applyViewMode = (mode) => {
                if (!shell) return;
                const isMobilePreview = (mode === 'mobile' && window.innerWidth >= 992);
                shell.classList.toggle('is-mobile-preview', isMobilePreview);

                modeButtons.forEach(btn => {
                    btn.classList.toggle('is-active', btn.dataset.viewMode === mode);
                });

                requestAnimationFrame(() => {
                    fitChatHeight();
                    scrollToBottom(false);
                });
            };

            const savedMode = localStorage.getItem(STORAGE_KEY) || 'desktop';
            applyViewMode(savedMode);

            // Reajuste tras carga completa de fuentes/layout
            window.addEventListener('load', () => {
                fitChatHeight();
                scrollToBottom(false);
            });

            modeButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    const mode = btn.dataset.viewMode;
                    localStorage.setItem(STORAGE_KEY, mode);
                    applyViewMode(mode);
                });
            });

            window.addEventListener('resize', () => {
                applyViewMode(localStorage.getItem(STORAGE_KEY) || 'desktop');
            });

            if (window.visualViewport) {
                window.visualViewport.addEventListener('resize', () => {
                    fitChatHeight();
                    scrollToBottom(false);
                });
            }

            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(fitChatHeight).observe(document.body);
            }

            scrollToBottom(false);

            // 4. Teclado en móviles
            const input = document.querySelector('textarea[name="body"]');
            if (input) {
                input.addEventListener('focus', () => {
                    setTimeout(() => {
                        fitChatHeight();
                        scrollToBottom(true);
                    }, 250);
                });
            }

            // 5. Observer para mensajes nuevos en tiempo real
            const host = document.getElementById('chat-messages-scroll-container');
            if (host) {
                const observer = new MutationObserver(() => {
                    if (isNearBottom()) {
                        scrollToBottom(true);
                    }
                });
                observer.observe(host, { childList: true, subtree: true });
            }

            // 6. Navegación a mensaje citado
            window.scrollToMessage = function (messageId) {
                const target = document.getElementById('message-' + messageId);
                if (!target) return;
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                target.classList.remove('bg-light-warning-soft');
                void target.offsetWidth;
                target.classList.add('bg-light-warning-soft');
            };
        });
    </script>
    @endpush
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@stack('scripts')
</body>
</html>
