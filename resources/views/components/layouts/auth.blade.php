@props(['title' => 'Masuk'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — SocialFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#EFEAF6] text-[#1E1B24] antialiased">
    <div class="flex min-h-screen items-center justify-center p-4 sm:p-6 lg:p-10">
        <div class="grid w-full max-w-[840px] grid-cols-1 overflow-hidden rounded-2xl border border-[#CFC5DF] bg-white shadow-[0_14px_36px_-8px_rgba(30,27,36,0.12)] lg:grid-cols-12">
            {{-- Left Brand Panel: Clean Primary Purple #8264AD --}}
            <div class="hidden flex-col justify-between bg-[#8264AD] p-9 text-white lg:col-span-5 lg:flex">
                <div>
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-[#8264AD] shadow-xs">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H9M17 7v8"/>
                                <circle cx="7" cy="17" r="2.5" fill="#F06930" stroke="none"/>
                            </svg>
                        </div>
                        <span class="text-lg font-bold tracking-tight text-white">SocialFlow</span>
                    </a>

                    <h2 class="mt-9 text-2xl font-bold leading-snug tracking-tight text-white">
                        Kelola &amp; jadwalkan konten dari satu tempat.
                    </h2>

                    <ul class="mt-6 space-y-3 text-[13px] font-medium text-white/95">
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-[11px] font-bold">✓</span>
                            <span>Sosial Media &amp; WhatsApp Status</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-[11px] font-bold">✓</span>
                            <span>Publikasi Artikel WordPress</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-[11px] font-bold">✓</span>
                            <span>AI Smart Resize &amp; Asisten Konten</span>
                        </li>
                    </ul>
                </div>

                <p class="pt-8 text-xs font-medium text-white/90">
                    SocialFlow SaaS • WIB
                </p>
            </div>

            {{-- Right Form Panel: Clean White #FFFFFF --}}
            <div class="flex flex-col justify-center bg-white p-7 sm:p-9 lg:col-span-7 lg:p-10">
                <div class="mb-5 flex items-center gap-2.5 lg:hidden">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#8264AD] text-white">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H9M17 7v8"/>
                            <circle cx="7" cy="17" r="2.5" fill="#F06930" stroke="none"/>
                        </svg>
                    </div>
                    <span class="text-base font-bold text-[#1E1B24]">SocialFlow</span>
                </div>

                {{ $slot }}

                <div class="mt-6 flex flex-wrap items-center justify-center gap-3 border-t border-[#EFEBF6] pt-4 text-[11px] text-[#7B7285]">
                    <a href="{{ route('legal.privacy') }}" class="hover:text-[#5B4082] hover:underline">Kebijakan Privasi</a>
                    <span>•</span>
                    <a href="{{ route('legal.terms') }}" class="hover:text-[#5B4082] hover:underline">Syarat &amp; Ketentuan</a>
                    <span>•</span>
                    <a href="{{ route('legal.data-deletion') }}" class="hover:text-[#5B4082] hover:underline">Penghapusan Data</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
