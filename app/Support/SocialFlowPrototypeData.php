<?php

namespace App\Support;

class SocialFlowPrototypeData
{
    public static function workspaces(): array
    {
        return [
            [
                'id' => 'ws-01',
                'name' => 'Kopi Nusantara Official',
                'plan' => 'Pro',
                'timezone' => 'Asia/Jakarta',
                'timezone_label' => 'WIB (UTC+7)',
                'members_count' => 6,
                'accounts_count' => 6,
                'role' => 'Super Admin',
            ],
            [
                'id' => 'ws-02',
                'name' => 'GlowSkin Aesthetic Clinic',
                'plan' => 'Starter',
                'timezone' => 'Asia/Jakarta',
                'timezone_label' => 'WIB (UTC+7)',
                'members_count' => 3,
                'accounts_count' => 4,
                'role' => 'Admin',
            ],
            [
                'id' => 'ws-03',
                'name' => 'Nusantara Digital Agency',
                'plan' => 'Agency',
                'timezone' => 'Asia/Makassar',
                'timezone_label' => 'WITA (UTC+8)',
                'members_count' => 14,
                'accounts_count' => 28,
                'role' => 'Super Admin',
            ],
        ];
    }

    public static function currentUser(): array
    {
        return [
            'name' => 'Admin SocialFlow',
            'email' => 'admin@socialflow.id',
            'role' => 'Super Admin',
            'initials' => 'AS',
            'avatar_bg' => '#8264AD',
        ];
    }

    public static function notifications(): array
    {
        return [
            [
                'id' => 1,
                'title' => 'Pengingat WhatsApp Status',
                'message' => 'Promo Kopi Susu Gula Aren dijadwalkan untuk Status jam 12:00 WIB.',
                'time' => '10 menit lalu',
                'type' => 'warning',
                'unread' => true,
            ],
            [
                'id' => 2,
                'title' => 'Publikasi Berhasil',
                'message' => 'Artikel "Panduan Seduh V60" terbit di blog.kopinusantara.id.',
                'time' => '45 menit lalu',
                'type' => 'success',
                'unread' => true,
            ],
            [
                'id' => 3,
                'title' => 'Token Hampir Kedaluwarsa',
                'message' => 'Koneksi LinkedIn Company Page berakhir dalam 2 hari. Perbarui OAuth.',
                'time' => '3 jam lalu',
                'type' => 'error',
                'unread' => false,
            ],
        ];
    }

