<x-layouts.auth title="Daftar Akun & Workspace">
    <div x-data="{ showPassword: false, submitting: false }">
        <div class="mb-5">
            <span class="inline-flex items-center rounded-full bg-[#EFEBF6] px-2.5 py-0.5 text-[11px] font-semibold text-[#5B4082]">Gratis Uji Coba 14 Hari</span>
            <h1 class="mt-2 text-[21px] font-bold tracking-tight text-[#1E1B24]">Buat Akun SocialFlow</h1>
            <p class="mt-1 text-[13px] leading-relaxed text-[#564E63]">Siapkan workspace pertama Anda dalam hitungan detik.</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-[#DC2626]/35 bg-[#FEE2E2] px-3.5 py-2.5 text-xs font-semibold text-[#DC2626]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" @submit="submitting = true" class="space-y-3.5">
            @csrf

            <div>
                <label for="name" class="mb-1 block text-[13px] font-semibold text-[#1E1B24]">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required class="sf-input h-10" placeholder="Contoh: Raka Pratama">
            </div>

            <div>
                <label for="email" class="mb-1 block text-[13px] font-semibold text-[#1E1B24]">Email Kerja</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="sf-input h-10" placeholder="nama@brand.id">
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="workspace_name" class="mb-1 block text-[13px] font-semibold text-[#1E1B24]">Nama Workspace</label>
                    <input id="workspace_name" name="workspace_name" type="text" value="{{ old('workspace_name') }}" required class="sf-input h-10" placeholder="Kopi Nusantara">
                </div>
                <div>
                    <label for="timezone" class="mb-1 block text-[13px] font-semibold text-[#1E1B24]">Zona Waktu</label>
                    <select id="timezone" name="timezone" class="sf-input h-10">
                        <option value="Asia/Jakarta" @selected(old('timezone', 'Asia/Jakarta') === 'Asia/Jakarta')>Asia/Jakarta (WIB)</option>
                        <option value="Asia/Makassar" @selected(old('timezone') === 'Asia/Makassar')>Asia/Makassar (WITA)</option>
                        <option value="Asia/Jayapura" @selected(old('timezone') === 'Asia/Jayapura')>Asia/Jayapura (WIT)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="password" class="mb-1 block text-[13px] font-semibold text-[#1E1B24]">Kata Sandi</label>
                    <div class="flex h-10 items-center rounded-lg border border-[#C6BBD7] bg-white focus-within:border-[#8264AD] focus-within:ring-3 focus-within:ring-[#8264AD]/15">
                        <input id="password" name="password" :type="showPassword ? 'text' : 'password'" required class="h-full w-full bg-transparent px-3 text-[13px] font-medium text-[#1E1B24] placeholder-[#8C829C] focus:outline-none" placeholder="Min. 8 karakter">
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                            :title="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                            class="flex h-full w-9 shrink-0 items-center justify-center text-[#655C75] transition hover:text-[#1E1B24] cursor-pointer"
                        >
                            <svg x-show="!showPassword" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="showPassword" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.584 10.587a2 2 0 0 0 2.828 2.826"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A9.77 9.77 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 0 1-1.67 3.042M6.228 6.228A9.97 9.97 0 0 0 2.458 12c1.274 4.057 5.064 7 9.542 7a9.8 9.8 0 0 0 4.072-.88"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1 block text-[13px] font-semibold text-[#1E1B24]">Ulangi Kata Sandi</label>
                    <input id="password_confirmation" name="password_confirmation" :type="showPassword ? 'text' : 'password'" required class="sf-input h-10" placeholder="Konfirmasi sandi">
                </div>
            </div>

            <button
                type="submit"
                :disabled="submitting"
                class="h-10 w-full rounded-lg bg-[#F06930] px-4 text-[13.5px] font-semibold text-white shadow-xs transition hover:bg-[#DC5921] focus:outline-none focus:ring-3 focus:ring-[#F06930]/25 disabled:opacity-60 cursor-pointer"
            >
                <span x-text="submitting ? 'Membuat Akun...' : 'Daftar & Buat Workspace'">Daftar &amp; Buat Workspace</span>
            </button>
        </form>

        <div class="mt-5 border-t border-[#E5DFEE] pt-4 text-center text-[13px] text-[#564E63]">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-[#6F5299] hover:text-[#5B4082] hover:underline">Masuk di sini</a>
        </div>
    </div>
</x-layouts.auth>
