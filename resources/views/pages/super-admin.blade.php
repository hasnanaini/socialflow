@php
    $pendingPayments = $pendingPaymentsCount ?? 0;
    $paymentsList = $payments ?? [];
    $billing = $billingConfig ?? [
        'bank_name' => 'Bank BCA',
        'account_number' => '1234567890',
        'account_holder' => 'PT SocialFlow Indonesia',
        'qris_url' => null,
        'whatsapp_number' => '6281234567890',
        'instructions' => 'Transfer sesuai nominal invoice ke rekening atau QRIS di atas.',
    ];
    $activeCount = $activeWorkspacesCount ?? count($workspaces);
    $inactiveCount = $inactiveWorkspacesCount ?? 0;
    $revenueFormatted = $monthlyPaidRevenueFormatted ?? 'Rp 0';
    $cronStatus = $cronLastHeartbeat ?? 'Belum pernah dijalankan';
    $allowedTabs = ['overview', 'payments', 'workspaces', 'billing', 'plans', 'presets', 'ai', 'logs'];
    $requestedTab = session('admin_tab') ?? request()->query('tab');
    $initialTab = in_array($requestedTab, $allowedTabs, true)
        ? $requestedTab
        : ($pendingPayments > 0 ? 'payments' : 'overview');
@endphp

<x-layouts.super-admin
    title="Panel Super Admin"
    subtitle="Kontrol pemilik platform SaaS: verifikasi pembayaran manual, aktivasi workspace pelanggan, rekening/QRIS, batas kuota, &amp; cron."
    :pending-payments-count="$pendingPayments"
    :initial-tab="$initialTab"
