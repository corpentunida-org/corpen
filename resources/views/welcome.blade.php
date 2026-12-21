<x-base-layout>
    @section('titlepage', 'Home')
    @php
        $rawFirstName = auth()->user() ? explode(' ', trim(auth()->user()->name))[0] : '';
        $firstName = $rawFirstName ? mb_convert_case($rawFirstName, MB_CASE_TITLE, 'UTF-8') : '';
    @endphp

    <div class="col-12">
        <div class="welcome-banner mb-4" id="welcomeBanner">
            <!-- Aurora ambiental sutil que cruza la tarjeta en las escenas largas -->
            <div class="welcome-aurora" aria-hidden="true"></div>

            <!-- Fila superior: Saludo -->
            <div class="welcome-top">
                <h1 class="welcome-eyebrow mb-0">
                    Bienvenido{{ $firstName ? ', ' : '' }}@if($firstName)<strong id="welcomeName">{{ $firstName }}</strong>@endif
                </h1>
            </div>

            <!-- Fila inferior: Puntos -> estela -> logo -->
            <div class="welcome-bottom">
                <div class="welcome-dots" id="welcomeDots" aria-hidden="true">
                    <span></span><span></span><span></span><span></span>
                    <span></span><span></span><span></span><span></span>
                    <span></span><span></span><span></span><span></span>
                </div>

                <div class="welcome-trail" id="welcomeTrail" aria-hidden="true">
                    <div class="trail-line"></div>
                    <span class="trail-dot trail-dot--1"></span>
                    <span class="trail-dot trail-dot--2"></span>
                    <span class="trail-dot trail-dot--3"></span>
                </div>

                <div class="welcome-brand" id="welcomeBrand">
                    <div class="welcome-logo-wrap">
                        <img src="{{ asset('img/logo.png') }}" alt="Corpentunida" class="welcome-logo">
                        <!-- Destello metálico enmascarado exactamente a la forma del PNG -->
                        <span class="logo-sheen" aria-hidden="true"
                              style="--logo-url: url('{{ asset('img/logo.png') }}');"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .welcome-banner {
            /* Variables de simetría (mismo valor en los 4 lados y en el hueco central) */
            --pad: clamp(1.5rem, 3.2vw, 2.25rem);
            --dot-size: 12px;
            --dot-gap: 14px;
            --dots-h: calc(var(--dot-size) * 3 + var(--dot-gap) * 2);
            /* Si tu logo.png trae margen transparente a la derecha, sube este valor (ej. 24px - 36px) */
            --logo-trim-x: 0px;

            position: relative;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid #eef0f4;
            border-radius: 1rem;
            padding: var(--pad);
            box-shadow: 0 2px 10px rgba(15, 13, 77, 0.04);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: var(--pad);
        }

        /* Aurora cálida ambiental para las animaciones de larga espera */
        .welcome-aurora {
            position: absolute;
            top: 50%;
            left: -25%;
            width: 48%;
            height: 230%;
            border-radius: 50%;
            background: radial-gradient(
                circle,
                rgba(255, 179, 0, 0.16) 0%,
                rgba(15, 13, 77, 0.045) 45%,
                rgba(255, 255, 255, 0) 72%
            );
            transform: translateY(-50%) translateX(0);
            opacity: 0;
            pointer-events: none;
            z-index: 0;
        }

        .welcome-aurora.is-aurora-fwd {
            animation: auroraFwd 2.1s ease-in-out forwards;
        }

        .welcome-aurora.is-aurora-rev {
            animation: auroraRev 2.1s ease-in-out forwards;
        }

        .welcome-top,
        .welcome-bottom {
            position: relative;
            z-index: 1;
        }

        /* 1. Saludo arriba a la izquierda (line-height cerrado para simetría exacta) */
        .welcome-eyebrow {
            color: #64748b;
            font-weight: 500;
            font-size: clamp(1rem, 2vw, 1.15rem);
            letter-spacing: -0.01em;
            line-height: 1.05;
            margin: 0;
            opacity: 0;
            transform: translateY(-6px);
            animation: greetingIn 0.48s ease-out 0.05s forwards;
        }

        .welcome-eyebrow strong {
            color: #0f0d4d;
            font-weight: 700;
        }

        .welcome-eyebrow strong.is-glinting {
            background: linear-gradient(
                90deg,
                #0f0d4d 0%,
                #0f0d4d 32%,
                #e09900 50%,
                #0f0d4d 68%,
                #0f0d4d 100%
            );
            background-size: 260% 100%;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: nameGlint 1.2s ease-in-out forwards;
        }

        /* Fila inferior bloqueada exactamente a la altura de la matriz de puntos */
        .welcome-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: clamp(0.75rem, 2vw, 1.5rem);
            height: var(--dots-h);
        }

        /* 2. Matriz 4x3 de puntos alineada al mismo eje izquierdo del saludo */
        .welcome-dots {
            display: grid;
            grid-template-columns: repeat(4, var(--dot-size));
            grid-template-rows: repeat(3, var(--dot-size));
            gap: var(--dot-gap);
            flex-shrink: 0;
            cursor: pointer;
            transform-origin: center center;
        }

        .welcome-dots span {
            --dot-glow: rgba(255, 179, 0, 0.5);
            width: var(--dot-size);
            height: var(--dot-size);
            border-radius: 50%;
            background: #ffb300;
            opacity: 0;
            transform: scale(0);
            animation:
                dotPopIn 0.42s cubic-bezier(0.34, 1.56, 0.64, 1) var(--d) forwards,
                dotEnergy 0.42s ease-in-out calc(0.58s + var(--col) * 0.08s);
        }

        .welcome-dots span:nth-child(3n) {
            background: rgba(255, 179, 0, 0.35);
            --dot-glow: rgba(255, 179, 0, 0.28);
        }

        .welcome-dots span:nth-child(4n) {
            background: rgba(15, 13, 77, 0.12);
            --dot-glow: rgba(15, 13, 77, 0.16);
        }

        /* Cascada diagonal y columna para la ola de energía */
        .welcome-dots span:nth-child(1)  { --d: 0.06s; --col: 0; }
        .welcome-dots span:nth-child(2)  { --d: 0.10s; --col: 1; }
        .welcome-dots span:nth-child(3)  { --d: 0.14s; --col: 2; }
        .welcome-dots span:nth-child(4)  { --d: 0.18s; --col: 3; }
        .welcome-dots span:nth-child(5)  { --d: 0.11s; --col: 0; }
        .welcome-dots span:nth-child(6)  { --d: 0.15s; --col: 1; }
        .welcome-dots span:nth-child(7)  { --d: 0.19s; --col: 2; }
        .welcome-dots span:nth-child(8)  { --d: 0.23s; --col: 3; }
        .welcome-dots span:nth-child(9)  { --d: 0.16s; --col: 0; }
        .welcome-dots span:nth-child(10) { --d: 0.20s; --col: 1; }
        .welcome-dots span:nth-child(11) { --d: 0.24s; --col: 2; }
        .welcome-dots span:nth-child(12) { --d: 0.28s; --col: 3; }

        /* Estado estable tras la entrada (evita saltos entre escenas) */
        .welcome-banner.is-ready .welcome-dots span {
            opacity: 1;
            transform: translate(0, 0) scale(1);
            animation: none;
            transition:
                transform 0.85s cubic-bezier(0.34, 1.4, 0.64, 1),
                background-color 0.55s ease,
                border-radius 0.45s ease,
                box-shadow 0.55s ease;
        }

        /* Respiración suave en espera */
        .welcome-banner.is-ready.is-idle .welcome-dots span {
            animation: dotIdle 3.6s ease-in-out var(--d) infinite;
        }

        /* ESCENA 1: Los puntos forman el anillo/órbita de Corpentunida y giran */
        .welcome-banner.is-ready .welcome-dots.scene-orbit {
            animation: dotsOrbitSpin 3.6s cubic-bezier(0.42, 0.04, 0.58, 0.96) forwards;
        }

        .welcome-banner.is-ready .welcome-dots.is-forming span:nth-child(n) {
            transform: translate(var(--ox, 0px), var(--oy, 0px)) scale(1.06);
            background: #ffb300;
            box-shadow: 0 0 10px rgba(255, 179, 0, 0.45);
        }

        .welcome-banner.is-ready .welcome-dots.is-forming span:nth-child(even) {
            background: #ffd166;
            box-shadow: 0 0 8px rgba(255, 209, 102, 0.45);
        }

        /* ESCENA 2: Los puntos se transforman en rombos y hacen una ola líquida */
        .welcome-banner.is-ready .welcome-dots.scene-wave span:nth-child(n) {
            border-radius: 3px;
            background: #ffb300;
            animation: diamondWave 2.35s ease-in-out calc(var(--col) * 0.12s) forwards;
        }

        .welcome-banner.is-ready .welcome-dots.scene-wave span:nth-child(3n) {
            background: rgba(255, 179, 0, 0.55);
        }

        .welcome-banner.is-ready .welcome-dots.scene-wave span:nth-child(4n) {
            background: rgba(15, 13, 77, 0.25);
        }

        /* 3. Estela de puntos que viaja entre la matriz y el logo */
        .welcome-trail {
            position: relative;
            flex: 1;
            min-width: 18px;
            height: 16px;
            pointer-events: none;
        }

        .trail-line {
            position: absolute;
            left: 0;
            right: 0;
            top: 50%;
            height: 2px;
            margin-top: -1px;
            background: linear-gradient(
                90deg,
                rgba(255, 179, 0, 0) 0%,
                rgba(255, 179, 0, 0.45) 55%,
                rgba(255, 179, 0, 0) 100%
            );
            transform-origin: left center;
            transform: scaleX(0);
            opacity: 0;
            animation: trailLine 0.78s ease-out 0.84s forwards;
        }

        .trail-dot {
            position: absolute;
            top: 50%;
            left: 0;
            border-radius: 50%;
            background: #ffb300;
            opacity: 0;
            transform: translate(-50%, -50%) scale(0.4);
            animation: trailRun 0.62s cubic-bezier(0.4, 0, 0.2, 1) forwards;
        }

        .trail-dot--1 {
            width: 10px;
            height: 10px;
            animation-delay: 0.86s;
            box-shadow: 0 0 10px rgba(255, 179, 0, 0.6);
        }

        .trail-dot--2 {
            width: 7px;
            height: 7px;
            animation-delay: 0.94s;
            background: rgba(255, 179, 0, 0.75);
        }

        .trail-dot--3 {
            width: 5px;
            height: 5px;
            animation-delay: 1.02s;
            background: rgba(15, 13, 77, 0.3);
        }

        /* Reinicio silencioso de la estela tras la entrada */
        .welcome-banner.is-ready .trail-line,
        .welcome-banner.is-ready .trail-dot {
            animation: none;
            opacity: 0;
        }

        /* Disparo ida (izquierda -> derecha) */
        .welcome-banner.is-ready .welcome-trail.is-firing-fwd .trail-line {
            transform-origin: left center;
            animation: trailLine 0.78s ease-out forwards;
        }
        .welcome-banner.is-ready .welcome-trail.is-firing-fwd .trail-dot--1 {
            animation: trailRun 0.62s cubic-bezier(0.4, 0, 0.2, 1) 0s forwards;
        }
        .welcome-banner.is-ready .welcome-trail.is-firing-fwd .trail-dot--2 {
            animation: trailRun 0.62s cubic-bezier(0.4, 0, 0.2, 1) 0.08s forwards;
        }
        .welcome-banner.is-ready .welcome-trail.is-firing-fwd .trail-dot--3 {
            animation: trailRun 0.62s cubic-bezier(0.4, 0, 0.2, 1) 0.16s forwards;
        }

        /* Disparo regreso (derecha -> izquierda) */
        .welcome-banner.is-ready .welcome-trail.is-firing-rev .trail-line {
            transform-origin: right center;
            animation: trailLine 0.78s ease-out forwards;
        }
        .welcome-banner.is-ready .welcome-trail.is-firing-rev .trail-dot--1 {
            animation: trailRunRev 0.62s cubic-bezier(0.4, 0, 0.2, 1) 0s forwards;
        }
        .welcome-banner.is-ready .welcome-trail.is-firing-rev .trail-dot--2 {
            animation: trailRunRev 0.62s cubic-bezier(0.4, 0, 0.2, 1) 0.08s forwards;
        }
        .welcome-banner.is-ready .welcome-trail.is-firing-rev .trail-dot--3 {
            animation: trailRunRev 0.62s cubic-bezier(0.4, 0, 0.2, 1) 0.16s forwards;
        }

        /* 4. Contenedor del logo con altura fija igual a la matriz de puntos */
        .welcome-brand {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            height: var(--dots-h);
            flex-shrink: 0;
            margin-right: calc(var(--logo-trim-x) * -1);
            transition: transform 0.25s ease;
        }

        .welcome-brand:hover {
            transform: translateY(-2px) scale(1.02);
        }

        .welcome-brand::before {
            content: "";
            position: absolute;
            left: 50%;
            top: 50%;
            width: 190px;
            height: 190px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 179, 0, 0.34) 0%, rgba(255, 179, 0, 0) 68%);
            transform: translate(-50%, -50%) scale(0.25);
            opacity: 0;
            pointer-events: none;
            animation: logoHalo 0.9s ease-out 1.24s forwards;
        }

        .welcome-brand::after {
            content: "";
            position: absolute;
            left: 50%;
            top: 50%;
            width: 72px;
            height: 72px;
            border-radius: 50%;
            border: 2px solid rgba(255, 179, 0, 0.6);
            transform: translate(-50%, -50%) scale(0.2);
            opacity: 0;
            pointer-events: none;
            animation: logoRing 0.78s cubic-bezier(0.16, 1, 0.3, 1) 1.28s forwards;
        }

        .welcome-banner.is-ready .welcome-brand::before,
        .welcome-banner.is-ready .welcome-brand::after {
            animation: none;
            opacity: 0;
        }

        .welcome-logo-wrap {
            position: relative;
            z-index: 1;
            display: inline-block;
        }

        .welcome-logo {
            display: block;
            width: clamp(135px, 38vw, 200px);
            height: auto;
            max-height: calc(var(--dots-h) + var(--pad) * 1.5);
            object-fit: contain;
            opacity: 0;
            transform: translateX(-14px) scale(0.84);
            filter: blur(6px);
            animation: logoReveal 0.72s ease-out 1.24s forwards;
        }

        .welcome-banner.is-ready .welcome-logo {
            animation: none;
            opacity: 1;
            transform: none;
            filter: none;
        }

        /* Capa de brillo diagonal recortada a la silueta exacta del logo PNG */
        .logo-sheen {
            position: absolute;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            -webkit-mask-image: var(--logo-url);
            -webkit-mask-size: contain;
            -webkit-mask-repeat: no-repeat;
            -webkit-mask-position: center;
            mask-image: var(--logo-url);
            mask-size: contain;
            mask-repeat: no-repeat;
            mask-position: center;
            opacity: 0;
        }

        .logo-sheen::after {
            content: "";
            position: absolute;
            top: -40%;
            left: 0;
            width: 42%;
            height: 180%;
            background: linear-gradient(
                90deg,
                rgba(255, 255, 255, 0) 0%,
                rgba(255, 214, 102, 0.85) 45%,
                rgba(255, 255, 255, 0.95) 55%,
                rgba(255, 255, 255, 0) 100%
            );
            transform: translateX(-140%) skewX(-20deg);
        }

        /* Logo recibiendo energía (Escena 1) */
        .welcome-banner.is-ready .welcome-brand.is-shining::before {
            animation: logoHalo 1s ease-out forwards;
        }
        .welcome-banner.is-ready .welcome-brand.is-shining::after {
            animation: logoRing 0.85s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .welcome-banner.is-ready .welcome-brand.is-shining .welcome-logo {
            animation: logoPulse 0.65s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }
        .welcome-banner.is-ready .welcome-brand.is-shining .logo-sheen {
            opacity: 1;
        }
        .welcome-banner.is-ready .welcome-brand.is-shining .logo-sheen::after {
            animation: sheenSweep 0.95s ease-in-out forwards;
        }

        /* Logo enviando pulso de regreso (Escena 2) */
        .welcome-banner.is-ready .welcome-brand.is-pulse-send::after {
            animation: logoRing 0.72s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .welcome-banner.is-ready .welcome-brand.is-pulse-send .welcome-logo {
            animation: logoPulse 0.55s ease-in-out forwards;
        }

        /* Keyframes de entrada */
        @keyframes greetingIn {
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes dotPopIn {
            0%   { opacity: 0; transform: scale(0); }
            100% { opacity: 1; transform: scale(1); }
        }
        @keyframes dotEnergy {
            0%, 100% { transform: scale(1) translateX(0); box-shadow: 0 0 0 0 transparent; }
            50%      { transform: scale(1.3) translateX(4px); box-shadow: 0 0 10px 2px var(--dot-glow); }
        }
        @keyframes dotIdle {
            0%, 100% { transform: translate(0, 0) scale(1); opacity: 1; }
            50%      { transform: translate(0, 0) scale(0.84); opacity: 0.65; }
        }
        @keyframes trailLine {
            0%   { transform: scaleX(0); opacity: 0; }
            35%  { opacity: 0.9; }
            70%  { transform: scaleX(1); opacity: 0.7; }
            100% { transform: scaleX(1); opacity: 0; }
        }
        @keyframes trailRun {
            0%   { left: 0%; opacity: 0; transform: translate(-50%, -50%) scale(0.4); }
            15%  { opacity: 1; transform: translate(-50%, -50%) scale(1); }
            85%  { opacity: 1; transform: translate(-50%, -50%) scale(0.9); }
            100% { left: 100%; opacity: 0; transform: translate(-50%, -50%) scale(0.2); }
        }
        @keyframes logoReveal {
            0%   { opacity: 0; transform: translateX(-14px) scale(0.84); filter: blur(6px); }
            62%  { opacity: 1; transform: translateX(0) scale(1.045); filter: blur(0); }
            100% { opacity: 1; transform: translateX(0) scale(1); filter: blur(0); }
        }
        @keyframes logoHalo {
            0%   { opacity: 0; transform: translate(-50%, -50%) scale(0.25); }
            35%  { opacity: 1; }
            100% { opacity: 0; transform: translate(-50%, -50%) scale(1.25); }
        }
        @keyframes logoRing {
            0%   { opacity: 0; transform: translate(-50%, -50%) scale(0.2); }
            25%  { opacity: 0.9; }
            100% { opacity: 0; transform: translate(-50%, -50%) scale(2.1); }
        }

        /* Keyframes novedosos de larga espera */
        @keyframes dotsOrbitSpin {
            0%   { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        @keyframes diamondWave {
            0%   { transform: translateY(0) rotate(0deg) scale(1); box-shadow: none; }
            18%  { transform: translateY(-10px) rotate(45deg) scale(1.12); box-shadow: 0 6px 12px rgba(255, 179, 0, 0.32); }
            38%  { transform: translateY(7px) rotate(45deg) scale(0.9); box-shadow: none; }
            58%  { transform: translateY(-8px) rotate(45deg) scale(1.08); box-shadow: 0 6px 12px rgba(255, 179, 0, 0.28); }
            78%  { transform: translateY(5px) rotate(45deg) scale(0.95); box-shadow: none; }
            100% { transform: translateY(0) rotate(0deg) scale(1); box-shadow: none; }
        }
        @keyframes trailRunRev {
            0%   { left: 100%; opacity: 0; transform: translate(-50%, -50%) scale(0.4); }
            15%  { opacity: 1; transform: translate(-50%, -50%) scale(1); }
            85%  { opacity: 1; transform: translate(-50%, -50%) scale(0.9); }
            100% { left: 0%; opacity: 0; transform: translate(-50%, -50%) scale(0.2); }
        }
        @keyframes logoPulse {
            0%, 100% { transform: scale(1); }
            45%      { transform: scale(1.055); }
        }
        @keyframes sheenSweep {
            0%   { transform: translateX(-140%) skewX(-20deg); }
            100% { transform: translateX(340%) skewX(-20deg); }
        }
        @keyframes nameGlint {
            0%   { background-position: 100% 0; }
            100% { background-position: 0% 0; }
        }
        @keyframes auroraFwd {
            0%   { opacity: 0; transform: translateY(-50%) translateX(0); }
            25%  { opacity: 1; }
            75%  { opacity: 1; }
            100% { opacity: 0; transform: translateY(-50%) translateX(230%); }
        }
        @keyframes auroraRev {
            0%   { opacity: 0; transform: translateY(-50%) translateX(230%); }
            25%  { opacity: 1; }
            75%  { opacity: 1; }
            100% { opacity: 0; transform: translateY(-50%) translateX(0); }
        }

        /* Responsive móvil con las mismas proporciones simétricas */
        @media (max-width: 575.98px) {
            .welcome-banner {
                --pad: 1.25rem;
                --dot-size: 8px;
                --dot-gap: 8px;
                --dots-h: calc(var(--dot-size) * 3 + var(--dot-gap) * 2);
            }
            .welcome-logo {
                width: clamp(120px, 40vw, 155px);
            }
            .welcome-brand::before {
                width: 130px;
                height: 130px;
            }
            .welcome-brand::after {
                width: 52px;
                height: 52px;
            }
        }

        /* Accesibilidad */
        @media (prefers-reduced-motion: reduce) {
            .welcome-eyebrow,
            .welcome-dots span,
            .welcome-logo {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
                filter: none !important;
            }
            .welcome-aurora,
            .welcome-trail,
            .logo-sheen,
            .welcome-brand::before,
            .welcome-brand::after {
                display: none !important;
            }
            .welcome-dots {
                cursor: default;
            }
        }
    </style>

    <script>
        (function () {
            const banner = document.getElementById('welcomeBanner');
            if (!banner) return;

            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }

            const dotsWrap = document.getElementById('welcomeDots');
            const dotEls = dotsWrap ? Array.from(dotsWrap.querySelectorAll('span')) : [];
            const trail = document.getElementById('welcomeTrail');
            const brand = document.getElementById('welcomeBrand');
            const aurora = banner.querySelector('.welcome-aurora');
            const nameEl = document.getElementById('welcomeName');

            if (!dotsWrap || !dotEls.length || !trail || !brand || !aurora) return;

            let isPlaying = false;
            let sceneIndex = 0;
            let loopTimer = null;

            const FIRST_WAIT = 9500;
            const REPEAT_WAIT = 13000;

            function restartClass(el, className) {
                el.classList.remove(className);
                void el.offsetWidth;
                el.classList.add(className);
            }

            function computeOrbitOffsets() {
                const wrapRect = dotsWrap.getBoundingClientRect();
                const cx = wrapRect.left + wrapRect.width / 2;
                const cy = wrapRect.top + wrapRect.height / 2;
                const isMobile = window.matchMedia('(max-width: 575.98px)').matches;
                const radius = isMobile ? 21 : 30;

                dotEls.forEach((dot, i) => {
                    const angle = (i / dotEls.length) * Math.PI * 2 - Math.PI / 2;
                    const tx = cx + Math.cos(angle) * radius;
                    const ty = cy + Math.sin(angle) * radius;
                    const r = dot.getBoundingClientRect();
                    const ox = tx - (r.left + r.width / 2);
                    const oy = ty - (r.top + r.height / 2);
                    dot.style.setProperty('--ox', `${ox.toFixed(1)}px`);
                    dot.style.setProperty('--oy', `${oy.toFixed(1)}px`);
                });
            }

            function scheduleNext(delay) {
                clearTimeout(loopTimer);
                loopTimer = setTimeout(() => {
                    if (document.hidden) {
                        scheduleNext(3000);
                        return;
                    }
                    playNextScene();
                }, delay);
            }

            function runOrbitScene() {
                isPlaying = true;
                banner.classList.remove('is-idle');
                computeOrbitOffsets();

                restartClass(dotsWrap, 'scene-orbit');
                dotsWrap.classList.add('is-forming');

                setTimeout(() => {
                    restartClass(trail, 'is-firing-fwd');
                    restartClass(aurora, 'is-aurora-fwd');
                }, 1150);

                setTimeout(() => {
                    restartClass(brand, 'is-shining');
                    if (nameEl) restartClass(nameEl, 'is-glinting');
                }, 1770);

                setTimeout(() => {
                    dotsWrap.classList.remove('is-forming');
                }, 2750);

                setTimeout(() => {
                    dotsWrap.classList.remove('scene-orbit');
                    trail.classList.remove('is-firing-fwd');
                    aurora.classList.remove('is-aurora-fwd');
                    brand.classList.remove('is-shining');
                    if (nameEl) nameEl.classList.remove('is-glinting');
                    banner.classList.add('is-idle');
                    isPlaying = false;
                    scheduleNext(REPEAT_WAIT);
                }, 3750);
            }

            function runWaveScene() {
                isPlaying = true;
                banner.classList.remove('is-idle');

                restartClass(dotsWrap, 'scene-wave');

                setTimeout(() => {
                    restartClass(brand, 'is-pulse-send');
                    restartClass(trail, 'is-firing-rev');
                    restartClass(aurora, 'is-aurora-rev');
                }, 1250);

                setTimeout(() => {
                    if (nameEl) restartClass(nameEl, 'is-glinting');
                }, 1870);

                setTimeout(() => {
                    dotsWrap.classList.remove('scene-wave');
                    brand.classList.remove('is-pulse-send');
                    trail.classList.remove('is-firing-rev');
                    aurora.classList.remove('is-aurora-rev');
                    if (nameEl) nameEl.classList.remove('is-glinting');
                    banner.classList.add('is-idle');
                    isPlaying = false;
                    scheduleNext(REPEAT_WAIT);
                }, 3000);
            }

            function playNextScene() {
                if (isPlaying || !banner.classList.contains('is-ready')) return;
                if (sceneIndex % 2 === 0) {
                    runOrbitScene();
                } else {
                    runWaveScene();
                }
                sceneIndex++;
            }

            setTimeout(() => {
                banner.classList.add('is-ready', 'is-idle');
                scheduleNext(FIRST_WAIT);
            }, 2300);

            dotsWrap.addEventListener('click', () => {
                if (!isPlaying && banner.classList.contains('is-ready')) {
                    clearTimeout(loopTimer);
                    playNextScene();
                }
            });
        })();
    </script>
</x-base-layout>
