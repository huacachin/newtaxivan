@props([
    // Acción estándar, que fija color, ícono y texto: buscar | nuevo | excel | imprimir | limpiar
    'accion' => null,
    // Con href sale como enlace; sin él, como <button type="button"> (type="submit" si se pasa)
    'href' => null,
    'color' => null,
    'icono' => null,
    // Sin texto a la vista: queda como título y para los lectores de pantalla
    'soloIcono' => false,
])
{{-- Botón de acción (diseño robusto, 18/12/2026; la misma pieza de prestamoh). El color y el ícono de
     cada acción se definen aquí y en ningún otro lado: antes cada pantalla elegía los suyos («Nuevo»
     era verde en 4 pantallas y azul en 6). El texto del slot reemplaza al estándar. El texto va en su propio
     <span class="boton-texto"> y la acción queda como clase (boton-excel…): así la barra de filtros
     puede dejar solo el ícono cuando de verdad no hay sitio. --}}
@php
    $estandar = [
        'buscar' => ['primary', 'search', 'Buscar'],
        'nuevo' => ['success', 'square-plus', 'Nuevo'],
        'excel' => ['export', 'file-analytics', 'Exportar'],
        'imprimir' => ['secondary', 'printer', 'Imprimir'],
        'limpiar' => ['secondary', 'eraser', 'Limpiar'],
    ][$accion] ?? [null, null, null];

    $color ??= $estandar[0] ?? 'secondary';
    $icono ??= $estandar[1];
    $texto = $slot->isNotEmpty() ? $slot : $estandar[2];
    $etiqueta = $href ? 'a' : 'button';
    $propios = $href ? ['href' => $href] : ['type' => 'button'];

    if ($soloIcono) {
        $rotulo = trim(strip_tags((string) $texto));
        $propios += ['title' => $rotulo, 'aria-label' => $rotulo];
    }
@endphp
<{{ $etiqueta }} {{ $attributes->merge($propios)->class(['btn', 'btn-sm', "btn-{$color}", "boton-{$accion}" => $accion, 'btn-icono' => $soloIcono]) }}>
    @if($icono)<i class="ti ti-{{ $icono }} f-s-12" aria-hidden="true"></i>@endif
    @unless($soloIcono)<span class="boton-texto">{{ $texto }}</span>@endunless
</{{ $etiqueta }}>
