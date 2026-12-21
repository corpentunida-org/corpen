{{-- View file: resources/views/interactions/chat/conversations/_modal_context.blade.php --}}
@php
    $usuariosDisponibles = \App\Models\User::orderBy('name', 'asc')->get();
    $rolesDisponibles = \App\Models\Interacciones\IntRole::orderBy('name', 'asc')->get();
@endphp

@once
<style>
    #modalContextChat .modal-content {
        border-radius: 16px;
        border: 1px solid #e9edef;
        box-shadow: 0 18px 45px rgba(11, 20, 26, 0.16);
        overflow: hidden;
        background-color: #ffffff;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    /* Tirador superior (solo visible en celular) */
    #modalContextChat .wa-sheet-handle {
        display: none;
        width: 38px;
        height: 4px;
        border-radius: 999px;
        background-color: #d1d7db;
        margin: 10px auto 2px;
    }

    #modalContextChat .wa-modal-header {
        background-color: #ffffff;
        border-bottom: 1px solid #e9edef;
        padding: 1rem 1.35rem;
    }

    #modalContextChat .wa-modal-icon {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background-color: #e7f8ef;
        color: #15803d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    #modalContextChat .wa-close-btn {
        width: 34px;
        height: 34px;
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

    #modalContextChat .wa-close-btn:hover {
        background-color: #f0f2f5;
        color: #111b21;
    }

    #modalContextChat .wa-input {
        background-color: #f0f2f5;
        border: 1px solid transparent;
        border-radius: 10px;
        color: #111b21;
        font-size: 0.9rem;
        transition: background-color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }

    #modalContextChat .wa-input::placeholder {
        color: #8696a0;
    }

    #modalContextChat .wa-input:focus {
        background-color: #ffffff;
        border-color: #1daa61;
        box-shadow: 0 0 0 3px rgba(29, 170, 97, 0.12);
    }

    /* Select2 integrado a WhatsApp */
    #modalContextChat .select2-container--bootstrap5 .select2-selection--single,
    #modalContextChat .select2-container--default .select2-selection--single {
        background-color: #f0f2f5 !important;
        border: 1px solid transparent !important;
        border-radius: 10px !important;
        min-height: 42px !important;
        padding: 6px 12px !important;
        display: flex !important;
        align-items: center !important;
    }

    #modalContextChat .select2-container--open .select2-selection--single {
        background-color: #ffffff !important;
        border-color: #1daa61 !important;
        box-shadow: 0 0 0 3px rgba(29, 170, 97, 0.12) !important;
    }

    #modalContextChat .select2-dropdown {
        border: 1px solid #e9edef !important;
        border-radius: 12px !important;
        box-shadow: 0 10px 28px rgba(11, 20, 26, 0.12) !important;
        overflow: hidden;
    }

    #modalContextChat .select2-results__option--highlighted,
    #modalContextChat .select2-results__option--selected {
        background-color: #e7f8ef !important;
        color: #15803d !important;
    }

    /* Tarjetas de visibilidad */
    #modalContextChat .wa-vis-option {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 11px 13px;
        border-radius: 12px;
        border: 1px solid #e9edef;
        background-color: #ffffff;
        cursor: pointer;
        transition: border-color 0.18s ease, background-color 0.18s ease;
    }

    #modalContextChat .wa-vis-option:hover {
        background-color: #f8fafc;
    }

    #modalContextChat .wa-vis-option:has(input:checked) {
        border-color: #1daa61;
        background-color: #f4fcf7;
    }

    #modalContextChat .wa-vis-option .form-check-input:checked {
        background-color: #1daa61;
        border-color: #1daa61;
    }

    /* Caja de participantes */
    #modalContextChat .wa-participants-box {
        background-color: #f7f8fa;
        border: 1px solid #e9edef;
        border-radius: 12px;
        padding: 10px;
        min-height: 92px;
        max-height: 220px;
        overflow-y: auto;
    }

    #modalContextChat .wa-participant-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background-color: #ffffff;
        border: 1px solid #e9edef;
        border-radius: 10px;
        padding: 8px 12px;
        margin-bottom: 8px;
    }

    #modalContextChat .wa-participant-card:last-child {
        margin-bottom: 0;
    }

    #modalContextChat .wa-participant-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background-color: #e7f8ef;
        color: #15803d;
        font-weight: 700;
        font-size: 0.82rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    #modalContextChat .wa-role-select {
        background-color: #f0f2f5;
        border: 1px solid transparent;
        border-radius: 8px;
        color: #111b21;
        font-size: 0.82rem;
        width: 145px;
    }

    #modalContextChat .wa-role-select:focus {
        background-color: #ffffff;
        border-color: #1daa61;
        box-shadow: 0 0 0 3px rgba(29, 170, 97, 0.12);
    }

    #modalContextChat .wa-remove-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #667781;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    #modalContextChat .wa-remove-btn:hover {
        background-color: #fee2e2;
        color: #dc2626;
    }

    /* Bloque de vinculación opcional */
    #modalContextChat .wa-link-box {
        background-color: #f7f8fa;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        padding: 13px;
    }

    #modalContextChat .btn-wa-primary {
        background-color: #1daa61;
        border: 1px solid #1daa61;
        color: #ffffff;
        border-radius: 999px;
        font-weight: 600;
        font-size: 0.88rem;
        padding: 0.62rem 1.5rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: background-color 0.18s ease, transform 0.12s ease;
    }

    #modalContextChat .btn-wa-primary:hover {
        background-color: #178f52;
        border-color: #178f52;
        color: #ffffff;
    }

    #modalContextChat .btn-wa-primary:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }

    #modalContextChat .btn-wa-light {
        background-color: #f0f2f5;
        color: #54656f;
        border: none;
        border-radius: 999px;
        font-weight: 600;
        font-size: 0.88rem;
        padding: 0.62rem 1.35rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    #modalContextChat .btn-wa-light:hover {
        background-color: #e2e6ea;
        color: #111b21;
    }

    /* =========================================================
       MODO CELULAR: BOTTOM SHEET NATIVO TIPO WHATSAPP (< 576px)
       ========================================================= */
    @media (max-width: 575.98px) {
        #modalContextChat .modal-dialog {
            margin: 0;
            max-width: 100%;
            min-height: 100%;
            align-items: flex-end;
        }

        #modalContextChat .modal-content {
            border-radius: 20px 20px 0 0;
            border-bottom: none;
            border-left: none;
            border-right: none;
            max-height: 92dvh;
            display: flex;
            flex-direction: column;
        }

        #modalContextChat .wa-sheet-handle {
            display: block;
        }

        #modalContextChat .wa-modal-header {
            padding: 0.75rem 1.15rem 0.9rem;
        }

        #modalContextChat .modal-body {
            padding: 1.1rem !important;
            overflow-y: auto;
        }

        #modalContextChat .wa-input,
        #modalContextChat .wa-role-select {
            font-size: 16px; /* Evita zoom automático en iOS */
        }

        #modalContextChat .wa-participant-card {
            flex-direction: column;
            align-items: stretch;
        }

        #modalContextChat .wa-role-select {
            width: 100%;
        }

        #modalContextChat .modal-footer {
            padding: 0.75rem 1.15rem calc(1rem + env(safe-area-inset-bottom)) !important;
            flex-direction: column-reverse;
            gap: 8px !important;
        }

        #modalContextChat .modal-footer .btn {
            width: 100%;
            margin: 0 !important;
            padding: 0.75rem 1rem;
        }
    }
