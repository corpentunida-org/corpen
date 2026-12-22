@php($s = $solicitud)
<div style="font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; color: #333;">
    @include('emails.sgrh._encabezado')
    @if ($paso === 'resuelta')
        <h2 style="color: {{ $s->estado === 'aprobada' ? '#2e7d32' : '#c62828' }};">Permiso {{ $s->estado === 'aprobada' ? 'aprobado' : 'rechazado' }}</h2>
        <p>Tu solicitud de permiso <strong>#{{ $s->id }}</strong> fue {{ $s->estado === 'aprobada' ? 'aprobada' : 'rechazada' }}.</p>
    @elseif ($paso === 'recibida')
        <h2 style="color: #1976d2;">Solicitud de permiso recibida</h2>
        <p>Registramos tu solicitud de permiso <strong>#{{ $s->id }}</strong>. {{ ['pendiente_jefe' => 'Queda pendiente de la aprobación de tu jefe y luego de Talento Humano.', 'pendiente_director' => 'Queda pendiente de la aprobación del director y luego de Talento Humano.'][$s->estado] ?? 'Queda pendiente de la aprobación de Talento Humano.' }} Te avisaremos por correo cuando se resuelva.</p>
    @elseif ($paso === 'cancelada')
        <h2 style="color: #616161;">Permiso cancelado</h2>
        <p><strong>{{ $s->empleado->nombre_completo }}</strong> canceló su permiso <strong>#{{ $s->id }}</strong>{{ $s->canceladaTrasAprobar() ? ', que ya estaba aprobado' : '' }}. No contará como ausencia{{ $s->canceladaTrasAprobar() ? '' : ' y ya no requiere tu aprobación' }}.</p>
    @elseif ($paso === 'aprobada_jefe')
        <h2 style="color: #2e7d32;">Permiso aprobado</h2>
        <p>Talento Humano aprobó el permiso <strong>#{{ $s->id }}</strong> de <strong>{{ $s->empleado->nombre_completo }}</strong>, de tu equipo.@if ($s->soporte_ruta) Puedes ver el soporte desde el permiso.@endif</p>
    @elseif ($paso === 'director')
        <h2 style="color: #1976d2;">Permiso pendiente de tu aprobación</h2>
        <p>El permiso de <strong>{{ $s->empleado->nombre_completo }}</strong> ya fue aprobado por {{ $s->jefe?->name ?? 'su jefe inmediato' }} y espera tu aprobación como director antes de pasar a Talento Humano.</p>
    @elseif ($paso === 'th')
        <h2 style="color: #1976d2;">Permiso pendiente de Talento Humano</h2>
        <p>El permiso de <strong>{{ $s->empleado->nombre_completo }}</strong> espera la aprobación de Talento Humano.</p>
    @else
        <h2 style="color: #1976d2;">Nueva solicitud de permiso</h2>
        <p><strong>{{ $s->empleado->nombre_completo }}</strong> solicitó un permiso y queda pendiente de tu aprobación.</p>
    @endif
    <table style="width: 100%; border-collapse: collapse; margin: 16px 0;">
        <tr><td style="padding: 6px 0; color: #666;">Tipo</td><td style="padding: 6px 0;"><strong>{{ $s->tipo->nombre }}</strong></td></tr>
        <tr><td style="padding: 6px 0; color: #666;">Fechas</td><td style="padding: 6px 0;">{{ $s->fechas_texto }}</td></tr>
        <tr><td style="padding: 6px 0; color: #666;">Duración</td><td style="padding: 6px 0;">{{ $s->duracion_texto }}</td></tr>
        <tr><td style="padding: 6px 0; color: #666;">Motivo</td><td style="padding: 6px 0;">{{ $s->motivo }}</td></tr>
        @if (in_array($paso, ['resuelta', 'aprobada_jefe'], true) && $s->estado === 'aprobada')
            <tr><td style="padding: 6px 0; color: #666;">Remunerado</td><td style="padding: 6px 0;">{{ $s->remunerado ? 'Sí' : 'No' }}</td></tr>
        @endif
        @if ($paso === 'resuelta' && $s->estado === 'rechazada' && $s->motivo_rechazo)
            <tr><td style="padding: 6px 0; color: #666;">Motivo del rechazo</td><td style="padding: 6px 0;">{{ $s->motivo_rechazo }}</td></tr>
        @endif
        @if ($paso === 'cancelada' && $s->motivo_cancelacion)
            <tr><td style="padding: 6px 0; color: #666;">Motivo de la cancelación</td><td style="padding: 6px 0;">{{ $s->motivo_cancelacion }}</td></tr>
        @endif
        @if ($paso === 'resuelta' && $s->th_observacion)
            <tr><td style="padding: 6px 0; color: #666;">Observación</td><td style="padding: 6px 0;">{{ $s->th_observacion }}</td></tr>
        @endif
    </table>
    <p>
        <a href="{{ route('sgrh.permiso.solicitud.show', $s) }}" style="background: #1976d2; color: #fff; padding: 10px 18px; border-radius: 20px; text-decoration: none;">
            {{ in_array($paso, ['resuelta', 'recibida', 'cancelada', 'aprobada_jefe'], true) ? 'Ver el permiso' : 'Ver y resolver' }}
        </a>
    </p>
    @include('emails.sgrh._pie', ['modulo' => 'permisos laborales'])
</div>