    /**
     * 12 Initial Image Presets per PRD Section 7.
     */
    public static function platformPresets(): array
    {
        return [
            [
                'id' => 'ig-square',
                'platform' => 'instagram',
                'platform_label' => 'Instagram',
                'format' => 'Feed Square',
                'width' => 1080,
                'height' => 1080,
                'ratio' => '1:1',
                'media_type' => 'Gambar',
                'max_size' => '8 MB',
                'file_formats' => 'JPG, PNG',
                'safe_zone' => 'Margin 60px semua sisi',
                'active' => true,
            ],
            [
                'id' => 'ig-portrait',
                'platform' => 'instagram',
                'platform_label' => 'Instagram',
                'format' => 'Feed Portrait',
                'width' => 1080,
                'height' => 1350,
                'ratio' => '4:5',
                'media_type' => 'Gambar',
                'max_size' => '8 MB',
                'file_formats' => 'JPG, PNG',
                'safe_zone' => 'Margin 80px atas/bawah',
                'active' => true,
            ],
            [
                'id' => 'ig-story',
                'platform' => 'instagram',
                'platform_label' => 'Instagram',
                'format' => 'Story/Reels',
                'width' => 1080,
                'height' => 1920,
                'ratio' => '9:16',
                'media_type' => 'Gambar & Video',
                'max_size' => '100 MB',
                'file_formats' => 'JPG, PNG, MP4',
                'safe_zone' => 'Atas 250px, Bawah 340px bebas teks',
                'active' => true,
            ],
            [
                'id' => 'fb-square',
                'platform' => 'facebook',
                'platform_label' => 'Facebook',
                'format' => 'Feed Square',
                'width' => 1080,
                'height' => 1080,
                'ratio' => '1:1',
                'media_type' => 'Gambar',
                'max_size' => '10 MB',
                'file_formats' => 'JPG, PNG',
                'safe_zone' => 'Margin 50px semua sisi',
                'active' => true,
            ],
            [
                'id' => 'fb-story',
                'platform' => 'facebook',
                'platform_label' => 'Facebook',
                'format' => 'Story/Reels',
                'width' => 1080,
                'height' => 1920,
                'ratio' => '9:16',
                'media_type' => 'Gambar & Video',
                'max_size' => '100 MB',
                'file_formats' => 'JPG, PNG, MP4',
                'safe_zone' => 'Atas 250px, Bawah 320px bebas teks',
                'active' => true,
            ],
            [
                'id' => 'tt-vertical',
                'platform' => 'tiktok',
                'platform_label' => 'TikTok',
                'format' => 'Vertical Video',
                'width' => 1080,
                'height' => 1920,
                'ratio' => '9:16',
                'media_type' => 'Video',
                'max_size' => '500 MB',
                'file_formats' => 'MP4, MOV',
                'safe_zone' => 'Kanan 160px, Bawah 380px area HUD TikTok',
                'active' => true,
            ],
            [
                'id' => 'yt-thumb',
                'platform' => 'youtube',
                'platform_label' => 'YouTube',
                'format' => 'Thumbnail',
                'width' => 1280,
                'height' => 720,
                'ratio' => '16:9',
                'media_type' => 'Gambar',
                'max_size' => '2 MB',
                'file_formats' => 'JPG, PNG, WebP',
                'safe_zone' => 'Kanan bawah 180×70px durasi video',
                'active' => true,
            ],
            [
                'id' => 'yt-shorts',
                'platform' => 'youtube',
                'platform_label' => 'YouTube',
                'format' => 'Shorts',
                'width' => 1080,
                'height' => 1920,
                'ratio' => '9:16',
                'media_type' => 'Video',
                'max_size' => '256 MB',
                'file_formats' => 'MP4',
                'safe_zone' => 'Kanan 150px, Bawah 360px overlay Shorts',
                'active' => true,
            ],
            [
                'id' => 'li-square',
                'platform' => 'linkedin',
                'platform_label' => 'LinkedIn',
                'format' => 'Feed Square',
                'width' => 1200,
                'height' => 1200,
                'ratio' => '1:1',
                'media_type' => 'Gambar',
                'max_size' => '5 MB',
                'file_formats' => 'JPG, PNG',
                'safe_zone' => 'Margin 64px semua sisi',
                'active' => true,
            ],
            [
                'id' => 'threads-post',
                'platform' => 'threads',
                'platform_label' => 'Threads',
                'format' => 'Feed Post',
                'width' => 1080,
                'height' => 1350,
                'ratio' => '4:5',
                'media_type' => 'Gambar & Video',
                'max_size' => '8 MB',
                'file_formats' => 'JPG, PNG, MP4',
                'safe_zone' => 'Margin 60px semua sisi',
                'active' => true,
            ],
            [
                'id' => 'wa-status',
                'platform' => 'whatsapp',
                'platform_label' => 'WhatsApp',
                'format' => 'Status',
                'width' => 1080,
                'height' => 1920,
                'ratio' => '9:16',
                'media_type' => 'Gambar & Video',
                'max_size' => '16 MB',
                'file_formats' => 'JPG, PNG, MP4',
                'safe_zone' => 'Atas 220px, Bawah 260px bebas teks',
                'active' => true,
            ],
            [
                'id' => 'wp-featured',
                'platform' => 'wordpress',
                'platform_label' => 'WordPress',
                'format' => 'Featured Image',
                'width' => 1200,
                'height' => 630,
                'ratio' => '1.91:1',
                'media_type' => 'Gambar',
                'max_size' => '5 MB',
                'file_formats' => 'JPG, PNG, WebP',
                'safe_zone' => 'Fokus tengah 1000×520px untuk OG preview',
                'active' => true,
            ],
        ];
    }

