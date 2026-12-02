<x-layouts.app
    title="Beranda"
    subtitle="Ringkasan jadwal hari ini, panduan mulai cepat, dan pantauan status kiriman konten Anda."
    active="dashboard"
>
    <div x-data="{
        onboardingHidden: localStorage.getItem('sf_onboarding_hidden') === '1',
        filterStatus: 'Semua',
        selectedJob: null,
        detailModal: false,
        showTechDetail: false,
        jobs: {{ \Illuminate\Support\Js::from($queue) }},
        hideOnboarding(val) {
            this.onboardingHidden = val;
            localStorage.setItem('sf_onboarding_hidden', val ? '1' : '0');
        },
        get problemCount() {
            return this.jobs.filter(j => j.status === 'Failed' || j.status === 'Needs Action').length;
        },
        get filteredJobs() {
            if (this.filterStatus === 'Semua') return this.jobs;
            if (this.filterStatus === 'Bermasalah') {
                return this.jobs.filter(j => j.status === 'Failed' || j.status === 'Needs Action');
            }
            return this.jobs.filter(j => j.status === this.filterStatus);
        },
        statusLabel(status) {
            return {
                'Pending': 'Menunggu Jadwal',
                'Processing': 'Sedang Diproses',
                'Published': 'Sudah Terbit',
                'Published Manually': 'Sudah Diposting',
                'Scheduled Reminder': 'Pengingat WA',
                'Reminder Sent': 'Waktunya Posting',
                'Needs Action': 'Perlu Tindakan',
                'Failed': 'Gagal',
                'Cancelled': 'Dibatalkan'
            }[status] || status;
        },
        humanSummary(job) {
            if (job.status === 'Published' || job.status === 'Published Manually') return 'Konten berhasil diterbitkan tepat waktu ke akun tujuan tanpa kendala.';
            if (job.status === 'Pending' || job.status === 'Scheduled Reminder') return 'Konten sudah terjadwal dan akan diproses otomatis sesuai jam yang ditentukan.';
            if (job.status === 'Processing' || job.status === 'Reminder Sent') return 'Sistem sedang memproses atau mengingatkan kiriman untuk platform tujuan.';
            if (job.status === 'Needs Action') return 'Izin akses akun ini perlu dicek atau disambungkan ulang di menu Akun Sosmed agar kiriman bisa berjalan.';
            if (job.status === 'Failed') return 'Platform tujuan sempat mengalami gangguan sementara. Anda dapat menekan tombol Kirim Ulang untuk mencoba lagi.';
            return 'Jadwal kiriman ini telah dibatalkan.';
        },
        openLog(job) {
            this.selectedJob = job;
            this.showTechDetail = false;
            this.detailModal = true;
        },
        jumpToQueue(status) {
            this.filterStatus = status;
            const el = document.getElementById('publication-queue');
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }" class="space-y-5">

        {{-- 1. Panduan Mulai Cepat (Beginner Onboarding Checklist) --}}
        <div x-show="!onboardingHidden" x-transition class="sf-card border-l-4 border-l-[#8264AD] p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-[#EFEBF6] px-2.5 py-0.5 text-[11px] font-bold text-[#5B4082]">Mulai Cepat</span>
                        <span class="text-xs font-semibold text-[#8264AD]">{{ $kpis['accounts_connected'] > 0 ? '2' : '1' }} dari 3 langkah selesai</span>
                    </div>
                    <h2 class="mt-1.5 text-base font-bold text-[#2D2935]">Mulai Cepat dalam 3 Langkah</h2>
                    <p class="mt-0.5 text-xs text-[#7B7285]">Ikuti urutan ringkas ini agar jadwal konten Anda berjalan otomatis dan lancar.</p>
                </div>
                <button type="button" @click="hideOnboarding(true)" class="self-start text-xs font-medium text-[#7B7285] hover:text-[#2D2935] cursor-pointer">
                    Sembunyikan panduan
                </button>
            </div>

            <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-[#EFEBF6]">
                <div class="h-full w-2/3 rounded-full bg-[#8264AD] transition-all"></div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                <div class="flex flex-col justify-between gap-3 rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-3.5">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#16A34A] text-white">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <div class="text-xs">
                            <p class="font-bold text-[#2D2935]">1. Hubungkan akun sosmed / blog</p>
                            <p class="mt-0.5 text-[#7B7285]">{{ $kpis['social_count'] }} akun sosmed &amp; {{ $kpis['wp_count'] }} situs WordPress terpasang.</p>
                        </div>
                    </div>
                    <a href="{{ route('social-accounts') }}" class="sf-btn-outline self-start">Kelola Akun</a>
                </div>

                <div class="flex flex-col justify-between gap-3 rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-3.5">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#16A34A] text-white">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <div class="text-xs">
                            <p class="font-bold text-[#2D2935]">2. Buat &amp; jadwalkan konten pertama</p>
                            <p class="mt-0.5 text-[#7B7285]">Tulis 1 kali, jadwalkan ke berbagai platform.</p>
                        </div>
                    </div>
                    <a href="{{ route('studio') }}" class="sf-btn-tonal self-start">Buat Konten</a>
                </div>

                <div class="flex flex-col justify-between gap-3 rounded-xl border border-[#F59E0B]/50 bg-[#FEF3C7]/45 p-3.5">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#F59E0B] text-[11px] font-bold text-white">3</span>
                        <div class="text-xs">
                            <p class="font-bold text-[#2D2935]">3. Cek koneksi &amp; antrean</p>
                            <p class="mt-0.5 text-[#92400E]">Pastikan akun yang kedaluwarsa disambungkan ulang agar jadwal tidak terhenti.</p>
                        </div>
                    </div>
                    <a href="{{ route('social-accounts') }}" class="sf-btn-primary self-start">Perbaiki Sekarang</a>
                </div>
            </div>
        </div>

        <div x-show="onboardingHidden" x-cloak class="flex justify-end">
            <button type="button" @click="hideOnboarding(false)" class="sf-btn-sm text-[#5B4082]">
                Tampilkan Panduan Awal
            </button>
        </div>

        {{-- 2. Baris Aksi Cepat --}}
        <div class="space-y-2.5">
            <p class="text-xs font-bold uppercase tracking-wide text-[#7B7285]">Aksi Cepat</p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('studio') }}" class="sf-card group flex items-center gap-3 p-3.5 transition hover:border-[#F06930]/60 hover:bg-[#FFF1EB]/40">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FFF1EB] text-[#F06930]">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-[#2D2935] group-hover:text-[#F06930]">Buat Postingan Sosmed</p>
                        <p class="text-[11px] text-[#7B7285]">IG, Threads, FB, TikTok, LinkedIn</p>
                    </div>
                </a>

                <a href="{{ route('studio', ['mode' => 'wordpress']) }}" class="sf-card group flex items-center gap-3 p-3.5 transition hover:border-[#8264AD]/60 hover:bg-[#EFEBF6]/40">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EFEBF6] text-[#8264AD]">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M5.5 9.5l3.2 8.5 3.3-8.5 3.3 8.5 3.2-8.5"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-[#2D2935] group-hover:text-[#5B4082]">Tulis Artikel WordPress</p>
                        <p class="text-[11px] text-[#7B7285]">Langsung masuk ke editor blog</p>
                    </div>
                </a>

                <a href="{{ route('whatsapp-status') }}" class="sf-card group flex items-center gap-3 p-3.5 transition hover:border-[#8264AD]/60 hover:bg-[#EFEBF6]/40">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#DCFCE7] text-[#16A34A]">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 21l2-5.3A8.5 8.5 0 1 1 21 11.5z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-[#2D2935] group-hover:text-[#16A34A]">Siapkan Status WA</p>
                        <p class="text-[11px] text-[#7B7285]">{{ count($whatsappStatuses) }} pengingat tersedia</p>
                    </div>
                </a>

                <a href="{{ route('social-accounts') }}" class="sf-card group flex items-center gap-3 p-3.5 transition hover:border-[#8264AD]/60 hover:bg-[#EFEBF6]/40">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EFEBF6] text-[#8264AD]">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.8 10.2a4 4 0 0 0-5.6 0l-4 4a4 4 0 1 0 5.6 5.6l1.1-1.1M10.2 13.8a4 4 0 0 0 5.6 0l4-4a4 4 0 1 0-5.6-5.6l-1.1 1.1"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-[#2D2935] group-hover:text-[#5B4082]">Hubungkan Akun Baru</p>
                        <p class="text-[11px] text-[#7B7285]">Tambah atau cek koneksi</p>
                    </div>
                </a>
            </div>
        </div>

        {{-- 3. Banner Perhatian Solutif --}}
        <div x-show="problemCount > 0" class="flex flex-col gap-3 rounded-xl border border-[#DC2626]/30 bg-[#FEE2E2]/65 p-4 text-xs sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-2.5">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#DC2626] text-white">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
                </span>
                <div>
                    <p class="font-bold text-[#991B1B]">Ada <span x-text="problemCount"></span> kiriman yang membutuhkan perhatian Anda agar jadwal tetap berjalan lancar.</p>
                    <p class="mt-0.5 text-[#7F1D1D]">Anda dapat mengirim ulang postingan yang gagal atau menyambungkan kembali akun yang kedaluwarsa.</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <button type="button" @click="jumpToQueue('Bermasalah')" class="sf-btn-outline border-[#DC2626]/35 text-[#991B1B]">Lihat yang Bermasalah</button>
                <a href="{{ route('social-accounts') }}" class="sf-btn-primary">Cek Koneksi Akun</a>
            </div>
        </div>

        {{-- Top 6 KPI Cards per PRD Section 14.5 --}}
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            <x-ui.stat-card label="Total Konten" :value="$kpis['total_posts']" hint="{{ $kpis['draft_count'] }} draft • {{ $kpis['pending_count'] }} terjadwal • {{ $kpis['published_count'] }} terbit">
                <x-slot:icon>
                    <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-6a2 2 0 0 1 2-2m14 0V9a2 2 0 0 0-2-2M5 11V9a2 2 0 0 1 2-2m0 0V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2M7 7h10"/></svg>
                </x-slot:icon>
            </x-ui.stat-card>

            <x-ui.stat-card label="Jadwal Hari Ini" :value="$kpis['today_jobs'] . ' Kiriman'" hint="Diproses sesuai zona waktu {{ $tzShort }}">
                <x-slot:icon>
                    <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                </x-slot:icon>
            </x-ui.stat-card>

            <x-ui.stat-card label="Berhasil Dipublikasikan" :value="$kpis['published_count']" hint="Tercatat langsung di log publikasi" accent="success">
                <x-slot:icon>
                    <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/></svg>
                </x-slot:icon>
            </x-ui.stat-card>

            <div @click="jumpToQueue('Bermasalah')" class="cursor-pointer transition hover:scale-[1.01]" title="Klik untuk melihat daftar kiriman bermasalah">
                <x-ui.stat-card label="Konten Gagal / Perlu Tindakan" :value="$kpis['failed_or_action']" hint="Klik untuk langsung filter kiriman bermasalah" accent="error">
                    <x-slot:icon>
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.1 19h13.8c1.5 0 2.5-1.7 1.7-3L13.7 4c-.7-1.3-2.7-1.3-3.4 0L3.4 16c-.8 1.3.2 3 1.7 3z"/></svg>
                    </x-slot:icon>
                </x-ui.stat-card>
            </div>

            <x-ui.stat-card label="Akun Terhubung" value="{{ $kpis['accounts_connected'] }} / {{ $kpis['accounts_limit'] }}" hint="{{ $kpis['social_count'] }} sosial media aktif • {{ $kpis['wp_count'] }} website WordPress">
                <x-slot:icon>
                    <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.8 10.2a4 4 0 0 0-5.6 0l-4 4a4 4 0 1 0 5.6 5.6l1.1-1.1M10.2 13.8a4 4 0 0 0 5.6 0l4-4a4 4 0 1 0-5.6-5.6l-1.1 1.1"/></svg>
                </x-slot:icon>
            </x-ui.stat-card>

            <x-ui.stat-card label="Ruang Penyimpanan" value="{{ $kpis['storage_used_gb'] }} GB" hint="Terpakai {{ $kpis['storage_pct'] }}% dari paket {{ $kpis['plan_name'] }} ({{ $kpis['storage_limit_gb'] }} GB)">
                <x-slot:icon>
                    <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.2 3.6 4 8 4s8-1.8 8-4V7M4 7c0 2.2 3.6 4 8 4s8-1.8 8-4M4 7c0-2.2 3.6-4 8-4s8 1.8 8 4"/></svg>
                </x-slot:icon>
                <div class="mt-0.5 h-1.5 w-full overflow-hidden rounded-full bg-[#EFEBF6]">
                    <div class="h-full rounded-full bg-[#8264AD]" style="width: {{ $kpis['storage_pct'] }}%"></div>
                </div>
            </x-ui.stat-card>
        </div>

        {{-- Main Workspace Grid: Publication Queue + Compact Calendar & Alerts --}}
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            {{-- Left 8 cols: Antrean Publikasi --}}
            <div id="publication-queue" class="sf-card overflow-hidden xl:col-span-8">
                <div class="flex flex-col gap-3 border-b border-[#DED6EC]/70 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-[#2D2935]">Antrean Publikasi (Publication Queue)</h2>
                        <p class="mt-0.5 text-xs text-[#7B7285]">Pantau status kiriman konten Anda di setiap platform. Sistem otomatis mencegah posting ganda.</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ([
                            'Semua' => 'Semua',
                            'Pending' => 'Menunggu Jadwal',
                            'Processing' => 'Sedang Diproses',
                            'Published' => 'Sudah Terbit',
                            'Bermasalah' => 'Perlu Cek (Gagal)',
                            'Needs Action' => 'Perlu Tindakan',
                            'Failed' => 'Gagal',
                        ] as $key => $label)
                            <button
                                type="button"
                                @click="filterStatus = '{{ $key }}'"
                                :class="filterStatus === '{{ $key }}' ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#7B7285] hover:bg-[#EFEBF6] hover:text-[#2D2935]'"
                                class="rounded-md px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer"
                            >{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#F5F3F8]/80 text-[11px] font-semibold uppercase tracking-wide text-[#7B7285]">
                            <tr>
                                <th class="px-5 py-2.5">Judul Konten</th>
                                <th class="px-3.5 py-2.5">Platform &amp; Akun</th>
                                <th class="px-3.5 py-2.5">Jadwal ({{ $tzShort }})</th>
                                <th class="px-3.5 py-2.5">Status</th>
                                <th class="px-5 py-2.5 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DED6EC]/60">
                            <template x-if="filteredJobs.length === 0">
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-xs text-[#7B7285]">
                                        Belum ada antrean pada filter ini. <a href="{{ route('studio') }}" class="font-semibold text-[#8264AD] hover:underline">Buat konten pertama →</a>
                                    </td>
                                </tr>
                            </template>
                            <template x-for="job in filteredJobs" :key="job.db_id">
                                <tr class="transition hover:bg-[#F5F3F8]/40">
                                    <td class="px-5 py-3">
                                        <p class="font-semibold leading-snug text-[#2D2935]" x-text="job.title"></p>
                                        <p class="mt-0.5 text-[11px] text-[#7B7285]" x-text="job.retry_info"></p>
                                    </td>
                                    <td class="px-3.5 py-3">
                                        <span class="inline-flex items-center rounded-md bg-[#EFEBF6] px-2 py-0.5 text-[11px] font-semibold text-[#5B4082] whitespace-nowrap" x-text="job.platform_label"></span>
                                        <p class="mt-1 text-[11px] text-[#7B7285]" x-text="job.account"></p>
                                    </td>
                                    <td class="px-3.5 py-3 whitespace-nowrap text-xs text-[#2D2935]" x-text="job.scheduled_at"></td>
                                    <td class="px-3.5 py-3 whitespace-nowrap">
                                        <span
                                            :class="{
                                                'bg-[#DCFCE7] text-[#16A34A]': job.status === 'Published' || job.status === 'Published Manually',
                                                'bg-[#FEF3C7] text-[#B45309]': job.status === 'Pending' || job.status === 'Scheduled Reminder',
                                                'bg-[#EFEBF6] text-[#5B4082]': job.status === 'Processing' || job.status === 'Reminder Sent',
                                                'bg-[#FEE2E2] text-[#DC2626]': job.status === 'Failed' || job.status === 'Needs Action',
                                                'bg-[#F5F3F8] text-[#7B7285]': job.status === 'Cancelled'
                                            }"
                                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap"
                                            x-text="statusLabel(job.status)"
                                        ></span>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <form x-show="job.status === 'Failed'" method="POST" :action="job.retry_url" class="inline">
                                                @csrf
                                                <button type="submit" class="sf-btn-tonal py-1 px-2 text-[11px]">Kirim Ulang</button>
                                            </form>
                                            <a
                                                x-show="job.status === 'Needs Action'"
                                                href="{{ route('social-accounts') }}"
                                                class="sf-btn-primary py-1 px-2 text-[11px]"
                                            >Sambungkan Ulang</a>
                                            <button
                                                type="button"
                                                @click="openLog(job)"
                                                class="sf-btn-sm"
                                            >Lihat Detail</button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Right 4 cols: Kalender Ringkas + WA Status Reminder + Koneksi --}}
            <div class="space-y-5 xl:col-span-4">
                {{-- Kalender Ringkas --}}
                <div class="sf-card p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-[13px] font-bold text-[#2D2935]">Kalender Ringkas ({{ now()->translatedFormat('M Y') }})</h3>
                        <a href="{{ route('calendar') }}" class="shrink-0 text-xs font-semibold text-[#8264AD] hover:underline">Buka Kalender →</a>
                    </div>
                    <div class="mt-3 grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-[#7B7285]">
                        <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                    </div>
                    <div class="mt-1.5 grid grid-cols-7 gap-1 text-center text-xs">
                        @php $today = (int) now()->format('j'); @endphp
                        @for ($d = max(1, $today - 3); $d <= min(30, max(7, $today + 3)); $d++)
                            @php $isToday = $d === $today; @endphp
                            <div class="rounded-lg py-1.5 {{ $isToday ? 'bg-[#8264AD] font-bold text-white' : 'bg-[#F5F3F8] text-[#2D2935]' }}">
                                {{ $d }}
                                @if (in_array($d, $scheduledDays, true))
                                    <span class="mx-auto mt-0.5 block h-1 w-1 rounded-full {{ $isToday ? 'bg-[#F06930]' : 'bg-[#8264AD]' }}"></span>
                                @endif
                            </div>
                        @endfor
                    </div>
                    <div class="mt-3.5 space-y-2 border-t border-[#DED6EC]/60 pt-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-[#7B7285]">Jadwal Terdekat</p>
                        @forelse ($upcomingToday as $up)
                            <div class="flex items-center justify-between gap-2 rounded-lg bg-[#F5F3F8] px-3 py-2 text-xs">
                                <span class="truncate font-medium text-[#2D2935]">{{ $up['title'] }}</span>
                                <span class="shrink-0 font-semibold text-[#8264AD]">{{ $up['time'] }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-[#7B7285]">Belum ada jadwal mendatang.</p>
                        @endforelse
                    </div>
                </div>

                {{-- WhatsApp Status Pengingat Hari Ini --}}
                <div class="sf-card p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-[13px] font-bold text-[#2D2935]">Pengingat WhatsApp Status</h3>
                        <a href="{{ route('whatsapp-status') }}" class="shrink-0 text-xs font-semibold text-[#8264AD] hover:underline">Kelola →</a>
                    </div>
                    <p class="mt-1 text-[11px] leading-snug text-[#7B7285]">Anda cukup mengunduh gambar &amp; menyalin teks saat jam pengingat tiba.</p>
                    <div class="mt-3 space-y-2.5">
                        @forelse (array_slice($whatsappStatuses, 0, 2) as $wa)
                            <div class="rounded-xl border border-[#DED6EC]/80 bg-[#F5F3F8]/60 p-3 space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <span class="text-xs font-semibold leading-snug text-[#2D2935]">{{ $wa['title'] }}</span>
                                    <x-ui.status-badge :status="$wa['status']" />
                                </div>
                                <p class="text-[11px] text-[#7B7285]">{{ $wa['scheduled_at'] }} • PIC: {{ $wa['pic'] }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-[#7B7285]">Belum ada pengingat WhatsApp Status.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Kesehatan Koneksi Akun --}}
                <div class="sf-card p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-[13px] font-bold text-[#2D2935]">Status Koneksi Akun</h3>
                        <a href="{{ route('social-accounts') }}" class="shrink-0 text-xs font-semibold text-[#8264AD] hover:underline">Lihat Semua →</a>
                    </div>
                    <div class="mt-3 space-y-2">
                        @forelse ($accounts as $acc)
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[#DED6EC]/70 px-3 py-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-semibold text-[#2D2935]">{{ $acc['platform_name'] }}</p>
                                    <p class="text-[11px] leading-snug text-[#7B7285]">{{ $acc['handle'] }}</p>
                                </div>
                                <x-ui.status-badge :status="$acc['status_label']" />
                            </div>
                        @empty
                            <p class="text-xs text-[#7B7285]">Belum ada akun sosial terhubung.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Detail Kiriman (Ramah Pemula + Detail Teknis Collapsible) --}}
        <x-ui.modal name="detailModal" title="Detail Status Kiriman">
            <template x-if="selectedJob">
                <div class="space-y-4 text-sm">
                    <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8] p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#5B4082]" x-text="selectedJob.platform_label + ' • ' + selectedJob.account"></span>
                            <span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-bold text-[#2D2935]" x-text="statusLabel(selectedJob.status)"></span>
                        </div>
                        <p class="text-sm font-bold text-[#2D2935]" x-text="selectedJob.title"></p>
                        <p class="text-xs leading-relaxed text-[#2D2935]" x-text="humanSummary(selectedJob)"></p>
                        <p class="text-[11px] text-[#7B7285]">Jadwal: <strong x-text="selectedJob.scheduled_at"></strong></p>
                    </div>

                    <div>
                        <button
                            type="button"
                            @click="showTechDetail = !showTechDetail"
                            class="text-xs font-semibold text-[#8264AD] hover:underline cursor-pointer"
                            x-text="showTechDetail ? 'Sembunyikan Detail Teknis ▲' : 'Lihat Detail Teknis (Admin/IT) ▼'"
                        ></button>

                        <div x-show="showTechDetail" x-cloak class="mt-2.5 space-y-3">
                            <div class="rounded-xl bg-[#F5F3F8] p-3.5 text-xs space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[#7B7285]">Job ID</span>
                                    <span class="font-mono font-bold text-[#2D2935]" x-text="selectedJob.id"></span>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[#7B7285]">Kunci Idempotensi</span>
                                    <span class="font-mono text-[#5B4082] break-all" x-text="selectedJob.idempotency_key"></span>
                                </div>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold text-[#2D2935]">Catatan &amp; Respons API Platform</p>
                                <div class="rounded-xl border border-[#DED6EC] bg-white p-3 font-mono text-xs leading-relaxed text-[#2D2935]" x-text="selectedJob.log_detail"></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-1">
                        <form x-show="selectedJob.status === 'Failed'" method="POST" :action="selectedJob.retry_url" class="inline">
                            @csrf
                            <button type="submit" class="sf-btn-primary">Kirim Ulang Sekarang</button>
                        </form>
                        <a
                            x-show="selectedJob.status === 'Needs Action'"
                            href="{{ route('social-accounts') }}"
                            class="sf-btn-primary"
                        >Sambungkan Ulang Akun</a>
                        <button type="button" @click="detailModal = false" class="sf-btn-outline">Tutup</button>
                    </div>
                </div>
            </template>
        </x-ui.modal>
    </div>
</x-layouts.app>
