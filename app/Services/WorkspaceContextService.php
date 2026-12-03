<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlatformPreset;
use App\Models\SocialAccount;
use App\Models\Subscription;
use App\Models\UsageRecord;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\WorkspaceNotification;
use Illuminate\Support\Str;

class WorkspaceContextService
{
    public function __construct(
        protected ActivityLogService $activityLog
    ) {}

    public function resolveForUser(User $user): Workspace
    {
        $this->ensureSystemCatalogSeeded();

        $sessionWorkspaceId = session('active_workspace_id');

        if ($sessionWorkspaceId) {
            $member = WorkspaceMember::query()
                ->where('user_id', $user->id)
                ->where('workspace_id', $sessionWorkspaceId)
                ->with('workspace')
                ->first();

            if ($member && $member->workspace) {
                return $member->workspace;
            }
        }

        $firstMember = WorkspaceMember::query()
            ->where('user_id', $user->id)
            ->with('workspace')
            ->orderBy('id')
            ->first();

        if ($firstMember && $firstMember->workspace) {
            session(['active_workspace_id' => $firstMember->workspace->id]);

            return $firstMember->workspace;
        }

        return $this->createWorkspace(
            $user,
            $user->workspace_name ?: 'Workspace '.$user->name,
            $user->timezone ?: 'Asia/Jakarta',
            'Membuat workspace awal secara otomatis saat masuk pertama kali.'
        );
    }

    public function switchWorkspace(User $user, int $workspaceId): Workspace
    {
        $member = WorkspaceMember::query()
            ->where('user_id', $user->id)
            ->where('workspace_id', $workspaceId)
            ->with('workspace')
            ->first();

        if (! $member || ! $member->workspace) {
            abort(403, 'Anda tidak memiliki akses ke workspace ini.');
        }

        session(['active_workspace_id' => $member->workspace->id]);

        return $member->workspace;
    }