    public static function socialAccounts(): array
    {
        return [
            [
                'id' => 'acc-ig-1',
                'platform' => 'instagram',
                'platform_name' => 'Instagram Business',
                'handle' => '@kopinusantara.id',
                'account_type' => 'Business Creator',
                'status' => 'connected',
                'status_label' => 'Terhubung',
                'token_expires' => '48 hari lagi',
                'last_sync' => '30 Nov 2026, 09:40 WIB',
                'api_ready' => true,
            ],
            [
                'id' => 'acc-fb-1',
                'platform' => 'facebook',
                'platform_name' => 'Facebook Page',
                'handle' => 'Kopi Nusantara Official',
                'account_type' => 'Facebook Page',
                'status' => 'connected',
                'status_label' => 'Terhubung',
                'token_expires' => '52 hari lagi',
                'last_sync' => '30 Nov 2026, 09:40 WIB',
                'api_ready' => true,
            ],
            [
                'id' => 'acc-yt-1',
                'platform' => 'youtube',
                'platform_name' => 'YouTube Channel',
                'handle' => 'Kopi Nusantara TV',
                'account_type' => 'Brand Channel',
                'status' => 'connected',
                'status_label' => 'Terhubung',
                'token_expires' => 'Auto-refresh aktif',
                'last_sync' => '30 Nov 2026, 08:15 WIB',
                'api_ready' => true,
            ],
            [
                'id' => 'acc-li-1',
                'platform' => 'linkedin',
                'platform_name' => 'LinkedIn Page',
                'handle' => 'PT Kopi Nusantara Sejahtera',
                'account_type' => 'Company Page',
                'status' => 'expiring',
                'status_label' => 'Token Segera Berakhir',
                'token_expires' => '2 hari lagi',
                'last_sync' => '29 Nov 2026, 17:20 WIB',
                'api_ready' => true,
            ],
            [
                'id' => 'acc-tt-1',
                'platform' => 'tiktok',
                'platform_name' => 'TikTok Business',
                'handle' => '@kopinusantara',
                'account_type' => 'Business Account',
                'status' => 'needs_reauth',
                'status_label' => 'Perlu Autentikasi Ulang',
                'token_expires' => 'Kedaluwarsa',
                'last_sync' => '27 Nov 2026, 11:00 WIB',
                'api_ready' => true,
            ],
            [
                'id' => 'acc-threads-1',
                'platform' => 'threads',
                'platform_name' => 'Threads',
                'handle' => '@kopinusantara.id',
                'account_type' => 'Threads by Instagram',
                'status' => 'connected',
                'status_label' => 'Terhubung',
                'token_expires' => '55 hari lagi',
                'last_sync' => '30 Nov 2026, 09:40 WIB',
                'api_ready' => true,
            ],
        ];
    }

    public static function platformConnectors(): array
    {
        return [
            ['platform' => 'instagram', 'name' => 'Instagram', 'auth_method' => 'Meta Graph OAuth 2.0', 'api_active' => true, 'note' => 'Mendukung Feed Image, Carousel, Story, & Reels (Akun Bisnis/Kreator).'],
            ['platform' => 'facebook', 'name' => 'Facebook', 'auth_method' => 'Meta Pages OAuth 2.0', 'api_active' => true, 'note' => 'Mendukung publikasi Facebook Page (Feed, Video, Reels).'],
            ['platform' => 'tiktok', 'name' => 'TikTok', 'auth_method' => 'TikTok Content Posting API', 'api_active' => true, 'note' => 'Mendukung video vertikal 9:16 hingga 500 MB dengan status audit API.'],
            ['platform' => 'youtube', 'name' => 'YouTube', 'auth_method' => 'Google OAuth 2.0 + Data API v3', 'api_active' => true, 'note' => 'Mendukung upload Video, Shorts, & Custom Thumbnail.'],
            ['platform' => 'linkedin', 'name' => 'LinkedIn', 'auth_method' => 'LinkedIn OAuth 2.0', 'api_active' => true, 'note' => 'Mendukung Company Page & profil profesional.'],
            ['platform' => 'threads', 'name' => 'Threads', 'auth_method' => 'Meta Threads OAuth 2.0', 'api_active' => true, 'note' => 'Mendukung posting teks, gambar, carousel, & video pendek terhubung akun Instagram.'],
        ];
    }

    public static function wordpressSites(): array
    {
        return [
            [
                'id' => 'wp-01',
                'name' => 'Blog Kopi Nusantara',
                'url' => 'https://blog.kopinusantara.id',
                'auth_method' => 'Application Password (HTTPS)',
                'username' => 'editor_api',
                'status' => 'connected',
                'status_label' => 'REST API Aktif',
                'wp_version' => '6.7.1',
                'last_checked' => '30 Nov 2026, 10:15 WIB',
                'categories' => ['Resep Seduh', 'Edukasi Kopi', 'Promo Outlet', 'Kisah Petani'],
                'tags' => ['arabika', 'v60', 'gayo', 'espresso', 'promo'],
                'published_count' => 28,
            ],
            [
                'id' => 'wp-02',
                'name' => 'Jurnal Roastery Indonesia',
                'url' => 'https://roastery.kopinusantara.id',
                'auth_method' => 'Application Password (HTTPS)',
                'username' => 'socialflow_bot',
                'status' => 'connected',
                'status_label' => 'REST API Aktif',
                'wp_version' => '6.6.2',
                'last_checked' => '30 Nov 2026, 09:05 WIB',
                'categories' => ['Roasting Profile', 'Single Origin', 'B2B Kafe'],
                'tags' => ['roasting', 'kintamani', 'flores', 'wholesale'],
                'published_count' => 14,
            ],
        ];
    }

