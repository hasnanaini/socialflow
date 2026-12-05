<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Penghapusan Data Pengguna — SocialFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F5F3F8] text-[#2D2935] antialiased">
    <header class="border-b border-[#DED6EC] bg-white">
        <div class="mx-auto flex max-w-4xl items-center justify-between px-5 py-4">
            <a href="{{ route('login') }}" class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#8264AD] text-white font-bold">SF</span>
                <span class="text-base font-bold text-[#2D2935]">SocialFlow</span>
            </a>
            <div class="flex items-center gap-4 text-xs font-semibold text-[#5B4082]">
                <a href="{{ route('legal.privacy') }}" class="hover:underline">Kebijakan Privasi</a>
                <a href="{{ route('legal.terms') }}" class="hover:underline">Syarat &amp; Ketentuan</a>
                <a href="{{ route('login') }}" class="sf-btn-primary">Masuk</a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-5 py-8">
        <div class="sf-card space-y-6 p-6 sm:p-8 text-sm leading-relaxed text-[#4A4356]">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#8264AD]">Kepatuhan Meta Platform</p>
                <h1 class="mt-1 text-2xl font-bold text-[#2D2935]">Instruksi &amp; Status Penghapusan Data</h1>
            </div>

            @if (! empty($code))
                <div class="rounded-xl border border-[#16A34A]/40 bg-[#DCFCE7] p-4 text-xs text-[#166534] space-y-1">
                    <p class="font-bold">Permintaan Penghapusan Data Telah Diproses</p>
                    <p>Token OAuth dan koneksi akun Meta terkait telah dihapus dari sistem SocialFlow.</p>
                    <p>Kode Konfirmasi: <strong class="font-mono">{{ $code }}</strong></p>
                </div>
            @endif

            <section class="space-y-2">
                <h2 class="text-base font-bold text-[#2D2935]">Cara Menghapus Data Akun Media Sosial dari SocialFlow</h2>
                <ol class="list-decimal space-y-2 pl-5">
                    <li>Masuk ke dashboard SocialFlow Anda → buka menu <strong>Akun Sosmed</strong> → klik <strong>Putuskan</strong> pada akun Instagram atau Facebook yang ingin dihapus.</li>
                    <li>Atau melalui akun Facebook Anda: buka <strong>Pengaturan &amp; Privasi → Pengaturan → Aplikasi dan Situs Web</strong> → pilih <strong>SocialFlow</strong> → klik <strong>Hapus</strong>, lalu klik <strong>Kirim Permintaan Penghapusan Data</strong>.</li>
                    <li>Sistem kami secara otomatis menerima callback dari Meta dan menghapus token akses beserta ID akun terkait.</li>
                </ol>
            </section>

            <section class="space-y-1 border-t border-[#DED6EC] pt-4 text-xs text-[#7B7285]">
                <p>Untuk penghapusan seluruh data workspace secara permanen, hubungi Admin via WhatsApp: <strong>+{{ $billingConfig['whatsapp_number'] ?? '6281234567890' }}</strong>.</p>
            </section>
        </div>
    </main>
</body>
</html>
