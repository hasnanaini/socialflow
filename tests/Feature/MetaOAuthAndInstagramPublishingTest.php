<?php

namespace Tests\Feature;

use App\Jobs\ProcessScheduledPostJob;
use App\Models\MediaFile;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Post;
use App\Models\PostPlatform;
use App\Models\PublicationLog;
use App\Models\ScheduledPost;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Publishing\PublisherFactory;
use App\Services\WorkspaceContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MetaOAuthAndInstagramPublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_configure_meta_app_credentials_encrypted_in_database(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.meta-settings.update'), [
                'meta_app_id' => '123456789012345',
                'meta_app_secret' => 'super-secret-meta-key-9876',
                'meta_graph_version' => 'v22.0',
            ])
            ->assertRedirect(route('super-admin'))
            ->assertSessionHas('status');

        $rawSecret = PlatformSetting::getValue('meta_app_secret');
        $this->assertNotNull($rawSecret);
        $this->assertNotSame('super-secret-meta-key-9876', $rawSecret);

        $config = PlatformSetting::metaConfig();
        $this->assertTrue($config['configured']);
        $this->assertSame('123456789012345', $config['app_id']);
        $this->assertSame('super-secret-meta-key-9876', $config['app_secret']);
        $this->assertSame('v22.0', $config['graph_version']);
        $this->assertSame('••••••••9876', $config['secret_masked']);

        // Secret plaintext must never be rendered back to the HTML page
        $this->actingAs($superAdmin)
            ->get(route('super-admin'))
            ->assertStatus(200)
            ->assertSee('123456789012345', false)
            ->assertSee('••••••••9876', false)
            ->assertDontSee('super-secret-meta-key-9876', false);
    }

    public function test_meta_oauth_redirect_and_callback_connect_real_instagram_and_facebook_accounts(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        PlatformSetting::setValue('meta_app_id', '9876543210');
        PlatformSetting::setEncryptedValue('meta_app_secret', 'meta-secret-abc');
        PlatformSetting::setValue('meta_graph_version', 'v22.0');

        $user = User::factory()->create();
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();
        $workspace = $wsService->createWorkspace($user, 'Brand OAuth IG', 'Asia/Jakarta', null, $proPlan);

        $this->actingAs($user)
            ->get(route('social-accounts'))
            ->assertStatus(200)
            ->assertSee(route('oauth.meta.redirect', 'instagram'), false)
            ->assertSee('OAuth Meta Aktif', false);

        // Step 1: Redirect to Meta OAuth Dialog
        $redirectResponse = $this->actingAs($user)->get(route('oauth.meta.redirect', 'instagram'));
        $redirectResponse->assertRedirect();

        $location = (string) $redirectResponse->headers->get('Location');
        $this->assertStringStartsWith('https://www.facebook.com/v22.0/dialog/oauth?', $location);
        $this->assertStringContainsString('client_id=9876543210', $location);
        $this->assertStringContainsString('instagram_content_publish', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $queryParams);
        $state = $queryParams['state'] ?? '';
        $this->assertNotSame('', $state);

        // Tampered state must be rejected cleanly
        $this->actingAs($user)
            ->get(route('oauth.meta.callback', ['code' => 'bad', 'state' => 'wrong-state']))
            ->assertRedirect(route('social-accounts'))
            ->assertSessionHas('error');

        // Re-initiate valid OAuth state
        $redirectResponse = $this->actingAs($user)->get(route('oauth.meta.redirect', 'instagram'));
        parse_str((string) parse_url((string) $redirectResponse->headers->get('Location'), PHP_URL_QUERY), $queryParams);
        $validState = $queryParams['state'];

        Http::fake([
            'https://graph.facebook.com/v22.0/oauth/access_token*' => Http::sequence()
                ->push(['access_token' => 'short_user_token_123'], 200)
                ->push(['access_token' => 'long_lived_user_token_456', 'expires_in' => 5184000], 200),
            'https://graph.facebook.com/v22.0/me/accounts*' => Http::response([
                'data' => [
                    [
                        'id' => 'fb_page_1001',
                        'name' => 'Kopi Nusantara Page',
                        'access_token' => 'page_token_xyz',
                        'instagram_business_account' => [
                            'id' => '17841400001234567',
                            'username' => 'kopinusantara.official',
                            'name' => 'Kopi Nusantara',
                        ],
                    ],
                ],
            ], 200),
        ]);

        // Step 2: Callback saves real Instagram Business account
        $this->actingAs($user)
            ->get(route('oauth.meta.callback', ['code' => 'auth_code_999', 'state' => $validState]))
            ->assertRedirect(route('social-accounts'))
            ->assertSessionHas('status');

        $igAccount = SocialAccount::forWorkspace($workspace->id)
            ->where('platform', 'instagram')
            ->firstOrFail();

        $this->assertSame('@kopinusantara.official', $igAccount->handle);
        $this->assertSame('17841400001234567', $igAccount->external_account_id);
        $this->assertSame('long_lived_user_token_456', $igAccount->access_token);
        $this->assertSame('connected', $igAccount->status);

        // Also test callback error when user has no IG Business account linked to FB Page
        $fbRedirect = $this->actingAs($user)->get(route('oauth.meta.redirect', 'instagram'));
        parse_str((string) parse_url((string) $fbRedirect->headers->get('Location'), PHP_URL_QUERY), $fbQuery);

        Http::fake([
            'https://graph.facebook.com/v22.0/oauth/access_token*' => Http::response(['access_token' => 'token_abc'], 200),
            'https://graph.facebook.com/v22.0/me/accounts*' => Http::response([
                'data' => [
                    ['id' => 'fb_page_only', 'name' => 'Page Tanpa IG', 'access_token' => 'pt_1'],
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get(route('oauth.meta.callback', ['code' => 'code_2', 'state' => $fbQuery['state']]))
            ->assertRedirect(route('social-accounts'))
            ->assertSessionHas('error');
    }

    public function test_instagram_publisher_publishes_via_graph_api_using_signed_media_url_and_enforces_idempotency(): void
    {
        Storage::fake('local');

        PlatformSetting::setValue('meta_graph_version', 'v22.0');

        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        $igAccount = SocialAccount::create([
            'workspace_id' => $workspace->id,
            'platform' => 'instagram',
            'platform_name' => 'Instagram Business',
            'handle' => '@kopi.ig',
            'account_type' => 'Instagram Business',
            'external_account_id' => '178414999999',
            'access_token' => 'real_long_lived_token_xyz',
            'status' => 'connected',
            'api_ready' => true,
        ]);

        $mediaPath = "workspaces/{$workspace->id}/media/promo-ig.png";
        Storage::disk('local')->put($mediaPath, 'fake-png-bytes');

        $media = MediaFile::create([
            'workspace_id' => $workspace->id,
            'uploaded_by' => $user->id,
            'code' => 'MED-IG01',
            'original_name' => 'promo-ig.png',
            'disk' => 'local',
            'file_path' => $mediaPath,
            'mime_type' => 'image/png',
            'media_type' => 'image',
            'size_bytes' => 14,
        ]);

        // Signed public URL works for Meta fetcher while unsigned URL returns 403
        $signedUrl = URL::temporarySignedRoute('media.signed-publish', now()->addMinutes(15), ['mediaFile' => $media->id]);
        $this->get($signedUrl)->assertStatus(200);
        $this->get(route('media.signed-publish', ['mediaFile' => $media->id]))->assertStatus(403);

        $post = Post::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'media_file_id' => $media->id,
            'content_type' => 'social',
            'title' => 'Promo Kopi IG',
            'status' => 'scheduled',
        ]);

        $pp = PostPlatform::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'platform' => 'instagram',
            'social_account_id' => $igAccount->id,
            'caption' => 'Halo pecinta kopi!',
            'hashtags' => '#KopiNusantara',
        ]);

        $scheduledPost = ScheduledPost::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'post_platform_id' => $pp->id,
            'job_code' => 'JOB-IG1',
            'idempotency_key' => 'idem-ig-1',
            'platform' => 'instagram',
            'target_account_label' => '@kopi.ig',
            'scheduled_at' => now()->subMinute(),
            'status' => 'Pending',
        ]);

        Http::fake([
            'https://graph.facebook.com/v22.0/178414999999/media' => Http::response(['id' => 'creation_888'], 200),
            'https://graph.facebook.com/v22.0/178414999999/media_publish' => Http::response(['id' => '180000111222'], 200),
            'https://graph.facebook.com/v22.0/180000111222*' => Http::response(['permalink' => 'https://www.instagram.com/p/C_test123/'], 200),
        ]);

        $factory = app(PublisherFactory::class);
        (new ProcessScheduledPostJob($scheduledPost->id))->handle($factory);

        $scheduledPost->refresh();
        $this->assertSame('Published', $scheduledPost->status);
        $this->assertSame('ig_180000111222', $scheduledPost->external_post_id);
        $this->assertSame('https://www.instagram.com/p/C_test123/', $scheduledPost->external_post_url);
        $this->assertSame(1, PublicationLog::where('scheduled_post_id', $scheduledPost->id)->count());

        // Second execution is skipped cleanly by idempotency guard
        (new ProcessScheduledPostJob($scheduledPost->id))->handle($factory);
        Http::assertSentCount(3);
        $this->assertSame(1, PublicationLog::where('scheduled_post_id', $scheduledPost->id)->count());
    }

    public function test_instagram_publisher_requires_real_oauth_account_and_media_file(): void
    {
        Http::fake();

        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        // Account created with legacy dummy token (no external_account_id)
        $dummyAccount = SocialAccount::create([
            'workspace_id' => $workspace->id,
            'platform' => 'instagram',
            'platform_name' => 'Instagram Business',
            'handle' => '@dummy.ig',
            'access_token' => 'oauth_connected_instagram_abc',
            'status' => 'connected',
            'api_ready' => true,
        ]);

        $post = Post::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'content_type' => 'social',
            'title' => 'Tanpa OAuth',
            'status' => 'scheduled',
        ]);

        $pp = PostPlatform::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'platform' => 'instagram',
            'social_account_id' => $dummyAccount->id,
            'caption' => 'Tes tanpa OAuth nyata',
        ]);

        $job = ScheduledPost::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'post_platform_id' => $pp->id,
            'job_code' => 'JOB-IG2',
            'idempotency_key' => 'idem-ig-2',
            'platform' => 'instagram',
            'target_account_label' => '@dummy.ig',
            'scheduled_at' => now()->subMinute(),
            'status' => 'Pending',
        ]);

        (new ProcessScheduledPostJob($job->id))->handle(app(PublisherFactory::class));

        $job->refresh();
        $this->assertSame('Needs Action', $job->status);
        $this->assertStringContainsString('OAuth resmi Meta', (string) $job->last_error);
        Http::assertNothingSent();
    }

    public function test_facebook_publisher_publishes_page_post_via_graph_api(): void
    {
        PlatformSetting::setValue('meta_graph_version', 'v22.0');

        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        $fbAccount = SocialAccount::create([
            'workspace_id' => $workspace->id,
            'platform' => 'facebook',
            'platform_name' => 'Facebook Page',
            'handle' => 'Kopi Nusantara Page',
            'external_account_id' => 'fb_page_555',
            'access_token' => 'real_page_access_token_555',
            'status' => 'connected',
            'api_ready' => true,
        ]);

        $post = Post::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'content_type' => 'social',
            'title' => 'Update FB Page',
            'status' => 'scheduled',
        ]);

        $pp = PostPlatform::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'platform' => 'facebook',
            'social_account_id' => $fbAccount->id,
            'caption' => 'Outlet baru dibuka minggu ini!',
        ]);

        $job = ScheduledPost::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'post_platform_id' => $pp->id,
            'job_code' => 'JOB-FB1',
            'idempotency_key' => 'idem-fb-1',
            'platform' => 'facebook',
            'target_account_label' => 'Kopi Nusantara Page',
            'scheduled_at' => now()->subMinute(),
            'status' => 'Pending',
        ]);

        Http::fake([
            'https://graph.facebook.com/v22.0/fb_page_555/feed' => Http::response(['id' => 'fb_page_555_999111'], 200),
        ]);

        (new ProcessScheduledPostJob($job->id))->handle(app(PublisherFactory::class));

        $job->refresh();
        $this->assertSame('Published', $job->status);
        $this->assertSame('fb_fb_page_555_999111', $job->external_post_id);
    }
}
