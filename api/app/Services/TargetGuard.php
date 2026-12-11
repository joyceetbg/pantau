<?php

namespace App\Services;

/**
 * Pencegahan SSRF: tolak target yang mengarah ke jaringan privat/lokal,
 * agar server tidak bisa disuruh "mengintip" layanan internal (mis. 127.0.0.1, 192.168.x.x).
 */
class TargetGuard
{
    public function blockedReason(string $url): ?string
    {
        if (config('pantau.allow_private_targets')) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (! $host) {
            return 'URL tidak valid';
        }

        $host = trim($host, '[]');
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            return 'Domain tidak dapat di-resolve (DNS gagal)';
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return 'Alamat privat/lokal tidak diizinkan';
            }
        }

        return null;
    }
}
