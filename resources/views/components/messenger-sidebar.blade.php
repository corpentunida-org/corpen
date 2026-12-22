{{-- Views/components/messenger-sidebar.blade.php --}}
@php
    $currentUserId = auth()->id();
    $fullChatUrl = route('interactions.chat.index');

    $miniWorkspaces = isset($workspaces)
        ? $workspaces
        : (\App\Models\Interacciones\IntWorkspace::with('area')
            ->withCount('conversations')
            ->orderBy('name')
            ->get() ?? collect());

    // Solo conversaciones con mensajes reales en las que participas o has escrito (límite 30 para mantener el HTML liviano).
    $myChats = collect();
    $hasParticipants = false;
    $hasMessages = false;
    $hasLastMsg = false;
    $hasLatestMsg = false;
    $hasWorkspace = false;

    if ($currentUserId && class_exists(\App\Models\Interacciones\IntConversation::class)) {
        try {
            $convModel = new \App\Models\Interacciones\IntConversation();
            $hasParticipants = method_exists($convModel, 'participants');
            $hasMessages = method_exists($convModel, 'messages');
            $hasLastMsg = method_exists($convModel, 'lastMessage');
            $hasLatestMsg = method_exists($convModel, 'latestMessage');
            $hasWorkspace = method_exists($convModel, 'workspace');

            $query = \App\Models\Interacciones\IntConversation::query();

            if ($hasParticipants && $hasMessages) {
                $query->where(function ($outer) use ($currentUserId) {
                    $outer->whereHas('participants', function ($q) use ($currentUserId) {
                        $q->where('user_id', $currentUserId);
                    })->orWhereHas('messages', function ($q) use ($currentUserId) {
                        $q->where('user_id', $currentUserId);
                    });
                })->whereHas('messages');
            } elseif ($hasParticipants) {
                $query->whereHas('participants', function ($q) use ($currentUserId) {
                    $q->where('user_id', $currentUserId);
                });
                if ($hasLastMsg) {
                    $query->whereHas('lastMessage');
                } elseif ($hasLatestMsg) {
                    $query->whereHas('latestMessage');
                }
            } elseif ($hasMessages) {
                $query->whereHas('messages', function ($q) use ($currentUserId) {
                    $q->where('user_id', $currentUserId);
                });
            }

            $with = [];
            if ($hasParticipants) $with[] = 'participants.user:id,name';
            if ($hasWorkspace) $with[] = 'workspace:id,name';

            if ($hasLastMsg) {
                $with[] = 'lastMessage';
            } elseif ($hasLatestMsg) {
                $with[] = 'latestMessage';
            } elseif ($hasMessages) {
                $with['messages'] = function ($q) {
                    $q->latest('id')->limit(1);
                };
            }

            if (!empty($with)) {
                $query->with($with);
            }

            if ($hasMessages) {
                $query->withMax('messages', 'created_at')
                      ->orderByDesc('messages_max_created_at');
            }

            $myChats = $query->orderByDesc('updated_at')->limit(30)->get();
        } catch (\Throwable $e) {
            $myChats = collect();
        }
    }

    $avatarPalette = [
        ['#e7f8ef', '#15803d'],
        ['#e0f2fe', '#0369a1'],
        ['#f3e8ff', '#6d28d9'],
        ['#fef3c7', '#b45309'],
        ['#e0e7ff', '#4338ca'],
    ];
@endphp

