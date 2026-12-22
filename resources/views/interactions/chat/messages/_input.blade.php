{{-- View file: resources/views/interactions/chat/messages/_input.blade.php --}}
<div class="wa-input-wrapper">

    {{-- PREVIEW DE RESPUESTA (Flotante sobre la barra) --}}
    <div id="reply-preview-container" class="mb-2 d-none wa-slide-up">
        <div class="wa-reply-card">
            <div class="min-w-0 flex-grow-1 me-2">
                <div class="d-flex align-items-center mb-1">
                    <i class="bi bi-reply-fill me-1" style="color: #1daa61; font-size: 0.78rem;"></i>
                    <span class="fw-bold text-truncate" style="font-size: 0.74rem; color: #15803d;">
                        Respondiendo a <span id="reply-user-name"></span>
                    </span>
                </div>
                <div class="text-truncate" style="font-size: 0.8rem; color: #54656f;" id="reply-text-preview"></div>
            </div>
            <button type="button"
                    class="wa-icon-btn wa-icon-btn-sm flex-shrink-0"
                    onclick="cancelReply()"
                    title="Cancelar respuesta (Esc)"
                    aria-label="Cancelar respuesta">
                <i class="bi bi-x-lg" style="font-size: 0.8rem;"></i>
            </button>
        </div>
    </div>

    {{-- PREVIEW DE ARCHIVO ADJUNTO (Con miniatura para imágenes) --}}
    <div id="attachment-preview-container" class="mb-2 d-none wa-slide-up">
        <div class="wa-attachment-card">
            <div class="d-flex align-items-center min-w-0 flex-grow-1 gap-2">
                <div id="preview-thumb-box" class="wa-attach-thumb flex-shrink-0">
                    <i class="bi bi-paperclip"></i>
                </div>
                <div class="min-w-0">
                    <span id="preview-filename" class="d-block fw-semibold text-truncate" style="color: #111b21; font-size: 0.82rem;"></span>
                    <span id="preview-filesize" class="d-block" style="color: #667781; font-size: 0.7rem;"></span>
                </div>
            </div>
            <button type="button"
                    class="wa-icon-btn wa-icon-btn-sm ms-2 flex-shrink-0"
                    onclick="removeAttachment()"
                    title="Quitar archivo"
                    aria-label="Quitar archivo">
                <i class="bi bi-x-lg" style="font-size: 0.8rem;"></i>
            </button>
        </div>
    </div>

    {{-- CONTROL DE GRABACIÓN DE AUDIO --}}
    <div id="audio-recording-container" class="mb-2 d-none wa-slide-up">
        <div class="wa-recording-card">
            <div class="wa-recording-dot" aria-hidden="true"></div>
            <div class="min-w-0 flex-grow-1">
                <span class="d-block fw-semibold" style="color: #111b21; font-size: 0.82rem;">Grabando audio</span>
                <span id="audio-recording-time" class="d-block" style="color: #667781; font-size: 0.72rem;">00:00</span>
            </div>
            <button type="button"
                    class="wa-icon-btn wa-icon-btn-sm"
                    onclick="cancelAudioRecording()"
                    title="Cancelar grabación"
                    aria-label="Cancelar grabación">
                <i class="bi bi-trash3"></i>
            </button>
            <button type="button"
                    class="wa-recording-stop"
                    onclick="stopAudioRecording()"
                    title="Detener y adjuntar audio"
                    aria-label="Detener y adjuntar audio">
                <i class="bi bi-stop-fill"></i>
            </button>
        </div>
    </div>

    {{-- FORMULARIO PRINCIPAL --}}
    <form id="chat-form" action="{{ route('interactions.messages.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="conversation_id" value="{{ $activeConversation->id }}">
        <input type="hidden" name="parent_id" id="parent-id-input" value="">
        <input type="file" name="attachment" id="file-attachment" class="d-none"
               accept="image/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.ppt,.pptx,.zip,.rar,.7z"
               onchange="handleFileSelect(this)">

        <div class="wa-composer-row">
            <div class="wa-input-pill flex-grow-1 min-w-0">
                {{-- Botón Adjuntar (+) --}}
                <button type="button"
                        class="wa-icon-btn flex-shrink-0"
                        title="Adjuntar archivo o imagen"
                        aria-label="Adjuntar archivo"
                        onclick="document.getElementById('file-attachment').click()">
                    <i class="bi bi-plus-lg"></i>
                </button>

                {{-- Campo de texto --}}
                <div class="flex-grow-1 min-w-0">
                    <textarea class="form-control wa-textarea"
                              name="body"
                              rows="1"
                              placeholder="Escribe un mensaje"
                              oninput="autoResize(this)"></textarea>
                </div>

                {{-- Botón grabar audio --}}
                <button type="button"
                        class="wa-mic-btn flex-shrink-0"
                        id="btn-record-audio"
                        title="Grabar mensaje de audio"
                        aria-label="Grabar mensaje de audio"
                        onclick="startAudioRecording()">
                    <i class="bi bi-mic-fill"></i>
                </button>

                {{-- Botón Enviar (Integrado en PC, separado en móvil si se desea) --}}
                <button class="wa-send-btn flex-shrink-0"
                        type="submit"
                        id="btn-send-chat"
                        title="Enviar mensaje"
                        aria-label="Enviar mensaje">
                    <i class="bi bi-send-fill"></i>
                </button>
            </div>
        </div>
    </form>
