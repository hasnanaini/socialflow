<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kebijakan Privasi — SocialFlow</title>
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
                <a href="{{ route('legal.terms') }}" class="hover:underline">Syarat &amp; Ketentuan</a>
                <a href="{{ route('legal.data-deletion') }}" class="hover:underline">Penghapusan Data</a>
                <a href="{{ route('login') }}" class="sf-btn-primary">Masuk</a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-5 py-8">
        <div class="sf-card space-y-6 p-6 sm:p-8 text-sm leading-relaxed text-[#4A4356]">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#8264AD]">Dokumen Legal Resmi</p>
                <h1 class="mt-1 text-2xl font-bold text-[#2D2935]">Kebijakan Privasi SocialFlow</h1>
                <p class="mt-1 text-xs text-[#7B7285]">Terakhir diperbarui: {{ now()->format('d F Y') }}</p>
            </div>

            <section class="space-y-2">
                <h2 class="text-base font-bold text-[#2D2935]">1. Data yang Kami Kumpulkan</h2>
                <p>SocialFlow mengumpulkan data akun yang Anda daftarkan (nama, email kerja, nama workspace, dan zona waktu), berkas media yang Anda unggah ke Galeri Media workspace, serta jadwal publikasi konten.</p>
            </section>

            <section class="space-y-2">
                <h2 class="text-base font-bold text-[#2D2935]">2. Integrasi OAuth Meta (Instagram &amp; Facebook) dan API Resmi</h2>
                <p>Saat Anda menghubungkan akun Instagram Business/Creator atau Facebook Page melalui Meta OAuth 2.0, SocialFlow <strong>tidak pernah meminta atau menyimpan kata sandi akun media sosial Anda</strong>. Kami hanya menyimpan token akses resmi, ID akun/halaman publik, dan nama akun secara terenkripsi di database untuk keperluan penjadwalan dan penerbitan konten sesuai izin yang Anda berikan.</p>
            </section>

            <section class="space-y-2">
                <h2 class="text-base font-bold text-[#2D2935]">3. Penggunaan &amp; Keamanan Data</h2>
                <p>Setiap workspace dipisahkan secara ketat (multi-tenant isolation). Data media dan jadwal konten tidak dibagikan kepada pengguna di luar workspace Anda, dan pengiriman media ke server Meta hanya menggunakan URL bertanda tangan sementara (signed URL) dengan masa berlaku singkat.</p>
            </section>

            <section class="space-y-2">
                <h2 class="text-base font-bold text-[#2D2935]">4. Hak Penghapusan Data</h2>
                <p>Anda dapat memutuskan koneksi akun media sosial kapan saja dari menu <strong>Akun Sosmed</strong> di dalam dashboard, mencabut izin langsung dari pengaturan Aplikasi &amp; Situs Web di akun Facebook/Instagram Anda, atau mengikuti panduan pada halaman <a href="{{ route('legal.data-deletion') }}" class="font-semibold text-[#8264AD] underline">Instruksi Penghapusan Data</a>.</p>
            </section>

            <section class="space-y-1 border-t border-[#DED6EC] pt-4 text-xs text-[#7B7285]">
                <p>Pertanyaan privasi dapat menghubungi pengelola platform via WhatsApp: <strong>+{{ $billingConfig['whatsapp_number'] ?? '6281234567890' }}</strong>.</p>
            </section>
        </div>
    </main>
</body>
</html>
