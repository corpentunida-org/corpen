{{-- View file: resources/views/interactions/chat/workspaces/_modal_create.blade.php --}}
@php
    $areasDisponibles = \App\Models\Archivo\GdoArea::active()->orderBy('nombre', 'asc')->get();
@endphp

@once
<style>
    #modalCreateWorkspace .modal-content {
        border-radius: 16px;
        border: 1px solid #e9edef;
        box-shadow: 0 18px 45px rgba(11, 20, 26, 0.16);
        overflow: hidden;
        background-color: #ffffff;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    /* Tirador superior (solo visible en celular) */
    #modalCreateWorkspace .wa-sheet-handle {
        display: none;
        width: 38px;
        height: 4px;
        border-radius: 999px;
        background-color: #d1d7db;
        margin: 10px auto 2px;
    }

    #modalCreateWorkspace .wa-modal-header {
        background-color: #ffffff;
        border-bottom: 1px solid #e9edef;
        padding: 1rem 1.35rem;
    }

    #modalCreateWorkspace .wa-modal-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background-color: #e7f8ef;
        color: #15803d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        font-weight: 700;
        flex-shrink: 0;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    #modalCreateWorkspace .wa-close-btn {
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

    #modalCreateWorkspace .wa-close-btn:hover {
        background-color: #f0f2f5;
        color: #111b21;
    }

    #modalCreateWorkspace .wa-label {
        font-size: 0.82rem;
        font-weight: 600;
        color: #111b21;
        margin-bottom: 6px;
        display: block;
    }

    #modalCreateWorkspace .wa-input {
        background-color: #f0f2f5;
        border: 1px solid transparent;
        border-radius: 10px;
        color: #111b21;
        font-size: 0.9rem;
        padding: 10px 14px;
        transition: background-color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }

    #modalCreateWorkspace .wa-input::placeholder {
        color: #8696a0;
    }

    #modalCreateWorkspace .wa-input:focus {
        background-color: #ffffff;
        border-color: #1daa61;
        box-shadow: 0 0 0 3px rgba(29, 170, 97, 0.12);
    }

    /* Select2 estilizado exactamente como WhatsApp */
    #modalCreateWorkspace .select2-container--bootstrap5 .select2-selection--single,
    #modalCreateWorkspace .select2-container--default .select2-selection--single {
        background-color: #f0f2f5 !important;
        border: 1px solid transparent !important;
        border-radius: 10px !important;
        min-height: 42px !important;
        padding: 6px 12px !important;
        display: flex !important;
        align-items: center !important;
    }

    #modalCreateWorkspace .select2-container--open .select2-selection--single {
        background-color: #ffffff !important;
        border-color: #1daa61 !important;
        box-shadow: 0 0 0 3px rgba(29, 170, 97, 0.12) !important;
    }

    #modalCreateWorkspace .select2-dropdown {
        border: 1px solid #e9edef !important;
        border-radius: 12px !important;
        box-shadow: 0 10px 28px rgba(11, 20, 26, 0.12) !important;
        overflow: hidden;
    }

    #modalCreateWorkspace .select2-results__option--highlighted,
    #modalCreateWorkspace .select2-results__option--selected {
        background-color: #e7f8ef !important;
        color: #15803d !important;
    }

    /* Botones */
    #modalCreateWorkspace .btn-wa-primary {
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

    #modalCreateWorkspace .btn-wa-primary:hover {
        background-color: #178f52;
        border-color: #178f52;
        color: #ffffff;
    }

    #modalCreateWorkspace .btn-wa-primary:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }

    #modalCreateWorkspace .btn-wa-light {
        background-color: #f0f2f5;
        color: #54656f;
        border: none;
        border-radius: 999px;
        font-weight: 600;
        font-size: 0.88rem;
        padding: 0.62rem 1.35rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    #modalCreateWorkspace .btn-wa-light:hover {
        background-color: #e2e6ea;
        color: #111b21;
    }

    /* =========================================================
       MODO CELULAR: BOTTOM SHEET NATIVO TIPO WHATSAPP (< 576px)
       ========================================================= */
    @media (max-width: 575.98px) {
        #modalCreateWorkspace .modal-dialog {
            margin: 0;
            max-width: 100%;
            min-height: 100%;
            align-items: flex-end;
        }

        #modalCreateWorkspace .modal-content {
            border-radius: 20px 20px 0 0;
            border-bottom: none;
            border-left: none;
            border-right: none;
            max-height: 92dvh;
            display: flex;
            flex-direction: column;
        }

        #modalCreateWorkspace .wa-sheet-handle {
            display: block;
        }

        #modalCreateWorkspace .wa-modal-header {
            padding: 0.75rem 1.15rem 0.9rem;
        }

        #modalCreateWorkspace .modal-body {
            padding: 1.15rem !important;
            overflow-y: auto;
        }

        #modalCreateWorkspace .wa-input {
            font-size: 16px; /* Evita zoom automático en iOS */
        }

        #modalCreateWorkspace .modal-footer {
            padding: 0.75rem 1.15rem calc(1rem + env(safe-area-inset-bottom)) !important;
            flex-direction: column-reverse;
            gap: 8px !important;
        }

        #modalCreateWorkspace .modal-footer .btn {
            width: 100%;
            margin: 0 !important;
            padding: 0.75rem 1rem;
        }
    }
</style>
@endonce

