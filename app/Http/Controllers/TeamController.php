<?php

namespace App\Http\Controllers;

use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use App\Services\WorkspaceRoleService;
use App\Support\SocialFlowPrototypeData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog,
        protected WorkspaceRoleService $roleService
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $plan = $this->workspaceContext->currentPlan($workspace);

        $members = WorkspaceMember::forWorkspace($workspace->id)
            ->with('user')
            ->orderBy('id')
            ->get()
            ->map(fn (WorkspaceMember $m): array => [
                'id' => $m->id,
                'name' => $m->user?->name ?? 'Anggota',
                'email' => $m->user?->email ?? '-',
                'role' => $m->role,
                'status' => $m->status,
                'last_active' => $m->last_active_at ? $m->last_active_at->diffForHumans() : 'Baru bergabung',
                'initials' => $m->user?->initials() ?? 'SF',
                'update_url' => route('team.members.update', $m),
                'destroy_url' => route('team.members.destroy', $m),
            ])
            ->values()
            ->all();

        $invitations = WorkspaceInvitation::forWorkspace($workspace->id)
            ->latest()
            ->get()
            ->map(fn (WorkspaceInvitation $inv): array => [
                'id' => $inv->id,
                'email' => $inv->email,
                'role' => $inv->role,
                'status' => $inv->status,
                'expires_at' => $inv->expires_at->timezone($workspace->timezone)->format('d M Y'),
                'accept_url' => route('invitations.show', $inv->token),
                'destroy_url' => route('team.invitations.destroy', $inv),
            ])
            ->values()
            ->all();

        $isSuperAdmin = $request->user()->isSuperAdmin();

        $roleMatrix = collect(SocialFlowPrototypeData::roleMatrix())
            ->map(function (array $row) use ($isSuperAdmin): array {
                if (in_array($row['role'], ['Super Admin', 'Workspace Owner'], true)) {
                    if ($isSuperAdmin) {
                        $row['role'] = 'Super Admin';
                        $row['desc'] = 'Pemilik workspace sekaligus Super Admin platform dengan kendali penuh atas seluruh fitur, tim, langganan, dan pengaturan SaaS.';
                    } else {
                        $row['role'] = 'Pemilik Workspace';
                        $row['desc'] = 'Pemilik workspace dengan kendali penuh atas seluruh anggota, saluran, dan langganan workspace ini.';
                        $row['perms'] = [
                            'Kelola Workspace & Billing',
                            'Hubungkan Sosial Media & WordPress',
                            'Undang & Ubah Role Anggota',
                            'Buat, Edit, Jadwalkan & Publikasikan Konten',
                        ];
                    }
                }

                return $row;
            })
            ->values()
            ->all();

        return view('pages.team', [
            'members' => $members,
            'invitations' => $invitations,
            'roleMatrix' => $roleMatrix,
            'membersCount' => count($members),
            'invitationsCount' => count($invitations),
            'membersLimit' => $plan?->max_members ?? 10,
            'planName' => $plan?->name ?? 'Pro',
            'canManageTeam' => $this->roleService->allows($request->user(), $workspace, 'manage_team'),
            'currentWorkspaceRole' => $this->roleService->resolveRole($request->user(), $workspace),
        ]);
    }

    public function storeInvitation(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $plan = $this->workspaceContext->currentPlan($workspace);
        $usedSeats = WorkspaceMember::forWorkspace($workspace->id)->count()
            + WorkspaceInvitation::forWorkspace($workspace->id)->where('status', 'Menunggu Konfirmasi')->count();

        if ($plan && $usedSeats >= $plan->max_members) {
            return back()->with('error', "Kuota anggota paket {$plan->name} ({$plan->max_members} kursi) sudah penuh.");
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'role' => ['required', 'in:Admin,Editor,Publisher,Viewer'],
        ]);

        $alreadyMember = WorkspaceMember::forWorkspace($workspace->id)
            ->whereHas('user', fn ($q) => $q->where('email', $validated['email']))
            ->exists();

        if ($alreadyMember) {
            return back()->with('error', "Pengguna dengan email {$validated['email']} sudah menjadi anggota workspace ini.");
        }

        $invitation = WorkspaceInvitation::create([
            'workspace_id' => $workspace->id,
            'invited_by' => $request->user()->id,
            'email' => $validated['email'],
            'role' => $validated['role'],
            'token' => 'inv-'.Str::lower(Str::random(16)),
            'status' => 'Menunggu Konfirmasi',
            'expires_at' => now()->addDays(7),
        ]);

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Undang Anggota Tim',
            "Mengundang {$invitation->email} sebagai {$invitation->role}."
        );

        return redirect()->route('team')->with('status', "Undangan dibuat untuk {$invitation->email} ({$invitation->role}). Salin tautan undangan di bawah untuk dibagikan.");
    }

    public function destroyInvitation(Request $request, WorkspaceInvitation $invitation): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($invitation->workspace_id !== $workspace->id, 403);

        $email = $invitation->email;
        $invitation->delete();

        $this->activityLog->record($workspace, $request->user(), 'Batalkan Undangan', "Membatalkan undangan {$email}.");

        return redirect()->route('team')->with('status', "Undangan untuk {$email} dibatalkan.");
    }

    public function updateMember(Request $request, WorkspaceMember $member): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($member->workspace_id !== $workspace->id, 403);

        if (in_array($member->role, ['Super Admin', 'Workspace Owner'], true)) {
            return back()->with('error', 'Peran Pemilik Workspace tidak dapat diturunkan.');
        }

        $validated = $request->validate([
            'role' => ['required', 'in:Admin,Editor,Publisher,Viewer'],
        ]);

        $member->update(['role' => $validated['role']]);

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Ubah Peran Anggota',
            'Mengubah peran '.($member->user?->name ?? 'Anggota')." menjadi {$validated['role']}."
        );

        return redirect()->route('team')->with('status', "Peran anggota diperbarui menjadi {$validated['role']}.");
    }

    public function destroyMember(Request $request, WorkspaceMember $member): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($member->workspace_id !== $workspace->id, 403);

        if (in_array($member->role, ['Super Admin', 'Workspace Owner'], true)) {
            return back()->with('error', 'Pemilik Workspace tidak dapat dihapus dari workspace.');
        }

        $name = $member->user?->name ?? 'Anggota';
        $member->delete();

        $this->activityLog->record($workspace, $request->user(), 'Hapus Anggota Tim', "Menghapus {$name} dari workspace.");

        return redirect()->route('team')->with('status', "{$name} dihapus dari workspace.");
    }
}
