<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\SocialAccount;
use App\Models\Subscription;
use App\Models\WordPressSite;
use App\Models\WorkspaceMember;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $subscription = $workspace->activeSubscription()->with('plan')->first();
        $currentPlan = $subscription?->plan ?? $this->workspaceContext->currentPlan($workspace);
        $usage = $this->workspaceContext->currentUsage($workspace);

        $workspacesUsed = $request->user()->ownedWorkspaces()->count();
        $workspacesLimit = $currentPlan?->max_workspaces ?? 5;
        $socialUsed = SocialAccount::forWorkspace($workspace->id)->count();
        $wpUsed = WordPressSite::forWorkspace($workspace->id)->count();
        $membersUsed = WorkspaceMember::forWorkspace($workspace->id)->count();
        $storageGbUsed = number_format($usage->storage_used_mb / 1024, 1, ',', '.');
        $storageGbLimit = $currentPlan ? rtrim(rtrim(number_format($currentPlan->max_storage_mb / 1024, 1, ',', ''), '0'), ',') : '20';

        $quotas = [
            ['label' => 'Workspace Dimiliki', 'used' => "{$workspacesUsed} / {$workspacesLimit}", 'pct' => $this->pct($workspacesUsed, $workspacesLimit)],
            ['label' => 'Akun Media Sosial', 'used' => "{$socialUsed} / ".($currentPlan?->max_social_accounts ?? 15), 'pct' => $this->pct($socialUsed, $currentPlan?->max_social_accounts ?? 15)],
            ['label' => 'Website WordPress', 'used' => "{$wpUsed} / ".($currentPlan?->max_wordpress_sites ?? 5), 'pct' => $this->pct($wpUsed, $currentPlan?->max_wordpress_sites ?? 5)],
            ['label' => 'Anggota Workspace', 'used' => "{$membersUsed} / ".($currentPlan?->max_members ?? 10), 'pct' => $this->pct($membersUsed, $currentPlan?->max_members ?? 10)],
            ['label' => 'Penyimpanan Media', 'used' => "{$storageGbUsed} / {$storageGbLimit} GB", 'pct' => $this->pct($usage->storage_used_mb, $currentPlan?->max_storage_mb ?? 20480)],
            ['label' => 'Kredit AI Teks (Opsional)', 'used' => "{$usage->ai_text_used} / ".($currentPlan?->max_ai_text_credits ?? 500), 'pct' => $this->pct($usage->ai_text_used, $currentPlan?->max_ai_text_credits ?? 500)],
            ['label' => 'Kredit AI Gambar (Opsional)', 'used' => "{$usage->ai_image_used} / ".($currentPlan?->max_ai_image_credits ?? 60), 'pct' => $this->pct($usage->ai_image_used, $currentPlan?->max_ai_image_credits ?? 60)],
        ];

        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Plan $p): array => [
                'id' => $p->id,
                'slug' => $p->slug,
                'name' => $p->name,
                'badge' => $p->badge,
                'description' => $p->description,
                'monthly_price' => $p->formatMonthlyPrice(),
                'annual_price' => $p->formatAnnualPrice(),
                'limits' => $p->limitsSummary(),
                'current' => $currentPlan && $p->id === $currentPlan->id,
            ])
            ->values()
            ->all();

        $payments = Payment::forWorkspace($workspace->id)
            ->latest()
            ->get()
            ->map(fn (Payment $pay): array => [
                'invoice' => $pay->invoice_number,
                'date' => ($pay->paid_at ?? $pay->created_at)->timezone($workspace->timezone)->format('d M Y'),
                'plan' => $pay->plan_name,
                'amount' => $pay->formattedAmount(),
                'method' => $pay->payment_method,
                'status' => $pay->status,
            ])
            ->values()
            ->all();

        return view('pages.subscription', [
            'workspace' => $workspace,
            'subscription' => $subscription,
            'currentPlan' => $currentPlan,
            'quotas' => $quotas,
            'plans' => $plans,
            'payments' => $payments,
        ]);
    }

    public function changePlan(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        $validated = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'billing_cycle' => ['required', 'in:monthly,annual'],
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $cycle = $validated['billing_cycle'];
        $amount = $cycle === 'annual' ? $plan->annual_price * 12 : $plan->monthly_price;

        $subscription = Subscription::updateOrCreate(
            ['workspace_id' => $workspace->id],
            [
                'plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'status' => 'active',
                'renews_at' => $cycle === 'annual' ? now()->addYear() : now()->addMonth(),
                'cancelled_at' => null,
            ]
        );

        Payment::create([
            'workspace_id' => $workspace->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'INV-'.now()->format('Ym').'-'.strtoupper(Str::random(4)),
            'plan_name' => $plan->name.' ('.($cycle === 'annual' ? 'Tahunan' : 'Bulanan').')',
            'amount' => $amount,
            'payment_method' => 'Virtual Account / Midtrans',
            'status' => 'Lunas',
            'paid_at' => now(),
        ]);

        $this->activityLog->record($workspace, $request->user(), 'Ubah Paket Langganan', "Mengubah paket ke {$plan->name} ({$cycle}).");

        return redirect()->route('subscription')->with('status', "Paket workspace berhasil diubah ke {$plan->name}.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $subscription = $workspace->activeSubscription;

        if ($subscription) {
            $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        }

        $this->activityLog->record($workspace, $request->user(), 'Batalkan Langganan', 'Menjadwalkan pembatalan perpanjangan otomatis.');

        return redirect()->route('subscription')->with('status', 'Langganan diatur berakhir di akhir periode berjalan.');
    }

    protected function pct(int $used, int $limit): string
    {
        if ($limit <= 0) {
            return '0%';
        }

        return min(100, (int) round(($used / $limit) * 100)).'%';
    }
}
