<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Nomor agenda surat masuk pertama yang diberikan aplikasi, ditulis tahun:nomor.
    // Melanjutkan buku agenda (nomor 3090 sudah terpakai). Tahun berikutnya mulai dari 1.
    'agenda' => [
        'mulai' => env('AGENDA_MULAI', '2026:3091'),
    ],

    // Sertifikat elektronik BSrE. Selama BSRE_URL kosong, nota dinas memakai TTE internal.
    'bsre' => [
        'url' => env('BSRE_URL'),
        'username' => env('BSRE_USERNAME'),
        'password' => env('BSRE_PASSWORD'),
        'timeout' => env('BSRE_TIMEOUT', 30),
    ],

];
