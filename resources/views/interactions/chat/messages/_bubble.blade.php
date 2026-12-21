{{-- View file: resources/views/interactions/chat/messages/_bubble.blade.php --}}
@php
    $isMe = (int) $msg->user_id === (int) auth()->id();
    $s3Url = $msg->attachment ? $msg->getFile($msg->attachment) : null;
    $hasParent = $msg->parent_id && $msg->parent;

    $extension = $msg->attachment ? strtolower(pathinfo($msg->attachment, PATHINFO_EXTENSION)) : null;
    $isImage = $extension && in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    $isAudio = $extension && in_array($extension, ['mp3', 'mpeg', 'wav', 'ogg', 'oga', 'webm', 'm4a', 'aac', 'mp4']);
    $fileName = $msg->attachment ? basename($msg->attachment) : 'Documento';

    // Color e icono corporativo según extensión
    $fileMeta = match ($extension) {
        'pdf' => ['icon' => 'bi-file-earmark-pdf-fill', 'color' => '#dc2626'],
        'xls', 'xlsx', 'csv' => ['icon' => 'bi-file-earmark-excel-fill', 'color' => '#16a34a'],
        'doc', 'docx' => ['icon' => 'bi-file-earmark-word-fill', 'color' => '#2563eb'],
        'ppt', 'pptx' => ['icon' => 'bi-file-earmark-ppt-fill', 'color' => '#ea580c'],
        'zip', 'rar', '7z' => ['icon' => 'bi-file-earmark-zip-fill', 'color' => '#ca8a04'],
        default => ['icon' => 'bi-file-earmark-text-fill', 'color' => '#54656f'],
    };

    $replyPreviewText = Str::limit(
        preg_replace('/\s+/', ' ', $msg->body ?: ($msg->attachment ? $fileName : '')),
        45
    );

    $parentUserName = $hasParent ? ($msg->parent->user->name ?? 'Usuario') : '';
    $parentPreviewText = $hasParent
        ? Str::limit(preg_replace('/\s+/', ' ', $msg->parent->body ?: 'Archivo adjunto'), 65)
        : '';
@endphp

