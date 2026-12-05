<x-layouts.auth title="Terima Undangan Workspace">
    <div class="space-y-5">
        @if (session('error'))
            <div class="rounded-xl border border-[#DC2626]/35 bg-[#FEE2E2] px-3.5 py-2.5 text-xs font-semibold text-[#DC2626]">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-[#DC2626]/35 bg-[#FEE2E2] px-3.5 py-2.5 text-xs font-semibold text-[#DC2626]">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($state === 'not_found')
            <div class="space-y-3 text-center">
                <h1 class="text-xl font-bold text-[#1E1B24]">Undangan Tidak Ditemukan</h1>
                <p class="text-xs leading-relaxed text-[#564E63]">Tautan undangan ini tidak valid atau sudah dibatalkan oleh pemilik workspace.</p>
                <a href="{{ route('login') }}" class="sf-btn-primary inline-flex">Ke Halaman Masuk</a>
            </div>
        @elseif ($state === 'already_used')
            <div class="space-y-3 text-center">
                <h1 class="text-xl font-bold text-[#1E1B24]">Undangan Sudah Digunakan</h1>
                <p class="text-xs leading-relaxed text-[#564E63]">Undangan untuk <strong>{{ $invitation->email }}</strong> sudah pernah diterima sebelumnya.</p>
                <a href="{{ route('login') }}" class="sf-btn-primary inline-flex">Masuk ke SocialFlow</a>
            </div>
        @elseif ($state === 'expired')
            <div class="space-y-3 text-center">
                <h1 class="text-xl font-bold text-[#1E1B24]">Undangan Kedaluwarsa</h1>
                <p class="text-xs leading-relaxed text-[#564E63]">Masa berlaku undangan untuk <strong>{{ $invitation->email }}</strong> sudah berakhir. Minta pemilik workspace mengirim undangan baru.</p>
                <a href="{{ route('login') }}" class="sf-btn-primary inline-flex">Ke Halaman Masuk</a>
            </div>
        @else
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#8264AD]">Undangan Tim Workspace</p>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-[#1E1B24]">Gabung ke {{ $invitation->workspace->name }}</h1>
                <p class="mt-1 text-xs leading-relaxed text-[#564E63]">
                    Anda diundang oleh <strong>{{ $invitation->inviter?->name ?? 'Pemilik Workspace' }}</strong> untuk bergabung sebagai <strong class="text-[#5B4082]">{{ $invitation->role }}</strong>.
                </p>
            </div>

            <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8] p-3.5 text-xs space-y-1">
                <p><span class="text-[#7B7285]">Email Undangan:</span> <strong class="text-[#2D2935]">{{ $invitation->email }}</strong></p>
                <p><span class="text-[#7B7285]">Peran (Role):</span> <strong class="text-[#5B4082]">{{ $invitation->role }}</strong></p>
            </div>

            @if ($authUser)
                @if (strcasecmp($authUser->email, $invitation->email) === 0)
                    <form method="POST" action="{{ route('invitations.accept', $token) }}" class="space-y-4">
                        @csrf
                        <p class="text-xs text-[#564E63]">Anda sedang masuk sebagai <strong>{{ $authUser->email }}</strong>. Klik tombol di bawah untuk langsung bergabung.</p>
                        <button type="submit" class="sf-btn-primary w-full justify-center">Terima &amp; Gabung Workspace</button>
                    </form>
                @else
                    <div class="space-y-3 rounded-xl border border-[#F59E0B]/40 bg-[#FEF3C7]/70 p-3.5 text-xs text-[#92400E]">
                        <p>Anda sedang masuk menggunakan <strong>{{ $authUser->email }}</strong>, sedangkan undangan ini ditujukan untuk <strong>{{ $invitation->email }}</strong>.</p>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="sf-btn-primary w-full justify-center">Keluar Sesi Saat Ini</button>
                        </form>
                    </div>
                @endif
            @elseif ($existingUser)
                <form method="POST" action="{{ route('invitations.accept', $token) }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-[#564E63]">Email <strong>{{ $invitation->email }}</strong> sudah terdaftar. Masukkan kata sandi Anda untuk masuk &amp; bergabung.</p>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#1E1B24]">Kata Sandi</label>
                        <input type="password" name="password" required class="sf-input h-10" placeholder="Masukkan kata sandi akun Anda">
                    </div>
                    <button type="submit" class="sf-btn-primary w-full justify-center">Masuk &amp; Gabung Workspace</button>
                </form>
            @else
                <form method="POST" action="{{ route('invitations.accept', $token) }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1E1B24]">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="sf-input h-10" placeholder="Contoh: Hana Design">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1E1B24]">Buat Kata Sandi</label>
                        <input type="password" name="password" required class="sf-input h-10" placeholder="Minimal 8 karakter">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1E1B24]">Ulangi Kata Sandi</label>
                        <input type="password" name="password_confirmation" required class="sf-input h-10" placeholder="Ketik ulang kata sandi">
                    </div>
                    <button type="submit" class="sf-btn-primary w-full justify-center">Buat Akun &amp; Gabung Workspace</button>
                </form>
            @endif
        @endif
    </div>
</x-layouts.auth>
