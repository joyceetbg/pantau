<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CronAndDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cron_endpoint_is_hidden_when_token_not_configured(): void
    {
        config(['pantau.cron_token' => null]);

        $this->postJson('/api/cron/run')->assertNotFound();
    }

    public function test_cron_endpoint_rejects_wrong_token(): void
    {
        config(['pantau.cron_token' => 'rahasia']);

        $this->postJson('/api/cron/run')->assertForbidden();
        $this->postJson('/api/cron/run', [], ['Authorization' => 'Bearer salah'])->assertForbidden();
    }

    public function test_cron_endpoint_dispatches_due_monitors_and_prunes_old_checks(): void
    {
        config(['pantau.cron_token' => 'rahasia']);
        Queue::fake();
        $monitor = Monitor::factory()->create();
        MonitorCheck::factory()->for($monitor)->create(['checked_at' => now()->subDays(40)]);
        MonitorCheck::factory()->for($monitor)->create(['checked_at' => now()->subDay()]);

        $this->postJson('/api/cron/run', [], ['Authorization' => 'Bearer rahasia'])
            ->assertOk()
            ->assertJsonPath('pruned', 1);

        Queue::assertPushed(CheckMonitor::class, 1);
        $this->assertSame(1, $monitor->checks()->count());
    }

    public function test_demo_account_is_read_only(): void
    {
        $demo = User::factory()->create(['email' => config('pantau.demo_email')]);
        $monitor = Monitor::factory()->for($demo)->create();
        Sanctum::actingAs($demo);

        $this->postJson('/api/monitors', ['name' => 'x', 'url' => 'https://x.id'])->assertForbidden();
        $this->patchJson("/api/monitors/{$monitor->id}", ['name' => 'Diubah'])->assertForbidden();
        $this->deleteJson("/api/monitors/{$monitor->id}")->assertForbidden();

        $this->getJson('/api/monitors')->assertOk();
        $this->getJson("/api/monitors/{$monitor->id}")->assertOk();
        $this->assertModelExists($monitor);
    }

    public function test_demo_account_can_still_run_manual_check(): void
    {
        config(['pantau.allow_private_targets' => true]);
        Http::fake(['*' => Http::response('ok', 200)]);
        $demo = User::factory()->create(['email' => config('pantau.demo_email')]);
        $monitor = Monitor::factory()->for($demo)->create(['url' => 'http://contoh.id']);
        Sanctum::actingAs($demo);

        $this->postJson("/api/monitors/{$monitor->id}/check")->assertCreated();
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::where('email', config('pantau.demo_email'))->count());
    }
}
