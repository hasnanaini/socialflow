<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $user = $request->user();

        $activityLogs = ActivityLog::forWorkspace($workspace->id)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'action' => $log->action,
                'actor' => $log->actor_name,
                'detail' => $log->detail,
                'time' => $log->created_at->timezone($workspace->timezone)->format('d M Y, H:i').' '.$workspace->timezoneShort(),
            ])
            ->values()
            ->all();

        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($s): array => [
                'id' => $s->id,
                'device' => $s->user_agent ? substr($s->user_agent, 0, 55) : 'Browser Web',
                'ip' => $s->ip_address ?: '127.0.0.1',
                'current' => $s->id === $request->session()->getId(),
                'last' => date('d M Y H:i', (int) $s->last_activity),
            ])
            ->all();

        if (empty($sessions)) {
            $sessions = [[
                'id' => 'current',
                'device' => substr((string) $request->userAgent(), 0, 55) ?: 'Browser Aktif',
                'ip' => $request->ip() ?: '127.0.0.1',
                'current' => true,
                'last' => 'Aktif sekarang',
            ]];
        }

        return view('pages.settings', [
            'workspace' => $workspace,
            'user' => $user,
            'activityLogs' => $activityLogs,
            'sessions' => $sessions,
        ]);
    }

    public function updateWorkspace(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
        ]);

        $workspace->update($validated);

        if ($workspace->owner_id === $request->user()->id) {
            $request->user()->update([
                'workspace_name' => $validated['name'],
                'timezone' => $validated['timezone'],
            ]);
        }

        $this->activityLog->record($workspace, $request->user(), 'Ubah Pengaturan Workspace', "Nama: {$validated['name']} ({$validated['timezone']}).");

        return redirect()->route('settings')->with('status', 'Pengaturan workspace berhasil disimpan.');
    }

    public function updateAi(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        $validated = $request->validate([
            'ai_assist_enabled' => ['nullable', 'boolean'],
            'brand_voice_tone' => ['required', 'string', 'max:80'],
            'brand_description' => ['nullable', 'string', 'max:1000'],
            'brand_avoid_words' => ['nullable', 'string', 'max:500'],
        ]);

        $workspace->update([
            'ai_assist_enabled' => $request->boolean('ai_assist_enabled'),
            'brand_voice_tone' => $validated['brand_voice_tone'],
            'brand_description' => $validated['brand_description'] ?? null,
            'brand_avoid_words' => $validated['brand_avoid_words'] ?? null,
        ]);

        $this->activityLog->record($workspace, $request->user(), 'Ubah Preferensi AI', 'Memperbarui preferensi Brand Voice & asisten AI.');

        return redirect()->route('settings')->with('status', 'Preferensi Asisten AI & Brand Voice berhasil disimpan.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        $this->activityLog->record($workspace, $user, 'Perbarui Profil Akun', "Memperbarui profil {$user->name} ({$user->email}).");

        return redirect()->route('settings')->with('status', 'Profil akun berhasil diperbarui.');
    }
}
