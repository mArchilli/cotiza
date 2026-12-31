{{-- App instalable. El color sale de tailwind.config.js (ver scripts/paleta-pdf.js). --}}
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="{{ \App\Exportacion\Paleta::colores()['marca'] }}">
<link rel="icon" href="/iconos/favicon.png" type="image/png" sizes="48x48">
<link rel="apple-touch-icon" href="/iconos/apple-touch-icon.png">
{{-- iPhone y iPad: abrir a pantalla completa desde el ícono, con el nombre "Cotizá".
     "black-translucent": la app llega hasta arriba y detrás de la hora (en blanco) se ve la barra. --}}
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Cotizá">
