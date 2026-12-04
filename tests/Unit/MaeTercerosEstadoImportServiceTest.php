<?php

namespace Tests\Unit;

use App\Services\Maestras\MaeTercerosEstadoImportService;
use Illuminate\Container\Container;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidatorFactory;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

class MaeTercerosEstadoImportServiceTest extends TestCase
{
    private FakeMaeTercerosDatabase $database;

    protected function setUp(): void
    {
        parent::setUp();

        $this->database = new FakeMaeTercerosDatabase([
            '00123' => ['cod_ter' => '00123', 'cod_est' => 7, 'nom_ter' => 'Tercero activo'],
            '456' => ['cod_ter' => '456', 'cod_est' => 7, 'nom_ter' => 'Tercero inactivo'],
        ]);

        $container = new Container;
        $container->instance('db', $this->database);
        $translator = new Translator(new ArrayLoader, 'en');
        $container->instance('translator', $translator);
        $container->instance('validator', new ValidatorFactory($translator, $container));
        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);

        parent::tearDown();
    }

    public function test_it_updates_only_cod_est_for_matching_ids_and_reports_missing_ids(): void
    {
        $ruta = $this->crearExcel([
            ['Estado', 'Cédula'],
            ['ACTIVO', '00123'],
            ['Inactivo', '456'],
            ['ACTIVO', '789'],
        ]);

        try {
            $resultado = (new MaeTercerosEstadoImportService)->actualizarDesdeExcel($ruta);
        } finally {
            unlink($ruta);
        }

        $this->assertSame([
            'leidos' => 3,
            'actualizados' => 2,
            'no_encontrados' => 1,
        ], $resultado);
        $this->assertSame([
            '00123' => ['cod_ter' => '00123', 'cod_est' => 5, 'nom_ter' => 'Tercero activo'],
            '456' => ['cod_ter' => '456', 'cod_est' => 1, 'nom_ter' => 'Tercero inactivo'],
        ], $this->database->records());
    }

    public function test_it_previews_the_updates_without_changing_records(): void
    {
        $ruta = $this->crearExcel([
            ['Cédula', 'Estado'],
            ['00123', 'ACTIVO'],
            ['456', 'INACTIVO'],
            ['789', 'ACTIVO'],
        ]);

        try {
            $analisis = (new MaeTercerosEstadoImportService)->analizarDesdeExcel($ruta);
        } finally {
            unlink($ruta);
        }

        $this->assertSame(3, $analisis['total']);
        $this->assertSame(2, $analisis['coinciden']);
        $this->assertSame(1, $analisis['no_encontrados']);
        $this->assertSame(1, $analisis['activos']);
        $this->assertSame(1, $analisis['inactivos']);
        $this->assertSame(7, $analisis['registros'][0]['cod_est_actual']);
        $this->assertSame(5, $analisis['registros'][0]['estado']);
        $this->assertFalse($analisis['registros'][2]['coincide']);
        $this->assertSame(0, $this->database->transactions());
        $this->assertSame(7, $this->database->records()['00123']['cod_est']);
    }

    public function test_it_rejects_invalid_rows_before_opening_a_database_transaction(): void
    {
        $ruta = $this->crearExcel([
            ['Cédula', 'Estado'],
            ['00123', 'PENDIENTE'],
        ]);

        try {
            (new MaeTercerosEstadoImportService)->actualizarDesdeExcel($ruta);
            self::fail('Se esperaba que el Excel inválido fuera rechazado.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString(
                'No se aplicaron cambios',
                $exception->errors()['archivo_estados'][0]
            );
        } finally {
            unlink($ruta);
        }

        $this->assertSame(0, $this->database->transactions());
        $this->assertSame(7, $this->database->records()['00123']['cod_est']);
    }

    private function crearExcel(array $filas): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'mae_ter_estado_');
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($filas);
        (new Xlsx($spreadsheet))->save($ruta);
        $spreadsheet->disconnectWorksheets();

        return $ruta;
    }
}

class FakeMaeTercerosDatabase
{
    private int $transactionCount = 0;

    public function __construct(private array $terceros) {}

    public function transaction(callable $callback): mixed
    {
        $this->transactionCount++;

        return $callback();
    }

    public function table(string $tabla): FakeMaeTercerosQuery
    {
        if ($tabla !== 'MaeTerceros') {
            throw new \RuntimeException("Tabla inesperada: {$tabla}");
        }

        return new FakeMaeTercerosQuery($this->terceros);
    }

    public function records(): array
    {
        return $this->terceros;
    }

    public function transactions(): int
    {
        return $this->transactionCount;
    }
}

class FakeMaeTercerosQuery
{
    private array $ids = [];

    public function __construct(private array &$terceros) {}

    public function whereIn(string $columna, array $ids): self
    {
        if ($columna !== 'cod_ter') {
            throw new \RuntimeException("Columna inesperada: {$columna}");
        }

        $this->ids = array_map('strval', $ids);

        return $this;
    }

    public function pluck(string $columna): Collection
    {
        return collect(array_map(
            fn ($id) => $this->terceros[$id][$columna],
            array_values(array_filter($this->ids, fn ($id) => isset($this->terceros[$id])))
        ));
    }

    public function get(array $columnas): Collection
    {
        $registros = [];

        foreach (array_filter($this->ids, fn ($id) => isset($this->terceros[$id])) as $id) {
            $registros[] = (object) array_intersect_key(
                $this->terceros[$id],
                array_flip($columnas)
            );
        }

        return collect($registros);
    }

    public function update(array $valores): int
    {
        $actualizados = 0;

        foreach ($this->ids as $id) {
            if (! isset($this->terceros[$id])) {
                continue;
            }

            $this->terceros[$id] = array_merge($this->terceros[$id], $valores);
            $actualizados++;
        }

        return $actualizados;
    }
}
