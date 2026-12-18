<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Candado del «diseño robusto» (18/12/2026), el mismo de prestamoh.
 *
 * Los colores, tamaños de letra y medidas de las pantallas viven en un solo
 * lugar (public/assets/scss/app/_utilidades.scss) y las reglas propias de cada
 * pantalla en public/assets/scss/app/vistas/. Antes cada vista los repetía a
 * mano (300 style="…" y 34 bloques <style>): cambiar un color era buscarlo
 * vista por vista y cada pantalla terminaba con su propio tono. Estas pruebas
 * no dejan que eso vuelva.
 *
 * No miran los Excel, el PDF del sorteo ni los correos: ahí el estilo en
 * línea es obligado.
 */
class EstilosEnDuroTest extends TestCase
{
    /** Carpetas de vistas que no son pantallas del sistema. */
    private const FUERA = ['exports/', 'draws/pdf', 'emails/', 'mail/', 'vendor/', 'errors/'];

    /**
     * Lo que Bootstrap ya trae y hace exactamente lo mismo que la declaración.
     *
     * @var array<string, string>
     */
    private const DE_BOOTSTRAP = [
        'text-align: center' => 'text-center',
        'overflow: auto' => 'overflow-auto',
        'overflow-x: auto' => 'overflow-x-auto',
        'overflow-y: auto' => 'overflow-y-auto',
        'position: relative' => 'position-relative',
        'position: absolute' => 'position-absolute',
        'position: sticky' => 'position-sticky',
        'font-weight: 500' => 'fw-medium',
        'font-weight: 600' => 'fw-semibold',
        'font-weight: 700' => 'fw-bold',
        'font-weight: bold' => 'fw-bold',
        'text-decoration: none' => 'text-decoration-none',
        'max-width: 100%' => 'mw-100',
        'width: 100%' => 'w-100',
        'line-height: 1' => 'lh-1',
        'padding: 0' => 'p-0',
        'pointer-events: none' => 'pe-none',
    ];

    /** @var array<string, string> */
    private const COLORES_CON_NOMBRE = [
        'red' => '#ff0000', 'blue' => '#0000ff', 'white' => '#ffffff', 'black' => '#000000',
        'green' => '#008000', 'yellow' => '#ffff00',
    ];

    /**
     * Declaraciones que ya tienen clase y aun así se quedan en línea, con
     * cuántas son y su motivo. Solo se agrega una fila si el style va dentro
     * de un @if de la etiqueta o si JavaScript reescribe el style de esa
     * etiqueta; lo demás se resuelve con la clase.
     *
     * @var array<string, array{0: int, 1: string}>
     */
    private const SE_QUEDAN_EN_LINEA = [
        'livewire/audit-logs/index.blade.php' => [6, 'el style va dentro de un @if de la etiqueta'],
        'livewire/cash/rep-est-caja-ma.blade.php' => [1, 'el style va dentro de un @if de la etiqueta'],
        'livewire/cost-per-plate/calendar.blade.php' => [1, 'el style va dentro de un @if de la etiqueta'],
        'livewire/departures/add-departure.blade.php' => [2, 'el style va dentro de un @if de la etiqueta'],
        'livewire/departures/edit-departure.blade.php' => [2, 'el style va dentro de un @if de la etiqueta'],
        'livewire/owners/index.blade.php' => [3, 'el style va dentro de un @if de la etiqueta'],
        'livewire/users/edit.blade.php' => [11, 'el style va dentro de un @if de la etiqueta'],
        'livewire/users/perms.blade.php' => [2, 'el style va dentro de un @if de la etiqueta'],
        'livewire/vehicles/index.blade.php' => [3, 'el style va dentro de un @if de la etiqueta'],
    ];

    /**
     * Vistas que conservan un bloque <style>: uno lleva Blade dentro (valores
     * que salen de PHP) y el otro lo escribe Alpine mientras se filtra la
     * rejilla de Sorteos; ninguno se puede compilar con el resto.
     *
     * @var array<string, int>
     */
    private const CON_HOJA_PROPIA = [
        'layout/css.blade.php' => 1,
        'livewire/draws/index.blade.php' => 1,
    ];

