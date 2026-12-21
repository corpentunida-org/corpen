{{-- View file: resources/views/interactions/chat/conversations/_modal_invite.blade.php --}}
@php
    $usuariosDisponibles = \App\Models\User::orderBy('name', 'asc')->get();
    $rolesDisponibles = \App\Models\Interacciones\IntRole::orderBy('name', 'asc')->get();
    $existingParticipantIds = isset($activeConversation)
        ? $activeConversation->participants->pluck('user_id')->map(fn($id) => (int) $id)->toArray()
        : [];
@endphp

@once
<style>
    #modalInviteUsers .modal-content {
        border-radius: 16px;
        border: 1px solid #e9edef;
        box-shadow: 0 18px 45px rgba(11, 20, 26, 0.16);
        overflow: hidden;
        background-color: #ffffff;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    /* Tirador superior (solo visible en celular) */
    #modalInviteUsers .wa-sheet-handle {
        display: none;
        width: 38px;
        height: 4px;
        border-radius: 999px;
        background-color: #d1d7db;
        margin: 10px auto 2px;
    }

    #modalInviteUsers .wa-modal-header {
        background-color: #ffffff;
        border-bottom: 1px solid #e9edef;
        padding: 1rem 1.35rem;
    }

    #modalInviteUsers .wa-modal-icon {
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

    #modalInviteUsers .wa-close-btn {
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

    #modalInviteUsers .wa-close-btn:hover {
        background-color: #f0f2f5;
        color: #111b21;
    }

    /* Select2 integrado a WhatsApp */
    #modalInviteUsers .select2-container--bootstrap5 .select2-selection--single,
    #modalInviteUsers .select2-container--default .select2-selection--single {
        background-color: #f0f2f5 !important;
        border: 1px solid transparent !important;
        border-radius: 10px !important;
        min-height: 42px !important;
        padding: 6px 12px !important;
        display: flex !important;
        align-items: center !important;
    }

    #modalInviteUsers .select2-container--open .select2-selection--single {
        background-color: #ffffff !important;
        border-color: #1daa61 !important;
        box-shadow: 0 0 0 3px rgba(29, 170, 97, 0.12) !important;
    }

    #modalInviteUsers .select2-dropdown {
        border: 1px solid #e9edef !important;
        border-radius: 12px !important;
        box-shadow: 0 10px 28px rgba(11, 20, 26, 0.12) !important;
        overflow: hidden;
    }

    #modalInviteUsers .select2-results__option--highlighted,
    #modalInviteUsers .select2-results__option--selected {
        background-color: #e7f8ef !important;
        color: #15803d !important;
    }

    #modalInviteUsers .wa-invite-box {
        background-color: #f7f8fa;
        border: 1px solid #e9edef;
        border-radius: 12px;
        padding: 12px;
        min-height: 115px;
        max-height: 270px;
        overflow-y: auto;
    }

    #modalInviteUsers .wa-invite-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background-color: #ffffff;
        border: 1px solid #e9edef;
        border-radius: 10px;
        padding: 8px 12px;
        margin-bottom: 8px;
        transition: border-color 0.15s ease;
    }

    #modalInviteUsers .wa-invite-row:last-child {
        margin-bottom: 0;
    }

    #modalInviteUsers .wa-invite-row:hover {
        border-color: #d1d7db;
    }

    #modalInviteUsers .wa-invite-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background-color: #e7f8ef;
        color: #15803d;
        font-weight: 700;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    #modalInviteUsers .wa-role-select {
        background-color: #f0f2f5;
        border: 1px solid transparent;
        border-radius: 8px;
        color: #111b21;
        font-size: 0.82rem;
        width: 155px;
    }

    #modalInviteUsers .wa-role-select:focus {
        background-color: #ffffff;
        border-color: #1daa61;
        box-shadow: 0 0 0 3px rgba(29, 170, 97, 0.12);
    }

    #modalInviteUsers .wa-remove-invite-btn {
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

    #modalInviteUsers .wa-remove-invite-btn:hover {
        background-color: #fee2e2;
        color: #dc2626;
    }

    #modalInviteUsers .btn-wa-primary {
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

    #modalInviteUsers .btn-wa-primary:hover {
        background-color: #178f52;
        border-color: #178f52;
        color: #ffffff;
    }

    #modalInviteUsers .btn-wa-primary:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }

    #modalInviteUsers .btn-wa-light {
        background-color: #f0f2f5;
        color: #54656f;
        border: none;
        border-radius: 999px;
        font-weight: 600;
        font-size: 0.88rem;
        padding: 0.62rem 1.35rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    #modalInviteUsers .btn-wa-light:hover {
        background-color: #e2e6ea;
        color: #111b21;
    }

    /* =========================================================
       MODO CELULAR: BOTTOM SHEET NATIVO TIPO WHATSAPP (< 576px)
       ========================================================= */
    @media (max-width: 575.98px) {
        #modalInviteUsers .modal-dialog {
            margin: 0;
            max-width: 100%;
            min-height: 100%;
            align-items: flex-end;
        }

        #modalInviteUsers .modal-content {
            border-radius: 20px 20px 0 0;
            border-bottom: none;
            border-left: none;
            border-right: none;
            max-height: 92dvh;
            display: flex;
            flex-direction: column;
        }

        #modalInviteUsers .wa-sheet-handle {
            display: block;
        }

        #modalInviteUsers .wa-modal-header {
            padding: 0.75rem 1.15rem 0.9rem;
        }

        #modalInviteUsers .modal-body {
            padding: 1.1rem !important;
            overflow-y: auto;
        }

        #modalInviteUsers .wa-role-select {
            font-size: 16px; /* Evita zoom automático en iOS */
            width: 100%;
        }

        #modalInviteUsers .wa-invite-row {
            flex-direction: column;
            align-items: stretch;
        }

        #modalInviteUsers .modal-footer {
            padding: 0.75rem 1.15rem calc(1rem + env(safe-area-inset-bottom)) !important;
            flex-direction: column-reverse;
            gap: 8px !important;
        }

        #modalInviteUsers .modal-footer .btn {
            width: 100%;
            margin: 0 !important;
            padding: 0.75rem 1rem;
        }
    }
