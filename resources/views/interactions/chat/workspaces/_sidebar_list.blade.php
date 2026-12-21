{{-- View file: resources/views/interactions/chat/workspaces/_sidebar_list.blade.php --}}
@php
    $usuariosDisponibles = \App\Models\User::orderBy('name', 'asc')->get();
@endphp

<div class="wa-rail-wrapper d-flex flex-column h-100 w-100">

    {{-- =====================================================
         ENCABEZADO MÓVIL (Celular real + Modo celular en PC)
         ===================================================== --}}
    <div class="wa-rail-mobile-only wa-mobile-header">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <i class="bi bi-whatsapp" style="color: #1daa61; font-size: 1.35rem; line-height: 1;"></i>
            <h4 class="fw-bold m-0 text-truncate" style="color: #111b21; font-size: 1.25rem; letter-spacing: -0.02em;">
                Equipos
            </h4>
        </div>

        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            <button type="button"
                    class="wa-rail-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#modalStartDirectMessage"
                    title="Nuevo mensaje directo"
                    aria-label="Nuevo mensaje directo">
                <i class="bi bi-person-plus fs-5"></i>
            </button>
            <button type="button"
                    class="wa-rail-btn wa-rail-btn-accent"
                    data-bs-toggle="modal"
                    data-bs-target="#modalCreateWorkspace"
                    title="Nuevo espacio de trabajo"
                    aria-label="Nuevo espacio de trabajo">
                <i class="bi bi-plus-lg fs-5"></i>
            </button>
        </div>
    </div>

    {{-- =====================================================
         ACCIÓN SUPERIOR ESCRITORIO: MENSAJE DIRECTO
         ===================================================== --}}
    <div class="wa-rail-desktop-only wa-rail-top-action">
        <button type="button"
                class="wa-rail-btn"
                data-bs-toggle="modal"
                data-bs-target="#modalStartDirectMessage"
                data-bs-toggle-tooltip="tooltip"
                data-bs-placement="right"
                title="Nuevo mensaje directo">
            <i class="bi bi-person-plus fs-5"></i>
        </button>
    </div>

    <div class="wa-rail-divider wa-rail-desktop-only"></div>

    {{-- =====================================================
         BUSCADOR DE EQUIPOS (Solo móvil / Modo celular)
         ===================================================== --}}
    <div class="wa-rail-mobile-only mb-3">
        <div class="wa-mobile-search w-100">
            <i class="bi bi-search"></i>
            <input type="text"
                   id="search-workspaces"
                   placeholder="Buscar equipo o área..."
                   autocomplete="off" />
        </div>
    </div>

    {{-- =====================================================
         LISTA DE WORKSPACES
         ===================================================== --}}
    <div class="wa-workspace-list flex-grow-1" id="workspace-list">
        @forelse($workspaces as $workspace)
            @php
                $isActive = (isset($activeWorkspace) && $activeWorkspace->id == $workspace->id);
                $initial = strtoupper(mb_substr(trim($workspace->name), 0, 1));
                $convCount = $workspace->conversations->count();
                $areaName = $workspace->area->nombre ?? 'General';
                $keyText = strtolower($workspace->name . ' ' . $areaName);

                // Iconos por área/workspace con fallback a inicial
                if (str_contains($keyText, 'bandeja') || str_contains($keyText, 'entrada') || str_contains($keyText, 'inbox')) {
                    $wsIcon = 'bi-inbox-fill';
                    $style = ['bg' => '#DCFCE7', 'text' => '#15803D'];
                    $wsSlug = 'bandeja';
                } elseif (str_contains($keyText, 'privad') || str_contains($keyText, 'direct') || str_contains($keyText, 'dm')) {
                    $wsIcon = 'bi-chat-left-quote-fill';
                    $style = ['bg' => '#E0E7FF', 'text' => '#4338CA'];
                    $wsSlug = 'privados';
                } elseif (str_contains($keyText, 'program') || str_contains($keyText, 'dev') || str_contains($keyText, 'desarroll')) {
                    $wsIcon = 'bi-code-slash';
                    $style = ['bg' => '#E0F2FE', 'text' => '#0369A1'];
                    $wsSlug = 'programacion';
                } elseif (str_contains($keyText, 'soporte') || str_contains($keyText, 'help') || str_contains($keyText, 'mesa')) {
                    $wsIcon = 'bi-headset';
                    $style = ['bg' => '#DCFCE7', 'text' => '#15803D'];
                    $wsSlug = 'soporte';
                } elseif (str_contains($keyText, 'chat') || str_contains($keyText, 'interacc') || str_contains($keyText, 'comunic')) {
                    $wsIcon = 'bi-chat-dots-fill';
                    $style = ['bg' => '#E7F8EF', 'text' => '#1DAA61'];
                    $wsSlug = 'chat';
                } elseif (str_contains($keyText, 'invent') || str_contains($keyText, 'almacen') || str_contains($keyText, 'stock')) {
                    $wsIcon = 'bi-box-seam';
                    $style = ['bg' => '#FEF3C7', 'text' => '#B45309'];
                    $wsSlug = 'inventario';
                } else {
                    $wsIcon = null;
                    $pastelStyles = [
                        'A' => ['bg' => '#E0F2FE', 'text' => '#0369A1'],
                        'B' => ['bg' => '#DCFCE7', 'text' => '#15803D'],
                        'C' => ['bg' => '#FEF9C3', 'text' => '#A16207'],
                        'D' => ['bg' => '#F3E8FF', 'text' => '#7E22CE'],
                        'E' => ['bg' => '#FFE4E6', 'text' => '#BE123C'],
                    ];
                    $style = $pastelStyles[$initial] ?? ['bg' => '#E2E8F0', 'text' => '#334155'];
                    $wsSlug = 'general';
                }
            @endphp

            <a href="{{ route('interactions.chat.index', ['workspace_id' => $workspace->id]) }}"
               class="wa-workspace-item {{ $isActive ? 'is-active' : '' }}"
               data-search="{{ strtolower($workspace->name . ' ' . $areaName) }}"
               data-bs-toggle-tooltip="tooltip"
               data-bs-placement="right"
               title="{{ $workspace->name }} — {{ $areaName }}">

                {{-- Avatar con icono o inicial --}}
                <div class="wa-workspace-avatar-wrap">
                    <div class="wa-workspace-avatar"
                         data-ws-slug="{{ $wsSlug }}"
                         style="background-color: {{ $style['bg'] }}; color: {{ $style['text'] }};">
                        @if($wsIcon)
                            <i class="bi {{ $wsIcon }}"></i>
                        @else
                            {{ $initial }}
                        @endif
                    </div>

                    {{-- Badge flotante (solo escritorio) --}}
                    @if($convCount > 0)
                        <span class="wa-rail-badge wa-rail-desktop-only">
                            {{ $convCount > 99 ? '99+' : $convCount }}
                        </span>
                    @endif
                </div>

                {{-- Contenido completo (solo móvil / modo celular) --}}
                <div class="wa-rail-mobile-only wa-workspace-mobile-body flex-grow-1 min-w-0 ms-3">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="wa-workspace-name text-truncate">
                            {{ $workspace->name }}
                        </span>
                        @if($convCount > 0)
                            <span class="wa-mobile-count-pill flex-shrink-0">
                                {{ $convCount > 99 ? '99+' : $convCount }}
                            </span>
                        @endif
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-1 gap-2">
                        <span class="wa-workspace-area text-truncate">
                            <i class="bi {{ $wsIcon ?? 'bi-diagram-3' }} me-1" style="font-size: 0.72rem;"></i>{{ $areaName }}
                        </span>
                        <span class="wa-workspace-channels-label flex-shrink-0">
                            {{ $convCount }} {{ $convCount === 1 ? 'conversación' : 'conversaciones' }}
                        </span>
                    </div>
                </div>
            </a>
        @empty
            <div class="text-center py-8 px-2" style="color: #8696a0;">
                <i class="bi bi-diagram-3 fs-3 d-block mb-2 opacity-75"></i>
                <span class="fs-8 wa-rail-mobile-only justify-content-center">No hay equipos aún.</span>
            </div>
        @endforelse

        {{-- Sin resultados en búsqueda móvil --}}
        <div id="workspace-empty-filter" class="text-center py-8 px-2 d-none" style="color: #8696a0;">
            <i class="bi bi-search fs-4 d-block mb-1 opacity-75"></i>
            <span class="fs-8">No se encontraron equipos</span>
        </div>
    </div>

    {{-- =====================================================
         ACCIÓN INFERIOR ESCRITORIO: CREAR WORKSPACE
         ===================================================== --}}
    <div class="wa-rail-desktop-only wa-rail-bottom-action mt-auto pt-2">
        <div class="wa-rail-divider mb-2"></div>
        <button type="button"
                class="wa-rail-btn wa-rail-btn-accent"
                data-bs-toggle="modal"
                data-bs-target="#modalCreateWorkspace"
                data-bs-toggle-tooltip="tooltip"
                data-bs-placement="right"
                title="Nuevo espacio de trabajo">
            <i class="bi bi-plus-lg fs-5"></i>
        </button>
    </div>

