<?php

namespace App\Http\Controllers;

use App\Models\ScheduledPost;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $tz = $workspace->timezone;
        $nowLocal = now($tz);

        $events = ScheduledPost::forWorkspace($workspace->id)
            ->with('post')
            ->orderBy('scheduled_at')
            ->get()
            ->map(function (ScheduledPost $sp) use ($tz, $nowLocal): array {
                $localTime = $sp->scheduled_at->timezone($tz);

                return [
                    'id' => $sp->id,
                    'job_code' => $sp->job_code,
                    'day' => (int) $localTime->format('j'),
                    'date_str' => $localTime->format('Y-m-d'),
                    'next_month' => $localTime->format('Y-m') !== $nowLocal->format('Y-m'),
                    'month_label' => $localTime->translatedFormat('M'),
                    'time' => $localTime->format('H:i'),
                    'platform' => $sp->platform,
                    'account' => $sp->target_account_label,
                    'title' => $sp->post?->title ?? 'Konten Terjadwal',
                    'status' => $sp->status,
                    'update_url' => route('calendar.events.update', $sp),
                ];
            })
            ->values()
            ->all();

        return view('pages.calendar', [
            'events' => $events,
            'currentMonthLabel' => $nowLocal->translatedFormat('F Y'),
            'currentMonthPrefix' => $nowLocal->format('Y-m'),
            'daysInMonth' => $nowLocal->daysInMonth,
            'todayDay' => (int) $nowLocal->format('j'),
            'timezoneLabel' => $workspace->timezone.' ('.$workspace->timezoneShort().')',
            'tzShort' => $workspace->timezoneShort(),
        ]);
    }

    public function update(Request $request, ScheduledPost $scheduledPost): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($scheduledPost->workspace_id !== $workspace->id, 403);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ]);

        $newScheduledAt = Carbon::createFromFormat(
            'Y-m-d H:i',
            $validated['date'].' '.$validated['time'],
            $workspace->timezone
        )->utc();

        $scheduledPost->update([
            'scheduled_at' => $newScheduledAt,
        ]);

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Ubah Jadwal Kalender',
            "Mengubah jadwal {$scheduledPost->job_code} menjadi {$validated['date']} {$validated['time']} {$workspace->timezoneShort()}."
        );

        return redirect()->route('calendar')->with('status', "Jadwal {$scheduledPost->job_code} berhasil diperbarui.");
    }
}
