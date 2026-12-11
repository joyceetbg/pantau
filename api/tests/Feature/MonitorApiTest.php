<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MonitorApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_user_can_create_monitor(): void
    {
        $this->postJson('/api/monitors', [
            'name' => 'Website Kampus',
            'url' => 'https://example.com',
            'interval_minutes' => 5,
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Website Kampus')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.method', 'GET');
    }

    public function test_monitor_validation(): void
    {
        $this->postJson('/api/monitors', ['name' => '', 'url' => 'ftp://example.com', 'interval_minutes' => 7])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'url', 'interval_minutes']);
    }

    public function test_index_only_lists_own_monitors_with_uptime(): void
    {
        $mine = Monitor::factory()->for($this->user)->create();
        Monitor::factory()->create(); // milik orang lain

        MonitorCheck::factory()->for($mine)->count(3)->create();
        MonitorCheck::factory()->for($mine)->down()->create();

        $this->getJson('/api/monitors')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.uptime.24h', 75)
            ->assertJsonCount(4, 'data.0.heartbeat');
    }

    public function test_show_returns_uptime_for_each_period(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create();
        MonitorCheck::factory()->for($monitor)->create(['checked_at' => now()->subDays(3)]);

        $this->getJson("/api/monitors/{$monitor->id}")
            ->assertOk()
            ->assertJsonPath('data.uptime.24h', null)
            ->assertJsonPath('data.uptime.7d', 100);
    }

    public function test_user_can_partially_update_monitor(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create(['name' => 'Lama']);

        $this->patchJson("/api/monitors/{$monitor->id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.name', 'Lama');
    }

    public function test_user_can_delete_monitor(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create();

        $this->deleteJson("/api/monitors/{$monitor->id}")->assertNoContent();
        $this->assertModelMissing($monitor);
    }

    public function test_user_cannot_access_other_users_monitor(): void
    {
        $other = Monitor::factory()->create();

        $this->getJson("/api/monitors/{$other->id}")->assertForbidden();
        $this->patchJson("/api/monitors/{$other->id}", ['name' => 'x'])->assertForbidden();
        $this->deleteJson("/api/monitors/{$other->id}")->assertForbidden();
    }

    public function test_checks_endpoint_filters_by_period(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create();
        MonitorCheck::factory()->for($monitor)->create(['checked_at' => now()->subHours(2)]);
        MonitorCheck::factory()->for($monitor)->create(['checked_at' => now()->subDays(5)]);

        $this->getJson("/api/monitors/{$monitor->id}/checks")->assertJsonCount(1, 'data');
        $this->getJson("/api/monitors/{$monitor->id}/checks?period=7d")->assertJsonCount(2, 'data');
        $this->getJson("/api/monitors/{$monitor->id}/checks?period=1y")->assertUnprocessable();
    }

    public function test_incidents_endpoint(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create();
        Incident::factory()->for($monitor)->count(2)->create();

        $this->getJson("/api/monitors/{$monitor->id}/incidents")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['cause', 'started_at', 'duration_seconds', 'is_ongoing']], 'meta']);
    }

    public function test_heartbeat_is_limited_and_ordered_oldest_first(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create();
        foreach (range(1, 45) as $i) {
            MonitorCheck::factory()->for($monitor)->create(['checked_at' => now()->subMinutes($i)]);
        }

        $heartbeat = $this->getJson('/api/monitors')->json('data.0.heartbeat');

        $this->assertCount(40, $heartbeat);
        $this->assertTrue($heartbeat[0]['checked_at'] < $heartbeat[39]['checked_at']);
    }
}
