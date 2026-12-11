<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Membaca tanggal kedaluwarsa sertifikat SSL dari sebuah URL https.
 */
class SslCertificateChecker
{
    /**
     * @throws RuntimeException jika koneksi atau pembacaan sertifikat gagal
     */
    public function expiresAt(string $url, int $timeoutSeconds = 10): Carbon
    {
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT) ?: 443;

        if (! $host) {
            throw new RuntimeException('URL tidak valid');
        }

        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                // Tetap verifikasi: sertifikat tidak valid harus dilaporkan sebagai error.
                'verify_peer' => true,
                'verify_peer_name' => true,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ],
        ]);

        // PHP memunculkan beberapa warning berurutan saat handshake gagal; pesan yang paling
        // berguna ("certificate verify failed") ada di awal, bukan di error_get_last().
        $warnings = [];
        set_error_handler(function (int $no, string $message) use (&$warnings) {
            $warnings[] = $message;

            return true;
        });

        try {
            $client = stream_socket_client(
                "ssl://{$host}:{$port}",
                $errno,
                $errstr,
                $timeoutSeconds,
                STREAM_CLIENT_CONNECT,
                $context,
            );
        } finally {
            restore_error_handler();
        }

        if ($client === false) {
            throw new RuntimeException(self::humanize(implode(' ', $warnings).' '.$errstr, $timeoutSeconds));
        }

        $cert = stream_context_get_params($client)['options']['ssl']['peer_certificate'] ?? null;
        fclose($client);

        $parsed = $cert ? openssl_x509_parse($cert) : false;

        if (! $parsed || ! isset($parsed['validTo_time_t'])) {
            throw new RuntimeException('Sertifikat SSL tidak dapat dibaca');
        }

        return Carbon::createFromTimestamp($parsed['validTo_time_t']);
    }

    public static function humanize(string $reason, int $timeoutSeconds): string
    {
        return match (true) {
            str_contains($reason, 'certificate verify failed') => 'Sertifikat SSL tidak valid',
            str_contains($reason, 'getaddrinfo'), str_contains($reason, 'No such host') => 'Domain tidak dapat di-resolve (DNS gagal)',
            str_contains($reason, 'timed out'), str_contains($reason, 'did not properly respond') => "Timeout setelah {$timeoutSeconds} detik",
            str_contains($reason, 'refused'), str_contains($reason, 'actively refused') => 'Koneksi ditolak server',
            default => 'Gagal terhubung untuk membaca sertifikat SSL',
        };
    }
}
