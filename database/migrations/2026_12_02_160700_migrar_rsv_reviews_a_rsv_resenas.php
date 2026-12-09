<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Trae las reseñas del sistema anterior (rsv_reviews) a rsv_resenas como APROBADAS, sin nombre
 * ("Asociado"). rsv_reviews NO se borra. Idempotente (id_rsv_review_origen es único).
 * Luego recalcula la caché de calificación de cada inmueble.
 */
return new class extends Migration
{
    public function up(): void
    {
        $reviews = DB::table('rsv_reviews as rv')
            ->join('rsv_reservas as r', 'r.id', '=', 'rv.id_rsv_reservas')
            ->leftJoin('rsv_resenas as rs', 'rs.id_rsv_review_origen', '=', 'rv.id')
            ->whereNull('rs.id')
            ->select('rv.*', 'r.id_rsv_catalogo_inmueble')
            ->get();

        foreach ($reviews as $rv) {
            DB::table('rsv_resenas')->insert([
                'id_rsv_reservas'          => $rv->id_rsv_reservas,
                'id_user'                  => $rv->id_user_autor,
                'id_rsv_catalogo_inmueble' => $rv->id_rsv_catalogo_inmueble,
                'calificacion'             => max(1, min(5, (int) $rv->puntuacion)),
                'comentario'               => $rv->comentario !== null ? mb_substr($rv->comentario, 0, 500) : null,
                'mostrar_nombre'           => false,
                'estado'                   => 'aprobada',
                'moderada_at'              => $rv->created_at,
                'id_rsv_review_origen'     => $rv->id,
                'created_at'               => $rv->created_at,
                'updated_at'               => now(),
            ]);
        }

        $stats = DB::table('rsv_resenas')->where('estado', 'aprobada')
            ->groupBy('id_rsv_catalogo_inmueble')
            ->select('id_rsv_catalogo_inmueble', DB::raw('AVG(calificacion) prom'), DB::raw('COUNT(*) total'))
            ->get();
        foreach ($stats as $s) {
            DB::table('rsv_catalogo_inmueble')->where('id', $s->id_rsv_catalogo_inmueble)
                ->update(['calificacion_promedio' => round($s->prom, 2), 'total_resenas' => $s->total]);
        }
    }

    public function down(): void
    {
        DB::table('rsv_resenas')->whereNotNull('id_rsv_review_origen')->whereNull('id_rsv_encuesta')->delete();
    }
};
