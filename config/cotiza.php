<?php

return [

    /*
     * Sin correo configurado no hay "¿Olvidaste tu contraseña?" (no llegaría
     * nada). Poner en true en el .env cuando el envío de correo funcione.
     */
    'correo_activo' => (bool) env('COTIZA_CORREO_ACTIVO', false),

    /*
     * Datos de la cuenta del dueño, que crea SuperadminSeeder.
     * Se leen acá (y no con env() en el seeder) para que funcionen con config:cache.
     */
    'superadmin' => [
        'name' => env('SUPERADMIN_NAME'),
        'email' => env('SUPERADMIN_EMAIL'),
        'password' => env('SUPERADMIN_PASSWORD'),
    ],

    /* Cuánto espera un envío repetido a que termine el primero (EnvioUnico). */
    'envios' => [
        'espera_segundos' => 30,
    ],

    /* Hoja del Excel que se importa por defecto para cada preciario (por slug). */
    'hojas' => [
        'obra' => 'PRESUPUESTO BASE',
        'fondo-compensador' => 'PRESUPUESTO FDO COMP.',
    ],

];
