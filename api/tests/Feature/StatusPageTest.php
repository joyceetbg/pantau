<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_page_shows_only_public_monitors_without_url(): void
    {
        $user = User::factory()->create(['username' => 'kampus']);
        $public = Monitor::factory()->for($user)->public()->create(['name' => 'Website Utama']);
        Monitor::factory()->for($user)->create(['name' => 'Server Internal']);
        MonitorCheck::factory()->for($public)->count(2)->create();

        $response = $this->getJson('/api/status/kampus')
            ->assertOk()
            ->assertJsonCount(1, 'monitors')
            ->assertJsonPath('monitors.0.name', 'Website Utama')
            ->assertJsonPath('monitors.0.uptime_30d', 100)
            ->assertJsonCount(30, 'monitors.0.daily')
            ->assertJsonPath('monitors.0.daily.29.uptime', 100)
            ->assertJsonPath('monitors.0.daily.0.uptime', null);

        $this->assertArrayNotHasKey('url', $response->json('monitors.0'));
    }

    public function test_unknown_username_returns_404(): void
    {
        $this->getJson('/api/status/tidak-ada')->assertNotFound();
    }
}
