<?php

namespace Tests\Unit;

use App\Services\SslCertificateChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SslCertificateCheckerTest extends TestCase
{
    /**
     * Pesan asli diambil dari warning PHP/OpenSSL yang benar-benar muncul (lihat TROUBLESHOOTING.md #4).
     */
    #[DataProvider('reasons')]
    public function test_humanizes_openssl_errors(string $raw, string $expected): void
    {
        $this->assertSame($expected, SslCertificateChecker::humanize($raw, 5));
    }

    /** @return array<string, array{string, string}> */
    public static function reasons(): array
    {
        return [
            'self-signed' => ["stream_socket_client(): SSL operation failed with code 1. OpenSSL Error messages:\nerror:0A000086:SSL routines::certificate verify failed stream_socket_client(): Unable to connect (Unknown error)", 'Sertifikat SSL tidak valid'],
            'timeout windows' => ['A connection attempt failed because the connected party did not properly respond after a period of time', 'Timeout setelah 5 detik'],
            'dns' => ['php_network_getaddresses: getaddrinfo for x.invalid failed: No such host is known.', 'Domain tidak dapat di-resolve (DNS gagal)'],
            'refused' => ['No connection could be made because the target machine actively refused it', 'Koneksi ditolak server'],
            'lainnya' => ['Unknown error', 'Gagal terhubung untuk membaca sertifikat SSL'],
        ];
    }
}
