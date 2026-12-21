{{-- View file: resources/views/interactions/chat/messages/_window.blade.php --}}
<div class="wa-messages-viewport scroll-clean" id="chat-messages-container">
    <div class="wa-messages-inner">

        @if($messages->isNotEmpty())
            {{-- Aviso superior discreto estilo WhatsApp --}}
            <div class="wa-system-notice">
                <i class="bi bi-lock-fill me-1"></i>
                Solo los participantes de esta conversación pueden ver este historial.
            </div>
        @endif

        @php
            $lastDate = null;
            $lastUserId = null;
        @endphp

        @forelse($messages as $message)
            @php
                $currentDate = $message->created_at->format('Y-m-d');
                $isNewDay = ($lastDate !== $currentDate);
                $isSameSender = (!$isNewDay && (int) $lastUserId === (int) $message->user_id);
            @endphp

            {{-- Separador de fecha pegajoso (Sticky) en español --}}
            @if($isNewDay)
                <div class="wa-date-divider">
                    <span>
                        @if($message->created_at->isToday())
                            Hoy
                        @elseif($message->created_at->isYesterday())
                            Ayer
                        @else
                            {{ $message->created_at->locale('es')->translatedFormat('d \d\e F \d\e Y') }}
                        @endif
                    </span>
                </div>
                @php $lastDate = $currentDate; @endphp
            @endif

            <div class="wa-msg-slot {{ $isSameSender ? 'is-grouped' : 'is-new-group' }}">
                @include('interactions.chat.messages._bubble', ['msg' => $message])
            </div>

            @php $lastUserId = $message->user_id; @endphp

        @empty
            {{-- Estado vacío corporativo sobre el fondo de chat --}}
            <div class="wa-empty-state my-auto">
                <div class="wa-empty-icon mb-3">
                    <i class="bi bi-chat-left-text"></i>
                </div>
                <h6 class="fw-bold mb-2" style="color: #111b21;">Comienza la conversación</h6>
                <p class="mb-4 fs-8" style="color: #667781;">
                    Este es el inicio del historial de esta conversación.<br>
                    Envía el primer mensaje para iniciar.
                </p>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <span class="wa-empty-pill">
                        <i class="bi bi-shield-lock me-1"></i>
                        {{ $activeConversation->type === 'private' ? 'Mensaje directo' : ($activeConversation->visibility === 'internal' ? 'Canal privado' : 'Canal público') }}
                    </span>
                    <span class="wa-empty-pill wa-empty-pill-success">
                        <i class="bi bi-check2-circle me-1"></i> Listo para conversar
                    </span>
                </div>
            </div>
        @endforelse

    </div>
</div>

{{-- Botón flotante para bajar al último mensaje --}}
<button type="button"
        id="btn-scroll-bottom"
        class="wa-scroll-bottom-btn"
        title="Ir al último mensaje"
        aria-label="Ir al último mensaje">
    <i class="bi bi-chevron-down"></i>
</button>

