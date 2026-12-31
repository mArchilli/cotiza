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

];
