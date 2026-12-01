<?php

namespace Tests\Feature\Calidad;

use App\Services\Calidad\Busqueda\ConsultaTexto;
use App\Services\Calidad\Busqueda\Resaltador;
use Tests\TestCase;

/** Analizador de la consulta y resaltado (sin base de datos). */
class ConsultaTextoTest extends TestCase
{
    public function test_interpreta_operadores_frases_y_normaliza(): void
    {
        $c = new ConsultaTexto('Gestión +CALIDAD -borrador "Copias de Seguridad" SIS-MAN +de x');

        $this->assertSame([
            ['op' => '', 'texto' => 'gestion', 'frase' => false],
            ['op' => '+', 'texto' => 'calidad', 'frase' => false],
            ['op' => '-', 'texto' => 'borrador', 'frase' => false],
            ['op' => '', 'texto' => 'copias de seguridad', 'frase' => true],
            ['op' => '', 'texto' => 'sis man', 'frase' => true],        // "SIS-MAN" se vuelve frase
            ['op' => '', 'texto' => 'de', 'frase' => false],            // "+de" pierde el + (anularía todo en MySQL)
            ['op' => '', 'texto' => 'x', 'frase' => false],
        ], $c->terminos);

        $this->assertSame('gestion* calidad* "copias de seguridad" "sis man"', $c->booleana(), 'cortos y vacías fuera del índice');
        $this->assertSame(['calidad'], array_column($c->requeridos(), 'texto'));
        $this->assertSame(['x'], array_column($c->noIndexables(), 'texto'));
        $this->assertSame('borrador', $c->booleanaDe($c->excluidos()[0]));
    }

    public function test_ignora_operadores_sueltos_y_simbolos(): void
    {
        $c = new ConsultaTexto(' + - "" <script> (a) ');
        $this->assertSame(['script', 'a'], array_column($c->terminos, 'texto'));
        $this->assertTrue((new ConsultaTexto('   '))->vacia());
    }

    public function test_resalta_sobre_el_original_y_escapa(): void
    {
        $r = new Resaltador();
        $c = new ConsultaTexto('gestion "acta firmada"');

        $this->assertSame('Política de <mark>Gestión</mark> &amp; <mark>Gestiones</mark>', $r->todo('Política de Gestión & Gestiones', $c));
        $this->assertSame('<mark>Acta firmada</mark> &lt;x&gt;', $r->todo("Acta  firmada <x>", $c), 'frase con espacios dobles; colapsa espacios');
        $this->assertNull($r->fragmento('Nada que ver aquí', $c));

        $largo = str_repeat('palabra ', 100) . 'gestión final ' . str_repeat('relleno ', 100);
        $frag = $r->fragmento($largo, $c, 120);
        $this->assertStringStartsWith('… ', $frag);
        $this->assertStringEndsWith(' …', $frag);
        $this->assertStringContainsString('<mark>gestión</mark> final', $frag);
        $this->assertLessThan(200, mb_strlen(strip_tags($frag)));
    }
}
