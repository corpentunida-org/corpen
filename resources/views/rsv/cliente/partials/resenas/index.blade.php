{{-- partials/resenas/index.blade.php · Cliente · Pestaña Reseñas: encuestas por responder + historial --}}
@php
    $uidRes = \Illuminate\Support\Facades\Auth::id();
    $encPend = collect(); $encHist = collect(); $resSinEnc = collect();
    try {
        $encPend = \App\Models\Rsv\Encuesta::with(['reserva', 'inmueble'])
            ->pendientes()->where('id_user', $uidRes)->where('vence_at', '>', now())
            ->orderBy('vence_at')->get();
        $encHist = \App\Models\Rsv\Encuesta::with(['reserva', 'inmueble', 'resena'])
            ->where('id_user', $uidRes)->where(fn ($q) => $q->where('estado', '!=', 'pendiente')->orWhere('vence_at', '<=', now()))
            ->orderByDesc('respondida_at')->orderByDesc('id')->limit(50)->get();
        // Reseñas traídas del sistema anterior (sin encuesta)
        $resSinEnc = \App\Models\Rsv\Resena::with(['reserva', 'inmueble'])
            ->where('id_user', $uidRes)->whereNull('id_rsv_encuesta')->orderByDesc('created_at')->get();
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::warning('cli.resenas: ' . $e->getMessage());
    }
    $fechasDe = function ($r) {
        if (!$r || !$r->fecha_inicio || !$r->fecha_fin) return '';
        return \Carbon\Carbon::parse($r->fecha_inicio)->format('d/m/Y') . ' al ' . \Carbon\Carbon::parse($r->fecha_fin)->format('d/m/Y');
    };
    $pillResena = fn ($rs) => match ($rs->estado) {
        'aprobada'  => ['Publicada', 'success'],
        'rechazada' => ['No publicada', 'danger'],
        default     => ['En revisión', 'warning'],
    };
@endphp

