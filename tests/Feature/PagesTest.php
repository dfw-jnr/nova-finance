<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders_with_demo_data(): void
    {
        $this->seed();
        $user = User::where('email', 'demo@nova.test')->firstOrFail();

        foreach (['/dashboard', '/transactions', '/transactions/create', '/transfers/create', '/accounts', '/accounts/create',
            '/categories', '/budgets', '/goals', '/recurring', '/calendar', '/calendar?month=2025-02', '/import', '/receipts/scan'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_pwa_files_are_served(): void
    {
        $this->get('/offline')->assertOk()->assertSee('offline', false);
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertJson(file_get_contents(public_path('manifest.webmanifest')));
    }
}
