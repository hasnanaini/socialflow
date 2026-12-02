<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AiGeneration;
use App\Models\MediaFile;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\PlatformPreset;
use App\Models\Post;
use App\Models\PostPlatform;
use App\Models\PublicationLog;
use App\Models\ScheduledPost;
use App\Models\SocialAccount;
use App\Models\Subscription;
use App\Models\UsageRecord;
use App\Models\User;
use App\Models\WordPressSite;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use App\Models\WorkspaceNotification;
use App\Services\WorkspaceContextService;
use Illuminate\Database\Seeder;

class DemoWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        app(WorkspaceContextService::class)->ensureSystemCatalogSeeded();

        $owner = User::where('email', 'admin@socialflow.id')->first();
        if (! $owner) {
            return;
        }

        $proPlan = Plan::where('slug', 'pro')->first();
        $starterPlan = Plan::where('slug', 'starter')->first();

        $wsMain = Workspace::updateOrCreate(
            ['slug' => 'kopi-nusantara-official'],
            [
                'owner_id' => $owner->id,
                'name' => 'Kopi Nusantara Official',
                'timezone' => 'Asia/Jakarta',
                'ai_assist_enabled' => true,
                'brand_voice_tone' => 'Ramah & Profesional',
                'brand_description' => 'Kopi Nusantara adalah roastery dan kedai kopi specialty asli Indonesia yang mengedepankan biji single origin dari petani lokal Aceh, Flores, dan Bali.',
                'brand_avoid_words' => 'murahan, spam, klik di sini, buruan beli',
                'is_active' => true,
            ]
        );

        $wsSecondary = Workspace::updateOrCreate(
            ['slug' => 'glowskin-aesthetic-clinic'],
            [
                'owner_id' => $owner->id,
                'name' => 'GlowSkin Aesthetic Clinic',
                'timezone' => 'Asia/Jakarta',
                'ai_assist_enabled' => true,
                'brand_voice_tone' => 'Santai & Komunikatif',
                'brand_description' => 'Klinik kecantikan dan perawatan kulit modern.',
                'brand_avoid_words' => 'instan ajaib, palsu',
                'is_active' => true,
            ]
        );

        // Team Members (Owner = Super Admin + 4 demo team users)
        WorkspaceMember::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'user_id' => $owner->id],
            ['role' => 'Super Admin', 'status' => 'Aktif', 'last_active_at' => now()]
        );
        WorkspaceMember::updateOrCreate(
            ['workspace_id' => $wsSecondary->id, 'user_id' => $owner->id],
            ['role' => 'Super Admin', 'status' => 'Aktif', 'last_active_at' => now()]
        );

        $teamSpecs = [
            ['name' => 'Nadia Putri', 'email' => 'nadia@kopinusantara.id', 'role' => 'Admin', 'minutes_ago' => 12],
            ['name' => 'Dimas Wijaya', 'email' => 'dimas@kopinusantara.id', 'role' => 'Editor', 'minutes_ago' => 60],
            ['name' => 'Siti Aminah', 'email' => 'siti@kopinusantara.id', 'role' => 'Publisher', 'minutes_ago' => 180],
            ['name' => 'Budi Santoso', 'email' => 'budi@kopinusantara.id', 'role' => 'Viewer', 'minutes_ago' => 900],
        ];

        foreach ($teamSpecs as $tm) {
            $u = User::updateOrCreate(
                ['email' => $tm['email']],
                [
                    'name' => $tm['name'],
                    'password' => 'password123',
                    'role' => $tm['role'],
                    'workspace_name' => $wsMain->name,
                    'timezone' => 'Asia/Jakarta',
                    'email_verified_at' => now(),
                ]
            );

            WorkspaceMember::updateOrCreate(
                ['workspace_id' => $wsMain->id, 'user_id' => $u->id],
                [
                    'role' => $tm['role'],
                    'status' => 'Aktif',
                    'last_active_at' => now()->subMinutes($tm['minutes_ago']),
                ]
            );
        }

        // Invitations
        WorkspaceInvitation::updateOrCreate(
            ['token' => 'inv-hana-kopinusantara'],
            [
                'workspace_id' => $wsMain->id,
                'invited_by' => $owner->id,
                'email' => 'hana.design@kopinusantara.id',
                'role' => 'Editor',
                'status' => 'Menunggu Konfirmasi',
                'expires_at' => now()->addDays(3),
            ]
        );
        WorkspaceInvitation::updateOrCreate(
            ['token' => 'inv-audit-agency'],
            [
                'workspace_id' => $wsMain->id,
                'invited_by' => $owner->id,
                'email' => 'audit.eksternal@agency.id',
                'role' => 'Viewer',
                'status' => 'Menunggu Konfirmasi',
                'expires_at' => now()->addDays(5),
            ]
        );

        // Subscriptions & Payments
        $subMain = Subscription::updateOrCreate(
            ['workspace_id' => $wsMain->id],
            [
                'plan_id' => $proPlan->id,
                'billing_cycle' => 'monthly',
                'status' => 'active',
                'trial_ends_at' => now()->addDays(14),
                'renews_at' => now()->addMonth(),
            ]
        );

        if ($starterPlan) {
            Subscription::updateOrCreate(
                ['workspace_id' => $wsSecondary->id],
                [
                    'plan_id' => $starterPlan->id,
                    'billing_cycle' => 'monthly',
                    'status' => 'active',
                    'trial_ends_at' => now()->addDays(14),
                    'renews_at' => now()->addMonth(),
                ]
            );
        }

        Payment::updateOrCreate(
            ['invoice_number' => 'INV-2026-1102'],
            [
                'workspace_id' => $wsMain->id,
                'subscription_id' => $subMain->id,
                'plan_name' => 'Pro (Bulanan)',
                'amount' => 349000,
                'payment_method' => 'Virtual Account BCA',
                'status' => 'Lunas',
                'paid_at' => now()->subDays(28),
            ]
        );
        Payment::updateOrCreate(
            ['invoice_number' => 'INV-2026-1002'],
            [
                'workspace_id' => $wsMain->id,
                'subscription_id' => $subMain->id,
                'plan_name' => 'Pro (Bulanan)',
                'amount' => 349000,
                'payment_method' => 'QRIS',
                'status' => 'Lunas',
                'paid_at' => now()->subDays(58),
            ]
        );

        UsageRecord::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'period' => now()->format('Y-m')],
            [
                'storage_used_mb' => 3480,
                'ai_text_used' => 84,
                'ai_image_used' => 12,
                'posts_published_count' => 106,
            ]
        );

        // Social Accounts
        $igAcc = SocialAccount::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'platform' => 'instagram', 'handle' => '@kopinusantara.id'],
            [
                'platform_name' => 'Instagram Business',
                'account_type' => 'Business Creator',
                'access_token' => 'demo_encrypted_ig_token',
                'token_expires_at' => now()->addDays(48),
                'status' => 'connected',
                'api_ready' => true,
                'last_synced_at' => now()->subHours(2),
            ]
        );
        $fbAcc = SocialAccount::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'platform' => 'facebook', 'handle' => 'Kopi Nusantara Official'],
            [
                'platform_name' => 'Facebook Page',
                'account_type' => 'Facebook Page',
                'access_token' => 'demo_encrypted_fb_token',
                'token_expires_at' => now()->addDays(52),
                'status' => 'connected',
                'api_ready' => true,
                'last_synced_at' => now()->subHours(2),
            ]
        );
        $ytAcc = SocialAccount::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'platform' => 'youtube', 'handle' => 'Kopi Nusantara TV'],
            [
                'platform_name' => 'YouTube Channel',
                'account_type' => 'Brand Channel',
                'access_token' => 'demo_encrypted_yt_token',
                'token_expires_at' => null,
                'status' => 'connected',
                'api_ready' => true,
                'last_synced_at' => now()->subHours(3),
            ]
        );
        $liAcc = SocialAccount::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'platform' => 'linkedin', 'handle' => 'PT Kopi Nusantara Sejahtera'],
            [
                'platform_name' => 'LinkedIn Page',
                'account_type' => 'Company Page',
                'access_token' => 'demo_encrypted_li_token',
                'token_expires_at' => now()->addDays(2),
                'status' => 'expiring',
                'api_ready' => true,
                'last_synced_at' => now()->subDay(),
            ]
        );
        $ttAcc = SocialAccount::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'platform' => 'tiktok', 'handle' => '@kopinusantara'],
            [
                'platform_name' => 'TikTok Business',
                'account_type' => 'Business Account',
                'access_token' => null,
                'token_expires_at' => now()->subDay(),
                'status' => 'needs_reauth',
                'api_ready' => true,
                'last_synced_at' => now()->subDays(3),
            ]
        );
        SocialAccount::where('workspace_id', $wsMain->id)->where('platform', 'x')->delete();
        SocialAccount::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'platform' => 'threads', 'handle' => '@kopinusantara.id'],
            [
                'platform_name' => 'Threads',
                'account_type' => 'Threads by Instagram',
                'access_token' => 'demo_encrypted_threads_token',
                'token_expires_at' => now()->addDays(55),
                'status' => 'connected',
                'api_ready' => true,
                'last_synced_at' => now()->subHours(2),
            ]
        );

        // WordPress Sites
        $wpBlog = WordPressSite::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'url' => 'https://blog.kopinusantara.id'],
            [
                'name' => 'Blog Kopi Nusantara',
                'username' => 'editor_api',
                'app_password' => 'demo-wp-app-password-blog',
                'wp_version' => '6.7.1',
                'status' => 'connected',
                'categories' => ['Resep Seduh', 'Edukasi Kopi', 'Promo Outlet', 'Kisah Petani'],
                'tags' => ['arabika', 'v60', 'gayo', 'espresso', 'promo'],
                'published_count' => 28,
                'last_checked_at' => now()->subHour(),
            ]
        );
        WordPressSite::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'url' => 'https://roastery.kopinusantara.id'],
            [
                'name' => 'Jurnal Roastery Indonesia',
                'username' => 'socialflow_bot',
                'app_password' => 'demo-wp-app-password-roastery',
                'wp_version' => '6.6.2',
                'status' => 'connected',
                'categories' => ['Roasting Profile', 'Single Origin', 'B2B Kafe'],
                'tags' => ['roasting', 'kintamani', 'flores', 'wholesale'],
                'published_count' => 14,
                'last_checked_at' => now()->subHours(2),
            ]
        );

        // Media Library
        $med101 = MediaFile::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'code' => 'MED-101'],
            [
                'uploaded_by' => $owner->id,
                'original_name' => 'gayo-honey-campaign-master.png',
                'mime_type' => 'image/png',
                'media_type' => 'image',
                'size_bytes' => 2516582,
                'width' => 1600,
                'height' => 1600,
                'ratio' => '1:1',
                'quality_status' => 'Lolos Smart Crop',
                'variants' => [
                    ['label' => 'Instagram Feed Portrait', 'size' => '1080 × 1350', 'method' => 'Smart Crop AI', 'status' => 'Aman'],
                    ['label' => 'Instagram Story / WA Status', 'size' => '1080 × 1920', 'method' => 'Smart Background Fill', 'status' => 'Aman'],
                    ['label' => 'WordPress Featured Image', 'size' => '1200 × 630', 'method' => 'Smart Background Fill', 'status' => 'Peringatan Teks Dekat Batas'],
                ],
                'source' => 'upload',
            ]
        );
        MediaFile::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'code' => 'MED-102'],
            [
                'uploaded_by' => $owner->id,
                'original_name' => 'barista-pour-over-v60.jpg',
                'mime_type' => 'image/jpeg',
                'media_type' => 'image',
                'size_bytes' => 3250585,
                'width' => 2400,
                'height' => 1600,
                'ratio' => '3:2',
                'quality_status' => 'Lolos Smart Crop',
                'variants' => [
                    ['label' => 'WordPress Featured Image', 'size' => '1200 × 630', 'method' => 'Smart Crop AI', 'status' => 'Aman'],
                    ['label' => 'YouTube Thumbnail', 'size' => '1280 × 720', 'method' => 'Smart Crop AI', 'status' => 'Aman'],
                ],
                'source' => 'upload',
            ]
        );
        MediaFile::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'code' => 'MED-103'],
            [
                'uploaded_by' => $owner->id,
                'original_name' => 'roasting-batch-48-vertical.mp4',
                'mime_type' => 'video/mp4',
                'media_type' => 'video',
                'size_bytes' => 29989273,
                'width' => 1080,
                'height' => 1920,
                'ratio' => '9:16',
                'quality_status' => 'Video Vertikal Siap',
                'variants' => [
                    ['label' => 'TikTok Vertical Video', 'size' => '1080 × 1920', 'method' => 'Asli 9:16', 'status' => 'Aman'],
                    ['label' => 'YouTube Shorts', 'size' => '1080 × 1920', 'method' => 'Asli 9:16', 'status' => 'Aman'],
                ],
                'source' => 'upload',
            ]
        );
        MediaFile::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'code' => 'MED-104'],
            [
                'uploaded_by' => $owner->id,
                'original_name' => 'promo-bundling-desember.webp',
                'mime_type' => 'image/webp',
                'media_type' => 'image',
                'size_bytes' => 1258291,
                'width' => 1080,
                'height' => 1350,
                'ratio' => '4:5',
                'quality_status' => 'Perlu Cek Crop 16:9',
                'variants' => [
                    ['label' => 'Instagram Feed Portrait', 'size' => '1080 × 1350', 'method' => 'Asli 4:5', 'status' => 'Aman'],
                    ['label' => 'Facebook Feed Square', 'size' => '1080 × 1080', 'method' => 'Smart Crop AI', 'status' => 'Aman'],
                ],
                'source' => 'upload',
            ]
        );

        // Templates
        Post::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'template_name' => 'Peluncuran Produk Baru'],
            [
                'user_id' => $owner->id,
                'media_file_id' => $med101->id,
                'content_type' => 'social',
                'title' => 'Peluncuran Produk Baru',
                'master_caption' => 'Baru hadir! Nikmati produk terbaru kami dengan promo spesial minggu ini. Cek detailnya sekarang!',
                'master_hashtags' => '#KopiNusantara #ProdukBaru #PromoMingguIni',
                'is_template' => true,
                'status' => 'template',
            ]
        );
        Post::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'template_name' => 'Artikel Edukasi Mingguan'],
            [
                'user_id' => $owner->id,
                'media_file_id' => $med101->id,
                'content_type' => 'wordpress',
                'title' => 'Artikel Edukasi Mingguan',
                'master_caption' => 'Pelajari tips praktis seputar produk pilihan kami minggu ini.',
                'is_template' => true,
                'status' => 'template',
            ]
        );
        Post::updateOrCreate(
            ['workspace_id' => $wsMain->id, 'template_name' => 'Flash Promo Akhir Pekan'],
            [
                'user_id' => $owner->id,
                'media_file_id' => $med101->id,
                'content_type' => 'social',
                'title' => 'Flash Promo Akhir Pekan',
                'master_caption' => 'Promo khusus akhir pekan! Dapatkan potongan hemat sebelum kehabisan. Balas pesan ini untuk order cepat!',
                'is_template' => true,
                'status' => 'template',
            ]
        );

        // Sample Scheduled Jobs (if none exist yet for wsMain)
        if (ScheduledPost::where('workspace_id', $wsMain->id)->count() === 0) {
            $presetIg = PlatformPreset::where('code', 'ig-portrait')->first();
            $presetWp = PlatformPreset::where('code', 'wp-featured')->first();
            $presetWa = PlatformPreset::where('code', 'wa-status')->first();

            $jobsData = [
                [
                    'job_code' => 'JOB-9421',
                    'idem' => 'sf_idem_9421_ig_20261130',
                    'title' => 'Peluncuran Single Origin Gayo Honey Process',
                    'platform' => 'instagram',
                    'social_account_id' => $igAcc->id,
                    'wordpress_site_id' => null,
                    'preset_id' => $presetIg?->id,
                    'target' => '@kopinusantara.id',
                    'scheduled_at' => now()->addHours(2),
                    'status' => 'Pending',
                    'attempts' => 0,
                    'log' => 'Menunggu jendela eksekusi Scheduler (Asia/Jakarta). Kunci idempotensi siap.',
                    'caption' => 'Nikmati kesegaran Single Origin Aceh Gayo Honey Process hari ini!',
                ],
                [
                    'job_code' => 'JOB-9422',
                    'idem' => 'sf_idem_9422_wp_20261130',
                    'title' => 'Artikel: Teknik Pour Over V60 untuk Pemula',
                    'platform' => 'wordpress',
                    'social_account_id' => null,
                    'wordpress_site_id' => $wpBlog->id,
                    'preset_id' => $presetWp?->id,
                    'target' => 'blog.kopinusantara.id',
                    'scheduled_at' => now()->addHour(),
                    'status' => 'Processing',
                    'attempts' => 1,
                    'log' => 'Mengunggah Featured Image (1200×630) ke /wp-json/wp/v2/media sebelum menerbitkan artikel.',
                    'caption' => 'Panduan lengkap teknik seduh V60 untuk pemula.',
                ],
                [
                    'job_code' => 'JOB-9418',
                    'idem' => 'sf_idem_9418_fb_20261130',
                    'title' => 'Promo Bundling Akhir Tahun 2026',
                    'platform' => 'facebook',
                    'social_account_id' => $fbAcc->id,
                    'wordpress_site_id' => null,
                    'preset_id' => null,
                    'target' => 'Kopi Nusantara Official',
                    'scheduled_at' => now()->subHours(2),
                    'status' => 'Published',
                    'attempts' => 1,
                    'log' => 'HTTP 200 OK • Post ID: fb_109384719283 • Terbit tepat waktu.',
                    'external_id' => 'fb_109384719283',
                    'caption' => 'Promo Bundling Akhir Tahun kini tersedia di seluruh outlet.',
                ],
                [
                    'job_code' => 'JOB-9415',
                    'idem' => 'sf_idem_9415_tt_20261130',
                    'title' => 'Behind the Scene Roasting Batch #48',
                    'platform' => 'tiktok',
                    'social_account_id' => $ttAcc->id,
                    'wordpress_site_id' => null,
                    'preset_id' => null,
                    'target' => '@kopinusantara',
                    'scheduled_at' => now()->subHours(3),
                    'status' => 'Needs Action',
                    'attempts' => 1,
                    'log' => '401 Unauthorized: Token OAuth TikTok telah dicabut/kedaluwarsa. Lakukan autentikasi ulang akun.',
                    'caption' => 'Proses roasting batch #48 langsung dari roastery.',
                ],
                [
                    'job_code' => 'JOB-9412',
                    'idem' => 'sf_idem_9412_li_20261129',
                    'title' => 'Laporan Panen Mitra Petani Kopi Aceh 2026',
                    'platform' => 'linkedin',
                    'social_account_id' => $liAcc->id,
                    'wordpress_site_id' => null,
                    'preset_id' => null,
                    'target' => 'PT Kopi Nusantara Sejahtera',
                    'scheduled_at' => now()->subDay(),
                    'status' => 'Failed',
                    'attempts' => 3,
                    'log' => '503 Service Unavailable dari LinkedIn Media Endpoint setelah 3x retry.',
                    'caption' => 'Laporan kolaborasi panen bersama petani mitra Aceh Tengah.',
                ],
                [
                    'job_code' => 'JOB-9409',
                    'idem' => 'sf_idem_9409_yt_20261129',
                    'title' => 'Teaser Kafe Baru Kemang',
                    'platform' => 'youtube',
                    'social_account_id' => $ytAcc->id,
                    'wordpress_site_id' => null,
                    'preset_id' => null,
                    'target' => 'Kopi Nusantara TV',
                    'scheduled_at' => now()->subDay()->subHours(2),
                    'status' => 'Cancelled',
                    'attempts' => 0,
                    'log' => 'Dibatalkan sebelum waktu publikasi.',
                    'caption' => 'Segera hadir outlet baru di Kemang!',
                ],
                [
                    'job_code' => 'WA-301',
                    'idem' => 'sf_idem_wa_301',
                    'title' => 'Promo Kopi Susu Gula Aren Beli 2 Gratis 1',
                    'platform' => 'whatsapp',
                    'social_account_id' => null,
                    'wordpress_site_id' => null,
                    'preset_id' => $presetWa?->id,
                    'target' => 'WhatsApp Status (9:16)',
                    'scheduled_at' => now()->addHours(3),
                    'status' => 'Scheduled Reminder',
                    'attempts' => 0,
                    'log' => 'Pengingat akan dikirim via notifikasi Dashboard sebelum jadwal.',
                    'pic_name' => 'Nadia Putri',
                    'note' => 'Pengingat akan dikirim sebelum jadwal tayang.',
                    'caption' => 'Siang ini jangan lupa mampir! Beli 2 Es Kopi Susu Gula Aren GRATIS 1 khusus jam 12.00 - 15.00 WIB.',
                ],
                [
                    'job_code' => 'WA-302',
                    'idem' => 'sf_idem_wa_302',
                    'title' => 'Restock Beans Aceh Gayo Honey 250gr',
                    'platform' => 'whatsapp',
                    'social_account_id' => null,
                    'wordpress_site_id' => null,
                    'preset_id' => $presetWa?->id,
                    'target' => 'WhatsApp Status (9:16)',
                    'scheduled_at' => now()->subMinutes(30),
                    'status' => 'Reminder Sent',
                    'attempts' => 1,
                    'log' => 'Pengingat sudah dikirim. Silakan unggah manual ke WhatsApp lalu tandai selesai.',
                    'pic_name' => 'Admin SocialFlow',
                    'note' => 'Pengingat sudah dikirim. Silakan unggah manual ke WhatsApp lalu tandai selesai.',
                    'caption' => 'Fresh roast baru turun dari roastery! Gayo Honey Process tersedia lagi.',
                ],
                [
                    'job_code' => 'WA-303',
                    'idem' => 'sf_idem_wa_303',
                    'title' => 'Quote Pagi & Jam Buka Outlet',
                    'platform' => 'whatsapp',
                    'social_account_id' => null,
                    'wordpress_site_id' => null,
                    'preset_id' => $presetWa?->id,
                    'target' => 'WhatsApp Status (9:16)',
                    'scheduled_at' => now()->subHours(4),
                    'status' => 'Published Manually',
                    'attempts' => 1,
                    'log' => 'Ditandai sudah dipublikasikan secara manual.',
                    'pic_name' => 'Siti Aminah',
                    'note' => 'Ditandai sudah dipublikasikan oleh Siti Aminah.',
                    'caption' => 'Selamat pagi! Semua outlet Kopi Nusantara sudah buka mulai pukul 07:30 WIB.',
                ],
            ];

            foreach ($jobsData as $item) {
                $post = Post::create([
                    'workspace_id' => $wsMain->id,
                    'user_id' => $owner->id,
                    'media_file_id' => $med101->id,
                    'content_type' => $item['platform'] === 'wordpress' ? 'wordpress' : 'social',
                    'title' => $item['title'],
                    'master_caption' => $item['caption'],
                    'status' => strtolower($item['status']),
                    'crop_approved' => true,
                ]);

                $pp = PostPlatform::create([
                    'workspace_id' => $wsMain->id,
                    'post_id' => $post->id,
                    'platform' => $item['platform'],
                    'social_account_id' => $item['social_account_id'],
                    'wordpress_site_id' => $item['wordpress_site_id'],
                    'platform_preset_id' => $item['preset_id'],
                    'caption' => $item['caption'],
                    'wp_title' => $item['platform'] === 'wordpress' ? $item['title'] : null,
                    'wp_status' => $item['platform'] === 'wordpress' ? 'future' : null,
                ]);

                $sp = ScheduledPost::create([
                    'workspace_id' => $wsMain->id,
                    'post_id' => $post->id,
                    'post_platform_id' => $pp->id,
                    'job_code' => $item['job_code'],
                    'idempotency_key' => $item['idem'],
                    'platform' => $item['platform'],
                    'target_account_label' => $item['target'],
                    'scheduled_at' => $item['scheduled_at'],
                    'timezone' => 'Asia/Jakarta',
                    'status' => $item['status'],
                    'attempts' => $item['attempts'],
                    'max_attempts' => 3,
                    'published_at' => in_array($item['status'], ['Published', 'Published Manually'], true) ? $item['scheduled_at'] : null,
                    'external_post_id' => $item['external_id'] ?? null,
                    'last_error' => in_array($item['status'], ['Failed', 'Needs Action'], true) ? $item['log'] : null,
                    'pic_name' => $item['pic_name'] ?? $owner->name,
                    'note' => $item['note'] ?? null,
                ]);

                PublicationLog::create([
                    'workspace_id' => $wsMain->id,
                    'scheduled_post_id' => $sp->id,
                    'attempt_number' => max(1, $item['attempts']),
                    'status' => $item['status'],
                    'http_status' => $item['status'] === 'Published' ? 200 : ($item['status'] === 'Needs Action' ? 401 : null),
                    'message' => $item['log'],
                ]);
            }
        }

        // Notifications
        if (WorkspaceNotification::where('workspace_id', $wsMain->id)->count() === 0) {
            WorkspaceNotification::create([
                'workspace_id' => $wsMain->id,
                'title' => 'Pengingat WhatsApp Status',
                'message' => 'Promo Kopi Susu Gula Aren dijadwalkan untuk Status hari ini.',
                'type' => 'warning',
                'action_url' => '/whatsapp-status',
            ]);
            WorkspaceNotification::create([
                'workspace_id' => $wsMain->id,
                'title' => 'Publikasi Berhasil',
                'message' => 'Promo Bundling Akhir Tahun 2026 terbit di Facebook Page.',
                'type' => 'success',
                'action_url' => '/dashboard',
            ]);
            WorkspaceNotification::create([
                'workspace_id' => $wsMain->id,
                'title' => 'Token Hampir Kedaluwarsa',
                'message' => 'Koneksi LinkedIn Company Page berakhir dalam 2 hari. Perbarui izin.',
                'type' => 'error',
                'action_url' => '/social-accounts',
                'read_at' => now(),
            ]);
        }

        // Activity Logs
        if (ActivityLog::where('workspace_id', $wsMain->id)->count() === 0) {
            ActivityLog::create([
                'workspace_id' => $wsMain->id,
                'user_id' => $owner->id,
                'actor_name' => $owner->name,
                'action' => 'Menjadwalkan Konten Multi-Platform',
                'detail' => 'Peluncuran Single Origin Gayo Honey Process ke Instagram & WhatsApp Status.',
            ]);
            ActivityLog::create([
                'workspace_id' => $wsMain->id,
                'user_id' => $owner->id,
                'actor_name' => $owner->name,
                'action' => 'Menghubungkan WordPress REST API',
                'detail' => 'blog.kopinusantara.id terverifikasi via Application Password.',
            ]);
        }

        if (AiGeneration::where('workspace_id', $wsMain->id)->count() === 0) {
            AiGeneration::create([
                'workspace_id' => $wsMain->id,
                'user_id' => $owner->id,
                'type' => 'copy',
                'provider' => 'optional-assist',
                'prompt' => 'Promo Aceh Gayo Honey Process',
                'result_summary' => 'Draf caption peluncuran produk',
                'credits_used' => 1,
                'status' => 'completed',
            ]);
        }
    }
}
