<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_requires_authentication(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_login_and_view_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@aether.test',
            'password' => Hash::make('password'),
        ]);

        $this->post('/admin/login', [
            'email' => 'admin@aether.test',
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Sync now')
            ->assertSee('Product cache');
    }
}
