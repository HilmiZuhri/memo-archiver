<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageTwoSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_primary_navigation_routes_require_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('memos.index'))->assertRedirect(route('login'));
    }

    public function test_primary_navigation_routes_render_successfully_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $routes = [
            route('dashboard'),
            route('memos.upload'),
            route('memos.index'),
            route('activity-logs.index'),
            route('settings.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($user)->get($url);
            $response->assertOk();
            $response->assertSee('Memo Archive');
        }
    }
}