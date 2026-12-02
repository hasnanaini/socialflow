<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SocialAccountController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $plan = $this->workspaceContext->currentPlan($workspace);

        $accounts = SocialAccount::forWorkspace($workspace->id)
            ->orderBy('id')
            ->get()
            ->map(fn (SocialAccount $acc): array => [
                'id' => $acc->id,
                'platform' => $acc->platform,
                'platform_name' => $acc->platform_name,
                'handle' => $acc->handle,
                'account_type' => $acc->account_type,
                'status' => $acc->status,
                'status_label' => $acc->statusLabel(),
                'token_expires' => $acc->tokenExpiresLabel(),
                'last_sync' => $acc->last_synced_at
                    ? $acc->last_synced_at->timezone($workspace->timezone)->format('d M Y, H:i').' '.$workspace->timezoneShort()
                    : '-',
                'api_ready' => $acc->api_ready,
                'refresh_url' => route('social-accounts.refresh', $acc),
                'destroy_url' => route('social-accounts.destroy', $acc),
            ])
            ->values()
            ->all();

        $connectors = [
            ['platform' => 'instagram', 'name' => 'Instagram', 'auth_method' => 'Meta Graph OAuth 2.0', 'api_active' => true, 'note' => 'Mendukung Feed Image, Carousel, Story, & Reels (Akun Bisnis/Kreator).'],
            ['platform' => 'facebook', 'name' => 'Facebook', 'auth_method' => 'Meta Pages OAuth 2.0', 'api_active' => true, 'note' => 'Mendukung publikasi Facebook Page (Feed, Video, Reels).'],
            ['platform' => 'tiktok', 'name' => 'TikTok', 'auth_method' => 'TikTok Content Posting API', 'api_active' => true, 'note' => 'Mendukung video vertikal 9:16 hingga 500 MB dengan status audit API.'],
            ['platform' => 'youtube', 'name' => 'YouTube', 'auth_method' => 'Google OAuth 2.0 + Data API v3', 'api_active' => true, 'note' => 'Mendukung upload Video, Shorts, & Custom Thumbnail.'],
            ['platform' => 'linkedin', 'name' => 'LinkedIn', 'auth_method' => 'LinkedIn OAuth 2.0', 'api_active' => true, 'note' => 'Mendukung Company Page & profil profesional.'],
            ['platform' => 'threads', 'name' => 'Threads', 'auth_method' => 'Meta Threads OAuth 2.0', 'api_active' => true, 'note' => 'Mendukung posting teks, gambar, carousel, & video pendek terhubung akun Instagram.'],
        ];

        return view('pages.social-accounts', [
            'accounts' => $accounts,
            'connectors' => $connectors,
            'accountsCount' => count($accounts),
            'accountsLimit' => $plan?->max_social_accounts ?? 15,
            'planName' => $plan?->name ?? 'Pro',
        ]);
    }

    public function refresh(Request $request, SocialAccount $socialAccount): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($socialAccount->workspace_id !== $workspace->id, 403);

        if (! $socialAccount->api_ready) {
            return back()->with('error', "Integrasi {$socialAccount->platform_name} belum aktif di platform.");
        }

        $socialAccount->update([
            'status' => 'connected',
            'token_expires_at' => now()->addDays(60),
            'last_synced_at' => now(),
        ]);

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Perbarui Koneksi Akun',
            "Memperbarui status izin {$socialAccount->platform_name} ({$socialAccount->handle})."
        );

        return back()->with('status', "Koneksi {$socialAccount->platform_name} ({$socialAccount->handle}) berhasil diperbarui.");
    }

    public function destroy(Request $request, SocialAccount $socialAccount): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($socialAccount->workspace_id !== $workspace->id, 403);

        $label = "{$socialAccount->platform_name} ({$socialAccount->handle})";
        $socialAccount->delete();

        $this->activityLog->record($workspace, $request->user(), 'Putuskan Koneksi Akun', "Memutuskan {$label}.");

        return back()->with('status', "Koneksi {$label} telah diputuskan.");
    }
}
