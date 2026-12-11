<?php

namespace App\Services\Rsv;

use App\Models\Rsv\Encuesta;
use App\Models\Rsv\EncuestaPregunta;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\Status;
use App\Models\User;
use App\Notifications\Rsv\EncuestaDisponible;
use App\Notifications\Rsv\RecordatorioEncuesta;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * Ciclo de vida de las encuestas de satisfacción: creación tras el check-out, recordatorios
 * y vencimiento. Lo usan los comandos rsv:enviar-encuestas / rsv:recordar-encuestas /
 * rsv:vencer-encuestas (programados a diario). Todo es idempotente: correrlo dos veces no
 * duplica encuestas ni recordatorios.
 */
class EncuestaService
{
    /**
     * Reservas que deben recibir encuesta: la salida (fecha_fin) ya pasó (desde el día siguiente),
     * dentro de la ventana de días hacia atrás, en un estado elegible y todavía sin encuesta.
     */
    public function reservasElegibles(?Carbon $hoy = null): Collection
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $estados = $this->idsEstadosElegibles();
        if (!$estados) {
            return collect();
        }

        return Reserva::with(['user', 'inmueble'])
            ->whereIn('id_rsv_statuses', $estados)
            ->whereNotNull('fecha_fin')
            ->where('fecha_fin', '<', $hoy)
            ->where('fecha_fin', '>=', $hoy->copy()->subDays((int) config('rsv.encuestas.dias_atras_maximo', 15)))
            ->whereDoesntHave('encuesta')
            ->orderBy('fecha_fin')
            ->get();
    }

    /**
     * Crea la encuesta (versión vigente de preguntas) y avisa al titular por correo y en la app.
     * Si el correo falla la encuesta queda igual (se ve en el portal) y se registra en el log.
     */
    public function crearYEnviar(Reserva $reserva): Encuesta
    {
        $dias = (int) config('rsv.encuestas.dias_vigencia', 15);

        $encuesta = DB::transaction(function () use ($reserva, $dias) {
            // firstOrCreate + índice único en id_rsv_reservas: nunca dos encuestas por reserva
            return Encuesta::firstOrCreate(
                ['id_rsv_reservas' => $reserva->id],
                [
                    'id_user'                  => $reserva->id_user,
                    'id_rsv_catalogo_inmueble' => $reserva->id_rsv_catalogo_inmueble,
                    'version'                  => EncuestaPregunta::versionVigente(),
                    'estado'                   => Encuesta::PENDIENTE,
                    'vence_at'                 => now()->addDays($dias)->endOfDay(),
                ]
            );
        });

        if (!$encuesta->enviada_at) {
            $this->notificar($encuesta, new EncuestaDisponible($encuesta, $this->urlFirmada($encuesta)));
            $encuesta->forceFill(['enviada_at' => now()])->save();
        }

        return $encuesta;
    }

    /**
     * ¿La reserva se puede calificar? Estado elegible (Confirmada / Hospedado / Completada) y la
     * salida ya pasó. Es la misma regla de la encuesta por correo, sin la ventana de 15 días: desde
     * Mis Reservas el titular puede calificar una estadía anterior que nunca recibió encuesta.
     */
    public function esCalificable(Reserva $reserva): bool
    {
        return in_array((int) $reserva->id_rsv_statuses, $this->idsEstadosElegibles(), true)
            && $reserva->fecha_fin
            && Carbon::parse($reserva->fecha_fin)->lt(today());
    }

    /**
     * Calificar desde el portal (pestaña «Calificar» de Mis Reservas / «Reseñas» de Pagos): abre la
     * MISMA encuesta del correo. Si aún no existe la crea (sin enviar correo: el asociado ya está en
     * el portal); queda marcada como enviada para que siga los recordatorios si no la termina.
     */
    public function abrirParaReserva(Reserva $reserva): Encuesta
    {
        $dias = (int) config('rsv.encuestas.dias_vigencia', 15);

        $encuesta = DB::transaction(fn () => Encuesta::firstOrCreate(
            ['id_rsv_reservas' => $reserva->id],
            [
                'id_user'                  => $reserva->id_user,
                'id_rsv_catalogo_inmueble' => $reserva->id_rsv_catalogo_inmueble,
                'version'                  => EncuestaPregunta::versionVigente(),
                'estado'                   => Encuesta::PENDIENTE,
                'vence_at'                 => now()->addDays($dias)->endOfDay(),
            ]
        ));

        if (!$encuesta->enviada_at) {
            $encuesta->forceFill(['enviada_at' => now()])->save();
        }

        return $encuesta;
    }

    /** Encuestas pendientes a las que les toca recordatorio hoy (días desde el envío en config). */
    public function encuestasPorRecordar(?Carbon $ahora = null): Collection
    {
        $ahora = $ahora ?? now();
        $dias = array_values((array) config('rsv.encuestas.recordatorios_dias', [3, 7]));

        return Encuesta::with(['user', 'inmueble', 'reserva'])
            ->pendientes()
            ->whereNotNull('enviada_at')
            ->where('vence_at', '>', $ahora)
            ->where('recordatorios_enviados', '<', count($dias))
            ->get()
            ->filter(fn (Encuesta $e) => $ahora->gte($e->enviada_at->copy()->addDays($dias[$e->recordatorios_enviados])))
            ->values();
    }

    public function recordar(Encuesta $encuesta): void
    {
        $this->notificar($encuesta, new RecordatorioEncuesta($encuesta, $this->urlFirmada($encuesta)));
        $encuesta->forceFill([
            'recordatorios_enviados' => $encuesta->recordatorios_enviados + 1,
            'ultimo_recordatorio_at' => now(),
        ])->save();
    }

    /** Marca como vencidas las pendientes cuyo plazo pasó. Devuelve cuántas. */
    public function vencer(?Carbon $ahora = null, bool $simular = false): int
    {
        $q = Encuesta::pendientes()->whereNotNull('vence_at')->where('vence_at', '<', $ahora ?? now());
        return $simular ? $q->count() : $q->update(['estado' => Encuesta::VENCIDA, 'updated_at' => now()]);
    }

    /**
     * Guarda las respuestas del titular (una sola vez): respuestas con copia del texto de cada
     * pregunta, resumen en la encuesta (general, NPS, daños), reseña pública PENDIENTE de moderación
     * si escribió comentario, y novedad con fotos si reportó daños.
     *
     * @param array $datos   validados por ResponderEncuestaRequest
     * @param array $fotos   UploadedFile[] (solo se guardan si reportó daños)
     */
    public function responder(Encuesta $encuesta, array $datos, array $fotos = []): Encuesta
    {
        $preguntas = $encuesta->preguntas();
        $valores   = (array) ($datos['r'] ?? []);
        $detalles  = (array) ($datos['detalle'] ?? []);

        $encuesta = DB::transaction(function () use ($encuesta, $preguntas, $valores, $detalles, $datos, $fotos) {
            // Bloqueo + revalidación: evita la doble respuesta (dos pestañas, doble clic)
            $e = Encuesta::lockForUpdate()->findOrFail($encuesta->id);
            if ($e->estado !== Encuesta::PENDIENTE) {
                throw new \RuntimeException('Esta encuesta ya fue respondida o venció.');
            }

            $general = $nps = null;
            $danos = false;
            $detalleDanos = null;

            foreach ($preguntas as $p) {
                $v = $valores[$p->id] ?? null;
                $texto = null;
                $num = null;
                if ($p->tipo === EncuestaPregunta::TIPO_TEXTO) {
                    $texto = ($v !== null && trim((string) $v) !== '') ? trim((string) $v) : null;
                } elseif ($v !== null && $v !== '') {
                    $num = (int) $v;
                }
                if ($p->tipo === EncuestaPregunta::TIPO_SI_NO && $p->detalle_si && $num === 1) {
                    $texto = trim((string) ($detalles[$p->id] ?? '')) ?: null;
                }
                if ($num === null && $texto === null) {
                    continue; // opcional sin responder
                }

                $e->respuestas()->create([
                    'id_rsv_encuesta_pregunta' => $p->id,
                    'pregunta_texto'           => $p->texto,
                    'aspecto'                  => $p->aspecto,
                    'valor_numerico'           => $num,
                    'valor_texto'              => $texto,
                ]);

                if ($p->aspecto === EncuestaPregunta::ASPECTO_GENERAL) $general = $num;
                if ($p->aspecto === EncuestaPregunta::ASPECTO_NPS) $nps = $num;
                if ($p->aspecto === EncuestaPregunta::ASPECTO_DANOS && $num === 1) {
                    $danos = true;
                    $detalleDanos = $texto;
                }
            }

            $e->forceFill([
                'estado'               => Encuesta::RESPONDIDA,
                'respondida_at'        => now(),
                'calificacion_general' => $general,
                'nps'                  => $nps,
                'con_danos'            => $danos,
            ])->save();

            $comentario = trim((string) ($datos['comentario_publico'] ?? ''));
            if ($comentario !== '' && $general) {
                $e->resena()->create([
                    'id_rsv_reservas'          => $e->id_rsv_reservas,
                    'id_user'                  => $e->id_user,
                    'id_rsv_catalogo_inmueble' => $e->id_rsv_catalogo_inmueble,
                    'calificacion'             => $general,
                    'comentario'               => mb_substr($comentario, 0, 500),
                    'mostrar_nombre'           => ($datos['publicar_como'] ?? 'asociado') === 'nombre',
                    'estado'                   => \App\Models\Rsv\Resena::PENDIENTE,
                ]);
            }

            if ($danos) {
                $disco = \App\Models\Rsv\TransaccionFinanciera::discoSoportes();
                $rutas = [];
                foreach (array_slice($fotos, 0, (int) config('rsv.encuestas.max_fotos', 3)) as $foto) {
                    if ($foto && $foto->isValid() && ($ruta = $foto->store('rsv_novedades/' . $e->id_rsv_reservas, $disco))) {
                        $rutas[] = $ruta;
                    }
                }
                $e->novedades()->create([
                    'id_rsv_reservas'          => $e->id_rsv_reservas,
                    'id_rsv_catalogo_inmueble' => $e->id_rsv_catalogo_inmueble,
                    'descripcion'              => $detalleDanos ?? 'Reportó daños sin descripción.',
                    'fotos'                    => $rutas ?: null,
                    'estado'                   => \App\Models\Rsv\Novedad::ABIERTA,
                    'reportada_por'            => $e->id_user,
                ]);
            }

            return $e;
        });

        $encuesta = $encuesta->fresh(['respuestas', 'resena', 'novedades', 'inmueble', 'reserva', 'user']);
        $this->alertar($encuesta);

        return $encuesta;
    }

    /**
     * Motivos de alerta de una encuesta respondida: general o algún aspecto <= umbral, o daños.
     * @return string[]
     */
    public function motivosAlerta(Encuesta $encuesta): array
    {
        $umbral = (int) config('rsv.encuestas.umbral_alerta', 2);
        $motivos = [];
        if ($encuesta->calificacion_general !== null && $encuesta->calificacion_general <= $umbral) {
            $motivos[] = "Calificación general: {$encuesta->calificacion_general} de 5";
        }
        foreach ($encuesta->respuestas as $r) {
            if (isset(EncuestaPregunta::ASPECTOS_CALIFICABLES[$r->aspecto]) && $r->valor_numerico !== null && $r->valor_numerico <= $umbral) {
                $motivos[] = EncuestaPregunta::ASPECTOS_CALIFICABLES[$r->aspecto] . ": {$r->valor_numerico} de 5";
            }
        }
        if ($encuesta->con_danos) {
            $d = optional($encuesta->novedades->first())->descripcion;
            $motivos[] = 'Reportó daños o faltantes' . ($d ? ': «' . mb_strimwidth($d, 0, 160, '…') . '»' : '');
        }
        return $motivos;
    }

    /**
     * Destinatarios de las alertas: el responsable del inmueble; si no tiene, quienes tengan el
     * permiso rsv.novedades.gestionar (directo o por rol).
     */
    public function destinatariosAlerta(Encuesta $encuesta): \Illuminate\Support\Collection
    {
        $resp = optional($encuesta->inmueble)->responsable;
        if ($resp) {
            return collect([$resp]);
        }
        try {
            return RsvAcceso::usuariosConPermiso(RsvAcceso::NOVEDADES_GESTIONAR, false);
        } catch (\Throwable $e) {
            return collect(); // permiso aún no sembrado
        }
    }

    /** Envía la alerta de inmediato (sin cola). Nunca interrumpe el guardado de la encuesta. */
    private function alertar(Encuesta $encuesta): void
    {
        $motivos = $this->motivosAlerta($encuesta);
        if (!$motivos) {
            return;
        }
        foreach ($this->destinatariosAlerta($encuesta) as $u) {
            try {
                $u->notify(new \App\Notifications\Rsv\AlertaEncuesta($encuesta, $motivos));
            } catch (\Throwable $e) {
                Log::error('Rsv alerta encuesta #' . $encuesta->id . ' a user ' . $u->id . ': ' . $e->getMessage());
            }
        }
    }

    /**
     * Quita una pregunta del cuestionario creando una versión nueva (la pregunta queda en las
     * versiones anteriores, así las respuestas ya dadas no cambian). Las encuestas PENDIENTES
     * (sin respuestas) pasan a la versión nueva, para que nadie responda la pregunta retirada.
     */
    public function cerrarPregunta(EncuestaPregunta $pregunta): int
    {
        return $this->nuevaVersion(function (int $actual) use ($pregunta) {
            $pregunta->forceFill(['version_hasta' => $actual])->save();
        });
    }

    /** Agrega una pregunta al cuestionario desde una versión nueva. */
    public function agregarPregunta(array $datos): EncuestaPregunta
    {
        $creada = null;
        $this->nuevaVersion(function (int $actual, int $nueva) use ($datos, &$creada) {
            $creada = EncuestaPregunta::create(array_merge($datos, ['version_desde' => $nueva, 'version_hasta' => null]));
        });
        return $creada;
    }

    /**
     * Modifica una pregunta vigente. Sin respuestas se edita en su lugar; con respuestas se
     * cierra y se crea una copia modificada desde una versión nueva (las respuestas ya dadas
     * conservan la pregunta original). El orden solo es presentación: se cambia en su lugar.
     */
    public function modificarPregunta(EncuestaPregunta $pregunta, array $datos): EncuestaPregunta
    {
        $soloOrden = collect($datos)->except('orden')->every(fn ($v, $k) => $pregunta->{$k} == $v);
        if ($soloOrden || !$pregunta->respuestas()->exists()) {
            $pregunta->fill($datos)->save();
            return $pregunta;
        }

        $nuevaPregunta = null;
        $this->nuevaVersion(function (int $actual, int $nueva) use ($pregunta, $datos, &$nuevaPregunta) {
            $pregunta->forceFill(['version_hasta' => $actual])->save();
            $nuevaPregunta = EncuestaPregunta::create(array_merge(
                $pregunta->only(['texto', 'tipo', 'aspecto', 'obligatoria', 'detalle_si', 'orden']),
                $datos,
                ['version_desde' => $nueva, 'version_hasta' => null]
            ));
        });
        return $nuevaPregunta;
    }

    /**
     * Abre una versión nueva del cuestionario: $cambios recibe (versión actual, versión nueva) y
     * las encuestas PENDIENTES (aún sin respuestas) pasan a la versión nueva.
     */
    private function nuevaVersion(callable $cambios): int
    {
        return DB::transaction(function () use ($cambios) {
            $actual = EncuestaPregunta::versionVigente();
            $nueva  = $actual + 1;
            $cambios($actual, $nueva);
            Encuesta::pendientes()->where('version', '<', $nueva)->update(['version' => $nueva]);
            return $nueva;
        });
    }

    /** Enlace firmado del correo: válido hasta que vence la encuesta. */
    public function urlFirmada(Encuesta $encuesta): string
    {
        return URL::temporarySignedRoute(
            'rsv.cliente.encuesta.mostrar',
            $encuesta->vence_at ?? now()->addDays((int) config('rsv.encuestas.dias_vigencia', 15)),
            ['encuesta' => $encuesta->id]
        );
    }

    /** "CASTILLO MORENO BRAYAM STIVED" → "Brayam" (users.name viene como APELLIDOS NOMBRES). */
    public static function primerNombre(?User $user): string
    {
        $p = array_values(array_filter(preg_split('/\s+/', trim((string) optional($user)->name)) ?: []));
        $n = count($p);
        $nombre = $n >= 3 ? $p[2] : ($n === 2 ? $p[1] : ($p[0] ?? 'asociado'));
        return mb_convert_case(mb_strtolower($nombre), MB_CASE_TITLE);
    }

    // ───────────────────────────────────────────────────────────────────────

    /** Correo + app; si el correo falla, al menos queda la notificación en la app. */
    private function notificar(Encuesta $encuesta, $notificacion): void
    {
        $user = $encuesta->user ?? User::find($encuesta->id_user);
        if (!$user) {
            return;
        }
        try {
            $user->notify($notificacion);
        } catch (\Throwable $e) {
            Log::warning('Rsv encuesta #' . $encuesta->id . ': falló el correo, se deja solo en la app · ' . $e->getMessage());
            try {
                $notificacion->soloApp = true;
                $user->notify($notificacion);
            } catch (\Throwable $e2) {
                Log::error('Rsv encuesta #' . $encuesta->id . ': no se pudo notificar · ' . $e2->getMessage());
            }
        }
    }

    private function idsEstadosElegibles(): array
    {
        $nombres = array_map(fn ($n) => mb_strtolower(trim($n)), (array) config('rsv.encuestas.estados_elegibles', []));
        return Status::all()
            ->filter(fn ($s) => in_array(mb_strtolower(trim($s->name)), $nombres, true))
            ->pluck('id')->all();
    }
}
