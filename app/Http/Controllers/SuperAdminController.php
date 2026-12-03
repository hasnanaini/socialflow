<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlatformPreset;
use App\Models\PublicationLog;
use App\Models\ScheduledPost;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function index(Request $request): View
    {
        $workspaces = Workspace::query()
            ->with(['activeSubscription.plan'])
            ->withCount(['members', 'socialAccounts'])
            ->orderBy('id')
            ->get()
            ->map(fn (Workspace $ws): array => [
                'id' => $ws->id,
                'name' => $ws->name,
                'plan' => $ws->activeSubscription?->plan?->name ?? 'Pro',
                'timezone' => $ws->timezone,
                'members_count' => $ws->members_count,
                'accounts_count' => $ws->social_accounts_count,
                'is_active' => $ws->is_active,
            ])
            ->values()
            ->all();

        $plans = Plan::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Plan $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'monthly_price' => $p->formatMonthlyPrice(),
                'max_workspaces' => $p->max_workspaces,
                'max_social_accounts' => $p->max_social_accounts,
                'max_wordpress_sites' => $p->max_wordpress_sites,
                'max_members' => $p->max_members,
                'max_storage_mb' => $p->max_storage_mb,
                'max_ai_text_credits' => $p->max_ai_text_credits,
                'limits' => $p->limitsSummary(),
            ])
            ->values()
            ->all();

        $presets = PlatformPreset::query()
            ->orderBy('id')
            ->get()
            ->map(fn (PlatformPreset $pr): array => [
                'id' => $pr->id,
                'platform_label' => $pr->platform_label,
                'format' => $pr->format,
                'width' => $pr->width,
                'height' => $pr->height,
                'ratio' => $pr->ratio,
                'media_type' => $pr->media_type,
                'max_size' => $pr->max_size_mb.' MB',
                'safe_zone' => $pr->safe_zone,
                'active' => $pr->is_active,
            ])
            ->values()
            ->all();

        $pendingJobsCount = ScheduledPost::whereIn('status', ['Pending', 'Scheduled Reminder'])->count();
        $recentLogs = PublicationLog::with('scheduledPost')->latest()->limit(10)->get();

        $mrrRaw = Workspace::with('activeSubscription.plan')
            ->get()
            ->sum(fn (Workspace $ws): int => (int) ($ws->activeSubscription?->plan?->monthly_price ?? 0));

        return view('pages.super-admin', [
            'workspaces' => $workspaces,
            'workspacesTotal' => count($workspaces),
            'mrrFormatted' => 'Rp '.number_format($mrrRaw, 0, ',', '.'),
            'pendingJobsCount' => $pendingJobsCount,
            'plans' => $plans,
            'presets' => $presets,
            'recentLogs' => $recentLogs,
        ]);
    }

    public function updatePlan(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'max_workspaces' => ['sometimes', 'integer', 'min:1', 'max:200'],
            'max_social_accounts' => ['required', 'integer', 'min:1', 'max:500'],
            'max_wordpress_sites' => ['required', 'integer', 'min:0', 'max:200'],
            'max_members' => ['required', 'integer', 'min:1', 'max:500'],
            'max_storage_mb' => ['sometimes', 'integer', 'min:100', 'max:1048576'],
            'max_ai_text_credits' => ['required', 'integer', 'min:0', 'max:50000'],
        ]);

        $plan->update($validated);

        return redirect()->route('super-admin')->with('status', "Batas kuota paket {$plan->name} berhasil diperbarui.");
    }

    public function storePreset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'string', 'max:30'],
            'format' => ['required', 'string', 'max:60'],
            'width' => ['required', 'integer', 'min:100', 'max:4096'],
            'height' => ['required', 'integer', 'min:100', 'max:4096'],
            'ratio' => ['required', 'string', 'max:20'],
            'media_type' => ['required', 'string', 'max:40'],
            'max_size_mb' => ['required', 'integer', 'min:1', 'max:1024'],
            'safe_zone' => ['nullable', 'string', 'max:180'],
        ]);

        PlatformPreset::create([
            'code' => Str::slug($validated['platform'].'-'.$validated['format']).'-'.Str::lower(Str::random(3)),
            'platform' => $validated['platform'],
            'platform_label' => ucfirst($validated['platform']),
            'format' => $validated['format'],
            'width' => $validated['width'],
            'height' => $validated['height'],
            'ratio' => $validated['ratio'],
            'media_type' => $validated['media_type'],
            'max_size_mb' => $validated['max_size_mb'],
            'file_formats' => str_contains(strtolower($validated['media_type']), 'video') ? 'MP4, MOV' : 'JPG, PNG, WebP',
            'safe_zone' => $validated['safe_zone'] ?: 'Margin aman standar platform',
            'is_active' => true,
        ]);

        return redirect()->route('super-admin')->with('status', 'Preset ukuran platform baru berhasil ditambahkan.');
    }
}
