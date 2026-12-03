@php
    $billing = $billingConfig ?? [
        'bank_name' => 'Bank BCA',
        'account_number' => '1234567890',
        'account_holder' => 'PT SocialFlow Indonesia',
        'qris_url' => null,
        'whatsapp_number' => '6281234567890',
        'instructions' => 'Transfer sesuai nominal invoice ke rekening atau QRIS di atas, lalu kirim bukti transfer ke WhatsApp Admin agar paket segera diaktifkan.',
    ];
    $pending = $pendingPayment ?? null;
    $waNumber = preg_replace('/\D+/', '', $billing['whatsapp_number'] ?? '') ?: '6281234567890';
    $isFreeCurrent = ($currentPlan?->slug ?? 'pro') === 'free';
@endphp

<x-layouts.app
    title="Subscription &amp; Billing"
    subtitle="Kelola paket berlangganan SaaS, pantau pemakaian kuota workspace, dan riwayat pembayaran."
    active="subscription"
>
    <div
        x-data="{
            billingCycle: 'monthly',
            upgradeModal: false,
            selectedPlanId: '',
            selectedPlanSlug: '',
            selectedPlanName: '',
            selectedMonthlyFormatted: '',
            selectedAnnualTotalFormatted: '',
            openUpgrade(plan) {
                this.selectedPlanId = plan.id;
                this.selectedPlanSlug = plan.slug;
                this.selectedPlanName = plan.name;
                this.selectedMonthlyFormatted = plan.monthly_price;
                this.selectedAnnualTotalFormatted = plan.annual_total_formatted;
                this.upgradeModal = true;
            },
            copyText(text) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text);
                }
                showToast('Nomor rekening disalin: ' + text);
            }
        }"
        class="space-y-5"
    >
        {{-- Pending Manual Verification Banner --}}
        @if ($pending)
            @php
                $pendingWaText = rawurlencode(
                    "Halo Admin SocialFlow, saya sudah melakukan transfer untuk:\n"
                    ."• Invoice: {$pending->invoice_number}\n"
                    ."• Workspace: {$workspace->name}\n"
                    ."• Paket: {$pending->plan_name}\n"
                    ."• Nominal: {$pending->formattedAmount()}\n"
                    ."Mohon dibantu verifikasi dan aktivasi paketnya."
                );
            @endphp
            <div class="sf-card border-l-4 border-l-[#F59E0B] p-5 space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-[#FEF3C7] px-2.5 py-0.5 text-[11px] font-bold text-[#B45309]">Menunggu Verifikasi Pembayaran</span>
                            <span class="font-mono text-xs font-bold text-[#2D2935]">{{ $pending->invoice_number }}</span>
                        </div>
                        <h2 class="mt-2 text-base font-bold text-[#2D2935]">
                            Selesaikan Pembayaran untuk {{ $pending->plan_name }}
                        </h2>
                        <p class="mt-0.5 text-xs text-[#7B7285]">{{ $billing['instructions'] }}</p>
                    </div>
                    <div class="rounded-xl bg-[#EFEBF6] px-4 py-2.5 text-left sm:text-right shrink-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-[#5B4082]">Nominal Transfer</p>
                        <p class="mt-0.5 text-lg font-bold text-[#2D2935]">{{ $pending->formattedAmount() }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/70 p-4 text-xs space-y-2 {{ $billing['qris_url'] ? 'lg:col-span-8' : 'lg:col-span-12' }}">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-[#5B4082]">Tujuan Transfer Bank</p>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <div>
                                <p class="text-[#7B7285]">Nama Bank</p>
                                <p class="mt-0.5 font-bold text-[#2D2935]">{{ $billing['bank_name'] }}</p>
                            </div>
                            <div>
                                <p class="text-[#7B7285]">Nomor Rekening</p>
                                <div class="mt-0.5 flex items-center gap-2">
                                    <span class="font-mono font-bold text-[#2D2935]">{{ $billing['account_number'] }}</span>
                                    <button
                                        type="button"
                                        @click="copyText(@js($billing['account_number']))"
                                        class="rounded bg-white px-2 py-0.5 text-[11px] font-semibold text-[#8264AD] ring-1 ring-[#DED6EC] hover:bg-[#EFEBF6] cursor-pointer"
                                    >Salin</button>
                                </div>
                            </div>
                            <div>
                                <p class="text-[#7B7285]">Atas Nama</p>
                                <p class="mt-0.5 font-bold text-[#2D2935]">{{ $billing['account_holder'] }}</p>
                            </div>
                        </div>
                        @if ($pending->payer_name || $pending->transfer_note)
                            <div class="border-t border-[#DED6EC]/70 pt-2 text-[11px] text-[#7B7285]">
                                @if ($pending->payer_name)
                                    <span>Pengirim: <strong class="text-[#2D2935]">{{ $pending->payer_name }}</strong></span>
                                @endif
                                @if ($pending->transfer_note)
                                    <span class="ml-3">Catatan: <strong class="text-[#2D2935]">{{ $pending->transfer_note }}</strong></span>
                                @endif
                            </div>
                        @endif
                        <div class="pt-1">
                            <a
                                href="https://wa.me/{{ $waNumber }}?text={{ $pendingWaText }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="sf-btn-primary inline-flex"
                            >Konfirmasi Pembayaran via WhatsApp</a>
                        </div>
                    </div>

                    @if ($billing['qris_url'])
                        <div class="flex flex-col items-center justify-center rounded-xl border border-[#DED6EC] bg-white p-3 text-center lg:col-span-4">
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wide text-[#5B4082]">Scan QRIS</p>
                            <img src="{{ $billing['qris_url'] }}" alt="QRIS Pembayaran SocialFlow" class="max-h-44 rounded-lg border border-[#DED6EC] object-contain">
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Current Plan & Quotas --}}
        <div class="sf-card p-5">
            <div class="flex flex-col gap-3.5 border-b border-[#DED6EC]/70 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-[#EFEBF6] px-2.5 py-0.5 text-xs font-bold text-[#5B4082]">Paket Aktif: {{ $currentPlan?->name ?? 'Pro' }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ ($subscription?->status ?? 'active') === 'cancelled' ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#DCFCE7] text-[#16A34A]' }}">
                            {{ ($subscription?->status ?? 'active') === 'cancelled' ? 'Berakhir di Akhir Periode' : 'Berlangganan Aktif' }}
                        </span>
                    </div>
                    @if ($isFreeCurrent)
                        <p class="mt-2 text-xs text-[#7B7285]">
                            Paket Gratis — Aktif selamanya. Anda dapat mengajukan upgrade kapan saja melalui transfer manual.
                        </p>
                    @else
                        <p class="mt-2 text-xs text-[#7B7285]">
                            Masa aktif berlaku hingga <strong class="text-[#2D2935]">{{ ($subscription?->renews_at ?? now()->addMonth())->timezone($workspace->timezone)->format('d M Y') }}</strong>
                            ({{ $currentPlan?->formatMonthlyPrice() ?? 'Rp 349.000' }}/bulan). Jika tidak diperpanjang, workspace otomatis turun ke paket Free.
                        </p>
                    @endif
                </div>
                @if (! $isFreeCurrent)
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('subscription.cancel') }}">
                            @csrf
                            <button type="submit" class="sf-btn-outline">Batalkan Langganan</button>
                        </form>
                    </div>
                @endif
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($quotas as $q)
                    <div class="rounded-xl bg-[#F5F3F8] p-3.5">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-[#7B7285]">{{ $q['label'] }}</span>
                            <strong class="shrink-0 text-[#2D2935]">{{ $q['used'] }}</strong>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-white">
                            <div class="h-full rounded-full bg-[#8264AD]" style="width: {{ $q['pct'] }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Pricing Grid --}}
        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-sm font-bold text-[#2D2935]">Pilihan Paket SocialFlow</h2>
                <div class="inline-flex self-start rounded-lg border border-[#DED6EC] bg-white p-1">
                    <button type="button" @click="billingCycle = 'monthly'" :class="billingCycle === 'monthly' ? 'bg-[#8264AD] text-white' : 'text-[#7B7285]'" class="rounded-md px-3 py-1 text-xs font-semibold cursor-pointer">Bulanan</button>
                    <button type="button" @click="billingCycle = 'annual'" :class="billingCycle === 'annual' ? 'bg-[#8264AD] text-white' : 'text-[#7B7285]'" class="rounded-md px-3 py-1 text-xs font-semibold cursor-pointer">Tahunan (Hemat 20%)</button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                @foreach ($plans as $plan)
                    <div class="sf-card flex flex-col justify-between p-5 {{ $plan['current'] ? 'ring-2 ring-[#8264AD]' : '' }}">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-base font-bold text-[#2D2935]">{{ $plan['name'] }}</h3>
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold whitespace-nowrap {{ $plan['current'] ? 'bg-[#8264AD] text-white' : 'bg-[#EFEBF6] text-[#5B4082]' }}">{{ $plan['badge'] }}</span>
                            </div>
                            <p class="mt-3 text-xl font-bold text-[#2D2935]">
                                <span x-show="billingCycle === 'monthly'">{{ $plan['monthly_price'] }}</span>
                                <span x-show="billingCycle === 'annual'" x-cloak>{{ $plan['annual_price'] }}</span>
                                <span class="text-xs font-normal text-[#7B7285]">/bln</span>
                            </p>
                            <p class="mt-1.5 text-xs leading-relaxed text-[#7B7285]">{{ $plan['description'] }}</p>
                            <ul class="mt-4 space-y-2 border-t border-[#DED6EC]/60 pt-4 text-xs text-[#2D2935]">
                                @foreach ($plan['limits'] as $lim)
                                    <li class="flex items-center gap-2"><span class="font-bold text-[#16A34A]">✓</span> {{ $lim }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="mt-5 flex justify-end">
                            @if ($plan['current'])
                                <span class="w-full rounded-lg bg-[#EFEBF6] py-1.5 text-center text-xs font-semibold text-[#5B4082]">Paket Anda Saat Ini</span>
                            @else
                                <button type="button" @click="openUpgrade(@js($plan))" class="sf-btn-outline w-full">Pilih {{ $plan['name'] }}</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Payment History --}}
        <div class="sf-card overflow-hidden">
            <div class="border-b border-[#DED6EC]/70 px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#2D2935]">Riwayat Pembayaran</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F5F3F8] text-[11px] font-semibold uppercase text-[#7B7285]">
                        <tr>
                            <th class="px-5 py-2.5">Invoice</th>
                            <th class="px-4 py-2.5">Tanggal</th>
                            <th class="px-4 py-2.5">Paket</th>
                            <th class="px-4 py-2.5">Nominal</th>
                            <th class="px-4 py-2.5">Metode</th>
                            <th class="px-4 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DED6EC]/60">
                        @forelse ($payments as $pay)
                            <tr>
                                <td class="px-5 py-3 font-mono font-bold text-[#2D2935] whitespace-nowrap">{{ $pay['invoice'] }}</td>
                                <td class="px-4 py-3 text-[#7B7285] whitespace-nowrap">{{ $pay['date'] }}</td>
                                <td class="px-4 py-3 font-semibold text-[#2D2935]">{{ $pay['plan'] }}</td>
                                <td class="px-4 py-3 font-bold text-[#2D2935] whitespace-nowrap">{{ $pay['amount'] }}</td>
                                <td class="px-4 py-3 text-[#7B7285]">{{ $pay['method'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap"><x-ui.status-badge :status="$pay['status']" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-6 text-center text-xs text-[#7B7285]">Belum ada transaksi pembayaran tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-ui.modal name="upgradeModal" title="Konfirmasi Perubahan Paket">
            <form method="POST" action="{{ route('subscription.change-plan') }}" class="space-y-4 text-sm">
                @csrf
                <input type="hidden" name="plan_id" :value="selectedPlanId">
                <input type="hidden" name="billing_cycle" :value="billingCycle">
                <p class="text-[#7B7285]">
                    Anda akan mengajukan perubahan paket workspace <strong class="text-[#2D2935]">{{ $workspace->name }}</strong> ke paket <strong class="text-[#8264AD]" x-text="selectedPlanName"></strong>.
                </p>

                <template x-if="selectedPlanSlug !== 'free'">
                    <div class="space-y-3">
                        <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8] p-4 text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[#7B7285]">Nominal Tagihan</span>
                                <strong class="text-base text-[#2D2935]" x-text="billingCycle === 'annual' ? selectedAnnualTotalFormatted : selectedMonthlyFormatted"></strong>
                            </div>
                            <div class="border-t border-[#DED6EC]/70 pt-2 space-y-1 text-[#2D2935]">
                                <p><span class="text-[#7B7285]">Transfer Bank:</span> <strong>{{ $billing['bank_name'] }} — {{ $billing['account_number'] }}</strong></p>
                                <p><span class="text-[#7B7285]">Atas Nama:</span> <strong>{{ $billing['account_holder'] }}</strong></p>
                            </div>
                            @if ($billing['qris_url'])
                                <div class="pt-2 flex justify-center">
                                    <img src="{{ $billing['qris_url'] }}" alt="QRIS Pembayaran" class="max-h-36 rounded-lg border border-[#DED6EC] bg-white p-1">
                                </div>
                            @endif
                        </div>

                        <div class="space-y-2.5 text-xs">
                            <div>
                                <label class="mb-1 block font-semibold text-[#2D2935]">Nama Pengirim Rekening / E-Wallet (Opsional)</label>
                                <input type="text" name="payer_name" placeholder="Contoh: Budi Santoso" class="sf-input">
                            </div>
                            <div>
                                <label class="mb-1 block font-semibold text-[#2D2935]">Catatan Transfer (Opsional)</label>
                                <input type="text" name="transfer_note" placeholder="Contoh: Transfer BCA jam 09:15" class="sf-input">
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="selectedPlanSlug === 'free'">
                    <div class="rounded-xl bg-[#F5F3F8] p-4 text-xs text-[#2D2935]">
                        Workspace akan langsung beralih ke paket Free tanpa biaya.
                    </div>
                </template>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="upgradeModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary" x-text="selectedPlanSlug === 'free' ? 'Pindah ke Paket Free' : 'Buat Invoice &amp; Ajukan Aktivasi'"></button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts.app>
