@props([
    'title' => 'Panel Super Admin',
    'subtitle' => null,
    'pendingPaymentsCount' => 0,
    'initialTab' => 'overview',
])

@php
    $authUser = auth()->user();
    $admin = $authUser
        ? [
            'name' => $authUser->name,
            'email' => $authUser->email,
            'initials' => method_exists($authUser, 'initials') ? $authUser->initials() : 'SA',
        ]
        : ['name' => 'Super Admin', 'email' => 'admin@socialflow.id', 'initials' => 'SA'];

    $navGroups = [
        [
            'title' => 'Kontrol SaaS',
            'items' => [
                ['key' => 'overview', 'label' => 'Ringkasan SaaS', 'icon' => 'chart'],
                ['key' => 'payments', 'label' => 'Verifikasi Pembayaran', 'icon' => 'receipt', 'badge' => $pendingPaymentsCount > 0 ? $pendingPaymentsCount : null],
                ['key' => 'workspaces', 'label' => 'Workspace & Pelanggan', 'icon' => 'building'],
            ],
        ],
        [
            'title' => 'Konfigurasi Platform',
            'items' => [
                ['key' => 'billing', 'label' => 'Rekening & QRIS', 'icon' => 'bank'],
                ['key' => 'plans', 'label' => 'Batas Paket Langganan', 'icon' => 'layers'],
                ['key' => 'presets', 'label' => '12 Preset Platform & API', 'icon' => 'sliders'],
                ['key' => 'ai', 'label' => 'Otak AI & Kredit', 'icon' => 'cpu'],
            ],
        ],
        [
            'title' => 'Operasional Sistem',
            'items' => [
                ['key' => 'logs', 'label' => 'Log Sistem & Cron', 'icon' => 'terminal'],
            ],
        ],
    ];

    $sectionMeta = [
        'overview' => ['label' => 'Ringkasan SaaS', 'desc' => 'Pantau metrik pelanggan, pemasukan bulan berjalan, dan antrean eksekusi platform.'],
        'payments' => ['label' => 'Verifikasi Pembayaran', 'desc' => 'Periksa dan setujui transfer manual atau QRIS untuk mengaktifkan paket pelanggan.'],
        'workspaces' => ['label' => 'Workspace & Pelanggan', 'desc' => 'Kelola daftar workspace pelanggan, masa aktif paket, dan status aktivasi.'],
        'billing' => ['label' => 'Rekening & QRIS', 'desc' => 'Atur rekening bank, gambar QRIS, dan kontak WhatsApp untuk pembayaran manual.'],
        'plans' => ['label' => 'Batas Paket Langganan', 'desc' => 'Sesuaikan batas kuota workspace, akun sosmed, anggota, penyimpanan, dan AI tiap paket.'],
        'presets' => ['label' => '12 Preset Platform & API', 'desc' => 'Kelola dimensi, rasio, dan batas ukuran media standar tiap platform.'],
        'ai' => ['label' => 'Otak AI & Kredit', 'desc' => 'Kebijakan global asisten AI opsional dan pencatatan kredit per workspace.'],
        'logs' => ['label' => 'Log Sistem & Cron', 'desc' => 'Pantau heartbeat scheduler dan riwayat eksekusi antrean publikasi.'],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — SocialFlow</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{
        sidebarOpen: false,
        adminTab: @js($initialTab),
        sectionMeta: @js($sectionMeta),
        toastMessage: @js(session('status', '')),
        errorMessage: @js(session('error', '')),
        setTab(tab) {
            this.adminTab = tab;
            this.sidebarOpen = false;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url.toString());
        },
        showToast(msg) {
            this.toastMessage = msg;
            setTimeout(() => { this.toastMessage = ''; }, 3500);
        }
    }"
    x-init="if (toastMessage) { setTimeout(() => { toastMessage = ''; }, 3800); }"
    class="min-h-screen bg-[#F5F3F8] text-[#2D2935] antialiased"