    public static function publicationQueue(): array
    {
        return [
            [
                'id' => 'JOB-9421',
                'idempotency_key' => 'sf_idem_9421_ig_20261130',
                'title' => 'Peluncuran Single Origin Gayo Honey Process',
                'platform' => 'instagram',
                'platform_label' => 'Instagram Feed Portrait',
                'account' => '@kopinusantara.id',
                'scheduled_at' => '30 Nov 2026, 12:00 WIB',
                'status' => 'Pending',
                'retry_info' => '0 / 3 percobaan',
                'log_detail' => 'Menunggu jendela eksekusi Laravel Scheduler (Asia/Jakarta). Kunci idempotensi siap.',
            ],
            [
                'id' => 'JOB-9422',
                'idempotency_key' => 'sf_idem_9422_wp_20261130',
                'title' => 'Artikel: Teknik Pour Over V60 untuk Pemula',
                'platform' => 'wordpress',
                'platform_label' => 'WordPress REST API',
                'account' => 'blog.kopinusantara.id',
                'scheduled_at' => '30 Nov 2026, 11:30 WIB',
                'status' => 'Processing',
                'retry_info' => '1 / 3 percobaan',
                'log_detail' => 'Mengunggah Featured Image (1200×630) ke /wp-json/wp/v2/media sebelum menerbitkan artikel.',
            ],
            [
                'id' => 'JOB-9418',
                'idempotency_key' => 'sf_idem_9418_fb_20261130',
                'title' => 'Promo Bundling Akhir Tahun 2026',
                'platform' => 'facebook',
                'platform_label' => 'Facebook Page',
                'account' => 'Kopi Nusantara Official',
                'scheduled_at' => '30 Nov 2026, 09:00 WIB',
                'status' => 'Published',
                'retry_info' => 'Berhasil pada percobaan ke-1',
                'log_detail' => 'HTTP 200 OK • Post ID: fb_109384719283 • Terbit tepat pukul 09:00:04 WIB.',
            ],
            [
                'id' => 'JOB-9415',
                'idempotency_key' => 'sf_idem_9415_tt_20261130',
                'title' => 'Behind the Scene Roasting Batch #48',
                'platform' => 'tiktok',
                'platform_label' => 'TikTok Vertical Video',
                'account' => '@kopinusantara',
                'scheduled_at' => '30 Nov 2026, 08:30 WIB',
                'status' => 'Needs Action',
                'retry_info' => 'Dihentikan (Error Permanen)',
                'log_detail' => '401 Unauthorized: Token OAuth TikTok telah dicabut/kedaluwarsa. Sistem tidak melakukan retry otomatis. Lakukan autentikasi ulang akun.',
            ],
            [
                'id' => 'JOB-9412',
                'idempotency_key' => 'sf_idem_9412_li_20261129',
                'title' => 'Laporan Panen Mitra Petani Kopi Aceh 2026',
                'platform' => 'linkedin',
                'platform_label' => 'LinkedIn Company',
                'account' => 'PT Kopi Nusantara Sejahtera',
                'scheduled_at' => '29 Nov 2026, 16:00 WIB',
                'status' => 'Failed',
                'retry_info' => '3 / 3 (Exponential Backoff)',
                'log_detail' => '503 Service Unavailable dari LinkedIn Media Endpoint setelah 3x retry (30s, 120s, 300s). Klik Coba Lagi untuk antrekan ulang.',
            ],
            [
                'id' => 'JOB-9409',
                'idempotency_key' => 'sf_idem_9409_yt_20261129',
                'title' => 'Teaser Kafe Baru Kemang',
                'platform' => 'youtube',
                'platform_label' => 'YouTube Shorts',
                'account' => 'Kopi Nusantara TV',
                'scheduled_at' => '29 Nov 2026, 14:00 WIB',
                'status' => 'Cancelled',
                'retry_info' => 'Dibatalkan pengguna',
                'log_detail' => 'Dibatalkan oleh Editor (Nadia Putri) sebelum waktu publikasi.',
            ],
        ];
    }

