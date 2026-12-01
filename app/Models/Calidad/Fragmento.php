<?php

namespace App\Models\Calidad;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Fragmento de texto extraído de una versión, con su número de página (base de la búsqueda por contenido). */
class Fragmento extends Model
{
    public $timestamps = false;

    protected $table = 'cal_fragmentos';

    protected $fillable = ['version_id', 'pagina', 'orden', 'contenido', 'contenido_normalizado'];

    protected $casts = [
        'pagina' => 'integer',
        'orden'  => 'integer',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class, 'version_id');
    }
}
