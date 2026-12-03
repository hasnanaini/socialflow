<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\SocialAccount;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
        $metaConfig = PlatformSetting::metaConfig();

        $accounts = SocialAccount::forWorkspace($workspace->id)
            ->orderBy('id')
            ->get()
            ->map(function (SocialAccount $acc) use ($workspace, $metaConfig): array {
                $isMetaPlatform = in_array($acc->platform, ['instagram', 'facebook'], true);
                $isRealOAuth = ! empty($acc->external_account_id)
                    && ! empty($acc->access_token)
                    && ! str_starts_with((string) $acc->access_token, 'oauth_connected_')
                    && ! str_starts_with((string) $acc->access_token, 'demo_encrypted_');

                return [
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
                    'is_real_oauth' => $isRealOAuth,
                    'oauth_reconnect_url' => ($isMetaPlatform && $metaConfig['configured'])
                        ? route('oauth.meta.redirect', $acc->platform)
                        : null,
                    'refresh_url' => route('social-accounts.refresh', $acc),
                    'destroy_url' => route('social-accounts.destroy', $acc),
                ];
            })
            ->values()
            ->all();

        $connectors = [
            [
                'platform' => 'instagram',
                'name' => 'Instagram',
                'auth_method' => 'Meta Graph OAuth 2.0',
                'api_active' => true,
                'oauth_mode' => 'meta',
                'oauth_configured' => $metaConfig['configured'],
                'oauth_url' => route('oauth.meta.redirect', 'instagram'),
                'note' => 'Mendukung Feed Image, Reels Video, & Story untuk akun Instagram Professional (Business/Creator) yang tertaut Facebook Page.',
            ],
            [
                'platform' => 'facebook',
                'name' => 'Facebook',
                'auth_method' => 'Meta Pages OAuth 2.0',
                'api_active' => true,
                'oauth_mode' => 'meta',
                'oauth_configured' => $metaConfig['configured'],
                'oauth_url' => route('oauth.meta.redirect', 'facebook'),
                'note' => 'Mendukung publikasi Facebook Page (Feed Teks & Foto) melalui otorisasi resmi Meta.',
            ],
            [
                'platform' => 'tiktok',
                'name' => 'TikTok',
                'auth_method' => 'TikTok Content Posting API',
                'api_active' => true,
                'oauth_mode' => 'manual',
                'oauth_configured' => false,
                'oauth_url' => null,
                'note' => 'Mendukung video vertikal 9:16 hingga 500 MB dengan status audit API.',
            ],
            [
                'platform' => 'youtube',
                'name' => 'YouTube',
                'auth_method' => 'Google OAuth 2.0 + Data API v3',
                'api_active' => true,
                'oauth_mode' => 'manual',
                'oauth_configured' => false,
                'oauth_url' => null,
                'note' => 'Mendukung upload Video, Shorts, & Custom Thumbnail.',
            ],
            [
                'platform' => 'linkedin',
                'name' => 'LinkedIn',
                'auth_method' => 'LinkedIn OAuth 2.0',
                'api_active' => true,
                'oauth_mode' => 'manual',
                'oauth_configured' => false,
                'oauth_url' => null,
                'note' => 'Mendukung Company Page & profil profesional.',
            ],
            [
                'platform' => 'threads',
                'name' => 'Threads',
                'auth_method' => 'Meta Threads OAuth 2.0',
                'api_active' => true,
                'oauth_mode' => 'manual',
                'oauth_configured' => false,
                'oauth_url' => null,
                'note' => 'Mendukung posting teks, gambar, carousel, & video pendek terhubung akun Instagram.',
            ],
        ];

        return view('pages.social-accounts', [
            'accounts' => $accounts,
            'connectors' => $connectors,
            'metaConfigured' => $metaConfig['configured'],
            'accountsCount' => count($accounts),
            'accountsLimit' => $plan?->max_social_accounts ?? 15,
            'planName' => $plan?->name ?? 'Pro',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $plan = $this->workspaceContext->currentPlan($workspace);
        $currentCount = SocialAccount::forWorkspace($workspace->id)->count();

        if ($plan && $currentCount >= $plan->max_social_accounts) {
            return back()->with(
                'error',
                "Kuota akun media sosial paket {$plan->name} ({$plan->max_social_accounts} akun) sudah penuh. Upgrade paket untuk menambah akun."
            );
        }

        $validated = $request->validate([
            'platform' => ['required', 'in:instagram,facebook,tiktok,youtube,linkedin,threads'],
            'handle' => ['required', 'string', 'max:120'],
            'account_type' => ['nullable', 'string', 'max:80'],
        ], [
            'platform.required' => 'Platform media sosial wajib dipilih.',
            'platform.in' => 'Platform media sosial tidak didukung.',
            'handle.required' => 'Nama akun / handle wajib diisi.',
        ]);

        $platformMeta = [
            'instagram' => ['platform_name' => 'Instagram Business', 'account_type' => 'Business Creator'],
            'facebook' => ['platform_name' => 'Facebook Page', 'account_type' => 'Facebook Page'],
            'tiktok' => ['platform_name' => 'TikTok Business', 'account_type' => 'Business Account'],
            'youtube' => ['platform_name' => 'YouTube Channel', 'account_type' => 'Brand Channel'],
            'linkedin' => ['platform_name' => 'LinkedIn Page', 'account_type' => 'Company Page'],
            'threads' => ['platform_name' => 'Threads', 'account_type' => 'Threads by Instagram'],
        ];

        $meta = $platformMeta[$validated['platform']];
        $handle = trim($validated['handle']);

        $exists = SocialAccount::forWorkspace($workspace->id)
            ->where('platform', $validated['platform'])
            ->where('handle', $handle)
            ->exists();

        if ($exists) {
            return back()->with('error', "Akun {$handle} pada {$meta['platform_name']} sudah terhubung di workspace ini.");
        }

        SocialAccount::create([
            'workspace_id' => $workspace->id,
            'platform' => $validated['platform'],
            'platform_name' => $meta['platform_name'],
            'handle' => $handle,
            'account_type' => trim((string) ($validated['account_type'] ?? '')) ?: $meta['account_type'],
            'access_token' => 'oauth_connected_'.$validated['platform'].'_'.Str::random(12),
            'token_expires_at' => now()->addDays(60),
            'status' => 'connected',
            'api_ready' => true,
            'last_synced_at' => now(),
        ]);

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Hubungkan Akun Sosial',
            "Menghubungkan akun {$meta['platform_name']} ({$handle})."
        );

        return redirect()->route('social-accounts')->with('status', "Akun {$meta['platform_name']} ({$handle}) berhasil dihubungkan.");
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
