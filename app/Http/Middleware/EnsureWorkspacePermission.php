<?php

namespace App\Http\Middleware;

use App\Services\WorkspaceContextService;
use App\Services\WorkspaceRoleService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspacePermission
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected WorkspaceRoleService $roleService
    ) {}

    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        $workspace = $this->workspaceContext->resolveForUser($user);

        if (! $this->roleService->allows($user, $workspace, $ability)) {
            $role = $this->roleService->resolveRole($user, $workspace);
            abort(403, "Peran Anda ({$role}) tidak memiliki izin untuk melakukan aksi ini.");
        }

        return $next($request);
    }
}
