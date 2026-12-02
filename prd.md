# PRODUCT REQUIREMENTS DOCUMENT (PRD)
# Social Media & Website Content Scheduler SaaS

**Versi:** 1.2  
**Platform:** Web Application  
**Framework:** Laravel  
**Hosting:** cPanel Shared Hosting  
**Database:** MySQL  
**Model Bisnis:** Multi-Tenant SaaS  
**Bahasa:** Indonesia  
**Zona Waktu Default:** Asia/Jakarta (WIB)

---

# 1. PROJECT OVERVIEW

## 1.1 Nama Produk

Nama sementara: SocialFlow.

Nama dapat diganti sebelum proses branding dan pengembangan.

## 1.2 Deskripsi Produk

SocialFlow adalah aplikasi SaaS untuk mengelola, menyesuaikan, menjadwalkan, dan mempublikasikan konten ke berbagai platform media sosial dan website WordPress dari satu dashboard.

Pengguna dapat mengunggah satu konten, memilih beberapa platform tujuan, menyesuaikan format gambar dan caption, menentukan jadwal publikasi, serta memantau hasil publikasi.

Aplikasi dilengkapi AI Smart Resize untuk membantu menyesuaikan komposisi gambar terhadap kebutuhan setiap platform, serta **AI Content & Image Assist opsional** (bantuan penulisan caption, draf artikel WordPress, dan pembuatan visual melalui tombol pendamping yang dapat dipakai sesuai kebutuhan tanpa mengganggu alur kerja manual).

Aplikasi menggunakan sistem multi-tenant sehingga banyak pelanggan dapat menggunakan layanan secara bersamaan dengan workspace dan data yang terpisah.

## 1.3 Tujuan Produk

1. Menghemat waktu pengelolaan konten digital.
2. Mempermudah publikasi konten ke berbagai platform.
3. Menyediakan penjadwalan konten otomatis.
4. Mengurangi pekerjaan manual dalam penyesuaian ukuran gambar.
5. Memungkinkan kolaborasi tim dalam pengelolaan konten.
6. Menghasilkan pendapatan melalui paket berlangganan SaaS.

## 1.4 Target Pengguna

- Pemilik bisnis.
- Digital marketer.
- Content creator.
- Digital marketing agency.
- Social media manager.
- Pemilik website WordPress.

---

# 2. PLATFORM YANG DIDUKUNG

## 2.1 Media Sosial

Platform yang direncanakan:

- Instagram
- Facebook
- TikTok
- YouTube
- LinkedIn
- X

Setiap platform diintegrasikan menggunakan API resmi.

Ketersediaan fitur publikasi bergantung pada izin aplikasi, jenis akun, format konten, dan ketentuan API masing-masing platform.

## 2.2 Website

WordPress melalui WordPress REST API.

Pengguna dapat menghubungkan beberapa website WordPress dalam satu workspace.

## 2.3 WhatsApp

WhatsApp hanya digunakan untuk publikasi WhatsApp Status.

Fitur:

- Upload gambar dan video Status.
- Preview format Status.
- Smart Resize ke format vertikal.
- Menentukan waktu Status.
- Menampilkan antrean Status.
- Pengingat publikasi sesuai jadwal.
- Menandai Status sebagai sudah dipublikasikan secara manual.

Publikasi Status otomatis tidak menjadi fitur yang dijanjikan pada versi awal karena WhatsApp Business Platform standar tidak menyediakan API publik untuk mempublikasikan Status.

Sistem tidak boleh menggunakan metode tidak resmi yang berisiko terhadap akun pengguna.

---

# 3. USER ROLES

## 3.1 Super Admin

Pemilik platform SaaS.

Hak akses:

- Mengelola seluruh pengguna.
- Mengelola workspace.
- Mengelola paket berlangganan.
- Mengelola pembayaran.
- Mengatur batas penggunaan.
- Melihat statistik aplikasi.
- Mengelola konfigurasi integrasi.
- Melihat log sistem.
- Mengelola status akun pelanggan.

## 3.2 Workspace Owner

Pemilik workspace pelanggan.

Hak akses:

