<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo; // <-- Importación añadida

/**
 * Modelo: CatalogoInmueble
 * Propósito: Gestionar el inventario de espacios y características físicas
 *            de los inmuebles disponibles para el sistema de reservas.
 * Tabla asociada: rsv_catalogo_inmueble
 */
class CatalogoInmueble extends Model
{
    /**
     * Definición explícita de la tabla en la base de datos debido al prefijo del módulo.
     */
    protected $table = 'rsv_catalogo_inmueble';

    /**
     * Atributos habilitados para asignación masiva (Mass Assignment Protection).
     */
    protected $fillable = [
        'name',              // Nombre comercial o título del inmueble
        'city',              // Ciudad de ubicación
        'ubicacion',         // Dirección o detalles físicos de localización
        'active',            // Estado de disponibilidad (1 = Activo, 0 = Inactivo)
        'capacidad_maxima',  // Límite máximo de huéspedes permitidos
        'tipo_inmueble_id',  // Relación lógica con el tipo de inmueble
        'responsable_user_id', // Recibe las alertas de encuestas (calificación baja / daños)
        'whatsapp_agentes',  // [{nombre, numero}] · el asociado elige con quién hablar por WhatsApp
        'estado_operativo',  // NULL/disponible | por_limpiar (lo deja el hospedador al cerrar la estadía)
        'id_rsv_propiedad',  // Propiedad que agrupa apartamentos (rsv_propiedades); NULL = se agrupa por ciudad
        // calificacion_promedio y total_resenas son caché: solo las escribe ResenaService
    ];

    /**
     * Casteo automático de atributos a tipos de datos nativos de PHP.
     */
    protected $casts = [
        'active' => 'boolean',
        'capacidad_maxima' => 'integer',
        'calificacion_promedio' => 'float',
        'total_resenas' => 'integer',
        'whatsapp_agentes' => 'array',
    ];

    /** Agentes de WhatsApp propios del inmueble, limpios: [['nombre' => …, 'numero' => solo dígitos]]. */
    public function agentesWhatsappPropios(): array
    {
        $out = [];
        foreach ((array) ($this->whatsapp_agentes ?? []) as $a) {
            $num = preg_replace('/\D+/', '', (string) ($a['numero'] ?? ''));
            if ($num !== '') {
                $out[] = [
                    'nombre'  => trim((string) ($a['nombre'] ?? '')) ?: 'Agente',
                    'numero'  => $num,
                    'user_id' => !empty($a['user_id']) ? (int) $a['user_id'] : null, // usuario que atiende (bandeja)
                ];
            }
        }
        return $out;
    }

    /** Con quién puede hablar el asociado: los agentes del inmueble o, si no tiene, el número general. */
    public function agentesWhatsapp(): array
    {
        $propios = $this->agentesWhatsappPropios();
        if ($propios) {
            return $propios;
        }
        $general = (string) config('rsv.soporte.whatsapp');
        return $general !== '' ? [['nombre' => 'Atención Corpentunida', 'numero' => $general, 'user_id' => null]] : [];
    }

    /** Responsable del inmueble (alertas de encuestas). */
    /** Asignaciones de hospedadores (todas: vigentes e históricas). */
    public function asignacionesHospedadores(): HasMany
    {
        return $this->hasMany(InmuebleHospedador::class, 'id_rsv_catalogo_inmueble');
    }

    /** Hospedadores vigentes (hasta NULL). Puede haber varios a la vez. */
    public function hospedadores(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(\App\Models\User::class, 'rsv_inmueble_hospedadores', 'id_rsv_catalogo_inmueble', 'id_user')
            ->wherePivotNull('hasta')->withPivot(['id', 'desde'])->orderBy('name');
    }

    /** Propiedad (edificio / sede) a la que pertenece el apartamento; puede no tener. */
    public function propiedad(): BelongsTo
    {
        return $this->belongsTo(Propiedad::class, 'id_rsv_propiedad');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'responsable_user_id');
    }

    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class, 'id_rsv_catalogo_inmueble');
    }

    public function encuestas(): HasMany
    {
        return $this->hasMany(Encuesta::class, 'id_rsv_catalogo_inmueble');
    }

    /**
     * RELACIÓN: Un inmueble pertenece a una categoría o tipo de inmueble.
     */
    public function tipoInmueble(): BelongsTo
    {
        return $this->belongsTo(TipoInmueble::class, 'tipo_inmueble_id');
    }

    /**
     * RELACIÓN: Un inmueble posee un historial completo de tarifas por temporada.
     */
    public function tarifasTemporadas(): HasMany
    {
        return $this->hasMany(TarifaTemporada::class, 'id_rsv_catalogo_inmueble');
    }

    /**
     * RELACIÓN OPTIMIZADA: Obtiene de manera directa la última tarifa de temporada registrada.
     * Utiliza latestOfMany() para optimizar el rendimiento y evitar consultas N+1.
     */
    public function latestTarifa(): HasOne
    {
        return $this->hasOne(TarifaTemporada::class, 'id_rsv_catalogo_inmueble')->latestOfMany();
    }

    /**
     * RELACIÓN: Un inmueble puede tener múltiples bloqueos de fechas en el calendario
     * para prevenir el overbooking.
     */
    public function bloqueosCalendario(): HasMany
    {
        return $this->hasMany(BloqueoCalendario::class, 'id_rsv_catalogo_inmueble');
    }

    /**
     * RELACIÓN: Un inmueble cuenta con una galería multimedia (imágenes o vídeos promocionales).
     */
    public function multimedia(): HasMany
    {
        return $this->hasMany(InmuebleMultimedia::class, 'id_rsv_catalogo_inmueble');
    }

    /**
     * RELACIÓN: Un inmueble concentra múltiples transacciones de reservas a lo largo del tiempo.
     */
    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'id_rsv_catalogo_inmueble');
    }
}
