<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\Plan;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlanQuotaEnforcementTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_creation_is_blocked_when_plan_limit_is_reached(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $freePlan = Plan::where('slug', 'free')->firstOrFail();
        $starterPlan = Plan::where('slug', 'starter')->firstOrFail();

        $freeUser = User::factory()->create();
        $wsService->createWorkspace($freeUser, 'Free Brand 1', 'Asia/Jakarta', null, $freePlan);

        $this->actingAs($freeUser)
            ->post(route('workspaces.store'), [
                'name' => 'Free Brand 2',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, $freeUser->ownedWorkspaces()->count());
        $this->assertDatabaseMissing('workspaces', ['name' => 'Free Brand 2']);

        $starterUser = User::factory()->create();
        $wsService->createWorkspace($starterUser, 'Starter Brand 1', 'Asia/Jakarta', null, $starterPlan);

        $this->actingAs($starterUser)
            ->post(route('workspaces.store'), [
                'name' => 'Starter Brand 2',
                'timezone' => 'Asia/Makassar',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $secondWs = Workspace::where('name', 'Starter Brand 2')->firstOrFail();
        $this->assertSame($starterPlan->id, $secondWs->activeSubscription?->plan_id);
        $this->assertSame(2, $starterUser->ownedWorkspaces()->count());

        $this->actingAs($starterUser)
            ->post(route('workspaces.store'), [
                'name' => 'Starter Brand 3',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(2, $starterUser->ownedWorkspaces()->count());
    }

    public function test_social_account_creation_enforces_plan_limit_and_prevents_duplicates(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $freePlan = Plan::where('slug', 'free')->firstOrFail();
        $user = User::factory()->create();
        $workspace = $wsService->createWorkspace($user, 'Brand Free Sosial', 'Asia/Jakarta', null, $freePlan);

        $this->actingAs($user)
            ->post(route('social-accounts.store'), [
                'platform' => 'instagram',
                'handle' => '@brandfree.id',
            ])
            ->assertRedirect(route('social-accounts'))
            ->assertSessionHas('status');

        // Duplicate handle on same platform should be rejected
        $this->actingAs($user)
            ->post(route('social-accounts.store'), [
                'platform' => 'instagram',
                'handle' => '@brandfree.id',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, SocialAccount::forWorkspace($workspace->id)->count());

        // Second unique account fits Free limit (max 2)
        $this->actingAs($user)
            ->post(route('social-accounts.store'), [
                'platform' => 'threads',
                'handle' => '@brandfree.threads',
            ])
            ->assertRedirect(route('social-accounts'))
            ->assertSessionHas('status');

        $this->assertSame(2, SocialAccount::forWorkspace($workspace->id)->count());

        // Third account exceeds Free limit (max 2)
        $this->actingAs($user)
            ->post(route('social-accounts.store'), [
                'platform' => 'facebook',
                'handle' => 'Brand Free Page',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(2, SocialAccount::forWorkspace($workspace->id)->count());
    }

    public function test_media_upload_enforces_storage_quota_and_delete_reclaims_quota(): void
    {
        Storage::fake('local');

        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $freePlan = Plan::where('slug', 'free')->firstOrFail();
        $user = User::factory()->create();
        $workspace = $wsService->createWorkspace($user, 'Brand Free Media', 'Asia/Jakarta', null, $freePlan);

        $existingMedia = MediaFile::create([
            'workspace_id' => $workspace->id,
            'uploaded_by' => $user->id,
            'code' => 'MED-OLD1',
            'original_name' => 'old-banner.png',
            'disk' => 'local',
            'file_path' => "workspaces/{$workspace->id}/media/old-banner.png",
            'mime_type' => 'image/png',
            'media_type' => 'image',
            'size_bytes' => 5 * 1048576,
        ]);
        Storage::disk('local')->put($existingMedia->file_path, 'dummy');

        $usage = $wsService->currentUsage($workspace);
        $usage->update(['storage_used_mb' => $freePlan->max_storage_mb]);

        $blockedFile = UploadedFile::fake()->image('blocked-upload.png', 1080, 1080);

        $this->actingAs($user)
            ->post(route('media.store'), ['file' => $blockedFile])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('media_files', [
            'workspace_id' => $workspace->id,
            'original_name' => 'blocked-upload.png',
        ]);
        $this->assertSame(1, MediaFile::forWorkspace($workspace->id)->count());

        // Delete existing 5 MB media -> reclaims 5 MB quota
        $this->actingAs($user)
            ->delete(route('media.destroy', $existingMedia))
            ->assertRedirect(route('media'));

        $usage->refresh();
        $this->assertSame($freePlan->max_storage_mb - 5, $usage->storage_used_mb);

        // Now upload succeeds within reclaimed quota
        $allowedFile = UploadedFile::fake()->image('allowed-upload.png', 1080, 1080);

        $this->actingAs($user)
            ->post(route('media.store'), ['file' => $allowedFile])
            ->assertRedirect(route('media'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('media_files', [
            'workspace_id' => $workspace->id,
            'original_name' => 'allowed-upload.png',
        ]);
    }

    public function test_super_admin_can_update_workspace_and_storage_limits(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $user = User::factory()->create(['role' => 'Super Admin']);
        $starterPlan = Plan::where('slug', 'starter')->firstOrFail();

        $this->actingAs($user)
            ->patch(route('super-admin.plans.update', $starterPlan), [
                'max_workspaces' => 4,
                'max_social_accounts' => 8,
                'max_wordpress_sites' => 2,
                'max_members' => 5,
                'max_storage_mb' => 8192,
                'max_ai_text_credits' => 250,
            ])
            ->assertRedirect(route('super-admin'))
            ->assertSessionHas('status');

        $starterPlan->refresh();
        $this->assertSame(4, $starterPlan->max_workspaces);
        $this->assertSame(8192, $starterPlan->max_storage_mb);
        $this->assertSame(8, $starterPlan->max_social_accounts);
    }
}
