<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description"
      content="Sistema Taxivan | Huacachin">
<meta name="keywords"
      content="Huacahin | Taxivan |">
<meta name="author" content="la-themes">
{{-- asset(): la ruta relativa ../assets fallaba (404) en las rutas anidadas (/vehicles/2/edit). --}}
<link rel="icon" href="{{ asset('assets/images/logo/logo.png') }}" type="image/png">
<link rel="shortcut icon" href="{{ asset('assets/images/logo/logo.png') }}" type="image/png">
<title>@yield('title') | Taxivan | Huacachin</title>
@auth
    <meta name="lru-user" content="{{ auth()->id() }}">
@endauth

<!-- TODO: Cambiar de datepicker y dejar de usar jquery -->
@stack('datepicker_css')

@stack('styles')
{{-- Estilos de pantalla que antes llegaban por esta pila (un <style> en cada vista): se cargan aquí,
     antes que Bootstrap y que la hoja del sistema, como llegaban. Ver public/assets/scss/vistas-cabecera.scss --}}
@vite(['public/assets/scss/vistas-cabecera.scss'])