    public static function mediaLibrary(): array
    {
        return [
            [
                'id' => 'MED-101',
                'name' => 'gayo-honey-campaign-master.png',
                'type' => 'image',
                'dimensions' => '1600 × 1600 px',
                'ratio' => '1:1',
                'size' => '2,4 MB',
                'uploaded_at' => '30 Nov 2026, 08:45 WIB',
                'uploaded_by' => 'Nadia Putri',
                'quality_status' => 'Lolos Smart Crop',
                'palette' => ['#8264AD', '#F5F3F8', '#F06930'],
                'variants' => [
                    ['label' => 'Instagram Feed Portrait', 'size' => '1080 × 1350', 'method' => 'Smart Crop AI', 'status' => 'Aman'],
                    ['label' => 'Instagram Story / WA Status', 'size' => '1080 × 1920', 'method' => 'Smart Background Fill', 'status' => 'Aman'],
                    ['label' => 'WordPress Featured Image', 'size' => '1200 × 630', 'method' => 'Smart Background Fill', 'status' => 'Peringatan Teks Dekat Batas'],
                ],
            ],
            [
                'id' => 'MED-102',
                'name' => 'barista-pour-over-v60.jpg',
                'type' => 'image',
                'dimensions' => '2400 × 1600 px',
                'ratio' => '3:2',
                'size' => '3,1 MB',
                'uploaded_at' => '29 Nov 2026, 15:20 WIB',
                'uploaded_by' => 'Raka Pratama',
                'quality_status' => 'Lolos Smart Crop',
                'palette' => ['#5B4082', '#EFEBF6', '#2D2935'],
                'variants' => [
                    ['label' => 'WordPress Featured Image', 'size' => '1200 × 630', 'method' => 'Smart Crop AI', 'status' => 'Aman'],
                    ['label' => 'YouTube Thumbnail', 'size' => '1280 × 720', 'method' => 'Smart Crop AI', 'status' => 'Aman'],
                    ['label' => 'LinkedIn Feed Square', 'size' => '1200 × 1200', 'method' => 'Smart Crop AI', 'status' => 'Aman'],
                ],
            ],
            [
                'id' => 'MED-103',
                'name' => 'roasting-batch-48-vertical.mp4',
                'type' => 'video',
                'dimensions' => '1080 × 1920 px',
                'ratio' => '9:16',
                'size' => '28,6 MB',
                'uploaded_at' => '29 Nov 2026, 11:10 WIB',
                'uploaded_by' => 'Dimas Wijaya',
                'quality_status' => 'Video Vertikal Siap',
                'palette' => ['#2D2935', '#F06930', '#8264AD'],
                'variants' => [
                    ['label' => 'TikTok Vertical Video', 'size' => '1080 × 1920', 'method' => 'Asli 9:16', 'status' => 'Aman'],
                    ['label' => 'YouTube Shorts', 'size' => '1080 × 1920', 'method' => 'Asli 9:16', 'status' => 'Aman'],
                    ['label' => 'Instagram Reels', 'size' => '1080 × 1920', 'method' => 'Asli 9:16', 'status' => 'Aman'],
                ],
            ],
            [
                'id' => 'MED-104',
                'name' => 'promo-bundling-desember.webp',
                'type' => 'image',
                'dimensions' => '1080 × 1350 px',
                'ratio' => '4:5',
                'size' => '1,2 MB',
                'uploaded_at' => '28 Nov 2026, 14:05 WIB',
                'uploaded_by' => 'Nadia Putri',
                'quality_status' => 'Perlu Cek Crop 16:9',
                'palette' => ['#F06930', '#8264AD', '#FFFFFF'],
                'variants' => [
                    ['label' => 'Instagram Feed Portrait', 'size' => '1080 × 1350', 'method' => 'Asli 4:5', 'status' => 'Aman'],
                    ['label' => 'Facebook Feed Square', 'size' => '1080 × 1080', 'method' => 'Smart Crop AI', 'status' => 'Aman'],
                ],
            ],
        ];
    }