- Mengelola workspace.
- Menghubungkan akun media sosial.
- Menghubungkan website WordPress.
- Mengundang anggota.
- Mengatur role anggota.
- Mengelola konten.
- Mengatur jadwal publikasi.
- Mengelola langganan workspace.

## 3.3 Admin

Hak akses:

- Mengelola anggota workspace.
- Mengelola konten dan kalender.
- Mengelola koneksi akun yang diizinkan.
- Mengelola publikasi.

## 3.4 Editor

Hak akses:

- Membuat dan mengedit konten.
- Mengunggah media.
- Menggunakan Smart Resize.
- Menyiapkan konten untuk publikasi.

## 3.5 Publisher

Hak akses:

- Menjadwalkan konten.
- Menjalankan publikasi.
- Memantau status publikasi.

## 3.6 Viewer

Hak akses:

- Melihat konten.
- Melihat kalender.
- Melihat status publikasi.

---

# 4. MULTI-TENANT ARCHITECTURE

Aplikasi wajib menggunakan arsitektur multi-tenant.

Setiap pelanggan memiliki workspace sendiri.

Setiap workspace memiliki:

- Anggota.
- Akun media sosial.
- Website WordPress.
- Konten.
- Media library.
- Jadwal publikasi.
- Riwayat publikasi.
- Langganan dan kuota.

Ketentuan keamanan:

1. Setiap data pelanggan harus terhubung dengan workspace_id.
2. Semua akses data harus divalidasi di backend.
3. Pengguna tidak boleh mengakses workspace lain tanpa izin.
4. Workspace Owner hanya dapat mengelola workspace miliknya.
5. Super Admin memiliki akses sesuai kebijakan sistem.
6. Token integrasi harus dienkripsi.
7. Setiap perubahan penting dicatat dalam activity log.

Gunakan shared database dengan workspace_id sebagai pemisah data pada versi awal.

Tidak perlu menggunakan database terpisah untuk setiap pelanggan.

---

# 5. CORE FEATURES

## 5.1 Authentication

- Registrasi.
- Login.
- Logout.
- Forgot password.
- Reset password.
- Verifikasi email.
- Manajemen profil.
- Manajemen sesi.

## 5.2 Workspace Management

- Membuat workspace.
- Mengedit nama workspace.
- Mengatur zona waktu.
- Mengundang anggota.
- Menghapus anggota.
- Mengubah role anggota.
- Berpindah workspace.

## 5.3 Social Account Management

Pengguna dapat menghubungkan akun media sosial melalui OAuth atau mekanisme resmi platform.

- Menambahkan akun.
- Melihat akun terhubung.
- Memperbarui koneksi.
- Memutuskan koneksi.
- Mengetahui status koneksi.
- Menangani token kedaluwarsa.
- Meminta autentikasi ulang jika diperlukan.

Jangan meminta atau menyimpan password akun media sosial pengguna.

## 5.4 WordPress Connection

- Menambahkan website WordPress.
- Mengatur URL website.
- Menghubungkan autentikasi WordPress.
- Menguji koneksi.
- Mengambil daftar kategori dan tag.
- Menampilkan status koneksi.
- Memutuskan koneksi.

Gunakan WordPress REST API.

Untuk autentikasi, dukung metode yang sesuai dengan konfigurasi WordPress, seperti Application Passwords melalui HTTPS.

## 5.5 Content Studio

Content Studio menjadi halaman utama untuk membuat konten.

- Membuat konten baru.
- Mengunggah gambar.
- Mengunggah video.
- Membuat caption.
- Membuat judul.
- Membuat artikel.
- Menyimpan draft.
- Memilih platform tujuan.
- Memilih akun tujuan.
- Menyesuaikan konten untuk setiap platform.
- Menambahkan hashtag.
- Menambahkan link.
- Menambahkan thumbnail jika didukung.
- Menyimpan konten sebagai template.

Konten utama tidak boleh langsung dianggap identik untuk seluruh platform.

Setiap platform harus memiliki versi konten tersendiri.

## 5.6 Multi-Platform Publishing

Pengguna dapat memilih beberapa platform untuk satu konten.

Contoh:

Pengguna mengunggah satu video promosi dan memilih Instagram, Facebook, TikTok, serta YouTube.

