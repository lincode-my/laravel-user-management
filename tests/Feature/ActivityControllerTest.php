<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ActivityControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/activity')->assertUnauthorized();
    }

    public function test_user_without_permission_receives_403(): void
    {
        $this->actingAs($this->userWithPermissions([]))
            ->getJson('/api/activity')
            ->assertForbidden();
    }

    public function test_activity_is_listed_for_a_permitted_user(): void
    {
        $log = ActivityLog::factory()->create([
            'action' => 'user.created',
            'description' => 'Created user jane.doe',
        ]);

        $this->actingAs($this->userWithPermissions(['activity-log.read']))
            ->getJson('/api/activity')
            ->assertOk()
            ->assertJsonPath('data.0.id', $log->id)
            ->assertJsonPath('data.0.actor', $log->user->username)
            ->assertJsonPath('data.0.description', 'Created user jane.doe');
    }
}
