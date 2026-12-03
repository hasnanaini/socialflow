<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\SocialAccount;
use App\Models\WorkspaceMember;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class MetaOAuthController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog
    ) {}

    public function redirect(Request $request, string $platform): RedirectResponse
    {
        if (! in_array($platform, ['instagram', 'facebook'], true)) {
            abort(404);
        }

        $meta = PlatformSetting::metaConfig();
        if (! $meta['configured']) {
            return redirect()
                ->route('social-accounts')
                ->with('error', 'Meta App ID dan App Secret belum dikonfigurasi oleh Admin platform.');
        }

        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $state = Str::random(40);

        $request->session()->put('meta_oauth_state', [
            'state' => $state,
            'platform' => $platform,
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'created_at' => now()->timestamp,
        ]);

        $scope = $platform === 'instagram'
            ? 'instagram_basic,instagram_content_publish,pages_show_list,pages_read_engagement'
            : 'pages_show_list,pages_read_engagement,pages_manage_posts';

        $authUrl = sprintf(
            'https://www.facebook.com/%s/dialog/oauth?%s',
            $meta['graph_version'],
            http_build_query([
                'client_id' => $meta['app_id'],
                'redirect_uri' => route('oauth.meta.callback'),
                'state' => $state,
                'response_type' => 'code',
                'scope' => $scope,
            ])
        );

        return redirect()->away($authUrl);
    }

    public function callback(Request $request): RedirectResponse
    {
        $sessionState = $request->session()->pull('meta_oauth_state');

        if ($request->filled('error')) {
            $reason = (string) ($request->query('error_description') ?: $request->query('error_reason') ?: 'Koneksi Meta dibatalkan oleh pengguna.');

            return redirect()
                ->route('social-accounts')
                ->with('error', $reason);
        }

        $incomingState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if (
            ! is_array($sessionState)
            || empty($sessionState['state'])
            || $incomingState === ''
            || ! hash_equals((string) $sessionState['state'], $incomingState)
            || (int) ($sessionState['user_id'] ?? 0) !== (int) $request->user()->id
            || $code === ''
        ) {
            return redirect()
                ->route('social-accounts')
                ->with('error', 'Sesi OAuth Meta tidak valid atau kedaluwarsa. Silakan ulangi proses hubungkan akun.');
        }

        $meta = PlatformSetting::metaConfig();
        if (! $meta['configured']) {
            return redirect()
                ->route('social-accounts')
                ->with('error', 'Meta App ID dan App Secret belum dikonfigurasi di server.');
        }

        $user = $request->user();
        $targetWorkspaceId = (int) ($sessionState['workspace_id'] ?? 0);
        $memberWorkspace = $targetWorkspaceId > 0
            ? WorkspaceMember::query()
                ->where('user_id', $user->id)
                ->where('workspace_id', $targetWorkspaceId)
                ->with('workspace')
                ->first()
                ?->workspace
            : null;
        $workspace = $memberWorkspace ?? $this->workspaceContext->resolveForUser($user);

        $version = $meta['graph_version'];
        $platform = in_array($sessionState['platform'] ?? '', ['instagram', 'facebook'], true)
            ? (string) $sessionState['platform']
            : 'instagram';

        try {
            // Step A: Exchange authorization code for short-lived user access token
            $tokenResponse = Http::timeout(15)
                ->acceptJson()
                ->get("https://graph.facebook.com/{$version}/oauth/access_token", [
                    'client_id' => $meta['app_id'],
                    'redirect_uri' => route('oauth.meta.callback'),
                    'client_secret' => $meta['app_secret'],
                    'code' => $code,
                ]);

            if (! $tokenResponse->successful() || empty($tokenResponse->json('access_token'))) {
                $errMsg = (string) ($tokenResponse->json('error.message') ?? 'Gagal menukar kode OAuth dengan token akses Meta.');

                return redirect()->route('social-accounts')->with('error', $errMsg);
            }

            $shortToken = (string) $tokenResponse->json('access_token');
            $longToken = $shortToken;
            $expiresIn = 5184000; // 60 days default

            // Step B: Exchange short-lived token for 60-day long-lived token
            $longResponse = Http::timeout(15)
                ->acceptJson()
                ->get("https://graph.facebook.com/{$version}/oauth/access_token", [
                    'grant_type' => 'fb_exchange_token',
                    'client_id' => $meta['app_id'],
                    'client_secret' => $meta['app_secret'],
                    'fb_exchange_token' => $shortToken,
                ]);

            if ($longResponse->successful() && ! empty($longResponse->json('access_token'))) {
                $longToken = (string) $longResponse->json('access_token');
                if ($longResponse->json('expires_in')) {
                    $expiresIn = (int) $longResponse->json('expires_in');
                }
            }

            // Step C: Fetch Facebook Pages & linked Instagram Business/Creator accounts
            $pagesResponse = Http::timeout(15)
                ->acceptJson()
                ->get("https://graph.facebook.com/{$version}/me/accounts", [
                    'fields' => 'id,name,access_token,instagram_business_account{id,username,name}',
                    'access_token' => $longToken,
                ]);

            if (! $pagesResponse->successful()) {
                $errMsg = (string) ($pagesResponse->json('error.message') ?? 'Gagal membaca daftar Halaman Facebook / akun Instagram Anda.');

                return redirect()->route('social-accounts')->with('error', $errMsg);
            }

            $pages = $pagesResponse->json('data', []);
            if (! is_array($pages)) {
                $pages = [];
            }

            $plan = $this->workspaceContext->currentPlan($workspace);
            $currentCount = SocialAccount::forWorkspace($workspace->id)->count();
            $connectedHandles = [];
            $skippedQuota = 0;

            if ($platform === 'instagram') {
                $igPages = array_values(array_filter(
                    $pages,
                    fn (array $page): bool => ! empty($page['instagram_business_account']['id'])
                ));

                if (count($igPages) === 0) {
                    return redirect()
                        ->route('social-accounts')
                        ->with('error', 'Tidak ditemukan akun Instagram Professional (Business/Creator) yang terhubung ke Halaman Facebook Anda. Pastikan akun IG sudah diubah ke Business/Creator dan ditautkan ke Facebook Page.');
                }

                foreach ($igPages as $page) {
                    $ig = $page['instagram_business_account'];
                    $igId = (string) $ig['id'];
                    $username = (string) ($ig['username'] ?? $ig['name'] ?? $igId);
                    $handle = '@'.ltrim($username, '@');
                    $pageName = (string) ($page['name'] ?? 'Facebook Page');
                    $pageToken = (string) ($page['access_token'] ?? '');

                    $existing = SocialAccount::forWorkspace($workspace->id)
                        ->where('platform', 'instagram')
                        ->where(function ($query) use ($igId, $handle): void {
                            $query->where('external_account_id', $igId)
                                ->orWhere('handle', $handle);
                        })
                        ->first();

                    if (! $existing && $plan && $currentCount >= $plan->max_social_accounts) {
                        $skippedQuota++;

                        continue;
                    }

                    $attributes = [
                        'platform' => 'instagram',
                        'platform_name' => 'Instagram Business',
                        'handle' => $handle,
                        'account_type' => "Instagram Business ({$pageName})",
                        'external_account_id' => $igId,
                        'access_token' => $longToken,
                        'refresh_token' => $pageToken !== '' ? $pageToken : null,
                        'token_expires_at' => now()->addSeconds($expiresIn),
                        'status' => 'connected',
                        'api_ready' => true,
                        'last_synced_at' => now(),
                    ];

                    if ($existing) {
                        $existing->update($attributes);
                    } else {
                        SocialAccount::create(['workspace_id' => $workspace->id] + $attributes);
                        $currentCount++;
                    }

                    $connectedHandles[] = $handle;
                }
            } else {
                $validPages = array_values(array_filter(
                    $pages,
                    fn (array $page): bool => ! empty($page['id']) && ! empty($page['access_token'])
                ));

                if (count($validPages) === 0) {
                    return redirect()
                        ->route('social-accounts')
                        ->with('error', 'Tidak ditemukan Halaman Facebook yang dapat dikelola pada akun Meta ini.');
                }

                foreach ($validPages as $page) {
                    $pageId = (string) $page['id'];
                    $pageName = (string) ($page['name'] ?? 'Facebook Page');
                    $pageToken = (string) $page['access_token'];

                    $existing = SocialAccount::forWorkspace($workspace->id)
                        ->where('platform', 'facebook')
                        ->where(function ($query) use ($pageId, $pageName): void {
                            $query->where('external_account_id', $pageId)
                                ->orWhere('handle', $pageName);
                        })
                        ->first();

                    if (! $existing && $plan && $currentCount >= $plan->max_social_accounts) {
                        $skippedQuota++;

                        continue;
                    }

                    $attributes = [
                        'platform' => 'facebook',
                        'platform_name' => 'Facebook Page',
                        'handle' => $pageName,
                        'account_type' => 'Facebook Page',
                        'external_account_id' => $pageId,
                        'access_token' => $pageToken,
                        'refresh_token' => $longToken,
                        'token_expires_at' => null,
                        'status' => 'connected',
                        'api_ready' => true,
                        'last_synced_at' => now(),
                    ];

                    if ($existing) {
                        $existing->update($attributes);
                    } else {
                        SocialAccount::create(['workspace_id' => $workspace->id] + $attributes);
                        $currentCount++;
                    }

                    $connectedHandles[] = $pageName;
                }
            }

            if (count($connectedHandles) === 0 && $skippedQuota > 0) {
                return redirect()
                    ->route('social-accounts')
                    ->with('error', "Kuota akun media sosial paket {$plan->name} ({$plan->max_social_accounts} akun) sudah penuh. Upgrade paket untuk menghubungkan akun baru.");
            }

            $joined = implode(', ', $connectedHandles);
            $label = $platform === 'instagram' ? 'Instagram Business' : 'Facebook Page';

            $this->activityLog->record(
                $workspace,
                $user,
                "Hubungkan OAuth {$label}",
                "Menghubungkan akun resmi {$label}: {$joined}."
            );

            $statusMsg = "Berhasil menghubungkan {$label} melalui OAuth resmi Meta: {$joined}.";
            if ($skippedQuota > 0) {
                $statusMsg .= " ({$skippedQuota} akun lainnya dilewati karena kuota paket sudah penuh.)";
            }

            return redirect()->route('social-accounts')->with('status', $statusMsg);
        } catch (Throwable $e) {
            return redirect()
                ->route('social-accounts')
                ->with('error', 'Terjadi kendala saat berkomunikasi dengan Meta API: '.$e->getMessage());
        }
    }
}
