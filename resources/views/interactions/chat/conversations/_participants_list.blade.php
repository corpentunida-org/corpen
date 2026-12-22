{{-- View file: resources/views/interactions/chat/conversations/_participants_list.blade.php --}}
@php
    $currentUserId = auth()->id();
    $me = $participants->where('user_id', $currentUserId)->first();
    $isAdmin = ($me && optional($me->role)->slug === 'admin');
    $participantsTitle = $activeConversation->type === 'private'
        ? 'Participantes del mensaje directo'
        : 'Miembros de la sala';

    $sortedParticipants = $participants->sortBy(function ($p) use ($currentUserId) {
        if ((int) $p->user_id === (int) $currentUserId) {
            return '0_' . ($p->user->name ?? '');
        }
        $roleRank = (optional($p->role)->slug === 'admin') ? '1' : '2';
        return $roleRank . '_' . strtolower($p->user->name ?? 'Usuario');
    });

    $avatarPalette = [
        ['bg' => '#e0f2fe', 'color' => '#0369a1'],
        ['bg' => '#f3e8ff', 'color' => '#6d28d9'],
        ['bg' => '#fef3c7', 'color' => '#b45309'],
        ['bg' => '#ffe4e6', 'color' => '#be123c'],
        ['bg' => '#e0e7ff', 'color' => '#4338ca'],
    ];
@endphp

<div class="wa-participants-section">
    {{-- Encabezado --}}
    <div class="d-flex align-items-center justify-content-between mb-2 px-1">
        <span class="wa-participants-title">
            {{ $participantsTitle }}
        </span>
        <span class="wa-participants-count">
            {{ $participants->count() }}
        </span>
    </div>

    {{-- Buscador rápido (solo si hay más de 5 miembros) --}}
    @if($participants->count() > 5)
        <div class="wa-participants-search mb-2">
            <i class="bi bi-search"></i>
            <input type="text"
                   class="wa-participant-filter-input"
                   placeholder="Filtrar miembro o rol..."
                   autocomplete="off" />
        </div>
    @endif

    {{-- Lista de participantes --}}
    <div class="wa-participants-list">
        @forelse($sortedParticipants as $participant)
            @php
                $isItMe = (int) $participant->user_id === (int) $currentUserId;
                $isParticipantAdmin = (optional($participant->role)->slug === 'admin');
                $userName = $participant->user->name ?? 'Usuario';
                $roleName = $participant->role->name ?? 'Miembro';
                $initial = strtoupper(mb_substr(trim($userName), 0, 1));
                $palette = $avatarPalette[abs((int) $participant->user_id) % count($avatarPalette)];
            @endphp

            <div class="wa-participant-row"
                 data-search="{{ strtolower($userName . ' ' . $roleName) }}">
                <div class="d-flex align-items-center min-w-0 flex-grow-1">
                    {{-- Avatar circular --}}
                    <div class="wa-participant-avatar {{ $isItMe ? 'is-me' : '' }}"
                         style="{{ $isItMe ? '' : 'background-color:' . $palette['bg'] . ';color:' . $palette['color'] . ';' }}">
                        {{ $initial }}
                    </div>

                    {{-- Nombre y Rol --}}
                    <div class="d-flex flex-column min-w-0 ms-3">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="wa-participant-name text-truncate" title="{{ $userName }}">
                                {{ $userName }}
                            </span>
                            @if($isItMe)
                                <span class="wa-badge-me">Tú</span>
                            @endif
                        </div>

                        <div class="mt-1">
                            <span class="wa-role-badge {{ $isParticipantAdmin ? 'is-admin' : '' }}">
                                @if($isParticipantAdmin)
                                    <i class="bi bi-star-fill me-1" style="font-size: 0.6rem;"></i>
                                @endif
                                {{ $roleName }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Acciones --}}
                <div class="d-flex align-items-center ms-2 flex-shrink-0">
                    @if($isAdmin && !$isItMe && $activeConversation->type !== 'private')
                        <form action="{{ route('interactions.conversations.removeParticipant', $participant->id) }}"
                              method="POST"
                              class="m-0 wa-remove-participant-form"
                              data-user-name="{{ $userName }}"
                              onsubmit="return waConfirmRemoveParticipant(this)">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="wa-remove-btn"
                                    title="Quitar de la sala"
                                    aria-label="Quitar a {{ $userName }}">
                                <i class="bi bi-person-dash"></i>
                            </button>
                        </form>
                    @elseif($isItMe)
                        <span class="wa-self-indicator" title="Tu cuenta">
                            <i class="bi bi-shield-check"></i>
                        </span>
                    @endif
                </div>
            </div>
        @empty
            <div class="text-center py-4" style="color: #8696a0;">
                <i class="bi bi-people fs-3 d-block mb-1 opacity-75"></i>
                <span class="fs-8">No hay miembros registrados en esta sala</span>
            </div>
        @endforelse
    </div>
