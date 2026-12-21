{{-- View file: resources/views/interactions/chat/conversations/_header.blade.php --}}
@php
    $isPrivate = ($activeConversation->type === 'private');
    $isContextual = ($activeConversation->type === 'contextual');
    $isInternal = ($activeConversation->visibility === 'internal');
    $participantLabel = $isPrivate ? 'participante' : 'miembro';
    $infoLabel = $isPrivate ? 'Información del mensaje directo' : 'Información de la sala';

    if ($isPrivate) {
        $otroUser = $activeConversation->participants->where('user_id', '!=', auth()->id())->first();
        $tituloChat = $otroUser->user->name ?? 'Conversación Privada';
        $subtitulo = 'Mensaje directo';
        $avatarBg = '#e7f8ef';
        $avatarColor = '#15803d';
        $inicial = strtoupper(substr($tituloChat, 0, 1));
    } elseif ($isContextual) {
        $tituloChat = basename(str_replace('\\', '/', $activeConversation->chatable_type)) . ' #' . $activeConversation->chatable_id;
        $subtitulo = 'Seguimiento / Proceso';
        $avatarBg = '#f3e8ff';
        $avatarColor = '#6d28d9';
        $inicial = '';
    } else {
        $tituloChat = $activeConversation->name ?? 'Sala de Equipo';
        $subtitulo = 'Sala de equipo';
        $avatarBg = '#e0f2fe';
        $avatarColor = '#0369a1';
        $inicial = '';
    }

    $totalMembers = count($participants);
@endphp

<div class="wa-header-wrapper w-100">
    <div class="d-flex align-items-center justify-content-between gap-2">

        {{-- IZQUIERDA: AVATAR + TÍTULO + METADATA --}}
        <div class="d-flex align-items-center min-w-0 flex-grow-1 wa-header-info-trigger"
             data-bs-toggle="collapse"
             data-bs-target="#panelInfoChat"
             role="button"
             tabindex="0"
             title="{{ $infoLabel }}"
             aria-label="{{ $infoLabel }}">

            <div class="wa-header-avatar-wrap flex-shrink-0 me-2 me-sm-3">
                <div class="wa-header-avatar" style="background-color: {{ $avatarBg }}; color: {{ $avatarColor }};">
                    @if($isPrivate)
                        <span>{{ $inicial }}</span>
                    @elseif($isContextual)
                        <i class="bi bi-hash"></i>
                    @else
                        <i class="bi bi-chat-square-text"></i>
                    @endif
                </div>
            </div>

            <div class="min-w-0">
                <h5 class="wa-header-title text-truncate mb-0">
                    {{ $tituloChat }}
                </h5>

                <div class="wa-header-subtitle text-truncate">
                    <span>
                        <i class="bi {{ $isInternal ? 'bi-lock-fill' : 'bi-globe2' }} me-1"></i>{{ $isInternal ? 'Privado' : 'Público' }}
                    </span>
                    <span class="mx-1">·</span>
                    <span>{{ $totalMembers }} {{ $totalMembers === 1 ? $participantLabel : ($isPrivate ? 'participantes' : 'miembros') }}</span>
                    <span class="wa-header-sub-extra">
                        <span class="mx-1">·</span>{{ $subtitulo }}
                    </span>
                </div>
            </div>
        </div>

        {{-- DERECHA: ACCIONES CORPORATIVAS --}}
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            @if(!$isPrivate)
                <button type="button"
                        class="wa-header-btn wa-header-btn-invite"
                        data-bs-toggle="modal"
                        data-bs-target="#modalInviteUsers"
                        title="Invitar miembros"
                        aria-label="Invitar miembros">
                    <i class="bi bi-person-plus"></i>
                    <span class="wa-invite-label ms-1">Invitar</span>
                </button>
            @endif

            <button type="button"
                    class="wa-header-btn wa-info-toggle-btn"
                    data-bs-toggle="collapse"
                    data-bs-target="#panelInfoChat"
                    aria-expanded="false"
                    aria-controls="panelInfoChat"
                    title="{{ $infoLabel }}"
                    aria-label="{{ $infoLabel }}">
                <i class="bi bi-info-circle"></i>
            </button>
        </div>

    </div>

    {{-- PANEL FLOTANTE / DRAWER DE MIEMBROS (NO ROMPE LOS 59PX DEL HEADER) --}}
    <div class="collapse wa-info-collapse" id="panelInfoChat">
        <div class="wa-info-panel scroll-clean">
            <div class="wa-info-sheet-handle" aria-hidden="true"></div>
            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                <span class="fw-bold" style="font-size: 0.84rem; color: #111b21;">
                    {{ $infoLabel }}
                </span>
                <button type="button"
                        class="wa-info-close-btn"
                        data-bs-toggle="collapse"
                        data-bs-target="#panelInfoChat"
                        aria-label="Cerrar panel">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            @include('interactions.chat.conversations._participants_list')
        </div>
    </div>
</div>

