<x-layouts.app
    title="Subscription &amp; Billing"
    subtitle="Kelola paket berlangganan SaaS, pantau pemakaian kuota workspace, dan riwayat pembayaran."
    active="subscription"
>
    <div x-data="{ billingCycle: 'monthly', upgradeModal: false, selectedPlanId: '', selectedPlanName: '' }" class="space-y-5">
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
                    <p class="mt-2 text-xs text-[#7B7285]">
                        Perpanjangan berikutnya pada <strong class="text-[#2D2935]">{{ ($subscription?->renews_at ?? now()->addMonth())->timezone($workspace->timezone)->format('d M Y') }}</strong>
                        ({{ $currentPlan?->formatMonthlyPrice() ?? 'Rp 349.000' }}/bulan).
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('subscription.cancel') }}">
                        @csrf
                        <button type="submit" class="sf-btn-outline">Batalkan Langganan</button>
                    </form>
                </div>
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
                                <button type="button" @click="selectedPlanId = '{{ $plan['id'] }}'; selectedPlanName = '{{ $plan['name'] }}'; upgradeModal = true" class="sf-btn-outline w-full">Pilih {{ $plan['name'] }}</button>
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
                <p class="text-[#7B7285]">Anda akan mengubah paket workspace <strong class="text-[#2D2935]">{{ $workspace->name }}</strong> ke paket <strong class="text-[#8264AD]" x-text="selectedPlanName"></strong>.</p>
                <div class="rounded-xl bg-[#F5F3F8] p-4 text-xs text-[#2D2935]">
                    Kuota workspace (akun sosmed, situs WordPress, anggota, penyimpanan, &amp; kredit AI) akan langsung diperbarui.
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="upgradeModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary">Aktifkan Paket Ini</button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts.app>
