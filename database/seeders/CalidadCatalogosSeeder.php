<?php

namespace Database\Seeders;

use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\EstadoDocumento;
use App\Models\Calidad\TipoDocumental;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Catálogos iniciales del módulo Calidad. Idempotente: no pisa lo que ya exista.
 *
 *  1. Código de las áreas (sgrh_areas.codigo) solo donde esté vacío.
 *  2. Tipos documentales y estados del documento.
 *  3. Precarga de cal_area_usuario desde SGRH (usuario ↔ empleado por correo corporativo →
 *     contrato activo → cargo → área). El cargo responsable del área entra como "responsable";
 *     el resto como "consulta". Lo demás se asigna desde la pantalla de áreas del módulo.
 *
 *   php artisan db:seed --class=CalidadCatalogosSeeder
 */
class CalidadCatalogosSeeder extends Seeder
{
    /** Códigos sugeridos por nombre de área (en mayúsculas, sin tildes). */
    private const CODIGOS_AREA = [
        'SISTEMAS' => 'SIS', 'CONTABILIDAD' => 'CON', 'RRHH' => 'TH', 'TALENTO HUMANO' => 'TH',
        'ARCHIVO' => 'ARC', 'CARTERA' => 'CAR', 'CREDITOS' => 'CRE', 'CREDITO HIPOTECARIO - EPS Y RETIROS' => 'RET',
        'EXEQUIALES' => 'EXE', 'GERENCIA' => 'GER', 'LIBRERIA' => 'LIB', 'PRESIDENCIA' => 'PRE',
        'RECEPCION' => 'REC', 'SEGUROS' => 'SEG', 'SUPERNUMERARIO' => 'SUP', 'TESORERIA' => 'TES',
        'AUXILIAR DE SERVICIOS GENERALES' => 'ASG', 'JURIDICA' => 'JUR', 'CALIDAD' => 'CAL',
    ];

    private const TIPOS = [
        'ACT' => 'Acta', 'CON' => 'Contrato', 'MAN' => 'Manual', 'PRO' => 'Procedimiento',
        'POL' => 'Política', 'INF' => 'Informe', 'CIR' => 'Circular', 'RES' => 'Resolución',
        'FAC' => 'Factura', 'FOR' => 'Formato', 'OFI' => 'Oficio', 'EST' => 'Estatutos', 'OTR' => 'Otro',
    ];

    /** codigo => [nombre, color Bootstrap, es_vigente, orden] */
    private const ESTADOS = [
        'vigente'     => ['Vigente', 'success', true, 1],
        'en_revision' => ['En revisión', 'warning', false, 2],
        'obsoleto'    => ['Obsoleto', 'secondary', false, 3],
        'anulado'     => ['Anulado', 'danger', false, 4],
    ];

    public function run(): void
    {
        $this->codigosDeArea();

        foreach (self::TIPOS as $codigo => $nombre) {
            TipoDocumental::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre, 'activo' => true]);
        }

        foreach (self::ESTADOS as $codigo => [$nombre, $color, $vigente, $orden]) {
            EstadoDocumento::firstOrCreate(
                ['codigo' => $codigo],
                ['nombre' => $nombre, 'color' => $color, 'es_vigente' => $vigente, 'orden' => $orden, 'activo' => true],
            );
        }

        $this->precargarAreasDesdeSgrh();
    }

    private function codigosDeArea(): void
    {
        $usados = DB::table('sgrh_areas')->whereNotNull('codigo')->pluck('codigo')->map(fn ($c) => strtoupper($c))->all();

        foreach (DB::table('sgrh_areas')->whereNull('codigo')->orderBy('id')->get(['id', 'nombre']) as $area) {
            $nombre = strtoupper(Str::ascii(trim($area->nombre)));
            $base   = self::CODIGOS_AREA[$nombre]
                ?? substr(preg_replace('/[^A-Z]/', '', $nombre) ?: 'AREA', 0, 3);

            $codigo = $base;
            for ($i = 2; in_array($codigo, $usados, true); $i++) {
                $codigo = substr($base, 0, 3) . $i;
            }

            DB::table('sgrh_areas')->where('id', $area->id)->update(['codigo' => $codigo]);
            $usados[] = $codigo;
        }
    }

    private function precargarAreasDesdeSgrh(): void
    {
        $filas = DB::table('users')
            ->join('sgrh_empleados as e', 'e.correo_corporativo', '=', 'users.email')
            ->join('sgrh_contratos as c', 'c.empleado_id', '=', 'e.id')
            ->join('sgrh_cargos as g', 'g.id', '=', 'c.cargo_id')
            ->join('sgrh_areas as a', 'a.id', '=', 'g.sgrh_area_id')
            ->where('c.estado', 'Activo') // mismo criterio que Sgrh\Empleado::contratoActivo()
            ->select('users.id as user_id', 'a.id as area_id', 'g.id as cargo_id', 'a.cargo_responsable_id')
            ->get();

        foreach ($filas as $f) {
            AreaUsuario::firstOrCreate(
                ['area_id' => $f->area_id, 'user_id' => $f->user_id],
                ['rol' => $f->cargo_id === $f->cargo_responsable_id ? AreaUsuario::RESPONSABLE : AreaUsuario::CONSULTA],
            );
        }
    }
}