    public function createWorkspace(
        User $user,
        string $name,
        string $timezone = 'Asia/Jakarta',
        ?string $logMessage = null,
        ?Plan $plan = null
    ): Workspace {
        $this->ensureSystemCatalogSeeded();

        $slugBase = Str::slug($name) ?: 'workspace';
        $slug = $slugBase.'-'.Str::lower(Str::random(5));

        $workspace = Workspace::create([
            'owner_id' => $user->id,
            'name' => $name,
            'slug' => $slug,
            'timezone' => $timezone,
            'ai_assist_enabled' => true,
            'brand_voice_tone' => 'Ramah & Profesional',
            'brand_description' => 'Workspace '.$name.' di SocialFlow.',
            'brand_avoid_words' => 'murahan, spam, klik di sini',
            'is_active' => true,
        ]);

        WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'role' => $user->isSuperAdmin() ? 'Super Admin' : 'Workspace Owner',
            'status' => 'Aktif',
            'last_active_at' => now(),
        ]);

        $defaultPlan = $plan
            ?? Plan::query()->where('slug', 'pro')->first()
            ?? Plan::query()->orderBy('sort_order')->first();

        if ($defaultPlan) {
            $isFreePlan = $defaultPlan->slug === 'free';

            Subscription::create([
                'workspace_id' => $workspace->id,
                'plan_id' => $defaultPlan->id,
                'billing_cycle' => 'monthly',
                'status' => 'active',
                'trial_ends_at' => $isFreePlan ? null : now()->addDays(14),
                'renews_at' => $isFreePlan ? null : now()->addMonth(),
            ]);
        }

        $this->currentUsage($workspace);

        $this->activityLog->record(
            $workspace,
            $user,
            'Workspace Dibuat',
            $logMessage ?? "Membuat workspace baru \"{$name}\" ({$timezone})."
        );

        session(['active_workspace_id' => $workspace->id]);

        return $workspace;
    }

    public function currentUsage(Workspace $workspace): UsageRecord
    {
        return UsageRecord::firstOrCreate(
            [
                'workspace_id' => $workspace->id,
                'period' => now()->format('Y-m'),
            ],
            [
                'storage_used_mb' => 0,
                'ai_text_used' => 0,
                'ai_image_used' => 0,
                'posts_published_count' => 0,
            ]
        );
    }

    public function currentPlan(Workspace $workspace): ?Plan
    {
        $subscription = $this->syncExpiredSubscription($workspace);

        return $subscription?->plan ?? Plan::query()->where('slug', 'pro')->first();
    }

    public function syncExpiredSubscription(Workspace $workspace): ?Subscription
    {
        $subscription = $workspace->activeSubscription()->with('plan')->first();

        if (
            $subscription
            && $subscription->plan
            && $subscription->plan->slug !== 'free'
            && $subscription->renews_at
            && $subscription->renews_at->isPast()
        ) {
            $freePlan = Plan::query()->where('slug', 'free')->first();

            if ($freePlan) {
                $oldPlanName = $subscription->plan->name;

                $subscription->update([
                    'plan_id' => $freePlan->id,
                    'billing_cycle' => 'monthly',
                    'status' => 'active',
                    'renews_at' => null,
                    'cancelled_at' => null,
                ]);

                $subscription->setRelation('plan', $freePlan);

                WorkspaceNotification::create([
                    'workspace_id' => $workspace->id,
                    'title' => 'Masa Aktif Paket Berakhir',
                    'message' => "Masa aktif paket {$oldPlanName} telah berakhir. Workspace otomatis kembali ke paket Free.",
                    'type' => 'warning',
                    'action_url' => '/subscription',
                ]);

                $actor = $workspace->owner ?? new User(['name' => 'Sistem']);
                $this->activityLog->record(
                    $workspace,
                    $actor,
                    'Langganan Turun ke Free',
                    "Masa aktif paket {$oldPlanName} berakhir dan otomatis diturunkan ke paket Free."
                );
            }
        }

        return $subscription;
    }

    public function syncAllExpiredSubscriptions(): int
    {
        $expiredSubscriptions = Subscription::query()
            ->whereNotNull('renews_at')
            ->where('renews_at', '<=', now())
            ->whereHas('plan', fn ($query) => $query->where('slug', '!=', 'free'))
            ->with('workspace')
            ->get();

        $downgraded = 0;

        foreach ($expiredSubscriptions as $subscription) {
            if ($subscription->workspace) {
                $this->syncExpiredSubscription($subscription->workspace);
                $downgraded++;
            }
        }

        return $downgraded;
    }

    public function ensureSystemCatalogSeeded(): void
    {
        if (Plan::query()->count() === 0) {
            $plans = [
                [
                    'slug' => 'free',
                    'name' => 'Free',
                    'badge' => 'Gratis Selamanya',
                    'description' => 'Untuk mencoba penjadwalan konten dasar secara personal.',
                    'monthly_price' => 0,
                    'annual_price' => 0,
                    'max_workspaces' => 1,
                    'max_social_accounts' => 2,
                    'max_wordpress_sites' => 0,
                    'max_members' => 1,
                    'max_storage_mb' => 500,
                    'max_ai_text_credits' => 10,
                    'max_ai_image_credits' => 2,
                    'allows_byok' => false,
                    'sort_order' => 1,
                ],
                [
                    'slug' => 'starter',
                    'name' => 'Starter',
                    'badge' => 'UMKM & Kreator',
                    'description' => 'Cocok untuk brand berkembang yang rutin mengelola sosmed & 1 blog.',
                    'monthly_price' => 149000,
                    'annual_price' => 119000,
                    'max_workspaces' => 2,
                    'max_social_accounts' => 5,
                    'max_wordpress_sites' => 1,
                    'max_members' => 3,
                    'max_storage_mb' => 5120,
                    'max_ai_text_credits' => 100,
                    'max_ai_image_credits' => 15,
                    'allows_byok' => false,
                    'sort_order' => 2,
                ],
                [
                    'slug' => 'pro',
                    'name' => 'Pro',
                    'badge' => 'Paling Populer',
                    'description' => 'Solusi tim marketing lengkap dengan AI Smart Resize & multi-WordPress.',
                    'monthly_price' => 349000,
                    'annual_price' => 279000,
                    'max_workspaces' => 5,
                    'max_social_accounts' => 15,
                    'max_wordpress_sites' => 5,
                    'max_members' => 10,
                    'max_storage_mb' => 20480,
                    'max_ai_text_credits' => 500,
                    'max_ai_image_credits' => 60,
                    'allows_byok' => false,
                    'sort_order' => 3,
                ],
                [
                    'slug' => 'agency',
                    'name' => 'Agency',
                    'badge' => 'Skala Agensi',
                    'description' => 'Kelola banyak brand klien dengan isolasi tenant ketat dan kuota besar.',
                    'monthly_price' => 899000,
                    'annual_price' => 719000,
                    'max_workspaces' => 25,
                    'max_social_accounts' => 50,
                    'max_wordpress_sites' => 25,
                    'max_members' => 50,
                    'max_storage_mb' => 102400,
                    'max_ai_text_credits' => 2000,
                    'max_ai_image_credits' => 250,
                    'allows_byok' => true,
                    'sort_order' => 4,
                ],
            ];

            foreach ($plans as $plan) {
                Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
            }
        }

        if (PlatformPreset::query()->count() === 0) {
            $presets = [
                ['code' => 'ig-square', 'platform' => 'instagram', 'platform_label' => 'Instagram', 'format' => 'Feed Square', 'width' => 1080, 'height' => 1080, 'ratio' => '1:1', 'media_type' => 'Gambar', 'max_size_mb' => 8, 'file_formats' => 'JPG, PNG', 'safe_zone' => 'Margin 60px semua sisi'],
                ['code' => 'ig-portrait', 'platform' => 'instagram', 'platform_label' => 'Instagram', 'format' => 'Feed Portrait', 'width' => 1080, 'height' => 1350, 'ratio' => '4:5', 'media_type' => 'Gambar', 'max_size_mb' => 8, 'file_formats' => 'JPG, PNG', 'safe_zone' => 'Margin 80px atas/bawah'],
                ['code' => 'ig-story', 'platform' => 'instagram', 'platform_label' => 'Instagram', 'format' => 'Story/Reels', 'width' => 1080, 'height' => 1920, 'ratio' => '9:16', 'media_type' => 'Gambar & Video', 'max_size_mb' => 100, 'file_formats' => 'JPG, PNG, MP4', 'safe_zone' => 'Atas 250px, Bawah 340px bebas teks'],
                ['code' => 'fb-square', 'platform' => 'facebook', 'platform_label' => 'Facebook', 'format' => 'Feed Square', 'width' => 1080, 'height' => 1080, 'ratio' => '1:1', 'media_type' => 'Gambar', 'max_size_mb' => 10, 'file_formats' => 'JPG, PNG', 'safe_zone' => 'Margin 50px semua sisi'],
                ['code' => 'fb-story', 'platform' => 'facebook', 'platform_label' => 'Facebook', 'format' => 'Story/Reels', 'width' => 1080, 'height' => 1920, 'ratio' => '9:16', 'media_type' => 'Gambar & Video', 'max_size_mb' => 100, 'file_formats' => 'JPG, PNG, MP4', 'safe_zone' => 'Atas 250px, Bawah 320px bebas teks'],
                ['code' => 'tt-vertical', 'platform' => 'tiktok', 'platform_label' => 'TikTok', 'format' => 'Vertical Video', 'width' => 1080, 'height' => 1920, 'ratio' => '9:16', 'media_type' => 'Video', 'max_size_mb' => 500, 'file_formats' => 'MP4, MOV', 'safe_zone' => 'Kanan 160px, Bawah 380px area HUD TikTok'],
                ['code' => 'yt-thumb', 'platform' => 'youtube', 'platform_label' => 'YouTube', 'format' => 'Thumbnail', 'width' => 1280, 'height' => 720, 'ratio' => '16:9', 'media_type' => 'Gambar', 'max_size_mb' => 2, 'file_formats' => 'JPG, PNG, WebP', 'safe_zone' => 'Kanan bawah 180×70px durasi video'],
                ['code' => 'yt-shorts', 'platform' => 'youtube', 'platform_label' => 'YouTube', 'format' => 'Shorts', 'width' => 1080, 'height' => 1920, 'ratio' => '9:16', 'media_type' => 'Video', 'max_size_mb' => 256, 'file_formats' => 'MP4', 'safe_zone' => 'Kanan 150px, Bawah 360px overlay Shorts'],
                ['code' => 'li-square', 'platform' => 'linkedin', 'platform_label' => 'LinkedIn', 'format' => 'Feed Square', 'width' => 1200, 'height' => 1200, 'ratio' => '1:1', 'media_type' => 'Gambar', 'max_size_mb' => 5, 'file_formats' => 'JPG, PNG', 'safe_zone' => 'Margin 64px semua sisi'],
                ['code' => 'threads-post', 'platform' => 'threads', 'platform_label' => 'Threads', 'format' => 'Feed Post', 'width' => 1080, 'height' => 1350, 'ratio' => '4:5', 'media_type' => 'Gambar & Video', 'max_size_mb' => 8, 'file_formats' => 'JPG, PNG, MP4', 'safe_zone' => 'Margin 60px semua sisi'],
                ['code' => 'wa-status', 'platform' => 'whatsapp', 'platform_label' => 'WhatsApp', 'format' => 'Status', 'width' => 1080, 'height' => 1920, 'ratio' => '9:16', 'media_type' => 'Gambar & Video', 'max_size_mb' => 16, 'file_formats' => 'JPG, PNG, MP4', 'safe_zone' => 'Atas 220px, Bawah 260px bebas teks'],
                ['code' => 'wp-featured', 'platform' => 'wordpress', 'platform_label' => 'WordPress', 'format' => 'Featured Image', 'width' => 1200, 'height' => 630, 'ratio' => '1.91:1', 'media_type' => 'Gambar', 'max_size_mb' => 5, 'file_formats' => 'JPG, PNG, WebP', 'safe_zone' => 'Fokus tengah 1000×520px untuk OG preview'],
            ];

            foreach ($presets as $preset) {
                PlatformPreset::updateOrCreate(['code' => $preset['code']], $preset);
            }
        }

        if (PlatformPreset::query()->where('platform', 'x')->exists()) {
            if (PlatformPreset::query()->where('code', 'threads-post')->exists()) {
                PlatformPreset::query()->where('platform', 'x')->delete();
            } else {
                PlatformPreset::query()
                    ->where('platform', 'x')
                    ->update([
                        'code' => 'threads-post',
                        'platform' => 'threads',
                        'platform_label' => 'Threads',
                        'format' => 'Feed Post',
                        'width' => 1080,
                        'height' => 1350,
                        'ratio' => '4:5',
                        'media_type' => 'Gambar & Video',
                        'max_size_mb' => 8,
                        'file_formats' => 'JPG, PNG, MP4',
                        'safe_zone' => 'Margin 60px semua sisi',
                    ]);
            }
        }

        if (SocialAccount::query()->where('platform', 'x')->exists()) {
            SocialAccount::query()
                ->where('platform', 'x')
                ->update([
                    'platform' => 'threads',
                    'platform_name' => 'Threads',
                    'account_type' => 'Threads by Instagram',
                    'status' => 'connected',
                    'api_ready' => true,
                    'token_expires_at' => now()->addDays(55),
                    'last_synced_at' => now(),
                ]);
        }
    }
}
