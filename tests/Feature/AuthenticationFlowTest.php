<?php

namespace Tests\Feature;

use App\Models\User;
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

        $response->assertRedirect(route('super-admin'));
        $this->assertAuthenticated();
        $this->assertSame('admin@socialflow.id', auth()->user()->email);
        $this->assertSame('Super Admin', auth()->user()->role);

        $this->get(route('super-admin'))->assertStatus(200);
        $this->get(route('dashboard'))->assertStatus(200);
    }

    public function test_workspace_owner_login_redirects_to_dashboard_and_blocks_super_admin(): void
    {
        $owner = User::factory()->create([
            'email' => 'member@toko.id',
            'password' => 'password123',
        ]);

        $this->post('/login', [
            'email' => 'member@toko.id',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('Workspace Owner', $owner->role);
        $this->get(route('super-admin'))->assertStatus(403);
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

    public function test_user_can_register_as_workspace_owner_on_free_plan_and_logout(): void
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
            'role' => 'Workspace Owner',
        ]);

        $user = User::where('email', 'sari@brandbaru.id')->firstOrFail();
        $workspace = $user->ownedWorkspaces()->firstOrFail();
        $this->assertTrue($workspace->is_active);
        $this->assertSame('free', $workspace->activeSubscription?->plan?->slug);

        $this->get(route('super-admin'))->assertStatus(403);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
