<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendUiRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_auth_routes_render_successfully(): void
    {
        $guestRoutes = [
            '/login' => 'Masuk ke SocialFlow',
            '/register' => 'Buat Akun SocialFlow',
            '/forgot-password' => 'Reset Kata Sandi',
        ];

        foreach ($guestRoutes as $uri => $expectedText) {
            $this->get($uri)
                ->assertStatus(200)
                ->assertSee($expectedText, false);
        }
    }

    public function test_authenticated_workspace_and_admin_routes_render_successfully(): void
    {
        $user = User::factory()->create([
            'name' => 'Admin SocialFlow',
            'role' => 'Super Admin',
            'workspace_name' => 'Kopi Nusantara Official',
            'timezone' => 'Asia/Jakarta',
        ]);

        $routes = [
            '/dashboard' => 'Antrean Publikasi (Publication Queue)',
            '/studio' => 'AI Smart Resize Studio',
            '/media' => 'Media Library',
            '/calendar' => 'Content Calendar',
            '/social-accounts' => 'Autentikasi OAuth Resmi',
            '/wordpress-sites' => 'WordPress Sites',
            '/whatsapp-status' => 'Pengingat WhatsApp Status',
            '/team' => 'Matriks Hak Akses Role',
            '/subscription' => 'Pilihan Paket SocialFlow',
            '/settings' => 'Identitas & Zona Waktu Workspace',
            '/super-admin' => 'Panel Super Admin',
        ];

        foreach ($routes as $uri => $expectedText) {
            $this->actingAs($user)
                ->get($uri)
                ->assertStatus(200)
                ->assertSee($expectedText, false);
        }
    }

    public function test_optional_ai_assist_controls_render_cleanly(): void
    {
        $user = User::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($user)->get('/studio')
            ->assertStatus(200)
            ->assertSee('Buat Gambar AI', false)
            ->assertSee('Bantu Tulis AI', false)
            ->assertSee('Bantu Draf Artikel AI', false);

        $this->actingAs($user)->get('/media')
            ->assertStatus(200)
            ->assertSee('Buat Gambar AI', false);

        $this->actingAs($user)->get('/settings')
            ->assertStatus(200)
            ->assertSee('Asisten AI (Opsional)', false);

        $this->actingAs($user)->get('/super-admin')
            ->assertStatus(403);

        $this->actingAs($superAdmin)->get('/super-admin')
            ->assertStatus(200)
            ->assertSee('Otak AI &amp; Kredit', false);
    }

    public function test_beginner_friendly_ux_flows_and_studio_query_params_render_properly(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $user = User::where('email', 'admin@socialflow.id')->firstOrFail();
        $monthPrefix = now($user->timezone)->format('Y-m');

        $this->actingAs($user)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Mulai Cepat dalam 3 Langkah', false)
            ->assertSee('Aksi Cepat', false)
            ->assertSee('Panduan Cepat Pemula', false);

        $this->actingAs($user)->get('/studio')
            ->assertStatus(200)
            ->assertSee('Tujuan &amp; Media', false)
            ->assertSee('Tulis Konten', false)
            ->assertSee('Cek &amp; Jadwalkan', false)
            ->assertSee('Rapikan Otomatis (1 Klik)', false)
            ->assertSee('Bantu Tulis AI', false);

        $this->actingAs($user)->get('/studio?mode=wordpress&site=roastery.kopinusantara.id')
            ->assertStatus(200)
            ->assertSee('roastery.kopinusantara.id', false)
            ->assertSee('Artikel Blog WordPress', false);

        $this->actingAs($user)->get('/studio?media=MED-102&date=2026-12-28')
            ->assertStatus(200)
            ->assertSee('MED-102', false)
            ->assertSee('2026-12-28', false);

        $this->actingAs($user)->get('/calendar')
            ->assertStatus(200)
            ->assertSee('+ Jadwalkan Konten', false)
            ->assertSee("/studio?date={$monthPrefix}-28", false);

        $this->actingAs($user)->get('/team')
            ->assertStatus(200)
            ->assertSee('Super Admin (Owner)', false);
    }

    public function test_login_page_hides_demo_account_button_and_uses_eye_icon_for_password_toggle(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertDontSee('Isi akun demo', false)
            ->assertDontSee('Super Admin (Owner)', false)
            ->assertDontSee("showPassword ? 'Tutup' : 'Lihat'", false)
            ->assertSee("showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'", false);
    }

    public function test_social_accounts_and_studio_show_threads_instead_of_x(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $user = User::where('email', 'admin@socialflow.id')->firstOrFail();

        $this->actingAs($user)->get('/social-accounts')
            ->assertStatus(200)
            ->assertSee('Threads', false)
            ->assertSee('Meta Threads OAuth 2.0', false)
            ->assertDontSee('X OAuth 2.0 PKCE', false)
            ->assertDontSee('X (Twitter)', false);

        $this->actingAs($user)->get('/studio')
            ->assertStatus(200)
            ->assertSee('Threads', false)
            ->assertDontSee('X (Twitter)', false);
    }
}
