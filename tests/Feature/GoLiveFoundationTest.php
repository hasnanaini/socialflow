<?php

namespace Tests\Feature;

use App\Jobs\ProcessScheduledPostJob;
use App\Models\MediaFile;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Post;
use App\Models\PostPlatform;
use App\Models\ScheduledPost;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use App\Services\Publishing\PublisherFactory;
use App\Services\WorkspaceContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GoLiveFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_legal_pages_and_meta_data_deletion_callback_work_and_verify_signature(): void
    {
        $this->get(route('legal.privacy'))
            ->assertStatus(200)
            ->assertSee('Kebijakan Privasi SocialFlow', false);

        $this->get(route('legal.terms'))
            ->assertStatus(200)
            ->assertSee('Syarat &amp; Ketentuan Layanan SocialFlow', false);

        $this->get(route('legal.data-deletion'))
            ->assertStatus(200)
            ->assertSee('Instruksi &amp; Status Penghapusan Data', false);

        $secret = 'meta-test-secret-key';
        PlatformSetting::setValue('meta_app_id', '123456789');
        PlatformSetting::setEncryptedValue('meta_app_secret', $secret);

        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        $igAccount = SocialAccount::create([
            'workspace_id' => $workspace->id,
            'platform' => 'instagram',
            'platform_name' => 'Instagram Business',
            'handle' => '@hapus.ig',
            'external_account_id' => '178414000999',
            'access_token' => 'token-123',
            'status' => 'connected',
            'api_ready' => true,
        ]);

        // Invalid signature must be rejected
        $payload = json_encode(['algorithm' => 'HMAC-SHA256', 'user_id' => '178414000999', 'issued_at' => time()]);
        $encodedPayload = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        $badSig = rtrim(strtr(base64_encode('invalid-signature'), '+/', '-_'), '=');

        $this->postJson(route('webhooks.meta.data-deletion'), [
            'signed_request' => "{$badSig}.{$encodedPayload}",
        ])->assertStatus(403);

        $this->assertDatabaseHas('social_accounts', ['id' => $igAccount->id]);

        // Valid Meta HMAC-SHA256 signed_request deletes matching account and returns confirmation URL
        $rawSig = hash_hmac('sha256', $encodedPayload, $secret, true);
        $validSig = rtrim(strtr(base64_encode($rawSig), '+/', '-_'), '=');

        $response = $this->postJson(route('webhooks.meta.data-deletion'), [
            'signed_request' => "{$validSig}.{$encodedPayload}",
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['url', 'confirmation_code']);

        $this->assertDatabaseMissing('social_accounts', ['id' => $igAccount->id]);

        $code = $response->json('confirmation_code');
        $this->get(route('legal.data-deletion', ['code' => $code]))
            ->assertStatus(200)
            ->assertSee($code, false);
    }

    public function test_team_invitation_link_allows_new_user_and_existing_user_to_join_workspace(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $owner = User::factory()->create();
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();
        $workspace = $wsService->createWorkspace($owner, 'Brand Tim Nyata', 'Asia/Jakarta', null, $proPlan);

        $this->actingAs($owner)
            ->post(route('team.invitations.store'), [
                'email' => 'hana.editor@brand.id',
                'role' => 'Editor',
            ])
            ->assertRedirect(route('team'));

        $invitation = WorkspaceInvitation::where('workspace_id', $workspace->id)
            ->where('email', 'hana.editor@brand.id')
            ->firstOrFail();

        $this->actingAs($owner)
            ->get(route('team'))
            ->assertStatus(200)
            ->assertSee(route('invitations.show', $invitation->token), false);

        // New user opens invite link as guest and registers directly into the workspace
        auth()->logout();

        $this->get(route('invitations.show', $invitation->token))
            ->assertStatus(200)
            ->assertSee('Gabung ke Brand Tim Nyata', false)
            ->assertSee('Editor', false);

        $this->post(route('invitations.accept', $invitation->token), [
            'name' => 'Hana Editor',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $hana = User::where('email', 'hana.editor@brand.id')->firstOrFail();
        $this->assertSame('Editor', $hana->role);
        $this->assertFalse($hana->isSuperAdmin());

        $this->assertDatabaseHas('workspace_members', [
            'workspace_id' => $workspace->id,
            'user_id' => $hana->id,
            'role' => 'Editor',
            'status' => 'Aktif',
        ]);
        $this->assertSame('Diterima', $invitation->fresh()->status);

        // Expired invitation cannot be accepted
        $expired = WorkspaceInvitation::create([
            'workspace_id' => $workspace->id,
            'invited_by' => $owner->id,
            'email' => 'late@brand.id',
            'role' => 'Viewer',
            'token' => 'inv-expired-123',
            'status' => 'Menunggu Konfirmasi',
            'expires_at' => now()->subDay(),
        ]);

        auth()->logout();
        $this->post(route('invitations.accept', $expired->token), [
            'name' => 'Telat',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('invitations.show', $expired->token))
            ->assertSessionHas('error');
    }

    public function test_workspace_rbac_enforces_viewer_editor_publisher_admin_and_owner_permissions(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $owner = User::factory()->create();
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();
        $workspace = $wsService->createWorkspace($owner, 'Workspace RBAC', 'Asia/Jakarta', null, $proPlan);

        $post = Post::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'title' => 'Jadwal RBAC',
            'status' => 'scheduled',
        ]);
        $pp = PostPlatform::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'platform' => 'whatsapp',
            'caption' => 'Tes RBAC',
        ]);
        $sched = ScheduledPost::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'post_platform_id' => $pp->id,
            'job_code' => 'WA-RBAC1',
            'idempotency_key' => 'idem-rbac-1',
            'platform' => 'whatsapp',
            'target_account_label' => 'WhatsApp Status',
            'scheduled_at' => now()->addHour(),
            'status' => 'Scheduled Reminder',
        ]);

        $roles = [];
        foreach (['Viewer', 'Editor', 'Publisher', 'Admin'] as $roleName) {
            $u = User::factory()->create(['role' => $roleName]);
            WorkspaceMember::create([
                'workspace_id' => $workspace->id,
                'user_id' => $u->id,
                'role' => $roleName,
                'status' => 'Aktif',
                'last_active_at' => now(),
            ]);
            $roles[$roleName] = $u;
        }

        // Viewer: read-only, blocked from all mutations
        $viewer = $roles['Viewer'];
        $this->actingAs($viewer)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($viewer)->get(route('team'))->assertStatus(200)->assertDontSee('+ Undang Anggota', false);
        $this->actingAs($viewer)->post(route('studio.posts.store'), ['action_type' => 'draft', 'platforms' => ['whatsapp']])->assertStatus(403);
        $this->actingAs($viewer)->post(route('team.invitations.store'), ['email' => 'x@y.id', 'role' => 'Viewer'])->assertStatus(403);
        $this->actingAs($viewer)->patch(route('settings.workspace.update'), ['name' => 'Hack', 'timezone' => 'Asia/Jakarta'])->assertStatus(403);
        $this->actingAs($viewer)->post(route('subscription.change-plan'), ['plan_id' => $proPlan->id, 'billing_cycle' => 'monthly'])->assertStatus(403);
        $this->actingAs($viewer)->post(route('social-accounts.store'), ['platform' => 'tiktok', 'handle' => '@x'])->assertStatus(403);
        $this->actingAs($viewer)->patch(route('calendar.events.update', $sched), ['date' => '2026-12-10', 'time' => '10:00'])->assertStatus(403);

        // Editor: can save draft, blocked from publishing or managing team/billing
        $editor = $roles['Editor'];
        $this->actingAs($editor)->post(route('studio.posts.store'), [
            'action_type' => 'draft',
            'platforms' => ['whatsapp'],
            'same_caption' => '1',
            'master_caption' => 'Draft oleh Editor',
        ])->assertRedirect(route('studio'));

        $this->actingAs($editor)->post(route('studio.posts.store'), [
            'action_type' => 'publish',
            'platforms' => ['whatsapp'],
            'same_caption' => '1',
            'master_caption' => 'Coba publish langsung',
            'publish_mode' => 'schedule',
            'schedule_date' => '2026-12-10',
            'schedule_time' => '10:00',
        ])->assertStatus(403);

        $this->actingAs($editor)->patch(route('calendar.events.update', $sched), ['date' => '2026-12-10', 'time' => '10:00'])->assertStatus(403);
        $this->actingAs($editor)->post(route('team.invitations.store'), ['email' => 'x@y.id', 'role' => 'Viewer'])->assertStatus(403);

        // Publisher: can publish/schedule, blocked from team/channels/billing
        $publisher = $roles['Publisher'];
        $this->actingAs($publisher)->post(route('studio.posts.store'), [
            'action_type' => 'publish',
            'platforms' => ['whatsapp'],
            'same_caption' => '1',
            'master_caption' => 'Dijadwalkan oleh Publisher',
            'publish_mode' => 'schedule',
            'schedule_date' => '2026-12-10',
            'schedule_time' => '11:00',
        ])->assertRedirect(route('studio'));

        $this->actingAs($publisher)->post(route('team.invitations.store'), ['email' => 'x@y.id', 'role' => 'Viewer'])->assertStatus(403);
        $this->actingAs($publisher)->post(route('social-accounts.store'), ['platform' => 'tiktok', 'handle' => '@pub'])->assertStatus(403);
        $this->actingAs($publisher)->post(route('subscription.change-plan'), ['plan_id' => $proPlan->id, 'billing_cycle' => 'monthly'])->assertStatus(403);

        // Admin: can manage team, channels, workspace settings, but blocked from billing (Owner-only)
        $admin = $roles['Admin'];
        $this->actingAs($admin)->post(route('team.invitations.store'), ['email' => 'newmember@rbac.id', 'role' => 'Editor'])->assertRedirect(route('team'));
        $this->actingAs($admin)->post(route('social-accounts.store'), ['platform' => 'tiktok', 'handle' => '@admin_tt'])->assertRedirect(route('social-accounts'));
        $this->actingAs($admin)->patch(route('settings.workspace.update'), ['name' => 'Workspace RBAC Updated', 'timezone' => 'Asia/Jakarta'])->assertRedirect(route('settings'));
        $this->actingAs($admin)->post(route('subscription.change-plan'), ['plan_id' => $proPlan->id, 'billing_cycle' => 'monthly'])->assertStatus(403);
    }

    public function test_physical_gd_smart_resize_generates_real_dimension_variants_serves_signed_variant_and_cleans_up_on_delete(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('PHP GD extension is not loaded.');
        }

        Storage::fake('local');

        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        $file = UploadedFile::fake()->image('banner-lebar.png', 1600, 900);

        $this->actingAs($user)
            ->post(route('media.store'), ['file' => $file])
            ->assertRedirect(route('media'))
            ->assertSessionHas('status');

        $media = MediaFile::where('workspace_id', $workspace->id)->firstOrFail();
        $variants = collect($media->variants);

        $this->assertCount(4, $variants);
        $expectedDimensions = [
            'ig_square' => [1080, 1080],
            'ig_portrait' => [1080, 1350],
            'story_vertical' => [1080, 1920],
            'landscape_og' => [1200, 630],
        ];

        foreach ($expectedDimensions as $key => [$expectedW, $expectedH]) {
            $variant = $variants->firstWhere('key', $key);
            $this->assertNotNull($variant);
            Storage::disk('local')->assertExists($variant['path']);

            $bytes = Storage::disk('local')->get($variant['path']);
            $info = getimagesizefromstring($bytes);
            $this->assertIsArray($info);
            $this->assertSame($expectedW, $info[0]);
            $this->assertSame($expectedH, $info[1]);
        }

        // Signed variant URL streams the physically resized 1080x1350 JPEG
        $signedVariantUrl = URL::temporarySignedRoute('media.signed-publish', now()->addMinutes(15), [
            'mediaFile' => $media->id,
            'variant' => 'ig_portrait',
        ]);
        $variantResponse = $this->get($signedVariantUrl)->assertStatus(200);
        $this->assertStringContainsString('image/jpeg', (string) $variantResponse->headers->get('Content-Type'));
        $this->get(route('media.signed-publish', ['mediaFile' => $media->id, 'variant' => 'ig_portrait']))->assertStatus(403);

        // InstagramPublisher uses the ig_portrait variant URL when calling Meta Graph API
        PlatformSetting::setValue('meta_graph_version', 'v22.0');
        $igAccount = SocialAccount::create([
            'workspace_id' => $workspace->id,
            'platform' => 'instagram',
            'platform_name' => 'Instagram Business',
            'handle' => '@resize.ig',
            'external_account_id' => '178414888777',
            'access_token' => 'real_token_resize',
            'status' => 'connected',
            'api_ready' => true,
        ]);

        $post = Post::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'media_file_id' => $media->id,
            'content_type' => 'social',
            'title' => 'Tes Resize IG',
            'status' => 'scheduled',
        ]);

        $pp = PostPlatform::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'platform' => 'instagram',
            'social_account_id' => $igAccount->id,
            'caption' => 'Caption gambar ter-resize fisik',
        ]);

        $job = ScheduledPost::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'post_platform_id' => $pp->id,
            'job_code' => 'JOB-RSZ1',
            'idempotency_key' => 'idem-rsz-1',
            'platform' => 'instagram',
            'target_account_label' => '@resize.ig',
            'scheduled_at' => now()->subMinute(),
            'status' => 'Pending',
        ]);

        Http::fake([
            'https://graph.facebook.com/v22.0/178414888777/media' => Http::response(['id' => 'creation_rsz_1'], 200),
            'https://graph.facebook.com/v22.0/178414888777/media_publish' => Http::response(['id' => '180000999888'], 200),
            'https://graph.facebook.com/v22.0/180000999888*' => Http::response(['permalink' => 'https://www.instagram.com/p/C_rsz/'], 200),
        ]);

        (new ProcessScheduledPostJob($job->id))->handle(app(PublisherFactory::class));

        $this->assertSame('Published', $job->fresh()->status);
        Http::assertSent(fn ($req) => str_contains($req->url(), '/media')
            && ! str_contains($req->url(), '/media_publish')
            && str_contains((string) ($req['image_url'] ?? ''), 'variant=ig_portrait'));

        // Deleting media deletes both original file and all physical variant files
        $variantPaths = $variants->pluck('path')->all();
        $originalPath = $media->file_path;

        $this->actingAs($user)->delete(route('media.destroy', $media))->assertRedirect(route('media'));
        Storage::disk('local')->assertMissing($originalPath);
        foreach ($variantPaths as $vp) {
            Storage::disk('local')->assertMissing($vp);
        }
    }
}
