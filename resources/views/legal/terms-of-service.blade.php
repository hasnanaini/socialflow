<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Syarat &amp; Ketentuan — SocialFlow</title>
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
                <a href="{{ route('legal.data-deletion') }}" class="hover:underline">Penghapusan Data</a>
                <a href="{{ route('login') }}" class="sf-btn-primary">Masuk</a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-5 py-8">
        <div class="sf-card space-y-6 p-6 sm:p-8 text-sm leading-relaxed text-[#4A4356]">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#8264AD]">Dokumen Legal Resmi</p>
                <h1 class="mt-1 text-2xl font-bold text-[#2D2935]">Syarat &amp; Ketentuan Layanan SocialFlow</h1>
                <p class="mt-1 text-xs text-[#7B7285]">Terakhir diperbarui: {{ now()->format('d F Y') }}</p>
            </div>

            <section class="space-y-2">
                <h2 class="text-base font-bold text-[#2D2935]">1. Ruang Lingkup Layanan</h2>
                <p>SocialFlow menyediakan layanan penjadwalan konten, penyesuaian ukuran media, dan penerbitan ke platform media sosial serta website WordPress melalui API resmi masing-masing penyedia layanan.</p>
            </section>

            <section class="space-y-2">
                <h2 class="text-base font-bold text-[#2D2935]">2. Kepatuhan Kebijakan Platform</h2>
                <p>Pengguna bertanggung jawab penuh atas isi konten, hak cipta media, serta kepatuhan terhadap aturan komunitas Instagram, Facebook, TikTok, YouTube, LinkedIn, Threads, dan platform tujuan lainnya. Penggunaan spam atau otomatisasi yang melanggar ketentuan platform dilarang.</p>
            </section>

            <section class="space-y-2">
                <h2 class="text-base font-bold text-[#2D2935]">3. Paket Langganan &amp; Kuota</h2>
                <p>Setiap paket memiliki batas jumlah workspace, akun terhubung, anggota tim, penyimpanan media, dan kredit AI. Masa aktif paket berbayar mengikuti siklus bulanan atau tahunan yang telah diverifikasi.</p>
            </section>

            <section class="space-y-2">
                <h2 class="text-base font-bold text-[#2D2935]">4. Penghentian &amp; Penangguhan</h2>
                <p>Kami berhak menangguhkan workspace apabila ditemukan penyalahgunaan layanan, pelanggaran hukum, atau pelanggaran hak kekayaan intelektual.</p>
            </section>
        </div>
    </main>
</body>
</html>