<div class="offcanvas offcanvas-end shadow border-0 wa-mini-offcanvas"
     tabindex="-1"
     id="offcanvasMessenger"
     aria-labelledby="offcanvasMessengerLabel"
     data-user-id="{{ $currentUserId }}"
     data-users-url="{{ route('interactions.conversations.usuariosDisponibles') }}"
     data-start-url="{{ route('interactions.conversations.startPrivate') }}"
     data-chat-base-url="{{ $fullChatUrl }}">

    {{-- HEADER PRINCIPAL --}}
    <div class="offcanvas-header wa-mini-header">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <span class="wa-mini-brand"><i class="bi bi-whatsapp"></i></span>
            <div class="min-w-0">
                <h6 class="offcanvas-title fw-bold m-0 text-truncate" id="offcanvasMessengerLabel">Mini Chat</h6>
                <small class="wa-mini-sub d-block text-truncate">Mis chats · Equipos · Nuevo</small>
            </div>
        </div>

        <button type="button" class="wa-mini-icon-btn" data-bs-dismiss="offcanvas" aria-label="Cerrar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    {{-- BODY --}}
    <div class="offcanvas-body p-0 d-flex flex-column position-relative wa-mini-body">

        {{-- =====================================================
             NIVEL 1: CHATS ACTIVOS / EQUIPOS / NUEVO / BÚSQUEDA GLOBAL
             ===================================================== --}}
        <div id="wa-mini-list-view" class="d-flex flex-column h-100">
            <div class="wa-mini-top">
                <div class="wa-mini-search">
                    <button type="button" id="wa-mini-search-trigger" class="wa-mini-search-ico" aria-label="Buscar en todo">
                        <i class="bi bi-search"></i>
                    </button>
                    <input type="text" id="wa-mini-search" placeholder="Buscar en chats, equipos o personas..." autocomplete="off">
                    <button type="button" id="wa-mini-clear" class="wa-mini-clear d-none" aria-label="Limpiar">
                        <i class="bi bi-x-circle-fill"></i>
                    </button>
                </div>

                <div class="wa-mini-tabs" role="tablist">
                    <button type="button" class="wa-mini-tab is-active" data-tab="chats">
                        <i class="bi bi-chat-dots-fill"></i>
                        <span>Chats</span>
                        <span id="wa-tab-chats-badge" class="wa-mini-tab-badge d-none">0</span>
                    </button>
                    <button type="button" class="wa-mini-tab" data-tab="workspaces">
                        <i class="bi bi-grid"></i>
                        <span>Equipos</span>
                    </button>
                    <button type="button" class="wa-mini-tab" data-tab="new">
                        <i class="bi bi-person-plus"></i>
                        <span>Nuevo</span>
                    </button>
                </div>
            </div>

            <div class="flex-grow-1 overflow-auto scroll-clean wa-mini-scroll">

                {{-- RESULTADOS UNIFICADOS DE LA LUPA (se activa al escribir cualquier término) --}}
                <div id="wa-search-results" class="d-none">
                    <div class="d-flex justify-content-between align-items-center px-1 mb-2">
                        <span class="wa-mini-hint">Buscando en chats, equipos y personas</span>
                        <span id="wa-sr-total" class="wa-mini-hint fw-semibold"></span>
                    </div>

                    <div id="wa-sr-chats-group" class="wa-sr-group d-none">
                        <div class="wa-sr-title">Mis chats</div>
                        <div id="wa-sr-chats" class="d-flex flex-column gap-1"></div>
                    </div>

                    <div id="wa-sr-workspaces-group" class="wa-sr-group d-none">
                        <div class="wa-sr-title">Equipos</div>
                        <div id="wa-sr-workspaces" class="d-flex flex-column gap-1"></div>
                    </div>

                    <div id="wa-sr-channels-group" class="wa-sr-group d-none">
                        <div class="wa-sr-title">Canales</div>
                        <div id="wa-sr-channels" class="d-flex flex-column gap-1"></div>
                    </div>

                    <div id="wa-sr-people-group" class="wa-sr-group d-none">
                        <div class="wa-sr-title">Personas</div>
                        <div id="wa-sr-people-status" class="wa-sr-status d-none"></div>
                        <div id="wa-sr-people" class="d-flex flex-column gap-1"></div>
                        <div id="wa-sr-people-more" class="wa-sr-status d-none"></div>
                    </div>

                    <div id="wa-sr-empty" class="text-center py-4 text-muted fs-8 d-none">
                        Sin resultados en chats, equipos ni personas.
                    </div>
                </div>

                {{-- TAB 1: MIS CHATS (solo conversaciones con historial real) --}}
                <div id="wa-tab-chats" class="wa-mini-pane">
                    <div class="d-flex justify-content-between align-items-center mb-1 px-1">
                        <span class="wa-mini-hint">Conversaciones recientes</span>
                        <button type="button" id="wa-chats-reset" class="wa-mini-link d-none">Restaurar ocultos</button>
                    </div>

                    <div id="wa-chats-list" class="d-flex flex-column gap-1">
                        @foreach($myChats as $chat)
                            @php
                                $participants = $hasParticipants ? $chat->participants : collect();
                                $lastMsg = $hasLastMsg
                                    ? $chat->lastMessage
                                    : ($hasLatestMsg
                                        ? $chat->latestMessage
                                        : ($hasMessages ? $chat->messages->first() : null));

                                $isPrivate = ($chat->type === 'private');
                                $isContextual = ($chat->type === 'contextual');

                                if ($isPrivate) {
                                    $other = $participants->where('user_id', '!=', $currentUserId)->first()
                                        ?? $participants->first();
                                    $displayName = $other?->user?->name ?? 'Chat Privado';
                                    $subContext = 'Mensaje directo';
                                    $avatarChar = strtoupper(mb_substr(trim($displayName), 0, 1)) ?: 'U';
                                    $avatarIsIcon = false;
                                } elseif ($isContextual) {
                                    $baseType = basename(str_replace('\\', '/', (string) ($chat->chatable_type ?? 'Proceso')));
                                    $displayName = $baseType . (!empty($chat->chatable_id) ? ' #' . $chat->chatable_id : '');
                                    $subContext = $hasWorkspace && $chat->workspace ? $chat->workspace->name : 'Seguimiento';
                                    $avatarChar = 'bi-hash';
                                    $avatarIsIcon = true;
                                } else {
                                    $displayName = $chat->name ?? 'Sala de equipo';
                                    $subContext = $hasWorkspace && $chat->workspace ? $chat->workspace->name : 'Sala de equipo';
                                    $avatarChar = 'bi-chat-square-text';
                                    $avatarIsIcon = true;
                                }

                                [$bg, $fg] = $avatarPalette[((int) $chat->id) % count($avatarPalette)];

                                $lastIsMe = $lastMsg && ((int) $lastMsg->user_id === (int) $currentUserId);
                                $defaultUnanswered = $lastMsg && !$lastIsMe;
                                $rawBody = trim((string) ($lastMsg->body ?? ''));

                                if ($rawBody !== '') {
                                    $previewText = preg_replace('/\s+/', ' ', $rawBody);
                                } elseif (!empty($lastMsg?->attachment)) {
                                    $previewText = 'Adjunto: ' . basename($lastMsg->attachment);
                                } else {
                                    $previewText = $subContext;
                                }

                                $lastAt = $lastMsg?->created_at ?? $chat->updated_at;
                                $timeLabel = $lastAt
                                    ? ($lastAt->isToday() ? $lastAt->format('H:i') : $lastAt->format('d/m/Y'))
                                    : '';
                                $sortTs = $lastAt ? ($lastAt->getTimestamp() * 1000) : 0;

                                $chatUrl = route(
                                    'interactions.chat.index',
                                    array_filter([
                                        'workspace_id' => $chat->workspace_id,
                                        'chat_id' => $chat->id,
                                    ], fn ($v) => !is_null($v))
                                );
                                $chatKey = 'chat_' . $chat->id;
                            @endphp

                            <div class="wa-mini-row wa-chat-row-item"
                                 data-id="{{ $chatKey }}"
                                 data-raw-id="{{ $chat->id }}"
                                 data-name="{{ $displayName }}"
                                 data-sub="{{ $subContext }}"
                                 data-url="{{ $chatUrl }}"
                                 data-is-private="{{ $isPrivate ? '1' : '0' }}"
                                 data-avatar-char="{{ $avatarChar }}"
                                 data-avatar-icon="{{ $avatarIsIcon ? '1' : '0' }}"
                                 data-bg="{{ $bg }}"
                                 data-fg="{{ $fg }}"
                                 data-preview="{{ $previewText }}"
                                 data-time="{{ $timeLabel }}"
                                 data-last-is-me="{{ $lastIsMe ? '1' : '0' }}"
                                 data-ts="{{ $sortTs }}"
                                 data-default-unanswered="{{ $defaultUnanswered ? '1' : '0' }}"
                                 data-search="{{ strtolower($displayName . ' ' . $subContext . ' ' . $previewText) }}">
                                <button type="button"
                                        class="wa-mini-row-main wa-open-chat"
                                        data-id="{{ $chatKey }}"
                                        data-name="{{ $displayName }}"
                                        data-sub="{{ $subContext }}"
                                        data-url="{{ $chatUrl }}">
                                    <span class="wa-mini-avatar" style="background:{{ $bg }};color:{{ $fg }};">
                                        @if($avatarIsIcon)
                                            <i class="bi {{ $avatarChar }}"></i>
                                        @else
                                            {{ $avatarChar }}
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-grow-1 text-start">
                                        <span class="d-flex justify-content-between align-items-baseline gap-2">
                                            <span class="wa-mini-title text-truncate d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-pin-angle-fill wa-pin-ico d-none"></i>
                                                <span class="text-truncate">{{ $displayName }}</span>
                                            </span>
                                            <span class="wa-mini-time flex-shrink-0">{{ $timeLabel }}</span>
                                        </span>
                                        <span class="d-flex justify-content-between align-items-center gap-2 mt-1">
                                            <span class="wa-mini-meta wa-mini-preview text-truncate">
                                                @if($lastIsMe && ($rawBody !== '' || !empty($lastMsg?->attachment)))
                                                    <i class="bi bi-check2-all me-1" style="color:#53bdeb;font-size:0.82rem;"></i>Tú:
                                                @endif
                                                {{ $previewText }}
                                            </span>
                                            <span class="wa-mini-dot wa-unread-dot d-none" title="No respondido"></span>
                                        </span>
                                    </span>
                                </button>
                                <div class="dropdown wa-mini-menu">
                                    <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                                        <li>
                                            <a class="dropdown-item" href="{{ $chatUrl }}" target="_blank" rel="noopener noreferrer">
                                                <i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item wa-act-pin" data-menu-act="pin" data-id="{{ $chatKey }}">
                                                <i class="bi bi-pin-angle me-2"></i><span>Fijar chat</span>
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item wa-act-unread" data-menu-act="unread" data-id="{{ $chatKey }}">
                                                <i class="bi bi-chat-left-dots me-2"></i><span>Marcar no respondido</span>
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item text-danger" data-menu-act="hide" data-id="{{ $chatKey }}">
                                                <i class="bi bi-trash3 me-2"></i>Ocultar de la lista
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Estado vacío (sin conversaciones aún) --}}
                    <div id="wa-chats-empty" class="text-center py-5 px-3 {{ $myChats->isNotEmpty() ? 'd-none' : '' }}">
                        <div class="wa-empty-ico mx-auto mb-2">
                            <i class="bi bi-chat-square-text"></i>
                        </div>
                        <div class="fw-semibold fs-7 mb-1" style="color:#111b21;">Aún no tienes chats activos</div>
                        <p class="text-muted fs-8 mb-3">
                            Solo aparecerán aquí las conversaciones en las que hayas hablado. Usa la lupa para buscar en todo.
                        </p>
                        <button type="button" class="wa-mini-cta" id="wa-btn-start-first">
                            <i class="bi bi-person-plus"></i> Nuevo chat
                        </button>
                    </div>
                </div>

                {{-- TAB 2: EQUIPOS --}}
                <div id="wa-tab-workspaces" class="wa-mini-pane d-none">
                    <div class="d-flex flex-column gap-1">
                        @forelse($miniWorkspaces as $ws)
                            @php
                                $areaLabel = $ws->area->nombre ?? 'General';
                                $key = strtolower(($ws->name ?? '') . ' ' . $areaLabel);
                                if (str_contains($key, 'bandeja') || str_contains($key, 'entrada') || str_contains($key, 'inbox')) {
                                    [$ico, $bg, $fg] = ['bi-inbox-fill', '#DCFCE7', '#15803D'];
                                } elseif (str_contains($key, 'privad') || str_contains($key, 'direct') || str_contains($key, 'dm')) {
                                    [$ico, $bg, $fg] = ['bi-chat-left-quote-fill', '#E0E7FF', '#4338CA'];
                                } elseif (str_contains($key, 'program') || str_contains($key, 'dev')) {
                                    [$ico, $bg, $fg] = ['bi-code-slash', '#E0F2FE', '#0369A1'];
                                } elseif (str_contains($key, 'soporte') || str_contains($key, 'mesa')) {
                                    [$ico, $bg, $fg] = ['bi-headset', '#DCFCE7', '#15803D'];
                                } elseif (str_contains($key, 'invent') || str_contains($key, 'stock')) {
                                    [$ico, $bg, $fg] = ['bi-box-seam', '#FEF3C7', '#B45309'];
                                } else {
                                    [$ico, $bg, $fg] = ['bi-chat-dots-fill', '#E7F8EF', '#1DAA61'];
                                }
                                $wsUrl = route('interactions.chat.index', ['workspace_id' => $ws->id]);
                            @endphp
                            <div class="wa-mini-row wa-ws-row-item"
                                 data-ws-id="{{ $ws->id }}"
                                 data-ws-name="{{ $ws->name }}"
                                 data-ws-area="{{ $areaLabel }}"
                                 data-ws-url="{{ $wsUrl }}"
                                 data-count="{{ $ws->conversations_count ?? 0 }}"
                                 data-ico="{{ $ico }}"
                                 data-bg="{{ $bg }}"
                                 data-fg="{{ $fg }}"
                                 data-search="{{ strtolower($ws->name . ' ' . $areaLabel) }}">
                                <button type="button"
                                        class="wa-mini-row-main wa-open-workspace"
                                        data-ws-url="{{ $wsUrl }}"
                                        data-ws-id="{{ $ws->id }}"
                                        data-ws-name="{{ $ws->name }}"
                                        data-ws-area="{{ $areaLabel }}">
                                    <span class="wa-mini-avatar" style="background:{{ $bg }};color:{{ $fg }};">
                                        <i class="bi {{ $ico }}"></i>
                                    </span>
                                    <span class="min-w-0 flex-grow-1 text-start">
                                        <span class="wa-mini-title d-block text-truncate">{{ $ws->name }}</span>
                                        <span class="wa-mini-meta d-block text-truncate">{{ $areaLabel }}</span>
                                    </span>
                                    @if(($ws->conversations_count ?? 0) > 0)
                                        <span class="wa-mini-badge">{{ $ws->conversations_count }}</span>
                                    @endif
                                </button>
                                <div class="dropdown wa-mini-menu">
                                    <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                                        <li>
                                            <a class="dropdown-item" href="{{ $wsUrl }}" target="_blank" rel="noopener noreferrer">
                                                <i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted fs-8">Sin equipos disponibles.</div>
                        @endforelse
                    </div>
                </div>

                {{-- TAB 3: NUEVO CHAT (carga bajo demanda solo al entrar aquí o usar la lupa) --}}
                <div id="wa-tab-new" class="wa-mini-pane d-none">
                    <div class="px-1 mb-2">
                        <span class="wa-mini-hint">Elige una persona para iniciar conversación</span>
                    </div>
                    <div id="wa-direct-list" class="d-flex flex-column gap-1"></div>
                    <div id="wa-direct-status" class="text-center py-4 d-none">
                        <p class="text-muted fs-8 mb-2"></p>
                        <button type="button" id="wa-direct-retry" class="wa-mini-retry d-none">Reintentar</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- =====================================================
             NIVEL 2: CANALES DE UN EQUIPO (sin recargar ni iframe)
             ===================================================== --}}
        <div id="wa-mini-ws-view" class="d-none flex-column h-100">
            <div class="wa-mini-chat-bar">
                <button type="button" id="wa-ws-back" class="wa-mini-icon-btn" aria-label="Volver a equipos">
                    <i class="bi bi-arrow-left"></i>
                </button>
                <div class="min-w-0 flex-grow-1">
                    <div id="wa-ws-title" class="wa-mini-title text-truncate">Equipo</div>
                    <div id="wa-ws-sub" class="wa-mini-meta text-truncate">Canales</div>
                </div>
                <div class="dropdown">
                    <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                        <li>
                            <a id="wa-ws-tab-link" class="dropdown-item" href="{{ $fullChatUrl }}" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-box-arrow-up-right me-2"></i>Abrir equipo en nueva pestaña
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="flex-grow-1 overflow-auto scroll-clean wa-mini-scroll">
                <div id="wa-ws-channels-list" class="d-flex flex-column gap-1"></div>
                <div id="wa-ws-channels-status" class="text-center py-4 text-muted fs-8 d-none"></div>
            </div>
        </div>

        {{-- =====================================================
             NIVEL 3: MINI CHAT NATIVO (mensajes + envío AJAX)
             ===================================================== --}}
        <div id="wa-mini-chat-view" class="d-none flex-column h-100 wa-mini-chat-shell">
            <div class="wa-mini-chat-bar">
                <button type="button" id="wa-mini-back" class="wa-mini-icon-btn" aria-label="Volver">
                    <i class="bi bi-arrow-left"></i>
                </button>
                <span id="wa-mini-chat-avatar" class="wa-mini-avatar wa-mini-avatar-sm">C</span>
                <div class="min-w-0 flex-grow-1">
                    <div id="wa-mini-chat-title" class="wa-mini-title text-truncate">Chat</div>
                    <div id="wa-mini-chat-sub" class="wa-mini-meta text-truncate">En línea</div>
                </div>
                <button type="button" id="wa-mini-refresh" class="wa-mini-icon-btn" title="Actualizar mensajes" aria-label="Actualizar mensajes">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
                <div class="dropdown">
                    <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                        <li>
                            <a id="wa-mini-chat-tab-link" class="dropdown-item" href="{{ $fullChatUrl }}" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña
                            </a>
                        </li>
                        <li>
                            <button type="button" id="wa-mini-chat-pin" class="dropdown-item">
                                <i class="bi bi-pin-angle me-2"></i><span>Fijar chat</span>
                            </button>
                        </li>
                        <li>
                            <button type="button" id="wa-mini-chat-unread" class="dropdown-item">
                                <i class="bi bi-chat-left-dots me-2"></i><span>Marcar no respondido</span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="wa-mini-messages" class="flex-grow-1 overflow-auto scroll-clean wa-mini-messages-pane"></div>

            <form id="wa-mini-send-form" class="wa-mini-composer" autocomplete="off">
                <input type="text"
                       id="wa-mini-input"
                       class="wa-mini-composer-input"
                       placeholder="Escribe un mensaje..."
                       maxlength="4000"
                       autocomplete="off">
                <button type="submit" id="wa-mini-send-btn" class="wa-mini-send-btn" aria-label="Enviar">
                    <i class="bi bi-send-fill"></i>
                </button>
            </form>
        </div>

        {{-- AVISO SUTIL DE ESTADO --}}
        <div id="wa-mini-toast" class="wa-mini-toast d-none" role="status"></div>
    </div>

    <template id="wa-direct-tpl">
        <div class="wa-mini-row">
            <button type="button" class="wa-mini-row-main wa-open-direct">
                <span class="wa-mini-avatar"></span>
                <span class="min-w-0 flex-grow-1 text-start">
                    <span class="wa-mini-title d-block text-truncate"></span>
                    <span class="wa-mini-meta d-block text-truncate">Iniciar chat directo</span>
                </span>
            </button>
            <div class="dropdown wa-mini-menu">
                <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                    <i class="bi bi-three-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                    <li>
                        <button type="button" class="dropdown-item wa-dm-new-tab">
                            <i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </template>
