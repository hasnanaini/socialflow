<?php

namespace App\Http\Controllers;

use App\Models\WordPressSite;
use App\Services\ActivityLogService;
use App\Services\Publishing\WordPressPublisher;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WordPressSiteController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog,
        protected WordPressPublisher $wpPublisher
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $plan = $this->workspaceContext->currentPlan($workspace);

        $sites = WordPressSite::forWorkspace($workspace->id)
            ->orderBy('id')
            ->get()
            ->map(fn (WordPressSite $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'url' => $s->url,
                'host' => $s->host(),
                'auth_method' => $s->auth_method,
                'username' => $s->username,
                'wp_version' => $s->wp_version ?: '6.x',
                'status' => $s->status,
                'status_label' => $s->statusLabel(),
                'published_count' => $s->published_count,
                'last_checked' => $s->last_checked_at
                    ? $s->last_checked_at->timezone($workspace->timezone)->format('d M Y, H:i').' '.$workspace->timezoneShort()
                    : 'Belum dicek',
                'categories' => $s->categories ?? ['Umum'],
                'tags' => $s->tags ?? [],
                'test_url' => route('wordpress-sites.test', $s),
                'destroy_url' => route('wordpress-sites.destroy', $s),
            ])
            ->values()
            ->all();

        return view('pages.wordpress-sites', [
            'sites' => $sites,
            'sitesCount' => count($sites),
            'sitesLimit' => $plan?->max_wordpress_sites ?? 5,
            'planName' => $plan?->name ?? 'Pro',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $plan = $this->workspaceContext->currentPlan($workspace);
        $currentCount = WordPressSite::forWorkspace($workspace->id)->count();

        if ($plan && $currentCount >= $plan->max_wordpress_sites) {
            return back()->with('error', "Kuota website WordPress paket {$plan->name} ({$plan->max_wordpress_sites} situs) sudah penuh.");
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'url' => ['required', 'url:https', 'max:255'],
            'username' => ['required', 'string', 'max:100'],
            'app_password' => ['required', 'string', 'min:6', 'max:200'],
        ], [
            'url.required' => 'Alamat website WordPress wajib diisi.',
            'url.url' => 'URL website WordPress wajib menggunakan HTTPS yang valid.',
            'username.required' => 'Username WordPress wajib diisi.',
            'app_password.required' => 'Application Password wajib diisi.',
        ]);

        $cleanUrl = rtrim($validated['url'], '/');
        $host = parse_url($cleanUrl, PHP_URL_HOST) ?: $cleanUrl;

        $site = WordPressSite::create([
            'workspace_id' => $workspace->id,
            'name' => $validated['name'] ?: $host,
            'url' => $cleanUrl,
            'username' => $validated['username'],
            'app_password' => $validated['app_password'],
            'auth_method' => 'Application Password (HTTPS)',
            'wp_version' => '6.7',
            'status' => 'connected',
            'categories' => ['Umum'],
            'tags' => [],
            'last_checked_at' => now(),
        ]);

        $this->activityLog->record($workspace, $request->user(), 'Tambah Website WordPress', "Menambahkan {$cleanUrl} ke workspace.");

        return redirect()->route('wordpress-sites')->with('status', "Website {$site->name} berhasil disimpan dengan Application Password terenkripsi.");
    }

    public function test(Request $request, WordPressSite $wordpressSite): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($wordpressSite->workspace_id !== $workspace->id, 403);

        $result = $this->wpPublisher->testConnection($wordpressSite);

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Uji Koneksi WordPress',
            "{$wordpressSite->url}: {$result['message']}"
        );

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function destroy(Request $request, WordPressSite $wordpressSite): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($wordpressSite->workspace_id !== $workspace->id, 403);

        $name = $wordpressSite->name;
        $wordpressSite->delete();

        $this->activityLog->record($workspace, $request->user(), 'Putuskan Website WordPress', "Memutuskan koneksi {$name}.");

        return redirect()->route('wordpress-sites')->with('status', "Koneksi {$name} telah diputuskan.");
    }
}