    public function test_lo_que_ya_tiene_clase_no_se_escribe_en_linea(): void
    {
        $vocabulario = $this->vocabulario();
        $this->assertGreaterThan(40, count($vocabulario), 'la hoja de utilidades debe leerse completa');
        $this->assertSame('texto-rojo', $vocabulario['color: #ff0000'] ?? null);
        $this->assertSame('fondo-amarillo', $vocabulario['background-color: #ffff00'] ?? null);
        $this->assertSame('ancho-80', $vocabulario['width: 80px'] ?? null);
        $this->assertSame('mover-esquina', $vocabulario['transform: translate(6px, -6px)'] ?? null);
        $this->assertSame('letra-11', $vocabulario['font-size: 11px'] ?? null);

        $sobran = [];
        foreach ($this->pantallas() as $vista => $contenido) {
            $halladas = [];
            foreach ($this->estilosEnLinea($contenido) as [$linea, $estilo]) {
                foreach ($this->declaraciones($estilo) as $declaracion) {
                    $clase = $vocabulario[$this->normalizar($declaracion)] ?? null;
                    if ($clase !== null) {
                        $halladas[] = "{$vista}:{$linea} — «".trim($declaracion)."» ya tiene clase: {$clase}";
                    }
                }
            }
            if (count($halladas) !== (self::SE_QUEDAN_EN_LINEA[$vista][0] ?? 0)) {
                array_push($sobran, ...$halladas);
            }
        }

        $this->assertSame([], $sobran,
            'Estos estilos se escriben con su clase (public/assets/scss/app/_utilidades.scss), no con style="…". '
            .'Si el valor es nuevo se agrega a esa hoja; si la etiqueta de verdad no puede llevar clase, se anota en SE_QUEDAN_EN_LINEA con el motivo.');
    }

    public function test_el_ancho_de_las_columnas_no_va_en_el_atributo_width(): void
    {
        $sobran = [];
        foreach ($this->pantallas() as $vista => $contenido) {
            $html = $this->sinZonasQueNoSonHtml($contenido);
            preg_match_all('/<(?:th|td|col)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*?\swidth\s*=/i', $html, $hallados, PREG_OFFSET_CAPTURE);
            foreach ($hallados[0] as [, $posicion]) {
                $sobran[] = $vista.':'.(substr_count($html, "\n", 0, $posicion) + 1);
            }
        }

        $this->assertSame([], $sobran, 'El ancho de una columna va con la clase ancho-N (app/_utilidades.scss), no con width="N".');
    }

    public function test_las_pantallas_no_llevan_su_propia_hoja_de_estilos(): void
    {
        $sobran = [];
        foreach ($this->pantallas() as $vista => $contenido) {
            $bloques = preg_match_all('/<style\b/i', (string) preg_replace('/\{\{--.*?--\}\}/s', '', $contenido));
            if ($bloques !== (self::CON_HOJA_PROPIA[$vista] ?? 0)) {
                $sobran[] = "{$vista}: {$bloques} bloque(s) <style>";
            }
        }

        $this->assertSame([], $sobran,
            'Las reglas de una pantalla van en public/assets/scss/app/vistas/_{modulo}.scss: un <style> dentro de la vista '
            .'se vuelve a enviar en cada consulta y nadie lo encuentra después.');
    }

