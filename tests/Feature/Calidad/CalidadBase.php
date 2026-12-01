<?php

namespace Tests\Feature\Calidad;

use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\Calidad\EstadoDocumento;
use App\Models\Calidad\Permiso;
use App\Models\Calidad\TipoDocumental;
use App\Models\Sgrh\Area;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso;
use App\Services\Calidad\Permisos\ResolvedorPermisos;
use Database\Seeders\CalidadPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Datos y ayudantes comunes de las pruebas del módulo Calidad (base "testing"). No define cómo se
 * limpian los datos: CalidadTestCase usa una transacción que se revierte y
 * CalidadDatosConfirmadosTestCase confirma y borra lo creado (necesario para FULLTEXT).
 */
abstract class CalidadBase extends TestCase
{
    protected Area $sis;
    protected Area $con;
    protected Carpeta $carpeta;
    protected int $tipoId;
    protected int $estadoId;
    private int $consecutivo = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->antesDeCrearDatos();

        $this->seed(CalidadPermissionsSeeder::class);
        CalidadAcceso::olvidar();

        $this->sis = Area::create(['nombre' => 'SISTEMAS (prueba)', 'codigo' => 'TSIS', 'activo' => true]);
        $this->con = Area::create(['nombre' => 'CONTABILIDAD (prueba)', 'codigo' => 'TCON', 'activo' => true]);
        $this->tipoId = TipoDocumental::create(['nombre' => 'Manual (prueba)', 'codigo' => 'TMAN'])->id;
        $this->estadoId = EstadoDocumento::create(['nombre' => 'Vigente (prueba)', 'codigo' => 'tvigente', 'es_vigente' => true])->id;