<div class="wa-msg-row {{ $isMe ? 'is-me-row' : 'is-other-row' }}" id="message-{{ $msg->id }}">
    <div class="wa-bubble-group">

        {{-- BURBUJA PRINCIPAL --}}
        <div class="wa-bubble {{ $isMe ? 'wa-bubble-me' : 'wa-bubble-other' }} {{ $isImage && !$msg->body ? 'wa-bubble-media-only' : '' }}">

            {{-- Nombre del remitente (solo recibidos, dentro de la burbuja) --}}
            @if(!$isMe)
                <div class="wa-sender-name">
                    {{ $msg->user->name ?? 'Usuario' }}
                </div>
            @endif

            {{-- Cita de respuesta (Parent) --}}
            @if($hasParent)
                <button type="button"
                        class="wa-quote-box"
                        data-parent-id="{{ $msg->parent_id }}"
                        onclick="waJumpToMessage(this.dataset.parentId)"
                        title="Ir al mensaje original">
                    <span class="wa-quote-bar" aria-hidden="true"></span>
                    <span class="wa-quote-body">
                        <span class="wa-quote-user">{{ $parentUserName }}</span>
                        <span class="wa-quote-text">
                            @if($msg->parent->attachment)
                                <i class="bi bi-paperclip me-1"></i>
                            @endif
                            {{ $parentPreviewText }}
                        </span>
                    </span>
                </button>
            @endif

            {{-- Archivo adjunto o imagen --}}
            @if($msg->attachment)
                <div class="wa-attachment-box {{ $msg->body ? 'mb-2' : '' }}">
                    @if($isAudio)
                        <audio class="wa-audio-player" controls preload="metadata" src="{{ $s3Url }}">
                            Tu navegador no soporta audio.
                        </audio>
                    @elseif($isImage)
                        <div class="wa-img-frame">
                            <img src="{{ $s3Url }}"
                                 alt="{{ $fileName }}"
                                 onclick="waOpenImageLightbox(this.src, this.alt)"
                                 loading="lazy">
                        </div>
                    @else
                        <a href="{{ $s3Url }}" target="_blank" rel="noopener noreferrer" class="wa-file-card">
                            <div class="wa-file-icon" style="color: {{ $fileMeta['color'] }};">
                                <i class="bi {{ $fileMeta['icon'] }}"></i>
                            </div>
                            <div class="wa-file-info">
                                <span class="wa-file-name" title="{{ $fileName }}">{{ Str::limit($fileName, 36) }}</span>
                                <span class="wa-file-ext">{{ strtoupper($extension) }} · Documento</span>
                            </div>
                            <span class="wa-file-download" title="Abrir o descargar">
                                <i class="bi bi-download"></i>
                            </span>
                        </a>
                    @endif
                </div>
            @endif

            {{-- Cuerpo del mensaje + Hora/Check integrados --}}
            @if($msg->body)
                <div class="wa-msg-text">
                    {!! nl2br(e($msg->body)) !!}
                    <span class="wa-meta-spacer" aria-hidden="true"></span>
                </div>
            @endif

            <div class="wa-msg-meta {{ $isImage && !$msg->body ? 'wa-meta-overlay' : '' }}">
                <span class="wa-msg-time">{{ $msg->created_at->format('H:i') }}</span>
                @if($isMe)
                    <i class="bi bi-check2 wa-msg-check" title="Enviado" aria-label="Enviado"></i>
                @endif
            </div>
        </div>

        {{-- BOTÓN FLOTANTE DE RESPONDER --}}
        <button type="button"
                class="wa-reply-btn"
                data-id="{{ $msg->id }}"
                data-user="{{ $msg->user->name ?? 'Usuario' }}"
                data-text="{{ $replyPreviewText }}"
                onclick="setReply(this.dataset.id, this.dataset.user, this.dataset.text)"
                title="Responder"
                aria-label="Responder mensaje">
            <i class="bi bi-reply-fill"></i>
        </button>

    </div>
</div>

@once
{{-- Visor ligero de imágenes (tipo WhatsApp) --}}
<div id="wa-img-lightbox" class="wa-lightbox d-none" onclick="waCloseImageLightbox()">
    <button type="button" class="wa-lightbox-close" onclick="waCloseImageLightbox()" aria-label="Cerrar imagen">
        <i class="bi bi-x-lg"></i>
    </button>
    <img id="wa-lightbox-img" src="" alt="" onclick="event.stopPropagation()">
    <a id="wa-lightbox-external" href="#" target="_blank" rel="noopener noreferrer" class="wa-lightbox-link" onclick="event.stopPropagation()">
        <i class="bi bi-box-arrow-up-right me-1"></i> Abrir original
    </a>
</div>

