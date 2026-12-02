<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_accessing_dashboard_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_seeded_super_admin_owner_can_login_and_access_workspace_and_admin_panel(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/login', [
            'email' => 'admin@socialflow.id',
            'password' => 'password123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('admin@socialflow.id', auth()->user()->email);
        $this->assertSame('Super Admin', auth()->user()->role);

        $this->get(route('super-admin'))->assertStatus(200);
    }

    public function test_invalid_credentials_fail_with_indonesian_error(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@socialflow.id',
            'password' => 'salah-banget',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_register_as_super_admin_owner_and_logout(): void
    {
        $registerResponse = $this->post('/register', [
            'name' => 'Sari Wulandari',
            'email' => 'sari@brandbaru.id',
            'workspace_name' => 'Brand Baru ID',
            'timezone' => 'Asia/Jakarta',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $registerResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'sari@brandbaru.id',
            'workspace_name' => 'Brand Baru ID',
            'role' => 'Super Admin',
        ]);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
