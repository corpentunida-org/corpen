<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'AppCorpentunida') }}</title>
    <!--! END:  Apps Title-->
    <!--! BEGIN: Favicon-->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/logo/favicon-32.png') }}" />
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/images/logo/favicon-16.png') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/images/logo/favicon-180.png') }}" />
    <!--! END: Favicon-->
    <!--! BEGIN: Bootstrap CSS-->
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/bootstrap.min.css') }}" />
    {{-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous"> --}}
    <!--! END: Bootstrap CSS-->
    <!--! BEGIN: Vendors CSS-->
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/css/vendors.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/css/daterangepicker.min.css') }}" />
    <!--! END: Vendors CSS-->
    <!--! BEGIN: Custom CSS-->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/vanillajs-datepicker/dist/css/datepicker.min.css">

    <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/css/dataTables.bs5.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/css/select2.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/css/select2-theme.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/theme.min.css') }}" />

    <link type="text/css" rel="stylesheet" href="{{ asset('assets/vendors/css/tui-calendar.min.css') }}">
    <link type="text/css" rel="stylesheet" href="{{ asset('assets/vendors/css/tui-theme.min.css') }}">
    <link type="text/css" rel="stylesheet" href="{{ asset('assets/vendors/css/tui-time-picker.min.css') }}">
    <link type="text/css" rel="stylesheet" href="{{ asset('assets/vendors/css/tui-date-picker.min.css') }}">

    <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/css/tagify.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/css/tagify-data.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/css/quill.min.css') }}">

    {{-- <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/css/datepicker.min.css') }}"> --}}

    <!-- FullCalendar CSS -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
    <!-- FullCalendar JS -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!--! END: Custom CSS-->
    <!--! HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries !-->
    <!--! WARNING: Respond.js doesn"t work if you view the page via file: !-->
    <!--[if lt IE 9]>
    <script src="https:oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
    <script src="https:oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
    <!-- ICONOS BOOTSTRAP -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Jquery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    @stack('style')

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* Estilo general del panel */
        #panelNotificaciones.mostrar {
            display: block !important;
            opacity: 1 !important;
            transform: translateY(0);
            animation: fadeIn 0.25s ease;
        }

        /* Scroll moderno */
        #panelNotificaciones::-webkit-scrollbar {
            width: 6px;
        }

        #panelNotificaciones::-webkit-scrollbar-thumb {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 4px;
        }

        /* Animación de aparición */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .list-group-item {
            border: none !important;
            border-bottom: 1px solid #eee !important;
        }

        .list-group-item:hover {
            background-color: #f8f9fa !important;
            cursor: pointer;
        }

        /* Fix: .navbar-content (menú lateral) tiene altura fija en theme.min.css sin
           overflow en CSS — el scroll depende 100% de PerfectScrollbar, que se inicializa
           una sola vez al cargar la página y nunca se recalcula (ni al redimensionar la
           ventana, ni cuando el menú crece con más módulos). Con más ítems que espacio
           visible, los últimos quedaban inalcanzables. overflow-y:auto da scroll nativo
           como respaldo garantizado, sin depender del estado del plugin. !important porque
           PerfectScrollbar añade su propia clase .ps con overflow:hidden!important una vez
           inicializado, que si no se sobreescribe también con !important gana igual.
        */
        .nxl-navigation .navbar-content {
            overflow-y: auto !important;
            /* Aire extra al final de la lista: el tema solo reserva 10px de padding-bottom
               (padding:10px 0), así que el último ítem quedaba pegado justo al borde. */
            padding-bottom: 50px !important;
        }

        .nxl-navigation .navbar-content::-webkit-scrollbar {
            width: 6px;
        }

        .nxl-navigation .navbar-content::-webkit-scrollbar-thumb {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 4px;
        }

        /* Indicador global de carga — se activa/desactiva solo desde el script al final del
           body (ver #global-loading-overlay más abajo); ningún botón necesita implementarlo. */
        #global-loading-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(255, 255, 255, 0.6);
            align-items: center;
            justify-content: center;
        }

        #global-loading-overlay.active {
            display: flex;
        }

        /* Sticky footer: mantiene el footer al fondo cuando hay poco contenido
        y lo deja fluir normalmente cuando la página tiene scroll */
        main.nxl-container {
            display: flex;
            flex-direction: column;
            min-height: calc(100vh - 80px);
            min-height: calc(100dvh - 80px);
        }

        main.nxl-container > .nxl-content {
            flex: 1 0 auto;
            width: 100%;
        }

        main.nxl-container > .footer {
            flex-shrink: 0;
            margin-top: auto;
            width: 100%;
        }

    </style>