</div>

{{-- FORMULARIO OCULTO PARA INICIAR CHAT PRIVADO --}}
<form id="form-start-private-chat" action="{{ route('interactions.conversations.startPrivate') }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="target_user_id" id="target-user-id-input">
</form>

{{-- MODAL: BUSCAR PERSONA PARA MENSAJE DIRECTO --}}
<div class="modal fade" id="modalStartDirectMessage" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-450px">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header border-bottom px-5 py-4 bg-white">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-3"
                         style="width: 38px; height: 38px; background: #e7f8ef; color: #1daa61;">
                        <i class="bi bi-person-plus fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0" style="color: #111b21;">Nuevo Mensaje Directo</h6>
                        <span class="fs-8" style="color: #667781;">Selecciona un colaborador para iniciar chat</span>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-active-light rounded-circle" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="bi bi-x-lg fs-7 text-gray-600"></i>
                </button>
            </div>
            <div class="modal-body p-5">
                <label class="form-label fw-semibold fs-7 mb-2" style="color: #111b21;">Buscar persona</label>
                <select class="form-select" id="select-user-dm" data-placeholder="Escribe un nombre...">
                    <option value=""></option>
                    @foreach($usuariosDisponibles as $user)
                        @if($user->id !== auth()->id())
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</div>

@once
<style>
    /* VISIBILIDAD POR DEFECTO (ESCRITORIO) */
    .wa-rail-desktop-only {
        display: flex;
    }
    .wa-rail-mobile-only {
        display: none;
    }

    .wa-rail-top-action,
    .wa-rail-bottom-action {
        flex-direction: column;
        align-items: center;
        width: 100%;
    }

    /* BOTONES DEL RAIL */
    .wa-rail-btn {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #54656f;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.16s ease, color 0.16s ease, transform 0.15s ease;
    }

    .wa-rail-btn:hover {
        background-color: #e9edef;
        color: #111b21;
    }

    .wa-rail-btn-accent {
        background-color: #1daa61;
        color: #ffffff;
    }

    .wa-rail-btn-accent:hover {
        background-color: #178f52;
        color: #ffffff;
        transform: scale(1.04);
    }

    .wa-rail-divider {
        width: 32px;
        height: 1px;
        background-color: #e2e6ea;
        margin: 6px auto 10px;
    }

    /* LISTA DE WORKSPACES (ESCRITORIO) */
    .wa-workspace-list {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
        width: 100%;
    }

    .wa-workspace-item {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 46px;
        height: 46px;
        border-radius: 50%;
        text-decoration: none !important;
        transition: background-color 0.16s ease;
    }

    .wa-workspace-item:hover {
        background-color: #e9edef;
    }

    .wa-workspace-item.is-active {
        background-color: #e2e6ea;
        box-shadow: inset 0 0 0 2px #1daa61;
    }

    .wa-workspace-avatar-wrap {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .wa-workspace-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .wa-workspace-avatar i {
        font-size: 1rem;
        line-height: 1;
    }

    /* BADGE VERDE FLOTANTE (ESCRITORIO) */
    .wa-rail-badge {
        position: absolute;
        top: -4px;
        right: -5px;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        background-color: #1daa61;
        color: #ffffff;
        font-size: 0.65rem;
        font-weight: 700;
        align-items: center;
        justify-content: center;
        border: 2px solid #f7f5f3;
        line-height: 1;
    }

    /* ESTILOS MÓVIL (ENCABEZADO, BUSCADOR Y FILAS) */
    .wa-mobile-header {
        align-items: center;
        justify-content: space-between;
        padding: 2px 2px 12px;
    }

    .wa-mobile-search {
        display: flex;
        align-items: center;
        gap: 10px;
        height: 36px;
        background-color: #f0f2f5;
        border-radius: 999px;
        padding: 0 14px;
        color: #54656f;
        border: 1px solid transparent;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .wa-mobile-search:focus-within {
        background-color: #ffffff;
        border-color: #d1d7db;
    }

    .wa-mobile-search input {
        border: none;
        background: transparent;
        outline: none;
        width: 100%;
        height: 34px;
        font-size: 0.86rem;
        color: #111b21;
    }

    .wa-mobile-search input::placeholder {
        color: #667781;
    }

    .wa-workspace-mobile-body {
        flex-direction: column;
    }

    .wa-workspace-name {
        font-size: 0.94rem;
        font-weight: 600;
        color: #111b21;
        line-height: 1.25;
    }

    .wa-workspace-area {
        font-size: 0.78rem;
        color: #667781;
    }

    .wa-workspace-channels-label {
        font-size: 0.72rem;
        color: #8696a0;
    }

    .wa-mobile-count-pill {
        min-width: 22px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background-color: #1daa61;
        color: #ffffff;
        font-size: 0.7rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
    }

    /* =========================================================
       ACTIVACIÓN MODO CELULAR (NATIVO < 992px O PREVIEW EN PC)
       ========================================================= */
    .chat-app-container.is-mobile-preview .wa-rail-desktop-only {
        display: none !important;
    }
    .chat-app-container.is-mobile-preview .wa-rail-mobile-only {
        display: flex !important;
    }
    .chat-app-container.is-mobile-preview .wa-workspace-list {
        align-items: stretch;
        gap: 2px;
    }
    .chat-app-container.is-mobile-preview .wa-workspace-item {
        width: 100%;
        height: auto;
        justify-content: flex-start;
        padding: 10px 10px;
        border-radius: 12px;
    }
    .chat-app-container.is-mobile-preview .wa-workspace-item:hover {
        background-color: #f5f6f6;
    }
    .chat-app-container.is-mobile-preview .wa-workspace-item.is-active {
        background-color: #f0f2f5;
        box-shadow: none;
    }
    .chat-app-container.is-mobile-preview .wa-workspace-avatar {
        width: 46px;
        height: 46px;
        font-size: 1.05rem;
    }
    .chat-app-container.is-mobile-preview .wa-workspace-avatar i {
        font-size: 1.2rem;
    }

    @media (max-width: 991.98px) {
        .wa-rail-desktop-only {
            display: none !important;
        }
        .wa-rail-mobile-only {
            display: flex !important;
        }
        .wa-workspace-list {
            align-items: stretch;
            gap: 2px;
        }
        .wa-workspace-item {
            width: 100%;
            height: auto;
            justify-content: flex-start;
            padding: 10px 10px;
            border-radius: 12px;
        }
        .wa-workspace-item:hover {
            background-color: #f5f6f6;
        }
        .wa-workspace-item.is-active {
            background-color: #f0f2f5;
            box-shadow: none;
        }
        .wa-workspace-avatar {
            width: 46px;
            height: 46px;
            font-size: 1.05rem;
        }
        .wa-workspace-avatar i {
            font-size: 1.2rem;
        }
    }
</style>
@endonce

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // 1. Tooltips solo en escritorio (modo PC)
        if (window.bootstrap && window.innerWidth >= 992) {
            document.querySelectorAll('[data-bs-toggle-tooltip="tooltip"]').forEach(el => {
                new bootstrap.Tooltip(el);
            });
        }

        // 2. Select2 dentro del modal de Mensaje Directo
        const $dmModal = $('#modalStartDirectMessage');
        const $dmSelect = $('#select-user-dm');

        $dmModal.on('shown.bs.modal', function () {
            if (!$dmSelect.hasClass('select2-hidden-accessible')) {
                $dmSelect.select2({
                    dropdownParent: $dmModal,
                    width: '100%',
                    minimumResultsForSearch: 1,
                    templateResult: function (user) {
                        if (!user.id) return user.text;
                        const initial = user.text.trim().charAt(0).toUpperCase();
                        return $(`
                            <div class="d-flex align-items-center py-1">
                                <div class="d-flex align-items-center justify-content-center rounded-circle me-3 fw-bold"
                                     style="width: 30px; height: 30px; background: #e7f8ef; color: #1daa61; font-size: 0.8rem;">
                                    ${initial}
                                </div>
                                <span class="fs-7 fw-semibold" style="color: #111b21;">${user.text}</span>
                            </div>
                        `);
                    }
                });
            }
            $dmSelect.select2('open');
        });

        $dmModal.on('hidden.bs.modal', function () {
            $dmSelect.val(null).trigger('change');
        });

        $dmSelect.on('select2:select', function (e) {
            document.getElementById('target-user-id-input').value = e.params.data.id;
            document.getElementById('form-start-private-chat').submit();
        });

        // 3. Filtro de equipos en móvil / modo celular
        const searchInput = document.getElementById('search-workspaces');
        const emptyFilter = document.getElementById('workspace-empty-filter');

        searchInput?.addEventListener('input', function () {
            const filter = this.value.trim().toLowerCase();
            let visible = 0;

            document.querySelectorAll('.wa-workspace-item').forEach(item => {
                const text = (item.dataset.search || item.innerText).toLowerCase();
                const match = !filter || text.includes(filter);
                item.style.display = match ? 'flex' : 'none';
                if (match) visible++;
            });

            if (emptyFilter) {
                emptyFilter.classList.toggle('d-none', visible > 0);
            }
        });
    });
</script>
@endpush
