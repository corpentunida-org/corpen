<?php

namespace App\Models\Interacciones;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class IntAlertaConfig extends Model
{
    protected $table = 'int_alerta_config';

    protected $fillable = [
        'aviso_intervalo_horas',
        'recordatorio_matutino_hora',
        'pulso_intervalo_minutos',
        'dias_posponer_para_escalar',
        'correo_diario_hora',
        'informe_semanal_dia',
        'informe_semanal_hora',
        'inactividad_hora',
        'updated_by',
    ];

    protected $casts = [
        'aviso_intervalo_horas' => 'integer',
        'pulso_intervalo_minutos' => 'integer',
        'dias_posponer_para_escalar' => 'integer',
        'informe_semanal_dia' => 'integer',
    ];

    public function actualizadoPor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Fila única de configuración (con caché de 1h, se lee en cada carga de la campanita y en
     * cada corrida de los comandos programados) — si por algún motivo no existe la fila
     * (nunca debería pasar tras la migración), cae a los mismos valores que antes estaban fijos
     * en el código, para no dejar las alertas rotas.
     */
    public static function actual(): self
    {
        // routes/console.php llama a este método en CADA arranque de artisan. En una base recién
        // creada (instalación nueva, base de pruebas) aún no existen la tabla ni la caché: sin este
        // try/catch ningún comando de artisan arranca, ni siquiera `migrate`. Si falla la consulta
        // se usan los valores por defecto y no se guarda nada en caché.
        try {
            return Cache::remember('int_alerta_config', 3600, fn () => self::first() ?? self::porDefecto());
        } catch (\Illuminate\Database\QueryException) {
            return self::porDefecto();
        }
    }

    private static function porDefecto(): self
    {
        return new self([
            'aviso_intervalo_horas' => 3,
            'recordatorio_matutino_hora' => '08:00:00',
            'pulso_intervalo_minutos' => 10,
            'dias_posponer_para_escalar' => 3,
            'correo_diario_hora' => '08:00:00',
            'informe_semanal_dia' => 1,
            'informe_semanal_hora' => '07:00:00',
            'inactividad_hora' => '17:30:00',
        ]);
    }

    public static function olvidarCache(): void
    {
        Cache::forget('int_alerta_config');
    }
}