Sistem membuat beberapa publication job berdasarkan platform dan akun tujuan.

Setiap job memiliki:

- Platform.
- Akun tujuan.
- Caption.
- Media.
- Jadwal.
- Status.
- Log publikasi.

Jika publikasi ke satu platform gagal, publikasi ke platform lainnya tetap dapat berjalan.

## 5.7 Optional AI Content & Image Assist

Fitur bantuan AI bersifat **opsional (on-demand)** melalui tombol bantuan kontekstual pada area input media, caption, dan artikel.

- **Prinsip Utama (On-Demand & Opsional):** Pengguna bebas mengunggah media dan menulis konten 100% secara manual tanpa menggunakan AI. Jika API AI belum dikonfigurasi atau kuota kredit habis, alur unggah dan publikasi manual tetap berjalan normal.
- **AI Copy & Multi-Platform Caption Assist:** Membantu membuat caption dari ide singkat, memperhalus bahasa, menyarankan hashtag, dan menyesuaikan gaya bahasa untuk tiap platform (Instagram, Facebook, TikTok, YouTube, LinkedIn, X, WhatsApp Status).
- **AI WordPress Article Assist:** Membantu menyusun draf judul SEO, slug URL, kerangka/isi artikel, serta ringkasan (*excerpt*) otomatis dari isi artikel.
- **AI Image Generation Assist:** Mendukung dua mode:
  1. *Ilustrasi / Visual Baru (Text-to-Image)* sesuai rasio platform (`1:1`, `4:5`, `9:16`, `16:9` / `1200×630`).
  2. *Product Scene / Background Assist* yang mempertahankan foto produk asli pengguna 100% tanpa mengubah identitas produk, logo, atau wajah.
- **Brand Voice Workspace (Opsional):** Menyimpan preferensi gaya bahasa per workspace agar hasil teks konsisten dengan karakter brand.
- **Kontrol Pengguna:** Seluruh hasil AI wajib masuk sebagai draf/preview yang dapat diedit atau dibatalkan pengguna sebelum dijadwalkan.

---

# 6. AI SMART RESIZE STUDIO

## 6.1 Tujuan

Membantu pengguna menyesuaikan komposisi gambar untuk berbagai format media sosial tanpa harus mengedit gambar satu per satu.

Fitur ini harus mempertahankan objek penting seperti:

- Wajah.
- Produk.
- Logo.
- Teks promosi.
- Objek utama.
- Elemen visual penting lainnya.

## 6.2 Input

Pengguna dapat mengunggah:

- JPG.
- JPEG.
- PNG.
- WebP.

Sistem membaca dimensi, orientasi, dan rasio gambar asli.

File asli harus tetap disimpan sebagai sumber utama.

## 6.3 Metode Smart Resize

### A. Smart Crop

AI mendeteksi objek penting dan menentukan area crop yang paling sesuai.

Sistem harus menghindari pemotongan wajah, produk, logo, teks, dan objek utama.

### B. Smart Background Fill

Jika gambar tidak cocok dipotong, sistem dapat:

- Menggunakan warna background yang sesuai.
- Menggunakan background blur.
- Memperluas ruang kosong dengan warna atau tekstur sederhana.

Objek utama harus tetap menggunakan gambar asli.

### C. AI Reframe

AI membantu menyusun ulang komposisi gambar untuk rasio berbeda.

Contoh:

Gambar produk 1:1 diubah menjadi format 9:16 dengan ruang tambahan di bagian atas untuk teks promosi.

Fitur generative AI harus bersifat opsional.

Sistem tidak boleh mengubah identitas produk, logo, wajah, atau teks asli tanpa persetujuan pengguna.

### D. Manual Crop Editor

Pengguna dapat:

- Menggeser posisi gambar.
- Mengatur zoom.
- Mengatur area crop.
- Mengubah posisi objek.
- Memilih background.
- Membatalkan perubahan.

## 6.4 Multi-Platform Preview

Tampilkan preview hasil Smart Resize untuk semua platform yang dipilih.

Pengguna dapat:

- Melihat setiap format.
- Membandingkan hasil.
- Memilih metode crop.
- Mengoreksi hasil.
- Menyimpan hasil sebagai media baru.
- Mengganti hasil sebelum publikasi.