<div class="modal fade" id="modalCreateWorkspace" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-500px">
        <div class="modal-content">

            <div class="wa-sheet-handle" aria-hidden="true"></div>

            <form action="{{ route('interactions.workspaces.store') }}" method="POST" id="form-create-workspace">
                @csrf

                <div class="modal-header wa-modal-header">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <div class="wa-modal-avatar" id="workspace-avatar-preview">
                            <i class="bi bi-diagram-3"></i>
                        </div>
                        <div class="min-w-0">
                            <h5 class="fw-bold mb-0 text-truncate" style="color: #111b21; font-size: 1.02rem;">
                                Nuevo Espacio de Trabajo
                            </h5>
                            <span class="d-block text-truncate" style="color: #667781; font-size: 0.76rem;">
                                Organiza canales por departamento o proyecto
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
                    {{-- Nombre del espacio --}}
                    <div class="mb-4">
                        <label class="wa-label" for="workspace-name-input">
                            Nombre del Espacio <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="workspace-name-input"
                               class="form-control wa-input"
                               name="name"
                               placeholder="Ej: Programación, Soporte, Inventario..."
                               maxlength="100"
                               autocomplete="off"
                               required>
                    </div>

                    {{-- Área / Departamento --}}
                    <div class="mb-4">
                        <label class="wa-label" for="workspace-area-select">
                            Área / Departamento <span class="text-danger">*</span>
                        </label>
                        <select class="form-select wa-input"
                                id="workspace-area-select"
                                name="area_id"
                                data-control="select2"
                                data-placeholder="Selecciona un departamento..."
                                required>
                            <option value=""></option>
                            @foreach($areasDisponibles as $area)
                                <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="mt-1" style="color: #667781; font-size: 0.75rem;">
                            Vincular un área permite segmentar los permisos del equipo.
                        </div>
                    </div>

                    {{-- Descripción --}}
                    <div class="mb-1">
                        <label class="wa-label" for="workspace-desc-input">
                            Descripción <span class="fw-normal" style="color: #8696a0;">(Opcional)</span>
                        </label>
                        <textarea class="form-control wa-input"
                                  id="workspace-desc-input"
                                  name="description"
                                  rows="3"
                                  placeholder="¿Cuál es el objetivo de este espacio de trabajo?"></textarea>
                    </div>
                </div>

                <div class="modal-footer border-0 px-6 pt-0 pb-5 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-wa-light" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-wa-primary" id="btn-submit-workspace">
                        <i class="bi bi-check2 fs-5"></i>
                        <span>Crear Espacio</span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const $modal = $('#modalCreateWorkspace');
        const form = document.getElementById('form-create-workspace');
        const nameInput = document.getElementById('workspace-name-input');
        const $areaSelect = $('#workspace-area-select');
        const avatarPreview = document.getElementById('workspace-avatar-preview');
        const submitBtn = document.getElementById('btn-submit-workspace');

        // Misma lógica visual de iconos y colores que _sidebar_list.blade.php
        const updateAvatarPreview = () => {
            if (!avatarPreview) return;
            const nameVal = (nameInput?.value || '').trim();
            const areaText = ($areaSelect.find('option:selected').text() || '').trim();
            const keyText = (nameVal + ' ' + areaText).toLowerCase();

            let icon = null;
            let bg = '#e7f8ef';
            let color = '#15803d';

            if (keyText.includes('program') || keyText.includes('dev') || keyText.includes('desarroll')) {
                icon = 'bi-code-slash';
                bg = '#E0F2FE';
                color = '#0369A1';
            } else if (keyText.includes('soporte') || keyText.includes('help') || keyText.includes('mesa')) {
                icon = 'bi-headset';
                bg = '#DCFCE7';
                color = '#15803D';
            } else if (keyText.includes('chat') || keyText.includes('interacc') || keyText.includes('comunic')) {
                icon = 'bi-chat-dots-fill';
                bg = '#E7F8EF';
                color = '#1DAA61';
            } else if (keyText.includes('invent') || keyText.includes('almacen') || keyText.includes('stock')) {
                icon = 'bi-box-seam';
                bg = '#FEF3C7';
                color = '#B45309';
            }

            avatarPreview.style.backgroundColor = bg;
            avatarPreview.style.color = color;

            if (icon) {
                avatarPreview.innerHTML = `<i class="bi ${icon}"></i>`;
            } else if (nameVal) {
                avatarPreview.textContent = nameVal.charAt(0).toUpperCase();
            } else {
                avatarPreview.innerHTML = '<i class="bi bi-diagram-3"></i>';
            }
        };

        // 1. Inicializar Select2 sin duplicados y enfocar input en escritorio
        $modal.on('shown.bs.modal', function () {
            if (!$areaSelect.hasClass('select2-hidden-accessible')) {
                $areaSelect.select2({
                    dropdownParent: $modal,
                    minimumResultsForSearch: 5,
                    width: '100%'
                });
            }
            if (window.innerWidth >= 768 && nameInput) {
                nameInput.focus();
            }
        });

        // 2. Vista previa en vivo al escribir nombre o elegir área
        nameInput?.addEventListener('input', updateAvatarPreview);
        $areaSelect.on('change', updateAvatarPreview);

        // 3. Evitar doble envío
        form?.addEventListener('submit', function () {
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creando...';
            }
        });

        // 4. Limpiar estado completo al cerrar
        $modal.on('hidden.bs.modal', function () {
            form?.reset();
            $areaSelect.val(null).trigger('change');
            updateAvatarPreview();
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-check2 fs-5"></i><span>Crear Espacio</span>';
            }
        });
    });
</script>
@endpush