>
    {{-- Global Toast Notification --}}
    <div
        x-show="toastMessage !== ''"
        x-cloak
        x-transition
        class="fixed bottom-5 right-5 z-[60] flex items-center gap-2.5 rounded-xl border border-[#DED6EC] bg-white px-3.5 py-2.5 text-xs font-medium text-[#2D2935] shadow-lg"
    >
        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#DCFCE7] text-[#16A34A]">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </span>
        <span x-text="toastMessage"></span>
    </div>

    <div
        x-show="errorMessage !== ''"
        x-cloak
        x-transition
        class="fixed bottom-5 left-5 z-[60] flex items-center gap-2.5 rounded-xl border border-[#DC2626]/35 bg-[#FEE2E2] px-3.5 py-2.5 text-xs font-semibold text-[#991B1B] shadow-lg"
    >
        <span x-text="errorMessage"></span>
        <button type="button" @click="errorMessage = ''" class="ml-1 font-bold cursor-pointer">×</button>
    </div>

    <div class="flex min-h-screen">
        {{-- Mobile Sidebar Backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-[#2D2935]/50 lg:hidden"
        ></div>

        {{-- Left Sidebar: Dedicated Dark Plum SaaS Owner Console --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col border-r border-white/10 bg-[#1F1A29] text-white transition-transform duration-200 ease-out lg:static"
        >
            {{-- Brand Identity --}}
            <div class="flex h-14 items-center justify-between border-b border-white/10 px-4">
                <a href="{{ route('super-admin') }}" class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#8264AD] text-white shadow-2xs">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2l7 4v6c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-4z"/>
                        </svg>
                    </div>
                    <div>
                        <span class="block text-[15px] font-bold tracking-tight text-white leading-none">SocialFlow</span>
                        <span class="mt-0.5 block text-[10px] font-semibold uppercase tracking-wider text-[#C4B5FD]">Super Admin Console</span>
                    </div>
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="rounded-lg p-1.5 text-white/80 hover:bg-white/10 lg:hidden cursor-pointer"
                    aria-label="Tutup navigasi"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- SaaS Admin Navigation --}}
            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Menu Super Admin">
                @foreach ($navGroups as $group)
                    <div class="space-y-1">
                        <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-white/45">{{ $group['title'] }}</p>
                        @foreach ($group['items'] as $item)
                            <button
                                type="button"
                                @click="setTab('{{ $item['key'] }}')"
                                :class="adminTab === '{{ $item['key'] }}' ? 'bg-[#8264AD] text-white font-semibold shadow-2xs' : 'text-white/75 hover:bg-white/10 hover:text-white'"
                                class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-[13px] leading-5 font-medium transition cursor-pointer"
                            >
                                <span class="flex items-center gap-2.5 min-w-0">
                                    @switch($item['icon'])
                                        @case('chart')
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 14l4-4 4 3 5-6"/></svg>
                                            @break
                                        @case('receipt')
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h14v16l-3-2-2 2-2-2-2 2-2-2-3 2V4z"/></svg>
                                            @break
                                        @case('building')
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18M13 9h6v12M9 9v2M9 13v2M16 13v2"/></svg>
                                            @break
                                        @case('bank')
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                                            @break
                                        @case('layers')
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                                            @break
                                        @case('sliders')
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></svg>
                                            @break
                                        @case('cpu')
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path stroke-linecap="round" d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/></svg>
                                            @break
                                        @case('terminal')
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 17l6-6-6-6M12 19h8"/></svg>
                                            @break
                                    @endswitch
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                                @if (! empty($item['badge']))
                                    <span class="shrink-0 rounded-full bg-[#F06930] px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            {{-- Footer Links: Preview Workspace Mode & Logout --}}
            <div class="border-t border-white/10 p-3 space-y-1.5">
                <a
                    href="{{ route('dashboard') }}"
                    class="flex items-center justify-between rounded-lg bg-white/8 px-3 py-2 text-xs font-medium text-white/85 transition hover:bg-white/15 hover:text-white"
                >
                    <span class="flex items-center gap-2">
                        <svg class="h-3.5 w-3.5 text-[#C4B5FD]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        Mode Workspace
                    </span>
                    <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px] text-white/75">Preview</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-1.5 text-left text-xs text-white/70 transition hover:bg-white/10 hover:text-white cursor-pointer"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                        Keluar Sesi
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Sticky Top Header Bar --}}
            <header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-3 border-b border-[#DED6EC]/80 bg-white px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="rounded-lg border border-[#DED6EC] p-1.5 text-[#2D2935] hover:bg-[#F5F3F8] lg:hidden cursor-pointer"
                        aria-label="Buka menu"
                    >
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="flex items-center gap-2 text-xs text-[#7B7285] min-w-0">
                        <span class="font-semibold text-[#5B4082] whitespace-nowrap">{{ $title }}</span>
                        <span class="text-[#DED6EC]">/</span>
                        <span class="truncate font-semibold text-[#2D2935]" x-text="sectionMeta[adminTab]?.label || 'Ringkasan SaaS'"></span>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2.5">
                    <span class="hidden rounded-md bg-[#8264AD] px-2.5 py-1 text-[10px] font-bold tracking-wide text-white sm:inline-block">
                        SUPER ADMIN (OWNER)
                    </span>
                    <div class="flex items-center gap-2 rounded-lg border border-[#DED6EC] bg-[#F5F3F8]/60 py-1 pl-1.5 pr-2.5">
                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#1F1A29] text-[11px] font-bold text-white">{{ $admin['initials'] }}</span>
                        <div class="hidden text-left md:block">
                            <p class="text-xs font-semibold leading-none text-[#2D2935]">{{ $admin['name'] }}</p>
                            <p class="mt-0.5 text-[10px] leading-none text-[#7B7285]">{{ $admin['email'] }}</p>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Super Admin Content --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-7">
                <div class="mx-auto max-w-[1380px] space-y-5">
                    <div>
                        <h1 class="text-lg font-bold tracking-tight text-[#2D2935] sm:text-xl" x-text="sectionMeta[adminTab]?.label || '{{ $title }}'"></h1>
                        <p class="mt-0.5 text-[13px] leading-relaxed text-[#7B7285]" x-text="sectionMeta[adminTab]?.desc || @js($subtitle)"></p>
                    </div>

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>
</html>
