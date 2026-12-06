<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | File ini menyimpan kredensial layanan pihak ketiga seperti Mailgun,
    | Postmark, AWS, dan integrasi WhatsApp Fonnte API untuk Kura Kura Laundry.
    | Token diambil dari file .env agar tidak pernah tertulis langsung di source code.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Integrasi WhatsApp Fonnte API (Tahap 9)
    |--------------------------------------------------------------------------
    | Atur di file .env:
    | FONNTE_TOKEN=isi_token_fonnte_anda_disini
    | FONNTE_SANDBOX_MODE=true  (Ubah menjadi false jika sudah siap mengirim WA sungguhan)
    | FONNTE_API_URL=https://api.fonnte.com/send
    */
    'fonnte' => [
        'token'        => env('FONNTE_TOKEN', ''),
        'url'          => env('FONNTE_API_URL', 'https://api.fonnte.com/send'),
        'sandbox_mode' => env('FONNTE_SANDBOX_MODE', true),
        'timeout'      => (int) env('FONNTE_TIMEOUT', 15),
    ],

    /* 
    |--------------------------------------------------------------------------
    | Midtrans Payment Gateway Configuration (QRIS Dinamis)
    |--------------------------------------------------------------------------
    | Atur di file .env:
    | MIDTRANS_MERCHANT_ID=isi_merchant_id_anda
    | MIDTRANS_CLIENT_KEY=isi_client_key_anda
    | MIDTRANS_SERVER_KEY=isi_server_key_anda
    | MIDTRANS_IS_PRODUCTION=false (otomatis terdeteksi dari awalan server key: SB- = sandbox)
    | MIDTRANS_TIMEOUT=30
    | MIDTRANS_BASE_URL= (opsional, untuk pengujian dengan gateway tiruan)
    */
    'midtrans' => [
        'merchant_id'    => env('MIDTRANS_MERCHANT_ID', ''),
        'client_key'     => env('MIDTRANS_CLIENT_KEY', ''),
        'server_key'     => env('MIDTRANS_SERVER_KEY', ''),
        'is_production'  => env('MIDTRANS_IS_PRODUCTION', null) === true ? true : (
                                (str_starts_with(env('MIDTRANS_SERVER_KEY', ''), 'SB-') ? false : true)
                            ),
        'base_url'       => env('MIDTRANS_BASE_URL') ?: (
                                (str_starts_with(env('MIDTRANS_SERVER_KEY', ''), 'SB-') || (env('MIDTRANS_IS_PRODUCTION', false) === false))
                                    ? 'https://api.sandbox.midtrans.com'
                                    : 'https://api.midtrans.com'
                            ),
        'timeout'        => (int) env('MIDTRANS_TIMEOUT', 30),
    ],

];