        // Raíz con permisos propios VACÍOS: sus documentos solo los ven el área propietaria
        // (piso) y el administrador. Cada prueba agrega los permisos que necesita.
        $this->carpeta = $this->nuevaCarpeta('Raíz de prueba');
    }

    /** Gancho entre el arranque de la app y la creación de los datos base. */
    protected function antesDeCrearDatos(): void
    {
    }

    protected function tearDown(): void
    {
        CalidadAcceso::olvidar();
        parent::tearDown();
    }

    /**
     * Usuario con permisos calidad.* (por defecto entrar + escribir, como el perfil calidad.editor;
     * lo que realmente puede escribir lo decide su rol en cada área) y, opcionalmente, áreas: [Area, rol].
     */
    protected function usuario(array $permisos = [CalidadAcceso::ACCEDER, CalidadAcceso::ESCRIBIR], array $areas = []): User
    {
        $user = User::factory()->create();
        if ($permisos) {
            $this->asignarPerfil($user, $permisos);
        }
        foreach ($areas as [$area, $rol]) {
            AreaUsuario::create(['area_id' => $area->id, 'user_id' => $user->id, 'rol' => $rol]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        CalidadAcceso::olvidar();

        return $user->fresh();
    }

    /**
     * Asigna permisos como lo hace la app real: un PERFIL (rol) en la tabla `actions` (User::roles()
     * está sobrescrito sobre esa tabla) + su reflejo en model_has_permissions, como hace
     * PermisosPorRolService. Spatie resuelve `can()` por el rol; el permiso directo solo no basta
     * porque User::hasDirectPermission() está sobrescrito y compara por nombre.
     */
    private function asignarPerfil(User $user, array $permisos): void
    {
        $rol = Role::create(['name' => 'prueba.calidad.' . uniqid(), 'guard_name' => 'web']);
        $rol->givePermissionTo($permisos);

        $fila = ['role_id' => $rol->id];
        if (Schema::hasColumn('actions', 'user_id')) {
            $fila['user_id'] = $user->id;
        }
        if (Schema::hasColumn('actions', 'user_email')) {
            $fila['user_email'] = $user->email;
        }
        DB::table('actions')->insert($fila + ['created_at' => now(), 'updated_at' => now()]);

        foreach (Permission::whereIn('name', $permisos)->where('guard_name', 'web')->pluck('id') as $pid) {
            DB::table('model_has_permissions')->insert([
                'permission_id' => $pid, 'model_type' => User::class, 'model_id' => $user->id,
            ]);
        }
    }

    protected function administrador(): User
    {
        return $this->usuario(CalidadAcceso::ROLES['calidad.admin']);
    }

    /** Documento del área $area en $this->carpeta (o la de $extra['carpeta_id']); hereda sus permisos. */
    protected function documento(Area $area, User $autor, array $extra = []): Documento
    {
        $this->consecutivo++;

        return Documento::create(array_merge([
            'radicado'           => "T-{$area->codigo}-{$this->consecutivo}",
            'carpeta_id'         => $this->carpeta->id,
            'area_id'            => $area->id,
            'tipo_documental_id' => $this->tipoId,
            'estado_id'          => $this->estadoId,
            'titulo'             => "Documento {$this->consecutivo}",
            'asunto'             => 'Prueba',
            'fecha_documento'    => now()->toDateString(),
            'subido_por'         => $autor->id,
        ], $extra));
    }

    /**
     * Carpeta nueva como la crea CarpetaService: raíz con permisos propios (aquí VACÍOS, sin área
     * dueña) o subcarpeta que hereda de su padre.
     */
    protected function nuevaCarpeta(string $nombre, ?Carpeta $padre = null): Carpeta
    {
        $c = Carpeta::create([
            'nombre' => $nombre, 'parent_id' => $padre?->id, 'path' => '/', 'nivel' => $padre ? $padre->nivel + 1 : 0,
            'hereda_permisos' => (bool) $padre, 'fuente_permisos_id' => $padre ? ($padre->fuente_permisos_id ?: $padre->id) : null,
        ]);
        $c->update(['path' => ($padre?->path ?? '/') . $c->id . '/'] + ($padre ? [] : ['fuente_permisos_id' => $c->id]));

        return $c->fresh();
    }

    /** Permiso propio directo (el elemento NO debe heredar). Sujeto: [Area|User|null=todos]. */
    protected function permitir(Carpeta|Documento $elemento, Area|User|null $sujeto, int $nivel): Permiso
    {
        $this->assertFalse((bool) $elemento->fresh()->hereda_permisos, 'permitir() solo sobre elementos con permisos propios');

        return Permiso::create([
            'permisible_type' => Permiso::tipoDe($elemento), 'permisible_id' => $elemento->id,
            'sujeto_type' => match (true) { $sujeto instanceof Area => Permiso::AREA, $sujeto instanceof User => Permiso::USUARIO, default => Permiso::TODOS },
            'sujeto_id' => $sujeto?->id ?? 0, 'nivel' => $nivel,
        ]);
    }

    protected function nivel(?User $user, Carpeta|Documento $elemento): int
    {
        return app(ResolvedorPermisos::class)->nivel($user, $elemento->fresh());
    }

    /** PDF real mínimo (1 página) con título, autor y texto; contenido distinto según $texto. */
    protected function pdf(string $texto = 'Contenido de prueba', ?string $titulo = 'Manual de prueba', ?string $autor = 'Oficina de Sistemas', string $nombre = 'manual.pdf'): \Illuminate\Http\UploadedFile
    {
        return $this->pdfPaginas([$texto], $titulo, $autor, $nombre);
    }

    /**
     * PDF real con una página por elemento de $paginas. Cada página es un texto o una lista de
     * líneas. Un texto vacío produce una página sin texto (como una hoja escaneada).
     */
    protected function pdfPaginas(array $paginas, ?string $titulo = 'Manual de prueba', ?string $autor = 'Oficina de Sistemas', string $nombre = 'manual.pdf'): \Illuminate\Http\UploadedFile
    {
        $esc = fn ($s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
        $n = count($paginas);
        // 1 catálogo, 2 páginas, 3 fuente, 4 info; luego por página: objeto página + contenido.
        $kids = implode(' ', array_map(fn ($i) => (5 + 2 * $i) . ' 0 R', range(0, $n - 1)));
        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            "<< /Type /Pages /Kids [{$kids}] /Count {$n} >>",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< ' . ($titulo !== null ? "/Title ({$esc($titulo)}) " : '') . ($autor !== null ? "/Author ({$esc($autor)}) " : '') . '>>',
        ];
        foreach (array_values($paginas) as $i => $contenido) {
            $lineas = array_filter((array) $contenido, fn ($l) => $l !== '');
            $stream = $lineas
                ? 'BT /F1 12 Tf 14 TL 72 720 Td ' . implode(' ', array_map(fn ($l) => "({$esc($l)}) Tj T*", $lineas)) . ' ET'
                : '';
            $objetos[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents ' . (6 + 2 * $i) . ' 0 R /Resources << /Font << /F1 3 0 R >> >> >>';
            $objetos[] = '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}\nendstream";
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objetos as $i => $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objetos) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }
        $pdf .= "trailer\n<< /Size " . (count($objetos) + 1) . " /Root 1 0 R /Info 4 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return \Illuminate\Http\UploadedFile::fake()->createWithContent($nombre, $pdf);
    }

    /** Radicados visibles para el usuario entre los documentos dados. */
    protected function visibles(?User $user, Documento ...$docs): array
    {
        return Documento::visiblesPara($user)
            ->whereIn('id', array_map(fn ($d) => $d->id, $docs))
            ->orderBy('id')->pluck('radicado')->all();
    }
}
