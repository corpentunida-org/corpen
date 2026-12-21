{{-- View file: resources/views/interactions/chat/conversations/_list.blade.php --}}
@php
    $currentUserId = auth()->id();
    $wsKey = strtolower(($activeWorkspace->name ?? '') . ' ' . ($activeWorkspace->area->nombre ?? ''));
    $wsBadgeIcon = str_contains($wsKey, 'program') ? 'bi-code-slash'
        : (str_contains($wsKey, 'soporte') ? 'bi-headset'
        : (str_contains($wsKey, 'invent') ? 'bi-box-seam'
        : (str_contains($wsKey, 'bandeja') ? 'bi-inbox-fill'
        : (str_contains($wsKey, 'privad') ? 'bi-chat-left-quote-fill' : 'bi-chat-dots'))));

    $conversationsSorted = $activeWorkspace->conversations->sortByDesc(
        fn ($conversation) => $conversation->latestMessage?->created_at ?? $conversation->updated_at
    );
@endphp

<div class="wa-list-wrapper d-flex flex-column h-100"
     data-ws-id="{{ $activeWorkspace->id }}"
     data-user-id="{{ $currentUserId }}">

    {{-- ENCABEZADO: TÍTULO + BOTÓN VERDE (+) --}}
    <div class="wa-list-header d-flex justify-content-between align-items-center px-1">
        <div class="min-w-0 pe-2">
            <h4 class="fw-bold m-0 text-truncate"
                style="color: #111b21; font-size: 1.15rem; letter-spacing: -0.02em; line-height: 1.2;"
                title="{{ $activeWorkspace->name }}">
                {{ $activeWorkspace->name }}
            </h4>
            <span class="d-inline-flex align-items-center gap-1 text-truncate" style="color: #667781; font-size: 0.75rem;">
                <i class="bi {{ $wsBadgeIcon }}" style="color: #1daa61;"></i>
                <span id="wa-visible-chats-count">{{ $conversationsSorted->count() }}</span>
                <span>conversaciones</span>
            </span>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <button type="button"
                    class="wa-new-chat-btn wa-new-direct-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#modalStartDirectMessage"
                    title="Iniciar mensaje directo"
                    aria-label="Iniciar mensaje directo">
                <i class="bi bi-person-plus"></i>
            </button>
            <button type="button"
                    class="wa-new-chat-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#modalContextChat"
                    title="Crear nueva sala"
                    aria-label="Crear nueva sala">
                <i class="bi bi-plus-lg"></i>
            </button>
        </div>
    </div>

    {{-- BUSCADOR COMPACTO (36px) --}}
    <div class="wa-search-box">
        <i class="bi bi-search"></i>
        <input type="text"
               id="search-conversations"
               placeholder="Buscar un chat o sala..."
               autocomplete="off" />
        <button type="button"
                id="btn-clear-search-conversations"
                class="wa-search-clear d-none"
                title="Limpiar búsqueda"
                aria-label="Limpiar búsqueda">
            <i class="bi bi-x-circle-fill"></i>
        </button>
    </div>

    {{-- FILTROS TIPO PÍLDORA --}}
    <div class="wa-filter-pills">
        <button type="button" class="wa-pill is-active" data-filter="history">Historial</button>
        <button type="button" class="wa-pill" data-filter="unanswered">
            <i class="bi bi-chat-left-dots me-1"></i>No respondidos
        </button>
        <button type="button" class="wa-pill" data-filter="groups">
            <i class="bi bi-people me-1"></i>Grupos
        </button>
        <button type="button" class="wa-pill" data-filter="private">
            <i class="bi bi-person me-1"></i>Directos
        </button>
        <button type="button" class="wa-pill" data-filter="all">Todos</button>
    </div>

    {{-- LISTA DE CONVERSACIONES --}}
    <div class="wa-chat-list scroll-clean flex-grow-1" id="chat-list">
        @forelse($conversationsSorted as $chat)
            @php
                $isActive = (isset($activeConversation) && $activeConversation->id == $chat->id);
                $isInternal = ($chat->visibility == 'internal');
                $isGroup = ($chat->type !== 'private');

                if ($chat->type == 'private') {
                    $otroParticipante = $chat->participants->where('user_id', '!=', $currentUserId)->first();
                    $displayName = $otroParticipante->user->name ?? 'Chat Privado';
                    $displayInitial = strtoupper(mb_substr(trim($displayName), 0, 1));
                    $displayId = '';

                    $typeIcon = 'bi-person';
                    $typeColor = '#15803d';
                    $typeBg = '#e7f8ef';
                    $subtext = 'Mensaje directo';
                    $filterGroup = 'private';
                } elseif ($chat->type == 'contextual') {
                    $displayName = basename(str_replace('\\', '/', $chat->chatable_type));
                    $displayId = '#' . $chat->chatable_id;

                    $typeIcon = 'bi-hash';
                    $typeColor = '#6d28d9';
                    $typeBg = '#f3e8ff';
                    $subtext = 'Seguimiento / Proceso';
                    $filterGroup = 'groups';
                } else {
                    $displayName = $chat->name ?? 'Sala General';
                    $displayId = '';

                    $typeIcon = 'bi-chat-square-text';
                    $typeColor = '#0369a1';
                    $typeBg = '#e0f2fe';
                    $subtext = 'Sala de equipo';
                    $filterGroup = 'groups';
                }

                $lastMsg = $chat->lastMessage ?? $chat->latestMessage ?? null;
                $hasMessages = (bool) $lastMsg || (int) ($chat->messages_count ?? 0) > 0;
                $lastMsgText = null;
                $lastMsgIsMe = false;
                $defaultUnanswered = false;

                if ($lastMsg) {
                    $hasMessages = true;
                    $lastMsgIsMe = ((int) $lastMsg->user_id === (int) $currentUserId);
                    $defaultUnanswered = !$lastMsgIsMe;
                    $rawBody = trim((string) ($lastMsg->body ?? ''));
                    if ($rawBody !== '') {
                        $lastMsgText = preg_replace('/\s+/', ' ', $rawBody);
                    } elseif (!empty($lastMsg->attachment)) {
                        $lastMsgText = 'Adjunto: ' . basename($lastMsg->attachment);
                    }
                }

                $activityAt = $lastMsg?->created_at ?? $chat->updated_at;
                $timeLabel = ($hasMessages && $activityAt)
                    ? ($activityAt->isToday()
                        ? $activityAt->format('H:i')
                        : $activityAt->locale('es')->format('d/m/Y'))
                    : '';
            @endphp

            <div class="wa-chat-item-wrap {{ $isActive ? 'is-active' : '' }}"
                 data-chat-id="{{ $chat->id }}"
                 data-type="{{ $filterGroup }}"
                 data-is-group="{{ $isGroup ? '1' : '0' }}"
                 data-has-history="{{ ($hasMessages || $isGroup || $isActive) ? '1' : '0' }}"
                 data-default-unanswered="{{ $defaultUnanswered ? '1' : '0' }}"
                 data-visibility="{{ $isInternal ? 'internal' : 'external' }}"
                 data-search="{{ strtolower($displayName . ' ' . $displayId . ' ' . $subtext . ' ' . ($lastMsgText ?? '')) }}">

                <a href="{{ route('interactions.chat.index', ['workspace_id' => $activeWorkspace->id, 'chat_id' => $chat->id]) }}"
                   class="wa-chat-row {{ $isActive ? 'is-active' : '' }}">

                    {{-- Avatar circular --}}
                    <div class="wa-chat-avatar" style="background-color: {{ $typeBg }}; color: {{ $typeColor }};">
                        @if($chat->type == 'private')
                            <span>{{ $displayInitial }}</span>
                        @else
                            <i class="bi {{ $typeIcon }}"></i>
                        @endif
                    </div>

                    {{-- Contenido --}}
                    <div class="wa-chat-body min-w-0 flex-grow-1">
                        <div class="d-flex justify-content-between align-items-baseline gap-2">
                            <span class="wa-chat-title text-truncate">
                                <i class="bi bi-pin-angle-fill wa-pin-icon d-none" title="Fijado"></i>
                                {{ $displayName }}
                                @if($displayId)
                                    <span class="wa-chat-id">{{ $displayId }}</span>
                                @endif
                            </span>
                            <span class="wa-chat-time flex-shrink-0">{{ $timeLabel }}</span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-1 gap-2">
                            <span class="wa-chat-subtitle text-truncate">
                                @if($lastMsgText)
                                    @if($lastMsgIsMe)
                                        <i class="bi bi-check2-all me-1" style="color: #53bdeb; font-size: 0.85rem;"></i>
                                        <span style="color: #54656f;">Tú:</span>
                                    @endif
                                    {{ $lastMsgText }}
                                @else
                                    <i class="bi {{ $isInternal ? 'bi-lock-fill' : 'bi-globe2' }} me-1" style="font-size: 0.7rem;"></i>
                                    {{ $subtext }}
                                @endif
                            </span>

                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <span class="wa-unanswered-dot d-none" title="No respondido"></span>
                                <span class="wa-vis-tag {{ $isInternal ? 'is-internal' : 'is-public' }}">
                                    {{ $isInternal ? 'Privado' : 'Público' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </a>

                {{-- Acciones rápidas estilo WhatsApp (Fijar / No respondido / Eliminar) --}}
                <div class="wa-chat-actions" role="group" aria-label="Acciones del chat">
                    <button type="button"
                            class="wa-chat-action-btn wa-btn-more"
                            title="Más opciones del chat"
                            aria-label="Más opciones del chat"
                            aria-expanded="false">
                        <i class="bi bi-three-dots"></i>
                    </button>
                    <button type="button"
                            class="wa-chat-action-btn wa-btn-pin"
                            title="Fijar chat"
                            aria-label="Fijar chat">
                        <i class="bi bi-pin-angle"></i>
                    </button>
                    <button type="button"
                            class="wa-chat-action-btn wa-btn-unanswered"
                            title="Marcar como no respondido"
                            aria-label="Marcar como no respondido">
                        <i class="bi bi-chat-left-dots"></i>
                    </button>
                    <button type="button"
                            class="wa-chat-action-btn wa-btn-delete"
                            title="Eliminar chat"
                            aria-label="Eliminar chat">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
            </div>
        @empty
            <div class="text-center py-12 px-3" style="color: #8696a0;">
                <i class="bi bi-chat-square-text fs-2x d-block mb-2 opacity-75"></i>
                <span class="fs-7 fw-semibold d-block">No hay conversaciones</span>
                <span class="fs-8">Usa + para crear una sala o el icono de persona para iniciar un mensaje directo.</span>
            </div>
        @endforelse

        {{-- Mensaje cuando el filtro/búsqueda no arroja resultados --}}
        <div id="chat-list-empty-filter" class="text-center py-10 px-3 d-none" style="color: #8696a0;">
            <i class="bi bi-search fs-3 d-block mb-2 opacity-75"></i>
            <span class="fs-8 d-block mb-2" id="wa-empty-filter-text">No se encontraron chats con ese filtro</span>
            <button type="button" class="wa-pill" id="wa-btn-show-all-chats">Ver todas las conversaciones</button>
        </div>
    </div>

</div>

@once
<style>
    .wa-list-header {
        height: 59px;
        min-height: 59px;
        flex-shrink: 0;
        margin-bottom: 6px;
    }

    .wa-new-chat-btn {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        border: none;
        background-color: #1daa61;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .wa-new-chat-btn:hover {
        background-color: #178f52;
        transform: scale(1.04);
    }
    .wa-new-direct-btn {
        background-color: #f0f2f5;
        color: #54656f;
    }
    .wa-new-direct-btn:hover {
        background-color: #e7f8ef;
        color: #15803d;
    }

    .wa-search-box {
        display: flex;
        align-items: center;
        gap: 10px;
        height: 36px;
        min-height: 36px;
        max-height: 36px;
        background-color: #f0f2f5;
        border-radius: 999px;
        padding: 0 12px 0 14px;
        color: #54656f;
        border: 1px solid transparent;
        margin-bottom: 10px;
        flex-shrink: 0;
        box-sizing: border-box;
    }
    .wa-search-box:focus-within {
        background-color: #ffffff;
        border-color: #d1d7db;
    }
    .wa-search-box input {
        border: none !important;
        background: transparent !important;
        outline: none !important;
        box-shadow: none !important;
        width: 100%;
        height: 34px;
        min-height: 34px;
        line-height: 34px;
        padding: 0 !important;
        margin: 0 !important;
        font-size: 0.84rem;
        color: #111b21;
    }
    .wa-search-clear {
        border: none;
        background: transparent;
        color: #8696a0;
        padding: 0;
        cursor: pointer;
    }

    .wa-filter-pills {
        display: flex;
        align-items: center;
        gap: 6px;
        overflow-x: auto;
        scrollbar-width: none;
        padding: 0 2px 2px;
        margin-bottom: 10px;
        flex-shrink: 0;
    }
    .wa-filter-pills::-webkit-scrollbar { display: none; }

    .wa-pill {
        border: 1px solid #e9edef;
        background-color: #ffffff;
        color: #54656f;
        font-size: 0.76rem;
        font-weight: 500;
        padding: 4px 11px;
        border-radius: 999px;
        cursor: pointer;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .wa-pill.is-active {
        background-color: #d9fdd3;
        border-color: #d9fdd3;
        color: #15803d;
        font-weight: 600;
    }

    .wa-chat-list {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-height: 0;
        padding-right: 2px;
    }

    .wa-chat-item-wrap {
        position: relative;
        display: flex;
        align-items: center;
        border-radius: 10px;
        transition: background-color 0.14s ease;
        flex-shrink: 0;
    }
    .wa-chat-item-wrap:hover { background-color: #f5f6f6; }
    .wa-chat-item-wrap.is-active { background-color: #f0f2f5; }
    .wa-chat-item-wrap.is-pinned { background-color: #f7faf8; }

    .wa-chat-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 9px 10px;
        width: 100%;
        min-width: 0;
        text-decoration: none !important;
    }

    .wa-chat-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .wa-chat-title {
        font-size: 0.92rem;
        font-weight: 600;
        color: #111b21;
        line-height: 1.25;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .wa-pin-icon {
        color: #1daa61;
        font-size: 0.78rem;
        flex-shrink: 0;
    }
    .wa-chat-id {
        font-weight: 400;
        color: #667781;
        font-size: 0.8rem;
    }
    .wa-chat-time {
        font-size: 0.71rem;
        color: #667781;
    }
    .wa-chat-subtitle {
        font-size: 0.79rem;
        color: #667781;
    }
    .wa-chat-item-wrap.is-unanswered .wa-chat-subtitle {
        color: #111b21;
        font-weight: 600;
    }
    .wa-chat-item-wrap.is-unanswered .wa-chat-time {
        color: #1daa61;
        font-weight: 700;
    }
    .wa-unanswered-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background-color: #1daa61;
        display: inline-block;
    }

    .wa-vis-tag {
        font-size: 0.65rem;
        font-weight: 600;
        padding: 1px 7px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .wa-vis-tag.is-internal { background-color: #f0f2f5; color: #54656f; }
    .wa-vis-tag.is-public { background-color: #e7f8ef; color: #15803d; }

    /* Acciones hover en PC */
    .wa-chat-actions {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        display: inline-flex;
        align-items: center;
        gap: 2px;
        background: rgba(255, 255, 255, 0.96);
        border: 1px solid #e9edef;
        border-radius: 999px;
        padding: 2px 4px;
        box-shadow: 0 2px 8px rgba(11, 20, 26, 0.1);
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.14s ease;
        z-index: 4;
    }
    .wa-chat-item-wrap:hover .wa-chat-actions,
    .wa-chat-item-wrap:focus-within .wa-chat-actions {
        opacity: 1;
        pointer-events: auto;
    }

    .wa-chat-action-btn {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #54656f;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        cursor: pointer;
    }
    .wa-chat-action-btn:hover { background-color: #f0f2f5; color: #111b21; }
    .wa-btn-more { display: none; }
    .wa-chat-item-wrap.is-pinned .wa-btn-pin { color: #1daa61; }
    .wa-chat-item-wrap.is-unanswered .wa-btn-unanswered { color: #1daa61; }
    .wa-btn-delete:hover { background-color: #fee2e2; color: #dc2626; }

    /* En celular, guardar las acciones en un menú para no comprimir el texto del chat. */
    .chat-app-container.is-mobile-preview .wa-chat-actions {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        opacity: 1;
        pointer-events: auto;
        background: transparent;
        border: none;
        box-shadow: none;
        padding: 0;
    }
    .chat-app-container.is-mobile-preview .wa-chat-row {
        padding-right: 48px !important;
    }
    .chat-app-container.is-mobile-preview .wa-btn-more {
        display: inline-flex;
        background-color: #f0f2f5;
    }
    .chat-app-container.is-mobile-preview .wa-chat-actions .wa-chat-action-btn:not(.wa-btn-more) {
        display: none;
    }
    .chat-app-container.is-mobile-preview .wa-chat-item-wrap.is-actions-open .wa-chat-actions {
        background-color: #ffffff;
        border: 1px solid #e9edef;
        border-radius: 999px;
        padding: 2px 4px;
        box-shadow: 0 2px 8px rgba(11, 20, 26, 0.1);
    }
    .chat-app-container.is-mobile-preview .wa-chat-item-wrap.is-actions-open .wa-chat-action-btn:not(.wa-btn-more) {
        display: inline-flex;
    }
    .chat-app-container.is-mobile-preview .wa-search-box input { font-size: 16px !important; }

    @media (max-width: 991.98px) {
        .wa-search-box input { font-size: 16px !important; }
        .wa-chat-row { padding-right: 48px !important; }
        .wa-chat-actions {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            opacity: 1;
            pointer-events: auto;
            background: transparent;
            border: none;
            box-shadow: none;
            padding: 0;
        }
        .wa-btn-more {
            display: inline-flex;
            background-color: #f0f2f5;
        }
        .wa-chat-actions .wa-chat-action-btn:not(.wa-btn-more) {
            display: none;
        }
        .wa-chat-item-wrap.is-actions-open .wa-chat-actions {
            background-color: #ffffff;
            border: 1px solid #e9edef;
            border-radius: 999px;
            padding: 2px 4px;
            box-shadow: 0 2px 8px rgba(11, 20, 26, 0.1);
        }
        .wa-chat-item-wrap.is-actions-open .wa-chat-action-btn:not(.wa-btn-more) {
            display: inline-flex;
        }
    }
</style>
@endonce

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const wrapper = document.querySelector('.wa-list-wrapper');
        if (!wrapper) return;

        const wsId = wrapper.dataset.wsId || 'default';
        const userId = wrapper.dataset.userId || 'anon';
        const stateKey = `wa_chat_state_${userId}_${wsId}`;

        const loadState = () => {
            try {
                return JSON.parse(localStorage.getItem(stateKey)) || { pinned: [], unanswered: {}, deleted: [] };
            } catch (e) {
                return { pinned: [], unanswered: {}, deleted: [] };
            }
        };

        const saveState = (state) => {
            try { localStorage.setItem(stateKey, JSON.stringify(state)); } catch (e) {}
        };

        let state = loadState();
        const listEl = document.getElementById('chat-list');
        const searchInput = document.getElementById('search-conversations');
        const clearBtn = document.getElementById('btn-clear-search-conversations');
        const filterButtons = document.querySelectorAll('.wa-pill[data-filter]');
        const emptyFilterMsg = document.getElementById('chat-list-empty-filter');
        const emptyText = document.getElementById('wa-empty-filter-text');
        const showAllBtn = document.getElementById('wa-btn-show-all-chats');
        const countEl = document.getElementById('wa-visible-chats-count');

        let activeFilter = 'history';

        const syncItemVisuals = (wrap) => {
            const id = String(wrap.dataset.chatId);
            const isPinned = state.pinned.includes(id);
            const hasOverride = Object.prototype.hasOwnProperty.call(state.unanswered, id);
            const isUnanswered = hasOverride
                ? Boolean(state.unanswered[id])
                : (wrap.dataset.defaultUnanswered === '1');

            wrap.classList.toggle('is-pinned', isPinned);
            wrap.classList.toggle('is-unanswered', isUnanswered);

            const pinIcon = wrap.querySelector('.wa-pin-icon');
            if (pinIcon) pinIcon.classList.toggle('d-none', !isPinned);

            const pinBtnIcon = wrap.querySelector('.wa-btn-pin i');
            if (pinBtnIcon) pinBtnIcon.className = isPinned ? 'bi bi-pin-angle-fill' : 'bi bi-pin-angle';

            const dot = wrap.querySelector('.wa-unanswered-dot');
            if (dot) dot.classList.toggle('d-none', !isUnanswered);

            return { isPinned, isUnanswered };
        };

        const reorderPinned = () => {
            if (!listEl) return;
            const wraps = Array.from(listEl.querySelectorAll('.wa-chat-item-wrap'));
            wraps.sort((a, b) => {
                const ap = state.pinned.includes(String(a.dataset.chatId)) ? 0 : 1;
                const bp = state.pinned.includes(String(b.dataset.chatId)) ? 0 : 1;
                return ap - bp;
            });
            wraps.forEach(w => listEl.appendChild(w));
        };

        const applyFilters = () => {
            if (!listEl) return;
            const wraps = Array.from(listEl.querySelectorAll('.wa-chat-item-wrap'));
            const query = (searchInput?.value || '').trim().toLowerCase();
            let visibleCount = 0;

            if (clearBtn) clearBtn.classList.toggle('d-none', query.length === 0);

            wraps.forEach(wrap => {
                const id = String(wrap.dataset.chatId);
                if (state.deleted.includes(id)) {
                    wrap.style.display = 'none';
                    return;
                }

                const { isUnanswered } = syncItemVisuals(wrap);
                const text = wrap.dataset.search || '';
                const type = wrap.dataset.type || '';
                const hasHistory = wrap.dataset.hasHistory === '1';
                const isActive = wrap.classList.contains('is-active');

                const matchesSearch = !query || text.includes(query);
                let matchesPill = true;

                if (activeFilter === 'history') {
                    matchesPill = hasHistory || isActive || Boolean(query);
                } else if (activeFilter === 'unanswered') {
                    matchesPill = isUnanswered;
                } else if (activeFilter === 'groups') {
                    matchesPill = type === 'groups';
                } else if (activeFilter === 'private') {
                    matchesPill = type === 'private';
                }

                const show = matchesSearch && matchesPill;
                wrap.style.display = show ? 'flex' : 'none';
                if (show) visibleCount++;
            });

            if (countEl) countEl.textContent = visibleCount;

            if (emptyFilterMsg) {
                emptyFilterMsg.classList.toggle('d-none', visibleCount > 0);
                if (emptyText) {
                    emptyText.textContent = activeFilter === 'history'
                        ? 'Aún no hay historial de chats en este equipo.'
                        : 'No se encontraron chats con ese filtro.';
                }
            }
        };

        // Delegación de eventos en acciones del chat
        listEl?.addEventListener('click', function (e) {
            const moreBtn = e.target.closest('.wa-btn-more');
            if (moreBtn) {
                e.preventDefault();
                e.stopPropagation();
                const wrap = moreBtn.closest('.wa-chat-item-wrap');
                if (!wrap) return;
                const expanded = wrap.classList.toggle('is-actions-open');
                moreBtn.setAttribute('aria-expanded', String(expanded));
                return;
            }

            const btn = e.target.closest('.wa-chat-action-btn');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();

            const wrap = btn.closest('.wa-chat-item-wrap');
            if (!wrap) return;
            const id = String(wrap.dataset.chatId);
            wrap.classList.remove('is-actions-open');
            wrap.querySelector('.wa-btn-more')?.setAttribute('aria-expanded', 'false');

            if (btn.classList.contains('wa-btn-pin')) {
                if (state.pinned.includes(id)) {
                    state.pinned = state.pinned.filter(x => x !== id);
                } else {
                    state.pinned.unshift(id);
                }
                saveState(state);
                reorderPinned();
                applyFilters();
            } else if (btn.classList.contains('wa-btn-unanswered')) {
                const { isUnanswered } = syncItemVisuals(wrap);
                state.unanswered[id] = !isUnanswered;
                saveState(state);
                applyFilters();
            } else if (btn.classList.contains('wa-btn-delete')) {
                if (!window.confirm('¿Eliminar este chat de tu lista?')) return;
                if (!state.deleted.includes(id)) state.deleted.push(id);
                state.pinned = state.pinned.filter(x => x !== id);
                saveState(state);
                applyFilters();
            }
        });

        searchInput?.addEventListener('input', applyFilters);
        clearBtn?.addEventListener('click', () => {
            searchInput.value = '';
            applyFilters();
            searchInput.focus();
        });

        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                filterButtons.forEach(b => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                activeFilter = btn.dataset.filter;
                applyFilters();
            });
        });

        showAllBtn?.addEventListener('click', () => {
            state.deleted = [];
            saveState(state);
            const allBtn = document.querySelector('.wa-pill[data-filter="all"]');
            if (allBtn) allBtn.click();
            else {
                activeFilter = 'all';
                applyFilters();
            }
        });

        reorderPinned();
        applyFilters();
    });
</script>
@endpush
