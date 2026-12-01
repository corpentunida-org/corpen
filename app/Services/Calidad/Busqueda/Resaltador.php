<?php

namespace App\Services\Calidad\Busqueda;

use Illuminate\Support\Str;

/**
 * Resalta con <mark> los términos buscados sobre el texto ORIGINAL (con tildes y mayúsculas),
 * aunque la coincidencia se calcule sin tildes. Todo el texto se escapa: el HTML resultante es
 * seguro para imprimirse con {!! !!}.
 */
class Resaltador
{
    /**
     * Recorte de ~$largo caracteres alrededor de la primera coincidencia, con los términos
     * resaltados. null si el texto no contiene ningún término.
     */
    public function fragmento(string $texto, ConsultaTexto $consulta, int $largo = 260): ?string
    {
        [$normal, $chars] = $this->normalizarConMapa($texto);
        $rangos = $this->rangos($normal, $consulta);
        if (!$rangos) {
            return null;
        }

        $total = count($chars);
        $inicio = max(0, $rangos[0][0] - intdiv($largo, 3));
        $fin = min($total, $inicio + $largo);
        // Ajusta a límites de palabra (máximo 20 caracteres) para no empezar ni terminar a medias.
        for ($i = 0; $i < 20 && $inicio > 0 && !ctype_space($chars[$inicio - 1]); $i++) {
            $inicio--;
        }
        for ($i = 0; $i < 20 && $fin < $total && !ctype_space($chars[$fin]); $i++) {
            $fin++;
        }

        return ($inicio > 0 ? '… ' : '') . $this->html($chars, $rangos, $inicio, $fin) . ($fin < $total ? ' …' : '');
    }

    /** El texto completo con los términos resaltados (para títulos). Si no hay coincidencias, solo escapado. */
    public function todo(string $texto, ConsultaTexto $consulta): string
    {
        [$normal, $chars] = $this->normalizarConMapa($texto);

        return $this->html($chars, $this->rangos($normal, $consulta), 0, count($chars));
    }

    // ── Internos ──────────────────────────────────────────────────────────────

    /**
     * Versión normalizada con la MISMA cantidad de caracteres que el original (un carácter ASCII
     * por cada carácter original), para que las posiciones coincidan.
     *
     * @return array{0: string, 1: string[]}
     */
    private function normalizarConMapa(string $texto): array
    {
        $chars = mb_str_split(str_replace(["\r\n", "\r"], "\n", $texto));
        $normal = '';
        foreach ($chars as $c) {
            $a = strtolower(Str::ascii($c));
            $normal .= ($a !== '' && ctype_alnum($a[0])) ? $a[0] : ' ';
        }

        return [$normal, $chars];
    }

    /** @return array<int, array{0: int, 1: int}> rangos [inicio, fin) ordenados y sin solaparse */
    private function rangos(string $normal, ConsultaTexto $consulta): array
    {
        $patrones = [];
        foreach ($consulta->frases() as $f) {
            $patrones[] = '\b' . implode('\s+', array_map(fn ($p) => preg_quote($p, '/'), explode(' ', $f))) . '\b';
        }
        foreach ($consulta->palabrasParaResaltar() as $p) {
            $patrones[] = '\b' . preg_quote($p, '/') . '[a-z0-9]*';   // prefijo, como el comodín de la búsqueda
        }
        if (!$patrones) {
            return [];
        }

        preg_match_all('/' . implode('|', $patrones) . '/', $normal, $m, PREG_OFFSET_CAPTURE);
        $rangos = [];
        foreach ($m[0] as [$txt, $pos]) {
            $rangos[] = [$pos, $pos + strlen($txt)];
        }
        usort($rangos, fn ($a, $b) => $a[0] <=> $b[0]);

        $unidos = [];
        foreach ($rangos as $r) {
            if ($unidos && $r[0] <= $unidos[count($unidos) - 1][1]) {
                $unidos[count($unidos) - 1][1] = max($unidos[count($unidos) - 1][1], $r[1]);
            } else {
                $unidos[] = $r;
            }
        }

        return $unidos;
    }

    private function html(array $chars, array $rangos, int $inicio, int $fin): string
    {
        $html = '';
        $pos = $inicio;
        foreach ($rangos as [$a, $b]) {
            if ($b <= $inicio || $a >= $fin) {
                continue;
            }
            $a = max($a, $inicio);
            $b = min($b, $fin);
            $html .= e(implode('', array_slice($chars, $pos, $a - $pos)));
            $html .= '<mark>' . e(implode('', array_slice($chars, $a, $b - $a))) . '</mark>';
            $pos = $b;
        }
        $html .= e(implode('', array_slice($chars, $pos, $fin - $pos)));

        return trim(preg_replace('/\s+/u', ' ', $html) ?? $html);
    }
}
