<x-layouts.app
    title="WordPress Sites"
    subtitle="Hubungkan blog WordPress Anda agar bisa menulis dan menjadwalkan artikel langsung dari SocialFlow."
    active="wordpress-sites"
>
    <div x-data="{ addSiteModal: false }" class="space-y-5">
        <div class="sf-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-bold text-[#2D2935]">{{ $sitesCount }} dari {{ $sitesLimit }} Blog WordPress Terhubung (Paket {{ $planName }})</p>
                <p class="text-xs text-[#7B7285]">Kategori, tag, dan gambar utama artikel otomatis tersinkronisasi melalui WordPress REST API (HTTPS).</p>
            </div>
            <button type="button" @click="addSiteModal = true" class="sf-btn-primary self-start sm:self-auto">+ Hubungkan Website WordPress</button>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            @forelse ($sites as $site)
                <div class="sf-card p-5 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EFEBF6] text-[#8264AD]">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M5.5 9.5l3.2 8.5 3.3-8.5 3.3 8.5 3.2-8.5"/></svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-[#2D2935]">{{ $site['name'] }}</h3>
                                <p class="break-all text-xs font-medium text-[#8264AD]">{{ $site['url'] }}</p>
                            </div>
                        </div>
                        <x-ui.status-badge :status="$site['status_label']" />
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 rounded-xl bg-[#F5F3F8] p-3.5 text-xs sm:grid-cols-2">
                        <div><span class="block text-[#7B7285]">Metode Koneksi</span><strong class="text-[#2D2935]">{{ $site['auth_method'] }}</strong></div>
                        <div><span class="block text-[#7B7285]">Versi WP &amp; Username</span><strong class="text-[#2D2935]">WP {{ $site['wp_version'] }} • {{ $site['username'] }}</strong></div>
                        <div><span class="block text-[#7B7285]">Artikel Terpublikasi</span><strong class="text-[#2D2935]">{{ $site['published_count'] }} artikel</strong></div>
                        <div><span class="block text-[#7B7285]">Terakhir Dicek</span><strong class="text-[#2D2935]">{{ $site['last_checked'] }}</strong></div>
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-[#7B7285]">Kategori Blog</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($site['categories'] as $cat)
                                <span class="rounded-md bg-[#EFEBF6] px-2 py-0.5 text-xs font-medium text-[#5B4082]">{{ $cat }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-[#7B7285]">Tag Tersedia</p>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse ($site['tags'] as $tag)
                                <span class="rounded-md border border-[#DED6EC] bg-white px-2 py-0.5 text-[11px] text-[#7B7285]">#{{ $tag }}</span>
                            @empty
                                <span class="text-xs text-[#7B7285]">Akan tersinkron saat uji koneksi.</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 border-t border-[#DED6EC]/60 pt-3.5">
                        <form method="POST" action="{{ $site['test_url'] }}">
                            @csrf
                            <button type="submit" class="sf-btn-tonal">Uji Koneksi &amp; Sinkronkan</button>
                        </form>
                        <a href="{{ route('studio', ['mode' => 'wordpress', 'site' => $site['host']]) }}" class="sf-btn-primary">Tulis Artikel</a>
                        <form method="POST" action="{{ $site['destroy_url'] }}" class="ml-auto" onsubmit="return confirm('Putuskan koneksi {{ $site['name'] }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sf-btn-outline text-[#DC2626]">Putuskan</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="sf-card col-span-full p-8 text-center text-xs text-[#7B7285]">
                    Belum ada website WordPress terhubung. Klik <strong>+ Hubungkan Website WordPress</strong> untuk mulai.
                </div>
            @endforelse
        </div>

        <x-ui.modal name="addSiteModal" title="Hubungkan Website WordPress Baru">
            <form method="POST" action="{{ route('wordpress-sites.store') }}" class="space-y-4">
                @csrf
                <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8] p-3.5 text-xs space-y-1.5">
                    <p class="font-bold text-[#5B4082]">Cara Membuat Application Password (3 Langkah):</p>
                    <ol class="list-decimal pl-4 space-y-1 text-[#2D2935]">
                        <li>Masuk ke dashboard admin WordPress Anda (<strong>namadomain.com/wp-admin</strong>).</li>
                        <li>Buka menu <strong>Pengguna → Profil</strong>, lalu gulir ke bawah ke bagian <strong>Application Passwords</strong>.</li>
                        <li>Ketik nama <strong>SocialFlow</strong>, klik <strong>Add New</strong>, lalu salin kata sandi yang muncul ke kolom di bawah ini.</li>
                    </ol>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Nama Blog (Opsional)</label>
                    <input type="text" name="name" placeholder="Blog Bisnis Saya" class="sf-input">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Alamat Website (Harus HTTPS)</label>
                    <input type="url" name="url" required placeholder="https://blog.bisnisanda.id" class="sf-input">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Username Login WordPress</label>
                    <input type="text" name="username" required placeholder="editor_api" class="sf-input">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Application Password</label>
                    <input type="password" name="app_password" required placeholder="xxxx xxxx xxxx xxxx xxxx xxxx" class="sf-input font-mono">
                </div>
                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <button type="button" @click="addSiteModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary">Simpan Website</button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts.app>