## 6.5 AI Crop Quality Check

Sistem harus memeriksa apakah hasil crop berpotensi memotong objek penting.

Jika hasil crop tidak memenuhi kualitas minimum:

- Tampilkan peringatan.
- Sarankan Smart Background Fill.
- Sarankan AI Reframe jika tersedia.
- Izinkan pengguna memperbaiki secara manual.

AI tidak boleh otomatis menerbitkan hasil yang memiliki peringatan kualitas kritis tanpa persetujuan pengguna.

## 6.6 Platform Presets

Preset ukuran harus disimpan sebagai konfigurasi yang dapat diperbarui.

Setiap preset memiliki:

- Platform.
- Jenis konten.
- Aspect ratio.
- Resolusi rekomendasi.
- Batas dimensi.
- Batas ukuran file.
- Format file.
- Safe zone.
- Aturan publikasi.

Preset tidak boleh hardcoded secara permanen.

---

# 7. INITIAL IMAGE PRESETS

Preset berikut merupakan rekomendasi awal dan harus divalidasi terhadap dokumentasi API setiap platform sebelum digunakan untuk publikasi.

| Platform | Format | Resolusi |
|---|---|---|
| Instagram | Feed Square | 1080 × 1080 |
| Instagram | Feed Portrait | 1080 × 1350 |
| Instagram | Story/Reels | 1080 × 1920 |
| Facebook | Feed Square | 1080 × 1080 |
| Facebook | Story/Reels | 1080 × 1920 |
| TikTok | Vertical Video | 1080 × 1920 |
| YouTube | Thumbnail | 1280 × 720 |
| YouTube | Shorts | 1080 × 1920 |
| LinkedIn | Feed Square | 1200 × 1200 |
| X | Image Post | 1200 × 675 |
| WhatsApp | Status | 1080 × 1920 |
| WordPress | Featured Image | 1200 × 630 |

Aplikasi harus membedakan ukuran gambar dan video.

Jangan menggunakan satu preset untuk semua jenis publikasi pada platform yang sama.

---

# 8. CONTENT CALENDAR

- Tampilan bulanan.
- Tampilan mingguan.
- Tampilan harian.
- Tampilan daftar.
- Filter platform.
- Filter akun.
- Filter status.
- Drag and drop untuk mengubah jadwal jika memungkinkan.
- Menampilkan draft.
- Menampilkan jadwal publikasi.
- Menampilkan publikasi yang berhasil.
- Menampilkan publikasi yang gagal.

Kalender harus menggunakan zona waktu workspace.

---

# 9. SCHEDULING ENGINE

## 9.1 Scheduling

Pengguna dapat menentukan tanggal, jam, zona waktu, platform, dan akun tujuan.

Sistem menyimpan jadwal dengan format waktu yang konsisten dan memprosesnya sesuai zona waktu workspace.

## 9.2 Publication Queue

Setiap publikasi harus dibuat sebagai job terpisah.

Status job:

- Pending.
- Processing.
- Published.
- Failed.
- Cancelled.
- Needs Action.

## 9.3 Retry

Jika publikasi gagal karena gangguan sementara:

- Sistem dapat mencoba kembali.
- Gunakan exponential backoff.
- Batasi jumlah retry.
- Simpan pesan error.
- Hindari publikasi ganda.

Jangan mencoba ulang error permanen seperti konten tidak valid atau izin API ditolak tanpa tindakan pengguna.

## 9.4 Idempotency

Setiap publication job harus memiliki identitas unik.

Sistem harus mencegah satu job yang sama dipublikasikan lebih dari satu kali akibat retry atau proses cron yang berjalan bersamaan.

---

# 10. WHATSAPP STATUS MODULE

WhatsApp hanya digunakan untuk WhatsApp Status.

Fitur:

- Upload gambar atau video.
- Smart Resize.
- Preview Status.
- Menentukan waktu pengingat.
- Melihat antrean Status.
- Menandai Status telah dipublikasikan.
- Menyimpan riwayat publikasi manual.

Status:

- Draft.
- Scheduled Reminder.
- Reminder Sent.
- Published Manually.
- Cancelled.