<style>
    /* FILA DE MENSAJE */
    .wa-msg-row {
        display: flex;
        width: 100%;
        transition: background-color 0.3s ease;
        border-radius: 8px;
        padding: 1px 0;
    }

    .wa-msg-row.is-me-row {
        justify-content: flex-end;
    }

    .wa-msg-row.is-other-row {
        justify-content: flex-start;
    }

    .wa-bubble-group {
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: 72%;
    }

    .is-me-row .wa-bubble-group {
        flex-direction: row-reverse;
    }

    /* BURBUJA CON COLITA (TAIL) REAL DE WHATSAPP */
    .wa-bubble {
        position: relative;
        padding: 7px 10px 7px 11px;
        border-radius: 8px;
        box-shadow: 0 1px 0.5px rgba(11, 20, 26, 0.13);
        color: #111b21;
        min-width: 98px;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }

    .wa-bubble-me {
        background-color: #d9fdd3;
        border-top-right-radius: 0;
        margin-right: 6px;
    }

    .wa-bubble-me::before {
        content: "";
        position: absolute;
        top: 0;
        right: -7px;
        width: 0;
        height: 0;
        border-top: 8px solid #d9fdd3;
        border-right: 8px solid transparent;
    }

    .wa-bubble-other {
        background-color: #ffffff;
        border-top-left-radius: 0;
        margin-left: 6px;
    }

    .wa-bubble-other::before {
        content: "";
        position: absolute;
        top: 0;
        left: -7px;
        width: 0;
        height: 0;
        border-top: 8px solid #ffffff;
        border-left: 8px solid transparent;
    }

    .wa-bubble-media-only {
        padding: 4px;
    }

    /* NOMBRE DEL REMITENTE */
    .wa-sender-name {
        font-size: 0.76rem;
        font-weight: 700;
        color: #15803d;
        margin-bottom: 3px;
        line-height: 1.2;
    }

    /* TEXTO DEL MENSAJE */
    .wa-msg-text {
        font-size: 0.9rem;
        line-height: 1.38;
        color: #111b21;
        padding-right: 2px;
    }

    /* Espacio reservado para que la hora no pise la última línea */
    .wa-meta-spacer {
        display: inline-block;
        width: 60px;
        height: 1px;
    }

    /* HORA Y DOBLE CHECK */
    .wa-msg-meta {
        position: absolute;
        right: 9px;
        bottom: 5px;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        line-height: 1;
        user-select: none;
    }

    .wa-msg-time {
        font-size: 0.68rem;
        color: #667781;
    }

    .wa-msg-check {
        font-size: 0.95rem;
        color: #53bdeb;
        line-height: 1;
    }

    /* Hora sobre imagen sin texto */
    .wa-meta-overlay {
        right: 10px;
        bottom: 10px;
        background: rgba(11, 20, 26, 0.58);
        padding: 3px 6px;
        border-radius: 6px;
    }
    .wa-meta-overlay .wa-msg-time,
    .wa-meta-overlay .wa-msg-check {
        color: #ffffff;
    }

    /* CITA DE RESPUESTA (QUOTE) */
    .wa-quote-box {
        display: flex;
        width: 100%;
        text-align: left;
        border: none;
        background-color: rgba(11, 20, 26, 0.055);
        border-radius: 6px;
        overflow: hidden;
        margin-bottom: 6px;
        padding: 0;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .wa-quote-box:hover {
        background-color: rgba(11, 20, 26, 0.09);
    }
    .wa-quote-bar {
        width: 4px;
        background-color: #1daa61;
        flex-shrink: 0;
    }
    .wa-quote-body {
        display: flex;
        flex-direction: column;
        padding: 5px 9px;
        min-width: 0;
        flex-grow: 1;
    }
    .wa-quote-user {
        font-size: 0.72rem;
        font-weight: 700;
        color: #15803d;
        margin-bottom: 1px;
        line-height: 1.2;
    }
    .wa-quote-text {
        font-size: 0.76rem;
        color: #54656f;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.25;
    }

    /* IMÁGENES */
    .wa-img-frame {
        border-radius: 6px;
        overflow: hidden;
        background-color: rgba(11, 20, 26, 0.04);
    }
    .wa-img-frame img {
        display: block;
        max-width: 100%;
        max-height: 300px;
        object-fit: cover;
        cursor: pointer;
    }

    .wa-audio-player {
        display: block;
        width: min(280px, 70vw);
        height: 42px;
        margin: 2px 0;
    }

    /* TARJETA DE DOCUMENTO */
    .wa-file-card {
        display: flex;
        align-items: center;
        gap: 10px;
        background-color: rgba(11, 20, 26, 0.045);
        border: 1px solid rgba(11, 20, 26, 0.05);
        padding: 10px 12px;
        border-radius: 7px;
        text-decoration: none !important;
        min-width: 235px;
        margin-bottom: 14px;
        transition: background-color 0.15s ease;
    }
    .wa-file-card:hover {
        background-color: rgba(11, 20, 26, 0.085);
    }
    .wa-file-icon {
        font-size: 1.75rem;
        line-height: 1;
        flex-shrink: 0;
    }
    .wa-file-info {
        display: flex;
        flex-direction: column;
        min-width: 0;
        flex-grow: 1;
    }
    .wa-file-name {
        font-size: 0.84rem;
        font-weight: 600;
        color: #111b21;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .wa-file-ext {
        font-size: 0.71rem;
        color: #667781;
    }
    .wa-file-download {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid rgba(11, 20, 26, 0.12);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #54656f;
        font-size: 0.82rem;
        flex-shrink: 0;
    }

    /* BOTÓN FLOTANTE DE RESPONDER */
    .wa-reply-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid #e9edef;
        background-color: #ffffff;
        color: #54656f;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        box-shadow: 0 1px 4px rgba(11, 20, 26, 0.12);
        cursor: pointer;
        flex-shrink: 0;
        opacity: 0;
        transform: scale(0.92);
        transition: opacity 0.15s ease, transform 0.15s ease, color 0.15s ease;
    }

    .wa-msg-row:hover .wa-reply-btn,
    .wa-msg-row:focus-within .wa-reply-btn {
        opacity: 1;
        transform: scale(1);
    }

    .wa-reply-btn:hover {
        color: #1daa61;
        background-color: #f8fafc;
    }

    /* HIGHLIGHT AL SALTAR A UN MENSAJE CITADO */
    .bg-light-warning-soft {
        animation: waHighlightPulse 1.8s ease-out;
    }

    @keyframes waHighlightPulse {
        0% { background-color: rgba(29, 170, 97, 0.24); }
        100% { background-color: transparent; }
    }

    /* VISOR DE IMAGEN (LIGHTBOX) */
    .wa-lightbox {
        position: fixed;
        inset: 0;
        z-index: 9999;
        background-color: rgba(11, 20, 26, 0.92);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 20px;
        gap: 14px;
    }
    .wa-lightbox img {
        max-width: 92vw;
        max-height: 78dvh;
        border-radius: 10px;
        box-shadow: 0 12px 36px rgba(0, 0, 0, 0.45);
        object-fit: contain;
    }
    .wa-lightbox-close {
        position: fixed;
        top: 18px;
        right: 18px;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        border: none;
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        font-size: 1.15rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .wa-lightbox-close:hover {
        background: rgba(255, 255, 255, 0.25);
    }
    .wa-lightbox-link {
        color: #d9fdd3;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
    }

    /* MODO CELULAR EN ESCRITORIO (.is-mobile-preview) */
    .chat-app-container.is-mobile-preview .wa-bubble-group {
        max-width: 88%;
        gap: 6px;
    }
    .chat-app-container.is-mobile-preview .wa-reply-btn {
        opacity: 0.65;
        transform: scale(1);
        width: 26px;
        height: 26px;
        font-size: 0.78rem;
    }
    .chat-app-container.is-mobile-preview .wa-file-card {
        min-width: 175px;
    }

    /* MODO CELULAR NATIVO (< 992px) */
    @media (max-width: 991.98px) {
        .wa-bubble-group {
            max-width: 88%;
            gap: 6px;
        }
        .wa-reply-btn {
            opacity: 0.65;
            transform: scale(1);
            width: 26px;
            height: 26px;
            font-size: 0.78rem;
        }
        .wa-file-card {
            min-width: 175px;
        }
    }
</style>

<script>
    window.waJumpToMessage = window.waJumpToMessage || function (messageId) {
        if (typeof window.scrollToMessage === 'function') {
            window.scrollToMessage(messageId);
            return;
        }
        const el = document.getElementById('message-' + messageId);
        if (!el) return;
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.classList.remove('bg-light-warning-soft');
        void el.offsetWidth;
        el.classList.add('bg-light-warning-soft');
    };

    window.waOpenImageLightbox = function (src, alt) {
        const box = document.getElementById('wa-img-lightbox');
        const img = document.getElementById('wa-lightbox-img');
        const link = document.getElementById('wa-lightbox-external');
        if (!box || !img) {
            window.open(src, '_blank', 'noopener,noreferrer');
            return;
        }
        img.src = src;
        img.alt = alt || 'Imagen';
        if (link) link.href = src;
        box.classList.remove('d-none');
    };

    window.waCloseImageLightbox = function () {
        const box = document.getElementById('wa-img-lightbox');
        if (box) box.classList.add('d-none');
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.waCloseImageLightbox();
        }
    });
</script>
@endonce