    public function test_toda_utilidad_usada_en_las_pantallas_existe(): void
    {
        $existentes = array_flip(array_values($this->vocabulario()));
        $hojas = '';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(public_path('assets/scss/app'))) as $hoja) {
            $hojas .= $hoja->isFile() ? file_get_contents($hoja->getPathname()) : '';
        }
        $sinRegla = [];
        foreach ($this->pantallas() as $vista => $contenido) {
            preg_match_all('/(?<![\w-])(?:texto|fondo|letra|ancho|alto|opacidad|mover)-[a-z0-9-]+(?![\w-])/', $this->sinZonasQueNoSonHtml($contenido), $usadas);
            foreach (array_unique($usadas[0]) as $clase) {
                if (! isset($existentes[$clase]) && preg_match('/\.'.preg_quote($clase, '/').'(?![\w-])/', $hojas) !== 1) {
                    $sinRegla[] = "{$clase} en {$vista}";
                }
            }
        }

        $this->assertSame([], $sinRegla, 'Estas clases no están en app/_utilidades.scss ni en otra hoja del sistema: no fallan ni avisan, simplemente no hacen nada.');
    }

    /**
     * Las vistas que son pantallas del sistema.
     *
     * @return array<string, string> ruta relativa a resources/views => contenido
     */
    private function pantallas(): array
    {
        $raiz = resource_path('views').'/';
        $pantallas = [];
        $archivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz));
        foreach ($archivos as $archivo) {
            if (! $archivo->isFile() || ! str_ends_with($archivo->getFilename(), '.blade.php')) {
                continue;
            }
            $vista = str_replace($raiz, '', $archivo->getPathname());
            $minusculas = strtolower($vista);
            $esImpreso = str_contains($minusculas, 'ticket');
            if (Str::startsWith($vista, self::FUERA) || $esImpreso || $vista === 'welcome.blade.php') {
                continue;
            }
            $pantallas[$vista] = (string) file_get_contents($archivo->getPathname());
        }
        ksort($pantallas);

        return $pantallas;
    }

    /**
     * Declaración normalizada => clase que la reemplaza, leído de la hoja de
     * utilidades (más lo que Bootstrap ya trae).
     *
     * @return array<string, string>
     */
    private function vocabulario(): array
    {
        $scss = (string) file_get_contents(public_path('assets/scss/app/_utilidades.scss'));
        $tabla = self::DE_BOOTSTRAP;

        preg_match_all('/--(texto|fondo)-([a-z0-9-]+):\s*(#[0-9a-f]{3,8});/i', $scss, $colores, PREG_SET_ORDER);
        foreach ($colores as [, $tipo, $nombre, $valor]) {
            foreach ($tipo === 'texto' ? ['color'] : ['background-color', 'background'] as $propiedad) {
                $tabla[$this->normalizar("{$propiedad}: {$valor}")] = "{$tipo}-{$nombre}";
            }
        }

        preg_match_all('/\$\w+:\s*\((.*?)\);\s*@each \$sufijo, \$valor in \$\w+\s*\{\s*:where\(\.([a-z-]+)#\{\$sufijo\}\)\s*\{\s*([a-z-]+):\s*\$valor\s*!important;/s', $scss, $listas, PREG_SET_ORDER);
        foreach ($listas as [, $entradas, $prefijo, $propiedad]) {
            // un valor por renglón, hasta la coma del final: el valor puede llevar comas dentro (translate(6px, -6px))
            preg_match_all("/'([^']+)':\s*(.+?),\s*$/m", $entradas, $pares, PREG_SET_ORDER);
            foreach ($pares as [, $sufijo, $valor]) {
                $tabla[$this->normalizar("{$propiedad}: {$valor}")] = $prefijo.$sufijo;
            }
        }

        preg_match_all('/:where\(\.([a-z0-9-]+)\)\s*\{\s*([a-z-]+):\s*([^;{}]+?)\s*!important;\s*\}/', $scss, $sueltas, PREG_SET_ORDER);
        foreach ($sueltas as [, $clase, $propiedad, $valor]) {
            $tabla[$this->normalizar("{$propiedad}: {$valor}")] = $clase;
        }

        return $tabla;
    }

    /**
     * Los style="…" escritos a mano (sin nada de Blade dentro: los que arma
     * PHP no se pueden pasar a clase).
     *
     * @return list<array{0: int, 1: string}> línea y contenido del style
     */
    private function estilosEnLinea(string $contenido): array
    {
        $html = $this->sinZonasQueNoSonHtml($contenido);
        preg_match_all('/(?<![\w:.-])style="([^"]*)"/', $html, $hallados, PREG_OFFSET_CAPTURE);
        $estilos = [];
        foreach ($hallados[1] as [$estilo, $posicion]) {
            if (preg_match('/\{\{|\{!!|@\w|<\?/', $estilo) === 1) {
                continue;
            }
            $estilos[] = [substr_count($html, "\n", 0, $posicion) + 1, $estilo];
        }

        return $estilos;
    }

    /**
     * La vista sin los tramos donde un style="…" no es de una etiqueta
     * (guiones, hojas de estilo, PHP, comentarios), conservando los renglones.
     */
    private function sinZonasQueNoSonHtml(string $contenido): string
    {
        $zonas = ['/<script\b.*?<\/script>/is', '/<style\b.*?<\/style>/is', '/@php\b.*?@endphp/s', '/<\?php.*?\?>/s', '/\{\{--.*?--\}\}/s', '/@verbatim.*?@endverbatim/s', '/<!--.*?-->/s'];

        return (string) preg_replace_callback($zonas, fn (array $tramo): string => str_repeat("\n", substr_count($tramo[0], "\n")), $contenido);
    }

    /**
     * Las declaraciones de un style, sin partir lo que va entre paréntesis.
     *
     * @return list<string>
     */
    private function declaraciones(string $estilo): array
    {
        $partes = preg_split('/;(?![^()]*\))/', $estilo) ?: [];

        return array_values(array_filter($partes, fn (string $parte): bool => str_contains($parte, ':')));
    }

    /**
     * Una declaración escrita de cualquier forma (red, #F00, #ff0000; 0.6, .6)
     * en la forma única con la que se compara.
     */
    private function normalizar(string $declaracion): string
    {
        [$propiedad, $valor] = array_map('trim', explode(':', $declaracion, 2));
        $propiedad = strtolower($propiedad);
        $valor = strtolower((string) preg_replace('/\s+/', ' ', $valor));
        $valor = (string) preg_replace('/\s*,\s*/', ', ', $valor);
        $valor = (string) preg_replace('/(?<![\d.])0\.(\d)/', '.$1', $valor);
        $valor = (string) preg_replace('/#([0-9a-f])([0-9a-f])([0-9a-f])(?![0-9a-f])/', '#$1$1$2$2$3$3', $valor);
        if (in_array($propiedad, ['color', 'background-color', 'background'], true)) {
            $valor = self::COLORES_CON_NOMBRE[$valor] ?? $valor;
        }
        if ($propiedad === 'top' && $valor === '0px') {
            $valor = '0';
        }

        return "{$propiedad}: {$valor}";
    }
}