Jangan menggunakan WhatsApp Business Messaging API untuk mengklaim publikasi Status otomatis.

Jangan menggunakan WhatsApp Web automation atau metode tidak resmi.

---

# 11. WORDPRESS PUBLISHER

- Membuat artikel.
- Mengedit artikel.
- Mengatur judul.
- Mengatur isi.
- Mengatur slug.
- Mengatur excerpt.
- Mengatur kategori.
- Mengatur tag.
- Mengunggah featured image.
- Menjadwalkan artikel.
- Menyimpan draft.
- Menerbitkan artikel.
- Memantau status publikasi.

Sistem harus memetakan status artikel internal dengan status WordPress.

Jika WordPress gagal menerima artikel, simpan error dan izinkan pengguna mencoba kembali.

---

# 12. SUBSCRIPTION & BILLING

Aplikasi menggunakan model SaaS berlangganan.

- Free Trial.
- Paket berbayar.
- Upgrade.
- Downgrade.
- Pembatalan langganan.
- Riwayat pembayaran.
- Status pembayaran.
- Status langganan.
- Penanganan pembayaran gagal.
- Pembatasan fitur berdasarkan paket.

Contoh konfigurasi paket:

| Paket | Contoh batas |
|---|---|
| Free | 1 workspace, 2 akun sosial, 10 kredit AI teks & 2 gambar/bln |
| Starter | 5 akun sosial, 1 website, 100 kredit AI teks & 15 gambar/bln |
| Pro | 15 akun sosial, 5 website, 500 kredit AI teks & 60 gambar/bln |
| Agency | 50 akun sosial, banyak anggota, 2.000 kredit AI + opsi BYOK |

Semua batas harus dapat diubah melalui Super Admin.

Angka di atas merupakan contoh awal, bukan harga atau batas final.

---

# 13. DATABASE STRUCTURE

Tabel utama:

1. users
2. workspaces
3. workspace_members
4. workspace_invitations
5. plans
6. subscriptions
7. payments
8. social_accounts
9. wordpress_sites
10. media_files
11. posts
12. post_platforms
13. scheduled_posts
14. publication_logs
15. platform_presets
16. usage_records
17. activity_logs
18. notifications
19. ai_generations (mencatat pemakaian kredit AI teks/gambar per workspace_id)

Setiap tabel yang berisi data milik pelanggan harus memiliki workspace_id atau hubungan yang dapat memvalidasi workspace pemiliknya.

Token API harus dienkripsi.

Database harus memiliki index yang sesuai untuk workspace_id, status, scheduled_at, dan foreign key yang diperlukan.

---

# 14. UI / UX REQUIREMENTS

Desain aplikasi harus profesional, modern, dan tidak terlihat seperti template AI generik.

## 14.1 Design Direction

- Clean SaaS dashboard.
- Minimalis dan profesional.
- Fokus pada produktivitas.
- Navigasi sederhana.
- Komponen konsisten.
- Responsive desktop, tablet, dan mobile.
- Menggunakan kombinasi ungu, oranye, putih, dan lavender muda.
- Mengutamakan keterbacaan dan hierarki visual.
- Menghindari penggunaan warna aksen secara berlebihan.

## 14.2 Recommended Color Palette

Palet warna mengikuti referensi visual login yang diberikan.

| Nama | Hex | Penggunaan |
|---|---|---|
| Primary Purple | #8264AD | Sidebar, navigasi, identitas brand, tombol sekunder |
| Accent Orange | #F06930 | Tombol utama, CTA, Publish, Schedule |
| White | #FFFFFF | Kartu, modal, form, dan area konten |
| Light Lavender | #F5F3F8 | Background halaman dan area sekunder |
| Dark Text | #2D2935 | Judul dan teks utama |
| Muted Text | #7B7285 | Deskripsi, label, dan teks sekunder |
| Success | #16A34A | Status berhasil |
| Warning | #F59E0B | Status peringatan |
| Error | #DC2626 | Status gagal |

## 14.3 Color Usage Rules

### Primary Purple

Digunakan untuk:

- Sidebar.
- Navigasi utama.
- Identitas brand.
- Tombol sekunder.
- Elemen aktif.

### Accent Orange

Digunakan untuk:

- Tombol Publish.
- Tombol Schedule.
- Tombol aksi utama.
- CTA penting.
- Aksi yang memerlukan perhatian pengguna.

Jangan menggunakan oranye pada seluruh tombol atau elemen dekoratif.

### White

Digunakan untuk:

- Kartu dashboard.
- Modal.
- Form.
- Area kerja.
- Konten utama.

### Light Lavender

Digunakan untuk:

- Background dashboard.
- Area sekunder.
- Background halaman Content Studio.
- Area kalender.

### Text Colors

Gunakan Dark Text untuk judul dan teks utama.

Gunakan Muted Text untuk deskripsi dan informasi sekunder.

Pastikan seluruh kombinasi warna memiliki kontras yang memadai.

## 14.4 Main Navigation

- Dashboard.
- Content Studio.
- Media Library.
- Content Calendar.
- Social Accounts.
- WordPress Sites.
- WhatsApp Status.
- Team.
- Subscription.
- Settings.

## 14.5 Main Dashboard

Tampilkan:

- Total konten.
- Jadwal hari ini.
- Konten berhasil dipublikasikan.
- Konten gagal.
- Akun terhubung.
- Storage usage.
- Kalender ringkas.
- Antrean publikasi.

---

# 15. TECHNICAL ARCHITECTURE

## 15.1 Stack

Backend: Laravel.

Frontend: Blade + Livewire.

CSS: Tailwind CSS.

Database: MySQL.

Queue: Laravel Database Queue.

Scheduler: Laravel Scheduler.

Storage: Laravel Filesystem.

Image Processing: Intervention Image.

AI Smart Crop: Provider AI atau computer vision yang mendukung object detection.

AI Reframe: Generative AI provider opsional.

AI Content & Image Assist: Cloud AI Provider Adapter opsional melalui HTTPS (misal Google Gemini API / OpenAI / Image Generation API) tanpa membebani resource lokal cPanel.

WordPress: WordPress REST API.

Social Media: API resmi setiap platform.

## 15.2 Shared Hosting Requirements

Aplikasi harus dapat dijalankan di cPanel shared hosting.

- Gunakan Laravel modular monolith.
- Hindari ketergantungan wajib terhadap Redis.
- Gunakan MySQL untuk database queue.
- Gunakan cPanel Cron Jobs.
- Hindari worker yang harus berjalan terus-menerus jika hosting tidak mendukung.
- Gunakan storage lokal yang aman.
- Jangan menyimpan file sensitif di public directory.
- Pastikan document root mengarah ke public Laravel.
- Gunakan HTTPS.
- Siapkan konfigurasi backup.

## 15.3 Scheduler

Cron Job menjalankan Laravel Scheduler setiap menit.

Contoh:

* * * * * cd /home/USERNAME/app && php artisan schedule:run >> /dev/null 2>&1

Queue diproses melalui cron atau mekanisme proses yang didukung hosting.

Jangan mengandalkan queue worker persisten tanpa memastikan dukungan hosting.

---

# 16. SECURITY REQUIREMENTS

- Password harus di-hash menggunakan mekanisme Laravel.
- Token API harus dienkripsi.
- Semua endpoint harus memiliki autentikasi dan otorisasi.
- Semua data harus divalidasi berdasarkan workspace.
- Gunakan CSRF protection.
- Gunakan rate limiting.
- Validasi file upload.
- Batasi ukuran file berdasarkan paket.
- Cegah akses langsung ke file privat.
- Catat aktivitas penting.
- Jangan menyimpan secret API di source code.
- Gunakan HTTPS.
- Implementasikan backup database.
- Implementasikan penghapusan data pelanggan sesuai kebijakan privasi.

---

# 17. NON-FUNCTIONAL REQUIREMENTS

- Responsive.
- Aman untuk multi-tenant.
- Mendukung banyak workspace.
- Mendukung banyak akun per workspace.
- Menangani kegagalan API.
- Memiliki log publikasi.
- Memiliki backup.
- Memiliki monitoring penggunaan.
- Memiliki mekanisme retry.
- Memiliki pencegahan duplicate publication.
- Mendukung peningkatan kapasitas hosting.

---

# 18. DEVELOPMENT ROADMAP

