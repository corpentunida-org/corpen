<?php

namespace App\Models\Calidad;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Palabra clave reutilizable entre documentos (se guarda en minúsculas y sin espacios extra). */
class Etiqueta extends Model
{
    protected $table = 'cal_etiquetas';

    protected $fillable = ['nombre'];

    public function documentos(): BelongsToMany
    {
        return $this->belongsToMany(Documento::class, 'cal_documento_etiqueta', 'etiqueta_id', 'documento_id');
    }

    /** Normaliza el texto de una etiqueta antes de guardarla o buscarla. */
    public static function normalizar(string $nombre): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $nombre)));
    }
}