</head>

<body>
    <style>
        .uppercase-input {
            text-transform: uppercase;
        }
    </style>

    <div id="global-loading-overlay">
        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="visually-hidden">Cargando...</span>
        </div>
    </div>

    {{-- Aviso de "Ver como" (soporte a asociados) — visible en cualquier pantalla mientras un
         admin esté viendo la cuenta de un asociado, para que nunca se le olvide que no está en
         su propia sesión. Ver App\Http\Controllers\Admin\ImpersonarController. --}}
    @if (session()->has('impersonador_id'))
        <div class="d-flex flex-wrap align-items-center justify-content-center gap-3 py-2 px-3 text-center"
             style="background:#f59e0b; color:#1e293b; font-weight:600; font-size:0.9rem; position:sticky; top:0; z-index:2000;">
            <span><i class="bi bi-eye-fill me-1"></i> Estás viendo como: {{ auth()->user()->name }} (asociado)</span>
            <form method="POST" action="{{ route('admin.impersonar.detener') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-dark">Volver a mi cuenta</button>
            </form>
        </div>
    @endif

    @auth()
        @if (Auth::user()->actions->count() == 0)
            @include('layouts.norole')
        @else
            <!--! ================================================================ !-->
            <!--! [Start] Navigation Manu !-->
            <!--! ================================================================ !-->
            <nav class="nxl-navigation">
                <div class="navbar-wrapper">

                    <a href="{{ route('dashboard') }}" class="b-brand d-flex justify-content-center align-items-center">
                        <!-- ========   change your logo here   ============ -->
                        {{--           <img src="https://www.fecp.org.co/images/CORPENTUNIDA_LOGO_PRINCIPAL.png" alt=""
                            class="logo logo-sm" width="200px" /> --}}

                        <img src="{{ asset('img/logo.png') }}" alt="logo" class="logo logo-sm" width="200px">
                    </a>
                    <div class="navbar-content">
                        <ul class="nxl-navbar">
                            <li class="nxl-item nxl-caption">
                                <label>Menu</label>
                            </li>
                            @include('layouts.partials.menu-modulos')

                        </ul>
                    </div>
                </div>
            </nav>
            <!--! ================================================================ !-->
            <!--! [End]  Navigation Manu !-->
            <!--! ================================================================ !-->
            <!--! ================================================================ !-->
            <!--! [Start] Header !-->
            <!--! ================================================================ !-->
            <header class="nxl-header">
                <div class="header-wrapper">
                    <!--! [Start] Header Left !-->
                    <div class="header-left d-flex align-items-center gap-4">
                        <!--! [Start] nxl-head-mobile-toggler !-->
                        <a href="javascript:void(0);" class="nxl-head-mobile-toggler" id="mobile-collapse">
                            <div class="hamburger hamburger--arrowturn">
                                <div class="hamburger-box">
                                    <div class="hamburger-inner"></div>
                                </div>
                            </div>
                        </a>
                        <div class="nxl-navigation-toggle">
                            <a href="javascript:void(0);" id="menu-mini-button">
                                <i class="feather-align-left"></i>
                            </a>
                            <a href="javascript:void(0);" id="menu-expend-button" style="display: none">
                                <i class="feather-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                    <!--! [End] nxl-lavel-mega-menu-toggle !-->
                    <!--! [Start] nxl-lavel-mega-menu !-->
                    {{-- <div class="nxl-drp-link nxl-lavel-mega-menu">
                        <div class="nxl-lavel-mega-menu-toggle d-flex d-lg-none">
                            <a href="javascript:void(0)" id="nxl-lavel-mega-menu-hide">
                                <i class="feather-arrow-left me-2"></i>
                                <span>Back</span>
                            </a>
                        </div>
                    </div> --}}

                    <!--! [Start] Header RIGHT !-->
                    <style>
                        /* Íconos del header (modo oscuro, mensajería, Soportes, Alertas, pantalla
                           completa) — antes eran solo el glifo flotando sin fondo, poco legibles
                           como botones. Ahora cada uno es una "píldora" circular de 42px con un
                           fondo sutil siempre visible (no solo al pasar el mouse) y sombra leve
                           para que se lean claramente como botones clicables, con hover marcado.
                           El tema trae ".nxl-head-link>i{font-size:20px}" — antes esta regla
                           (sin !important) quedó sin querer en 18px, MÁS chica que el original
                           del tema; ahora sí quedan más grandes que antes (22px) y con !important
                           para que ninguna otra regla del tema la vuelva a pisar.
                           Selector acotado a .header-right para no tocar .nxl-head-link en otras
                           partes de la app (ej. dentro del menú lateral). */
                        {{-- OJO: sin !important en "display" — el toggle de modo oscuro/claro
                             oculta uno de los dos íconos (moon/sun) con style="display:none"
                             inline en ese mismo elemento .nxl-head-link; un !important aquí le
                             ganaría a ese inline style y los mostraría los dos a la vez. --}}
                        .header-right .nxl-head-link {
                            width: 42px !important;
                            height: 42px !important;
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            border-radius: 50% !important;
                            background: rgba(15, 23, 42, .06) !important;
                            box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
                            transition: background .2s ease, transform .2s ease, box-shadow .2s ease;
                        }
                        .header-right .nxl-head-link:hover {
                            background: rgba(15, 23, 42, .12) !important;
                            box-shadow: 0 2px 6px rgba(15, 23, 42, .12);
                            transform: translateY(-1px);
                        }
                        .header-right .nxl-head-link i {
                            font-size: 22px !important;
                        }
                        html.app-skin-dark .header-right .nxl-head-link {
                            background: rgba(255, 255, 255, .1) !important;
                        }
                        html.app-skin-dark .header-right .nxl-head-link:hover {
                            background: rgba(255, 255, 255, .18) !important;
                        }
                    </style>
                    <div class="header-right ms-auto">
                        <div class="d-flex align-items-center">
                            <div class="nxl-head-link dark-light-theme">
                                <a href="javascript:void(0);" class="nxl-head-link me-0 dark-button">
                                    <i class="feather-moon"></i>
                                </a>
                                <a href="javascript:void(0);" class="nxl-head-link me-0 light-button" style="display: none">
                                    <i class="feather-sun"></i>
                                </a>
                            </div>
                            <x-notifications-base />
                            <x-alerta-permisos />
                            <x-alertas-interacciones />
                            <div class="nxl-h-item d-none d-sm-flex">
                                <div class="full-screen-switcher">
                                    <a href="javascript:void(0);" class="nxl-head-link me-0"
                                        onclick="$('body').fullScreenHelper('toggle');">
                                        <i class="feather-maximize maximize"></i>
                                        <i class="feather-minimize minimize"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="dropdown nxl-h-item">

                                <a href="javascript:void(0);" data-bs-toggle="dropdown" role="button" data-bs-auto-close="outside" class="d-flex align-items-center text-decoration-none">
                                    @if (auth()->user()->foto_perfil)
                                        <img src="{{ auth()->user()->foto_perfil }}"
                                            alt="user-image"
                                            class="img-fluid user-avtar me-0"
                                            style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover;" />
                                    @else
                                        <div class="user-avtar me-0 shadow-sm" style="width: 38px; height: 38px; border-radius: 50%; background-color: var(--bs-primary-bg-subtle, #e0f2fe); color: var(--bs-primary-text-emphasis, #0369a1); display: flex; align-items: center; justify-content: center; font-size: 1rem; font-weight: 700;">
                                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                                        </div>
                                    @endif
                                </a>

                                <div class="dropdown-menu dropdown-menu-end nxl-h-dropdown nxl-user-dropdown">
                                    <div class="dropdown-header">
                                        <div class="d-flex align-items-center">
                                            <div>
                                                <h6 class="text-dark mb-0">{{ auth()->user()->name }}</h6>
                                                <span class="fs-12 fw-medium text-muted">{{ auth()->user()->email }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="dropdown-divider"></div>
                                    <a href="{{ route('profile.show') }}" class="dropdown-item">
                                        <i class="feather-user"></i>
                                        <span>Detalle Perfil</span>
                                    </a>

                                    <div class="dropdown-divider"></div>

                                    <form method="POST" action="{{ route('logout') }}" class="inline">
                                        @csrf
                                        <button type="submit" class="dropdown-item">
                                            <i class="feather-log-out"></i>{{ __('Cerrar Sesión') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <!--! ================================================================ !-->
            <!--! [End] Header !-->
            <!--! ================================================================ !-->
            <!--! ================================================================ !-->
            <!--! [Start] Main Content !-->
            <!--! ================================================================ !-->
            <main class="nxl-container">
                <div class="nxl-content">
                    <!-- [ page-header ] start -->
                    <div class="page-header">
                        <div class="page-header-left d-flex align-items-center">
                            @stack('header')
                            <div class="page-header-title">
                                <h5 class="m-b-10">APP Corpentunida</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ url('/') }}">Dashboard</a></li>
                                <li class="breadcrumb-item">@yield('titlepage', 'Inicio')</li>
                            </ul>
                        </div>
                    </div>
                    <!-- [ page-header ] end -->
                    <!-- [ Main Content ] start -->

                    <div class="main-content">
                        <div class="row">
                            {{ $slot }}
                        </div>
                    </div>


                    <!-- [ Main Content ] end -->
                </div>
                <!-- [ Footer ] start -->
                <footer class="footer">
                    <p class="fs-11 text-muted fw-medium text-uppercase mb-0 copyright">
                        <span>Corpentunida ©</span> {{ date('Y') }}
                    </p>
                    <div class="d-flex align-items-center gap-4">
                        <a href="https://corpentunida.org.co/" class="fs-11 fw-semibold text-uppercase"
                            target="_blank" rel="noopener noreferrer">web</a>
                    </div>
                </footer>
                <!-- [ Footer ] end -->
            </main>

            <x-modal></x-modal>
            <!--! ================================================================ !-->
            <!--! [End] Main Content !-->
            <!--! ================================================================ !-->
            <!--! ================================================================ !-->

            <!--! Footer Script !-->
            <!--! ================================================================ !-->

            {{-- Bootstrap CDN --}}
            {{-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script> --}}
        @endif
        @include('components.messenger-sidebar')
    @endauth
    @guest()
        <nav class="nxl-navigation">
            <div class="navbar-wrapper">
                <a href="{{ route('dashboard') }}" class="b-brand d-flex justify-content-center align-items-center">
                    <img src="{{ asset('img/logo.png') }}" alt="logo" class="logo logo-sm" width="200px">
                </a>
                <div class="navbar-content">
                    <ul class="nxl-navbar">
                        <li class="nxl-item nxl-caption">
                            <label>Menu</label>
                        </li>
                        @include('layouts.actions.Asociado')
                    </ul>
                </div>
            </div>
        </nav>
        <header class="nxl-header">
            <div class="header-wrapper">
                <!--! [Start] Header Left !-->
                <div class="header-left d-flex align-items-center gap-4 mt-3">
                    <!--! [Start] nxl-head-mobile-toggler !-->
                    <a href="javascript:void(0);" class="nxl-head-mobile-toggler" id="mobile-collapse">
                        <div class="hamburger hamburger--arrowturn">
                            <div class="hamburger-box">
                                <div class="hamburger-inner"></div>
                            </div>
                        </div>
                    </a>
                    <div class="nxl-navigation-toggle">
                        <a href="javascript:void(0);" id="menu-mini-button">
                            <i class="feather-align-left"></i>
                        </a>
                        <a href="javascript:void(0);" id="menu-expend-button" style="display: none">
                            <i class="feather-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="header-right ms-auto">
                    <div class="d-flex align-items-center">

                    </div>
                </div>
            </div>
        </header>
        <main class="nxl-container">
            <div class="nxl-content">
                {{ $slot }}
            </div>
        </main>
    @endguest
</body>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="{{ asset('assets/vendors/js/vendors.min.js') }}"></script>
<!-- vendors.min.js {always must need to be top} -->
<!-- daterangepicker -->
<script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>


<!-- circle progress -->
<script src="https://cdn.jsdelivr.net/npm/jquery-circle-progress@1.2.2/dist/circle-progress.min.js"></script>

<!-- datepicker -->
<script src="https://cdn.jsdelivr.net/npm/vanillajs-datepicker/dist/js/datepicker.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script src="{{ asset('assets/vendors/js/dataTables.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/dataTables.bs5.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/select2.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/select2-active.min.js') }}"></script>

<script src="{{ asset('assets/js/customers-init.min.js') }}"></script>
<script src="{{ asset('assets/js/theme-customizer-init.min.js') }}"></script>
<!--! BEGIN: Vendors JS !-->

<script src="{{ asset('assets/vendors/js/daterangepicker.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/apexcharts.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/circle-progress.min.js') }}"></script>

<!--! END: Vendors JS !-->

<script src="{{ asset('assets/vendors/js/tui-code-snippet.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/tui-time-picker.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/tui-date-picker.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/moment.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/chance.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/tui-calendar.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/tui-calendars.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/tui-schedules.min.js') }}"></script>


<!--! BEGIN: Apps Init  !-->
<script src="{{ asset('assets/js/common-init.min.js') }}"></script>
<script src="{{ asset('assets/js/invoice-view-init.min.js') }}"></script>
<script src="{{ asset('assets/js/dashboard-init.min.js') }}"></script>
<script src="{{ asset('assets/js/theme-customizer-init.min.js') }}"></script>

<script src="{{ asset('assets/js/projects-init.min.js') }}"></script>
<script src="{{ asset('assets/js/payment-init.min.js') }}"></script>

<!--! END: Apps Init !-->

<script src="{{ asset('assets/vendors/js/tagify.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/tagify-data.min.js') }}"></script>
<script src="{{ asset('assets/vendors/js/quill.min.js') }}"></script>
{{-- <script src="{{ asset('assets/vendors/js/datepicker.min.js') }}"></script>             --}}

<script src="{{ asset('assets/js/proposal-create-init.min.js') }}"></script>
<!--! END: Apps Init !-->

<script>
    // Los menús de acciones (dropdown de 3 puntos) dentro de una tabla con scroll horizontal
    // (.table-responsive) quedan recortados por el propio overflow de la tabla en vez de
    // flotar por encima de todo — Bootstrap 5.0 (el que usa este proyecto) no trae la opción
    // declarativa data-bs-strategy="fixed" que resuelve esto en 5.2+, así que se fuerza aquí al
    // construir cada instancia, sin perder el resto de la configuración por defecto de Popper.
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof bootstrap === 'undefined' || !bootstrap.Dropdown) {
            return;
        }
        document.querySelectorAll('.table-responsive [data-bs-toggle="dropdown"]').forEach(function (el) {
            bootstrap.Dropdown.getOrCreateInstance(el, {
                popperConfig: function (defaultConfig) {
                    return Object.assign({}, defaultConfig, { strategy: 'fixed' });
                },
            });
        });
    });