</div>

@once
<style>
    .wa-mini-offcanvas { width: 100%; max-width: 400px; background: #ffffff; color: #111b21; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
    .wa-mini-header { height: 56px; padding: 0 12px; border-bottom: 1px solid #e9edef; display: flex; align-items: center; justify-content: space-between; background: #ffffff; }
    .wa-mini-brand { width: 34px; height: 34px; border-radius: 50%; background: #e7f8ef; color: #1daa61; display: inline-flex; align-items: center; justify-content: center; font-size: 1.05rem; flex-shrink: 0; }
    .wa-mini-sub { font-size: 0.7rem; color: #667781; }
    .wa-mini-icon-btn { width: 32px; height: 32px; border-radius: 50%; border: none; background: transparent; color: #54656f; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; transition: background-color 0.14s ease; }
    .wa-mini-icon-btn:hover { background: #f0f2f5; color: #111b21; }

    .wa-mini-top { padding: 10px 12px 8px; border-bottom: 1px solid #e9edef; background: #ffffff; flex-shrink: 0; }
    .wa-mini-search { display: flex; align-items: center; gap: 6px; height: 36px; background: #f0f2f5; border-radius: 999px; padding: 0 10px 0 8px; color: #54656f; border: 1px solid transparent; transition: border-color 0.15s ease, background-color 0.15s ease; }
    .wa-mini-search:focus-within { background: #ffffff; border-color: #1daa61; box-shadow: 0 0 0 2px rgba(29, 170, 97, 0.1); }
    .wa-mini-search-ico { border: none; background: transparent; color: #54656f; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; padding: 0; }
    .wa-mini-search-ico:hover { color: #1daa61; }
    .wa-mini-search input { border: none !important; background: transparent !important; outline: none !important; box-shadow: none !important; width: 100%; font-size: 0.84rem; color: #111b21; }
    .wa-mini-clear { border: none; background: transparent; color: #8696a0; padding: 0; cursor: pointer; display: inline-flex; align-items: center; }
    .wa-mini-clear:hover { color: #54656f; }

    .wa-mini-tabs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px; margin-top: 8px; }
    .wa-mini-tab { border: none; background: #f0f2f5; color: #54656f; border-radius: 8px; padding: 5px 6px; font-size: 0.74rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 4px; }
    .wa-mini-tab.is-active { background: #d9fdd3; color: #15803d; }
    .wa-mini-tab-badge { background: #1daa61; color: #ffffff; font-size: 0.64rem; font-weight: 700; min-width: 17px; height: 17px; padding: 0 5px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; line-height: 1; }

    /* Grupos de búsqueda global */
    .wa-sr-group { margin-bottom: 10px; }
    .wa-sr-title { font-size: 0.69rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #15803d; padding: 4px 6px; }
    .wa-sr-status { font-size: 0.75rem; color: #667781; padding: 6px 8px; }
    .wa-mini-tag-muted { font-size: 0.63rem; font-weight: 600; padding: 1px 6px; border-radius: 999px; background: #f0f2f5; color: #667781; flex-shrink: 0; }
    .wa-mini-tag-soft { font-size: 0.63rem; font-weight: 600; padding: 1px 6px; border-radius: 999px; background: #e7f8ef; color: #15803d; flex-shrink: 0; }

    .wa-mini-scroll { padding: 8px 10px calc(12px + env(safe-area-inset-bottom)); }
    .wa-mini-row { display: flex; align-items: center; gap: 4px; padding: 4px 6px 4px 8px; border-radius: 10px; border: 1px solid transparent; background: #ffffff; }
    .wa-mini-row:hover { background: #f5f6f6; border-color: #e9edef; }
    .wa-mini-row.is-pinned { background: #f7faf8; }
    .wa-mini-row.is-unanswered .wa-mini-preview { color: #111b21; font-weight: 600; }
    .wa-mini-row.is-unanswered .wa-mini-time { color: #1daa61; font-weight: 700; }
    .wa-mini-row-main { flex: 1 1 auto; min-width: 0; display: flex; align-items: center; gap: 10px; padding: 4px 0; border: none; background: transparent; color: inherit; cursor: pointer; }

    .wa-mini-avatar { width: 38px; height: 38px; border-radius: 50%; background: #e7f8ef; color: #15803d; font-weight: 700; font-size: 0.88rem; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .wa-mini-avatar-sm { width: 32px; height: 32px; font-size: 0.8rem; }
    .wa-mini-title { font-size: 0.86rem; font-weight: 600; color: #111b21; line-height: 1.2; }
    .wa-mini-time { font-size: 0.68rem; color: #667781; }
    .wa-mini-meta { font-size: 0.72rem; color: #667781; }
    .wa-pin-ico { color: #1daa61; font-size: 0.72rem; flex-shrink: 0; }
    .wa-mini-badge { background: #1daa61; color: #ffffff; font-size: 0.68rem; font-weight: 700; padding: 1px 6px; border-radius: 999px; flex-shrink: 0; }
    .wa-mini-dot { width: 8px; height: 8px; border-radius: 50%; background: #1daa61; flex-shrink: 0; }

    .wa-empty-ico { width: 52px; height: 52px; border-radius: 50%; background: #e7f8ef; color: #1daa61; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
    .wa-mini-cta { border: none; background: #1daa61; color: #ffffff; border-radius: 999px; padding: 7px 16px; font-size: 0.82rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
    .wa-mini-cta:hover { background: #178f52; }

    .wa-mini-dots { width: 30px; height: 30px; border-radius: 50%; border: none; background: transparent; color: #54656f; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; }
    .wa-mini-dots:hover { background: #e9edef; color: #111b21; }
    .wa-mini-dropdown { font-size: 0.82rem; border-radius: 10px; border: 1px solid #e9edef; box-shadow: 0 8px 24px rgba(11, 20, 26, 0.12); }
    .wa-mini-hint { font-size: 0.72rem; color: #667781; }
    .wa-mini-link, .wa-mini-retry { border: none; background: #f0f2f5; color: #15803d; font-size: 0.72rem; font-weight: 600; border-radius: 999px; padding: 4px 11px; cursor: pointer; }
    .wa-mini-link:hover, .wa-mini-retry:hover { background: #d9fdd3; }

    /* MINI CHAT NATIVO */
    .wa-mini-chat-shell {
        background-color: #efeae2;
        background-image: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%238c857b' stroke-width='1' stroke-opacity='0.11'%3E%3Crect x='12' y='12' width='14' height='11' rx='3'/%3E%3Ccircle cx='68' cy='20' r='5'/%3E%3Cpath d='M18 68l6-6 6 6-6 6z'/%3E%3Crect x='64' y='62' width='12' height='14' rx='2'/%3E%3C/g%3E%3C/svg%3E");
    }
    .wa-mini-chat-bar { height: 52px; padding: 0 8px; background: #ffffff; border-bottom: 1px solid #e9edef; display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
    .wa-mini-messages-pane { padding: 12px 12px 10px; display: flex; flex-direction: column; gap: 6px; min-height: 0; }

    .wa-mini-bubble {
        max-width: 84%;
        align-self: flex-start;
        background: #ffffff;
        color: #111b21;
        padding: 7px 10px 6px;
        border-radius: 10px 10px 10px 3px;
        box-shadow: 0 1px 1.5px rgba(11, 20, 26, 0.1);
        font-size: 0.84rem;
        line-height: 1.38;
        word-break: break-word;
    }
    .wa-mini-bubble.is-mine {
        align-self: flex-end;
        background: #d9fdd3;
        border-radius: 10px 10px 3px 10px;
    }
    .wa-mini-bubble-sender {
        display: block;
        font-size: 0.7rem;
        font-weight: 700;
        color: #15803d;
        margin-bottom: 2px;
    }
    .wa-mini-bubble-text { white-space: pre-wrap; }
    .wa-mini-bubble-file {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 4px;
        padding: 4px 8px;
        border-radius: 6px;
        background: rgba(17, 27, 33, 0.06);
        color: #111b21;
        font-size: 0.74rem;
        text-decoration: none;
        max-width: 100%;
    }
    .wa-mini-bubble-time {
        display: block;
        text-align: right;
        font-size: 0.65rem;
        color: #667781;
        margin-top: 2px;
        line-height: 1;
    }

    .wa-mini-composer {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 10px calc(8px + env(safe-area-inset-bottom));
        background: #f0f2f5;
        border-top: 1px solid #e9edef;
        flex-shrink: 0;
    }
    .wa-mini-composer-input {
        flex: 1 1 auto;
        min-width: 0;
        border: 1px solid transparent;
        background: #ffffff;
        border-radius: 999px;
        padding: 8px 14px;
        font-size: 0.85rem;
        color: #111b21;
        outline: none;
    }
    .wa-mini-composer-input:focus { border-color: #1daa61; }
    .wa-mini-send-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: none;
        background: #1daa61;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        cursor: pointer;
        transition: background-color 0.14s ease;
    }
    .wa-mini-send-btn:hover { background: #178f52; }
    .wa-mini-send-btn:disabled { opacity: 0.55; cursor: not-allowed; }

    .wa-mini-toast {
        position: absolute;
        left: 50%;
        bottom: 62px;
        transform: translateX(-50%);
        background: #111b21;
        color: #ffffff;
        font-size: 0.75rem;
        padding: 6px 12px;
        border-radius: 999px;
        box-shadow: 0 4px 12px rgba(11, 20, 26, 0.22);
        z-index: 2050;
        white-space: nowrap;
    }

    @media (max-width: 575.98px) {
        .wa-mini-offcanvas { max-width: 100% !important; }
        .wa-mini-search input,
        .wa-mini-composer-input { font-size: 16px !important; }
    }
</style>
@endonce

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    const panel = document.getElementById('offcanvasMessenger');
    if (!panel) return;

    const userId = panel.dataset.userId || 'anon';
    const usersUrl = panel.dataset.usersUrl;
    const startUrl = panel.dataset.startUrl;
    const chatBaseUrl = panel.dataset.chatBaseUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";

    const cacheKey = `wa_mini_users_cache_${userId}`;
    const stateKey = `wa_mini_chat_state_${userId}`;
    const TTL_USERS = 60000;
    const TTL_WS = 10000;
    const MAX_PEOPLE_SEARCH = 25;

    // Vistas
    const listView = document.getElementById('wa-mini-list-view');
    const wsView = document.getElementById('wa-mini-ws-view');
    const chatView = document.getElementById('wa-mini-chat-view');

    // Nivel 1
    const searchTrigger = document.getElementById('wa-mini-search-trigger');
    const searchInput = document.getElementById('wa-mini-search');
    const clearBtn = document.getElementById('wa-mini-clear');
    const tabs = panel.querySelectorAll('.wa-mini-tab');
    const tabChatsBadge = document.getElementById('wa-tab-chats-badge');
    const panes = {
        chats: document.getElementById('wa-tab-chats'),
        workspaces: document.getElementById('wa-tab-workspaces'),
        new: document.getElementById('wa-tab-new')
    };

    // Contenedores búsqueda global
    const searchResultsWrap = document.getElementById('wa-search-results');
    const srTotal = document.getElementById('wa-sr-total');
    const srChatsGroup = document.getElementById('wa-sr-chats-group');
    const srChats = document.getElementById('wa-sr-chats');
    const srWorkspacesGroup = document.getElementById('wa-sr-workspaces-group');
    const srWorkspaces = document.getElementById('wa-sr-workspaces');
    const srChannelsGroup = document.getElementById('wa-sr-channels-group');
    const srChannels = document.getElementById('wa-sr-channels');
    const srPeopleGroup = document.getElementById('wa-sr-people-group');
    const srPeopleStatus = document.getElementById('wa-sr-people-status');
    const srPeople = document.getElementById('wa-sr-people');
    const srPeopleMore = document.getElementById('wa-sr-people-more');
    const srEmpty = document.getElementById('wa-sr-empty');

    const chatsList = document.getElementById('wa-chats-list');
    const chatsEmpty = document.getElementById('wa-chats-empty');
    const chatsReset = document.getElementById('wa-chats-reset');
    const btnStartFirst = document.getElementById('wa-btn-start-first');

    const directList = document.getElementById('wa-direct-list');
    const directTpl = document.getElementById('wa-direct-tpl');
    const directStatus = document.getElementById('wa-direct-status');
    const directRetry = document.getElementById('wa-direct-retry');

    // Nivel 2
    const wsBackBtn = document.getElementById('wa-ws-back');
    const wsTitleEl = document.getElementById('wa-ws-title');
    const wsSubEl = document.getElementById('wa-ws-sub');
    const wsTabLink = document.getElementById('wa-ws-tab-link');
    const wsChannelsList = document.getElementById('wa-ws-channels-list');
    const wsChannelsStatus = document.getElementById('wa-ws-channels-status');

    // Nivel 3
    const backBtn = document.getElementById('wa-mini-back');
    const refreshBtn = document.getElementById('wa-mini-refresh');
    const chatAvatar = document.getElementById('wa-mini-chat-avatar');
    const chatTitle = document.getElementById('wa-mini-chat-title');
    const chatSub = document.getElementById('wa-mini-chat-sub');
    const chatTabLink = document.getElementById('wa-mini-chat-tab-link');
    const chatPinBtn = document.getElementById('wa-mini-chat-pin');
    const chatUnreadBtn = document.getElementById('wa-mini-chat-unread');
    const messagesBox = document.getElementById('wa-mini-messages');
    const sendForm = document.getElementById('wa-mini-send-form');
    const msgInput = document.getElementById('wa-mini-input');
    const sendBtn = document.getElementById('wa-mini-send-btn');
    const toastEl = document.getElementById('wa-mini-toast');

    let activeTab = 'chats';
    let returnView = 'list';
    let usersMemory = null;
    let usersLoading = false;
    let usersError = false;
    let searchFetchTimer = null;
    let wsCache = new Map();
    let activeAbort = null;
    let pollTimer = null;
    let toastTimer = null;
    let activeChat = null;

    const palette = [
        ['#e7f8ef', '#15803d'], ['#e0f2fe', '#0369a1'],
        ['#f3e8ff', '#6d28d9'], ['#fef3c7', '#b45309'], ['#e0e7ff', '#4338ca']
    ];

    // Normaliza texto sin tildes para búsqueda natural en español
    const norm = (str) => String(str ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();

    const esc = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const extractChatKey = (url, fallbackKey) => {
        try {
            const u = new URL(url, window.location.origin);
            const cid = u.searchParams.get('chat_id');
            if (cid) return `chat_${cid}`;
        } catch (_) {}
        return fallbackKey;
    };

    const showToast = (msg) => {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.remove('d-none');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.add('d-none'), 2200);
    };

    const showView = (name) => {
        listView.classList.toggle('d-none', name !== 'list');
        listView.classList.toggle('d-flex', name === 'list');
        wsView.classList.toggle('d-none', name !== 'ws');
        wsView.classList.toggle('d-flex', name === 'ws');
        chatView.classList.toggle('d-none', name !== 'chat');
        chatView.classList.toggle('d-flex', name === 'chat');
        if (name !== 'chat') stopPolling();
    };

    const readState = () => {
        try {
            const parsed = JSON.parse(localStorage.getItem(stateKey)) || {};
            return {
                pinned: Array.isArray(parsed.pinned) ? parsed.pinned : [],
                unanswered: parsed.unanswered && typeof parsed.unanswered === 'object' ? parsed.unanswered : {},
                deleted: Array.isArray(parsed.deleted) ? parsed.deleted : []
            };
        } catch (_) {
            return { pinned: [], unanswered: {}, deleted: [] };
        }
    };
    const writeState = (s) => { try { localStorage.setItem(stateKey, JSON.stringify(s)); } catch (_) {} };

    const getUsersFromCache = () => {
        if (usersMemory) return usersMemory;
        try {
            const raw = JSON.parse(sessionStorage.getItem(cacheKey));
            if (raw && (Date.now() - raw.at) < TTL_USERS && Array.isArray(raw.data)) {
                usersMemory = raw.data;
                return usersMemory;
            }
        } catch (_) {}
        return null;
    };

    const isChatPinned = (id, s = readState()) => s.pinned.includes(id);
    const isChatUnanswered = (id, defaultVal = false, s = readState()) =>
        Object.prototype.hasOwnProperty.call(s.unanswered, id)
            ? Boolean(s.unanswered[id])
            : Boolean(defaultVal);

    // =========================================================
    // SINCRONIZACIÓN DE MIS CHATS (fijados, no respondidos, orden, ocultos)
    // =========================================================
    const syncChatsView = () => {
        if (!chatsList) return;
        const s = readState();
        const rows = Array.from(chatsList.querySelectorAll('.wa-chat-row-item'));
        let unreadCount = 0;

        rows.sort((a, b) => {
            const ap = s.pinned.includes(a.dataset.id) ? 0 : 1;
            const bp = s.pinned.includes(b.dataset.id) ? 0 : 1;
            if (ap !== bp) return ap - bp;
            return Number(b.dataset.ts || 0) - Number(a.dataset.ts || 0);
        });

        rows.forEach(row => {
            chatsList.appendChild(row);
            const id = row.dataset.id;
            const pinned = isChatPinned(id, s);
            const hidden = s.deleted.includes(id);
            const unanswered = isChatUnanswered(id, row.dataset.defaultUnanswered === '1', s);

            row.classList.toggle('is-pinned', pinned);
            row.classList.toggle('is-unanswered', unanswered);
            row.classList.toggle('d-none', hidden);
            row.dataset.hidden = hidden ? '1' : '0';

            const pinIco = row.querySelector('.wa-pin-ico');
            if (pinIco) pinIco.classList.toggle('d-none', !pinned);

            const dot = row.querySelector('.wa-unread-dot');
            if (dot) dot.classList.toggle('d-none', !unanswered);

            const pinLabel = row.querySelector('.wa-act-pin span');
            if (pinLabel) pinLabel.textContent = pinned ? 'Desfijar chat' : 'Fijar chat';

            const unreadLabel = row.querySelector('.wa-act-unread span');
            if (unreadLabel) unreadLabel.textContent = unanswered ? 'Marcar respondido' : 'Marcar no respondido';

            if (!hidden && unanswered) unreadCount++;
        });

        if (tabChatsBadge) {
            tabChatsBadge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
            tabChatsBadge.classList.toggle('d-none', unreadCount === 0);
        }

        if (chatsReset) {
            chatsReset.classList.toggle('d-none', s.deleted.length === 0);
        }

        const visibleChats = rows.filter(r => r.dataset.hidden !== '1').length;
        chatsEmpty?.classList.toggle('d-none', visibleChats > 0);
        syncActiveChatMenuLabels();
    };

    const syncActiveChatMenuLabels = () => {
        if (!activeChat) return;
        const s = readState();
        const row = chatsList?.querySelector(`.wa-chat-row-item[data-id="${CSS.escape(activeChat.id)}"]`);
        const pinned = isChatPinned(activeChat.id, s);
        const unanswered = isChatUnanswered(activeChat.id, row?.dataset.defaultUnanswered === '1', s);
        const pinSpan = chatPinBtn?.querySelector('span');
        const unreadSpan = chatUnreadBtn?.querySelector('span');
        if (pinSpan) pinSpan.textContent = pinned ? 'Desfijar chat' : 'Fijar chat';
        if (unreadSpan) unreadSpan.textContent = unanswered ? 'Marcar respondido' : 'Marcar no respondido';
    };

    const ensureChatRowInList = ({ id, name, url, sub, preview, timeLabel, isMine }) => {
        if (!chatsList) return;
        const s = readState();
        s.deleted = s.deleted.filter(x => x !== id);
        if (isMine) s.unanswered[id] = false;
        writeState(s);

        let row = Array.from(chatsList.querySelectorAll('.wa-chat-row-item'))
            .find(r => r.dataset.id === id);

        const ts = Date.now();
        const previewHtml = isMine
            ? `<i class="bi bi-check2-all me-1" style="color:#53bdeb;font-size:0.82rem;"></i>Tú: ${esc(preview)}`
            : esc(preview || sub || '');

        if (!row) {
            const [bg, fg] = palette[Math.floor(Math.random() * palette.length)];
            const avatarChar = (name || 'C').trim().charAt(0).toUpperCase() || 'C';
            const isPrivate = (sub || '').toLowerCase().includes('directo');

            row = document.createElement('div');
            row.className = 'wa-mini-row wa-chat-row-item';
            row.dataset.id = id;
            row.dataset.name = name || 'Chat';
            row.dataset.sub = sub || 'Chat';
            row.dataset.url = url;
            row.dataset.isPrivate = isPrivate ? '1' : '0';
            row.dataset.avatarChar = avatarChar;
            row.dataset.avatarIcon = '0';
            row.dataset.bg = bg;
            row.dataset.fg = fg;
            row.dataset.preview = preview || sub || '';
            row.dataset.time = timeLabel || '';
            row.dataset.lastIsMe = isMine ? '1' : '0';
            row.dataset.defaultUnanswered = '0';
            row.innerHTML = `
                <button type="button" class="wa-mini-row-main wa-open-chat"
                        data-id="${esc(id)}" data-name="${esc(name)}" data-sub="${esc(sub || 'Chat')}" data-url="${esc(url)}">
                    <span class="wa-mini-avatar" style="background:${bg};color:${fg};">${esc(avatarChar)}</span>
                    <span class="min-w-0 flex-grow-1 text-start">
                        <span class="d-flex justify-content-between align-items-baseline gap-2">
                            <span class="wa-mini-title text-truncate d-inline-flex align-items-center gap-1">
                                <i class="bi bi-pin-angle-fill wa-pin-ico d-none"></i>
                                <span class="text-truncate">${esc(name)}</span>
                            </span>
                            <span class="wa-mini-time flex-shrink-0">${esc(timeLabel || '')}</span>
                        </span>
                        <span class="d-flex justify-content-between align-items-center gap-2 mt-1">
                            <span class="wa-mini-meta wa-mini-preview text-truncate">${previewHtml}</span>
                            <span class="wa-mini-dot wa-unread-dot d-none" title="No respondido"></span>
                        </span>
                    </span>
                </button>
                <div class="dropdown wa-mini-menu">
                    <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                        <li><a class="dropdown-item" href="${esc(url)}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña</a></li>
                        <li><button type="button" class="dropdown-item wa-act-pin" data-menu-act="pin" data-id="${esc(id)}"><i class="bi bi-pin-angle me-2"></i><span>Fijar chat</span></button></li>
                        <li><button type="button" class="dropdown-item wa-act-unread" data-menu-act="unread" data-id="${esc(id)}"><i class="bi bi-chat-left-dots me-2"></i><span>Marcar no respondido</span></button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-menu-act="hide" data-id="${esc(id)}"><i class="bi bi-trash3 me-2"></i>Ocultar de la lista</button></li>
                    </ul>
                </div>
            `;
            chatsList.prepend(row);
        } else {
            row.dataset.preview = preview || row.dataset.preview || '';
            row.dataset.time = timeLabel || row.dataset.time || '';
            row.dataset.url = url || row.dataset.url;
            row.dataset.lastIsMe = isMine ? '1' : row.dataset.lastIsMe;

            const pEl = row.querySelector('.wa-mini-preview');
            if (pEl && preview) pEl.innerHTML = previewHtml;
            const tEl = row.querySelector('.wa-mini-time');
            if (tEl && timeLabel) tEl.textContent = timeLabel;
            const mainBtn = row.querySelector('.wa-open-chat');
            if (mainBtn && url) mainBtn.dataset.url = url;
        }

        row.dataset.ts = String(ts);
        row.dataset.search = `${name || ''} ${sub || ''} ${preview || ''}`.toLowerCase();
        syncChatsView();
    };

    // =========================================================
    // BÚSQUEDA GLOBAL UNIFICADA (chats + equipos + canales en caché + personas)
    // =========================================================
    const renderGlobalSearch = () => {
        const rawQ = (searchInput?.value || '').trim();
        const q = norm(rawQ);
        clearBtn?.classList.toggle('d-none', !rawQ);

        if (!q) {
            searchResultsWrap?.classList.add('d-none');
            Object.entries(panes).forEach(([k, el]) => el?.classList.toggle('d-none', k !== activeTab));
            return;
        }

        // Ocultar tabs y mostrar resultados globales
        Object.values(panes).forEach(el => el?.classList.add('d-none'));
        searchResultsWrap?.classList.remove('d-none');

        const s = readState();
        const existingDmNames = new Set();
        let totalFound = 0;

        // 1. Mis chats (incluye ocultos marcados claramente para poder encontrarlos/restaurarlos)
        const chatRows = Array.from(chatsList?.querySelectorAll('.wa-chat-row-item') || []);
        const matchedChats = chatRows.filter(r => norm(r.dataset.search || '').includes(q));
        const chatFrag = document.createDocumentFragment();

        matchedChats.forEach(r => {
            const id = r.dataset.id;
            const name = r.dataset.name || 'Chat';
            const sub = r.dataset.sub || 'Chat';
            const url = r.dataset.url || chatBaseUrl;
            const bg = r.dataset.bg || '#e7f8ef';
            const fg = r.dataset.fg || '#15803d';
            const avatarIsIcon = r.dataset.avatarIcon === '1';
            const avatarChar = r.dataset.avatarChar || 'C';
            const preview = r.dataset.preview || sub;
            const time = r.dataset.time || '';
            const lastIsMe = r.dataset.lastIsMe === '1';
            const pinned = isChatPinned(id, s);
            const hidden = s.deleted.includes(id);
            const unanswered = isChatUnanswered(id, r.dataset.defaultUnanswered === '1', s);

            if (r.dataset.isPrivate === '1') {
                existingDmNames.add(norm(name));
            }

            const wrap = document.createElement('div');
            wrap.className = 'wa-mini-row'
                + (pinned ? ' is-pinned' : '')
                + (unanswered ? ' is-unanswered' : '');

            const avatarHtml = avatarIsIcon ? `<i class="bi ${esc(avatarChar)}"></i>` : esc(avatarChar);
            const previewHtml = lastIsMe
                ? `<i class="bi bi-check2-all me-1" style="color:#53bdeb;font-size:0.82rem;"></i>Tú: ${esc(preview)}`
                : esc(preview);

            wrap.innerHTML = `
                <button type="button" class="wa-mini-row-main wa-open-chat"
                        data-id="${esc(id)}" data-name="${esc(name)}" data-sub="${esc(sub)}" data-url="${esc(url)}">
                    <span class="wa-mini-avatar" style="background:${esc(bg)};color:${esc(fg)};">${avatarHtml}</span>
                    <span class="min-w-0 flex-grow-1 text-start">
                        <span class="d-flex justify-content-between align-items-baseline gap-2">
                            <span class="wa-mini-title text-truncate d-inline-flex align-items-center gap-1">
                                ${pinned ? '<i class="bi bi-pin-angle-fill wa-pin-ico"></i>' : ''}
                                <span class="text-truncate">${esc(name)}</span>
                            </span>
                            <span class="wa-mini-time flex-shrink-0">${hidden ? '<span class="wa-mini-tag-muted">Oculto</span>' : esc(time)}</span>
                        </span>
                        <span class="d-flex justify-content-between align-items-center gap-2 mt-1">
                            <span class="wa-mini-meta wa-mini-preview text-truncate">${previewHtml}</span>
                            ${!hidden && unanswered ? '<span class="wa-mini-dot" title="No respondido"></span>' : ''}
                        </span>
                    </span>
                </button>
                <div class="dropdown wa-mini-menu">
                    <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                        <li><a class="dropdown-item" href="${esc(url)}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña</a></li>
                        <li><button type="button" class="dropdown-item" data-menu-act="pin" data-id="${esc(id)}"><i class="bi bi-pin-angle me-2"></i>${pinned ? 'Desfijar chat' : 'Fijar chat'}</button></li>
                        <li><button type="button" class="dropdown-item" data-menu-act="unread" data-id="${esc(id)}"><i class="bi bi-chat-left-dots me-2"></i>${unanswered ? 'Marcar respondido' : 'Marcar no respondido'}</button></li>
                        <li><button type="button" class="dropdown-item ${hidden ? '' : 'text-danger'}" data-menu-act="${hidden ? 'restore' : 'hide'}" data-id="${esc(id)}"><i class="bi ${hidden ? 'bi-arrow-counterclockwise' : 'bi-trash3'} me-2"></i>${hidden ? 'Restaurar en chats' : 'Ocultar de la lista'}</button></li>
                    </ul>
                </div>
            `;
            chatFrag.appendChild(wrap);
        });
        srChats.replaceChildren(chatFrag);
        srChatsGroup.classList.toggle('d-none', matchedChats.length === 0);
        totalFound += matchedChats.length;

        // 2. Equipos
        const wsRows = Array.from(panes.workspaces?.querySelectorAll('.wa-ws-row-item') || []);
        const matchedWs = wsRows.filter(r => norm(r.dataset.search || '').includes(q));
        const wsFrag = document.createDocumentFragment();

        matchedWs.forEach(r => {
            const name = r.dataset.wsName || 'Equipo';
            const area = r.dataset.wsArea || 'General';
            const url = r.dataset.wsUrl || chatBaseUrl;
            const count = Number(r.dataset.count || 0);
            const ico = r.dataset.ico || 'bi-chat-dots-fill';
            const bg = r.dataset.bg || '#e7f8ef';
            const fg = r.dataset.fg || '#1daa61';

            const wrap = document.createElement('div');
            wrap.className = 'wa-mini-row';
            wrap.innerHTML = `
                <button type="button" class="wa-mini-row-main wa-open-workspace"
                        data-ws-url="${esc(url)}" data-ws-id="${esc(r.dataset.wsId || '')}" data-ws-name="${esc(name)}" data-ws-area="${esc(area)}">
                    <span class="wa-mini-avatar" style="background:${esc(bg)};color:${esc(fg)};"><i class="bi ${esc(ico)}"></i></span>
                    <span class="min-w-0 flex-grow-1 text-start">
                        <span class="wa-mini-title d-block text-truncate">${esc(name)}</span>
                        <span class="wa-mini-meta d-block text-truncate">${esc(area)}</span>
                    </span>
                    ${count > 0 ? `<span class="wa-mini-badge">${count}</span>` : ''}
                </button>
                <div class="dropdown wa-mini-menu">
                    <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                        <li><a class="dropdown-item" href="${esc(url)}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña</a></li>
                    </ul>
                </div>
            `;
            wsFrag.appendChild(wrap);
        });
        srWorkspaces.replaceChildren(wsFrag);
        srWorkspacesGroup.classList.toggle('d-none', matchedWs.length === 0);
        totalFound += matchedWs.length;

        // 3. Canales de equipos ya cacheados en esta sesión (sin repetir chats que ya están arriba)
        const existingUrls = new Set(matchedChats.map(r => r.dataset.url || ''));
        const matchedChannels = [];
        wsCache.forEach((entry) => {
            (entry.channels || []).forEach(ch => {
                if (existingUrls.has(ch.url)) return;
                const hay = norm(`${ch.title || ''} ${ch.sub || ''} ${entry.wsName || ''}`);
                if (hay.includes(q)) {
                    matchedChannels.push({ ...ch, wsName: entry.wsName || 'Equipo' });
                }
            });
        });

        const chFrag = document.createDocumentFragment();
        matchedChannels.slice(0, 15).forEach((ch, idx) => {
            const [bg, fg] = palette[idx % palette.length];
            const chId = extractChatKey(ch.url, `ch_${idx}`);
            const wrap = document.createElement('div');
            wrap.className = 'wa-mini-row';
            wrap.innerHTML = `
                <button type="button" class="wa-mini-row-main wa-open-channel"
                        data-url="${esc(ch.url)}" data-id="${esc(chId)}" data-name="${esc(ch.title)}" data-ws="${esc(ch.wsName)}">
                    <span class="wa-mini-avatar" style="background:${bg};color:${fg};"><i class="bi bi-chat-square-text"></i></span>
                    <span class="min-w-0 flex-grow-1 text-start">
                        <span class="d-flex justify-content-between align-items-baseline gap-2">
                            <span class="wa-mini-title text-truncate">${esc(ch.title)}</span>
                            <span class="wa-mini-meta flex-shrink-0">${esc(ch.time || '')}</span>
                        </span>
                        <span class="wa-mini-meta d-block text-truncate">${esc(ch.wsName)} · ${esc(ch.sub || 'Sala')}</span>
                    </span>
                </button>
                <div class="dropdown wa-mini-menu">
                    <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                        <li><a class="dropdown-item" href="${esc(ch.url)}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña</a></li>
                    </ul>
                </div>
            `;
            chFrag.appendChild(wrap);
        });
        srChannels.replaceChildren(chFrag);
        srChannelsGroup.classList.toggle('d-none', matchedChannels.length === 0);
        totalFound += matchedChannels.length;

        // 4. Personas (directorio completo bajo demanda con caché)
        const cachedUsers = getUsersFromCache();
        srPeople.replaceChildren();
        srPeopleMore.classList.add('d-none');

        if (!cachedUsers) {
            srPeopleGroup.classList.remove('d-none');
            if (usersError) {
                srPeopleStatus.innerHTML = 'No se pudo cargar el directorio. <button type="button" class="wa-mini-retry ms-1" data-retry-users="1">Reintentar</button>';
                srPeopleStatus.classList.remove('d-none');
            } else {
                srPeopleStatus.textContent = 'Buscando personas...';
                srPeopleStatus.classList.remove('d-none');
                // Cargar directorio con un pequeño debounce solo la primera vez
                if (!usersLoading) {
                    clearTimeout(searchFetchTimer);
                    searchFetchTimer = setTimeout(() => loadUsers(false), 120);
                }
            }
        } else {
            const matchedPeople = cachedUsers.filter(u => norm(u.name || '').includes(q));
            const pFrag = document.createDocumentFragment();
            matchedPeople.slice(0, MAX_PEOPLE_SEARCH).forEach((u, i) => {
                const name = String(u.name || 'Usuario');
                const [bg, fg] = palette[(Number(u.id) || i) % palette.length];
                const hasChat = existingDmNames.has(norm(name));
                const wrap = document.createElement('div');
                wrap.className = 'wa-mini-row';
                wrap.dataset.userId = u.id;
                wrap.dataset.userName = name;
                wrap.innerHTML = `
                    <button type="button" class="wa-mini-row-main wa-open-direct">
                        <span class="wa-mini-avatar" style="background:${bg};color:${fg};">${esc(name.trim().charAt(0).toUpperCase() || 'U')}</span>
                        <span class="min-w-0 flex-grow-1 text-start">
                            <span class="wa-mini-title d-block text-truncate">${esc(name)}</span>
                            <span class="wa-mini-meta d-block text-truncate">${hasChat ? 'Abrir conversación existente' : 'Iniciar chat directo'}</span>
                        </span>
                        ${hasChat ? '<span class="wa-mini-tag-soft">Chat activo</span>' : ''}
                    </button>
                    <div class="dropdown wa-mini-menu">
                        <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                            <li><button type="button" class="dropdown-item wa-dm-new-tab"><i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña</button></li>
                        </ul>
                    </div>
                `;
                pFrag.appendChild(wrap);
            });
            srPeople.replaceChildren(pFrag);
            srPeopleStatus.classList.add('d-none');
            srPeopleGroup.classList.toggle('d-none', matchedPeople.length === 0);

            if (matchedPeople.length > MAX_PEOPLE_SEARCH) {
                srPeopleMore.textContent = `Mostrando ${MAX_PEOPLE_SEARCH} de ${matchedPeople.length}. Escribe más letras para afinar.`;
                srPeopleMore.classList.remove('d-none');
            }
            totalFound += matchedPeople.length;
        }

        if (srTotal) {
            srTotal.textContent = totalFound > 0 ? `${totalFound} resultado${totalFound === 1 ? '' : 's'}` : '';
        }
        srEmpty.classList.toggle('d-none', totalFound > 0 || (!cachedUsers && !usersError));
    };

    // =========================================================
    // POLLING Y PARSER DE HTML DE LARAVEL
    // =========================================================
    const stopPolling = () => {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    };

    const startPolling = () => {
        stopPolling();
        pollTimer = setInterval(() => {
            if (document.visibilityState === 'visible' && activeChat?.url && !chatView.classList.contains('d-none')) {
                fetchAndRenderChat(activeChat.url, { silent: true });
            }
        }, 12000);
    };

    const parseChatDocument = (html, baseUrl) => {
        const doc = new DOMParser().parseFromString(html, 'text/html');

        const textarea = doc.querySelector('textarea[name="body"], input[name="body"]');
        const form = textarea?.closest('form');
        let formAction = null;
        const hiddenFields = [];
        if (form) {
            const rawAction = form.getAttribute('action') || baseUrl;
            try { formAction = new URL(rawAction, window.location.origin).toString(); }
            catch (_) { formAction = rawAction; }
            form.querySelectorAll('input[type="hidden"]').forEach(inp => {
                if (inp.name) hiddenFields.push([inp.name, inp.value]);
            });
        }

        const container = doc.getElementById('chat-messages-scroll-container') || doc.querySelector('.wa-messages-viewport') || doc;
        let nodes = Array.from(container.querySelectorAll('[id^="message-"]'));
        if (!nodes.length) {
            nodes = Array.from(container.querySelectorAll('.wa-bubble'));
        }

        const messages = [];
        nodes.forEach(node => {
            const bubble = node.classList.contains('wa-bubble') ? node : (node.querySelector('.wa-bubble') || node);
            const cls = ((node.className || '') + ' ' + (bubble.className || '')).toLowerCase();
            const styleStr = ((node.getAttribute('style') || '') + ' ' + (bubble.getAttribute('style') || '')).toLowerCase();

            const isMine = node.dataset?.isMe === '1'
                || /\b(is-me|is-mine|is-out|wa-msg-out|wa-bubble-out|justify-content-end|align-items-end|flex-row-reverse|ms-auto)\b/.test(cls)
                || styleStr.includes('#d9fdd3')
                || styleStr.includes('217, 253, 211');

            const senderEl = node.querySelector('.wa-msg-sender, .wa-sender-name, .wa-bubble-sender');
            const sender = senderEl ? senderEl.textContent.trim() : '';

            const timeEl = bubble.querySelector('.wa-msg-time, .wa-msg-meta, time');
            const time = timeEl ? timeEl.textContent.trim().replace(/\s+/g, ' ') : '';

            const files = [];
            bubble.querySelectorAll('a[href]').forEach(a => {
                const href = a.getAttribute('href');
                if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
                    files.push({ href, label: a.textContent.trim() || 'Ver adjunto' });
                }
            });

            const clone = bubble.cloneNode(true);
            clone.querySelectorAll('.wa-msg-meta, .wa-msg-time, .wa-msg-sender, .wa-sender-name, .wa-bubble-sender, .wa-msg-actions, .dropdown, button, form, script, style').forEach(el => el.remove());
            const text = (clone.textContent || '').replace(/\n{3,}/g, '\n\n').trim();

            if (text || files.length) {
                messages.push({ isMine, sender, text, time, files });
            }
        });

        const channels = [];
        doc.querySelectorAll('#chat-list .wa-chat-row, a.wa-chat-row').forEach(a => {
            const href = a.getAttribute('href');
            if (!href) return;
            const title = (a.querySelector('.wa-chat-title')?.textContent || a.textContent || 'Canal').replace(/\s+/g, ' ').trim();
            const sub = (a.querySelector('.wa-chat-subtitle')?.textContent || '').replace(/\s+/g, ' ').trim();
            const time = (a.querySelector('.wa-chat-time')?.textContent || '').trim();
            channels.push({ url: href, title, sub, time });
        });

        return { formAction, hiddenFields, messages, channels };
    };

    const renderMessages = (messages, keepScroll = false) => {
        const wasNearBottom = (messagesBox.scrollHeight - messagesBox.scrollTop - messagesBox.clientHeight) < 80;
        const frag = document.createDocumentFragment();

        if (!messages.length) {
            const empty = document.createElement('div');
            empty.className = 'text-center text-muted fs-8 my-auto px-3';
            empty.textContent = 'Aún no hay mensajes. Escribe abajo para iniciar.';
            frag.appendChild(empty);
        } else {
            messages.forEach(m => {
                const el = document.createElement('div');
                el.className = 'wa-mini-bubble' + (m.isMine ? ' is-mine' : '');

                if (!m.isMine && m.sender) {
                    const s = document.createElement('span');
                    s.className = 'wa-mini-bubble-sender';
                    s.textContent = m.sender;
                    el.appendChild(s);
                }

                if (m.text) {
                    const t = document.createElement('div');
                    t.className = 'wa-mini-bubble-text';
                    t.textContent = m.text;
                    el.appendChild(t);
                }

                (m.files || []).forEach(f => {
                    const a = document.createElement('a');
                    a.className = 'wa-mini-bubble-file';
                    a.href = f.href;
                    a.target = '_blank';
                    a.rel = 'noopener noreferrer';
                    a.innerHTML = `<i class="bi bi-paperclip"></i><span class="text-truncate">${esc(f.label)}</span>`;
                    el.appendChild(a);
                });

                if (m.time) {
                    const tm = document.createElement('span');
                    tm.className = 'wa-mini-bubble-time';
                    tm.textContent = m.time;
                    el.appendChild(tm);
                }

                frag.appendChild(el);
            });
        }

        messagesBox.replaceChildren(frag);
        if (!keepScroll || wasNearBottom) {
            messagesBox.scrollTop = messagesBox.scrollHeight;
        }
    };

    const hydrateChatFromHtml = (html, url, opts = {}) => {
        const parsed = parseChatDocument(html, url);
        if (activeChat) {
            activeChat.formAction = parsed.formAction;
            activeChat.hiddenFields = parsed.hiddenFields;
        }
        renderMessages(parsed.messages, Boolean(opts.silent));
        msgInput.disabled = !parsed.formAction;
        sendBtn.disabled = !parsed.formAction;
        msgInput.placeholder = parsed.formAction
            ? 'Escribe un mensaje...'
            : 'Abre este chat en nueva pestaña para responder';
    };

    const fetchAndRenderChat = (url, opts = {}) => {
        if (!opts.silent) {
            if (activeAbort) activeAbort.abort();
            activeAbort = new AbortController();
            messagesBox.innerHTML = '<div class="text-center text-muted fs-8 my-auto">Cargando mensajes...</div>';
        }
        const signal = opts.silent ? undefined : activeAbort.signal;

        return fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.text(); })
            .then(html => hydrateChatFromHtml(html, url, opts))
            .catch(err => {
                if (err.name === 'AbortError' || opts.silent) return;
                messagesBox.innerHTML = '<div class="text-center text-muted fs-8 my-auto">No se pudieron cargar los mensajes. Usa los 3 puntos para abrir en nueva pestaña.</div>';
            });
    };

    const openMiniChat = ({ id, name, url, sub = 'Chat activo', from = 'list', preloadedHtml = null }) => {
        const canonicalId = extractChatKey(url, id);
        returnView = from;
        activeChat = { id: canonicalId, name, url: url || chatBaseUrl, sub, formAction: null, hiddenFields: [] };

        // Al abrirlo se marca como leído y se restaura si estaba oculto
        const s = readState();
        s.unanswered[canonicalId] = false;
        s.deleted = s.deleted.filter(x => x !== canonicalId);
        writeState(s);
        syncChatsView();

        chatTitle.textContent = name || 'Chat';
        chatSub.textContent = sub;
        chatAvatar.textContent = (name || 'C').trim().charAt(0).toUpperCase();
        chatTabLink.href = activeChat.url;
        syncActiveChatMenuLabels();

        showView('chat');
        if (preloadedHtml) {
            hydrateChatFromHtml(preloadedHtml, activeChat.url, { silent: false });
        } else {
            fetchAndRenderChat(activeChat.url, { silent: false });
        }
        startPolling();
        setTimeout(() => msgInput?.focus(), 80);
    };

    // =========================================================
    // NIVEL 2: CANALES DE UN EQUIPO
    // =========================================================
    const renderWorkspaceChannels = (channels, wsName) => {
        if (!channels.length) {
            wsChannelsList.replaceChildren();
            wsChannelsStatus.textContent = 'No hay salas activas en este equipo.';
            wsChannelsStatus.classList.remove('d-none');
            return;
        }
        wsChannelsStatus.classList.add('d-none');
        const frag = document.createDocumentFragment();
        channels.forEach((ch, idx) => {
            const [bg, fg] = palette[idx % palette.length];
            const chId = extractChatKey(ch.url, `ch_${idx}`);
            const wrap = document.createElement('div');
            wrap.className = 'wa-mini-row';
            wrap.innerHTML = `
                <button type="button" class="wa-mini-row-main wa-open-channel"
                        data-url="${esc(ch.url)}" data-id="${esc(chId)}" data-name="${esc(ch.title)}" data-ws="${esc(wsName)}">
                    <span class="wa-mini-avatar" style="background:${bg};color:${fg};"><i class="bi bi-chat-square-text"></i></span>
                    <span class="min-w-0 flex-grow-1 text-start">
                        <span class="d-flex justify-content-between align-items-baseline gap-2">
                            <span class="wa-mini-title text-truncate">${esc(ch.title)}</span>
                            <span class="wa-mini-meta flex-shrink-0">${esc(ch.time)}</span>
                        </span>
                        <span class="wa-mini-meta d-block text-truncate">${esc(ch.sub || 'Sala de equipo')}</span>
                    </span>
                </button>
                <div class="dropdown wa-mini-menu">
                    <button type="button" class="wa-mini-dots" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opciones">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end wa-mini-dropdown">
                        <li><a class="dropdown-item" href="${esc(ch.url)}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-2"></i>Abrir en nueva pestaña</a></li>
                    </ul>
                </div>
            `;
            frag.appendChild(wrap);
        });
        wsChannelsList.replaceChildren(frag);
    };

    const openWorkspaceChannels = (wsName, wsArea, wsUrl) => {
        wsTitleEl.textContent = wsName;
        wsSubEl.textContent = wsArea || 'Canales del equipo';
        wsTabLink.href = wsUrl;
        showView('ws');

        const cached = wsCache.get(wsUrl);
        if (cached && (Date.now() - cached.at) < TTL_WS) {
            renderWorkspaceChannels(cached.channels, wsName);
            return;
        }

        wsChannelsList.replaceChildren();
        wsChannelsStatus.textContent = 'Cargando canales...';
        wsChannelsStatus.classList.remove('d-none');

        if (activeAbort) activeAbort.abort();
        activeAbort = new AbortController();

        fetch(wsUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: activeAbort.signal })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.text(); })
            .then(html => {
                const { channels } = parseChatDocument(html, wsUrl);
                wsCache.set(wsUrl, { at: Date.now(), wsName, channels });
                renderWorkspaceChannels(channels, wsName);
            })
            .catch(err => {
                if (err.name === 'AbortError') return;
                wsChannelsStatus.textContent = 'No se pudieron cargar los canales.';
            });
    };

    // =========================================================
    // NUEVO CHAT DIRECTO
    // =========================================================
    const startPrivateChat = (targetId, name, openInNewTab = false) => {
        if (activeAbort) activeAbort.abort();
        activeAbort = new AbortController();
        showToast(openInNewTab ? 'Abriendo pestaña...' : 'Abriendo chat...');

        fetch(startUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'text/html, application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ target_user_id: targetId }),
            signal: activeAbort.signal
        })
        .then(async r => {
            if (!r.ok) throw new Error(r.status);
            const ct = r.headers.get('content-type') || '';
            if (ct.includes('application/json')) {
                const data = await r.json();
                return { url: data.redirect || data.redirect_url || data.url || chatBaseUrl, html: null };
            }
            const html = await r.text();
            return { url: r.url || chatBaseUrl, html };
        })
        .then(({ url, html }) => {
            if (openInNewTab) {
                window.open(url, '_blank', 'noopener,noreferrer');
            } else {
                const id = extractChatKey(url, `dm_${targetId}`);
                openMiniChat({ id, name, url, sub: 'Mensaje directo', from: 'list', preloadedHtml: html });
            }
        })
        .catch(err => {
            if (err.name !== 'AbortError') showToast('No se pudo abrir el chat');
        });
    };

    // =========================================================
    // ENVÍO DE MENSAJES (OPTIMISTA + AJAX + ACTUALIZA LISTA)
    // =========================================================
    sendForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = (msgInput?.value || '').trim();
        if (!text || !activeChat?.formAction) return;

        const now = new Date();
        const hhmm = now.toTimeString().slice(0, 5);
        const optBubble = document.createElement('div');
        optBubble.className = 'wa-mini-bubble is-mine';
        optBubble.innerHTML = `<div class="wa-mini-bubble-text">${esc(text)}</div><span class="wa-mini-bubble-time">${hhmm}</span>`;
        if (messagesBox.querySelector('.my-auto')) messagesBox.replaceChildren();
        messagesBox.appendChild(optBubble);
        messagesBox.scrollTop = messagesBox.scrollHeight;

        msgInput.value = '';
        const fd = new FormData();
        (activeChat.hiddenFields || []).forEach(([k, v]) => fd.append(k, v));
        fd.set('_token', csrf);
        fd.set('body', text);

        fetch(activeChat.formAction, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json, text/html' },
            body: fd
        })
        .then(r => {
            if (!r.ok) throw new Error(r.status);
            ensureChatRowInList({
                id: activeChat.id,
                name: activeChat.name,
                url: activeChat.url,
                sub: activeChat.sub,
                preview: text,
                timeLabel: hhmm,
                isMine: true
            });
            setTimeout(() => fetchAndRenderChat(activeChat.url, { silent: true }), 350);
        })
        .catch(() => {
            optBubble.style.opacity = '0.6';
            showToast('Error al enviar el mensaje');
        });
    });

    // =========================================================
    // CARGA BAJO DEMANDA DE USUARIOS (Tab "Nuevo" o al usar la lupa)
    // =========================================================
    const renderUsers = (users) => {
        usersMemory = Array.isArray(users) ? users : [];
        const frag = document.createDocumentFragment();
        usersMemory.forEach((u, i) => {
            const row = directTpl.content.firstElementChild.cloneNode(true);
            const name = String(u.name || 'Usuario');
            const [bg, fg] = palette[(Number(u.id) || i) % palette.length];

            row.dataset.userId = u.id;
            row.dataset.userName = name;
            row.dataset.search = name.toLowerCase();

            const av = row.querySelector('.wa-mini-avatar');
            av.textContent = name.trim().charAt(0).toUpperCase() || 'U';
            av.style.background = bg;
            av.style.color = fg;
            row.querySelector('.wa-mini-title').textContent = name;
            frag.appendChild(row);
        });
        directList.replaceChildren(frag);
    };

    const loadUsers = (force = false) => {
        if (!force) {
            const cached = getUsersFromCache();
            if (cached) {
                if (!directList.children.length) renderUsers(cached);
                directStatus.classList.add('d-none');
                if ((searchInput?.value || '').trim()) renderGlobalSearch();
                return;
            }
        }
        if (usersLoading) return;
        usersLoading = true;
        usersError = false;

        directStatus.classList.remove('d-none');
        directStatus.querySelector('p').textContent = 'Cargando contactos...';
        directRetry.classList.add('d-none');

        const ctrl = new AbortController();
        const t = setTimeout(() => ctrl.abort(), 5000);
        fetch(usersUrl, { headers: { Accept: 'application/json' }, signal: ctrl.signal })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(data => {
                usersError = false;
                try { sessionStorage.setItem(cacheKey, JSON.stringify({ at: Date.now(), data })); } catch (_) {}
                directStatus.classList.add('d-none');
                renderUsers(data);
            })
            .catch(() => {
                usersError = true;
                directStatus.querySelector('p').textContent = 'No se pudo cargar.';
                directRetry.classList.remove('d-none');
            })
            .finally(() => {
                clearTimeout(t);
                usersLoading = false;
                if ((searchInput?.value || '').trim()) renderGlobalSearch();
            });
    };

    // =========================================================
    // TABS Y ESTADO DE FILTROS
    // =========================================================
    const setTab = (tab, clearSearch = true) => {
        activeTab = tab;
        tabs.forEach(t => t.classList.toggle('is-active', t.dataset.tab === tab));

        if (clearSearch && searchInput && searchInput.value) {
            searchInput.value = '';
            clearBtn?.classList.add('d-none');
        }

        if ((searchInput?.value || '').trim()) {
            renderGlobalSearch();
            return;
        }

        searchResultsWrap?.classList.add('d-none');
        Object.entries(panes).forEach(([k, el]) => el?.classList.toggle('d-none', k !== tab));

        if (tab === 'chats') syncChatsView();
        if (tab === 'new') loadUsers(false);
    };

    const toggleChatState = (id, act) => {
        const s = readState();
        if (act === 'pin') {
            s.pinned = s.pinned.includes(id)
                ? s.pinned.filter(x => x !== id)
                : [id, ...s.pinned];
        } else if (act === 'unread') {
            const row = chatsList?.querySelector(`.wa-chat-row-item[data-id="${CSS.escape(id)}"]`);
            const currentVal = isChatUnanswered(id, row?.dataset.defaultUnanswered === '1', s);
            s.unanswered[id] = !currentVal;
        } else if (act === 'hide') {
            if (!s.deleted.includes(id)) s.deleted.push(id);
            s.pinned = s.pinned.filter(x => x !== id);
        } else if (act === 'restore') {
            s.deleted = s.deleted.filter(x => x !== id);
            showToast('Chat restaurado');
        }
        writeState(s);
        syncChatsView();
        if ((searchInput?.value || '').trim()) renderGlobalSearch();
    };

    // =========================================================
    // EVENTOS
    // =========================================================
    tabs.forEach(t => t.addEventListener('click', () => setTab(t.dataset.tab, true)));

    searchTrigger?.addEventListener('click', () => {
        searchInput?.focus();
        if ((searchInput?.value || '').trim()) renderGlobalSearch();
    });

    searchInput?.addEventListener('input', renderGlobalSearch);

    searchInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && searchInput.value.trim()) {
            e.stopPropagation();
            searchInput.value = '';
            renderGlobalSearch();
        }
    });

    clearBtn?.addEventListener('click', () => {
        searchInput.value = '';
        renderGlobalSearch();
        searchInput.focus();
    });

    directRetry?.addEventListener('click', () => loadUsers(true));

    btnStartFirst?.addEventListener('click', () => {
        setTab('new', true);
        searchInput?.focus();
    });

    chatsReset?.addEventListener('click', () => {
        const s = readState();
        s.deleted = [];
        writeState(s);
        syncChatsView();
    });

    wsBackBtn?.addEventListener('click', () => showView('list'));
    backBtn?.addEventListener('click', () => {
        showView(returnView);
        if (returnView === 'list') {
            if ((searchInput?.value || '').trim()) renderGlobalSearch();
            else if (activeTab === 'chats') syncChatsView();
        }
    });
    refreshBtn?.addEventListener('click', () => {
        if (activeChat?.url) fetchAndRenderChat(activeChat.url, { silent: false });
    });

    chatPinBtn?.addEventListener('click', () => {
        if (!activeChat) return;
        toggleChatState(activeChat.id, 'pin');
        showToast('Fijado actualizado');
    });
    chatUnreadBtn?.addEventListener('click', () => {
        if (!activeChat) return;
        toggleChatState(activeChat.id, 'unread');
        showToast('Estado actualizado');
    });

    // Delegación única para todas las listas (tabs + resultados globales de la lupa)
    panel.addEventListener('click', (e) => {
        const retryBtn = e.target.closest('[data-retry-users]');
        if (retryBtn) {
            loadUsers(true);
            return;
        }

        const actBtn = e.target.closest('[data-menu-act]');
        if (actBtn) {
            toggleChatState(actBtn.dataset.id, actBtn.dataset.menuAct);
            return;
        }

        const dmNewTab = e.target.closest('.wa-dm-new-tab');
        if (dmNewTab) {
            const row = dmNewTab.closest('.wa-mini-row');
            if (row?.dataset.userId) {
                startPrivateChat(row.dataset.userId, row.dataset.userName || 'Chat directo', true);
            }
            return;
        }

        const directBtn = e.target.closest('.wa-open-direct');
        if (directBtn) {
            const row = directBtn.closest('.wa-mini-row');
            if (row?.dataset.userId) {
                startPrivateChat(row.dataset.userId, row.dataset.userName || 'Chat directo', false);
            }
            return;
        }

        const chatBtn = e.target.closest('.wa-open-chat');
        if (chatBtn) {
            openMiniChat({
                id: chatBtn.dataset.id,
                name: chatBtn.dataset.name,
                url: chatBtn.dataset.url,
                sub: chatBtn.dataset.sub || 'Chat',
                from: 'list'
            });
            return;
        }

        const wsBtn = e.target.closest('.wa-open-workspace');
        if (wsBtn) {
            openWorkspaceChannels(wsBtn.dataset.wsName, wsBtn.dataset.wsArea, wsBtn.dataset.wsUrl);
            return;
        }

        const chBtn = e.target.closest('.wa-open-channel');
        if (chBtn) {
            openMiniChat({
                id: chBtn.dataset.id,
                name: chBtn.dataset.name,
                url: chBtn.dataset.url,
                sub: chBtn.dataset.ws,
                from: 'ws'
            });
        }
    });

    panel.addEventListener('show.bs.offcanvas', () => {
        showView('list');
        setTab('chats', true);
    });
    panel.addEventListener('shown.bs.offcanvas', () => {
        if (!listView.classList.contains('d-none')) searchInput?.focus();
    });
    panel.addEventListener('hidden.bs.offcanvas', () => {
        stopPolling();
        clearTimeout(searchFetchTimer);
        if (activeAbort) activeAbort.abort();
    });
});
</script>
@endpush
