{{-- Tipo de usuario (Asociado / Empleado): corrige cuentas mal clasificadas. UserController@cambiarTipo --}}
@php
    $esAsociadoTU = $user->type === 'ASOCIADO';
    $destinoTU = $esAsociadoTU ? 'empleado' : 'asociado';
@endphp
<div class="border rounded-3 p-3 mb-3 bg-white">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h6 class="fw-bold mb-1"><i class="bi bi-person-badge me-1"></i> Tipo de usuario:
                <span class="badge {{ $esAsociadoTU ? 'bg-success' : 'bg-secondary' }}">{{ $esAsociadoTU ? 'Asociado' : 'Empleado' }}</span>
            </h6>
            <p class="text-muted fs-13 mb-0">
                Los asociados aparecen en las reservas (ej. «crear la reserva para otro asociado»); los empleados, en Gestión de Usuarios.
                Cambiarlo no modifica su perfil ni sus permisos.
            </p>
        </div>
        @if($user->id !== auth()->id())
            <form method="POST" action="{{ route('admin.users.cambiar-tipo', $user->id) }}"
                  onsubmit="return confirm('¿Cambiar a {{ addslashes($user->name) }} a {{ $esAsociadoTU ? 'EMPLEADO' : 'ASOCIADO' }}?\n\nPasará a la pestaña {{ $esAsociadoTU ? 'Empleados' : 'Asociados' }} del listado. Revisa después que su perfil de acceso corresponda.');">
                @csrf
                <input type="hidden" name="tipo" value="{{ $destinoTU }}">
                <button type="submit" class="btn btn-outline-primary fw-semibold" @disabled(!$esAsociadoTU && blank($user->nid))
                        title="{{ !$esAsociadoTU && blank($user->nid) ? 'Primero registra su cédula' : '' }}">
                    <i class="bi bi-arrow-left-right me-1"></i> Cambiar a {{ $esAsociadoTU ? 'Empleado' : 'Asociado' }}
                </button>
            </form>
        @endif
    </div>
</div>
