<?php

namespace App\Http\Middleware;

use App\Services\WorkspaceContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceActive
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role !== 'Super Admin') {
            $workspace = $this->workspaceContext->resolveForUser($user);

            if (! $workspace->is_active) {
                return redirect()->route('workspace.suspended');
            }
        }

        return $next($request);
    }
}
