<?php

return [
    // Password akun awal dari PetugasSeeder. Diisi lewat .env, tidak pernah ditulis di kode.
    'password' => [
        'admin_sales' => env('SEED_ADMIN_PASSWORD'),
        'teknisi' => env('SEED_TEKNISI_PASSWORD'),
        'pimpinan' => env('SEED_PIMPINAN_PASSWORD'),
    ],
];