    public static function whatsappStatuses(): array
    {
        return [
            [
                'id' => 'WA-301',
                'title' => 'Promo Kopi Susu Gula Aren Beli 2 Gratis 1',
                'caption' => "Siang ini jangan lupa mampir ke outlet Kopi Nusantara terdekat! Beli 2 Es Kopi Susu Gula Aren GRATIS 1 khusus jam 12.00 - 15.00 WIB. Tunjukkan Status ini ke kasir ya!",
                'media_type' => 'Gambar (1080 × 1920 • 9:16)',
                'scheduled_at' => '30 Nov 2026, 12:00 WIB',
                'status' => 'Scheduled Reminder',
                'pic' => 'Nadia Putri',
                'note' => 'Pengingat akan dikirim via Email & Notifikasi Dashboard 15 menit sebelum jadwal.',
            ],
            [
                'id' => 'WA-302',
                'title' => 'Restock Beans Aceh Gayo Honey 250gr',
                'caption' => "Fresh roast baru turun dari roastery! Gayo Honey Process tersedia lagi dalam kemasan 250gr & 1kg. Balas Status ini untuk order cepat.",
                'media_type' => 'Video Vertikal (1080 × 1920 • 18 dtk)',
                'scheduled_at' => '30 Nov 2026, 09:30 WIB',
                'status' => 'Reminder Sent',
                'pic' => 'Raka Pratama',
                'note' => 'Pengingat sudah dikirim pada 09:15 WIB. Silakan unggah manual ke WhatsApp lalu tandai selesai.',
            ],
            [
                'id' => 'WA-303',
                'title' => 'Quote Pagi & Jam Buka Outlet',
                'caption' => "Selamat pagi! Semua outlet Kopi Nusantara sudah buka mulai pukul 07:30 WIB. Awali pekanmu dengan seduhan terbaik.",
                'media_type' => 'Gambar (1080 × 1920 • 9:16)',
                'scheduled_at' => '30 Nov 2026, 07:30 WIB',
                'status' => 'Published Manually',
                'pic' => 'Siti Aminah',
                'note' => 'Ditandai sudah dipublikasikan oleh Siti Aminah pada 07:34 WIB.',
            ],
            [
                'id' => 'WA-304',
                'title' => 'Teaser Menu Musiman Desember',
                'caption' => "Sesuatu yang hangat & rempah akan hadir minggu depan. Tebak rasa barunya?",
                'media_type' => 'Gambar (1080 × 1920 • 9:16)',
                'scheduled_at' => 'Belum dijadwalkan',
                'status' => 'Draft',
                'pic' => 'Nadia Putri',
                'note' => 'Menunggu finalisasi visual Smart Resize 9:16.',
            ],
            [
                'id' => 'WA-305',
                'title' => 'Pengumuman Maintenance Toko Online',
                'caption' => "Website order sedang pemeliharaan singkat.",
                'media_type' => 'Gambar (1080 × 1920 • 9:16)',
                'scheduled_at' => '29 Nov 2026, 22:00 WIB',
                'status' => 'Cancelled',
                'pic' => 'Raka Pratama',
                'note' => 'Dibatalkan karena pemeliharaan dipindah ke tengah malam.',
            ],
        ];
    }

    public static function teamMembers(): array
    {
        return [
            ['name' => 'Admin SocialFlow', 'email' => 'admin@socialflow.id', 'role' => 'Super Admin', 'status' => 'Aktif', 'last_active' => 'Online sekarang', 'initials' => 'AS'],
            ['name' => 'Nadia Putri', 'email' => 'nadia@kopinusantara.id', 'role' => 'Admin', 'status' => 'Aktif', 'last_active' => '12 menit lalu', 'initials' => 'NP'],
            ['name' => 'Dimas Wijaya', 'email' => 'dimas@kopinusantara.id', 'role' => 'Editor', 'status' => 'Aktif', 'last_active' => '1 jam lalu', 'initials' => 'DW'],
            ['name' => 'Siti Aminah', 'email' => 'siti@kopinusantara.id', 'role' => 'Publisher', 'status' => 'Aktif', 'last_active' => '3 jam lalu', 'initials' => 'SA'],
            ['name' => 'Budi Santoso', 'email' => 'budi@kopinusantara.id', 'role' => 'Viewer', 'status' => 'Aktif', 'last_active' => 'Kemarin, 18:10 WIB', 'initials' => 'BS'],
        ];
    }

    public static function teamInvitations(): array
    {
        return [
            ['email' => 'hana.design@kopinusantara.id', 'role' => 'Editor', 'invited_by' => 'Raka Pratama', 'expires_at' => '3 Des 2026', 'status' => 'Menunggu Konfirmasi'],
            ['email' => 'audit.eksternal@agency.id', 'role' => 'Viewer', 'invited_by' => 'Nadia Putri', 'expires_at' => '5 Des 2026', 'status' => 'Menunggu Konfirmasi'],
        ];
    }

