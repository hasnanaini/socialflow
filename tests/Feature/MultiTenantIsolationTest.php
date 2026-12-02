<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\Post;
use App\Models\PostPlatform;
use App\Models\ScheduledPost;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\WordPressSite;
use App\Models\WorkspaceInvitation;
use App\Services\WorkspaceContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_or_modify_other_workspace_resources(): void
    {
        $ownerA = User::factory()->create(['email' => 'owner-a@example.com']);
        $ownerB = User::factory()->create(['email' => 'owner-b@example.com']);

        $wsService = app(WorkspaceContextService::class);
        $wsA = $wsService->createWorkspace($ownerA, 'Brand A');
        $wsB = $wsService->createWorkspace($ownerB, 'Brand B');

        $mediaB = MediaFile::create([
            'workspace_id' => $wsB->id,
            'uploaded_by' => $ownerB->id,
            'code' => 'MED-B01',
            'original_name' => 'secret-b.png',
        ]);

        $wpB = WordPressSite::create([
            'workspace_id' => $wsB->id,
            'name' => 'Site B',
            'url' => 'https://site-b.example.com',
            'username' => 'admin',
            'app_password' => 'secret-pass',
        ]);

        $socialB = SocialAccount::create([
            'workspace_id' => $wsB->id,
            'platform' => 'instagram',
            'platform_name' => 'Instagram',
            'handle' => '@brand_b',
        ]);

        $inviteB = WorkspaceInvitation::create([
            'workspace_id' => $wsB->id,
            'invited_by' => $ownerB->id,
            'email' => 'guest-b@example.com',
            'role' => 'Editor',
            'token' => 'tok-b-123',
            'expires_at' => now()->addDays(3),
        ]);

        $postB = Post::create([
            'workspace_id' => $wsB->id,
            'user_id' => $ownerB->id,
            'title' => 'Rahasia Brand B',
        ]);

        $ppB = PostPlatform::create([
            'workspace_id' => $wsB->id,
            'post_id' => $postB->id,
            'platform' => 'instagram',
        ]);

        $schedB = ScheduledPost::create([
            'workspace_id' => $wsB->id,
            'post_id' => $postB->id,
            'post_platform_id' => $ppB->id,
            'job_code' => 'JOB-B1',
            'idempotency_key' => 'idem-b-1',
            'platform' => 'instagram',
            'target_account_label' => '@brand_b',
            'scheduled_at' => now()->addHour(),
        ]);

        // Ensure ownerA's active workspace is wsA
        $this->actingAs($ownerA)
            ->post(route('workspaces.switch'), ['workspace_id' => $wsA->id])
            ->assertRedirect();

        // OwnerA must get 403 when trying to touch any resource belonging to wsB
        $this->actingAs($ownerA)->post(route('workspaces.switch'), ['workspace_id' => $wsB->id])->assertStatus(403);
        $this->actingAs($ownerA)->get(route('media.preview', $mediaB))->assertStatus(403);
        $this->actingAs($ownerA)->delete(route('media.destroy', $mediaB))->assertStatus(403);
        $this->actingAs($ownerA)->post(route('wordpress-sites.test', $wpB))->assertStatus(403);
        $this->actingAs($ownerA)->delete(route('wordpress-sites.destroy', $wpB))->assertStatus(403);
        $this->actingAs($ownerA)->post(route('social-accounts.refresh', $socialB))->assertStatus(403);
        $this->actingAs($ownerA)->delete(route('social-accounts.destroy', $socialB))->assertStatus(403);
        $this->actingAs($ownerA)->delete(route('team.invitations.destroy', $inviteB))->assertStatus(403);
        $this->actingAs($ownerA)->patch(route('calendar.events.update', $schedB), ['date' => '2026-12-10', 'time' => '10:00'])->assertStatus(403);
        $this->actingAs($ownerA)->post(route('queue.retry', $schedB))->assertStatus(403);
    }
}