<style>
    .rs-card { border:1px solid #e5e7eb; border-radius:10px; padding:12px 14px; background:#fff; margin-bottom:10px; }
    .rs-pend { border-color:#fde68a; background:#fffbeb; }
    .rs-tit { font-weight:700; color:#334155; font-size:14px; }
    .rs-sub { color:#64748b; font-size:12px; }
    .rs-sec { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#3d7a5c; margin:4px 0 10px; }
    .rs-btn { display:inline-flex; align-items:center; gap:6px; background:#3d7a5c; color:#fff; border-radius:8px; padding:8px 14px; font-weight:700; font-size:13px; text-decoration:none; white-space:nowrap; }
    .rs-btn:hover { background:#2e5c43; color:#fff; }
    .rs-link { font-size:12px; font-weight:700; color:#3d7a5c; text-decoration:none; }
    .rs-pill { font-size:11px; font-weight:700; border-radius:20px; padding:2px 9px; }
    .rs-pill-success { background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; }
    .rs-pill-warning { background:#fffbeb; color:#b45309; border:1px solid #fde68a; }
    .rs-pill-danger  { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
    .rs-pill-muted   { background:#f1f5f9; color:#64748b; border:1px solid #e2e8f0; }
    .rs-com { font-size:13px; color:#475569; margin-top:6px; }
</style>

<div id="cliResenasRoot">
    @if(session('error'))
        <div class="alert alert-warning py-2" role="alert" style="font-size:13px;">{{ session('error') }}</div>
    @endif

    {{-- ───────── POR CALIFICAR ───────── --}}
    <p class="rs-sec"><i class="bi bi-star-half me-1"></i> Por calificar ({{ $encPend->count() }})</p>
    @forelse($encPend as $e)
        <div class="rs-card rs-pend d-flex justify-content-between align-items-center flex-wrap gap-2 {{ (string) request('encuesta') === (string) $e->id ? 'border-2' : '' }}">
            <div>
                <div class="rs-tit">{{ $e->inmueble->name ?? 'Apartamento' }}</div>
                <div class="rs-sub">Reserva #{{ $e->reserva->codigo_reserva ?? $e->id_rsv_reservas }} · {{ $fechasDe($e->reserva) }}</div>
                <div class="rs-sub">Puedes responder hasta el <b>{{ $e->vence_at->format('d/m/Y') }}</b></div>
            </div>
            <a href="{{ route('rsv.cliente.encuesta.mostrar', $e) }}" class="rs-btn"><i class="bi bi-star-fill"></i> Calificar mi estadía</a>
        </div>
    @empty
        <div class="rs-card text-center rs-sub">
            <i class="bi bi-check2-circle d-block mb-1" style="font-size:20px; color:#3d7a5c;"></i>
            No tienes estadías por calificar. Cuando termine una estadía te enviaremos la encuesta por correo.
        </div>
    @endforelse

    {{-- ───────── HISTORIAL ───────── --}}
    <p class="rs-sec mt-3"><i class="bi bi-clock-history me-1"></i> Mis calificaciones y reseñas</p>
    @php $hayHist = $encHist->isNotEmpty() || $resSinEnc->isNotEmpty(); @endphp

    @foreach($encHist as $e)
        <div class="rs-card">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <div class="rs-tit">{{ $e->inmueble->name ?? 'Apartamento' }}</div>
                    <div class="rs-sub">Reserva #{{ $e->reserva->codigo_reserva ?? $e->id_rsv_reservas }} · {{ $fechasDe($e->reserva) }}</div>
                </div>
                <div class="text-end">
                    @if($e->estado === 'respondida')
                        <x-rsv.estrellas :valor="$e->calificacion_general" tam="sm" />
                        <div class="rs-sub">Calificada el {{ optional($e->respondida_at)->format('d/m/Y') }}</div>
                    @else
                        <span class="rs-pill rs-pill-muted">Sin responder · venció {{ optional($e->vence_at)->format('d/m/Y') }}</span>
                    @endif
                </div>
            </div>
            @if($e->resena)
                @php [$txt, $cls] = $pillResena($e->resena); @endphp
                <div class="rs-com">"{{ $e->resena->comentario }}"</div>
                <div class="mt-1"><span class="rs-pill rs-pill-{{ $cls }}">{{ $txt }}</span>
                    @if($e->resena->estado === 'rechazada' && $e->resena->motivo_rechazo)<span class="rs-sub ms-1">{{ $e->resena->motivo_rechazo }}</span>@endif
                </div>
                @if($e->resena->respuesta_admin)
                    <div class="rs-com"><b>Respuesta de la Asociación:</b> {{ $e->resena->respuesta_admin }}</div>
                @endif
            @endif
            @if($e->estado === 'respondida')
                <a href="{{ route('rsv.cliente.encuesta.mostrar', $e) }}" class="rs-link d-inline-block mt-1">Ver mi calificación <i class="bi bi-chevron-right"></i></a>
            @endif
        </div>
    @endforeach

    @foreach($resSinEnc as $rs)
        @php [$txt, $cls] = $pillResena($rs); @endphp
        <div class="rs-card">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <div class="rs-tit">{{ $rs->inmueble->name ?? 'Apartamento' }}</div>
                    <div class="rs-sub">Reserva #{{ $rs->reserva->codigo_reserva ?? $rs->id_rsv_reservas }} · {{ $fechasDe($rs->reserva) }}</div>
                </div>
                <x-rsv.estrellas :valor="$rs->calificacion" tam="sm" />
            </div>
            @if($rs->comentario)<div class="rs-com">"{{ $rs->comentario }}"</div>@endif
            <div class="mt-1"><span class="rs-pill rs-pill-{{ $cls }}">{{ $txt }}</span></div>
        </div>
    @endforeach

    @unless($hayHist)
        <div class="rs-card text-center rs-sub">Aún no has calificado ninguna estadía.</div>
    @endunless
</div>