</div>

@once
<style>
    .wa-input-wrapper {
        width: 100%;
    }

    .wa-composer-row {
        display: flex;
        align-items: flex-end;
        gap: 8px;
        width: 100%;
    }

    /* BARRA FLOTANTE BLANCA TIPO WHATSAPP WEB */
    .wa-input-pill {
        display: flex;
        align-items: flex-end;
        gap: 6px;
        background-color: #ffffff;
        border: 1px solid #e9edef;
        padding: 5px 7px 5px 8px;
        border-radius: 24px;
        box-shadow: 0 2px 8px rgba(11, 20, 26, 0.08);
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .wa-input-pill:focus-within {
        border-color: #d1d7db;
        box-shadow: 0 3px 12px rgba(11, 20, 26, 0.11);
    }

    /* BOTÓN DE ICONO DISCRETO (+ y cerrar) */
    .wa-icon-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #54656f;
        font-size: 1.15rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .wa-icon-btn:hover {
        background-color: #f0f2f5;
        color: #111b21;
    }

    .wa-icon-btn-sm {
        width: 28px;
        height: 28px;
    }

    /* TEXTAREA LIMPIO Y SIMÉTRICO (36px en 1 línea) */
    .wa-textarea {
        background: transparent !important;
        border: none !important;
        padding: 8px 4px !important;
        margin: 0 !important;
        font-size: 0.92rem !important;
        line-height: 20px !important;
        color: #111b21 !important;
        resize: none !important;
        height: 36px;
        min-height: 36px !important;
        max-height: 140px;
        overflow-y: auto;
        outline: none !important;
        box-shadow: none !important;
        scrollbar-width: thin;
        scrollbar-color: rgba(11, 20, 26, 0.15) transparent;
    }

    .wa-textarea::placeholder {
        color: #667781;
    }

    /* BOTÓN ENVIAR VERDE WHATSAPP */
    .wa-send-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: none;
        background-color: #1daa61;
        color: #ffffff;
        font-size: 0.95rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.16s ease, transform 0.12s ease, opacity 0.15s ease;
    }

    .wa-send-btn:hover {
        background-color: #178f52;
        transform: scale(1.04);
    }

    .wa-send-btn:active {
        transform: scale(0.95);
    }

    .wa-send-btn:disabled {
        opacity: 0.65;
        cursor: not-allowed;
        transform: none;
    }

    .wa-mic-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #54656f;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .wa-mic-btn:hover {
        background-color: #e7f8ef;
        color: #178f52;
    }

    .wa-recording-card {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #ffffff;
        border: 1px solid #e9edef;
        border-radius: 12px;
        padding: 7px 8px 7px 12px;
        box-shadow: 0 2px 8px rgba(11, 20, 26, 0.08);
    }

    .wa-recording-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #dc2626;
        flex-shrink: 0;
        animation: waRecordingPulse 1.2s ease-in-out infinite;
    }

    .wa-recording-stop {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: none;
        background: #dc2626;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
    }

    @keyframes waRecordingPulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.35; transform: scale(0.78); }
    }

    /* TARJETA DE RESPUESTA */
    .wa-reply-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background-color: rgba(255, 255, 255, 0.96);
        border-left: 4px solid #1daa61;
        border-radius: 12px;
        padding: 8px 10px 8px 12px;
        box-shadow: 0 2px 8px rgba(11, 20, 26, 0.08);
    }

    /* TARJETA DE ADJUNTO CON MINIATURA */
    .wa-attachment-card {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        background-color: #ffffff;
        border: 1px solid #d1e7dd;
        border-radius: 12px;
        padding: 6px 8px 6px 10px;
        box-shadow: 0 2px 8px rgba(11, 20, 26, 0.08);
        max-width: 100%;
    }

    .wa-attach-thumb {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background-color: #e7f8ef;
        color: #1daa61;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        overflow: hidden;
    }

    .wa-attach-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .wa-slide-up {
        animation: waSlideUp 0.18s ease-out forwards;
    }

    @keyframes waSlideUp {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* MODO CELULAR EN ESCRITORIO (.is-mobile-preview) */
    .chat-app-container.is-mobile-preview .wa-input-pill {
        padding: 4px 6px;
        gap: 4px;
        border-radius: 22px;
    }
    .chat-app-container.is-mobile-preview .wa-textarea {
        font-size: 0.88rem !important;
    }

    /* MODO CELULAR NATIVO (< 992px) */
    @media (max-width: 991.98px) {
        .wa-input-pill {
            padding: 4px 6px;
            gap: 4px;
            border-radius: 22px;
        }
        .wa-textarea {
            font-size: 16px !important; /* Evita zoom automático en iOS */
        }
        .wa-attachment-card {
            width: 100%;
        }
    }
</style>
@endonce

@push('scripts')
<script>
    const chatForm = document.getElementById('chat-form');
    const chatTextarea = document.querySelector('#chat-form textarea[name="body"]');
    const sendBtn = document.getElementById('btn-send-chat');
    const attachmentInput = document.getElementById('file-attachment');
    const previewContainer = document.getElementById('attachment-preview-container');
    const filenameDisplay = document.getElementById('preview-filename');
    const filesizeDisplay = document.getElementById('preview-filesize');
    const thumbBox = document.getElementById('preview-thumb-box');
    const audioRecordingContainer = document.getElementById('audio-recording-container');
    const audioRecordingTime = document.getElementById('audio-recording-time');
    const recordAudioBtn = document.getElementById('btn-record-audio');

    let audioMediaRecorder = null;
    let audioStream = null;
    let audioChunks = [];
    let audioRecordingTimer = null;
    let audioRecordingStartedAt = 0;
    let discardAudioRecording = false;

    const replyContainer = document.getElementById('reply-preview-container');
    const replyInput = document.getElementById('parent-id-input');
    const replyUser = document.getElementById('reply-user-name');
    const replyText = document.getElementById('reply-text-preview');

    function formatFileSize(bytes) {
        if (!bytes) return '';
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function autoResize(el) {
        if (!el) return;
        el.style.height = '36px';
        el.style.height = Math.min(el.scrollHeight, 140) + 'px';
    }

    function setReply(id, user, text) {
        if (!replyInput || !replyContainer) return;
        replyInput.value = id;
        replyUser.innerText = user;
        replyText.innerText = text;
        replyContainer.classList.remove('d-none');
        if (chatTextarea) {
            chatTextarea.placeholder = "Escribe tu respuesta...";
            chatTextarea.focus();
        }
    }

    function cancelReply() {
        if (!replyInput || !replyContainer) return;
        replyInput.value = "";
        replyContainer.classList.add('d-none');
        if (chatTextarea) {
            chatTextarea.placeholder = "Escribe un mensaje";
            autoResize(chatTextarea);
        }
    }

    function handleFileSelect(input) {
        if (input.files && input.files[0]) {
            showPreview(input.files[0]);
        }
    }

    function showPreview(fileOrName) {
        const isFile = (fileOrName instanceof File);
        const name = isFile ? fileOrName.name : String(fileOrName);
        const size = isFile ? formatFileSize(fileOrName.size) : '';

        filenameDisplay.innerText = name;
        if (filesizeDisplay) filesizeDisplay.innerText = size;

        // Miniatura si es imagen o icono por extensión
        if (thumbBox) {
            if (isFile && fileOrName.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    thumbBox.innerHTML = `<img src="${e.target.result}" alt="Vista previa">`;
                };
                reader.readAsDataURL(fileOrName);
            } else {
                const ext = name.split('.').pop().toLowerCase();
                let icon = 'bi-file-earmark-text-fill';
                if (ext === 'pdf') icon = 'bi-file-earmark-pdf-fill';
                else if (['xls', 'xlsx', 'csv'].includes(ext)) icon = 'bi-file-earmark-excel-fill';
                else if (['doc', 'docx'].includes(ext)) icon = 'bi-file-earmark-word-fill';
                thumbBox.innerHTML = `<i class="bi ${icon}"></i>`;
            }
        }

        previewContainer.classList.remove('d-none');
        if (chatTextarea) {
            chatTextarea.placeholder = "Añade un comentario...";
            chatTextarea.focus();
        }
    }

    function removeAttachment() {
        attachmentInput.value = "";
        previewContainer.classList.add('d-none');
        if (thumbBox) thumbBox.innerHTML = '<i class="bi bi-paperclip"></i>';
        if (chatTextarea) {
            chatTextarea.placeholder = "Escribe un mensaje";
        }
    }

    function formatAudioTime(seconds) {
        const minutes = Math.floor(seconds / 60).toString().padStart(2, '0');
        const remainder = Math.floor(seconds % 60).toString().padStart(2, '0');
        return minutes + ':' + remainder;
    }

    function updateAudioRecordingTime() {
        if (!audioRecordingStartedAt) return;
        const seconds = (Date.now() - audioRecordingStartedAt) / 1000;
        if (audioRecordingTime) audioRecordingTime.textContent = formatAudioTime(seconds);
    }

    async function startAudioRecording() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
            window.alert('La grabación de audio no está disponible en este navegador.');
            return;
        }

        try {
            audioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            const mimeTypes = [
                'audio/webm;codecs=opus',
                'audio/ogg;codecs=opus',
                'audio/mp4',
                'audio/webm'
            ];
            const mimeType = mimeTypes.find(type => MediaRecorder.isTypeSupported(type)) || '';
            audioMediaRecorder = mimeType
                ? new MediaRecorder(audioStream, { mimeType })
                : new MediaRecorder(audioStream);
            audioChunks = [];
            discardAudioRecording = false;

            audioMediaRecorder.addEventListener('dataavailable', (event) => {
                if (event.data && event.data.size > 0) audioChunks.push(event.data);
            });

            audioMediaRecorder.addEventListener('stop', () => {
                if (audioRecordingTimer) window.clearInterval(audioRecordingTimer);
                audioRecordingTimer = null;

                if (audioStream) {
                    audioStream.getTracks().forEach(track => track.stop());
                    audioStream = null;
                }

                if (audioRecordingContainer) audioRecordingContainer.classList.add('d-none');
                if (recordAudioBtn) recordAudioBtn.disabled = false;

                if (!discardAudioRecording && audioChunks.length > 0) {
                    const chosenMime = audioMediaRecorder.mimeType || 'audio/webm';
                    const extension = chosenMime.includes('mp4') ? 'm4a'
                        : chosenMime.includes('ogg') ? 'ogg'
                        : 'webm';
                    const blob = new Blob(audioChunks, { type: chosenMime });
                    const file = new File([blob], 'audio_' + Date.now() + '.' + extension, { type: chosenMime });
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    attachmentInput.files = dataTransfer.files;
                    showPreview(file);
                }

                audioChunks = [];
                audioMediaRecorder = null;
            });

            audioMediaRecorder.start();
            audioRecordingStartedAt = Date.now();
            audioRecordingTime && (audioRecordingTime.textContent = '00:00');
            audioRecordingContainer?.classList.remove('d-none');
            recordAudioBtn && (recordAudioBtn.disabled = true);
            chatTextarea?.blur();
            audioRecordingTimer = window.setInterval(updateAudioRecordingTime, 500);
        } catch (error) {
            console.error('No se pudo iniciar la grabación de audio:', error);
            window.alert('No se pudo acceder al micrófono. Revisa los permisos del navegador.');
            if (audioStream) {
                audioStream.getTracks().forEach(track => track.stop());
                audioStream = null;
            }
        }
    }

    function stopAudioRecording() {
        if (!audioMediaRecorder || audioMediaRecorder.state === 'inactive') return;
        audioMediaRecorder.stop();
    }

    function cancelAudioRecording() {
        if (!audioMediaRecorder) return;
        discardAudioRecording = true;
        if (audioMediaRecorder.state !== 'inactive') audioMediaRecorder.stop();
    }

    if (chatForm) {
        chatForm.addEventListener('submit', function (e) {
            const hasText = chatTextarea && chatTextarea.value.trim() !== '';
            const hasFile = attachmentInput && attachmentInput.files.length > 0;

            if (!hasText && !hasFile) {
                e.preventDefault();
                chatTextarea?.focus();
                return;
            }

            if (sendBtn) {
                sendBtn.disabled = true;
                sendBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            }
        });
    }

    if (chatTextarea) {
        // Enter para enviar en escritorio / Esc para cancelar respuesta
        chatTextarea.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && replyInput && replyInput.value) {
                cancelReply();
                return;
            }

            if (e.key === 'Enter' && !e.shiftKey) {
                if (window.innerWidth > 991) {
                    e.preventDefault();
                    if (this.value.trim() !== "" || attachmentInput.files.length > 0) {
                        chatForm.requestSubmit ? chatForm.requestSubmit() : chatForm.submit();
                    }
                }
            }
        });

        // Pegar imágenes desde el portapapeles (Ctrl + V)
        chatTextarea.addEventListener('paste', function (e) {
            const items = (e.clipboardData || e.originalEvent?.clipboardData)?.items;
            if (!items) return;

            for (let i = 0; i < items.length; i++) {
                const item = items[i];
                if (item.kind === 'file') {
                    const blob = item.getAsFile();
                    if (!blob) continue;
                    const ext = (blob.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
                    const file = new File([blob], "img_" + Date.now() + "." + ext, { type: blob.type });
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    attachmentInput.files = dataTransfer.files;
                    showPreview(file);
                    break;
                }
            }
        });
    }
</script>
@endpush
