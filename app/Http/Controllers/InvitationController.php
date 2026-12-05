<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(
        protected ActivityLogService $activityLog
    ) {}

    public function show(Request $request, string $token): View
    {
        $invitation = WorkspaceInvitation::query()
            ->with(['workspace', 'inviter'])
            ->where('token', $token)
            ->first();

        $state = 'valid';
        if (! $invitation || ! $invitation->workspace) {
            $state = 'not_found';
        } elseif ($invitation->status !== 'Menunggu Konfirmasi') {
            $state = 'already_used';
        } elseif ($invitation->expires_at && $invitation->expires_at->isPast()) {
            $state = 'expired';
        }

        $existingUser = ($invitation && $state === 'valid')
            ? User::query()->where('email', $invitation->email)->first()
            : null;

        return view('pages.invitation-accept', [
            'invitation' => $invitation,
            'state' => $state,
            'existingUser' => $existingUser,
            'authUser' => $request->user(),
            'token' => $token,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = WorkspaceInvitation::query()
            ->with('workspace')
            ->where('token', $token)
            ->first();

        if (
            ! $invitation
            || ! $invitation->workspace
            || $invitation->status !== 'Menunggu Konfirmasi'
            || ($invitation->expires_at && $invitation->expires_at->isPast())
        ) {
            return redirect()
                ->route('invitations.show', $token)
                ->with('error', 'Undangan ini tidak valid, sudah digunakan, atau telah kedaluwarsa.');
        }

        $workspace = $invitation->workspace;
        $assignedRole = in_array($invitation->role, ['Admin', 'Editor', 'Publisher', 'Viewer'], true)
            ? $invitation->role
            : 'Viewer';

        if (Auth::check()) {
            $user = $request->user();
            if (strcasecmp($user->email, $invitation->email) !== 0) {
                return back()->with(
                    'error',
                    "Anda sedang masuk sebagai {$user->email}. Keluar sesi terlebih dahulu lalu buka tautan ini dengan email undangan ({$invitation->email})."
                );
            }
        } else {
            $existingUser = User::query()->where('email', $invitation->email)->first();

            if ($existingUser) {
                $validated = $request->validate([
                    'password' => ['required', 'string'],
                ], [
                    'password.required' => 'Masukkan kata sandi akun Anda untuk bergabung.',
                ]);

                if (! Hash::check($validated['password'], $existingUser->password)) {
                    return back()->withErrors([
                        'password' => 'Kata sandi tidak sesuai.',
                    ]);
                }

                Auth::login($existingUser);
                $request->session()->regenerate();
                $user = $existingUser;
            } else {
                $validated = $request->validate([
                    'name' => ['required', 'string', 'max:100'],
                    'password' => ['required', 'string', 'min:8', 'confirmed'],
                ], [
                    'name.required' => 'Nama lengkap wajib diisi.',
                    'password.required' => 'Kata sandi wajib diisi.',
                    'password.min' => 'Kata sandi minimal 8 karakter.',
                    'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
                ]);

                $user = User::create([
                    'name' => trim($validated['name']),
                    'email' => $invitation->email,
                    'password' => $validated['password'],
                    'role' => $assignedRole,
                    'workspace_name' => $workspace->name,
                    'timezone' => $workspace->timezone,
                ]);

                Auth::login($user);
                $request->session()->regenerate();
            }
        }

        WorkspaceMember::updateOrCreate(
            [
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
            ],
            [
                'role' => $assignedRole,
                'status' => 'Aktif',
                'last_active_at' => now(),
            ]
        );

        $invitation->update(['status' => 'Diterima']);
        session(['active_workspace_id' => $workspace->id]);

        $this->activityLog->record(
            $workspace,
            $user,
            'Bergabung via Undangan',
            "{$user->name} ({$user->email}) menerima undangan dan bergabung sebagai {$assignedRole}."
        );

        return redirect()
            ->route('dashboard')
            ->with('status', "Selamat datang! Anda bergabung ke workspace \"{$workspace->name}\" sebagai {$assignedRole}.");
    }
}
