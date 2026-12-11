<?php

return [
    /*
    | Izinkan pengecekan ke alamat privat/lokal (localhost, 10.x, 192.168.x, dll.).
    | Default mati untuk mencegah SSRF; nyalakan hanya untuk development.
    */
    'allow_private_targets' => env('PANTAU_ALLOW_PRIVATE_TARGETS', false),
];
