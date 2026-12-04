<?php

namespace App\Models\Asociado;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Maestras\MaeTerceros;
use App\Models\Demografia\Ciudad;
use App\Models\Maestras\MaeDistritos;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Certificados\CarSiaApi;

class MaeAsociado extends Model
{
    use HasFactory;

    public $skipTerceroSync = false;

    /**
     * El nombre de la tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'mae_asociados';

    /**
     * Los atributos que son asignables masivamente (Mass Assignment).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        // ---------------------------------------------------------
        // GESTIÓN DE ARCHIVO FÍSICO
        // ---------------------------------------------------------
        'radicado',

        // ---------------------------------------------------------
        // DATOS DE IDENTIDAD Y DEMOGRÁFICOS
        // ---------------------------------------------------------
        'cedula',                  // en MaeTerceros se llama cod_ter
        'nombre1',                 // en MaeTerceros se llama nom1
        'nombre2',                 // en MaeTerceros se llama nom2
        'apellido1',               // en MaeTerceros se llama apl1
        'apellido2',               // en MaeTerceros se llama apl2
        'fecha_nacimiento',        // en MaeTerceros se llama fec_nac
        'lugar_expedicion_cedula', // en MaeTerceros se llama lugar_expcc
        'fecha_expedicion',        // en MaeTerceros se llama fec_expcc
        'estado_civil',            // en MaeTerceros se llama est_civil

        // ---------------------------------------------------------
        // DATOS DE CONTACTO
        // ---------------------------------------------------------
        'correo_pastor',  // en MaeTerceros se llama email
        'celular_pastor', // en MaeTerceros se llama tel
        'whatsapp',       // en MaeTerceros se llama cel

        // ---------------------------------------------------------
        // INFORMACIÓN MINISTERIAL Y CORPORATIVA
        // ---------------------------------------------------------
        'fecha_afiliacion', // en MaeTerceros se llama fec_afiliacion
        'distrito_actual',  // en MaeTerceros se llama cod_dist
        'ciudad_distrito',
        'direccion_distrito',
        'estado_pastor',
        'especificacion',
        'licencia',
        'pais',
        'iglesia_actual',   // en MaeTerceros se llama congrega

        // ---------------------------------------------------------
        // INFORMACIÓN FAMILIAR (CÓNYUGE)
        // ---------------------------------------------------------
        'cedula_esposa',  // en MaeTerceros se llama id_conyuge
        'nombre_esposa',  // en MaeTerceros se llama nom_conyug
        'correo_esposa',  // en MaeTerceros se llama mail_conyu
        'celular_esposa', // en MaeTerceros se llama tel1

        // ---------------------------------------------------------
        // SOPORTES DOCUMENTALES (ANEXOS)
        // ---------------------------------------------------------
        'doc_formulario_afiliacion',
        'doc_autorizacion_datos',
        'doc_cedula_pastor',
        'doc_cedula_esposa',
        'doc_licencia_pastoral',
        'doc_registro_matrimonio',
        'doc_id_hijos',

        // ---------------------------------------------------------
        // GESTIÓN DE ARCHIVO DIGITAL (ECM)
        // ---------------------------------------------------------
        'escaneado',
        'cargado_ecm',
        'ubicacion_ecm_link',
        'validado_archivo',

        // ---------------------------------------------------------
        // GESTIÓN DE ARCHIVO FÍSICO (COMPLEMENTO)
        // ---------------------------------------------------------
        'ubicacion_carpeta',
        'numero_caja',
        'cantidad_folios',
        'fecha_ingreso_archivo',
        'estado_conservacion',
        'custodia_actual',
        'observaciones_archivo',

        // ---------------------------------------------------------
        // METADATOS Y AUDITORÍA
        // ---------------------------------------------------------
        'observaciones_generales',
        'estado',
    ];

    /**
     * Los atributos que deben ser convertidos (casteados) a tipos nativos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        // Casteo a fechas (automáticamente se instancian como Carbon)
        'fecha_nacimiento'      => 'date',
        'fecha_expedicion'      => 'date',
        'fecha_afiliacion'      => 'date',
        'fecha_ingreso_archivo' => 'date',

        // Casteo a booleanos lógicos (true/false en vez de 1/0)
        'escaneado'             => 'boolean',
        'cargado_ecm'           => 'boolean',
        'validado_archivo'      => 'boolean',

        // Casteo a enteros
        'cantidad_folios'       => 'integer',
    ];

    /**
     * Sincroniza de forma casi simétrica `estado` y `estado_pastor` según reglas de negocio.
     */
    public function aplicarSimetriaEstados(): void
    {
        $estadoActual = trim((string) ($this->estado ?? ''));
        $pastorActual = trim((string) ($this->estado_pastor ?? ''));

        $estadoChanged = $this->isDirty('estado');
        $pastorChanged = $this->isDirty('estado_pastor');

        if ($pastorChanged && !$estadoChanged) {
            if (strcasecmp($pastorActual, 'Activo') === 0) {
                $this->estado = 'Activo';
                return;
            }
            if (strcasecmp($pastorActual, 'Suspendido') === 0) {
                $this->estado = 'Inactivo';
                return;
            }
        }

        if (strcasecmp($estadoActual, 'Inactivo') === 0) {
            if ($pastorActual === '' || strcasecmp($pastorActual, 'Activo') === 0) {
                $this->estado_pastor = 'Inactivo';
            }
        } elseif (strcasecmp($estadoActual, 'Activo') === 0) {
            if ($pastorActual === '' || strcasecmp($pastorActual, 'Inactivo') === 0) {
                $this->estado_pastor = 'Activo';
            }
        }
    }

