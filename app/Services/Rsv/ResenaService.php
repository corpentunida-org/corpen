<?php

namespace App\Services\Rsv;

use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\Encuesta;
use App\Models\Rsv\EncuestaPregunta;
use App\Models\Rsv\Resena;
use App\Models\User;
use App\Notifications\Rsv\ResenaModerada;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Reseñas públicas: moderación (aprobar / rechazar con motivo), respuesta pública de la
 * Asociación, caché de calificación del inmueble y datos para la ficha pública.
 * En la ficha solo se publican calificación general + comentario de reseñas APROBADAS; los
 * promedios por aspecto son agregados de todas las encuestas respondidas (nunca respuestas
 * individuales, ni las de mejora o daños).
 */
class ResenaService
{
    public function aprobar(Resena $resena, User $moderador): Resena
    {
        return $this->moderar($resena, $moderador, Resena::APROBADA, null);
    }

    public function rechazar(Resena $resena, User $moderador, string $motivo): Resena
    {
        return $this->moderar($resena, $moderador, Resena::RECHAZADA, $motivo);
    }

    /** Respuesta pública de la Asociación (vacía = quitar la respuesta). */
    public function responder(Resena $resena, User $admin, ?string $texto): Resena
    {
        $texto = trim((string) $texto);
        $resena->forceFill([
            'respuesta_admin' => $texto !== '' ? mb_substr($texto, 0, 1000) : null,
            'respondida_por'  => $texto !== '' ? $admin->id : null,
            'respondida_at'   => $texto !== '' ? now() : null,
        ])->save();
        return $resena;
    }

    /** Recalcula calificacion_promedio y total_resenas del inmueble (solo reseñas aprobadas). */
    public function recalcular(int $idInmueble): void
    {
        $s = Resena::aprobadas()->where('id_rsv_catalogo_inmueble', $idInmueble)
            ->selectRaw('AVG(calificacion) prom, COUNT(*) total')->first();
        CatalogoInmueble::whereKey($idInmueble)->update([
            'calificacion_promedio' => $s && $s->total ? round((float) $s->prom, 2) : null,
            'total_resenas'         => (int) ($s->total ?? 0),
        ]);
    }

    /**
     * Datos de la ficha pública: promedio y total (caché), promedio por aspecto (barras) y una
     * página de reseñas aprobadas (más reciente primero) con fecha de la estadía.
     */
    public function ficha(int $idInmueble, int $pagina = 1, int $porPagina = 5): array
    {
        $inm = CatalogoInmueble::find($idInmueble);

        $aspectos = DB::table('rsv_encuesta_respuestas as r')
            ->join('rsv_encuestas as e', 'e.id', '=', 'r.id_rsv_encuesta')
            ->where('e.id_rsv_catalogo_inmueble', $idInmueble)
            ->where('e.estado', Encuesta::RESPONDIDA)
            ->whereIn('r.aspecto', array_keys(EncuestaPregunta::ASPECTOS_CALIFICABLES))
            ->whereNotNull('r.valor_numerico')
            ->groupBy('r.aspecto')
            ->selectRaw('r.aspecto, AVG(r.valor_numerico) prom, COUNT(*) n')
            ->get()
            ->map(fn ($a) => [
                'aspecto'  => $a->aspecto,
                'etiqueta' => EncuestaPregunta::ASPECTOS_CALIFICABLES[$a->aspecto] ?? $a->aspecto,
                'promedio' => round((float) $a->prom, 1),
                'n'        => (int) $a->n,
            ])
            ->sortBy(fn ($a) => array_search($a['aspecto'], array_keys(EncuestaPregunta::ASPECTOS_CALIFICABLES)))
            ->values();

        $pag = Resena::aprobadas()->with(['user:id,name', 'reserva:id,fecha_inicio,fecha_fin'])
            ->where('id_rsv_catalogo_inmueble', $idInmueble)
            ->orderByDesc('moderada_at')->orderByDesc('id')
            ->paginate($porPagina, ['*'], 'page', $pagina);

        return [
            'promedio' => $inm?->calificacion_promedio,
            'total'    => (int) ($inm?->total_resenas ?? 0),
            'aspectos' => $aspectos,
            'resenas'  => collect($pag->items())->map(fn (Resena $r) => [
                'autor'      => $r->autorPublico(),
                'calificacion' => $r->calificacion,
                'comentario' => $r->comentario,
                'estadia'    => $r->reserva && $r->reserva->fecha_inicio ? $this->mesAnio($r->reserva->fecha_inicio) : null,
                'respuesta'  => $r->respuesta_admin,
            ])->values(),
            'pagina'   => $pag->currentPage(),
            'hay_mas'  => $pag->hasMorePages(),
        ];
    }

    // ───────────────────────────────────────────────────────────────────────

    /** "noviembre 2026" sin depender del locale de la app. */
    private function mesAnio($fecha): string
    {
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $c = \Carbon\Carbon::parse($fecha);
        return $meses[$c->month - 1] . ' ' . $c->year;
    }

    private function moderar(Resena $resena, User $moderador, string $estado, ?string $motivo): Resena
    {
        DB::transaction(function () use ($resena, $moderador, $estado, $motivo) {
            $resena->forceFill([
                'estado'         => $estado,
                'motivo_rechazo' => $estado === Resena::RECHAZADA ? mb_substr(trim((string) $motivo), 0, 500) : null,
                'moderada_por'   => $moderador->id,
                'moderada_at'    => now(),
            ])->save();
            $this->recalcular((int) $resena->id_rsv_catalogo_inmueble);
        });

        // Aviso al asociado (solo en la app): se publicó o por qué no
        try {
            optional($resena->user)->notify(new ResenaModerada($resena));
        } catch (\Throwable $e) {
            Log::warning('Rsv reseña #' . $resena->id . ': no se pudo avisar la moderación · ' . $e->getMessage());
        }
        return $resena;
    }
}
