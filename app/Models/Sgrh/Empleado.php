<?php

namespace App\Models\Sgrh;

use App\Models\Maestras\MaeTerceros;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Empleado extends Model
{
    use HasFactory;

    protected $table = 'sgrh_empleados';

    protected $fillable = [
        'cod_ter',
        'estado',
        'fecha_retiro',
        // Contacto corporativo propio del colaborador (no del cargo: un mismo cargo puede
        // tener varias personas, cada una con su propio teléfono/correo corporativo).
        'telefono_corporativo',
        'celular_corporativo',
        'ext_corporativo',
        'correo_corporativo',
        'gmail_corporativo',
        'eps',
        'arl',
        'fondo_pension',
        // Segundo fondo de pensión: preparación para la reforma pensional (Ley 2381 de
        // 2024) — un colaborador puede terminar cotizando a dos fondos a la vez.
        'fondo_pension_2',
        'tipo_sangre',
        'contacto_emergencia_nombre',
        'contacto_emergencia_telefono',
        'foto_perfil',
        'observaciones',
    ];

    /**
     * Antes un colaborador podía quedar 'inactivo' o 'retirado' (ver
     * ContratoController::sincronizarEstadoColaborador()) sin que su cuenta de acceso
     * (App\Models\User, enlazada por correo_corporativo) se enterara — seguía pudiendo
     * iniciar sesión con normalidad. Cualquier cambio de estado, venga de donde venga
     * (retiro definitivo, vencimiento de contrato, reactivación), sincroniza el bloqueo real
     * del login — no solo el caso de "retiro definitivo" a mano.
     */
    protected static function booted(): void
    {
        static::updated(function (Empleado $empleado) {
            if ($empleado->wasChanged('estado')) {
                $empleado->sincronizarBloqueoDeUsuario();
            }
        });
    }

    public function sincronizarBloqueoDeUsuario(): void
    {
        $user = $this->user;
        if (!$user) {
            return;
        }

        $user->update(['bloqueado' => $this->estado !== 'activo']);
    }

    protected $casts = [
        'fecha_retiro' => 'date',
    ];

    /**
     * Tercero (MaeTerceros) del que este empleado toma su identificación,
     * nombre y datos de contacto. Enlace de solo lectura por ahora.
     */
    public function tercero()
    {
        return $this->belongsTo(MaeTerceros::class, 'cod_ter', 'cod_ter');
    }

    /**
     * Cargo del catálogo sgrh_cargos que ocupa este colaborador (opcional). cargo_id ya NO es
     * columna propia — se deriva de contratoActivo (ver getCargoIdAttribute()), así que este
     * belongsTo funciona igual: internamente lee $this->cargo_id, que pasa por el accessor.
     */
    public function cargo()
    {
        return $this->belongsTo(Cargo::class, 'cargo_id');
    }

    /**
     * Historial de contratos, del más reciente al más antiguo por fecha_creacion_contrato (no
     * fecha_inicio: esta última puede quedar sin definir en contratos Indefinido, y ordenar por
     * un campo que puede ser null dejaría esos registros fuera de lugar). Una renovación es el
     * mismo contrato continuado en un registro nuevo, así que el más reciente ya es siempre el
     * vigente — no hace falta forzar el estado 'Activo' aparte.
     */
    public function contratos()
    {
        return $this->hasMany(Contrato::class, 'empleado_id')
            ->latest('fecha_creacion_contrato');
    }

    /**
     * Contrato vigente del colaborador (el más reciente con estado='Activo'), si tiene uno.
     */
    public function contratoActivo()
    {
        return $this->hasOne(Contrato::class, 'empleado_id')
            ->where('estado', 'Activo')
            ->latestOfMany('fecha_creacion_contrato');
    }

    /**
     * Fecha de ingreso, cargo y salario ya NO son columnas propias de Empleado — el contrato
     * es la única fuente (no se editan directo aquí, ver EmpleadoController). Se derivan del
     * contrato activo; sin contrato activo, no hay fecha/cargo/salario "oficial" que mostrar.
     */
    public function getFechaIngresoAttribute()
    {
        return $this->contratoActivo?->fecha_inicio;
    }

    public function getCargoIdAttribute()
    {
        return $this->contratoActivo?->cargo_id;
    }

    /** Área actual: la del cargo del contrato activo más reciente (null si no tiene). */
    public function getAreaActualIdAttribute(): ?int
    {
        $cargoId = $this->cargo_id;

        return $cargoId ? Cargo::whereKey($cargoId)->value('sgrh_area_id') : null;
    }

    public function getSalarioAsignadoAttribute()
    {
        return $this->contratoActivo?->salario_contrato;
    }

    public function dependientes()
    {
        return $this->hasMany(Dependiente::class, 'empleado_id')->orderBy('nombre1');
    }

    /**
     * Los estudios "en curso" (fecha_terminacion null) van primero — MySQL ordena NULL como el
     * valor más chico, así que un simple ->latest() los mandaría al final de la lista, detrás
     * de todos los ya terminados, cuando en la práctica son los más relevantes de mostrar.
     */
    public function estudios()
    {
        return $this->hasMany(Estudio::class, 'empleado_id')
            ->orderByRaw('fecha_terminacion IS NULL DESC')
            ->latest('fecha_terminacion');
    }

    public function getNombreCompletoAttribute()
    {
        if (!$this->tercero) {
            return '';
        }

        return trim(preg_replace('/\s+/', ' ', "{$this->tercero->nom1} {$this->tercero->nom2} {$this->tercero->apl1} {$this->tercero->apl2}"));
    }

    /**
     * «APELLIDOS, NOMBRES» para listados que se leen y ordenan por apellido (p. ej. saldos de
     * vacaciones). nombre_completo se deja igual porque lo usan muchas otras vistas y correos.
     */
    public function getNombreApellidosAttribute(): string
    {
        if (!$this->tercero) {
            return '';
        }

        $apellidos = trim(preg_replace('/\s+/', ' ', "{$this->tercero->apl1} {$this->tercero->apl2}"));
        $nombres = trim(preg_replace('/\s+/', ' ', "{$this->tercero->nom1} {$this->tercero->nom2}"));

        return $apellidos !== '' && $nombres !== '' ? "{$apellidos}, {$nombres}" : ($apellidos . $nombres);
    }

    /**
     * Búsqueda por nombre en los listados de RRHH: cada palabra debe aparecer en algún nombre
     * o apellido, así «valenzuela herrera» o «aderley valenzuela» encuentran a la misma persona.
     */
    public function scopeBuscarPorNombre($query, ?string $texto)
    {
        foreach (preg_split('/\s+/', trim((string) $texto), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $query->whereHas('tercero', function ($q) use ($palabra) {
                $q->where('nom1', 'like', "%{$palabra}%")
                    ->orWhere('nom2', 'like', "%{$palabra}%")
                    ->orWhere('apl1', 'like', "%{$palabra}%")
                    ->orWhere('apl2', 'like', "%{$palabra}%");
            });
        }

        return $query;
    }

    /*
     * Expresiones SQL para ORDER BY en listados paginados en la base (colaboradores, contratos,
     * solicitudes). $columnaEmpleadoId es la columna de la consulta principal que tiene el id del
     * colaborador, p. ej. 'sgrh_empleados.id' o 'sgrh_contratos.empleado_id'. Solo se llaman con
     * literales del código, nunca con datos del usuario.
     */
    public static function sqlOrdenApellidos(string $columnaEmpleadoId): string
    {
        return "(SELECT CONCAT_WS(' ', NULLIF(TRIM(t.apl1), ''), NULLIF(TRIM(t.apl2), ''), NULLIF(TRIM(t.nom1), ''), NULLIF(TRIM(t.nom2), ''))"
            . " FROM sgrh_empleados e_ord JOIN MaeTerceros t ON t.cod_ter = e_ord.cod_ter WHERE e_ord.id = {$columnaEmpleadoId})";
    }

    /** Cargo del contrato activo (el mismo criterio que contratoActivo()). */
    public static function sqlOrdenCargo(string $columnaEmpleadoId): string
    {
        return "(SELECT c_ord.nombre FROM sgrh_contratos ct_ord JOIN sgrh_cargos c_ord ON c_ord.id = ct_ord.cargo_id"
            . " WHERE ct_ord.empleado_id = {$columnaEmpleadoId} AND ct_ord.estado = 'Activo'"
            . ' ORDER BY ct_ord.fecha_creacion_contrato DESC LIMIT 1)';
    }

    /** Fecha de ingreso = fecha_inicio del contrato activo (ver getFechaIngresoAttribute()). */
    public static function sqlOrdenFechaIngreso(string $columnaEmpleadoId): string
    {
        return "(SELECT ct_ord.fecha_inicio FROM sgrh_contratos ct_ord WHERE ct_ord.empleado_id = {$columnaEmpleadoId}"
            . " AND ct_ord.estado = 'Activo' ORDER BY ct_ord.fecha_creacion_contrato DESC LIMIT 1)";
    }

    /**
     * Cuenta de login (User) de este colaborador, resuelta por coincidencia de correo —
     * correo_corporativo no es una FK real a users, es el mismo criterio que ya usa
     * User::getCargoAttribute() para el módulo legado (GdoCargo::where('correo_corporativo',
     * $this->email)). Sin esto no hay forma de saber a quién notificarle ni qué Empleado
     * corresponde al usuario logueado (ver VacacionAprobadorResolver::empleadoDeUsuario()).
     */
    public function getUserAttribute(): ?User
    {
        if (empty($this->correo_corporativo)) {
            return null;
        }

        return User::where('email', $this->correo_corporativo)->first();
    }

    public function vacacionSolicitudes()
    {
        return $this->hasMany(VacacionSolicitud::class, 'empleado_id')->latest('fecha_inicio');
    }

    public function vacacionAjustes()
    {
        return $this->hasMany(VacacionSaldoAjuste::class, 'empleado_id')->latest();
    }

    public function permisoSolicitudes()
    {
        return $this->hasMany(PermisoSolicitud::class, 'empleado_id')->latest('fecha_inicio');
    }

    /**
     * Antigüedad en meses completos, o null si la fecha de ingreso no está determinada
     * (contrato Indefinido sin fecha_inicio registrada) — VacacionValidador bloquea el
     * autoservicio de solicitud en ese caso.
     */
    public function getAntiguedadEnMesesAttribute(): ?int
    {
        if ($this->fecha_ingreso === null) {
            return null;
        }

        return (int) $this->fecha_ingreso->diffInMonths(now());
    }
}
