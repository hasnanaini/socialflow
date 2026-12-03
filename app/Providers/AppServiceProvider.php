<?php

namespace App\Providers;

use App\Models\Payment;
use App\Models\ScheduledPost;
use App\Models\SocialAccount;
use App\Models\WorkspaceNotification;
use App\Services\WorkspaceContextService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('components.layouts.app', function ($view): void {
            $user = Auth::user();
            if (! $user) {
                return;
            }

            $workspaceService = app(WorkspaceContextService::class);
            $activeWorkspace = $workspaceService->resolveForUser($user);

            $userWorkspaces = $user->workspaces()
                ->with(['activeSubscription.plan'])
                ->withCount(['members', 'socialAccounts'])
                ->get()
                ->map(fn ($ws): array => [
                    'id' => $ws->id,
                    'name' => $ws->name,
                    'plan' => $ws->activeSubscription?->plan?->name ?? 'Pro',
                    'timezone' => $ws->timezone,
                    'timezone_label' => $ws->timezoneLabel(),
                    'members_count' => $ws->members_count,
                    'accounts_count' => $ws->social_accounts_count,
                    'role' => $ws->pivot->role ?? $user->role ?? 'Super Admin',
                ])
                ->values()
                ->all();

            $activePlan = $workspaceService->currentPlan($activeWorkspace);
            $ownedWorkspacesCount = $user->ownedWorkspaces()->count();
            $workspacesLimit = $activePlan?->max_workspaces ?? 5;

            $activeData = collect($userWorkspaces)->firstWhere('id', $activeWorkspace->id) ?? [
                'id' => $activeWorkspace->id,
                'name' => $activeWorkspace->name,
                'plan' => $activePlan?->name ?? 'Pro',
                'timezone' => $activeWorkspace->timezone,
                'timezone_label' => $activeWorkspace->timezoneLabel(),
                'members_count' => $activeWorkspace->members()->count(),
                'accounts_count' => $activeWorkspace->socialAccounts()->count(),
                'role' => $user->role ?? 'Super Admin',
            ];

            $notifications = WorkspaceNotification::forWorkspace($activeWorkspace->id)
                ->latest()
                ->limit(5)
                ->get();

            $unreadCount = WorkspaceNotification::forWorkspace($activeWorkspace->id)
                ->whereNull('read_at')
                ->count();

            $calendarPendingCount = ScheduledPost::forWorkspace($activeWorkspace->id)
                ->whereIn('status', ['Pending', 'Processing', 'Scheduled Reminder', 'Reminder Sent'])
                ->count();

            $accountAlertCount = SocialAccount::forWorkspace($activeWorkspace->id)
                ->whereIn('status', ['needs_reauth', 'expiring'])
                ->count();

            $waAlertCount = ScheduledPost::forWorkspace($activeWorkspace->id)
                ->where('platform', 'whatsapp')
                ->whereIn('status', ['Scheduled Reminder', 'Reminder Sent'])
                ->count();

            $pendingPaymentsCount = $user->role === 'Super Admin'
                ? Payment::query()->where('status', 'Menunggu Verifikasi')->count()
                : 0;

            $view->with([
                'activeWorkspaceModel' => $activeWorkspace,
                'activeWorkspaceData' => $activeData,
                'userWorkspacesData' => $userWorkspaces,
                'workspaceQuota' => [
                    'used' => $ownedWorkspacesCount,
                    'limit' => $workspacesLimit,
                    'plan' => $activePlan?->name ?? 'Pro',
                    'reached' => $ownedWorkspacesCount >= $workspacesLimit,
                ],
                'workspaceNotifications' => $notifications,
                'unreadNotificationsCount' => $unreadCount,
                'pendingPaymentsCount' => $pendingPaymentsCount,
                'sidebarBadges' => [
                    'calendar' => $calendarPendingCount > 0 ? (string) $calendarPendingCount : null,
                    'social_accounts' => $accountAlertCount > 0 ? "{$accountAlertCount} perlu cek" : null,
                    'whatsapp_status' => $waAlertCount > 0 ? (string) $waAlertCount : null,
                ],
            ]);
        });
    }
}