@once
<style>
    /* CONTENEDOR DE SCROLL (Transparente para mostrar el patrón de index.blade.php) */
    .wa-messages-viewport {
        flex: 1 1 auto;
        min-height: 0;
        width: 100%;
        background: transparent;
        padding: 14px 28px 10px;
        scroll-behavior: smooth;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }

    /* Empuja los mensajes hacia abajo cuando hay pocos */
    .wa-messages-inner {
        min-height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
    }

    /* Espaciado natural entre mensajes consecutivos vs. cambio de remitente */
    .wa-msg-slot {
        width: 100%;
    }
    .wa-msg-slot.is-new-group {
        margin-top: 8px;
    }
    .wa-msg-slot.is-grouped {
        margin-top: 2px;
    }

    /* AVISO SUPERIOR DE CIFRADO */
    .wa-system-notice {
        align-self: center;
        background-color: #fff5c4;
        color: #54656f;
        font-size: 0.75rem;
        line-height: 1.35;
        padding: 6px 14px;
        border-radius: 8px;
        box-shadow: 0 1px 1px rgba(11, 20, 26, 0.08);
        text-align: center;
        max-width: 440px;
        margin-bottom: 10px;
    }

    /* SEPARADOR DE FECHA PEGAJOSO */
    .wa-date-divider {
        position: sticky;
        top: 6px;
        z-index: 5;
        display: flex;
        justify-content: center;
        margin: 10px 0 6px;
        pointer-events: none;
    }

    .wa-date-divider span {
        background-color: #ffffff;
        color: #54656f;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 8px;
        box-shadow: 0 1px 2px rgba(11, 20, 26, 0.1);
    }

    /* ESTADO VACÍO CORPORATIVO */
    .wa-empty-state {
        align-self: center;
        text-align: center;
        max-width: 330px;
        width: 100%;
        background-color: rgba(255, 255, 255, 0.94);
        padding: 26px 22px;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(11, 20, 26, 0.07);
    }

    .wa-empty-icon {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background-color: #e7f8ef;
        color: #1daa61;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
        font-size: 1.5rem;
    }

    .wa-empty-pill {
        display: inline-flex;
        align-items: center;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        background-color: #f0f2f5;
        color: #54656f;
    }

    .wa-empty-pill-success {
        background-color: #e7f8ef;
        color: #15803d;
    }

    /* BOTÓN FLOTANTE "BAJAR" */
    .wa-scroll-bottom-btn {
        position: absolute;
        bottom: 14px;
        right: 18px;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        border: 1px solid #e9edef;
        background-color: #ffffff;
        color: #54656f;
        box-shadow: 0 2px 8px rgba(11, 20, 26, 0.16);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        cursor: pointer;
        z-index: 8;
        opacity: 0;
        transform: translateY(10px) scale(0.92);
        pointer-events: none;
        transition: opacity 0.18s ease, transform 0.18s ease, background-color 0.15s ease;
    }

    .wa-scroll-bottom-btn.is-visible {
        opacity: 1;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }

    .wa-scroll-bottom-btn:hover {
        background-color: #f0f2f5;
        color: #111b21;
    }

    /* MODO CELULAR EN ESCRITORIO (.is-mobile-preview) */
    .chat-app-container.is-mobile-preview .wa-messages-viewport {
        padding: 10px 12px 8px;
    }

    .chat-app-container.is-mobile-preview .wa-scroll-bottom-btn {
        right: 12px;
        bottom: 10px;
        width: 34px;
        height: 34px;
    }

    .chat-app-container.is-mobile-preview .wa-system-notice {
        font-size: 0.72rem;
        padding: 5px 10px;
        max-width: 92%;
    }

    /* MODO CELULAR NATIVO (< 992px) */
    @media (max-width: 991.98px) {
        .wa-messages-viewport {
            padding: 10px 12px 8px;
        }
        .wa-scroll-bottom-btn {
            right: 12px;
            bottom: 10px;
            width: 36px;
            height: 36px;
        }
        .wa-system-notice {
            font-size: 0.72rem;
            padding: 5px 10px;
            max-width: 92%;
        }
        .wa-empty-state {
            padding: 22px 18px;
            max-width: 90%;
        }
    }
</style>
@endonce

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const container = document.getElementById('chat-messages-container');
        const scrollBtn = document.getElementById('btn-scroll-bottom');

        if (!container || !scrollBtn) return;

        const toggleScrollBtn = () => {
            const distanceFromBottom = container.scrollHeight - container.scrollTop - container.clientHeight;
            scrollBtn.classList.toggle('is-visible', distanceFromBottom > 150);
        };

        container.addEventListener('scroll', toggleScrollBtn, { passive: true });
        window.addEventListener('resize', toggleScrollBtn);

        scrollBtn.addEventListener('click', () => {
            container.scrollTo({ top: container.scrollHeight, behavior: 'smooth' });
        });

        // Verificar estado inicial
        setTimeout(toggleScrollBtn, 150);
    });
</script>
@endpush