    /**
     * Asigna los campos sincronizables de MaeAsociado sobre una instancia de MaeTerceros
     * sin ejecutar consultas adicionales (reutilizable en guardado individual y carga masiva).
     */
    public function sincronizarTerceroEnMemoria(MaeTerceros $tercero): void
    {
        // ---------------------------------------------------------
        // DATOS DE IDENTIDAD Y DEMOGRÁFICOS
        // ---------------------------------------------------------
        $tercero->cod_ter     = $this->cedula;
        $tercero->nom1        = $this->nombre1;
        $tercero->nom2        = $this->nombre2 ?? '';
        $tercero->apl1        = $this->apellido1;
        $tercero->apl2        = $this->apellido2 ?? '';
        $tercero->nom_ter     = trim(preg_replace('/\s+/', ' ', "{$this->nombre1} {$this->nombre2} {$this->apellido1} {$this->apellido2}"));
        $tercero->fec_nac     = $this->fecha_nacimiento;
        $tercero->fec_expcc   = $this->fecha_expedicion;
        $tercero->lugar_expcc = $this->lugar_expedicion_cedula ?? '';
        $tercero->est_civil   = $this->estado_civil ?? '';
        $tercero->pais        = $this->pais ?? 'Colombia';

        // ---------------------------------------------------------
        // DATOS DE CONTACTO
        // ---------------------------------------------------------
        $tercero->email       = $this->correo_pastor ?? '';
        $tercero->tel         = $this->celular_pastor ?? '';
        $tercero->cel         = $this->whatsapp ?? '';

        // ---------------------------------------------------------
        // INFORMACIÓN MINISTERIAL Y CORPORATIVA
        // ---------------------------------------------------------
        $tercero->fec_minis   = $this->fecha_afiliacion;
        $tercero->cod_dist    = $this->distrito_actual ?? '';
        $tercero->congrega    = mb_substr((string) ($this->iglesia_actual ?? ''), 0, 10, 'UTF-8');

        // ---------------------------------------------------------
        // INFORMACIÓN FAMILIAR (CÓNYUGE)
        // ---------------------------------------------------------
        $tercero->id_conyuge  = !empty($this->cedula_esposa) ? $this->cedula_esposa : null;
        $tercero->nom_conyug  = $this->nombre_esposa ?? '';
        $tercero->mail_conyu  = $this->correo_esposa ?? '';
        $tercero->tel1        = $this->celular_esposa ?? '';

        // Valores por defecto si se está creando un tercero nuevo
        if (!$tercero->exists) {
            $tercero->tdoc     = '13'; // Cédula por defecto
            $tercero->tip_pers = 'N';  // Persona natural
            $tercero->tipo_ter = 'A';  // Tipo Asociado
        }
    }

    /**
     * ====================================================================
     * EVENTOS DEL MODELO (Simetría de estados y Sincronización con MaeTerceros)
     * ====================================================================
     */
    protected static function booted()
    {
        static::saving(function ($asociado) {
            $asociado->aplicarSimetriaEstados();
        });

        static::created(function (MaeAsociado $asociado) {
            $asociado->radicado = 'R-' . $asociado->getKey();
            $asociado->saveQuietly();
        });

        static::saved(function ($asociado) {
            // Si se activó la bandera para omitir la sincronización (ej. carga masiva por lotes), detenemos la ejecución.
            if (isset($asociado->skipTerceroSync) && $asociado->skipTerceroSync === true) {
                return;
            }

            $tercero = MaeTerceros::where('cod_ter', $asociado->cedula)->first() ?? new MaeTerceros();
            $asociado->sincronizarTerceroEnMemoria($tercero);

            if (!$tercero->exists || $tercero->isDirty()) {
                $tercero->saveQuietly();
            }
        });
    }

    /**
     * ====================================================================
     * RELACIONES DEL MODELO
     * ====================================================================
     */

    /**
     * Relación 1 a 1 bidireccional: Un Asociado pertenece a un único Tercero.
     *
     * @return BelongsTo
     */
    public function tercero()
    {
        return $this->belongsTo(MaeTerceros::class, 'cedula', 'cod_ter');
    }

    /**
     * Relación: Un asociado pertenece a una ciudad.
     *
     * @return BelongsTo
     */
    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class, 'ciudad_distrito', 'id_ciudad');
    }

    /**
     * Relación: Un asociado pertenece a un distrito.
     *
     * @return BelongsTo
     */
    public function distrito()
    {
        return $this->belongsTo(MaeDistritos::class, 'distrito_actual', 'COD_DIST');
    }

    /**
     * Relación: Un asociado puede tener múltiples registros en la API de Cartera SIA.
     */
    public function registrosSiaApi()
    {
        return $this->hasMany(CarSiaApi::class, 'cedula', 'tercero');
    }

    /**
     * ====================================================================
     * ACCESORES Y MUTADORES (Virtual Attributes)
     * ====================================================================
     */

    /**
     * Accessor: Permite obtener el nombre completo del asociado fácilmente en las vistas.
     * Uso en código: {{ $asociado->nombre_completo }}
     *
     * @return string
     */
    public function getNombreCompletoAttribute()
    {
        return trim(preg_replace('/\s+/', ' ', "{$this->nombre1} {$this->nombre2} {$this->apellido1} {$this->apellido2}"));
    }
}
