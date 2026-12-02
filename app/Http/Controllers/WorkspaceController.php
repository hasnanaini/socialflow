<?php

namespace App\Http\Controllers;

use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
        ], [
            'name.required' => 'Nama workspace wajib diisi.',
            'timezone.in' => 'Zona waktu tidak valid.',
        ]);

        $workspace = $this->workspaceContext->createWorkspace(
            $request->user(),
            $validated['name'],
            $validated['timezone']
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
}
