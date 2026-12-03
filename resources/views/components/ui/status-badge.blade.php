@props(['status' => 'Pending'])

@php
    $normalized = strtolower(trim($status));
    $styles = match ($normalized) {
        'published', 'published manually', 'terhubung', 'connected', 'rest api aktif', 'aktif', 'lunas', 'aman', 'lolos smart crop' => [
            'bg' => 'bg-[#DCFCE7]',
            'text' => 'text-[#16A34A]',
            'dot' => 'bg-[#16A34A]',
            'label' => match ($normalized) {
                'published' => 'Dipublikasikan',
                'published manually' => 'Terbit Manual',
                default => $status,
            },
        ],
        'pending', 'scheduled reminder', 'menunggu konfirmasi', 'menunggu verifikasi', 'expiring', 'token segera berakhir', 'perlu cek crop 16:9', 'peringatan teks dekat batas' => [
            'bg' => 'bg-[#FEF3C7]',
            'text' => 'text-[#B45309]',
            'dot' => 'bg-[#F59E0B]',
            'label' => match ($normalized) {
                'pending' => 'Menunggu Jadwal',
                'scheduled reminder' => 'Pengingat Terjadwal',
                default => $status,
            },
        ],
        'processing', 'reminder sent' => [
            'bg' => 'bg-[#EFEBF6]',
            'text' => 'text-[#5B4082]',
            'dot' => 'bg-[#8264AD]',
            'label' => match ($normalized) {
                'processing' => 'Sedang Diproses',
                'reminder sent' => 'Pengingat Terkirim',
                default => $status,
            },
        ],
        'failed', 'gagal', 'ditolak', 'nonaktif', 'needs action', 'perlu autentikasi ulang', 'needs_reauth' => [
            'bg' => 'bg-[#FEE2E2]',
            'text' => 'text-[#DC2626]',
            'dot' => 'bg-[#DC2626]',
            'label' => match ($normalized) {
                'failed' => 'Gagal',
                'needs action' => 'Perlu Tindakan',
                default => $status,
            },
        ],
        default => [
            'bg' => 'bg-[#F5F3F8]',
            'text' => 'text-[#7B7285]',
            'dot' => 'bg-[#7B7285]',
            'label' => match ($normalized) {
                'cancelled' => 'Dibatalkan',
                'draft' => 'Draft',
                default => $status,
            },
        ],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] leading-4 font-semibold whitespace-nowrap shrink-0 {$styles['bg']} {$styles['text']}"]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $styles['dot'] }}"></span>
    {{ $styles['label'] }}
</span>
