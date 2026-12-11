<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use App\Models\User;
use App\Services\MonitorChecker;
use App\Services\SslCertificateChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class MonitorCheckerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Di test, domain palsu tidak bisa di-resolve; izinkan agar Http::fake yang menjawab.
        config(['pantau.allow_private_targets' => true]);

        // Jangan sentuh jaringan sungguhan untuk cek SSL di test.
        $this->mock(SslCertificateChecker::class)
            ->shouldReceive('expiresAt')->andReturn(now()->addDays(60))->byDefault();
    }

    private function checker(): MonitorChecker
    {
        return app(MonitorChecker::class);
    }

    public function test_successful_check_marks_monitor_up(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $monitor = Monitor::factory()->create(['interval_minutes' => 5]);

        $check = $this->checker()->check($monitor);

        $this->assertTrue($check->is_up);
        $this->assertSame(200, $check->status_code);
        $this->assertNotNull($check->response_time_ms);
        $this->assertSame(MonitorStatus::Up, $monitor->fresh()->status);
        $this->assertEqualsWithDelta(now()->addMinutes(5)->timestamp, $monitor->fresh()->next_check_at->timestamp, 2);
    }

    public function test_newly_created_monitor_uses_default_settings(): void
    {
        // Regresi: monitor yang baru dibuat (tanpa refresh) dulu punya timeout null.
        Http::fake(['*' => Http::response('ok', 200)]);
        $user = User::factory()->create();
        $monitor = $user->monitors()->create(['name' => 'Baru', 'url' => 'https://example.com']);

        $check = $this->checker()->check($monitor);

        $this->assertTrue($check->is_up, (string) $check->error);
        $this->assertSame(10, $monitor->timeout_seconds);
    }

    public function test_unexpected_status_code_is_a_failure(): void
    {
        Http::fake(['*' => Http::response('error', 503)]);
        $monitor = Monitor::factory()->create();

        $check = $this->checker()->check($monitor);

        $this->assertFalse($check->is_up);
        $this->assertSame('Status code 503, diharapkan 200', $check->error);
    }

    public function test_incident_opens_only_after_threshold(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $monitor = Monitor::factory()->create();

        $this->checker()->check($monitor);
        $this->assertSame(0, $monitor->incidents()->count(), 'Satu kegagalan belum boleh membuka insiden');

        $this->checker()->check($monitor->fresh());
        $this->assertSame(1, $monitor->incidents()->count());
        $this->assertSame(MonitorStatus::Down, $monitor->fresh()->status);

        $this->checker()->check($monitor->fresh());
        $this->assertSame(1, $monitor->incidents()->count(), 'Kegagalan lanjutan tidak membuka insiden baru');
    }

    public function test_recovery_resolves_open_incident(): void
    {
        Http::fakeSequence()->push('', 500)->push('', 500)->push('ok', 200);
        $monitor = Monitor::factory()->create();

        $this->checker()->check($monitor);
        $this->checker()->check($monitor->fresh());
        $this->checker()->check($monitor->fresh());

        $incident = $monitor->incidents()->first();
        $this->assertNotNull($incident->resolved_at);
        $this->assertSame(MonitorStatus::Up, $monitor->fresh()->status);
        $this->assertSame(0, $monitor->fresh()->consecutive_failures);
    }

    public function test_connection_timeout_is_humanized(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out after 10001 milliseconds'));
        $monitor = Monitor::factory()->create(['timeout_seconds' => 10]);

        $check = $this->checker()->check($monitor);

        $this->assertFalse($check->is_up);
        $this->assertNull($check->status_code);
        $this->assertSame('Timeout setelah 10 detik', $check->error);
    }

    public function test_private_targets_are_blocked_by_default(): void
    {
        config(['pantau.allow_private_targets' => false]);
        Http::fake();
        $monitor = Monitor::factory()->create(['url' => 'http://127.0.0.1/admin']);

        $check = $this->checker()->check($monitor);

        $this->assertFalse($check->is_up);
        $this->assertSame('Alamat privat/lokal tidak diizinkan', $check->error);
        Http::assertNothingSent();
    }

    public function test_dispatch_command_only_queues_due_monitors(): void
    {
        Queue::fake();

        $due = Monitor::factory()->create(['next_check_at' => null]);
        $overdue = Monitor::factory()->create();
        $overdue->forceFill(['next_check_at' => now()->subMinute()])->save();
        $notYet = Monitor::factory()->create();
        $notYet->forceFill(['next_check_at' => now()->addMinutes(3)])->save();
        Monitor::factory()->inactive()->create();

        $this->artisan('monitors:dispatch')->assertSuccessful();

        Queue::assertPushed(CheckMonitor::class, 2);
        Queue::assertPushed(CheckMonitor::class, fn ($job) => $job->monitor->is($due));
        Queue::assertPushed(CheckMonitor::class, fn ($job) => $job->monitor->is($overdue));
    }

    public function test_manual_check_endpoint(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $monitor = Monitor::factory()->create();
        Sanctum::actingAs($monitor->user);

        $this->postJson("/api/monitors/{$monitor->id}/check")
            ->assertCreated()
            ->assertJsonPath('data.is_up', true);
    }

    public function test_ssl_expiry_is_recorded_on_first_https_check(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $monitor = Monitor::factory()->create(['url' => 'https://contoh.id']);

        $this->checker()->check($monitor);

        $monitor->refresh();
        $this->assertSame(now()->addDays(60)->toDateString(), $monitor->ssl_expires_at->toDateString());
        $this->assertNotNull($monitor->ssl_checked_at);
        $this->assertNull($monitor->ssl_error);
    }

    public function test_ssl_is_not_rechecked_within_a_day(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $this->mock(SslCertificateChecker::class, function (MockInterface $mock) {
            $mock->shouldReceive('expiresAt')->once()->andReturn(now()->addDays(60));
        });
        $monitor = Monitor::factory()->create(['url' => 'https://contoh.id']);

        $this->checker()->check($monitor);
        $this->checker()->check($monitor->fresh());

        $this->travel(25)->hours();
        $this->mock(SslCertificateChecker::class, function (MockInterface $mock) {
            $mock->shouldReceive('expiresAt')->once()->andReturn(now()->addDays(59));
        });
        $this->checker()->check($monitor->fresh());
    }

    public function test_ssl_is_skipped_for_plain_http(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $this->mock(SslCertificateChecker::class, fn (MockInterface $mock) => $mock->shouldNotReceive('expiresAt'));
        $monitor = Monitor::factory()->create(['url' => 'http://contoh.id']);

        $this->checker()->check($monitor);

        $this->assertNull($monitor->fresh()->ssl_checked_at);
    }

    public function test_ssl_failure_is_stored_as_error(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $this->mock(SslCertificateChecker::class, function (MockInterface $mock) {
            $mock->shouldReceive('expiresAt')->andThrow(new RuntimeException('Sertifikat SSL tidak valid'));
        });
        $monitor = Monitor::factory()->create(['url' => 'https://contoh.id']);

        $this->checker()->check($monitor);

        $this->assertSame('Sertifikat SSL tidak valid', $monitor->fresh()->ssl_error);
        $this->assertNotNull($monitor->fresh()->ssl_checked_at);
    }

    public function test_check_ssl_command_refreshes_https_monitors(): void
    {
        $https = Monitor::factory()->create(['url' => 'https://a.id']);
        $http = Monitor::factory()->create(['url' => 'http://b.id']);

        $this->artisan('monitors:check-ssl')->assertSuccessful();

        $this->assertNotNull($https->fresh()->ssl_expires_at);
        $this->assertNull($http->fresh()->ssl_checked_at);
    }
}
