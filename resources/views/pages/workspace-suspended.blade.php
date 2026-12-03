@php
    $waNumber = preg_replace('/\D+/', '', $billingConfig['whatsapp_number'] ?? '') ?: '6281234567890';
    $waMessage = rawurlencode("Halo Admin SocialFlow, mohon bantuan aktivasi kembali workspace \"{$workspace->name}\".");
@endphp

<x-layouts.auth title="Workspace Nonaktif">
    <div class="space-y-4">
        <div class="inline-flex items-center gap-2 rounded-full bg-[#FEE2E2] px-3 py-1 text-xs font-bold text-[#DC2626]">
            <span class="h-2 w-2 rounded-full bg-[#DC2626]"></span>
            Workspace Nonaktif / Ditangguhkan
        </div>

        <div>
            <h1 class="text-xl font-bold tracking-tight text-[#1E1B24]">Akses Workspace Dihentikan Sementara</h1>
            <p class="mt-1.5 text-[13px] leading-relaxed text-[#564E63]">
                Workspace <strong class="text-[#1E1B24]">{{ $workspace->name }}</strong> saat ini berstatus nonaktif. Silakan hubungi Admin untuk aktivasi ulang atau cek status pembayaran Anda.
            </p>
        </div>

        <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8] p-4 text-xs space-y-1.5 text-[#2D2935]">
            <p><span class="text-[#7B7285]">Bank Tujuan:</span> <strong>{{ $billingConfig['bank_name'] }} — {{ $billingConfig['account_number'] }}</strong></p>
            <p><span class="text-[#7B7285]">Atas Nama:</span> <strong>{{ $billingConfig['account_holder'] }}</strong></p>
            <p><span class="text-[#7B7285]">WhatsApp Admin:</span> <strong>+{{ $waNumber }}</strong></p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 pt-1">
            <a
                href="https://wa.me/{{ $waNumber }}?text={{ $waMessage }}"
                target="_blank"
                rel="noopener noreferrer"
                class="sf-btn-primary"
            >Hubungi Admin via WhatsApp</a>
            <a href="{{ route('subscription') }}" class="sf-btn-outline">Cek Paket &amp; Tagihan</a>
        </div>

        <div class="border-t border-[#DED6EC]/70 pt-3">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-xs font-semibold text-[#7B7285] hover:text-[#1E1B24] cursor-pointer">
                    Keluar dari Akun
                </button>
            </form>
        </div>
    </div>
</x-layouts.auth>
