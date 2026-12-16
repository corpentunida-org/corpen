@php($clase = ['aprobada' => 'success', 'rechazada' => 'danger', 'cancelada' => 'secondary', 'pendiente_th' => 'info'][$s->estado] ?? 'warning')
<span class="badge bg-{{ $clase }}-subtle text-{{ $clase }}">{{ $s->estado_texto }}</span>
@if ($s->estado === 'aprobada' && $s->remunerado !== null)
    <span class="badge {{ $s->remunerado ? 'bg-light text-dark border' : 'bg-dark-subtle text-dark' }}">{{ $s->remunerado ? 'Remunerado' : 'No remunerado' }}</span>
@endif
