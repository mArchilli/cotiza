<?php

return [

    /*
     * Datos de la cuenta del dueño, que crea SuperadminSeeder.
     * Se leen acá (y no con env() en el seeder) para que funcionen con config:cache.
     */
    'superadmin' => [
        'name' => env('SUPERADMIN_NAME'),
        'email' => env('SUPERADMIN_EMAIL'),
        'password' => env('SUPERADMIN_PASSWORD'),
    ],

    /* Hoja del Excel que se importa por defecto para cada preciario (por slug). */
    'hojas' => [
        'obra' => 'PRESUPUESTO BASE',
        'fondo-compensador' => 'PRESUPUESTO FDO COMP.',
    ],

];
