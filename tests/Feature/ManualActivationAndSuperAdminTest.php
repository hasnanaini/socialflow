<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WorkspaceMember;
use App\Services\WorkspaceContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManualActivationAndSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_routes_are_forbidden_for_workspace_owner_and_accessible_for_super_admin(): void
    {
        $owner = User::factory()->create(['role' => 'Workspace Owner']);
        $superAdmin = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($owner)->get(route('super-admin'))->assertStatus(403);
        $this->actingAs($owner)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Panel Super Admin', false);

        $this->actingAs($superAdmin)->get(route('super-admin'))
            ->assertStatus(200)
            ->assertSee('Panel Super Admin', false);
    }

    public function test_manual_upgrade_payment_approval_activates_paid_plan(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $superAdmin = User::factory()->create(['role' => 'Super Admin']);
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();

        PlatformSetting::setValue('billing_bank_name', 'Bank Mandiri');
        PlatformSetting::setValue('billing_account_number', '9988776655');
        PlatformSetting::setValue('billing_account_holder', 'PT SocialFlow Jaya');

        $this->post('/register', [
            'name' => 'Rina Pemilik',
            'email' => 'rina@toko.id',
            'workspace_name' => 'Toko Rina',
            'timezone' => 'Asia/Jakarta',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $customer = User::where('email', 'rina@toko.id')->firstOrFail();
        $workspace = $customer->ownedWorkspaces()->firstOrFail();
        $this->assertSame('free', $wsService->currentPlan($workspace)?->slug);

        $this->actingAs($customer)
            ->post(route('subscription.change-plan'), [
                'plan_id' => $proPlan->id,
                'billing_cycle' => 'monthly',
                'payer_name' => 'Rina Pemilik',
                'transfer_note' => 'Transfer via M-Banking',
            ])
            ->assertRedirect(route('subscription'))
            ->assertSessionHas('status');

        $payment = Payment::where('workspace_id', $workspace->id)->firstOrFail();
        $this->assertSame('Menunggu Verifikasi', $payment->status);
        $this->assertSame($proPlan->monthly_price, $payment->amount);

        // Plan remains Free while waiting for admin verification
        $this->assertSame('free', $wsService->currentPlan($workspace)?->slug);

        // Subscription page shows bank account & exact nominal
        $this->actingAs($customer)->get(route('subscription'))
            ->assertStatus(200)
            ->assertSee('Bank Mandiri', false)
            ->assertSee('9988776655', false)
            ->assertSee('Rp 349.000', false)
            ->assertSee($payment->invoice_number, false);

        // Super Admin approves the invoice
        $this->actingAs($superAdmin)
            ->post(route('super-admin.payments.approve', $payment))
            ->assertRedirect(route('super-admin'))
            ->assertSessionHas('status');

        $payment->refresh();
        $this->assertSame('Lunas', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('pro', $wsService->currentPlan($workspace->fresh())?->slug);
    }

    public function test_super_admin_can_reject_manual_payment_without_upgrading_plan(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $superAdmin = User::factory()->create(['role' => 'Super Admin']);
        $customer = User::factory()->create(['role' => 'Workspace Owner']);
        $freePlan = Plan::where('slug', 'free')->firstOrFail();
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();

        $workspace = $wsService->createWorkspace($customer, 'Brand Tolak', 'Asia/Jakarta', null, $freePlan);

        $this->actingAs($customer)->post(route('subscription.change-plan'), [
            'plan_id' => $proPlan->id,
            'billing_cycle' => 'monthly',
        ])->assertRedirect(route('subscription'));

        $payment = Payment::where('workspace_id', $workspace->id)->firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.payments.reject', $payment), [
                'admin_note' => 'Nominal transfer kurang',
            ])
            ->assertRedirect(route('super-admin'));

        $payment->refresh();
        $this->assertSame('Ditolak', $payment->status);
        $this->assertSame('Nominal transfer kurang', $payment->admin_note);
        $this->assertSame('free', $wsService->currentPlan($workspace->fresh())?->slug);
    }

    public function test_super_admin_can_suspend_and_reactivate_workspace(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $superAdmin = User::factory()->create(['role' => 'Super Admin']);
        $customer = User::factory()->create(['role' => 'Workspace Owner']);
        $freePlan = Plan::where('slug', 'free')->firstOrFail();
        $workspace = $wsService->createWorkspace($customer, 'Brand Suspend', 'Asia/Jakarta', null, $freePlan);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.workspaces.toggle', $workspace))
            ->assertRedirect(route('super-admin'));

        $this->assertFalse($workspace->fresh()->is_active);

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertRedirect(route('workspace.suspended'));

        $this->actingAs($customer)
            ->get(route('workspace.suspended'))
            ->assertStatus(200)
            ->assertSee('Brand Suspend', false);

        // Reactivate workspace
        $this->actingAs($superAdmin)
            ->patch(route('super-admin.workspaces.toggle', $workspace))
            ->assertRedirect(route('super-admin'));

        $this->assertTrue($workspace->fresh()->is_active);

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertStatus(200);
    }

    public function test_expired_paid_subscription_automatically_downgrades_to_free_and_records_cron_heartbeat(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $customer = User::factory()->create(['role' => 'Workspace Owner']);
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();
        $workspace = $wsService->createWorkspace($customer, 'Brand Expired', 'Asia/Jakarta', null, $proPlan);

        Subscription::where('workspace_id', $workspace->id)->update([
            'renews_at' => now()->subDay(),
        ]);

        $this->artisan('socialflow:dispatch-due-posts')->assertExitCode(0);

        $this->assertNotNull(PlatformSetting::getValue('cron_last_heartbeat_at'));
        $this->assertSame('free', $wsService->currentPlan($workspace->fresh())?->slug);
        $this->assertDatabaseHas('notifications', [
            'workspace_id' => $workspace->id,
            'title' => 'Masa Aktif Paket Berakhir',
        ]);
    }

    public function test_super_admin_can_update_billing_settings_and_upload_qris_image(): void
    {
        Storage::fake('local');

        $superAdmin = User::factory()->create(['role' => 'Super Admin']);
        $customer = User::factory()->create(['role' => 'Workspace Owner']);

        $qrisFile = UploadedFile::fake()->image('qris-toko.png', 512, 512);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.billing-settings.update'), [
                'bank_name' => 'Bank BRI',
                'account_number' => '001122334455',
                'account_holder' => 'CV SocialFlow Nusantara',
                'whatsapp_number' => '+62 811-2233-4455',
                'instructions' => 'Kirim bukti transfer ke WhatsApp kami.',
                'qris_image' => $qrisFile,
            ])
            ->assertRedirect(route('super-admin'))
            ->assertSessionHas('status');

        $qrisPath = PlatformSetting::getValue('billing_qris_path');
        $this->assertNotNull($qrisPath);
        Storage::disk('local')->assertExists($qrisPath);
        $this->assertSame('6281122334455', PlatformSetting::getValue('billing_whatsapp_number'));

        $this->actingAs($customer)
            ->get(route('billing.qris'))
            ->assertStatus(200);
    }

    public function test_default_factory_user_is_workspace_owner_and_cannot_access_super_admin_routes(): void
    {
        $member = User::factory()->create();

        $this->assertSame('Workspace Owner', $member->role);
        $this->assertFalse($member->isSuperAdmin());

        $this->actingAs($member)->get(route('super-admin'))->assertStatus(403);
        $this->actingAs($member)->patch(route('super-admin.billing-settings.update'), [
            'bank_name' => 'Bank Hack',
            'account_number' => '000000',
            'account_holder' => 'Hack',
            'whatsapp_number' => '6280000',
            'instructions' => 'Hack',
        ])->assertStatus(403);

        $this->actingAs($member)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Panel Super Admin', false);
    }

    public function test_super_admin_uses_dedicated_console_layout_without_member_sidebar_and_team_hides_super_admin_for_members(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $member = User::factory()->create();

        $this->actingAs($superAdmin)
            ->get(route('super-admin'))
            ->assertStatus(200)
            ->assertSee('Super Admin Console', false)
            ->assertSee('Mode Workspace', false)
            ->assertSee('Ringkasan SaaS', false)
            ->assertSee('Verifikasi Pembayaran', false)
            ->assertDontSee('Buat Konten', false)
            ->assertDontSee('Galeri Media', false)
            ->assertDontSee('Status WhatsApp', false)
            ->assertDontSee('Pilih Workspace', false)
            ->assertDontSee('Buat Workspace Baru', false);

        $this->actingAs($member)
            ->get(route('team'))
            ->assertStatus(200)
            ->assertSee('Pemilik Workspace (Owner)', false)
            ->assertDontSee('Super Admin', false);
    }

    public function test_all_super_admin_endpoints_return_403_for_workspace_owner_and_team_members(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $superAdmin = User::factory()->superAdmin()->create();
        $adminWorkspace = $wsService->createWorkspace($superAdmin, 'Workspace Owner SaaS');

        $teamAdmin = User::factory()->create(['role' => 'Admin']);
        WorkspaceMember::create([
            'workspace_id' => $adminWorkspace->id,
            'user_id' => $teamAdmin->id,
            'role' => 'Admin',
            'status' => 'Aktif',
            'last_active_at' => now(),
        ]);

        $customerOwner = User::factory()->create(['role' => 'Workspace Owner']);
        $freePlan = Plan::where('slug', 'free')->firstOrFail();
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();
        $customerWorkspace = $wsService->createWorkspace($customerOwner, 'Workspace Pelanggan', 'Asia/Jakarta', null, $freePlan);

        $payment = Payment::create([
            'workspace_id' => $customerWorkspace->id,
            'requested_plan_id' => $proPlan->id,
            'invoice_number' => 'INV-TEST-403',
            'plan_name' => 'Pro (Bulanan)',
            'billing_cycle' => 'monthly',
            'amount' => $proPlan->monthly_price,
            'payment_method' => 'Transfer Bank / QRIS Manual',
            'status' => 'Menunggu Verifikasi',
        ]);

        foreach ([$customerOwner, $teamAdmin] as $nonSuperAdmin) {
            $this->actingAs($nonSuperAdmin)->get(route('super-admin'))->assertStatus(403);
            $this->actingAs($nonSuperAdmin)->patch(route('super-admin.plans.update', $proPlan), [
                'max_social_accounts' => 99,
                'max_wordpress_sites' => 99,
                'max_members' => 99,
                'max_ai_text_credits' => 999,
            ])->assertStatus(403);
            $this->actingAs($nonSuperAdmin)->post(route('super-admin.presets.store'), [
                'platform' => 'instagram',
                'format' => 'Hack',
                'width' => 1080,
                'height' => 1080,
                'ratio' => '1:1',
                'media_type' => 'Gambar',
                'max_size_mb' => 8,
            ])->assertStatus(403);
            $this->actingAs($nonSuperAdmin)->patch(route('super-admin.workspaces.toggle', $customerWorkspace))->assertStatus(403);
            $this->actingAs($nonSuperAdmin)->patch(route('super-admin.workspaces.subscription', $customerWorkspace), [
                'plan_id' => $proPlan->id,
                'billing_cycle' => 'monthly',
            ])->assertStatus(403);
            $this->actingAs($nonSuperAdmin)->post(route('super-admin.payments.approve', $payment))->assertStatus(403);
            $this->actingAs($nonSuperAdmin)->post(route('super-admin.payments.reject', $payment))->assertStatus(403);
            $this->actingAs($nonSuperAdmin)->patch(route('super-admin.billing-settings.update'), [
                'bank_name' => 'Bank Hack',
                'account_number' => '000000',
                'account_holder' => 'Hack',
                'whatsapp_number' => '6280000',
                'instructions' => 'Hack',
            ])->assertStatus(403);
            $this->actingAs($nonSuperAdmin)->patch(route('super-admin.meta-settings.update'), [
                'meta_app_id' => '999999999',
                'meta_app_secret' => 'hacked-secret',
                'meta_graph_version' => 'v22.0',
            ])->assertStatus(403);
        }
    }

    public function test_no_super_admin_menus_labels_or_email_leak_to_members_or_auth_pages(): void
    {
        $wsService = app(WorkspaceContextService::class);
        $wsService->ensureSystemCatalogSeeded();

        $this->get('/login')
            ->assertStatus(200)
            ->assertDontSee('admin@socialflow.id', false);
        $this->get('/forgot-password')
            ->assertStatus(200)
            ->assertDontSee('admin@socialflow.id', false);

        $superAdmin = User::factory()->superAdmin()->create([
            'name' => 'Pemilik Platform',
            'email' => 'owner@socialflow.id',
        ]);
        $adminWorkspace = $wsService->createWorkspace($superAdmin, 'Workspace Internal Admin');

        $teamAdmin = User::factory()->create(['role' => 'Admin']);
        WorkspaceMember::create([
            'workspace_id' => $adminWorkspace->id,
            'user_id' => $teamAdmin->id,
            'role' => 'Admin',
            'status' => 'Aktif',
            'last_active_at' => now(),
        ]);

        $customerOwner = User::factory()->create([
            'role' => 'Workspace Owner',
            'email' => 'pelanggan@toko.id',
            'password' => 'password123',
        ]);
        $wsService->createWorkspace($customerOwner, 'Workspace Rahasia Pelanggan');

        $memberRoutes = [
            '/dashboard',
            '/studio',
            '/media',
            '/calendar',
            '/social-accounts',
            '/wordpress-sites',
            '/whatsapp-status',
            '/team',
            '/subscription',
            '/settings',
        ];

        $forbiddenLeaks = [
            'Panel Super Admin',
            'Mode Workspace',
            'Super Admin Console',
            'Super Admin (Owner)',
            '/super-admin',
        ];

        foreach ([$customerOwner, $teamAdmin] as $member) {
            foreach ($memberRoutes as $uri) {
                $response = $this->actingAs($member)->get($uri)->assertStatus(200);
                foreach ($forbiddenLeaks as $leak) {
                    $response->assertDontSee($leak, false);
                }
            }
        }

        // Guest hitting /super-admin then logging in as regular member must land on /dashboard, not /super-admin
        auth()->logout();
        $this->get('/super-admin')->assertRedirect(route('login'));
        $this->post('/login', [
            'email' => 'pelanggan@toko.id',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        // Super Admin can switch seamlessly in 1 login and only sees their own workspaces
        $this->actingAs($superAdmin)
            ->get(route('super-admin'))
            ->assertStatus(200)
            ->assertSee('Mode Workspace', false)
            ->assertSee('Preview', false);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Panel Super Admin', false)
            ->assertSee('Workspace Internal Admin', false)
            ->assertDontSee('Workspace Rahasia Pelanggan', false);
    }
}