    public static function roleMatrix(): array
    {
        return [
            ['role' => 'Super Admin', 'desc' => 'Pemilik workspace sekaligus Super Admin platform dengan kendali penuh atas seluruh fitur, tim, langganan, dan pengaturan SaaS.', 'perms' => ['Kelola Workspace & Billing', 'Hubungkan Sosial Media & WordPress', 'Undang & Ubah Role Anggota', 'Buat, Edit, Jadwalkan & Publikasikan Konten', 'Kelola Panel Super Admin & Sistem']],
            ['role' => 'Admin', 'desc' => 'Mengelola operasional harian anggota, kalender, koneksi yang diizinkan, dan publikasi.', 'perms' => ['Kelola Anggota Workspace', 'Kelola Konten & Kalender', 'Kelola Koneksi Akun', 'Jalankan & Pantau Publikasi']],
            ['role' => 'Editor', 'desc' => 'Fokus pada produksi konten, unggah media, AI Smart Resize, dan penyusunan draft.', 'perms' => ['Buat & Edit Konten / Artikel', 'Unggah Media Library', 'Gunakan AI Smart Resize Studio', 'Siapkan Konten untuk Approval']],
            ['role' => 'Publisher', 'desc' => 'Mengatur jadwal publikasi, mengeksekusi antrean, dan memantau log hasil publikasi.', 'perms' => ['Jadwalkan Konten di Kalender', 'Jalankan Publikasi Multi-Platform', 'Pantau Antrean & Retry Job', 'Kelola Pengingat WhatsApp Status']],
            ['role' => 'Viewer', 'desc' => 'Akses baca-saja untuk klien atau manajemen yang meninjau kalender dan status terbit.', 'perms' => ['Lihat Daftar Konten & Draft', 'Lihat Kalender Publikasi', 'Pantau Status Berhasil / Gagal']],
        ];
    }

    public static function plans(): array
    {
        return [
            [
                'id' => 'free',
                'name' => 'Free',
                'monthly_price' => 'Rp 0',
                'annual_price' => 'Rp 0',
                'badge' => 'Gratis Selamanya',
                'description' => 'Untuk mencoba penjadwalan konten dasar secara personal.',
                'limits' => ['1 Workspace', '2 Akun Media Sosial', '0 Website WordPress', '1 Anggota Tim', '500 MB Storage', '10 Kredit AI Teks & 2 Gambar/bln'],
                'current' => false,
            ],
            [
                'id' => 'starter',
                'name' => 'Starter',
                'monthly_price' => 'Rp 149.000',
                'annual_price' => 'Rp 119.000',
                'badge' => 'UMKM & Kreator',
                'description' => 'Ideal untuk pemilik bisnis dan kreator yang rutin posting.',
                'limits' => ['1 Workspace', '5 Akun Media Sosial', '1 Website WordPress', '3 Anggota Tim', '5 GB Storage', '100 Kredit AI Teks & 15 Gambar/bln'],
                'current' => false,
            ],
            [
                'id' => 'pro',
                'name' => 'Pro',
                'monthly_price' => 'Rp 349.000',
                'annual_price' => 'Rp 279.000',
                'badge' => 'Paket Aktif',
                'description' => 'Lengkap dengan AI Smart Resize Studio & kolaborasi tim.',
                'limits' => ['3 Workspace', '15 Akun Media Sosial', '5 Website WordPress', '10 Anggota Tim', '20 GB Storage', '500 Kredit AI Teks & 60 Gambar/bln'],
                'current' => true,
            ],
            [
                'id' => 'agency',
                'name' => 'Agency',
                'monthly_price' => 'Rp 899.000',
                'annual_price' => 'Rp 719.000',
                'badge' => 'Skala Agensi',
                'description' => 'Multi-klien tanpa batas dengan kuota media dan anggota besar.',
                'limits' => ['15 Workspace', '50 Akun Media Sosial', '25 Website WordPress', 'Anggota Tidak Terbatas', '100 GB Storage', '2.000 Kredit AI + Opsi API Key Sendiri (BYOK)'],
                'current' => false,
            ],
        ];
    }

    public static function paymentsHistory(): array
    {
        return [
            ['invoice' => 'INV-2026-1104', 'date' => '01 Nov 2026', 'plan' => 'Pro Bulanan', 'amount' => 'Rp 349.000', 'method' => 'QRIS / Virtual Account BCA', 'status' => 'Lunas'],
            ['invoice' => 'INV-2026-1004', 'date' => '01 Okt 2026', 'plan' => 'Pro Bulanan', 'amount' => 'Rp 349.000', 'method' => 'Virtual Account Mandiri', 'status' => 'Lunas'],
            ['invoice' => 'INV-2026-0912', 'date' => '15 Sep 2026', 'plan' => 'Add-on Storage 10GB', 'amount' => 'Rp 75.000', 'method' => 'Kartu Kredit', 'status' => 'Gagal'],
            ['invoice' => 'INV-2026-0904', 'date' => '01 Sep 2026', 'plan' => 'Starter Bulanan', 'amount' => 'Rp 149.000', 'method' => 'QRIS', 'status' => 'Lunas'],
        ];
    }

