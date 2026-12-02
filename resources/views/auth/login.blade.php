<x-layouts.auth title="Masuk ke Akun">
    <div
        x-data="{
            email: @js(old('email', '')),
            password: '',
            showPassword: false,
            submitting: false,
            fillDemo(e, p) {
                this.email = e;
                this.password = p;
            }
        }"
    >
        <div class="mb-6">
            <h1 class="text-xl font-bold tracking-tight text-[#1E1B24]">Masuk ke SocialFlow</h1>
            <p class="mt-1 text-[13px] text-[#564E63]">Masuk untuk mengakses workspace Anda.</p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-xl border border-[#16A34A]/35 bg-[#DCFCE7] px-3.5 py-2.5 text-xs font-semibold text-[#166534]">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-[#DC2626]/35 bg-[#FEE2E2] px-3.5 py-2.5 text-xs font-semibold text-[#DC2626]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" @submit="submitting = true" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-[13px] font-semibold text-[#1E1B24]">Email</label>
                <div class="flex h-10 items-center rounded-lg border border-[#C6BBD7] bg-white transition hover:border-[#9E8FB5] focus-within:border-[#8264AD] focus-within:ring-3 focus-within:ring-[#8264AD]/15">
                    <span class="flex w-10 shrink-0 items-center justify-center text-[#655C75]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><rect x="3" y="5" width="18" height="14" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6"/></svg>
                    </span>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        x-model="email"
                        autocomplete="email"
                        required
                        class="h-full w-full bg-transparent pr-3.5 text-[13.5px] font-medium text-[#1E1B24] placeholder-[#8C829C] focus:outline-none"
                        placeholder="admin@socialflow.id"
                    >
                </div>
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <label for="password" class="block text-[13px] font-semibold text-[#1E1B24]">Kata Sandi</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#6F5299] hover:text-[#5B4082] hover:underline">Lupa sandi?</a>
                </div>
                <div class="flex h-10 items-center rounded-lg border border-[#C6BBD7] bg-white transition hover:border-[#9E8FB5] focus-within:border-[#8264AD] focus-within:ring-3 focus-within:ring-[#8264AD]/15">
                    <span class="flex w-10 shrink-0 items-center justify-center text-[#655C75]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><rect x="4" y="11" width="16" height="10" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </span>
                    <input
                        id="password"
                        name="password"
                        :type="showPassword ? 'text' : 'password'"
                        x-model="password"
                        autocomplete="current-password"
                        required
                        class="h-full w-full bg-transparent pr-2 text-[13.5px] font-medium text-[#1E1B24] placeholder-[#8C829C] focus:outline-none"
                        placeholder="Masukkan kata sandi"
                    >
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        class="shrink-0 px-3 text-xs font-semibold text-[#5B4082] hover:text-[#1E1B24] cursor-pointer"
                    >
                        <span x-text="showPassword ? 'Tutup' : 'Lihat'"></span>
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-[13px] font-medium text-[#4A4356]">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-[#C6BBD7] accent-[#8264AD]">
                <span>Ingat saya</span>
            </label>

            <button
                type="submit"
                :disabled="submitting"
                class="h-10 w-full rounded-lg bg-[#F06930] px-4 text-[13.5px] font-semibold text-white shadow-xs transition hover:bg-[#DC5921] focus:outline-none focus:ring-3 focus:ring-[#F06930]/25 disabled:opacity-60 cursor-pointer"
            >
                <span x-text="submitting ? 'Memverifikasi...' : 'Masuk'">Masuk</span>
            </button>
        </form>

        <div class="mt-6 border-t border-[#E5DFEE] pt-4 text-center space-y-2">
            <p class="text-[13px] text-[#564E63]">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-[#6F5299] hover:text-[#5B4082] hover:underline">Daftar sekarang</a>
            </p>
            <p class="text-[11px] text-[#6E657C]">
                Isi akun demo:
                <button type="button" @click="fillDemo('admin@socialflow.id', 'password123')" class="font-semibold text-[#6F5299] hover:underline cursor-pointer">Super Admin (Owner)</button>
            </p>
        </div>
    </div>
</x-layouts.auth>
