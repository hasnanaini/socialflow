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
                        <button type="button" @click="showPassword = !showPassword" class="shrink-0 px-2.5 text-[11px] font-semibold text-[#5B4082] cursor-pointer">
                            <span x-text="showPassword ? 'Tutup' : 'Lihat'"></span>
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