</style>
@endonce

<div class="modal fade" id="modalInviteUsers" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-600px">
        <div class="modal-content">
            <div class="wa-sheet-handle" aria-hidden="true"></div>

            <form action="{{ route('interactions.conversations.addParticipants') }}" method="POST" id="form-invite-participants">
                @csrf
                <input type="hidden" name="conversation_id" value="{{ $activeConversation->id ?? '' }}">

                <div class="modal-header wa-modal-header">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <div class="wa-modal-icon">
                            <i class="bi bi-person-plus"></i>
                        </div>
                        <div class="min-w-0">
                            <h5 class="fw-bold mb-0 text-truncate" style="color: #111b21; font-size: 1.02rem;">
                                Invitar a la Sala
                            </h5>
                            <span class="d-block text-truncate" style="color: #667781; font-size: 0.76rem;">
                                Agrega miembros a <strong style="color: #111b21;">{{ $activeConversation->name ?? 'esta sala' }}</strong>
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
                    <div class="mb-4">
                        <label class="form-label fw-semibold fs-7 mb-2" style="color: #111b21;">
                            Buscar y seleccionar colaborador
                        </label>
                        <select class="form-select" id="select-invite-participant" data-control="select2">
                            <option value="">Escribe un nombre...</option>
                            @foreach($usuariosDisponibles as $user)
                                @if($user->id !== auth()->id() && !in_array((int) $user->id, $existingParticipantIds, true))
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div class="wa-invite-box scroll-clean">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.04em; color: #667781;">
                                Invitados preparados
                            </span>
                            <span id="invite-count-badge"
                                  class="badge rounded-pill"
                                  style="background-color: #e7f8ef; color: #15803d; font-size: 0.72rem;">
                                0
                            </span>
                        </div>

                        <div id="invite-list-container">
                            <div class="text-center py-5" id="empty-invite-msg" style="color: #8696a0;">
                                <i class="bi bi-people fs-2 d-block mb-2 opacity-75"></i>
                                <span class="fs-8">Selecciona usuarios arriba para asignarlos a la sala</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 px-6 pt-0 pb-5 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-wa-light" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-wa-primary" id="btn-submit-invites">
                        <i class="bi bi-check2 fs-5"></i>
                        <span>Confirmar Invitaciones</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        let inviteIndex = 0;
        const $modal = $('#modalInviteUsers');
        const $select = $('#select-invite-participant');
        const form = document.getElementById('form-invite-participants');
        const submitBtn = document.getElementById('btn-submit-invites');

        const rolesOptions = `
            <option value="">Asignar rol...</option>
            @foreach($rolesDisponibles as $rol)
                <option value="{{ $rol->id }}">{{ $rol->name }}</option>
            @endforeach
        `;

        const updateInviteCount = () => {
            const total = $('.invite-row').length;
            $('#invite-count-badge').text(total);
            $('#empty-invite-msg').toggle(total === 0);
        };

        // Inicializar Select2 una sola vez al abrir
        $modal.on('shown.bs.modal', function () {
            if (!$select.hasClass('select2-hidden-accessible')) {
                $select.select2({
                    dropdownParent: $modal,
                    placeholder: "Buscar usuarios...",
                    allowClear: true,
                    width: '100%'
                });
            }
        });

        // Agregar usuario seleccionado
        $select.on('select2:select', function (e) {
            const userId = e.params.data.id;
            const userName = e.params.data.text;

            if (!userId || $(`#invite-row-${userId}`).length > 0) {
                $(this).val(null).trigger('change');
                return;
            }

            const initial = userName.trim().substring(0, 1).toUpperCase();
            const safeName = $('<div>').text(userName).html();

            const rowHtml = `
                <div class="wa-invite-row invite-row" id="invite-row-${userId}">
                    <div class="d-flex align-items-center min-w-0 flex-grow-1">
                        <div class="wa-invite-avatar me-3">${initial}</div>
                        <div class="fw-semibold fs-7 text-truncate" style="color: #111b21;" title="${safeName}">
                            ${safeName}
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <input type="hidden" name="participants[${inviteIndex}][user_id]" value="${userId}">
                        <select class="form-select form-select-sm wa-role-select" name="participants[${inviteIndex}][role_id]" required>
                            ${rolesOptions}
                        </select>
                        <button type="button" class="wa-remove-invite-btn remove-invite" data-id="${userId}" title="Quitar" aria-label="Quitar invitado">
                            <i class="bi bi-x-lg" style="font-size: 0.78rem;"></i>
                        </button>
                    </div>
                </div>
            `;

            $('#invite-list-container').append(rowHtml);
            inviteIndex++;
            updateInviteCount();
            $(this).val(null).trigger('change');
        });

        // Quitar usuario de la lista
        $(document).on('click', '.remove-invite', function () {
            const userId = $(this).data('id');
            $(`#invite-row-${userId}`).remove();
            updateInviteCount();
        });

        // Validación y bloqueo contra doble envío
        form?.addEventListener('submit', function (e) {
            const rows = form.querySelectorAll('.invite-row');
            if (rows.length === 0) {
                e.preventDefault();
                $select.select2('open');
                return;
            }

            const missingRole = Array.from(form.querySelectorAll('.wa-role-select')).some(sel => !sel.value);
            if (missingRole) {
                e.preventDefault();
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Invitando...</span>';
            }
        });

        // Limpiar al cerrar
        $modal.on('hidden.bs.modal', function () {
            $select.val(null).trigger('change');
            $('.invite-row').remove();
            inviteIndex = 0;
            updateInviteCount();
            form?.reset();
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-check2 fs-5"></i><span>Confirmar Invitaciones</span>';
            }
        });
    });
</script>
@endpush