>
    <div
        x-data="{
            addPresetModal: false,
            editWorkspaceModal: false,
            editWs: { id: '', name: '', plan_id: '', billing_cycle: 'monthly', is_active: true, action_url: '' },
            openWorkspaceModal(ws) {
                this.editWs = {
                    id: ws.id,
                    name: ws.name,
                    plan_id: ws.plan_id || '',
                    billing_cycle: ws.billing_cycle || 'monthly',
                    is_active: !!ws.is_active,
                    action_url: ws.subscription_url
                };
                this.editWorkspaceModal = true;
            }
        }"
        class="space-y-5"
    >

        {{-- Overview --}}
        <div x-show="adminTab === 'overview'" class="space-y-4">
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
                <x-ui.stat-card label="Workspace Aktif / Nonaktif" value="{{ $activeCount }} / {{ $inactiveCount }}" hint="Total {{ $workspacesTotal }} workspace terdaftar" />
                <x-ui.stat-card label="Menunggu Verifikasi Bayar" value="{{ $pendingPayments }} Invoice" hint="Transfer manual menunggu persetujuan" accent="{{ $pendingPayments > 0 ? 'warning' : 'success' }}" />
                <x-ui.stat-card label="Pemasukan Lunas Bulan Ini" :value="$revenueFormatted" hint="Estimasi MRR aktif: {{ $mrrFormatted }}" accent="success" />
                <x-ui.stat-card label="Job Antrean Database" value="{{ $pendingJobsCount }} Pending" hint="Terakhir Cron: {{ $cronStatus }}" />
            </div>
        </div>

        {{-- Payments Verification --}}
        <div x-show="adminTab === 'payments'" x-cloak class="sf-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#DED6EC]/70 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-bold text-[#2D2935]">Verifikasi Pembayaran Manual &amp; Riwayat Invoice</h2>
                    <p class="text-xs text-[#7B7285]">Setujui transfer yang sudah masuk mutasi untuk langsung mengaktifkan paket pelanggan.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F5F3F8] text-[11px] font-semibold uppercase text-[#7B7285]">
                        <tr>
                            <th class="px-5 py-2.5">Invoice &amp; Tanggal</th>
                            <th class="px-4 py-2.5">Workspace / Owner</th>
                            <th class="px-4 py-2.5">Paket &amp; Nominal</th>
                            <th class="px-4 py-2.5">Info Pengirim</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-5 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DED6EC]/60">
                        @forelse ($paymentsList as $pay)
                            <tr>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="font-mono font-bold text-[#2D2935]">{{ $pay['invoice_number'] }}</p>
                                    <p class="text-[11px] text-[#7B7285]">{{ $pay['created_at'] }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-[#2D2935]">{{ $pay['workspace_name'] }}</p>
                                    <p class="text-[11px] text-[#7B7285]">{{ $pay['owner_email'] }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-semibold text-[#5B4082]">{{ $pay['plan_name'] }}</p>
                                    <p class="font-bold text-[#2D2935]">{{ $pay['amount_formatted'] }}</p>
                                </td>
                                <td class="px-4 py-3 text-[#7B7285]">
                                    <p>{{ $pay['payer_name'] ?: '-' }}</p>
                                    @if ($pay['transfer_note'])
                                        <p class="text-[11px]">{{ $pay['transfer_note'] }}</p>
                                    @endif
                                    @if ($pay['admin_note'])
                                        <p class="text-[11px] text-[#DC2626]">Admin: {{ $pay['admin_note'] }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <x-ui.status-badge :status="$pay['status']" />
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    @if ($pay['status'] === 'Menunggu Verifikasi')
                                        <div class="inline-flex items-center gap-1.5">
                                            <form method="POST" action="{{ $pay['approve_url'] }}">
                                                @csrf
                                                <button type="submit" class="sf-btn-primary px-2.5 py-1 text-[11px]">Setujui &amp; Aktifkan</button>
                                            </form>
                                            <form method="POST" action="{{ $pay['reject_url'] }}">
                                                @csrf
                                                <button type="submit" class="sf-btn-outline px-2.5 py-1 text-[11px] text-[#DC2626]">Tolak</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-[#7B7285]">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-6 text-center text-xs text-[#7B7285]">Belum ada invoice pembayaran tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Workspaces Management --}}
        <div x-show="adminTab === 'workspaces'" x-cloak class="sf-card overflow-hidden">
            <div class="border-b border-[#DED6EC]/70 px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#2D2935]">Daftar Workspace Pelanggan &amp; Kontrol Aktivasi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F5F3F8] text-[11px] font-semibold uppercase text-[#7B7285]">
                        <tr>
                            <th class="px-5 py-2.5">Workspace &amp; Pemilik</th>
                            <th class="px-4 py-2.5">Paket &amp; Masa Aktif</th>
                            <th class="px-4 py-2.5">Zona Waktu</th>
                            <th class="px-4 py-2.5">Anggota / Akun</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-5 py-2.5 text-right">Kontrol</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DED6EC]/60">
                        @foreach ($workspaces as $ws)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-bold text-[#2D2935]">{{ $ws['name'] }}</p>
                                    @if (! empty($ws['owner_email']))
                                        <p class="text-[11px] text-[#7B7285]">{{ $ws['owner_name'] ?? '-' }} • {{ $ws['owner_email'] }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-semibold text-[#5B4082]">{{ $ws['plan'] }}</p>
                                    <p class="text-[11px] text-[#7B7285]">s/d {{ $ws['renews_at_label'] ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-[#7B7285]">{{ $ws['timezone'] }}</td>
                                <td class="px-4 py-3 text-[#2D2935]">{{ $ws['members_count'] }} anggota • {{ $ws['accounts_count'] }} akun</td>
                                <td class="px-4 py-3">
                                    <x-ui.status-badge :status="$ws['is_active'] ? 'Aktif' : 'Nonaktif'" />
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if (! empty($ws['subscription_url']))
                                            <button type="button" @click="openWorkspaceModal(@js($ws))" class="sf-btn-tonal px-2.5 py-1 text-[11px]">Atur Paket</button>
                                        @endif
                                        @if (! empty($ws['toggle_url']))
                                            <form method="POST" action="{{ $ws['toggle_url'] }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="sf-btn-outline px-2.5 py-1 text-[11px] {{ $ws['is_active'] ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">
                                                    {{ $ws['is_active'] ? 'Tangguhkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Billing Settings (Rekening & QRIS) --}}
        <div x-show="adminTab === 'billing'" x-cloak class="sf-card max-w-3xl p-5 space-y-4">
            <div>
                <h2 class="text-sm font-bold text-[#2D2935]">Pengaturan Rekening Bank, QRIS &amp; Kontak WhatsApp</h2>
                <p class="mt-0.5 text-xs text-[#7B7285]">Informasi ini tampil langsung di halaman Paket &amp; Kuota pelanggan saat mengajukan upgrade manual.</p>
            </div>
            <form method="POST" action="{{ route('super-admin.billing-settings.update') }}" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                @method('PATCH')
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold text-[#2D2935]">Nama Bank / E-Wallet</label>
                        <input type="text" name="bank_name" value="{{ $billing['bank_name'] }}" required class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-[#2D2935]">Nomor Rekening</label>
                        <input type="text" name="account_number" value="{{ $billing['account_number'] }}" required class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-[#2D2935]">Atas Nama Pemilik Rekening</label>
                        <input type="text" name="account_holder" value="{{ $billing['account_holder'] }}" required class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-[#2D2935]">Nomor WhatsApp Konfirmasi (Format 628...)</label>
                        <input type="text" name="whatsapp_number" value="{{ $billing['whatsapp_number'] }}" required class="sf-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-[#2D2935]">Instruksi Transfer untuk Pelanggan</label>
                    <textarea rows="2" name="instructions" required class="sf-input">{{ $billing['instructions'] }}</textarea>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 items-start">
                    <div>
                        <label class="mb-1 block font-semibold text-[#2D2935]">Unggah Gambar QRIS (Opsional, PNG/JPG/WebP maks 4 MB)</label>
                        <input type="file" name="qris_image" accept="image/png,image/jpeg,image/webp" class="sf-input">
                        @if ($billing['qris_url'])
                            <label class="mt-2 inline-flex items-center gap-2 text-[#DC2626]">
                                <input type="checkbox" name="remove_qris" value="1">
                                <span>Hapus gambar QRIS saat ini</span>
                            </label>
                        @endif
                    </div>
                    @if ($billing['qris_url'])
                        <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8] p-3 text-center">
                            <p class="mb-2 text-[11px] font-semibold text-[#5B4082]">Preview QRIS Aktif</p>
                            <img src="{{ $billing['qris_url'] }}" alt="QRIS Aktif" class="mx-auto max-h-40 rounded-lg bg-white p-1">
                        </div>
                    @endif
                </div>
                <div class="pt-1">
                    <button type="submit" class="sf-btn-primary">Simpan Rekening &amp; QRIS</button>
                </div>
            </form>
        </div>

        {{-- Plan Limits Editor --}}
        <div x-show="adminTab === 'plans'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            @foreach ($plans as $plan)
                <form method="POST" action="{{ route('super-admin.plans.update', $plan['id']) }}" class="sf-card flex flex-col justify-between gap-4 p-4">
                    @csrf
                    @method('PATCH')
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-[#2D2935]">{{ $plan['name'] }}</h3>
                            <span class="text-xs font-bold text-[#8264AD]">{{ $plan['monthly_price'] }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Maks Workspace</label>
                                <input type="number" name="max_workspaces" value="{{ $plan['max_workspaces'] ?? 5 }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Maks Sosmed</label>
                                <input type="number" name="max_social_accounts" value="{{ $plan['max_social_accounts'] }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Maks WordPress</label>
                                <input type="number" name="max_wordpress_sites" value="{{ $plan['max_wordpress_sites'] }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Maks Anggota</label>
                                <input type="number" name="max_members" value="{{ $plan['max_members'] }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Storage (MB)</label>
                                <input type="number" name="max_storage_mb" value="{{ $plan['max_storage_mb'] ?? 20480 }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Kredit AI Teks</label>
                                <input type="number" name="max_ai_text_credits" value="{{ $plan['max_ai_text_credits'] }}" class="sf-input text-xs">
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="sf-btn-tonal">Simpan Batas Kuota</button>
                    </div>
                </form>
            @endforeach
        </div>

        {{-- 12 Platform Presets & Meta Developer API --}}
        <div x-show="adminTab === 'presets'" x-cloak class="space-y-5">
            {{-- Meta Developer API Settings (Instagram & Facebook OAuth) --}}
            @php
                $meta = $metaConfig ?? ['app_id' => '', 'secret_masked' => null, 'graph_version' => 'v22.0', 'configured' => false, 'redirect_uri' => route('oauth.meta.callback')];
            @endphp
            <div class="sf-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#2D2935]">Integrasi Meta Developer API (Instagram &amp; Facebook OAuth)</h2>
                        <p class="text-xs text-[#7B7285]">Masukkan App ID dan App Secret dari Meta for Developers agar seluruh workspace bisa login OAuth resmi &amp; auto-post ke Instagram/Facebook.</p>
                    </div>
                    @if ($meta['configured'])
                        <span class="rounded-full bg-[#DCFCE7] px-2.5 py-1 text-[11px] font-bold text-[#16A34A]">Aktif &amp; Siap OAuth</span>
                    @else
                        <span class="rounded-full bg-[#FEF3C7] px-2.5 py-1 text-[11px] font-bold text-[#B45309]">Belum Dikonfigurasi</span>
                    @endif
                </div>

                <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/70 p-3.5 text-xs space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-[#5B4082]">Valid OAuth Redirect URI (salin ke Meta Developer → Facebook Login → Settings):</span>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText(@js($meta['redirect_uri'])); showToast('Redirect URI disalin ke clipboard.')"
                            class="sf-btn-sm"
                        >Salin URI</button>
                    </div>
                    <code class="block break-all rounded-lg border border-[#DED6EC] bg-white px-3 py-2 font-mono text-[11px] text-[#2D2935]">{{ $meta['redirect_uri'] }}</code>

                    <div class="grid grid-cols-1 gap-2 pt-1 md:grid-cols-3">
                        <div class="rounded-lg border border-[#DED6EC] bg-white px-3 py-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase text-[#7B7285]">Privacy Policy URL</span>
                                <button type="button" @click="navigator.clipboard?.writeText(@js(route('legal.privacy'))); showToast('Privacy Policy URL disalin.')" class="text-[10px] font-semibold text-[#8264AD] hover:underline cursor-pointer">Salin</button>
                            </div>
                            <code class="mt-0.5 block truncate font-mono text-[10px] text-[#2D2935]">{{ route('legal.privacy') }}</code>
                        </div>
                        <div class="rounded-lg border border-[#DED6EC] bg-white px-3 py-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase text-[#7B7285]">Terms of Service URL</span>
                                <button type="button" @click="navigator.clipboard?.writeText(@js(route('legal.terms'))); showToast('Terms of Service URL disalin.')" class="text-[10px] font-semibold text-[#8264AD] hover:underline cursor-pointer">Salin</button>
                            </div>
                            <code class="mt-0.5 block truncate font-mono text-[10px] text-[#2D2935]">{{ route('legal.terms') }}</code>
                        </div>
                        <div class="rounded-lg border border-[#DED6EC] bg-white px-3 py-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase text-[#7B7285]">Data Deletion Callback</span>
                                <button type="button" @click="navigator.clipboard?.writeText(@js(route('webhooks.meta.data-deletion'))); showToast('Data Deletion URL disalin.')" class="text-[10px] font-semibold text-[#8264AD] hover:underline cursor-pointer">Salin</button>
                            </div>
                            <code class="mt-0.5 block truncate font-mono text-[10px] text-[#2D2935]">{{ route('webhooks.meta.data-deletion') }}</code>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('super-admin.meta-settings.update') }}" class="space-y-3.5 text-xs">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 gap-3.5 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block font-semibold text-[#2D2935]">Meta App ID</label>
                            <input
                                type="text"
                                name="meta_app_id"
                                value="{{ old('meta_app_id', $meta['app_id']) }}"
                                placeholder="Contoh: 123456789012345"
                                class="sf-input"
                            >
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-[#2D2935]">
                                Meta App Secret
                                @if ($meta['secret_masked'])
                                    <span class="font-normal text-[#16A34A]">(Tersimpan: {{ $meta['secret_masked'] }})</span>
                                @endif
                            </label>
                            <input
                                type="password"
                                name="meta_app_secret"
                                autocomplete="new-password"
                                placeholder="{{ $meta['secret_masked'] ? 'Kosongkan jika tidak mengubah secret' : 'Masukkan App Secret dari Meta' }}"
                                class="sf-input"
                            >
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-[#2D2935]">Versi Graph API</label>
                            <input
                                type="text"
                                name="meta_graph_version"
                                value="{{ old('meta_graph_version', $meta['graph_version']) }}"
                                required
                                placeholder="v22.0"
                                class="sf-input font-mono"
                            >
                        </div>
                    </div>

                    @if ($meta['secret_masked'])
                        <label class="inline-flex items-center gap-2 text-[#DC2626] cursor-pointer">
                            <input type="checkbox" name="clear_meta_secret" value="1">
                            <span>Hapus App Secret tersimpan</span>
                        </label>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <p class="text-[11px] text-[#7B7285]">App Secret dienkripsi di database. Domain aplikasi (`APP_URL`) wajib memakai HTTPS publik agar Meta dapat menarik media saat auto-post.</p>
                        <button type="submit" class="sf-btn-primary">Simpan Kredensial Meta</button>
                    </div>
                </form>
            </div>

            <div class="sf-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#DED6EC]/70 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-[#2D2935]">Konfigurasi Preset Gambar &amp; Video</h2>
                        <p class="text-xs text-[#7B7285]">Preset tersimpan dinamis di database agar dapat diperbarui tanpa deploy ulang kode.</p>
                    </div>
                    <button type="button" @click="addPresetModal = true" class="sf-btn-primary">+ Tambah Preset</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#F5F3F8] text-[11px] font-semibold uppercase text-[#7B7285]">
                            <tr>
                                <th class="px-5 py-2.5">Platform &amp; Format</th>
                                <th class="px-4 py-2.5">Resolusi</th>
                                <th class="px-4 py-2.5">Rasio</th>
                                <th class="px-4 py-2.5">Jenis &amp; Maks File</th>
                                <th class="px-4 py-2.5">Safe Zone</th>
                                <th class="px-5 py-2.5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DED6EC]/60">
                            @foreach ($presets as $pr)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-[#2D2935]">{{ $pr['platform_label'] }} — {{ $pr['format'] }}</td>
                                    <td class="px-4 py-3 font-mono whitespace-nowrap">{{ $pr['width'] }} × {{ $pr['height'] }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $pr['ratio'] }}</td>
                                    <td class="px-4 py-3 text-[#7B7285] whitespace-nowrap">{{ $pr['media_type'] }} • {{ $pr['max_size'] }}</td>
                                    <td class="px-4 py-3 text-[#7B7285]">{{ $pr['safe_zone'] }}</td>
                                    <td class="px-5 py-3 text-right"><x-ui.status-badge :status="$pr['active'] ? 'Aktif' : 'Nonaktif'" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Otak AI & Kredit --}}
        <div x-show="adminTab === 'ai'" x-cloak class="space-y-5">
            <div class="sf-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#2D2935]">Kebijakan Global Asisten AI Opsional</h2>
                        <p class="text-xs text-[#7B7285]">Bantuan AI bersifat opsional dan tetap berjalan mulus secara manual jika kuota habis.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3 text-xs">
                    <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-3.5">
                        <strong class="block text-[#2D2935]">Bantuan AI Teks</strong>
                        <span class="text-[#7B7285]">Caption sosial media &amp; kerangka artikel WordPress SEO.</span>
                    </div>
                    <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-3.5">
                        <strong class="block text-[#2D2935]">Generate Gambar AI</strong>
                        <span class="text-[#7B7285]">Tercatat di tabel ai_generations &amp; usage_records per workspace.</span>
                    </div>
                    <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-3.5">
                        <strong class="block text-[#2D2935]">Mode Manual Penuh</strong>
                        <span class="text-[#7B7285]">Workspace tetap berfungsi normal 100% tanpa API AI eksternal.</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- System & Cron Logs --}}
        <div x-show="adminTab === 'logs'" x-cloak class="sf-card p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-[#2D2935]">Log Eksekusi Antrean &amp; Publikasi Database</h2>
                <span class="rounded-full bg-[#EFEBF6] px-2.5 py-1 text-[11px] font-semibold text-[#5B4082]">
                    Heartbeat Cron: {{ $cronStatus }}
                </span>
            </div>
            <div class="rounded-xl bg-[#2D2935] p-4 font-mono text-xs text-white/90 space-y-1.5 overflow-x-auto">
                @forelse ($recentLogs ?? [] as $rlog)
                    <p>
                        <span class="text-[#16A34A]">[{{ $rlog->created_at?->format('Y-m-d H:i:s') }}]</span>
                        <span class="text-[#F59E0B]">[{{ $rlog->scheduledPost?->job_code ?? 'JOB' }}]</span>
                        {{ $rlog->status }} — {{ $rlog->message }}
                    </p>
                @empty
                    <p>Belum ada log eksekusi antrean.</p>
                @endforelse
            </div>
        </div>

        {{-- Modal Atur Paket & Masa Aktif Workspace --}}
        <x-ui.modal name="editWorkspaceModal" title="Atur Paket &amp; Aktivasi Workspace">
            <form method="POST" :action="editWs.action_url" class="space-y-4 text-xs">
                @csrf
                @method('PATCH')
                <div class="rounded-xl bg-[#F5F3F8] p-3">
                    Workspace: <strong class="text-[#2D2935]" x-text="editWs.name"></strong>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold text-[#2D2935]">Pilih Paket</label>
                        <select name="plan_id" x-model="editWs.plan_id" required class="sf-input">
                            @foreach ($plans as $planOption)
                                <option value="{{ $planOption['id'] }}">{{ $planOption['name'] }} ({{ $planOption['monthly_price'] }}/bln)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-[#2D2935]">Siklus Tagihan</label>
                        <select name="billing_cycle" x-model="editWs.billing_cycle" class="sf-input">
                            <option value="monthly">Bulanan</option>
                            <option value="annual">Tahunan</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-[#2D2935]">Durasi Masa Aktif (Hari, abaikan untuk Free)</label>
                    <input type="number" name="duration_days" value="30" min="1" max="730" class="sf-input">
                </div>
                <div class="space-y-2 pt-1">
                    <label class="flex items-center gap-2 text-[#2D2935]">
                        <input type="checkbox" name="is_active" value="1" x-model="editWs.is_active">
                        <span>Workspace dalam status Aktif</span>
                    </label>
                    <label class="flex items-center gap-2 text-[#2D2935]">
                        <input type="checkbox" name="record_payment" value="1" checked>
                        <span>Catat transaksi Lunas di riwayat pembayaran (untuk paket berbayar)</span>
                    </label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editWorkspaceModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary">Simpan &amp; Terapkan</button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal name="addPresetModal" title="Tambah Preset Ukuran Platform">
            <form method="POST" action="{{ route('super-admin.presets.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold">Platform</label>
                        <select name="platform" class="sf-input">
                            <option value="instagram">Instagram</option>
                            <option value="facebook">Facebook</option>
                            <option value="tiktok">TikTok</option>
                            <option value="youtube">YouTube</option>
                            <option value="linkedin">LinkedIn</option>
                            <option value="threads">Threads</option>
                            <option value="wordpress">WordPress</option>
                            <option value="whatsapp">WhatsApp</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Nama Format</label>
                        <input type="text" name="format" required placeholder="Carousel Slide" class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Lebar (px)</label>
                        <input type="number" name="width" required value="1080" class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Tinggi (px)</label>
                        <input type="number" name="height" required value="1350" class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Rasio</label>
                        <input type="text" name="ratio" required value="4:5" class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Maks File (MB)</label>
                        <input type="number" name="max_size_mb" required value="8" class="sf-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Jenis Media</label>
                    <input type="text" name="media_type" required value="Gambar" class="sf-input">
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Catatan Safe Zone</label>
                    <input type="text" name="safe_zone" placeholder="Margin 60px semua sisi" class="sf-input">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addPresetModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary">Simpan Preset</button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts.super-admin>
