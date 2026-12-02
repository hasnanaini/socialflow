<?php

namespace Tests\Feature;

use App\Jobs\ProcessScheduledPostJob;
use App\Models\Post;
use App\Models\PostPlatform;
use App\Models\PublicationLog;
use App\Models\ScheduledPost;
use App\Models\User;
use App\Models\WordPressSite;
use App\Services\Publishing\PublisherFactory;
use App\Services\WorkspaceContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ContentPublishingAndSchedulingTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_creates_post_platform_versions_and_idempotent_scheduled_jobs(): void
    {
        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        WordPressSite::create([
            'workspace_id' => $workspace->id,
            'name' => 'Blog Tes',
            'url' => 'https://blog.tes.id',
            'username' => 'admin',
            'app_password' => 'secret-pass',
        ]);

        $response = $this->actingAs($user)->post(route('studio.posts.store'), [
            'action_type' => 'publish',
            'platforms' => ['instagram', 'threads', 'wordpress', 'whatsapp'],
            'same_caption' => '1',
            'master_caption' => 'Promo Kopi Spesial Akhir Pekan',
            'master_hashtags' => '#KopiNusantara',
            'wp_site' => 'blog.tes.id',
            'wp_title' => 'Artikel Promo Kopi',
            'wp_body' => 'Isi artikel lengkap tentang kopi.',
            'wp_status' => 'future',
            'publish_mode' => 'schedule',
            'schedule_date' => '2026-12-10',
            'schedule_time' => '14:30',
        ]);

        $response->assertRedirect(route('studio'));

        $this->assertDatabaseHas('posts', [
            'workspace_id' => $workspace->id,
            'title' => 'Artikel Promo Kopi',
            'status' => 'scheduled',
        ]);

        $this->assertSame(4, ScheduledPost::where('workspace_id', $workspace->id)->count());
        $this->assertDatabaseHas('post_platforms', [
            'workspace_id' => $workspace->id,
            'platform' => 'threads',
        ]);
        $threadsSchedule = ScheduledPost::where('workspace_id', $workspace->id)->where('platform', 'threads')->firstOrFail();
        $this->assertSame('Threads', $threadsSchedule->platformLabel());
        $this->assertDatabaseHas('scheduled_posts', [
            'workspace_id' => $workspace->id,
            'platform' => 'whatsapp',
            'status' => 'Scheduled Reminder',
        ]);
    }

    public function test_wordpress_publisher_and_idempotency_guard_prevent_duplicate_publication(): void
    {
        Http::fake([
            'https://blog.kopi.id/wp-json/wp/v2/posts' => Http::response([
                'id' => 777,
                'link' => 'https://blog.kopi.id/artikel-baru',
            ], 201),
        ]);

        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        $site = WordPressSite::create([
            'workspace_id' => $workspace->id,
            'name' => 'Blog Kopi',
            'url' => 'https://blog.kopi.id',
            'username' => 'editor',
            'app_password' => 'abcd efgh ijkl',
        ]);

        $post = Post::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'content_type' => 'wordpress',
            'title' => 'Artikel Baru',
            'status' => 'scheduled',
        ]);

        $pp = PostPlatform::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'platform' => 'wordpress',
            'wordpress_site_id' => $site->id,
            'wp_title' => 'Artikel Baru',
            'wp_body' => 'Konten artikel.',
            'wp_status' => 'publish',
        ]);

        $job = ScheduledPost::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'post_platform_id' => $pp->id,
            'job_code' => 'JOB-WP1',
            'idempotency_key' => 'idem-wp-1',
            'platform' => 'wordpress',
            'target_account_label' => 'blog.kopi.id',
            'scheduled_at' => now()->subMinute(),
            'status' => 'Pending',
        ]);

        $factory = app(PublisherFactory::class);

        // First run: publishes once
        (new ProcessScheduledPostJob($job->id))->handle($factory);

        $job->refresh();
        $this->assertSame('Published', $job->status);
        $this->assertSame('wp_777', $job->external_post_id);
        $this->assertSame(1, PublicationLog::where('scheduled_post_id', $job->id)->count());

        // Second run: idempotency guard skips without calling HTTP again
        (new ProcessScheduledPostJob($job->id))->handle($factory);

        Http::assertSentCount(1);
        $this->assertSame(1, PublicationLog::where('scheduled_post_id', $job->id)->count());
    }

    public function test_whatsapp_reminder_and_dispatch_due_posts_command(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $workspace = app(WorkspaceContextService::class)->resolveForUser($user);

        $post = Post::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'content_type' => 'whatsapp',
            'title' => 'Status Promo Siang',
            'status' => 'scheduled',
        ]);

        $pp = PostPlatform::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'platform' => 'whatsapp',
            'caption' => 'Promo jam makan siang!',
        ]);

        $waJob = ScheduledPost::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'post_platform_id' => $pp->id,
            'job_code' => 'WA-DUE1',
            'idempotency_key' => 'idem-wa-due-1',
            'platform' => 'whatsapp',
            'target_account_label' => 'WhatsApp Status (9:16)',
            'scheduled_at' => now()->subMinutes(5),
            'status' => 'Scheduled Reminder',
        ]);

        $this->artisan('socialflow:dispatch-due-posts')->assertExitCode(0);
        Queue::assertPushed(ProcessScheduledPostJob::class, 1);

        // Mark WA status manually published
        $this->actingAs($user)
            ->patch(route('whatsapp-status.mark-published', $waJob))
            ->assertRedirect(route('whatsapp-status'));

        $this->assertDatabaseHas('scheduled_posts', [
            'id' => $waJob->id,
            'status' => 'Published Manually',
        ]);
    }
}