</div>

@once
<style>
    .wa-participants-section {
        margin-top: 0.15rem;
    }

    .wa-participants-title {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #667781;
    }

    .wa-participants-count {
        background-color: #e7f8ef;
        color: #15803d;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
    }

    .wa-participants-search {
        display: flex;
        align-items: center;
        gap: 8px;
        height: 32px;
        background-color: #f0f2f5;
        border-radius: 999px;
        padding: 0 12px;
        color: #667781;
        border: 1px solid transparent;
    }

    .wa-participants-search:focus-within {
        background-color: #ffffff;
        border-color: #d1d7db;
    }

    .wa-participants-search i {
        font-size: 0.8rem;
        flex-shrink: 0;
    }

    .wa-participant-filter-input {
        border: none !important;
        background: transparent !important;
        outline: none !important;
        box-shadow: none !important;
        width: 100%;
        font-size: 0.8rem;
        color: #111b21;
    }

    .wa-participants-list {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .wa-participant-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 10px;
        border-radius: 10px;
        transition: background-color 0.15s ease;
    }

    .wa-participant-row + .wa-participant-row {
        border-top: 1px solid #f0f2f5;
        border-top-left-radius: 0;
        border-top-right-radius: 0;
    }

    .wa-participant-row:hover {
        background-color: #f5f6f6;
        border-radius: 10px;
    }

    .wa-participant-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background-color: #f0f2f5;
        color: #54656f;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.88rem;
        flex-shrink: 0;
    }

    .wa-participant-avatar.is-me {
        background-color: #e7f8ef;
        color: #15803d;
        box-shadow: inset 0 0 0 1.5px rgba(29, 170, 97, 0.35);
    }

    .wa-participant-name {
        font-size: 0.88rem;
        font-weight: 600;
        color: #111b21;
        line-height: 1.22;
    }

    .wa-badge-me {
        background-color: #e7f8ef;
        color: #15803d;
        font-size: 0.64rem;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 6px;
        flex-shrink: 0;
    }

    .wa-role-badge {
        display: inline-flex;
        align-items: center;
        font-size: 0.68rem;
        font-weight: 600;
        padding: 1px 7px;
        border-radius: 6px;
        background-color: #f0f2f5;
        color: #667781;
    }

    .wa-role-badge.is-admin {
        background-color: #e7f8ef;
        color: #15803d;
    }

    .wa-remove-btn {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #667781;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        cursor: pointer;
        opacity: 0.65;
        transition: background-color 0.15s ease, color 0.15s ease, opacity 0.15s ease;
    }

    .wa-participant-row:hover .wa-remove-btn,
    .wa-participant-row:focus-within .wa-remove-btn {
        opacity: 1;
    }

    .wa-remove-btn:hover {
        background-color: #fee2e2;
        color: #dc2626;
    }

    .wa-remove-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .wa-self-indicator {
        color: #1daa61;
        font-size: 1rem;
        opacity: 0.85;
        padding-right: 4px;
    }

    /* En celular y modo celular en PC, mantener acción siempre visible */
    .chat-app-container.is-mobile-preview .wa-remove-btn {
        opacity: 1;
    }
    .chat-app-container.is-mobile-preview .wa-participant-filter-input {
        font-size: 16px;
    }

    @media (max-width: 991.98px) {
        .wa-remove-btn {
            opacity: 1;
        }
        .wa-participant-filter-input {
            font-size: 16px;
        }
    }
</style>

<script>
    window.waConfirmRemoveParticipant = function (form) {
        const name = form.dataset.userName || 'este usuario';
        const ok = window.confirm('¿Deseas quitar a ' + name + ' de esta sala?');
        if (!ok) return false;
        const btn = form.querySelector('.wa-remove-btn');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        }
        return true;
    };

    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll('.wa-participant-filter-input').forEach(input => {
            input.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                const section = this.closest('.wa-participants-section');
                if (!section) return;
                section.querySelectorAll('.wa-participant-row').forEach(row => {
                    const hay = row.dataset.search || '';
                    row.style.display = (!q || hay.includes(q)) ? 'flex' : 'none';
                });
            });
        });
    });
</script>
@endonce