</script>

<script>
    // Indicador global de carga: se activa solo, sin que cada botón/formulario tenga que
    // implementarlo. Cubre las cuatro formas en que esta app dispara peticiones al servidor:
    //   1. $.ajax / $.getJSON / $.post (jQuery expone ajaxStart/ajaxStop a nivel documento).
    //   2. fetch() nativo (se parchea una vez aquí, antes de que corran los scripts de cada vista).
    //   3. Envío normal de un <form> con recarga de página.
    //   4. Clic en un enlace de navegación real (menú lateral, breadcrumbs, etc.) — así se ve
    //      esta animación en vez del indicador nativo del navegador ("Esperando a...") mientras
    //      carga la página destino.
    // Un formulario que cancela su propio submit para manejarlo con fetch/$.ajax (patrón usado
    // en varias vistas) ya llega aquí con defaultPrevented=true, así que esa petición la cuenta
    // solo el hook de fetch/ajax — no se duplica el overlay.
    // Para excluir un caso puntual (ej. un autoguardado silencioso, o un enlace que abre un
    // modal/dropdown vía JS), agrega data-no-loading al <form>/<a> correspondiente.
    (function () {
        const overlay = document.getElementById('global-loading-overlay');
        if (!overlay) {
            return;
        }

        let pendientes = 0;

        function mostrarCarga() {
            pendientes++;
            overlay.classList.add('active');
        }

        function ocultarCarga() {
            pendientes = Math.max(0, pendientes - 1);
            if (pendientes === 0) {
                overlay.classList.remove('active');
            }
        }

        if (window.jQuery) {
            jQuery(document).ajaxStart(mostrarCarga).ajaxStop(ocultarCarga);
        }

        const fetchOriginal = window.fetch;
        window.fetch = function (...args) {
            // Los sondeos silenciosos de fondo (alertas de Soportes/Interacciones cada 5 min,
            // contador de notificaciones, cancelación diaria de reservas, etc.) pasan
            // `{ silent: true }` en las opciones para NO disparar este overlay a pantalla
            // completa — nadie está esperando esa petición, y mostrarlo cada pocos minutos sin
            // que el usuario haya hecho nada se sentía como que la app se "recarga sola".
            const opciones = args[1];
            if (opciones && opciones.silent) {
                return fetchOriginal.apply(this, args);
            }
            mostrarCarga();
            return fetchOriginal.apply(this, args).finally(ocultarCarga);
        };

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (form.hasAttribute('data-no-loading') || e.defaultPrevented) {
                return;
            }
            mostrarCarga();
        });

        // Navegación por clic en enlaces del menú (izquierdo, breadcrumbs, etc.) — el navegador
        // reemplaza todo el documento al cargar la página destino, así que no hace falta ocultar
        // el overlay: desaparece solo junto con el resto del DOM actual.
        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
                return;
            }
            const link = e.target.closest('a[href]');
            if (!link || link.hasAttribute('data-no-loading') || link.hasAttribute('data-bs-toggle')) {
                return;
            }
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) {
                return;
            }
            if (link.target && link.target !== '_self') {
                return;
            }
            // Este listener corre antes que los delegados de cada vista (ej. paginación por AJAX):
            // se espera a que todos actúen para ver si alguno canceló la navegación. Si no, el
            // clic sumaba una carga que nunca se descontaba y el overlay quedaba fijo.
            setTimeout(function () {
                if (!e.defaultPrevented) {
                    mostrarCarga();
                }
            });
        });

        // Botón «Atrás/Adelante» del navegador: la página vuelve desde la caché (bfcache) tal
        // como se dejó, con el overlay encendido por el clic o el envío que la hizo salir, y
        // quedaba cargando para siempre. Al volver así, se reinicia el contador y se apaga.
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) {
                pendientes = 0;
                overlay.classList.remove('active');
            }
        });
    })();
</script>
@stack('scripts')

</html>
