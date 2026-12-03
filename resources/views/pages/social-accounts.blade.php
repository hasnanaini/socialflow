<x-layouts.app
    title="Social Accounts"
    subtitle="Hubungkan akun media sosial secara resmi dan aman tanpa pernah menyimpan kata sandi Anda."
    active="social-accounts"
>
    @php
        $attentionAccounts = array_values(array_filter(
            $accounts,
            fn (array $acc): bool => in_array($acc['status'], ['needs_reauth', 'expiring'], true)
        ));
        $usedCount = $accountsCount ?? count($accounts);
        $limitCount = $accountsLimit ?? 15;
        $planLabel = $planName ?? 'Pro';
        $quotaReached = $usedCount >= $limitCount;
    @endphp

    <div
        x-data="{
            connectModal: false,
            connectPlatform: 'instagram',
            connectPlatformName: 'Instagram',
            openConnect(platform, name) {
                this.connectPlatform = platform;
                this.connectPlatformName = name;
                this.connectModal = true;
            }
        }"
        class="space-y-6"
    >
        {{-- Attention Alert for Expiring / Disconnected Accounts --}}
        @if (count($attentionAccounts) > 0)
            <div class="flex flex-col gap-3 rounded-xl border border-[#F59E0B]/50 bg-[#FEF3C7]/75 p-4 text-xs text-[#92400E] sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-2.5">
                    <svg class="mt-0.5 h-4.5 w-4.5 shrink-0 text-[#F59E0B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.1 19h13.8c1.5 0 2.5-1.7 1.7-3L13.7 4c-.7-1.3-2.7-1.3-3.4 0L3.4 16c-.8 1.3.2 3 1.7 3z"/></svg>
                    <div>
                        <p class="font-bold">{{ count($attentionAccounts) }} akun perlu disambungkan ulang agar jadwal tidak terhenti</p>
                        <p class="mt-0.5">
                            @foreach ($attentionAccounts as $idx => $att)
                                {{ $idx > 0 ? ' • ' : '' }}<strong>{{ $att['platform_name'] }}</strong> ({{ $att['handle'] }})
                            @endforeach
                        </p>
                    </div>
                </div>
                <form method="POST" action="{{ $attentionAccounts[0]['refresh_url'] }}">
                    @csrf
                    <button type="submit" class="sf-btn-primary self-start sm:self-auto shrink-0">Sambungkan Ulang</button>
                </form>
            </div>
        @endif

        {{-- Security Banner --}}
        <div class="sf-card flex flex-col gap-3 border-l-4 border-l-[#8264AD] p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#EFEBF6] text-[#8264AD]">
                    <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2l7 4v6c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-4z"/></svg>
                </div>
                <div>
                    <p class="text-sm font-bold text-[#2D2935]">Autentikasi OAuth Resmi &amp; Aman</p>
                    <p class="mt-0.5 text-xs text-[#7B7285]">Anda cukup login lewat halaman resmi Instagram/Threads/Facebook/TikTok/YouTube/LinkedIn. Seluruh token akses dienkripsi di database workspace.</p>
                </div>
            </div>
            <span class="self-start sm:self-auto shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $quotaReached ? 'bg-[#FEE2E2] text-[#DC2626]' : 'bg-[#EFEBF6] text-[#5B4082]' }}">Kuota Paket {{ $planLabel }}: {{ $usedCount }} / {{ $limitCount }} Akun</span>
        </div>

        {{-- Connected Accounts --}}
        <div class="space-y-3">
            <h2 class="text-sm font-bold text-[#2D2935]">Akun yang Sudah Terpasang</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($accounts as $acc)
                    <div class="sf-card p-4 flex flex-col justify-between gap-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-ui.platform-badge :platform="$acc['platform']" :label="$acc['platform_name']" />
                            <x-ui.status-badge :status="$acc['status_label']" />
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="break-words text-sm font-bold text-[#2D2935]">{{ $acc['handle'] }}</p>
                                @if (! ($acc['is_real_oauth'] ?? false) && in_array($acc['platform'], ['instagram', 'facebook'], true))
                                    <span class="rounded-full bg-[#FEF3C7] px-2 py-0.5 text-[10px] font-semibold text-[#B45309]">Belum OAuth Nyata</span>
                                @endif
                            </div>
                            <p class="text-xs text-[#7B7285]">{{ $acc['account_type'] }}</p>
                        </div>

                        <div class="rounded-xl bg-[#F5F3F8] p-3 text-xs space-y-1">
                            <div class="flex flex-wrap justify-between gap-2"><span class="text-[#7B7285]">Status Izin Akses</span><strong class="text-[#2D2935]">{{ $acc['token_expires'] }}</strong></div>
                            <div class="flex flex-wrap justify-between gap-2"><span class="text-[#7B7285]">Terakhir Dicek</span><span class="text-[#2D2935]">{{ $acc['last_sync'] }}</span></div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                            @if (! $acc['api_ready'])
                                <span class="rounded-lg bg-[#F5F3F8] px-2.5 py-1.5 text-xs font-medium text-[#7B7285]">Belum Tersedia (Menunggu Izin Platform)</span>
                            @else
                                @if (! empty($acc['oauth_reconnect_url']))
                                    <a href="{{ $acc['oauth_reconnect_url'] }}" class="{{ (in_array($acc['status'], ['needs_reauth', 'expiring'], true) || ! ($acc['is_real_oauth'] ?? false)) ? 'sf-btn-primary' : 'sf-btn-outline' }}">
                                        {{ (in_array($acc['status'], ['needs_reauth', 'expiring'], true) || ! ($acc['is_real_oauth'] ?? false)) ? 'Hubungkan via OAuth Meta' : 'Perbarui Izin OAuth' }}
                                    </a>
                                @else
                                    <form method="POST" action="{{ $acc['refresh_url'] }}">
                                        @csrf
                                        <button type="submit" class="{{ in_array($acc['status'], ['needs_reauth', 'expiring'], true) ? 'sf-btn-primary' : 'sf-btn-outline' }}">
                                            {{ in_array($acc['status'], ['needs_reauth', 'expiring'], true) ? 'Sambungkan Ulang' : 'Perbarui Izin' }}
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ $acc['destroy_url'] }}" onsubmit="return confirm('Putuskan koneksi akun {{ $acc['handle'] }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="sf-btn-outline text-[#DC2626]">Putuskan</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="sf-card col-span-full p-6 text-center text-xs text-[#7B7285]">
                        Belum ada akun sosial media terhubung di workspace ini.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Tambah Koneksi Baru --}}
        <div class="sf-card p-5 space-y-4">
            <div>
                <h2 class="text-sm font-bold text-[#2D2935]">Tambah Akun Sosial Media Baru</h2>
                <p class="text-xs text-[#7B7285]">Platform yang belum memiliki izin/kredensial API resmi di server ditampilkan secara jujur sebagai Belum Aktif.</p>
            </div>
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($connectors as $conn)
                    <div class="flex flex-col justify-between gap-3 rounded-xl border border-[#DED6EC] p-4 {{ $conn['api_active'] ? 'bg-white' : 'bg-[#F5F3F8]/70' }}">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-ui.platform-badge :platform="$conn['platform']" :label="$conn['name']" />
                                @if (($conn['oauth_mode'] ?? 'manual') === 'meta')
                                    @if ($conn['oauth_configured'] ?? false)
                                        <span class="rounded-full bg-[#DCFCE7] px-2 py-0.5 text-[10px] font-bold text-[#16A34A]">OAuth Meta Aktif</span>
                                    @else
                                        <span class="rounded-full bg-[#FEF3C7] px-2 py-0.5 text-[10px] font-bold text-[#B45309]">Perlu App ID Meta</span>
                                    @endif
                                @elseif ($conn['api_active'])
                                    <span class="rounded-full bg-[#DCFCE7] px-2 py-0.5 text-[10px] font-bold text-[#16A34A]">Siap OAuth</span>
                                @else
                                    <span class="rounded-full bg-[#F5F3F8] px-2 py-0.5 text-[10px] font-bold text-[#7B7285] ring-1 ring-[#DED6EC]">Belum Aktif</span>
                                @endif
                            </div>
                            <p class="mt-2.5 text-[11px] font-semibold text-[#5B4082]">{{ $conn['auth_method'] }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-[#7B7285]">{{ $conn['note'] }}</p>
                        </div>
                        <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                            @if (($conn['oauth_mode'] ?? 'manual') === 'meta')
                                @if (! ($conn['oauth_configured'] ?? false))
                                    @if (auth()->user()?->isSuperAdmin())
                                        <a
                                            href="{{ route('super-admin', ['tab' => 'presets']) }}"
                                            class="sf-btn-tonal"
                                        >Atur Meta App ID</a>
                                    @else
                                        <span class="rounded-lg border border-dashed border-[#DED6EC] bg-[#F5F3F8] px-2.5 py-1.5 text-[11px] font-semibold text-[#7B7285]">Menunggu Setup Admin</span>
                                    @endif
                                @elseif ($quotaReached)
                                    <button
                                        type="button"
                                        @click="showToast('Kuota akun media sosial paket {{ $planLabel }} ({{ $limitCount }} akun) sudah penuh.')"
                                        class="sf-btn-outline text-[#DC2626]"
                                    >Kuota Penuh</button>
                                @else
                                    <a
                                        href="{{ $conn['oauth_url'] }}"
                                        class="sf-btn-primary"
                                    >+ Hubungkan {{ $conn['name'] }} (OAuth)</a>
                                @endif
                            @elseif ($conn['api_active'])
                                @if ($quotaReached)
                                    <button
                                        type="button"
                                        @click="showToast('Kuota akun media sosial paket {{ $planLabel }} ({{ $limitCount }} akun) sudah penuh.')"
                                        class="sf-btn-outline text-[#DC2626]"
                                    >Kuota Penuh</button>
                                @else
                                    <button
                                        type="button"
                                        @click="openConnect(@js($conn['platform']), @js($conn['name']))"
                                        class="sf-btn-tonal"
                                    >+ Hubungkan {{ $conn['name'] }}</button>
                                @endif
                            @else
                                <span class="rounded-lg border border-dashed border-[#DED6EC] bg-[#F5F3F8] px-2.5 py-1.5 text-[11px] font-semibold text-[#7B7285]">Integrasi Belum Aktif</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Modal Hubungkan Akun Media Sosial --}}
        <x-ui.modal name="connectModal" title="Hubungkan Akun Media Sosial">
            <form method="POST" action="{{ route('social-accounts.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="platform" x-model="connectPlatform">
                <div class="rounded-xl bg-[#F5F3F8] p-3 text-xs text-[#5B4082]">
                    Menghubungkan akun <strong x-text="connectPlatformName"></strong> ke workspace aktif (sisa slot: {{ max(0, $limitCount - $usedCount) }} akun).
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Username / Handle / Nama Halaman</label>
                    <input type="text" name="handle" required placeholder="Contoh: @brandanda.id" class="sf-input">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Tipe Akun (Opsional)</label>
                    <input type="text" name="account_type" placeholder="Contoh: Business Creator / Page" class="sf-input">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="connectModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary">Simpan &amp; Hubungkan</button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts.app>