    public static function calendarEvents(): array
    {
        return [
            ['day' => 2, 'time' => '09:00', 'title' => 'Tips Seduh Manual Brew', 'platform' => 'instagram', 'account' => '@kopinusantara.id', 'status' => 'Published'],
            ['day' => 5, 'time' => '13:00', 'title' => 'Artikel Asal Kopi Flores', 'platform' => 'wordpress', 'account' => 'blog.kopinusantara.id', 'status' => 'Published'],
            ['day' => 10, 'time' => '17:00', 'title' => 'Reels Latte Art Challenge', 'platform' => 'tiktok', 'account' => '@kopinusantara', 'status' => 'Published'],
            ['day' => 14, 'time' => '10:00', 'title' => 'Update Kemitraan B2B', 'platform' => 'linkedin', 'account' => 'PT Kopi Nusantara', 'status' => 'Published'],
            ['day' => 18, 'time' => '19:00', 'title' => 'Highlight Promo Payday', 'platform' => 'facebook', 'account' => 'Kopi Nusantara Official', 'status' => 'Published'],
            ['day' => 24, 'time' => '11:00', 'title' => 'Review Mesin Espresso Rumahan', 'platform' => 'youtube', 'account' => 'Kopi Nusantara TV', 'status' => 'Published'],
            ['day' => 29, 'time' => '16:00', 'title' => 'Laporan Panen Petani Aceh', 'platform' => 'linkedin', 'account' => 'PT Kopi Nusantara', 'status' => 'Failed'],
            ['day' => 30, 'time' => '09:00', 'title' => 'Promo Bundling Akhir Tahun', 'platform' => 'facebook', 'account' => 'Kopi Nusantara Official', 'status' => 'Published'],
            ['day' => 30, 'time' => '11:30', 'title' => 'Artikel Pour Over V60', 'platform' => 'wordpress', 'account' => 'blog.kopinusantara.id', 'status' => 'Processing'],
            ['day' => 30, 'time' => '12:00', 'title' => 'Gayo Honey Feed Portrait', 'platform' => 'instagram', 'account' => '@kopinusantara.id', 'status' => 'Pending'],
            ['day' => 30, 'time' => '12:00', 'title' => 'WA Status Promo Siang', 'platform' => 'whatsapp', 'account' => 'WhatsApp Status', 'status' => 'Scheduled Reminder'],
            ['day' => 1, 'next_month' => true, 'time' => '10:00', 'title' => 'Menu Musiman Desember (Draft)', 'platform' => 'instagram', 'account' => '@kopinusantara.id', 'status' => 'Draft'],
        ];
    }

    public static function activityLogs(): array
    {
        return [
            ['time' => '30 Nov 2026, 10:25 WIB', 'actor' => 'Nadia Putri', 'action' => 'Menjalankan AI Smart Resize Studio', 'detail' => 'Membuat 3 varian rasio untuk gayo-honey-campaign-master.png'],
            ['time' => '30 Nov 2026, 09:42 WIB', 'actor' => 'Raka Pratama', 'action' => 'Menguji Koneksi WordPress REST API', 'detail' => 'blog.kopinusantara.id merespons HTTP 200 OK'],
            ['time' => '30 Nov 2026, 09:00 WIB', 'actor' => 'Scheduler Engine', 'action' => 'Publikasi Job JOB-9418 Berhasil', 'detail' => 'Terbit ke Facebook Page Kopi Nusantara Official'],
            ['time' => '29 Nov 2026, 18:30 WIB', 'actor' => 'Raka Pratama', 'action' => 'Mengundang Anggota Baru', 'detail' => 'Undangan dikirim ke hana.design@kopinusantara.id (Role: Editor)'],
        ];
    }

    public static function aiProviders(): array
    {
        return [
            [
                'name' => 'Google Gemini 2.5 Flash',
                'role' => 'Copywriting, Artikel WP & Deteksi Objek Smart Crop',
                'mode' => 'Teks & Vision',
                'status' => 'Aktif',
                'latency' => '~1,1 dtk',
                'endpoint' => 'generativelanguage.googleapis.com (HTTPS)',
            ],
            [
                'name' => 'Imagen 3 / Flux Pro API',
                'role' => 'Text-to-Image & Product Background',
                'mode' => 'Generasi Gambar',
                'status' => 'Aktif',
                'latency' => '~5,4 dtk',
                'endpoint' => 'Cloud Image REST API (HTTPS)',
            ],
            [
                'name' => 'OpenAI GPT-4o mini',
                'role' => 'Fallback Copywriting Opsional',
                'mode' => 'Teks Cadangan',
                'status' => 'Siaga / Cadangan',
                'latency' => '-',
                'endpoint' => 'api.openai.com (HTTPS)',
            ],
        ];
    }
}
