<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $ownedCount = $user->ownedWorkspaces()->count();
        $activePlan = null;

        if ($ownedCount > 0) {
            $activeWorkspace = $this->workspaceContext->resolveForUser($user);
            $activePlan = $this->workspaceContext->currentPlan($activeWorkspace);

            if ($activePlan && $ownedCount >= $activePlan->max_workspaces) {
                return back()->with(
                    'error',
                    "Kuota workspace paket {$activePlan->name} ({$activePlan->max_workspaces} workspace) sudah penuh. Upgrade paket di menu Paket & Kuota untuk menambah workspace."
                );
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
        ], [
            'name.required' => 'Nama workspace wajib diisi.',
            'timezone.in' => 'Zona waktu tidak valid.',
        ]);

        $workspace = $this->workspaceContext->createWorkspace(
            $user,
            $validated['name'],
            $validated['timezone'],
            null,
            $activePlan
        );

        return back()->with('status', "Workspace \"{$workspace->name}\" berhasil dibuat dan langsung aktif.");
    }

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_id' => ['required', 'integer'],
        ]);

        $workspace = $this->workspaceContext->switchWorkspace(
            $request->user(),
            (int) $validated['workspace_id']
        );

        return redirect()->route('dashboard')->with('status', "Beralih ke workspace \"{$workspace->name}\".");
    }

    public function suspended(Request $request): View|RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        if ($workspace->is_active || $request->user()->role === 'Super Admin') {
            return redirect()->route('dashboard');
        }

        return view('pages.workspace-suspended', [
            'workspace' => $workspace,
            'billingConfig' => PlatformSetting::billingConfig(),
        ]);
    }
}
