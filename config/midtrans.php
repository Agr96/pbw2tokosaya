<?php

$isProduction = (bool) (env('MIDTRANS_PRODUKSI') ?? env('MIDTRANS_IS_PRODUCTION', false));

return [

    'server_key'    => env('MIDTRANS_SERVER_KEY'),
    'client_key'    => env('MIDTRANS_CLIENT_KEY'),
    'produksi'      => $isProduction,
    'is_production' => $isProduction,

    /* Kunci untuk memeriksa tanda tangan notifikasi.
       Kalau MIDTRANS_SIGNATURE_KEY kosong, Server Key yang dipakai. */
    'signature_key' => env('MIDTRANS_SIGNATURE_KEY') ?: env('MIDTRANS_SERVER_KEY'),

    /* Alamat untuk membuat transaksi Snap */
    'snap_url' => $isProduction
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions',

    /* Alamat untuk membaca status transaksi (memakai host api., bukan app.) */
    'api_url' => $isProduction
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com',

];
