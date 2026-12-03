@props([
    'title' => 'Dashboard',
    'subtitle' => null,
    'active' => 'dashboard',
])

@php
    $authUser = auth()->user();
    $user = $authUser
        ? [
            'name' => $authUser->name,
            'email' => $authUser->email,
            'role' => $authUser->role ?? 'Super Admin',
            'initials' => method_exists($authUser, 'initials') ? $authUser->initials() : 'SF',
        ]
        : ['name' => 'Admin SocialFlow', 'email' => 'admin@socialflow.id', 'role' => 'Super Admin', 'initials' => 'AS'];

    $workspaces = $userWorkspacesData ?? [
        $activeWorkspaceData ?? [
            'id' => 1,
            'name' => 'Kopi Nusantara Official',
            'plan' => 'Pro',
            'timezone' => 'Asia/Jakarta',
            'timezone_label' => 'WIB (UTC+7)',
            'members_count' => 1,
            'accounts_count' => 0,
            'role' => $user['role'],
        ],
    ];
    $activeWorkspaceJs = $activeWorkspaceData ?? $workspaces[0];
    $wsQuota = $workspaceQuota ?? [
        'used' => count($workspaces),
        'limit' => 5,
        'plan' => $activeWorkspaceJs['plan'] ?? 'Pro',
        'reached' => false,
    ];
    $notifications = $workspaceNotifications ?? collect();
    $unreadCount = $unreadNotificationsCount ?? 0;

    $navGroups = [
        [
            'title' => 'Alur Konten',
            'items' => [
                ['key' => 'dashboard', 'label' => 'Beranda', 'route' => 'dashboard', 'badge' => null, 'badge_tone' => 'neutral', 'icon' => 'home'],
                ['key' => 'studio', 'label' => 'Buat Konten', 'route' => 'studio', 'badge' => 'Studio', 'badge_tone' => 'accent', 'icon' => 'sparkles'],
                ['key' => 'calendar', 'label' => 'Kalender Jadwal', 'route' => 'calendar', 'badge' => $sidebarBadges['calendar'] ?? null, 'badge_tone' => 'neutral', 'icon' => 'calendar'],
                ['key' => 'media', 'label' => 'Galeri Media', 'route' => 'media', 'badge' => null, 'badge_tone' => 'neutral', 'icon' => 'photo'],
            ],
        ],
        [
            'title' => 'Saluran & Akun',
            'items' => [
                ['key' => 'social-accounts', 'label' => 'Akun Sosmed', 'route' => 'social-accounts', 'badge' => $sidebarBadges['social_accounts'] ?? null, 'badge_tone' => 'warning', 'icon' => 'share'],
                ['key' => 'wordpress-sites', 'label' => 'Blog WordPress', 'route' => 'wordpress-sites', 'badge' => null, 'badge_tone' => 'neutral', 'icon' => 'globe'],
                ['key' => 'whatsapp-status', 'label' => 'Status WhatsApp', 'route' => 'whatsapp-status', 'badge' => $sidebarBadges['whatsapp_status'] ?? null, 'badge_tone' => 'neutral', 'icon' => 'chat'],
            ],
        ],
        [
            'title' => 'Tim & Pengaturan',
            'items' => [
                ['key' => 'team', 'label' => 'Tim & Akses', 'route' => 'team', 'badge' => null, 'badge_tone' => 'neutral', 'icon' => 'users'],
                ['key' => 'subscription', 'label' => 'Paket & Kuota', 'route' => 'subscription', 'badge' => null, 'badge_tone' => 'neutral', 'icon' => 'credit-card'],
                ['key' => 'settings', 'label' => 'Pengaturan', 'route' => 'settings', 'badge' => null, 'badge_tone' => 'neutral', 'icon' => 'cog'],
            ],
        ],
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
        workspaceMenu: false,
        notifOpen: false,
        userMenu: false,
        createWorkspaceModal: false,
        guideModal: false,
        activeWorkspace: {{ \Illuminate\Support\Js::from($activeWorkspaceJs) }},
        workspaces: {{ \Illuminate\Support\Js::from($workspaces) }},
        toastMessage: @js(session('status', '')),
        errorMessage: @js(session('error', '')),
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

        {{-- Left Sidebar: Primary Purple #8264AD --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col bg-[#8264AD] text-white transition-transform duration-200 ease-out lg:static"
        >
            {{-- Brand Identity --}}
            <div class="flex h-14 items-center justify-between border-b border-white/15 px-4">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-[#8264AD] shadow-2xs">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H9M17 7v8"/>
                            <circle cx="7" cy="17" r="2.5" fill="#F06930" stroke="none"/>
                        </svg>
                    </div>
                    <div>
                        <span class="block text-[15px] font-bold tracking-tight text-white leading-none">SocialFlow</span>
                        <span class="mt-0.5 block text-[10px] font-medium uppercase tracking-wider text-white/75">Content SaaS</span>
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

            {{-- Workspace Switcher --}}
            <div class="relative px-3 pt-3.5 pb-2">
                <button
                    type="button"
                    @click="workspaceMenu = !workspaceMenu"
                    class="flex w-full items-center justify-between gap-2 rounded-xl bg-[#5B4082]/65 px-3 py-2 text-left ring-1 ring-white/15 transition hover:bg-[#5B4082]/90 cursor-pointer"
                >
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Workspace Aktif</p>
                        <p class="mt-0.5 break-words text-[13px] font-semibold leading-snug text-white" x-text="activeWorkspace.name"></p>
                        <p class="mt-0.5 text-[11px] text-white/75" x-text="activeWorkspace.plan + ' • ' + activeWorkspace.timezone_label"></p>
                    </div>
                    <svg class="h-4 w-4 shrink-0 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/></svg>
                </button>

                <div
                    x-show="workspaceMenu"
                    x-cloak
                    @click.outside="workspaceMenu = false"
                    class="absolute left-3 right-3 top-full z-30 mt-1.5 rounded-xl border border-[#DED6EC] bg-white p-1.5 text-[#2D2935] shadow-xl"
                >
                    <div class="flex items-center justify-between gap-2 px-2.5 py-1">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-[#7B7285]">Pilih Workspace</p>
                        <span class="text-[10px] font-semibold {{ $wsQuota['reached'] ? 'text-[#DC2626]' : 'text-[#8264AD]' }}">
                            {{ $wsQuota['used'] }} / {{ $wsQuota['limit'] }}
                        </span>
                    </div>
                    @foreach ($workspaces as $ws)
                        <form method="POST" action="{{ route('workspaces.switch') }}">
                            @csrf
                            <input type="hidden" name="workspace_id" value="{{ $ws['id'] }}">
                            <button
                                type="submit"
                                class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-xs transition hover:bg-[#EFEBF6] cursor-pointer"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="break-words font-semibold leading-snug text-[#2D2935]">{{ $ws['name'] }}</p>
                                    <p class="text-[11px] text-[#7B7285]">{{ $ws['plan'] }} • {{ $ws['accounts_count'] }} akun</p>
                                </div>
                                @if ($activeWorkspaceJs['id'] === $ws['id'])
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#8264AD]"></span>
                                @endif
                            </button>
                        </form>
                    @endforeach
                    <div class="mt-1 border-t border-[#DED6EC]/70 pt-1">
                        <button
                            type="button"
                            @click="workspaceMenu = false; createWorkspaceModal = true"
                            class="flex w-full items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-[#8264AD] hover:bg-[#EFEBF6] cursor-pointer"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Buat Workspace Baru
                        </button>
                    </div>
                </div>
            </div>

            {{-- Main Navigation (Grouped by User Workflow, 10 PRD Items) --}}
            <nav class="flex-1 space-y-4 overflow-y-auto px-3 py-2" aria-label="Menu Utama">
                @foreach ($navGroups as $group)
                    <div class="space-y-0.5">
                        <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-white/55">{{ $group['title'] }}</p>
                        @foreach ($group['items'] as $item)
                            @php
                                $isActive = $active === $item['key'];
                                $badgeClass = match ($item['badge_tone']) {
                                    'warning' => $isActive ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#F59E0B] text-white',
                                    'accent' => $isActive ? 'bg-[#FFF1EB] text-[#F06930]' : 'bg-[#F06930]/90 text-white',
                                    default => $isActive ? 'bg-[#EFEBF6] text-[#5B4082]' : 'bg-white/20 text-white',
                                };
                            @endphp
                            <a
                                href="{{ route($item['route']) }}"
                                class="group flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-[13px] leading-5 font-medium transition {{ $isActive ? 'bg-white text-[#5B4082] shadow-2xs font-semibold' : 'text-white/90 hover:bg-white/12 hover:text-white' }}"
                            >
                                <span class="flex items-center gap-2.5 min-w-0">
                                    @switch($item['icon'])
                                        @case('home')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z"/></svg>
                                            @break
                                        @case('sparkles')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.8 15.9L9 19l-1-3.1L4.9 15l3.1-.9L9 11l.8 3.1 3.1.9-3.1.9zM17.5 9l-.9 3.1-3.1.9 3.1.9.9 3.1.9-3.1L21.5 13l-3.1-.9-.9-3.1zM14 3l-.6 2.1L11.3 5.7l2.1.6L14 8.4l.6-2.1 2.1-.6-2.1-.6L14 3z"/></svg>
                                            @break
                                        @case('photo')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-6 6-2-2-5 5"/></svg>
                                            @break
                                        @case('calendar')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/></svg>
                                            @break
                                        @case('share')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>
                                            @break
                                        @case('globe')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8M12 3a14.5 14.5 0 0 1 0 18M12 3a14.5 14.5 0 0 0 0 18"/></svg>
                                            @break
                                        @case('chat')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 21l2-5.3A8.5 8.5 0 1 1 21 11.5z"/></svg>
                                            @break
                                        @case('users')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                            @break
                                        @case('credit-card')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                                            @break
                                        @case('cog')
                                            <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-[#8264AD]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                                            @break
                                    @endswitch
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                                @if ($item['badge'])
                                    <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none {{ $badgeClass }}">
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            {{-- Footer Links: Panduan Pemula, Super Admin & Logout --}}
            <div class="border-t border-white/15 p-3 space-y-1">
                <button
                    type="button"
                    @click="guideModal = true; sidebarOpen = false"
                    class="flex w-full items-center gap-2 rounded-lg bg-white/10 px-3 py-1.5 text-left text-xs font-semibold text-white transition hover:bg-white/20 cursor-pointer"
                >
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 9a2.5 2.5 0 0 1 4.9.7c0 1.6-2.4 2-2.4 3.3m0 3h.01"/></svg>
                    Panduan Pemula
                </button>
                @if ($user['role'] === 'Super Admin')
                    <a
                        href="{{ route('super-admin') }}"
                        class="flex items-center justify-between rounded-lg px-3 py-1.5 text-xs transition {{ $active === 'super-admin' ? 'bg-white text-[#5B4082] font-semibold' : 'bg-[#5B4082]/65 font-semibold text-white hover:bg-[#5B4082]' }}"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2l7 4v6c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-4z"/></svg>
                            Panel Super Admin
                        </span>
                        @if (($pendingPaymentsCount ?? 0) > 0)
                            <span class="rounded-full bg-[#F06930] px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $pendingPaymentsCount }}</span>
                        @else
                            <span class="rounded bg-white/15 px-1.5 py-0.5 text-[10px]">SaaS</span>
                        @endif
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-1.5 text-left text-xs text-white/80 transition hover:bg-white/10 hover:text-white cursor-pointer"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                        Keluar Sesi
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Sleek Top White Bar --}}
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
                    <div class="flex items-center gap-2 text-xs text-[#7B7285]">
                        <span class="hidden sm:inline font-medium" x-text="activeWorkspace.name"></span>
                        <span class="hidden sm:inline text-[#DED6EC]">/</span>
                        <span class="font-semibold text-[#2D2935]">{{ $title }}</span>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    {{-- Beginner Guide Trigger --}}
                    <button
                        type="button"
                        @click="guideModal = true"
                        class="hidden sm:inline-flex items-center gap-1.5 rounded-lg border border-[#DED6EC] bg-white px-2.5 py-1.5 text-xs font-medium text-[#5B4082] transition hover:bg-[#EFEBF6] cursor-pointer"
                        title="Panduan langkah cepat untuk pemula"
                    >
                        <svg class="h-3.5 w-3.5 text-[#8264AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 9a2.5 2.5 0 0 1 4.9.7c0 1.6-2.4 2-2.4 3.3m0 3h.01"/></svg>
                        <span>Panduan</span>
                    </button>

                    {{-- Workspace Timezone Indicator --}}
                    <span class="hidden items-center gap-1 rounded-lg border border-[#DED6EC] bg-[#F5F3F8] px-2.5 py-1 text-[11px] font-medium text-[#7B7285] md:inline-flex whitespace-nowrap" title="Zona waktu workspace">
                        <svg class="h-3.5 w-3.5 text-[#8264AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                        <span x-text="activeWorkspace.timezone_label">WIB (UTC+7)</span>
                    </span>

                    {{-- Notifications Dropdown --}}
                    <div class="relative">
                        <button
                            type="button"
                            @click="notifOpen = !notifOpen; userMenu = false"
                            class="relative flex h-8 w-8 items-center justify-center rounded-lg border border-[#DED6EC] bg-white text-[#7B7285] transition hover:bg-[#F5F3F8] hover:text-[#2D2935] cursor-pointer"
                            aria-label="Notifikasi"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0h6z"/></svg>
                            <span class="absolute right-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-[#F06930]"></span>
                        </button>

                        <div
                            x-show="notifOpen"
                            x-cloak
                            @click.outside="notifOpen = false"
                            class="absolute right-0 mt-2 w-80 rounded-xl border border-[#DED6EC] bg-white p-3 shadow-xl"
                        >
                            <div class="mb-2 flex items-center justify-between border-b border-[#DED6EC]/60 pb-2">
                                <span class="text-xs font-bold uppercase tracking-wide text-[#2D2935]">Notifikasi</span>
                                <span class="rounded-full bg-[#EFEBF6] px-2 py-0.5 text-[10px] font-semibold text-[#5B4082]">{{ $unreadCount }} Baru</span>
                            </div>
                            <div class="space-y-2">
                                @forelse ($notifications as $notif)
                                    <div class="rounded-lg p-2.5 text-xs {{ is_null($notif->read_at) ? 'bg-[#F5F3F8]' : 'bg-white' }}">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="font-semibold text-[#2D2935]">{{ $notif->title }}</p>
                                            <span class="shrink-0 text-[10px] text-[#7B7285]">{{ $notif->created_at?->diffForHumans() }}</span>
                                        </div>
                                        <p class="mt-1 text-[#7B7285] leading-relaxed">{{ $notif->message }}</p>
                                    </div>
                                @empty
                                    <p class="py-4 text-center text-xs text-[#7B7285]">Belum ada notifikasi baru.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Primary Orange CTA Button --}}
                    <a href="{{ route('studio') }}" class="sf-btn-primary">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span class="hidden sm:inline">Buat Konten</span>
                    </a>

                    {{-- User Profile --}}
                    <div class="relative">
                        <button
                            type="button"
                            @click="userMenu = !userMenu; notifOpen = false"
                            class="flex h-8 items-center gap-2 rounded-lg border border-[#DED6EC] bg-white pl-1 pr-2.5 transition hover:bg-[#F5F3F8] cursor-pointer"
                        >
                            <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#8264AD] text-[11px] font-bold text-white">{{ $user['initials'] }}</span>
                            <span class="hidden text-left md:block">
                                <span class="block text-xs font-semibold leading-none text-[#2D2935]">{{ $user['name'] }}</span>
                            </span>
                        </button>
                        <div
                            x-show="userMenu"
                            x-cloak
                            @click.outside="userMenu = false"
                            class="absolute right-0 mt-2 w-56 rounded-xl border border-[#DED6EC] bg-white p-1.5 shadow-xl"
                        >
                            <div class="border-b border-[#DED6EC]/60 px-3 py-2">
                                <p class="text-xs font-bold text-[#2D2935]">{{ $user['name'] }}</p>
                                <p class="text-[11px] text-[#7B7285]">{{ $user['role'] }} • {{ $user['email'] }}</p>
                            </div>
                            <a href="{{ route('settings') }}" class="mt-1 block rounded-lg px-3 py-1.5 text-xs font-medium text-[#2D2935] hover:bg-[#EFEBF6]">Pengaturan Profil & Sesi</a>
                            <a href="{{ route('subscription') }}" class="block rounded-lg px-3 py-1.5 text-xs font-medium text-[#2D2935] hover:bg-[#EFEBF6]">Paket & Tagihan</a>
                            <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-[#DED6EC]/60 pt-1">
                                @csrf
                                <button type="submit" class="block w-full rounded-lg px-3 py-1.5 text-left text-xs font-semibold text-[#DC2626] hover:bg-[#FEE2E2]/50 cursor-pointer">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Page Workspace Content --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-7">
                <div class="mx-auto max-w-[1380px] space-y-5">
                    {{-- Full Un-truncated Page Title & Subtitle --}}
                    <div>
                        <h1 class="text-lg font-bold tracking-tight text-[#2D2935] sm:text-xl">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="mt-0.5 text-[13px] leading-relaxed text-[#7B7285]">{{ $subtitle }}</p>
                        @endif
                    </div>

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    {{-- Modal Buat Workspace Baru --}}
    <x-ui.modal name="createWorkspaceModal" title="Buat Workspace Baru">
        <form method="POST" action="{{ route('workspaces.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Nama Workspace / Brand</label>
                <input type="text" name="name" required placeholder="Contoh: Studio Kreatif Jakarta" class="sf-input">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Zona Waktu Default</label>
                <select name="timezone" class="sf-input">
                    <option value="Asia/Jakarta">Asia/Jakarta (WIB / UTC+7)</option>
                    <option value="Asia/Makassar">Asia/Makassar (WITA / UTC+8)</option>
                    <option value="Asia/Jayapura">Asia/Jayapura (WIT / UTC+9)</option>
                </select>
            </div>
            <div class="rounded-xl bg-[#F5F3F8] p-3 text-xs text-[#7B7285] space-y-1">
                <p>Setiap workspace memisahkan akun sosmed, media, tim, dan jadwal konten agar rapi untuk setiap brand.</p>
                <p class="font-semibold {{ $wsQuota['reached'] ? 'text-[#DC2626]' : 'text-[#5B4082]' }}">
                    Kuota Paket {{ $wsQuota['plan'] }}: {{ $wsQuota['used'] }} / {{ $wsQuota['limit'] }} workspace terpakai.
                    @if ($wsQuota['reached'])
                        Kuota penuh — upgrade paket di menu Paket &amp; Kuota untuk menambah workspace.
                    @endif
                </p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="createWorkspaceModal = false" class="sf-btn-outline">Batal</button>
                <button type="submit" class="sf-btn-primary">Simpan Workspace</button>
            </div>
        </form>
    </x-ui.modal>

    {{-- Modal Panduan Cepat Pemula --}}
    <x-ui.modal name="guideModal" title="Panduan Cepat Pemula — 4 Langkah Mudah" maxWidth="max-w-2xl">
        <div class="space-y-4 text-xs">
            <p class="leading-relaxed text-[#7B7285]">
                Baru pertama kali memakai SocialFlow? Ikuti 4 urutan sederhana di bawah ini agar konten Anda siap terbit otomatis tanpa ribet.
            </p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <a href="{{ route('social-accounts') }}" class="group rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-4 transition hover:border-[#8264AD] hover:bg-[#EFEBF6]/60">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#8264AD] text-[11px] font-bold text-white">1</span>
                    <p class="mt-2.5 text-sm font-bold text-[#2D2935] group-hover:text-[#5B4082]">Hubungkan Akun</p>
                    <p class="mt-1 leading-relaxed text-[#7B7285]">Sambungkan Instagram, Threads, Facebook, TikTok, YouTube, LinkedIn, atau blog WordPress Anda secara resmi.</p>
                    <span class="mt-2 inline-block font-semibold text-[#8264AD]">Buka Akun Sosmed →</span>
                </a>
                <a href="{{ route('studio') }}" class="group rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-4 transition hover:border-[#8264AD] hover:bg-[#EFEBF6]/60">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#8264AD] text-[11px] font-bold text-white">2</span>
                    <p class="mt-2.5 text-sm font-bold text-[#2D2935] group-hover:text-[#5B4082]">Buat Konten & Rapikan Foto</p>
                    <p class="mt-1 leading-relaxed text-[#7B7285]">Pilih platform tujuan, unggah atau pilih foto, lalu tulis 1 caption utama untuk semua platform.</p>
                    <span class="mt-2 inline-block font-semibold text-[#8264AD]">Buka Buat Konten →</span>
                </a>
                <a href="{{ route('calendar') }}" class="group rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-4 transition hover:border-[#8264AD] hover:bg-[#EFEBF6]/60">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#8264AD] text-[11px] font-bold text-white">3</span>
                    <p class="mt-2.5 text-sm font-bold text-[#2D2935] group-hover:text-[#5B4082]">Atur Jadwal di Kalender</p>
                    <p class="mt-1 leading-relaxed text-[#7B7285]">Lihat seluruh rencana posting dalam tampilan kalender dan geser jam tayang jika ada perubahan.</p>
                    <span class="mt-2 inline-block font-semibold text-[#8264AD]">Buka Kalender Jadwal →</span>
                </a>
                <a href="{{ route('dashboard') }}" class="group rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-4 transition hover:border-[#8264AD] hover:bg-[#EFEBF6]/60">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#8264AD] text-[11px] font-bold text-white">4</span>
                    <p class="mt-2.5 text-sm font-bold text-[#2D2935] group-hover:text-[#5B4082]">Pantau Status di Beranda</p>
                    <p class="mt-1 leading-relaxed text-[#7B7285]">Cek apakah konten sudah terbit atau ada akun yang perlu disambungkan ulang.</p>
                    <span class="mt-2 inline-block font-semibold text-[#8264AD]">Lihat Beranda →</span>
                </a>
            </div>
            <div class="flex justify-end pt-1">
                <button type="button" @click="guideModal = false" class="sf-btn-primary">Saya Mengerti</button>
            </div>
        </div>
    </x-ui.modal>
</body>
</html>