</style>
@endonce

<div class="modal fade" id="modalContextChat" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-600px">
        <div class="modal-content">
            <div class="wa-sheet-handle" aria-hidden="true"></div>

            <form action="{{ route('interactions.conversations.storeContextual') }}" method="POST" id="form-create-room">
                @csrf
                <input type="hidden" name="workspace_id" value="{{ $activeWorkspace->id }}">

                <div class="modal-header wa-modal-header">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <div class="wa-modal-icon">
                            <i class="bi bi-chat-square-text"></i>
                        </div>
                        <div class="min-w-0">
                            <h5 class="fw-bold mb-0 text-truncate" style="color: #111b21; font-size: 1.02rem;">
                                Nueva Sala
                            </h5>
                            <span class="d-block text-truncate" style="color: #667781; font-size: 0.76rem;">
                                Crea un canal dentro de este espacio de trabajo
                            </span>
                        </div>
                    </div>

                    <button type="button"
                            class="wa-close-btn flex-shrink-0"
                            data-bs-dismiss="modal"
                            aria-label="Cerrar">
                        <i class="bi bi-x-lg fs-6"></i>
                    </button>
                </div>

                <div class="modal-body px-6 py-5">
                    {{-- Nombre --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold fs-7 mb-2" style="color: #111b21;">
                            Nombre de la Sala <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control wa-input"
                               name="name"
                               placeholder="Ej: Revisión de Casos #102"
                               maxlength="120"
                               autocomplete="off"
                               required>
                    </div>

                    {{-- Visibilidad --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold fs-7 mb-2" style="color: #111b21;">Visibilidad</label>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="wa-vis-option mb-0" for="vis_internal">
                                    <input class="form-check-input mt-0 flex-shrink-0"
                                           type="radio"
                                           name="visibility"
                                           value="internal"
                                           id="vis_internal"
                                           checked />
                                    <div class="min-w-0">
                                        <span class="fw-bold d-block fs-7" style="color: #111b21;">
                                            <i class="bi bi-lock me-1 text-muted"></i>Privada
                                        </span>
                                        <span class="fs-8 d-block" style="color: #667781;">Solo invitados pueden verla</span>
                                    </div>
                                </label>
                            </div>
                            <div class="col-sm-6">
                                <label class="wa-vis-option mb-0" for="vis_external">
                                    <input class="form-check-input mt-0 flex-shrink-0"
                                           type="radio"
                                           name="visibility"
                                           value="external"
                                           id="vis_external" />
                                    <div class="min-w-0">
                                        <span class="fw-bold d-block fs-7" style="color: #111b21;">
                                            <i class="bi bi-globe2 me-1 text-muted"></i>Pública
                                        </span>
                                        <span class="fs-8 d-block" style="color: #667781;">Abierta para todo el equipo</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Invitar miembros --}}
                    <div class="mb-4 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label fw-semibold fs-7 mb-0" style="color: #111b21;">
                                <i class="bi bi-person-plus me-1" style="color: #1daa61;"></i> Invitar Miembros
                            </label>
                            <span id="context-participants-count"
                                  class="badge rounded-pill"
                                  style="background-color: #e7f8ef; color: #15803d; font-size: 0.72rem;">
                                0
                            </span>
                        </div>

                        <div class="mb-3">
                            <select class="form-select" id="select-add-participant" data-control="select2">
                                <option value="">Buscar usuario...</option>
                                @foreach($usuariosDisponibles as $user)
                                    @if($user->id !== auth()->id())
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div id="participants-container" class="wa-participants-box scroll-clean">
                            <div class="text-center py-4" id="empty-participants-msg" style="color: #8696a0;">
                                <i class="bi bi-people fs-3 d-block mb-1 opacity-75"></i>
                                <span class="fs-8">No hay invitados aún</span>
                            </div>
                        </div>
                    </div>

                    {{-- Vincular registro opcional --}}
                    <div class="wa-link-box">
                        <label class="fw-bold text-uppercase d-block mb-2"
                               style="font-size: 0.72rem; letter-spacing: 0.04em; color: #54656f;">
                            <i class="bi bi-link-45deg me-1"></i> Vincular Registro (Opcional)
                        </label>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <select class="form-select form-select-sm wa-input" name="chatable_type">
                                    <option value="">No vincular</option>
                                    <option value="App\Models\Interacciones\IntSeguimiento">Seguimiento</option>
                                    <option value="App\Models\Interacciones\Interaction">Interacción</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <input type="number"
                                       class="form-control form-control-sm wa-input"
                                       name="chatable_id"
                                       placeholder="ID del registro">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 px-6 pt-0 pb-5 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-wa-light" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-wa-primary" id="btn-submit-room">
                        <i class="bi bi-check2 fs-5"></i>
                        <span>Crear Sala</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        let participantIndex = 0;
        const $modal = $('#modalContextChat');
        const $select = $('#select-add-participant');
        const form = document.getElementById('form-create-room');
        const submitBtn = document.getElementById('btn-submit-room');

        const rolesHtml = `
            <option value="">Rol...</option>
            @foreach($rolesDisponibles as $rol)
                <option value="{{ $rol->id }}">{{ $rol->name }}</option>
            @endforeach
        `;

        const updateCount = () => {
            const total = $('.participant-row').length;
            $('#context-participants-count').text(total);
            $('#empty-participants-msg').toggle(total === 0);
        };

        $modal.on('shown.bs.modal', function () {
            if (!$select.hasClass('select2-hidden-accessible')) {
                $select.select2({
                    dropdownParent: $modal,
                    placeholder: "Buscar y agregar usuario...",
                    allowClear: true,
                    width: '100%'
                });
            }
        });

        $select.on('select2:select', function (e) {
            const userId = e.params.data.id;
            const userName = e.params.data.text;

            if (!userId || $(`#participant-row-${userId}`).length > 0) {
                $(this).val(null).trigger('change');
                return;
            }

            const initial = userName.trim().substring(0, 1).toUpperCase();
            const safeName = $('<div>').text(userName).html();

            const rowHtml = `
                <div class="wa-participant-card participant-row" id="participant-row-${userId}">
                    <div class="d-flex align-items-center min-w-0 flex-grow-1">
                        <div class="wa-participant-avatar me-3">${initial}</div>
                        <div class="fw-semibold fs-7 text-truncate" style="color: #111b21;" title="${safeName}">
                            ${safeName}
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <input type="hidden" name="participants[${participantIndex}][user_id]" value="${userId}">
                        <select class="form-select form-select-sm wa-role-select" name="participants[${participantIndex}][role_id]" required>
                            ${rolesHtml}
                        </select>
                        <button type="button" class="wa-remove-btn btn-remove-participant" data-id="${userId}" title="Quitar" aria-label="Quitar invitado">
                            <i class="bi bi-x-lg" style="font-size: 0.78rem;"></i>
                        </button>
                    </div>
                </div>
            `;

            $('#participants-container').append(rowHtml);
            participantIndex++;
            updateCount();
            $(this).val(null).trigger('change');
        });

        $(document).on('click', '.btn-remove-participant', function () {
            const userId = $(this).data('id');
            $(`#participant-row-${userId}`).remove();
            updateCount();
        });

        form?.addEventListener('submit', function (e) {
            const missingRole = Array.from(form.querySelectorAll('.wa-role-select')).some(sel => !sel.value);
            if (missingRole) {
                e.preventDefault();
                return;
            }
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Creando...</span>';
            }
        });

        $modal.on('hidden.bs.modal', function () {
            $select.val(null).trigger('change');
            $('.participant-row').remove();
            participantIndex = 0;
            updateCount();
            form?.reset();
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-check2 fs-5"></i><span>Crear Sala</span>';
            }
        });
    });
</script>
@endpush
