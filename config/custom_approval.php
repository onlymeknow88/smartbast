<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Feature Flag
    |--------------------------------------------------------------------------
    |
    | Alur approval kustom (approval page public + email) TIDAK menyentuh alur
    | Power Automate yang sudah berjalan. Yang menentukan alur mana yang dipakai
    | adalah DUA syarat (harus keduanya benar):
    |
    |   1. flag ini aktif, dan
    |   2. projects.project_filter = 'Other'
    |
    | Mengatur ke false berarti alur kustom mati total: semua dokumen kembali ke
    | alur Power Automate seperti biasa. Ini cara rollback tercepat tanpa perlu
    | rollback migration.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Feature Flag Alur Approval Kustom
    |--------------------------------------------------------------------------
    |
    | Sumber utama: tabel `app_settings` kolom `key` = 'custom_approval_flow_enabled'.
    | Tidak lagi bergantung pada file .env.
    |
    */
    'enabled' => false,

    /*
    |--------------------------------------------------------------------------
    | Validasi Procurement atas Project (Req 4)
    |--------------------------------------------------------------------------
    |
    | Sumber utama: tabel `app_settings` kolom `key` = 'procurement_validation_enabled'.
    | Jika false: validasi procurement dinonaktifkan, project bisa langsung
    | aktif/disubmit tanpa validasi procurement agent, dan UI validasi disembunyikan.
    | Jika true: flow validasi procurement agent aktif.
    |
    */
    'procurement_validation_enabled' => false,

    /*
    |--------------------------------------------------------------------------
    | Pemicu
    |--------------------------------------------------------------------------
    */

    // Nilai projects.project_filter yang mengaktifkan alur kustom.
    'trigger_project_filter' => 'Other',

    /*
    |--------------------------------------------------------------------------
    | Token Approval Page
    |--------------------------------------------------------------------------
    */

    'token_length' => 48,

    // Masa berlaku link approval untuk satu step.
    'token_ttl_days' => 14,

    // Reminder otomatis ke approver yang belum merespons.
    // Eskalasi ala DayLimit P1/P2/P3: semakin lama tak direspons, semakin
    // ke atas rantai yang ikut diingatkan (diambil dari chain itu sendiri).
    'reminder' => [
        'enabled' => env('CUSTOM_APPROVAL_REMINDER_ENABLED', true),
        'interval_days' => 3,
        'max_times' => 3,
        'tiers' => [
            // P1: ingatkan approver step berjalan.
            1 => ['days' => 1, 'scope' => 'current'],
            // P2: + atasan langsung (1 step live berikutnya).
            2 => ['days' => 3, 'scope' => 'current_and_next'],
            // P3: + seluruh sisa rantai ke atas.
            3 => ['days' => 5, 'scope' => 'all_remaining'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | SharePoint
    |--------------------------------------------------------------------------
    |
    | graph    : upload langsung via Microsoft Graph (tanpa Power Automate)
    | relay    : pakai endpoint power_automate_upload_file_sharepoint yang sudah ada
    |
    */

    'sharepoint_mode' => env('CUSTOM_APPROVAL_SP_MODE', 'graph'),

    /*
    |--------------------------------------------------------------------------
    | Email
    |--------------------------------------------------------------------------
    */

    'email' => [
        // Alamat internal yang menerima notifikasi "menunggu setup reviewer".
        'setup_inbox' => env('CUSTOM_APPROVAL_SETUP_INBOX'),

        // Alamat procurement agent untuk req 4 (validasi project).
        'procurement_inbox' => env('PROCUREMENT_REVIEWER_EMAIL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limit Endpoint Public
    |--------------------------------------------------------------------------
    */

    'public_throttle' => '10,1',

];
