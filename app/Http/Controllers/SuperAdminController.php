<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\PlatformPreset;
use App\Models\PlatformSetting;
use App\Models\PublicationLog;
use App\Models\ScheduledPost;
use App\Models\Subscription;
use App\Models\Workspace;
use App\Models\WorkspaceNotification;
use App\Services\ActivityLogService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function __construct(
        protected ActivityLogService $activityLog
    ) {}

    public function index(Request $request): View
    {
        $workspacesCollection = Workspace::query()
            ->with(['owner', 'activeSubscription.plan'])
            ->withCount(['members', 'socialAccounts'])
            ->orderBy('id')
            ->get();

        $workspaces = $workspacesCollection
            ->map(function (Workspace $ws): array {
                $subscription = $ws->activeSubscription;
                $plan = $subscription?->plan;

                return [
                    'id' => $ws->id,
                    'name' => $ws->name,
                    'owner_name' => $ws->owner?->name ?? '-',
                    'owner_email' => $ws->owner?->email ?? '-',
                    'plan' => $plan?->name ?? 'Pro',
                    'plan_id' => $plan?->id,
                    'billing_cycle' => $subscription?->billing_cycle ?? 'monthly',
                    'renews_at_label' => $subscription?->renews_at
                        ? $subscription->renews_at->timezone($ws->timezone)->format('d M Y')
                        : ($plan?->slug === 'free' ? 'Selamanya' : '-'),
                    'timezone' => $ws->timezone,
                    'members_count' => $ws->members_count,
                    'accounts_count' => $ws->social_accounts_count,
                    'is_active' => $ws->is_active,
                    'toggle_url' => route('super-admin.workspaces.toggle', $ws),
                    'subscription_url' => route('super-admin.workspaces.subscription', $ws),
                ];
            })
            ->values()
            ->all();

        $plans = Plan::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Plan $p): array => [
                'id' => $p->id,
                'slug' => $p->slug,
                'name' => $p->name,
                'monthly_price' => $p->formatMonthlyPrice(),
                'monthly_price_raw' => $p->monthly_price,
                'annual_price_raw' => $p->annual_price,
                'max_workspaces' => $p->max_workspaces,
                'max_social_accounts' => $p->max_social_accounts,
                'max_wordpress_sites' => $p->max_wordpress_sites,
                'max_members' => $p->max_members,
                'max_storage_mb' => $p->max_storage_mb,
                'max_ai_text_credits' => $p->max_ai_text_credits,
                'limits' => $p->limitsSummary(),
            ])
            ->values()
            ->all();

        $payments = Payment::query()
            ->with(['workspace.owner', 'requestedPlan'])
            ->orderByRaw("CASE WHEN status = 'Menunggu Verifikasi' THEN 0 ELSE 1 END")
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Payment $pay): array => [
                'id' => $pay->id,
                'invoice_number' => $pay->invoice_number,
                'workspace_name' => $pay->workspace?->name ?? '-',
                'owner_email' => $pay->workspace?->owner?->email ?? '-',
                'plan_name' => $pay->plan_name,
                'amount_formatted' => $pay->formattedAmount(),
                'payment_method' => $pay->payment_method,
                'payer_name' => $pay->payer_name,
                'transfer_note' => $pay->transfer_note,
                'admin_note' => $pay->admin_note,
                'status' => $pay->status,
                'created_at' => $pay->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                'approve_url' => route('super-admin.payments.approve', $pay),
                'reject_url' => route('super-admin.payments.reject', $pay),
            ])
            ->values()
            ->all();

        $pendingPaymentsCount = Payment::query()
            ->where('status', 'Menunggu Verifikasi')
            ->count();

        $presets = PlatformPreset::query()
            ->orderBy('id')
            ->get()
            ->map(fn (PlatformPreset $pr): array => [
                'id' => $pr->id,
                'platform_label' => $pr->platform_label,
                'format' => $pr->format,
                'width' => $pr->width,
                'height' => $pr->height,
                'ratio' => $pr->ratio,
                'media_type' => $pr->media_type,
                'max_size' => $pr->max_size_mb.' MB',
                'safe_zone' => $pr->safe_zone,
                'active' => $pr->is_active,
            ])
            ->values()
            ->all();

        $pendingJobsCount = ScheduledPost::whereIn('status', ['Pending', 'Scheduled Reminder'])->count();
        $recentLogs = PublicationLog::with('scheduledPost')->latest()->limit(10)->get();

        $mrrRaw = $workspacesCollection
            ->where('is_active', true)
            ->sum(fn (Workspace $ws): int => (int) ($ws->activeSubscription?->plan?->monthly_price ?? 0));

        $monthlyPaidRevenue = (int) Payment::query()
            ->where('status', 'Lunas')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        $heartbeatRaw = PlatformSetting::getValue('cron_last_heartbeat_at');
        $cronLastHeartbeat = $heartbeatRaw
            ? Carbon::parse($heartbeatRaw)->timezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB ('.Carbon::parse($heartbeatRaw)->diffForHumans().')'
            : 'Belum pernah dijalankan';

        return view('pages.super-admin', [
            'workspaces' => $workspaces,
            'workspacesTotal' => count($workspaces),
            'activeWorkspacesCount' => $workspacesCollection->where('is_active', true)->count(),
            'inactiveWorkspacesCount' => $workspacesCollection->where('is_active', false)->count(),
            'mrrFormatted' => 'Rp '.number_format($mrrRaw, 0, ',', '.'),
            'monthlyPaidRevenueFormatted' => 'Rp '.number_format($monthlyPaidRevenue, 0, ',', '.'),
            'pendingJobsCount' => $pendingJobsCount,
            'pendingPaymentsCount' => $pendingPaymentsCount,
            'payments' => $payments,
            'plans' => $plans,
            'presets' => $presets,
            'recentLogs' => $recentLogs,
            'cronLastHeartbeat' => $cronLastHeartbeat,
            'billingConfig' => PlatformSetting::billingConfig(),
            'metaConfig' => PlatformSetting::metaConfig(),
        ]);
    }

    public function toggleWorkspaceStatus(Request $request, Workspace $workspace): RedirectResponse
    {
        $newStatus = ! $workspace->is_active;
        $workspace->update(['is_active' => $newStatus]);

        $statusLabel = $newStatus ? 'Aktif' : 'Nonaktif';

        if ($newStatus) {
            WorkspaceNotification::create([
                'workspace_id' => $workspace->id,
                'title' => 'Workspace Diaktifkan',
                'message' => "Workspace \"{$workspace->name}\" telah diaktifkan kembali oleh Admin.",
                'type' => 'success',
                'action_url' => '/dashboard',
            ]);
        }

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Ubah Status Workspace',
            "Admin mengubah status workspace menjadi {$statusLabel}."
        );

        return redirect()->route('super-admin')
            ->with('admin_tab', 'workspaces')
            ->with('status', "Status workspace \"{$workspace->name}\" diubah menjadi {$statusLabel}.");
    }

    public function updateWorkspaceSubscription(Request $request, Workspace $workspace): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'billing_cycle' => ['required', 'in:monthly,annual'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:730'],
            'is_active' => ['nullable', 'boolean'],
            'record_payment' => ['nullable', 'boolean'],
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $cycle = $validated['billing_cycle'];
        $isFree = $plan->slug === 'free';
        $durationDays = (int) ($validated['duration_days'] ?? ($cycle === 'annual' ? 365 : 30));
        $renewsAt = $isFree ? null : now()->addDays($durationDays);

        $subscription = Subscription::updateOrCreate(
            ['workspace_id' => $workspace->id],
            [
                'plan_id' => $plan->id,
                'billing_cycle' => $isFree ? 'monthly' : $cycle,
                'status' => 'active',
                'renews_at' => $renewsAt,
                'cancelled_at' => null,
            ]
        );

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;
        $workspace->update(['is_active' => $isActive]);

        if ($request->boolean('record_payment') && ! $isFree) {
            $amount = $cycle === 'annual' ? $plan->annual_price * 12 : $plan->monthly_price;

            Payment::create([
                'workspace_id' => $workspace->id,
                'subscription_id' => $subscription->id,
                'requested_plan_id' => $plan->id,
                'invoice_number' => 'INV-'.now()->format('Ym').'-'.strtoupper(Str::random(4)),
                'plan_name' => $plan->name.' ('.($cycle === 'annual' ? 'Tahunan' : 'Bulanan').')',
                'billing_cycle' => $cycle,
                'amount' => $amount,
                'payment_method' => 'Aktivasi Manual Admin',
                'status' => 'Lunas',
                'paid_at' => now(),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        }

        WorkspaceNotification::create([
            'workspace_id' => $workspace->id,
            'title' => 'Paket Workspace Diperbarui',
            'message' => $isFree
                ? "Admin mengatur paket workspace ke {$plan->name}."
                : "Admin mengaktifkan paket {$plan->name} berlaku hingga ".$renewsAt->timezone($workspace->timezone)->format('d M Y').'.',
            'type' => 'success',
            'action_url' => '/subscription',
        ]);

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Atur Paket Manual Admin',
            "Mengatur paket {$plan->name} ({$cycle}) oleh Admin."
        );

        return redirect()->route('super-admin')
            ->with('admin_tab', 'workspaces')
            ->with('status', "Paket workspace \"{$workspace->name}\" berhasil diperbarui ke {$plan->name}.");
    }

    public function approvePayment(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== 'Menunggu Verifikasi') {
            return back()->with('error', "Invoice {$payment->invoice_number} sudah diproses sebelumnya ({$payment->status}).");
        }

        $targetPlan = $payment->requestedPlan ?? Plan::query()->where('slug', 'pro')->firstOrFail();
        $cycle = $payment->billing_cycle === 'annual' ? 'annual' : 'monthly';
        $renewsAt = $targetPlan->slug === 'free'
            ? null
            : ($cycle === 'annual' ? now()->addYear() : now()->addMonth());

        $subscription = Subscription::updateOrCreate(
            ['workspace_id' => $payment->workspace_id],
            [
                'plan_id' => $targetPlan->id,
                'billing_cycle' => $cycle,
                'status' => 'active',
                'renews_at' => $renewsAt,
                'cancelled_at' => null,
            ]
        );

        $workspace = $payment->workspace;
        if ($workspace) {
            $workspace->update(['is_active' => true]);
        }

        $payment->update([
            'subscription_id' => $subscription->id,
            'status' => 'Lunas',
            'paid_at' => now(),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_note' => trim((string) $request->input('admin_note', '')) ?: null,
        ]);

        if ($workspace) {
            WorkspaceNotification::create([
                'workspace_id' => $workspace->id,
                'title' => 'Pembayaran Disetujui & Paket Aktif',
                'message' => "Invoice {$payment->invoice_number} telah diverifikasi. Paket {$targetPlan->name} kini aktif!",
                'type' => 'success',
                'action_url' => '/subscription',
            ]);

            $this->activityLog->record(
                $workspace,
                $request->user(),
                'Setujui Pembayaran Manual',
                "Menyetujui invoice {$payment->invoice_number} dan mengaktifkan paket {$targetPlan->name}."
            );
        }

        return redirect()->route('super-admin')
            ->with('admin_tab', 'payments')
            ->with('status', "Invoice {$payment->invoice_number} disetujui dan paket {$targetPlan->name} telah diaktifkan.");
    }

    public function rejectPayment(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== 'Menunggu Verifikasi') {
            return back()->with('error', "Invoice {$payment->invoice_number} sudah diproses sebelumnya ({$payment->status}).");
        }

        $adminNote = trim((string) $request->input('admin_note', '')) ?: 'Bukti pembayaran tidak ditemukan / nominal tidak sesuai.';

        $payment->update([
            'status' => 'Ditolak',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_note' => $adminNote,
        ]);

        $workspace = $payment->workspace;
        if ($workspace) {
            WorkspaceNotification::create([
                'workspace_id' => $workspace->id,
                'title' => 'Verifikasi Pembayaran Ditolak',
                'message' => "Invoice {$payment->invoice_number} ditolak: {$adminNote}",
                'type' => 'warning',
                'action_url' => '/subscription',
            ]);

            $this->activityLog->record(
                $workspace,
                $request->user(),
                'Tolak Pembayaran Manual',
                "Menolak invoice {$payment->invoice_number}: {$adminNote}"
            );
        }

        return redirect()->route('super-admin')
            ->with('admin_tab', 'payments')
            ->with('status', "Invoice {$payment->invoice_number} ditandai sebagai Ditolak.");
    }

    public function updateBillingSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:80'],
            'account_number' => ['required', 'string', 'max:60'],
            'account_holder' => ['required', 'string', 'max:120'],
            'whatsapp_number' => ['required', 'string', 'max:30'],
            'instructions' => ['required', 'string', 'max:1000'],
            'qris_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'remove_qris' => ['nullable', 'boolean'],
        ]);

        PlatformSetting::setValue('billing_bank_name', trim($validated['bank_name']));
        PlatformSetting::setValue('billing_account_number', trim($validated['account_number']));
        PlatformSetting::setValue('billing_account_holder', trim($validated['account_holder']));
        PlatformSetting::setValue('billing_whatsapp_number', preg_replace('/\D+/', '', $validated['whatsapp_number']) ?: trim($validated['whatsapp_number']));
        PlatformSetting::setValue('billing_instructions', trim($validated['instructions']));

        $currentQris = PlatformSetting::getValue('billing_qris_path');

        if ($request->boolean('remove_qris')) {
            if ($currentQris && Storage::disk('local')->exists($currentQris)) {
                Storage::disk('local')->delete($currentQris);
            }
            PlatformSetting::setValue('billing_qris_path', null);
        } elseif ($request->hasFile('qris_image')) {
            if ($currentQris && Storage::disk('local')->exists($currentQris)) {
                Storage::disk('local')->delete($currentQris);
            }
            $path = Storage::disk('local')->putFile('platform', $request->file('qris_image'));
            PlatformSetting::setValue('billing_qris_path', $path);
        }

        return redirect()->route('super-admin')
            ->with('admin_tab', 'billing')
            ->with('status', 'Pengaturan rekening transfer & QRIS berhasil disimpan.');
    }

    public function updateMetaSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'meta_app_id' => ['nullable', 'string', 'max:120'],
            'meta_app_secret' => ['nullable', 'string', 'max:255'],
            'meta_graph_version' => ['required', 'string', 'regex:/^v\d+\.\d+$/'],
            'clear_meta_secret' => ['nullable', 'boolean'],
        ], [
            'meta_graph_version.regex' => 'Format versi Graph API harus seperti v22.0.',
        ]);

        $appId = trim((string) ($validated['meta_app_id'] ?? ''));
        PlatformSetting::setValue('meta_app_id', $appId !== '' ? $appId : null);
        PlatformSetting::setValue('meta_graph_version', trim($validated['meta_graph_version']));

        if ($request->boolean('clear_meta_secret')) {
            PlatformSetting::setEncryptedValue('meta_app_secret', null);
        } elseif (! empty($validated['meta_app_secret'])) {
            PlatformSetting::setEncryptedValue('meta_app_secret', trim($validated['meta_app_secret']));
        }

        return redirect()->route('super-admin')
            ->with('admin_tab', 'presets')
            ->with('status', 'Kredensial Meta Developer API (Instagram & Facebook) berhasil disimpan.');
    }

    public function updatePlan(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'monthly_price' => ['sometimes', 'integer', 'min:0'],
            'annual_price' => ['sometimes', 'integer', 'min:0'],
            'max_workspaces' => ['sometimes', 'integer', 'min:1', 'max:200'],
            'max_social_accounts' => ['required', 'integer', 'min:1', 'max:500'],
            'max_wordpress_sites' => ['required', 'integer', 'min:0', 'max:200'],
            'max_members' => ['required', 'integer', 'min:1', 'max:500'],
            'max_storage_mb' => ['sometimes', 'integer', 'min:100', 'max:1048576'],
            'max_ai_text_credits' => ['required', 'integer', 'min:0', 'max:50000'],
        ]);

        $plan->update($validated);

        return redirect()->route('super-admin')
            ->with('admin_tab', 'plans')
            ->with('status', "Batas kuota paket {$plan->name} berhasil diperbarui.");
    }

    public function storePreset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'string', 'max:30'],
            'format' => ['required', 'string', 'max:60'],
            'width' => ['required', 'integer', 'min:100', 'max:4096'],
            'height' => ['required', 'integer', 'min:100', 'max:4096'],
            'ratio' => ['required', 'string', 'max:20'],
            'media_type' => ['required', 'string', 'max:40'],
            'max_size_mb' => ['required', 'integer', 'min:1', 'max:1024'],
            'safe_zone' => ['nullable', 'string', 'max:180'],
        ]);

        PlatformPreset::create([
            'code' => Str::slug($validated['platform'].'-'.$validated['format']).'-'.Str::lower(Str::random(3)),
            'platform' => $validated['platform'],
            'platform_label' => ucfirst($validated['platform']),
            'format' => $validated['format'],
            'width' => $validated['width'],
            'height' => $validated['height'],
            'ratio' => $validated['ratio'],
            'media_type' => $validated['media_type'],
            'max_size_mb' => $validated['max_size_mb'],
            'file_formats' => str_contains(strtolower($validated['media_type']), 'video') ? 'MP4, MOV' : 'JPG, PNG, WebP',
            'safe_zone' => $validated['safe_zone'] ?: 'Margin aman standar platform',
            'is_active' => true,
        ]);

        return redirect()->route('super-admin')
            ->with('admin_tab', 'presets')
            ->with('status', 'Preset ukuran platform baru berhasil ditambahkan.');
    }
}
