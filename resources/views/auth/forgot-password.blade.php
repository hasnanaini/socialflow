<x-layouts.auth title="Lupa Kata Sandi">
    <div x-data="{ submitting: false }">
        <div class="mb-5">
            <h1 class="text-[21px] font-bold tracking-tight text-[#1E1B24]">Reset Kata Sandi</h1>
            <p class="mt-1 text-[13px] leading-relaxed text-[#564E63]">Masukkan email terdaftar untuk menerima tautan pengaturan ulang kata sandi.</p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-xl border border-[#16A34A]/35 bg-[#DCFCE7] p-3.5 text-xs font-semibold text-[#166534]">
                {{ session('status') }}
            </div>
        @endif

        @error('email')
            <div class="mb-4 rounded-xl border border-[#DC2626]/35 bg-[#FEE2E2] p-3.5 text-xs font-semibold text-[#DC2626]">
                {{ $message }}
            </div>
        @enderror

        <form method="POST" action="{{ route('password.email') }}" @submit="submitting = true" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-[13px] font-semibold text-[#1E1B24]">Email Terdaftar</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="sf-input h-10" placeholder="admin@socialflow.id">
            </div>

            <button
                type="submit"
                :disabled="submitting"
                class="h-10 w-full rounded-lg bg-[#F06930] px-4 text-[13.5px] font-semibold text-white shadow-xs transition hover:bg-[#DC5921] focus:outline-none focus:ring-3 focus:ring-[#F06930]/25 disabled:opacity-60 cursor-pointer"
            >
                <span x-text="submitting ? 'Mengirim...' : 'Kirim Tautan Reset'">Kirim Tautan Reset</span>
            </button>
        </form>

        <div class="mt-5 border-t border-[#E5DFEE] pt-4 text-center text-[13px]">
            <a href="{{ route('login') }}" class="font-semibold text-[#6F5299] hover:text-[#5B4082] hover:underline">← Kembali ke halaman masuk</a>
        </div>
    </div>
</x-layouts.auth>
