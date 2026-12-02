<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostPlatform;
use App\Models\PublicationLog;
use App\Models\ScheduledPost;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WhatsAppStatusController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        $statuses = ScheduledPost::forWorkspace($workspace->id)
            ->with(['post', 'postPlatform'])
            ->where('platform', 'whatsapp')
            ->orderByDesc('scheduled_at')
            ->get()
            ->map(fn (ScheduledPost $sp): array => [
                'db_id' => $sp->id,
                'id' => $sp->job_code,
                'title' => $sp->post?->title ?? 'Status WhatsApp',
                'caption' => $sp->postPlatform?->caption ?? $sp->post?->master_caption ?? '',
                'media_type' => 'Gambar / Video (1080 × 1920 • 9:16)',
                'scheduled_at' => $sp->scheduled_at->timezone($workspace->timezone)->format('d M Y, H:i').' '.$workspace->timezoneShort(),
                'status' => $sp->status,
                'pic' => $sp->pic_name ?: $request->user()->name,
                'note' => $sp->note ?: 'Pengingat Status WhatsApp terjadwal.',
                'mark_url' => route('whatsapp-status.mark-published', $sp),
            ])
            ->values()
            ->all();

        return view('pages.whatsapp-status', [
            'statuses' => $statuses,
            'defaultDate' => now($workspace->timezone)->format('Y-m-d'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'caption' => ['required', 'string', 'max:2000'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ]);

        $scheduledAt = Carbon::createFromFormat(
            'Y-m-d H:i',
            $validated['date'].' '.$validated['time'],
            $workspace->timezone
        )->utc();

        $post = Post::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'content_type' => 'whatsapp',
            'title' => $validated['title'],
            'master_caption' => $validated['caption'],
            'status' => 'scheduled',
        ]);

        $pp = PostPlatform::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'platform' => 'whatsapp',
            'caption' => $validated['caption'],
        ]);

        $sp = ScheduledPost::create([
            'workspace_id' => $workspace->id,
            'post_id' => $post->id,
            'post_platform_id' => $pp->id,
            'job_code' => 'WA-'.strtoupper(Str::random(4)),
            'idempotency_key' => 'sf_idem_wa_'.$workspace->id.'_'.$post->id.'_'.Str::lower(Str::random(6)),
            'platform' => 'whatsapp',
            'target_account_label' => 'WhatsApp Status (9:16)',
            'scheduled_at' => $scheduledAt,
            'timezone' => $workspace->timezone,
            'status' => 'Scheduled Reminder',
            'pic_name' => $request->user()->name,
            'note' => 'Pengingat dikirim sesuai jadwal sebelum unggah manual.',
        ]);

        $this->activityLog->record($workspace, $request->user(), 'Jadwalkan Pengingat WA Status', "Menambahkan {$sp->job_code}: {$validated['title']}.");

        return redirect()->route('whatsapp-status')->with('status', 'Pengingat WhatsApp Status berhasil dijadwalkan.');
    }

    public function markPublished(Request $request, ScheduledPost $scheduledPost): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($scheduledPost->workspace_id !== $workspace->id || $scheduledPost->platform !== 'whatsapp', 403);

        $scheduledPost->update([
            'status' => 'Published Manually',
            'published_at' => now(),
            'note' => 'Ditandai sudah diposting secara manual oleh '.$request->user()->name.' pada '.now($workspace->timezone)->format('H:i').' '.$workspace->timezoneShort().'.',
        ]);

        PublicationLog::create([
            'workspace_id' => $workspace->id,
            'scheduled_post_id' => $scheduledPost->id,
            'attempt_number' => max(1, $scheduledPost->attempts),
            'status' => 'Published Manually',
            'http_status' => 200,
            'message' => 'Ditandai sudah diposting secara manual oleh '.$request->user()->name.'.',
        ]);

        $this->activityLog->record($workspace, $request->user(), 'Konfirmasi WA Status Terbit', "Menandai {$scheduledPost->job_code} sudah diposting manual.");

        return redirect()->route('whatsapp-status')->with('status', 'Status ditandai telah diposting ke WhatsApp.');
    }
}
