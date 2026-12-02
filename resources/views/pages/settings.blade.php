<x-layouts.app
    title="Settings"
    subtitle="Atur nama workspace, jam tayang default, preferensi asisten AI, profil, dan keamanan akun."
    active="settings"
>
    <div x-data="{ tab: 'workspace' }" class="space-y-5">
        <div class="sf-card inline-flex flex-wrap gap-1 p-1.5">
            @foreach ([
                'workspace' => 'Pengaturan Workspace',
                'ai' => 'Asisten AI (Opsional)',
                'profile' => 'Profil & Kata Sandi',
                'sessions' => 'Sesi Perangkat',
                'activity' => 'Activity Log',
            ] as $k => $lbl)
                <button
                    type="button"
                    @click="tab = '{{ $k }}'"
                    :class="tab === '{{ $k }}' ? 'bg-[#8264AD] text-white' : 'text-[#7B7285] hover:bg-[#F5F3F8]'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer"
                >{{ $lbl }}</button>
            @endforeach
        </div>

        {{-- Workspace Settings --}}
        <form x-show="tab === 'workspace'" method="POST" action="{{ route('settings.workspace.update') }}" class="sf-card max-w-2xl p-5 space-y-4">
            @csrf
            @method('PATCH')
            <h2 class="text-sm font-bold text-[#2D2935]">Identitas & Zona Waktu Workspace</h2>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Nama Workspace</label>
                <input type="text" name="name" value="{{ $workspace->name }}" required class="sf-input">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Zona Waktu Workspace</label>
                <select name="timezone" class="sf-input">
                    <option value="Asia/Jakarta" @selected($workspace->timezone === 'Asia/Jakarta')>Asia/Jakarta (WIB / UTC+7)</option>
                    <option value="Asia/Makassar" @selected($workspace->timezone === 'Asia/Makassar')>Asia/Makassar (WITA / UTC+8)</option>
                    <option value="Asia/Jayapura" @selected($workspace->timezone === 'Asia/Jayapura')>Asia/Jayapura (WIT / UTC+9)</option>
                </select>
                <p class="mt-1 text-[11px] text-[#7B7285]">Semua jadwal di Kalender dan antrean publikasi memakai zona waktu ini.</p>
            </div>
            <div class="pt-1">
                <button type="submit" class="sf-btn-primary">Simpan Perubahan</button>
            </div>
        </form>

        {{-- Optional AI & Brand Voice Settings --}}
        <form x-show="tab === 'ai'" x-cloak method="POST" action="{{ route('settings.ai.update') }}" class="sf-card max-w-2xl p-5 space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <h2 class="text-sm font-bold text-[#2D2935]">Preferensi Asisten AI &amp; Brand Voice (Opsional)</h2>
                <p class="mt-0.5 text-xs text-[#7B7285]">Bantuan AI bersifat opsional. Anda bisa mematikan tombol AI kapan saja jika ingin menulis 100% manual.</p>
            </div>

            <label class="flex items-start gap-2.5 rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/70 p-3.5 text-xs">
                <input type="checkbox" name="ai_assist_enabled" value="1" @checked($workspace->ai_assist_enabled) class="mt-0.5 h-4 w-4 accent-[#8264AD]">
                <span>
                    <strong class="block text-[#2D2935]">Tampilkan tombol bantuan AI di Content Studio &amp; Media Library</strong>
                    <span class="text-[#7B7285]">Menampilkan tombol "Bantu Tulis AI" dan "Buat Gambar AI" saat membuat konten.</span>
                </span>
            </label>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Gaya Bahasa Default Brand Voice</label>
                <select name="brand_voice_tone" class="sf-input">
                    @foreach (['Ramah & Profesional', 'Santai & Komunikatif', 'Formal Korporat', 'Storytelling Edukatif'] as $tone)
                        <option value="{{ $tone }}" @selected($workspace->brand_voice_tone === $tone)>{{ $tone }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Deskripsi Singkat Brand &amp; Produk</label>
                <textarea rows="3" name="brand_description" class="sf-input">{{ $workspace->brand_description }}</textarea>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Kata yang Dihindari AI</label>
                <input type="text" name="brand_avoid_words" value="{{ $workspace->brand_avoid_words }}" class="sf-input">
            </div>

            <div class="pt-1">
                <button type="submit" class="sf-btn-primary">Simpan Preferensi AI</button>
            </div>
        </form>

        {{-- Profile & Security --}}
        <form x-show="tab === 'profile'" x-cloak method="POST" action="{{ route('settings.profile.update') }}" class="sf-card max-w-2xl p-5 space-y-4">
            @csrf
            @method('PATCH')
            <h2 class="text-sm font-bold text-[#2D2935]">Profil Pengguna &amp; Keamanan Akun</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ $user->name }}" required class="sf-input">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Email</label>
                    <input type="email" name="email" value="{{ $user->email }}" required class="sf-input">
                </div>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Kata Sandi Baru (Opsional)</label>
                <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah" class="sf-input">
            </div>
            <div class="pt-1">
                <button type="submit" class="sf-btn-primary">Perbarui Profil</button>
            </div>
        </form>

        {{-- Active Sessions --}}
        <div x-show="tab === 'sessions'" x-cloak class="sf-card max-w-3xl p-5 space-y-4">
            <div>
                <h2 class="text-sm font-bold text-[#2D2935]">Manajemen Sesi Aktif</h2>
                <p class="mt-0.5 text-xs text-[#7B7285]">Daftar perangkat yang sedang masuk ke akun Anda.</p>
            </div>
            <div class="space-y-3">
                @foreach ($sessions as $sess)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#DED6EC] p-3.5 text-xs">
                        <div>
                            <p class="font-bold text-[#2D2935]">{{ $sess['device'] }}</p>
                            <p class="mt-0.5 text-[#7B7285]">{{ $sess['ip'] }} • {{ $sess['last'] }}</p>
                        </div>
                        @if ($sess['current'])
                            <span class="rounded-full bg-[#DCFCE7] px-2.5 py-0.5 text-[11px] font-semibold text-[#16A34A]">Perangkat Ini</span>
                        @else
                            <span class="rounded-full bg-[#F5F3F8] px-2.5 py-0.5 text-[11px] font-semibold text-[#7B7285]">Sesi Tersimpan</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Activity Log --}}
        <div x-show="tab === 'activity'" x-cloak class="sf-card overflow-hidden">
            <div class="border-b border-[#DED6EC]/70 px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#2D2935]">Activity Log Workspace (Riwayat Aktivitas)</h2>
                <p class="mt-0.5 text-xs text-[#7B7285]">Catatan perubahan penting yang dilakukan anggota tim di workspace ini.</p>
            </div>
            <div class="divide-y divide-[#DED6EC]/60">
                @forelse ($activityLogs as $log)
                    <div class="flex flex-col gap-1 px-5 py-3.5 text-xs sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-bold text-[#2D2935]">{{ $log['action'] }}</p>
                            <p class="text-[#7B7285]">{{ $log['actor'] }} — {{ $log['detail'] }}</p>
                        </div>
                        <span class="shrink-0 font-mono text-[11px] text-[#7B7285]">{{ $log['time'] }}</span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-center text-xs text-[#7B7285]">Belum ada catatan aktivitas di workspace ini.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>
