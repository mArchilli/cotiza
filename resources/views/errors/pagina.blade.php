<!DOCTYPE html>
<html lang="es-AR">
    <head>
        @include('partials.letra')
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ $titulo }} - {{ config('app.name') }}</title>
        @include('partials.pwa')
        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|manrope:400,500,600,700&display=swap" rel="stylesheet" crossorigin="anonymous">
        @vite('resources/css/app.css')
    </head>
    <body class="font-sans antialiased">
        <div aria-hidden="true" class="franja-superior"></div>
        <main class="flex min-h-screen items-center justify-center px-5 py-10">
            <div class="w-full max-w-md rounded-xl border border-superficie-300 bg-superficie-50 p-8 text-center shadow-sm">
                <p class="font-titulo text-6xl font-bold tabular-nums text-acento-600">{{ $codigo }}</p>
                <h1 class="mt-3 text-2xl font-bold">{{ $titulo }}</h1>
                <p class="mt-2 text-texto-600">{{ $mensaje }}</p>
                <a href="{{ url('/') }}" class="mt-6 inline-flex min-h-12 items-center justify-center rounded-lg bg-acento-600 px-5 py-2.5 text-base font-semibold text-white hover:bg-acento-700">
                    Volver al inicio
                </a>
            </div>
        </main>
    </body>
</html>