## Phase 1 — Foundation

- Laravel setup.
- Authentication.
- Workspace.
- Role & permission.
- Database.
- Dashboard.

## Phase 2 — Content Management

- Content Studio.
- Media Library.
- Draft management.
- Content Calendar.
- Manual scheduling.

## Phase 3 — Smart Resize & Optional AI Assist

- Upload gambar.
- Image metadata detection.
- Platform presets.
- Smart Crop.
- Background Fill.
- Manual Crop Editor.
- Multi-Platform Preview.
- Optional AI Content & Image Assist adapter (teks, artikel, & visual).

## Phase 4 — Publishing

- WordPress integration.
- Social account integration.
- Publication Queue.
- Scheduler.
- Retry.
- Publication Monitoring.

## Phase 5 — WhatsApp Status

- Status content management.
- Vertical image presets.
- Reminder scheduling.
- Manual publication tracking.

## Phase 6 — SaaS Billing

- Subscription plans.
- Payment gateway.
- Usage limits.
- Billing dashboard.
- Super Admin.

## Phase 7 — Testing & Deployment

- Unit testing.
- Feature testing.
- Security testing.
- Multi-tenant isolation testing.
- API integration testing.
- cPanel deployment.
- Backup configuration.

---

# 19. ACCEPTANCE CRITERIA

Aplikasi dinyatakan memenuhi MVP apabila:

1. Pengguna dapat registrasi dan login.
2. Pengguna dapat membuat workspace.
3. Workspace dapat mengundang anggota.
4. Data antar-workspace terisolasi.
5. Pengguna dapat mengunggah konten.
6. Pengguna dapat membuat dan mengedit draft.
7. Pengguna dapat memilih platform tujuan.
8. Pengguna dapat membuat versi konten per platform.
9. Pengguna dapat menggunakan Smart Resize.
10. Pengguna dapat melihat preview hasil crop.
11. Pengguna dapat menjadwalkan publikasi.
12. Sistem dapat memproses job publikasi.
13. Sistem dapat menyimpan status dan error.
14. Sistem dapat mencegah publikasi ganda.
15. Pengguna dapat menghubungkan WordPress.
16. Pengguna dapat menjadwalkan artikel WordPress.
17. WhatsApp Status dapat dikelola dan dijadwalkan sebagai pengingat.
18. Super Admin dapat mengelola paket.
19. Sistem dapat membatasi penggunaan berdasarkan paket.
20. Aplikasi dapat dijalankan pada hosting cPanel sesuai resource yang tersedia.

---

# 20. INSTRUCTIONS FOR AI CODING

Bangun aplikasi ini menggunakan Laravel dengan arsitektur modular monolith.

Jangan membuat seluruh fitur dalam satu file atau satu controller besar.

Gunakan:

- Laravel migrations.
- Models.
- Controllers.
- Services.
- Jobs.
- Policies.
- Form Requests.
- Events dan Listeners jika diperlukan.
- Blade Components.
- Livewire Components.

Buat integrasi platform dalam modul terpisah.

Gunakan adapter pattern untuk setiap platform publikasi agar sistem mudah diperluas.

Implementasikan seluruh fitur secara bertahap berdasarkan roadmap.

Jangan membuat mock publication yang dianggap sebagai publikasi sungguhan.

Jika API belum tersedia atau belum memiliki izin, tampilkan status integrasi sebagai belum aktif.

Fitur bantuan AI (teks maupun gambar) harus bersifat opsional dan tetap berjalan mulus secara manual (*graceful degradation*) apabila kredensial AI tidak aktif atau kuota habis.

Jangan mengklaim WhatsApp Status dapat dipublikasikan otomatis tanpa API resmi yang mendukungnya.

Jangan mengklaim AI Smart Crop dapat menjamin semua gambar akan terpotong sempurna. Sediakan preview, peringatan, dan manual correction.

Prioritaskan keamanan multi-tenant, efisiensi shared hosting, dan integrasi API resmi.

Gunakan palet warna Purple & Orange sesuai bagian UI/UX Requirements.

Hasil akhir harus berupa aplikasi SaaS yang dapat dijalankan, diuji, dan dideploy pada cPanel.
