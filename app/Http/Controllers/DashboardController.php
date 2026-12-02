<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessScheduledPostJob;
use App\Models\Post;
use App\Models\PublicationLog;
use App\Models\ScheduledPost;
use App\Models\SocialAccount;
use App\Models\WordPressSite;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $plan = $this->workspaceContext->currentPlan($workspace);
        $usage = $this->workspaceContext->currentUsage($workspace);
        $tzShort = $workspace->timezoneShort();

        $totalPosts = Post::forWorkspace($workspace->id)->where('is_template', false)->count();
        $draftCount = Post::forWorkspace($workspace->id)->where('is_template', false)->where('status', 'draft')->count();
        $pendingCount = ScheduledPost::forWorkspace($workspace->id)->whereIn('status', ['Pending', 'Scheduled Reminder'])->count();
        $publishedCount = ScheduledPost::forWorkspace($workspace->id)->whereIn('status', ['Published', 'Published Manually'])->count();
        $failedOrActionCount = ScheduledPost::forWorkspace($workspace->id)->whereIn('status', ['Failed', 'Needs Action'])->count();

        $todayStart = now($workspace->timezone)->startOfDay()->utc();
        $todayEnd = now($workspace->timezone)->endOfDay()->utc();
        $todayJobsCount = ScheduledPost::forWorkspace($workspace->id)
            ->whereBetween('scheduled_at', [$todayStart, $todayEnd])
            ->count();

        $socialCount = SocialAccount::forWorkspace($workspace->id)->where('status', 'connected')->count();
        $wpCount = WordPressSite::forWorkspace($workspace->id)->where('status', 'connected')->count();

        $storageUsedGb = number_format($usage->storage_used_mb / 1024, 1, ',', '.');
        $storageLimitGb = $plan ? rtrim(rtrim(number_format($plan->max_storage_mb / 1024, 1, ',', ''), '0'), ',') : '20';
        $storagePct = $plan && $plan->max_storage_mb > 0
            ? min(100, (int) round(($usage->storage_used_mb / $plan->max_storage_mb) * 100))
            : 0;

        $queue = ScheduledPost::forWorkspace($workspace->id)
            ->with(['post', 'publicationLogs' => fn ($q) => $q->latest()])
            ->orderByDesc('scheduled_at')
            ->limit(25)
            ->get()
            ->map(function (ScheduledPost $job) use ($workspace, $tzShort): array {
                $latestLog = $job->publicationLogs->first();

                return [
                    'db_id' => $job->id,
                    'id' => $job->job_code,
                    'idempotency_key' => $job->idempotency_key,
                    'title' => $job->post?->title ?? 'Konten Tanpa Judul',
                    'platform' => $job->platform,
                    'platform_label' => $job->platformLabel(),
                    'account' => $job->target_account_label,
                    'scheduled_at' => $job->scheduled_at->timezone($workspace->timezone)->format('d M Y, H:i').' '.$tzShort,
                    'status' => $job->status,
                    'retry_info' => $job->status === 'Published'
                        ? "Berhasil pada percobaan ke-{$job->attempts}"
                        : "{$job->attempts} / {$job->max_attempts} percobaan",
                    'log_detail' => $latestLog?->message ?? $job->last_error ?? 'Menunggu jadwal eksekusi.',
                    'retry_url' => route('queue.retry', $job),
                ];
            })
            ->values()
            ->all();

        $whatsappStatuses = ScheduledPost::forWorkspace($workspace->id)
            ->with('post')
            ->where('platform', 'whatsapp')
            ->orderByDesc('scheduled_at')
            ->limit(3)
            ->get()
            ->map(fn (ScheduledPost $wa): array => [
                'title' => $wa->post?->title ?? 'Status WhatsApp',
                'status' => $wa->status,
                'scheduled_at' => $wa->scheduled_at->timezone($workspace->timezone)->format('d M Y, H:i').' '.$tzShort,
                'pic' => $wa->pic_name ?: $request->user()->name,
            ])
            ->values()
            ->all();

        $accounts = SocialAccount::forWorkspace($workspace->id)
            ->orderByRaw("CASE WHEN status IN ('needs_reauth', 'expiring') THEN 0 ELSE 1 END")
            ->limit(3)
            ->get()
            ->map(fn (SocialAccount $acc): array => [
                'platform_name' => $acc->platform_name,
                'handle' => $acc->handle,
                'status_label' => $acc->statusLabel(),
            ])
            ->values()
            ->all();

        $upcomingToday = ScheduledPost::forWorkspace($workspace->id)
            ->with('post')
            ->whereIn('status', ['Pending', 'Processing', 'Scheduled Reminder'])
            ->orderBy('scheduled_at')
            ->limit(3)
            ->get()
            ->map(fn (ScheduledPost $job): array => [
                'title' => $job->post?->title ?? 'Konten Terjadwal',
                'time' => $job->scheduled_at->timezone($workspace->timezone)->format('H:i').' '.$tzShort,
            ])
            ->values()
            ->all();

        $currentMonthDays = ScheduledPost::forWorkspace($workspace->id)
            ->get()
            ->map(fn (ScheduledPost $job): int => (int) $job->scheduled_at->timezone($workspace->timezone)->format('j'))
            ->unique()
            ->values()
            ->all();

        return view('pages.dashboard', [
            'kpis' => [
                'total_posts' => $totalPosts,
                'draft_count' => $draftCount,
                'pending_count' => $pendingCount,
                'published_count' => $publishedCount,
                'today_jobs' => $todayJobsCount,
                'failed_or_action' => $failedOrActionCount,
                'accounts_connected' => $socialCount + $wpCount,
                'accounts_limit' => $plan?->max_social_accounts ?? 15,
                'social_count' => $socialCount,
                'wp_count' => $wpCount,
                'storage_used_gb' => $storageUsedGb,
                'storage_limit_gb' => $storageLimitGb,
                'storage_pct' => $storagePct,
                'plan_name' => $plan?->name ?? 'Pro',
            ],
            'queue' => $queue,
            'accounts' => $accounts,
            'whatsappStatuses' => $whatsappStatuses,
            'upcomingToday' => $upcomingToday,
            'scheduledDays' => $currentMonthDays,
            'tzShort' => $tzShort,
        ]);
    }

    public function retry(Request $request, ScheduledPost $scheduledPost): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($scheduledPost->workspace_id !== $workspace->id, 403);

        $scheduledPost->update([
            'status' => 'Pending',
            'last_error' => null,
        ]);

        PublicationLog::create([
            'workspace_id' => $workspace->id,
            'scheduled_post_id' => $scheduledPost->id,
            'attempt_number' => $scheduledPost->attempts + 1,
            'status' => 'Pending',
            'message' => 'Dijadwalkan ulang secara manual oleh '.$request->user()->name.'.',
        ]);

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Kirim Ulang Antrean',
            "Memasukkan kembali {$scheduledPost->job_code} ({$scheduledPost->platformLabel()}) ke antrean."
        );

        ProcessScheduledPostJob::dispatch($scheduledPost->id);

        return back()->with('status', "Kiriman {$scheduledPost->job_code} dimasukkan kembali ke antrean.");
    }
}
