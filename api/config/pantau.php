<?php

return [
    /*
    | Izinkan pengecekan ke alamat privat/lokal (localhost, 10.x, 192.168.x, dll.).
    | Default mati untuk mencegah SSRF; nyalakan hanya untuk development.
    */
    'allow_private_targets' => env('PANTAU_ALLOW_PRIVATE_TARGETS', false),

    /*
    | Token rahasia untuk endpoint POST /api/cron/run.
    | Dipakai di hosting gratis yang tidak punya cron (mis. Render Free):
    | GitHub Actions memanggil endpoint ini secara berkala.
    | Kosongkan untuk menonaktifkan endpoint (pakai `schedule:run` biasa).
    */
    'cron_token' => env('PANTAU_CRON_TOKEN'),

    /*
    | Email akun demo publik. Akun ini hanya-baca: tidak bisa menambah,
    | mengubah, atau menghapus monitor (cek manual tetap boleh).
    */
    'demo_email' => env('PANTAU_DEMO_EMAIL', 'demo@pantau.test'),
];
