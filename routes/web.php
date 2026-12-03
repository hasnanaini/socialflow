<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ContentStudioController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MediaLibraryController;
use App\Http\Controllers\MetaOAuthController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\WhatsAppStatusController;
use App\Http\Controllers\WordPressSiteController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->isSuperAdmin()
        ? redirect()->route('super-admin')
        : redirect()->route('dashboard');
});

Route::get('/media-publish/{mediaFile}', [MediaLibraryController::class, 'signedPublicMedia'])
    ->name('media.signed-publish')
    ->middleware('signed');

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->name('login.attempt');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->name('register.store');
    Route::get('/forgot-password', 'showForgotPassword')->name('password.request');
    Route::post('/forgot-password', 'sendResetLink')->name('password.email');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Routes always accessible for authenticated users (even when workspace is suspended)
    Route::post('/workspaces/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');
    Route::get('/workspace-suspended', [WorkspaceController::class, 'suspended'])->name('workspace.suspended');

    // Subscription & Billing
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription');
    Route::post('/subscription/change-plan', [SubscriptionController::class, 'changePlan'])->name('subscription.change-plan');
    Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
    Route::get('/billing/qris-image', [SubscriptionController::class, 'qrisImage'])->name('billing.qris');

    // Active Workspace Operational Routes
    Route::middleware('workspace.active')->group(function () {
        Route::post('/workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');

        // Dashboard & Publication Queue
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/queue/{scheduledPost}/retry', [DashboardController::class, 'retry'])->name('queue.retry');

        // Content Studio & AI Assist
        Route::get('/studio', [ContentStudioController::class, 'index'])->name('studio');
        Route::post('/studio/posts', [ContentStudioController::class, 'store'])->name('studio.posts.store');
        Route::post('/studio/ai-assist', [ContentStudioController::class, 'aiAssist'])->name('studio.ai-assist');

        // Private Media Library
        Route::get('/media', [MediaLibraryController::class, 'index'])->name('media');
        Route::post('/media', [MediaLibraryController::class, 'store'])->name('media.store');
        Route::get('/media/{mediaFile}/preview', [MediaLibraryController::class, 'preview'])->name('media.preview');
        Route::delete('/media/{mediaFile}', [MediaLibraryController::class, 'destroy'])->name('media.destroy');

        // Content Calendar
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
        Route::patch('/calendar/events/{scheduledPost}', [CalendarController::class, 'update'])->name('calendar.events.update');

        // Social Accounts
        Route::get('/social-accounts', [SocialAccountController::class, 'index'])->name('social-accounts');
        Route::post('/social-accounts', [SocialAccountController::class, 'store'])->name('social-accounts.store');
        Route::post('/social-accounts/{socialAccount}/refresh', [SocialAccountController::class, 'refresh'])->name('social-accounts.refresh');
        Route::delete('/social-accounts/{socialAccount}', [SocialAccountController::class, 'destroy'])->name('social-accounts.destroy');

        // Meta OAuth 2.0 (Instagram Business & Facebook Page)
        Route::get('/oauth/meta/redirect/{platform}', [MetaOAuthController::class, 'redirect'])
            ->whereIn('platform', ['instagram', 'facebook'])
            ->name('oauth.meta.redirect');
        Route::get('/oauth/meta/callback', [MetaOAuthController::class, 'callback'])
            ->name('oauth.meta.callback');

        // WordPress Sites
        Route::get('/wordpress-sites', [WordPressSiteController::class, 'index'])->name('wordpress-sites');
        Route::post('/wordpress-sites', [WordPressSiteController::class, 'store'])->name('wordpress-sites.store');
        Route::post('/wordpress-sites/{wordpressSite}/test', [WordPressSiteController::class, 'test'])->name('wordpress-sites.test');
        Route::delete('/wordpress-sites/{wordpressSite}', [WordPressSiteController::class, 'destroy'])->name('wordpress-sites.destroy');

        // WhatsApp Status Reminders
        Route::get('/whatsapp-status', [WhatsAppStatusController::class, 'index'])->name('whatsapp-status');
        Route::post('/whatsapp-status', [WhatsAppStatusController::class, 'store'])->name('whatsapp-status.store');
        Route::patch('/whatsapp-status/{scheduledPost}/published', [WhatsAppStatusController::class, 'markPublished'])->name('whatsapp-status.mark-published');

        // Team & Role
        Route::get('/team', [TeamController::class, 'index'])->name('team');
        Route::post('/team/invitations', [TeamController::class, 'storeInvitation'])->name('team.invitations.store');
        Route::delete('/team/invitations/{invitation}', [TeamController::class, 'destroyInvitation'])->name('team.invitations.destroy');
        Route::patch('/team/members/{member}', [TeamController::class, 'updateMember'])->name('team.members.update');
        Route::delete('/team/members/{member}', [TeamController::class, 'destroyMember'])->name('team.members.destroy');

        // Settings
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::patch('/settings/workspace', [SettingsController::class, 'updateWorkspace'])->name('settings.workspace.update');
        Route::patch('/settings/ai', [SettingsController::class, 'updateAi'])->name('settings.ai.update');
        Route::patch('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    });

    // Super Admin Console
    Route::middleware('super-admin')->group(function () {
        Route::get('/super-admin', [SuperAdminController::class, 'index'])->name('super-admin');
        Route::patch('/super-admin/plans/{plan}', [SuperAdminController::class, 'updatePlan'])->name('super-admin.plans.update');
        Route::post('/super-admin/presets', [SuperAdminController::class, 'storePreset'])->name('super-admin.presets.store');
        Route::patch('/super-admin/workspaces/{workspace}/toggle-status', [SuperAdminController::class, 'toggleWorkspaceStatus'])->name('super-admin.workspaces.toggle');
        Route::patch('/super-admin/workspaces/{workspace}/subscription', [SuperAdminController::class, 'updateWorkspaceSubscription'])->name('super-admin.workspaces.subscription');
        Route::post('/super-admin/payments/{payment}/approve', [SuperAdminController::class, 'approvePayment'])->name('super-admin.payments.approve');
        Route::post('/super-admin/payments/{payment}/reject', [SuperAdminController::class, 'rejectPayment'])->name('super-admin.payments.reject');
        Route::patch('/super-admin/billing-settings', [SuperAdminController::class, 'updateBillingSettings'])->name('super-admin.billing-settings.update');
        Route::patch('/super-admin/meta-settings', [SuperAdminController::class, 'updateMetaSettings'])->name('super-admin.meta-settings.update');
    });
});
