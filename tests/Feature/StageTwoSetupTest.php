<?php

namespace Tests\Feature;

use Tests\TestCase;

class StageTwoSetupTest extends TestCase
{
    public function test_primary_navigation_routes_render_successfully(): void
    {
        $routes = [
            route('dashboard'),
            route('memos.upload'),
            route('memos.index'),
            route('activity-logs.index'),
            route('settings.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('Memo Archive');
        }
    }
}