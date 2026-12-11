<?php

namespace App\Models\Indicators;

use App\Models\Concerns\UrlTemporalS3;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class IndRegistroInformes extends Model
{
    use UrlTemporalS3;
    use HasFactory;

    protected $table = 'Ind_RegistrosInformes'; 
    protected $fillable = [
        'archivo',
        'usuario',
        'fecha_descarga',
    ];

    public function getFile($nameFile)
    {
        return $this->urlTemporalS3($nameFile);
    }
}
