<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Models\WordPressSite;
use App\Models\Workspace;
use App\Services\WorkspaceContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkspaceManagementBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_creation_switching_and_settings_persist_to_database(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('workspaces.store'), [
            'name' => 'Brand Ekspansi Bali',
            'timezone' => 'Asia/Makassar',
        ])->assertRedirect();

        $ws = Workspace::where('name', 'Brand Ekspansi Bali')->firstOrFail();
        $this->assertSame('Asia/Makassar', $ws->timezone);

        $this->patch(route('settings.workspace.update'), [
            'name' => 'Brand Ekspansi Bali Updated',
            'timezone' => 'Asia/Jayapura',
        ])->assertRedirect(route('settings'));

        $this->assertDatabaseHas('workspaces', [
            'id' => $ws->id,
            'name' => 'Brand Ekspansi Bali Updated',
            'timezone' => 'Asia/Jayapura',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'workspace_id' => $ws->id,
            'action' => 'Ubah Pengaturan Workspace',
        ]);
    }

    public function test_private_media_upload_and_delete_work_with_storage(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        $file = UploadedFile::fake()->image('promo-kopi.png', 1080, 1080);

        $this->actingAs($user)
            ->post(route('media.store'), ['file' => $file])
            ->assertRedirect(route('media'));

        $media = MediaFile::where('workspace_id', $workspace->id)->firstOrFail();
        $this->assertSame('promo-kopi.png', $media->original_name);
        Storage::disk('local')->assertExists($media->file_path);

        $this->actingAs($user)->get(route('media.preview', $media))->assertStatus(200);

        $this->actingAs($user)->delete(route('media.destroy', $media))->assertRedirect(route('media'));
        Storage::disk('local')->assertMissing($media->file_path);
        $this->assertDatabaseMissing('media_files', ['id' => $media->id]);
    }

    public function test_wordpress_site_encrypts_password_and_tests_connection(): void
    {
        Http::fake([
            'https://wp.brand.id/wp-json/wp/v2/categories*' => Http::response([['name' => 'Berita'], ['name' => 'Promo']], 200),
            'https://wp.brand.id/wp-json/wp/v2/tags*' => Http::response([['name' => 'kopi']], 200),
        ]);

        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        $this->actingAs($user)->post(route('wordpress-sites.store'), [
            'name' => 'WP Brand',
            'url' => 'https://wp.brand.id',
            'username' => 'editor_wp',
            'app_password' => 'super-secret-wp-app-pass',
        ])->assertRedirect(route('wordpress-sites'));

        $site = WordPressSite::where('workspace_id', $workspace->id)->firstOrFail();
        $rawPassword = DB::table('wordpress_sites')->where('id', $site->id)->value('app_password');
        $this->assertNotSame('super-secret-wp-app-pass', $rawPassword);
        $this->assertSame('super-secret-wp-app-pass', $site->app_password);

        $this->actingAs($user)->post(route('wordpress-sites.test', $site))->assertRedirect();
        $site->refresh();
        $this->assertSame(['Berita', 'Promo'], $site->categories);
    }

    public function test_team_invitation_and_subscription_plan_change_persist(): void
    {
        $user = User::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        $this->actingAs($user)->post(route('team.invitations.store'), [
            'email' => 'rekan@brand.id',
            'role' => 'Editor',
        ])->assertRedirect(route('team'));

        $this->assertDatabaseHas('workspace_invitations', [
            'workspace_id' => $workspace->id,
            'email' => 'rekan@brand.id',
            'role' => 'Editor',
        ]);

        $agencyPlan = Plan::where('slug', 'agency')->firstOrFail();

        $this->actingAs($user)->post(route('subscription.change-plan'), [
            'plan_id' => $agencyPlan->id,
            'billing_cycle' => 'annual',
            'payer_name' => 'Pemilik Brand',
        ])->assertRedirect(route('subscription'));

        $payment = Payment::where('workspace_id', $workspace->id)
            ->where('status', 'Menunggu Verifikasi')
            ->firstOrFail();

        $this->assertSame('Agency (Tahunan)', $payment->plan_name);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.payments.approve', $payment))
            ->assertRedirect(route('super-admin'));

        $this->assertDatabaseHas('subscriptions', [
            'workspace_id' => $workspace->id,
            'plan_id' => $agencyPlan->id,
            'billing_cycle' => 'annual',
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'workspace_id' => $workspace->id,
            'plan_name' => 'Agency (Tahunan)',
            'status' => 'Lunas',
        ]);
    }
}