@once
<style>
    .wa-header-wrapper {
        position: relative;
    }

    .wa-header-info-trigger {
        cursor: pointer;
    }

    .wa-header-avatar-wrap {
        position: relative;
    }

    .wa-header-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1rem;
    }

    .wa-header-title {
        font-size: 0.96rem;
        font-weight: 600;
        color: #111b21;
        line-height: 1.22;
    }

    .wa-header-subtitle {
        font-size: 0.75rem;
        color: #667781;
        line-height: 1.28;
    }

    /* BOTONES DEL HEADER */
    .wa-header-btn {
        height: 36px;
        min-width: 36px;
        padding: 0 10px;
        border-radius: 999px;
        border: none;
        background: transparent;
        color: #54656f;
        font-size: 0.95rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .wa-header-btn:hover {
        background-color: #f0f2f5;
        color: #111b21;
    }

    .wa-header-btn-invite {
        background-color: #f0f2f5;
        color: #111b21;
        font-size: 0.82rem;
        padding: 0 12px;
    }

    .wa-header-btn-invite:hover {
        background-color: #e7f8ef;
        color: #15803d;
    }

    .wa-info-toggle-btn i {
        transition: transform 0.2s ease, color 0.2s ease;
    }

    .wa-info-toggle-btn[aria-expanded="true"] {
        background-color: #e7f8ef;
        color: #15803d;
    }

    /* PANEL FLOTANTE EN ESCRITORIO */
    .wa-info-collapse {
        position: fixed;
        top: auto;
        right: auto;
        z-index: 1050;
    }

    .wa-info-panel {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: 340px;
        max-width: calc(100vw - 32px);
        max-height: 360px;
        background-color: #ffffff;
        border: 1px solid #e9edef;
        border-radius: 14px;
        padding: 12px 14px;
        box-shadow: 0 12px 32px rgba(11, 20, 26, 0.14);
        z-index: 1050;
    }

    .wa-info-sheet-handle {
        display: none;
        width: 36px;
        height: 4px;
        border-radius: 999px;
        background-color: #d1d7db;
        margin: 0 auto 8px;
    }

    .wa-info-close-btn {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #667781;
        font-size: 0.8rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .wa-info-close-btn:hover {
        background-color: #f0f2f5;
        color: #111b21;
    }

    /* MODO CELULAR EN ESCRITORIO (.is-mobile-preview) */
    .chat-app-container.is-mobile-preview .wa-header-avatar {
        width: 36px;
        height: 36px;
        font-size: 0.9rem;
    }
    .chat-app-container.is-mobile-preview .wa-header-title {
        font-size: 0.9rem;
    }
    .chat-app-container.is-mobile-preview .wa-header-sub-extra,
    .chat-app-container.is-mobile-preview .wa-invite-label {
        display: none;
    }
    .chat-app-container.is-mobile-preview .wa-header-btn-invite {
        padding: 0;
        min-width: 34px;
        width: 34px;
        background: transparent;
        color: #54656f;
        font-size: 1rem;
    }
    .chat-app-container.is-mobile-preview .wa-info-panel {
        width: 100%;
        max-width: 100%;
        right: 0;
        left: 0;
        max-height: 280px;
    }

    /* MODO CELULAR NATIVO (< 992px) */
    @media (max-width: 991.98px) {
        .wa-header-avatar {
            width: 36px;
            height: 36px;
            font-size: 0.9rem;
        }
        .wa-header-title {
            font-size: 0.92rem;
        }
        .wa-header-sub-extra,
        .wa-invite-label {
            display: none;
        }
        .wa-header-btn-invite {
            padding: 0;
            min-width: 34px;
            width: 34px;
            background: transparent;
            color: #54656f;
            font-size: 1rem;
        }
        .wa-info-sheet-handle {
            display: block;
        }
        .wa-info-panel {
            position: fixed;
            top: auto;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            max-width: 100%;
            max-height: 70dvh;
            border-radius: 20px 20px 0 0;
            padding-bottom: calc(14px + env(safe-area-inset-bottom));
            box-shadow: 0 -10px 30px rgba(11, 20, 26, 0.18);
        }
    }
</style>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const panel = document.getElementById('panelInfoChat');
        const toggleBtn = document.querySelector('.wa-info-toggle-btn');
        const infoTrigger = document.querySelector('.wa-header-info-trigger');

        if (!panel || !toggleBtn) return;

        infoTrigger?.addEventListener('keydown', (event) => {
            if ((event.key === 'Enter' || event.key === ' ') && window.bootstrap) {
                event.preventDefault();
                bootstrap.Collapse.getOrCreateInstance(panel).toggle();
            }
        });

        panel.addEventListener('shown.bs.collapse', () => {
            toggleBtn.setAttribute('aria-expanded', 'true');
        });

        panel.addEventListener('hidden.bs.collapse', () => {
            toggleBtn.setAttribute('aria-expanded', 'false');
        });

        // Cerrar el panel si se hace clic fuera del header
        document.addEventListener('click', (e) => {
            if (!panel.classList.contains('show')) return;
            const wrapper = panel.closest('.wa-header-wrapper');
            if (wrapper && !wrapper.contains(e.target) && window.bootstrap) {
                const instance = bootstrap.Collapse.getInstance(panel);
                if (instance) instance.hide();
            }
        });
    });
</script>
@endonce
