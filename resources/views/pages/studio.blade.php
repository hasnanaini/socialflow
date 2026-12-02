<x-layouts.app
    title="Buat Konten"
    subtitle="Ikuti 3 langkah mudah: pilih tujuan &amp; foto, tulis pesan, lalu cek tampilan sebelum diterbitkan."
    active="studio"
>
    @php
        $initPlatforms = $initialMode === 'wordpress'
            ? ['wordpress']
            : ['instagram', 'facebook', 'whatsapp'];
        $initActiveTab = $initialMode === 'wordpress' ? 'wordpress' : 'instagram';
    @endphp

    <div
        x-data="{
            wizardMode: true,
            currentStep: 1,
            contentMode: @js($initialMode),
            selectedPlatforms: @js($initPlatforms),
            activeTab: @js($initActiveTab),
            sameCaptionForAll: true,
            publishMode: 'schedule',
            quickTimePreset: 'custom',
            scheduleDate: @js($initialDate),
            scheduleTime: '12:00',
            publishSuccess: @js((bool) session('studio_published', false)),
            smartResizeModal: false,
            resizeMethod: 'bg_fill',
            showDetectionBoxes: true,
            showSafeZone: true,
            bgFillMode: 'blur',
            aiReframeOptIn: false,
            manualZoom: 110,
            manualX: 0,
            manualY: -5,
            activeResizeTarget: '9:16',
            cropQualityResolved: false,
            aiCopyOpen: false,
            aiBusy: false,
            aiBrief: '',
            aiTone: 'Ramah & Santai',
            aiWpOpen: false,
            aiWpTopic: '',
            aiImageModal: false,
            aiImageMode: 'illustration',
            aiImagePrompt: 'Secangkir kopi Gayo Honey hangat di atas meja kayu kafe minimalis dengan pencahayaan pagi alami',
            aiImageStyle: 'Fotografi Produk',
            aiImageRatio: '4:5',
            aiImageGenerated: false,
            usingAiImage: false,
            mediaItems: {{ \Illuminate\Support\Js::from($mediaItems) }},
            selectedMediaId: @js($initialMediaId),
            masterCaption: 'Nikmati kesegaran Single Origin Aceh Gayo Honey Process — seduhan seimbang dengan sentuhan manis alami dan aroma floral khas dataran tinggi.',
            masterHashtags: '#KopiNusantara #AcehGayo #SingleOrigin #ManualBrew',
            masterLink: 'https://kopinusantara.id/gayo-honey',
            get selectedMedia() {
                return this.mediaItems.find(m => m.id === this.selectedMediaId)
                    || this.mediaItems[0]
                    || { id: '', name: 'Belum ada media', ratio: '1:1', type: 'image', dimensions: '-', size: '-' };
            },
            get hasSocialSelected() {
                return this.selectedPlatforms.some(p => p !== 'wordpress');
            },
            get hasWordpressSelected() {
                return this.selectedPlatforms.includes('wordpress') || this.contentMode === 'wordpress';
            },
            get firstSocialTab() {
                return this.selectedPlatforms.find(p => p !== 'wordpress') || 'instagram';
            },
            syncMasterToSelected() {
                this.selectedPlatforms.forEach(p => {
                    if (p !== 'wordpress' && this.platformVersions[p]) {
                        this.platformVersions[p].caption = this.masterCaption;
                        this.platformVersions[p].hashtags = this.masterHashtags;
                        this.platformVersions[p].link = this.masterLink;
                    }
                });
            },
            applyPreset(preset) {
                this.publishSuccess = false;
                if (preset === 'social_main') {
                    this.contentMode = 'social';
                    this.selectedPlatforms = ['instagram', 'facebook'];
                    this.activeTab = 'instagram';
                } else if (preset === 'vertical') {
                    this.contentMode = 'social';
                    this.selectedPlatforms = ['instagram', 'tiktok', 'whatsapp'];
                    this.activeTab = 'instagram';
                } else if (preset === 'wordpress_only') {
                    this.contentMode = 'wordpress';
                    this.selectedPlatforms = ['wordpress'];
                    this.activeTab = 'wordpress';
                } else if (preset === 'all_active') {
                    this.contentMode = 'social';
                    this.selectedPlatforms = ['instagram', 'facebook', 'tiktok', 'youtube', 'linkedin', 'threads', 'wordpress', 'whatsapp'];
                    this.activeTab = 'instagram';
                }
                if (this.sameCaptionForAll) this.syncMasterToSelected();
            },
            selectQuickTime(preset) {
                this.quickTimePreset = preset;
                if (preset === 'now') {
                    this.publishMode = 'now';
                } else if (preset === 'today_12') {
                    this.publishMode = 'schedule';
                    this.scheduleDate = @js(now($workspace->timezone)->format('Y-m-d'));
                    this.scheduleTime = '12:00';
                } else if (preset === 'today_19') {
                    this.publishMode = 'schedule';
                    this.scheduleDate = @js(now($workspace->timezone)->format('Y-m-d'));
                    this.scheduleTime = '19:00';
                } else if (preset === 'tomorrow_09') {
                    this.publishMode = 'schedule';
                    this.scheduleDate = @js(now($workspace->timezone)->addDay()->format('Y-m-d'));
                    this.scheduleTime = '09:00';
                } else {
                    this.publishMode = 'schedule';
                }
            },
            applyQuickAutoFix() {
                this.resizeMethod = 'bg_fill';
                this.cropQualityResolved = true;
                showToast('Foto dirapikan otomatis tanpa terpotong.');
            },
            async callAiBackend(payload) {
                const res = await fetch(@js(route('studio.ai-assist')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify(payload)
                });
                return await res.json();
            },
            async applyAiCopy(mode) {
                const topic = this.aiBrief.trim() || 'Single Origin Aceh Gayo Honey Process';
                const targetKey = this.sameCaptionForAll ? null : (this.activeTab !== 'wordpress' ? this.activeTab : this.firstSocialTab);

                if (mode === 'create') {
                    this.aiBusy = true;
                    try {
                        const data = await this.callAiBackend({ assist_type: 'copy', brief: topic, tone: this.aiTone });
                        if (data.ok) {
                            if (this.sameCaptionForAll) {
                                this.masterCaption = data.caption;
                                this.syncMasterToSelected();
                            } else if (targetKey && this.platformVersions[targetKey]) {
                                this.platformVersions[targetKey].caption = data.caption;
                            }
                            showToast('Draf caption AI diterapkan (bisa diedit kapan saja).');
                        } else {
                            showToast(data.message || 'Gagal memproses AI.');
                        }
                    } finally {
                        this.aiBusy = false;
                    }
                } else if (mode === 'polish') {
                    if (this.sameCaptionForAll) {
                        this.masterCaption = (this.masterCaption || topic) + ' Yuk coba langsung atau pesan sekarang!';
                        this.syncMasterToSelected();
                    } else if (targetKey && this.platformVersions[targetKey]) {
                        this.platformVersions[targetKey].caption = (this.platformVersions[targetKey].caption || topic) + ' Yuk coba langsung atau pesan sekarang!';
                    }
                    showToast('Bahasa caption diperhalus oleh asisten AI.');
                } else if (mode === 'hashtags') {
                    const tags = '#KopiNusantara #AcehGayo #NgopiAsik #SingleOrigin #RekomendasiKopi';
                    if (this.sameCaptionForAll) {
                        this.masterHashtags = tags;
                        this.syncMasterToSelected();
                    } else if (targetKey && this.platformVersions[targetKey]) {
                        this.platformVersions[targetKey].hashtags = tags;
                    }
                    showToast('Saran hashtag relevan ditambahkan.');
                } else if (mode === 'sync_all') {
                    this.selectedPlatforms.forEach(p => {
                        if (p !== 'wordpress' && this.platformVersions[p]) {
                            this.platformVersions[p].caption = p === 'linkedin'
                                ? 'Inovasi terbaru kami: ' + topic + ' — hasil kurasi biji pilihan bersama petani mitra lokal.'
                                : (p === 'whatsapp'
                                    ? 'Halo! ' + topic + ' sudah tersedia hari ini. Balas Status ini untuk order cepat ya.'
                                    : topic + ' kini tersedia! Nikmati sensasi seduhan terbaik untuk temani aktivitasmu.');
                        }
                    });
                    if (this.sameCaptionForAll) {
                        this.masterCaption = this.platformVersions[this.firstSocialTab]?.caption || this.masterCaption;
                    }
                    showToast('Gaya bahasa disesuaikan untuk semua platform aktif.');
                }
            },
            async applyAiWpDraft() {
                const topic = this.aiWpTopic.trim() || 'Panduan Seduh Kopi Aceh Gayo Honey Process untuk Pemula';
                this.aiBusy = true;
                try {
                    const data = await this.callAiBackend({ assist_type: 'wordpress', brief: topic });
                    if (data.ok) {
                        this.platformVersions.wordpress.title = data.title;
                        this.platformVersions.wordpress.slug = data.slug;
                        this.platformVersions.wordpress.body = data.body;
                        this.platformVersions.wordpress.excerpt = data.excerpt;
                        this.aiWpOpen = false;
                        showToast('Draf artikel WordPress SEO dibuat ke editor (siap disunting).');
                    } else {
                        showToast(data.message || 'Gagal memproses AI.');
                    }
                } finally {
                    this.aiBusy = false;
                }
            },
            async generateStudioAiImage() {
                this.aiBusy = true;
                try {
                    const data = await this.callAiBackend({
                        assist_type: 'image',
                        brief: this.aiImagePrompt,
                        style: this.aiImageStyle,
                        ratio: this.aiImageRatio
                    });
                    if (data.ok) {
                        this.aiImageGenerated = true;
                        showToast('Visual AI berhasil dibuat (' + data.label + ').');
                    } else {
                        showToast(data.message || 'Kuota AI habis.');
                    }
                } finally {
                    this.aiBusy = false;
                }
            },
            platformVersions: {
                instagram: {
                    preset: 'Feed Portrait (1080 × 1350)',
                    caption: 'Nikmati kesegaran Single Origin Aceh Gayo Honey Process — seduhan seimbang dengan sentuhan manis alami dan aroma floral khas dataran tinggi. Tersedia mulai hari ini di seluruh outlet!',
                    hashtags: '#KopiNusantara #AcehGayo #SingleOrigin #ManualBrew',
                    link: 'https://kopinusantara.id/gayo-honey'
                },
                facebook: {
                    preset: 'Feed Square (1080 × 1080)',
                    caption: 'Single Origin Aceh Gayo Honey Process kini hadir di seluruh outlet Kopi Nusantara. Dapatkan promo bundling hemat khusus minggu ini.',
                    hashtags: '#KopiNusantara #PromoKopi',
                    link: 'https://kopinusantara.id/promo'
                },
                tiktok: {
                    preset: 'Vertical Video (1080 × 1920)',
                    caption: 'Unboxing & cupping Gayo Honey Process terbaru kami! Cocok buat pecinta V60.',
                    hashtags: '#kopitiktok #gayohoney #baristaindonesia',
                    link: ''
                },
                youtube: {
                    preset: 'Shorts (1080 × 1920)',
                    caption: 'Proses Roasting & Seduh Aceh Gayo Honey Process',
                    hashtags: '#Shorts #KopiIndonesia',
                    link: ''
                },
                linkedin: {
                    preset: 'Feed Square (1200 × 1200)',
                    caption: 'Kolaborasi panen musim ini bersama 45 petani mitra di Aceh Tengah menghasilkan lot Gayo Honey Process berkualitas ekspor.',
                    hashtags: '#KopiIndonesia #SustainableCoffee',
                    link: 'https://kopinusantara.id/sustainability'
                },
                threads: {
                    preset: 'Threads Post (1080 × 1350)',
                    caption: 'Baru keluar dari mesin roasting! Single Origin Aceh Gayo Honey Process hari ini rasanya manis floral banget. Ada yang sudah coba seduh V60 pakai biji Gayo?',
                    hashtags: '#KopiNusantara #ThreadsKopi #AcehGayo',
                    link: 'https://kopinusantara.id/gayo-honey'
                },
                whatsapp: {
                    preset: 'WhatsApp Status (1080 × 1920)',
                    caption: 'Ready hari ini! Single Origin Aceh Gayo Honey Process. Balas Status ini untuk pesan antar.',
                    hashtags: '',
                    link: ''
                },
                wordpress: {
                    title: 'Mengenal Aceh Gayo Honey Process: Karakter Rasa & Panduan Seduh V60',
                    slug: 'mengenal-aceh-gayo-honey-process-panduan-seduh',
                    excerpt: 'Pelajari keunikan proses pascapanen honey pada biji kopi Gayo serta rasio seduh V60 terbaik untuk menonjolkan rasa manis alaminya.',
                    body: 'Kopi Aceh Gayo dengan metode honey process menawarkan keseimbangan tingkat kemanisan dan keasaman yang halus.\n\n1. Gunakan rasio 1:15 (15g kopi : 225ml air).\n2. Suhu air ideal di 91°C agar karakter floral tetap terjaga.\n3. Total waktu seduh berkisar 2 menit 30 detik.',
                    category: 'Edukasi Kopi',
                    tags: 'arabika, gayo, v60',
                    wp_status: 'future',
                    site: @js($initialSite)
                }
            },
            togglePlatform(p, isActive = true) {
                if (!isActive) return;
                this.publishSuccess = false;
                if (this.selectedPlatforms.includes(p)) {
                    if (this.selectedPlatforms.length > 1) {
                        this.selectedPlatforms = this.selectedPlatforms.filter(i => i !== p);
                        if (this.activeTab === p) this.activeTab = this.selectedPlatforms[0];
                    }
                } else {
                    this.selectedPlatforms.push(p);
                    this.activeTab = p;
                }
            },
            submitStudio(actionType) {
                this.$refs.actionTypeInput.value = actionType;
                this.$refs.studioForm.submit();
            },
            resetNewPost() {
                this.publishSuccess = false;
                this.currentStep = 1;
                showToast('Siap membuat konten baru.');
            }
        }"
        class="space-y-5"
    >
        {{-- Top Stepper & Mode Bar --}}
        <div class="sf-card flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
            {{-- 3-Step Visual Progress --}}
            <div class="flex flex-wrap items-center gap-2">
                @foreach ([
                    1 => 'Tujuan & Media',
                    2 => 'Tulis Konten',
                    3 => 'Cek & Jadwalkan',
                ] as $stepNum => $stepLabel)
                    <button
                        type="button"
                        @click="currentStep = {{ $stepNum }}; wizardMode = true"
                        :class="currentStep === {{ $stepNum }}
                            ? 'bg-[#8264AD] text-white shadow-2xs'
                            : (currentStep > {{ $stepNum }} ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F5F3F8] text-[#7B7285] hover:bg-[#EFEBF6]')"
                        class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer"
                    >
                        <span
                            :class="currentStep === {{ $stepNum }}
                                ? 'bg-white text-[#5B4082]'
                                : (currentStep > {{ $stepNum }} ? 'bg-[#16A34A] text-white' : 'bg-white text-[#7B7285]')"
                            class="flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-bold"
                        >{{ $stepNum }}</span>
                        <span>{{ $stepLabel }}</span>
                    </button>
                    @if ($stepNum < 3)
                        <span class="hidden text-[#DED6EC] sm:inline">→</span>
                    @endif
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="wizardMode = !wizardMode"
                    class="sf-btn-outline"
                    x-text="wizardMode ? 'Tampilkan Semua Sekaligus' : 'Mode Pemula (Bertahap)'"
                ></button>
                <button
                    type="button"
                    @click="contentMode = (contentMode === 'template' ? 'social' : 'template')"
                    class="sf-btn-outline"
                >Pakai Template</button>
                <button type="button" @click="submitStudio('draft')" class="sf-btn-outline">Simpan Draft</button>
                <button type="button" @click="submitStudio('template')" class="sf-btn-outline">Simpan Template</button>
                <button type="button" @click="smartResizeModal = true" class="sf-btn-tonal">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4"/></svg>
                    AI Smart Resize Studio
                </button>
            </div>
        </div>

        {{-- Template Picker Drawer --}}
        <div x-show="contentMode === 'template'" x-cloak class="sf-card p-5">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[#2D2935]">Pilih Template Konten Siap Pakai</h2>
                    <p class="text-xs text-[#7B7285]">Cocok untuk pemula — tinggal ganti detail produk Anda.</p>
                </div>
                <button type="button" @click="contentMode = 'social'" class="text-xs font-semibold text-[#8264AD] hover:underline cursor-pointer">Tutup</button>
            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                @forelse ($templates as $tpl)
                    <div class="flex flex-col justify-between gap-3 rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-4">
                        <div>
                            <p class="text-xs font-bold text-[#2D2935]">{{ $tpl->template_name ?: $tpl->title }}</p>
                            <p class="mt-0.5 text-[11px] font-medium text-[#8264AD]">{{ strtoupper($tpl->content_type) }}</p>
                            <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-[#7B7285]">{{ $tpl->master_caption }}</p>
                        </div>
                        <div class="flex justify-end">
                            <button
                                type="button"
                                @click="applyPreset('{{ $tpl->content_type === 'wordpress' ? 'wordpress_only' : 'social_main' }}'); masterCaption = @js($tpl->master_caption ?? ''); masterHashtags = @js($tpl->master_hashtags ?? ''); syncMasterToSelected(); currentStep = 2; showToast('Template dimuat ke editor.');"
                                class="sf-btn-outline"
                            >Pakai Template</button>
                        </div>
                    </div>
                @empty
                    <p class="col-span-full text-xs text-[#7B7285]">Belum ada template tersimpan. Klik "Simpan Template" kapan saja untuk menyimpan format konten Anda.</p>
                @endforelse
            </div>
        </div>

        {{-- Real POST Form Wrapper --}}
        <form x-ref="studioForm" method="POST" action="{{ route('studio.posts.store') }}">
            @csrf
            <input type="hidden" name="action_type" x-ref="actionTypeInput" value="publish">
            <input type="hidden" name="media_code" :value="selectedMedia.id">
            <input type="hidden" name="same_caption" :value="sameCaptionForAll ? 1 : 0">
            <input type="hidden" name="master_caption" :value="masterCaption">
            <input type="hidden" name="master_hashtags" :value="masterHashtags">
            <input type="hidden" name="master_link" :value="masterLink">
            <input type="hidden" name="publish_mode" :value="publishMode">
            <input type="hidden" name="schedule_date" :value="scheduleDate">
            <input type="hidden" name="schedule_time" :value="scheduleTime">
            <input type="hidden" name="resize_method" :value="resizeMethod">
            <input type="hidden" name="crop_approved" :value="cropQualityResolved ? 1 : 0">
            <input type="hidden" name="wp_site" :value="platformVersions.wordpress.site">
            <input type="hidden" name="wp_status" :value="platformVersions.wordpress.wp_status">
            <input type="hidden" name="wp_title" :value="platformVersions.wordpress.title">
            <input type="hidden" name="wp_slug" :value="platformVersions.wordpress.slug">
            <input type="hidden" name="wp_body" :value="platformVersions.wordpress.body">
            <input type="hidden" name="wp_excerpt" :value="platformVersions.wordpress.excerpt">
            <input type="hidden" name="wp_category" :value="platformVersions.wordpress.category">
            <input type="hidden" name="wp_tags" :value="platformVersions.wordpress.tags">

            <template x-for="p in selectedPlatforms" :key="'input-' + p">
                <div>
                    <input type="hidden" name="platforms[]" :value="p">
                    <input type="hidden" :name="'platform_captions[' + p + ']'" :value="platformVersions[p]?.caption ?? masterCaption">
                    <input type="hidden" :name="'platform_hashtags[' + p + ']'" :value="platformVersions[p]?.hashtags ?? masterHashtags">
                    <input type="hidden" :name="'platform_links[' + p + ']'" :value="platformVersions[p]?.link ?? masterLink">
                </div>
            </template>

            {{-- Main 2-Column Studio Grid --}}
            <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
                {{-- Left 7 cols: Guided Steps --}}
                <div class="space-y-5 xl:col-span-7">

                    {{-- LANGKAH 1: TUJUAN & MEDIA --}}
                    <div x-show="!wizardMode || currentStep === 1" class="space-y-5">
                        {{-- 1A. Pilih Platform --}}
                        <div class="sf-card p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h2 class="text-sm font-bold text-[#2D2935]">1. Mau posting ke mana saja?</h2>
                                    <p class="text-xs text-[#7B7285]">Pilih paket cepat atau klik satu per satu akun yang ingin Anda kirimi konten.</p>
                                </div>
                                <span class="rounded-full bg-[#EFEBF6] px-2.5 py-0.5 text-[11px] font-semibold text-[#5B4082]" x-text="selectedPlatforms.length + ' tujuan dipilih'"></span>
                            </div>

                            {{-- Quick Presets --}}
                            <div class="flex flex-wrap items-center gap-1.5 rounded-xl bg-[#F5F3F8] p-2">
                                <span class="px-1.5 text-[11px] font-semibold text-[#7B7285]">Pilih Cepat:</span>
                                <button type="button" @click="applyPreset('social_main')" class="sf-btn-sm">Sosmed Utama (IG + FB)</button>
                                <button type="button" @click="applyPreset('vertical')" class="sf-btn-sm">Konten Vertikal (IG + TikTok + WA)</button>
                                <button type="button" @click="applyPreset('wordpress_only')" class="sf-btn-sm">Blog WordPress Saja</button>
                                <button type="button" @click="applyPreset('all_active')" class="sf-btn-sm">Semua Akun Aktif</button>
                            </div>

                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                @foreach ($platformCards as $p)
                                    <div
                                        @click="togglePlatform('{{ $p['id'] }}', {{ $p['active'] ? 'true' : 'false' }})"
                                        :class="selectedPlatforms.includes('{{ $p['id'] }}')
                                            ? 'border-[#8264AD] bg-[#EFEBF6]/80 ring-1 ring-[#8264AD]'
                                            : '{{ $p['active'] ? 'border-[#DED6EC] bg-white hover:bg-[#F5F3F8] cursor-pointer' : 'border-dashed border-[#DED6EC] bg-[#F5F3F8]/60 opacity-75' }}'"
                                        class="flex items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 text-left transition {{ $p['active'] ? 'cursor-pointer' : '' }}"
                                    >
                                        <div class="min-w-0 space-y-1">
                                            <x-ui.platform-badge :platform="$p['id']" :label="$p['name']" size="xs" />
                                            <p class="break-words text-xs font-medium text-[#2D2935]">{{ $p['acc'] }}</p>
                                        </div>
                                        @if ($p['active'])
                                            <span
                                                :class="selectedPlatforms.includes('{{ $p['id'] }}') ? 'bg-[#8264AD] border-[#8264AD]' : 'border-[#DED6EC] bg-white'"
                                                class="flex h-4 w-4 shrink-0 items-center justify-center rounded border text-white"
                                            >
                                                <svg x-show="selectedPlatforms.includes('{{ $p['id'] }}')" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            </span>
                                        @else
                                            <a href="{{ route('social-accounts') }}" @click.stop class="shrink-0 rounded bg-white px-2 py-0.5 text-[10px] font-semibold text-[#5B4082] ring-1 ring-[#DED6EC] hover:bg-[#EFEBF6]">Cek Status</a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- 1B. Pilih atau Unggah Media --}}
                        <div class="sf-card p-5 space-y-4">
                            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 class="text-sm font-bold text-[#2D2935]">Pilih Foto atau Video</h2>
                                    <p class="text-xs text-[#7B7285]">Foto asli Anda tetap aman; ukuran disesuaikan otomatis untuk tiap platform.</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('media') }}" class="sf-btn-outline">Unggah di Galeri</a>
                                    <button type="button" @click="aiImageModal = true" class="sf-btn-outline">
                                        <svg class="h-3.5 w-3.5 text-[#8264AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.8 15.9L9 19l-1-3.1L4.9 15l3.1-.9L9 11l.8 3.1 3.1.9-3.1.9zM17.5 9l-.9 3.1-3.1.9 3.1.9.9 3.1.9-3.1L21.5 13l-3.1-.9-.9-3.1z"/></svg>
                                        Buat Gambar AI
                                    </button>
                                </div>
                            </div>

                            {{-- Active Selected Media Summary --}}
                            <div class="flex flex-col gap-4 rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/70 p-4 sm:flex-row sm:items-center">
                                <div class="relative h-24 w-24 shrink-0 overflow-hidden rounded-xl border border-[#DED6EC] bg-gradient-to-br from-[#8264AD] via-[#6F5299] to-[#2D2935] p-2.5 text-white shadow-xs">
                                    <span class="rounded bg-white/20 px-1.5 py-0.5 text-[9px] font-bold uppercase" x-text="usingAiImage ? 'AI Visual' : selectedMedia.ratio"></span>
                                    <div class="mt-2.5 flex flex-col items-center justify-center text-center">
                                        <div class="h-7 w-7 rounded-full bg-[#F06930] ring-2 ring-white/25"></div>
                                        <p class="mt-1 text-[9px] font-bold leading-tight">MEDIA AKTIF</p>
                                    </div>
                                </div>

                                <div class="flex-1 min-w-0 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="break-all text-[13px] font-bold text-[#2D2935]" x-text="usingAiImage ? 'ai-visual-gayo-honey-4x5.png' : selectedMedia.name"></p>
                                        <x-ui.status-badge status="Aman" />
                                        <button x-show="usingAiImage" type="button" @click="usingAiImage = false; showToast('Kembali menggunakan file dari galeri.')" class="text-[11px] font-semibold text-[#8264AD] hover:underline cursor-pointer">Kembali ke Galeri</button>
                                    </div>
                                    <p class="text-xs text-[#7B7285]">
                                        Ukuran: <strong class="text-[#2D2935]" x-text="selectedMedia.dimensions"></strong> •
                                        Rasio <strong class="text-[#2D2935]" x-text="selectedMedia.ratio"></strong> •
                                        <span x-text="selectedMedia.size"></span>
                                    </p>

                                    <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                        <button
                                            x-show="!cropQualityResolved"
                                            type="button"
                                            @click="applyQuickAutoFix()"
                                            class="sf-btn-secondary py-1 px-2.5 text-[11px]"
                                        >Rapikan Otomatis (1 Klik)</button>
                                        <span
                                            x-show="cropQualityResolved"
                                            class="inline-flex items-center rounded-md bg-[#DCFCE7] px-2 py-0.5 text-[11px] font-semibold text-[#16A34A]"
                                        >✓ Semua ukuran platform sudah rapi</span>
                                        <button type="button" @click="smartResizeModal = true" class="sf-btn-sm">Atur di Smart Resize</button>
                                    </div>
                                </div>
                            </div>

                            {{-- Mini Gallery Picker --}}
                            <div x-show="mediaItems.length > 0">
                                <p class="mb-2 text-[11px] font-bold uppercase tracking-wide text-[#7B7285]">Atau Pilih Cepat dari Galeri Media</p>
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                    <template x-for="m in mediaItems.slice(0, 4)" :key="m.id">
                                        <button
                                            type="button"
                                            @click="selectedMediaId = m.id; usingAiImage = false; showToast('Menggunakan media ' + m.name)"
                                            :class="selectedMediaId === m.id && !usingAiImage ? 'border-[#8264AD] bg-[#EFEBF6] ring-1 ring-[#8264AD]' : 'border-[#DED6EC] bg-white hover:bg-[#F5F3F8]'"
                                            class="rounded-xl border p-2.5 text-left transition cursor-pointer"
                                        >
                                            <p class="text-[10px] font-bold uppercase text-[#8264AD]" x-text="m.ratio + ' • ' + m.type"></p>
                                            <p class="mt-0.5 truncate text-xs font-semibold text-[#2D2935]" x-text="m.name"></p>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div x-show="wizardMode" class="flex justify-end border-t border-[#DED6EC]/60 pt-4">
                                <button type="button" @click="currentStep = 2" class="sf-btn-primary px-5 py-2 text-[13px]">
                                    Lanjut: Tulis Konten →
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- LANGKAH 2: TULIS KONTEN --}}
                    <div x-show="!wizardMode || currentStep === 2" class="space-y-5">
                        {{-- 2A. Editor Sosial Media & WA Status --}}
                        <div x-show="hasSocialSelected" class="sf-card p-5 space-y-4">
                            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 class="text-sm font-bold text-[#2D2935]">2. Tulis Caption &amp; Pesan</h2>
                                    <p class="text-xs text-[#7B7285]">Cukup tulis 1 kali, atau aktifkan mode kustom jika ingin membedakan teks tiap platform.</p>
                                </div>
                                <label class="inline-flex items-center gap-2 rounded-lg border border-[#DED6EC] bg-[#F5F3F8] px-3 py-1.5 text-xs font-semibold text-[#2D2935] cursor-pointer">
                                    <input type="checkbox" x-model="sameCaptionForAll" @change="if(sameCaptionForAll) syncMasterToSelected()" class="h-4 w-4 accent-[#8264AD]">
                                    <span>1 caption untuk semua sosmed</span>
                                </label>
                            </div>

                            {{-- Mode 1 Caption Sama (Default Pemula) --}}
                            <div x-show="sameCaptionForAll" class="space-y-4">
                                <div>
                                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <label class="text-xs font-semibold text-[#2D2935]">Caption Utama (Otomatis dipakai semua sosmed terpilih)</label>
                                            <button type="button" @click="aiCopyOpen = !aiCopyOpen" class="sf-btn-tonal py-1 px-2 text-[11px]">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.8 15.9L9 19l-1-3.1L4.9 15l3.1-.9L9 11l.8 3.1 3.1.9-3.1.9zM17.5 9l-.9 3.1-3.1.9 3.1.9.9 3.1.9-3.1L21.5 13l-3.1-.9-.9-3.1z"/></svg>
                                                Bantu Tulis AI
                                            </button>
                                        </div>
                                        <span class="text-[11px] text-[#7B7285]" x-text="(masterCaption || '').length + ' karakter'"></span>
                                    </div>

                                    {{-- Collapsible Optional AI Copy Assistant --}}
                                    <div x-show="aiCopyOpen" x-cloak class="mb-3 rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/80 p-3 space-y-2.5 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-bold text-[#5B4082]">Asisten Tulis AI (Opsional • Sisa {{ $aiTextRemaining }}/{{ $aiTextLimit }} kredit)</span>
                                            <button type="button" @click="aiCopyOpen = false" class="text-[11px] font-semibold text-[#7B7285] hover:text-[#2D2935] cursor-pointer">Tutup</button>
                                        </div>
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                            <input type="text" x-model="aiBrief" placeholder="Ide singkat, misal: Promo Jumat beli 2 gratis 1..." class="sf-input sm:col-span-2 text-xs">
                                            <select x-model="aiTone" class="sf-input text-xs">
                                                <option>Ramah &amp; Santai</option>
                                                <option>Profesional</option>
                                                <option>Promosi Urgensi</option>
                                                <option>Storytelling</option>
                                            </select>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" :disabled="aiBusy" @click="applyAiCopy('create')" class="sf-btn-secondary py-1 px-2.5 text-[11px]">Buat Caption</button>
                                            <button type="button" @click="applyAiCopy('polish')" class="sf-btn-sm">Perhalus Bahasa</button>
                                            <button type="button" @click="applyAiCopy('hashtags')" class="sf-btn-sm">Saran Hashtag</button>
                                        </div>
                                    </div>

                                    <textarea
                                        rows="4"
                                        x-model="masterCaption"
                                        @input="syncMasterToSelected()"
                                        class="sf-input leading-relaxed"
                                        placeholder="Ceritakan promo, produk, atau info penting untuk audiens Anda..."
                                    ></textarea>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Hashtag (Opsional)</label>
                                        <input type="text" x-model="masterHashtags" @input="syncMasterToSelected()" class="sf-input" placeholder="#brand #promo">
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Tautan / Link Promo (Opsional)</label>
                                        <input type="url" x-model="masterLink" @input="syncMasterToSelected()" class="sf-input" placeholder="https://...">
                                    </div>
                                </div>
                            </div>

                            {{-- Mode Kustom Per Platform --}}
                            <div x-show="!sameCaptionForAll" x-cloak class="space-y-4">
                                <div class="flex flex-wrap gap-1 border-b border-[#DED6EC]/70">
                                    <template x-for="p in selectedPlatforms.filter(i => i !== 'wordpress')" :key="p">
                                        <button
                                            type="button"
                                            @click="activeTab = p"
                                            :class="activeTab === p ? 'border-b-2 border-[#8264AD] bg-[#EFEBF6]/50 text-[#5B4082] font-bold' : 'text-[#7B7285] hover:text-[#2D2935]'"
                                            class="rounded-t-lg px-3.5 py-2 text-xs uppercase tracking-wide transition cursor-pointer whitespace-nowrap"
                                            x-text="p === 'whatsapp' ? 'WA Status' : p"
                                        ></button>
                                    </template>
                                </div>

                                <template x-if="activeTab !== 'wordpress' && platformVersions[activeTab]">
                                    <div class="space-y-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F5F3F8] px-3.5 py-2 text-xs">
                                            <span class="font-medium text-[#7B7285]">Ukuran Visual: <strong class="text-[#2D2935]" x-text="platformVersions[activeTab].preset"></strong></span>
                                            <button type="button" @click="smartResizeModal = true" class="font-semibold text-[#8264AD] hover:underline cursor-pointer">Ubah Crop / Ukuran</button>
                                        </div>

                                        <div>
                                            <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-2">
                                                    <label class="text-xs font-semibold text-[#2D2935]">Caption Khusus <span class="uppercase" x-text="activeTab"></span></label>
                                                    <button type="button" @click="applyAiCopy('sync_all')" class="sf-btn-sm">Sesuaikan Semua Tab dengan AI</button>
                                                </div>
                                                <span class="text-[11px] text-[#7B7285]" x-text="(platformVersions[activeTab].caption || '').length + ' karakter'"></span>
                                            </div>
                                            <textarea
                                                rows="4"
                                                x-model="platformVersions[activeTab].caption"
                                                class="sf-input leading-relaxed"
                                                placeholder="Tulis caption khusus untuk platform ini..."
                                            ></textarea>
                                        </div>

                                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div>
                                                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Hashtag</label>
                                                <input type="text" x-model="platformVersions[activeTab].hashtags" class="sf-input" placeholder="#brand #promo">
                                            </div>
                                            <div>
                                                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Tautan / CTA Link (Opsional)</label>
                                                <input type="url" x-model="platformVersions[activeTab].link" class="sf-input" placeholder="https://...">
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- 2B. Editor Artikel WordPress --}}
                        <div x-show="hasWordpressSelected" class="sf-card p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h2 class="text-sm font-bold text-[#2D2935]">Artikel Blog WordPress</h2>
                                    <p class="text-xs text-[#7B7285]">Tulis artikel lengkap untuk diterbitkan langsung ke blog WordPress Anda.</p>
                                </div>
                                <button type="button" @click="aiWpOpen = !aiWpOpen" class="sf-btn-tonal py-1 px-2.5 text-[11px]">
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.8 15.9L9 19l-1-3.1L4.9 15l3.1-.9L9 11l.8 3.1 3.1.9-3.1.9zM17.5 9l-.9 3.1-3.1.9 3.1.9.9 3.1.9-3.1L21.5 13l-3.1-.9-.9-3.1z"/></svg>
                                    Bantu Draf Artikel AI
                                </button>
                            </div>

                            <div x-show="aiWpOpen" x-cloak class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/80 p-3 space-y-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-[#5B4082]">Asisten Artikel WordPress SEO (Opsional)</span>
                                    <button type="button" @click="aiWpOpen = false" class="text-[11px] font-semibold text-[#7B7285] cursor-pointer">Tutup</button>
                                </div>
                                <div class="flex flex-col gap-2 sm:flex-row">
                                    <input type="text" x-model="aiWpTopic" placeholder="Topik artikel, misal: Cara Memilih Biji Kopi Arabika..." class="sf-input flex-1 text-xs">
                                    <button type="button" :disabled="aiBusy" @click="applyAiWpDraft()" class="sf-btn-secondary">Buat Kerangka &amp; Draf SEO</button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Blog WordPress Tujuan</label>
                                    <select x-model="platformVersions.wordpress.site" class="sf-input">
                                        @forelse ($wordpressSites as $site)
                                            <option value="{{ $site['host'] }}">{{ $site['name'] }} ({{ $site['host'] }})</option>
                                        @empty
                                            <option value="blog.kopinusantara.id">Belum ada blog terhubung</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Status Terbit di WordPress</label>
                                    <select x-model="platformVersions.wordpress.wp_status" class="sf-input">
                                        <option value="future">Jadwalkan Otomatis</option>
                                        <option value="publish">Terbitkan Langsung</option>
                                        <option value="draft">Simpan sebagai Draft</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Judul Artikel</label>
                                <input type="text" x-model="platformVersions.wordpress.title" class="sf-input font-semibold">
                            </div>

                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label class="text-xs font-semibold text-[#2D2935]">Alamat URL Artikel (Slug)</label>
                                    <button type="button" @click="platformVersions.wordpress.slug = (platformVersions.wordpress.title || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); showToast('URL artikel dibuat otomatis dari judul.');" class="sf-btn-sm">Buat Otomatis dari Judul</button>
                                </div>
                                <input type="text" x-model="platformVersions.wordpress.slug" class="sf-input font-mono text-xs">
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Isi Artikel</label>
                                <textarea rows="5" x-model="platformVersions.wordpress.body" class="sf-input leading-relaxed"></textarea>
                            </div>

                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label class="text-xs font-semibold text-[#2D2935]">Ringkasan Singkat (Excerpt)</label>
                                    <button type="button" @click="platformVersions.wordpress.excerpt = (platformVersions.wordpress.body || '').slice(0, 140) + '...'; showToast('Ringkasan otomatis dibuat dari isi artikel.');" class="sf-btn-sm">Ringkas dari Isi</button>
                                </div>
                                <textarea rows="2" x-model="platformVersions.wordpress.excerpt" class="sf-input"></textarea>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Kategori Blog</label>
                                    <select x-model="platformVersions.wordpress.category" class="sf-input">
                                        <option>Edukasi Kopi</option>
                                        <option>Resep Seduh</option>
                                        <option>Promo Outlet</option>
                                        <option>Kisah Petani</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Kata Kunci / Tag</label>
                                    <input type="text" x-model="platformVersions.wordpress.tags" class="sf-input">
                                </div>
                            </div>
                        </div>

                        <div x-show="wizardMode" class="flex items-center justify-between gap-3">
                            <button type="button" @click="currentStep = 1" class="sf-btn-outline px-4 py-2">← Kembali ke Tujuan &amp; Media</button>
                            <button type="button" @click="currentStep = 3" class="sf-btn-primary px-5 py-2 text-[13px]">Lanjut: Cek &amp; Jadwalkan →</button>
                        </div>
                    </div>

                    {{-- LANGKAH 3: CEK & JADWALKAN --}}
                    <div x-show="!wizardMode || currentStep === 3" class="sf-card p-5 space-y-4">
                        <div>
                            <h2 class="text-sm font-bold text-[#2D2935]">3. Cek Ringkasan &amp; Pilih Waktu Tayang</h2>
                            <p class="text-xs text-[#7B7285]">Pastikan semua tujuan dan waktu tayang sudah sesuai sebelum disimpan ke antrean database.</p>
                        </div>

                        {{-- Ringkasan Singkat --}}
                        <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/70 p-4 space-y-2.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[#7B7285]">Tujuan Publikasi:</span>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="p in selectedPlatforms" :key="p">
                                        <span class="rounded-md bg-white px-2 py-0.5 font-semibold uppercase text-[#5B4082] ring-1 ring-[#DED6EC]" x-text="p === 'whatsapp' ? 'WA Status' : p"></span>
                                    </template>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[#7B7285]">Media Utama:</span>
                                <strong class="text-[#2D2935]" x-text="usingAiImage ? 'ai-visual-gayo-honey-4x5.png' : selectedMedia.name"></strong>
                            </div>
                        </div>

                        {{-- Peringatan Crop dengan Solusi 1 Klik --}}
                        <div x-show="!cropQualityResolved" class="flex flex-col gap-2.5 rounded-xl border border-[#F59E0B]/40 bg-[#FEF3C7] p-3.5 text-xs text-[#92400E] sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-bold">Saran Perapian Foto (Untuk Tampilan Lebar)</p>
                                <p class="mt-0.5 leading-snug">Teks promo agak dekat dengan tepi foto. Rapikan otomatis agar tidak terpotong.</p>
                            </div>
                            <div class="flex shrink-0 flex-wrap gap-2">
                                <button type="button" @click="applyQuickAutoFix()" class="sf-btn-secondary py-1 px-2.5 text-[11px]">Rapikan Otomatis (1 Klik)</button>
                                <button type="button" @click="smartResizeModal = true" class="sf-btn-outline py-1 px-2 text-[11px]">Atur Manual</button>
                            </div>
                        </div>

                        {{-- Quick Schedule Presets --}}
                        <div class="space-y-2">
                            <label class="block text-xs font-semibold text-[#2D2935]">Kapan konten ini ingin ditayangkan?</label>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ([
                                    'now' => 'Sekarang Juga',
                                    'today_12' => 'Hari Ini 12:00',
                                    'today_19' => 'Hari Ini 19:00',
                                    'tomorrow_09' => 'Besok 09:00',
                                    'custom' => 'Pilih Tanggal Lain',
                                ] as $presetKey => $presetLabel)
                                    <button
                                        type="button"
                                        @click="selectQuickTime('{{ $presetKey }}')"
                                        :class="quickTimePreset === '{{ $presetKey }}' ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#2D2935] hover:bg-[#EFEBF6]'"
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer"
                                    >{{ $presetLabel }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div x-show="publishMode === 'schedule'" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#2D2935]">Tanggal Tayang</label>
                                <input type="date" x-model="scheduleDate" @change="quickTimePreset = 'custom'" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#2D2935]">Jam Tayang ({{ $workspace->timezoneShort() }})</label>
                                <input type="time" x-model="scheduleTime" @change="quickTimePreset = 'custom'" class="sf-input text-xs">
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <button x-show="wizardMode" type="button" @click="currentStep = 2" class="sf-btn-outline px-4 py-2">← Kembali Edit Konten</button>
                            <button
                                type="button"
                                @click="submitStudio('publish')"
                                class="sf-btn-primary ml-auto px-6 py-2.5 text-[13px]"
                            >
                                <span x-text="publishMode === 'schedule' ? 'Jadwalkan ke ' + selectedPlatforms.length + ' Platform' : 'Publikasikan Sekarang'"></span>
                            </button>
                        </div>

                        {{-- Inline Confirmation Banner --}}
                        <div x-show="publishSuccess" x-cloak class="rounded-xl border border-[#16A34A]/40 bg-[#DCFCE7]/70 p-4 text-xs space-y-3">
                            <div class="flex items-start gap-2.5">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#16A34A] text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-[#166534]">Mantap! Konten Anda sudah tersimpan ke antrean publikasi.</p>
                                    <p class="mt-0.5 text-[#166534]">Anda dapat melihatnya di Kalender Jadwal atau memantau status terbit di Beranda.</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('calendar') }}" class="sf-btn-secondary">Lihat di Kalender</a>
                                <a href="{{ route('dashboard') }}" class="sf-btn-outline">Pantau di Beranda</a>
                                <button type="button" @click="resetNewPost()" class="sf-btn-outline">Buat Konten Baru</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right 5 cols: Sticky Live Preview --}}
                <div class="xl:col-span-5">
                    <div class="sf-card p-5 xl:sticky xl:top-20 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-bold text-[#2D2935]">Pratinjau Tampilan Akhir</h2>
                                <p class="text-[11px] text-[#7B7285]">Lihat perkiraan tampilan sebelum konten terbit.</p>
                            </div>
                            <span class="rounded-full bg-[#EFEBF6] px-2.5 py-0.5 text-[11px] font-semibold uppercase text-[#5B4082]" x-text="activeTab === 'whatsapp' ? 'WA Status' : activeTab"></span>
                        </div>

                        <div class="flex flex-wrap gap-1 border-b border-[#DED6EC]/70 pb-2">
                            <template x-for="p in selectedPlatforms" :key="p">
                                <button
                                    type="button"
                                    @click="activeTab = p"
                                    :class="activeTab === p ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#7B7285] hover:text-[#2D2935]'"
                                    class="rounded-md px-2.5 py-1 text-[11px] font-semibold uppercase transition cursor-pointer"
                                    x-text="p === 'whatsapp' ? 'WA Status' : p"
                                ></button>
                            </template>
                        </div>

                        {{-- Social Post Preview --}}
                        <template x-if="activeTab !== 'wordpress' && activeTab !== 'whatsapp' && platformVersions[activeTab]">
                            <div class="mx-auto max-w-sm overflow-hidden rounded-2xl border border-[#DED6EC] bg-white shadow-2xs">
                                <div class="flex items-center justify-between px-4 py-2.5 border-b border-[#DED6EC]/50">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-7 w-7 items-center justify-center rounded-full bg-[#8264AD] text-[11px] font-bold text-white">{{ auth()->user()?->initials() ?? 'SF' }}</div>
                                        <div>
                                            <p class="text-xs font-bold text-[#2D2935]">{{ $workspace->name }}</p>
                                            <p class="text-[10px] text-[#7B7285]" x-text="platformVersions[activeTab].preset"></p>
                                        </div>
                                    </div>
                                    <span class="text-xs text-[#7B7285]">•••</span>
                                </div>

                                <div class="relative flex aspect-[4/5] items-center justify-center bg-gradient-to-br from-[#8264AD] via-[#5B4082] to-[#2D2935] p-6 text-center text-white">
                                    <div>
                                        <span class="inline-block rounded-full bg-[#F06930] px-3 py-0.5 text-[10px] font-bold uppercase tracking-wider">New Release</span>
                                        <div class="mx-auto my-4 flex h-20 w-20 items-center justify-center rounded-2xl border border-white/25 bg-white/10">
                                            <div class="h-12 w-12 rounded-full bg-[#F06930] ring-4 ring-white/25"></div>
                                        </div>
                                        <p class="text-base font-bold tracking-tight" x-text="usingAiImage ? 'VISUAL DRAFT AI' : 'ACEH GAYO HONEY'"></p>
                                        <p class="mt-1 text-xs text-white/80" x-text="usingAiImage ? aiImageStyle : selectedMedia.name"></p>
                                    </div>
                                </div>

                                <div class="p-4 text-xs">
                                    <p class="leading-relaxed text-[#2D2935]" x-text="platformVersions[activeTab].caption"></p>
                                    <p class="mt-2 font-medium text-[#8264AD]" x-text="platformVersions[activeTab].hashtags"></p>
                                </div>
                            </div>
                        </template>

                        {{-- WhatsApp Status Vertical Preview --}}
                        <template x-if="activeTab === 'whatsapp'">
                            <div class="mx-auto w-60 overflow-hidden rounded-[1.75rem] border-4 border-[#2D2935] bg-[#1F1B24] p-2 text-white shadow-md">
                                <div class="relative flex aspect-[9/16] flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-b from-[#5B4082] to-[#2D2935] p-4">
                                    <div class="space-y-2">
                                        <div class="h-1 w-full rounded-full bg-white/30"><div class="h-full w-2/3 rounded-full bg-white"></div></div>
                                        <p class="text-[11px] font-semibold">{{ $workspace->name }} • Pengingat Status</p>
                                    </div>
                                    <div class="text-center">
                                        <div class="mx-auto mb-3 h-16 w-16 rounded-2xl bg-[#F06930] ring-4 ring-white/20"></div>
                                        <p class="text-sm font-bold">STATUS WHATSAPP</p>
                                    </div>
                                    <div class="rounded-xl bg-black/45 p-2.5 text-[11px] leading-snug" x-text="platformVersions.whatsapp.caption"></div>
                                </div>
                            </div>
                        </template>

                        {{-- WordPress Article Preview --}}
                        <template x-if="activeTab === 'wordpress'">
                            <div class="overflow-hidden rounded-xl border border-[#DED6EC] bg-white">
                                <div class="flex aspect-[1.91/1] items-center justify-center bg-gradient-to-r from-[#5B4082] to-[#8264AD] p-5 text-white">
                                    <div class="text-center">
                                        <span class="rounded bg-white/20 px-2 py-0.5 text-[10px] font-semibold">Gambar Utama Artikel (1200 × 630)</span>
                                        <p class="mt-2 text-sm font-bold leading-snug" x-text="platformVersions.wordpress.title"></p>
                                    </div>
                                </div>
                                <div class="p-4 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold text-[#8264AD]">
                                        <span x-text="platformVersions.wordpress.site"></span>
                                        <span>•</span>
                                        <span x-text="platformVersions.wordpress.category"></span>
                                    </div>
                                    <h3 class="text-sm font-bold leading-snug text-[#2D2935]" x-text="platformVersions.wordpress.title"></h3>
                                    <p class="text-xs leading-relaxed text-[#7B7285]" x-text="platformVersions.wordpress.excerpt"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </form>

        {{-- MODAL: AI SMART RESIZE STUDIO --}}
        <x-ui.modal name="smartResizeModal" title="AI Smart Resize Studio" maxWidth="max-w-5xl">
            <div class="space-y-4">
                <div
                    x-show="!cropQualityResolved"
                    class="flex flex-col gap-3 rounded-xl border border-[#F59E0B]/50 bg-[#FEF3C7] p-3.5 text-xs text-[#92400E] sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-start gap-2.5">
                        <svg class="mt-0.5 h-4.5 w-4.5 shrink-0 text-[#F59E0B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.1 19h13.8c1.5 0 2.5-1.7 1.7-3L13.7 4c-.7-1.3-2.7-1.3-3.4 0L3.4 16c-.8 1.3.2 3 1.7 3z"/></svg>
                        <div>
                            <p class="font-bold">Perhatian untuk Tampilan Lebar (WordPress / YouTube)</p>
                            <p class="mt-0.5">Jika dipotong otomatis, teks promo di pinggir berisiko terpotong. Klik rekomendasi di samping agar foto tetap utuh 100%.</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        <button type="button" @click="applyQuickAutoFix()" class="sf-btn-secondary">Pakai Rekomendasi (Tanpa Potong)</button>
                        <button type="button" @click="cropQualityResolved = true; showToast('Hasil crop disetujui manual.')" class="sf-btn-outline">Biarkan Saja</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div class="space-y-4 lg:col-span-5">
                        <div>
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wide text-[#7B7285]">Pilih Cara Merapikan Foto</p>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ([
                                    ['id' => 'smart_crop', 'label' => 'Otomatis Fokus Objek', 'desc' => 'Jaga produk di tengah', 'rec' => false],
                                    ['id' => 'bg_fill', 'label' => 'Tambah Latar Tanpa Potong', 'desc' => 'Aman untuk foto berteks', 'rec' => true],
                                    ['id' => 'ai_reframe', 'label' => 'Perluas Latar dengan AI', 'desc' => 'Tambah ruang latar baru', 'rec' => false],
                                    ['id' => 'manual', 'label' => 'Geser & Zoom Manual', 'desc' => 'Atur posisi sendiri', 'rec' => false],
                                ] as $m)
                                    <button
                                        type="button"
                                        @click="resizeMethod = '{{ $m['id'] }}'"
                                        :class="resizeMethod === '{{ $m['id'] }}' ? 'border-[#8264AD] bg-[#EFEBF6] text-[#5B4082]' : 'border-[#DED6EC] bg-white text-[#2D2935] hover:bg-[#F5F3F8]'"
                                        class="rounded-xl border p-2.5 text-left transition cursor-pointer"
                                    >
                                        <div class="flex items-center justify-between gap-1">
                                            <p class="text-xs font-bold">{{ $m['label'] }}</p>
                                            @if ($m['rec'])
                                                <span class="rounded bg-[#DCFCE7] px-1.5 py-0.5 text-[9px] font-bold text-[#16A34A]">Rekomendasi</span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-[#7B7285]">{{ $m['desc'] }}</p>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-4 space-y-3 text-xs">
                            <div x-show="resizeMethod === 'smart_crop'" class="space-y-2.5">
                                <p class="font-bold text-[#2D2935]">Pengaturan Fokus Otomatis</p>
                                <label class="flex items-center justify-between gap-2">
                                    <span>Tampilkan Penanda Objek Penting</span>
                                    <input type="checkbox" x-model="showDetectionBoxes" class="h-4 w-4 accent-[#8264AD]">
                                </label>
                                <label class="flex items-center justify-between gap-2">
                                    <span>Tampilkan Garis Batas Aman</span>
                                    <input type="checkbox" x-model="showSafeZone" class="h-4 w-4 accent-[#8264AD]">
                                </label>
                            </div>

                            <div x-show="resizeMethod === 'bg_fill'" class="space-y-2.5">
                                <p class="font-bold text-[#2D2935]">Pilih Warna Latar Pengisi</p>
                                <div class="grid grid-cols-3 gap-2">
                                    <button type="button" @click="bgFillMode = 'blur'" :class="bgFillMode === 'blur' ? 'ring-2 ring-[#8264AD] bg-white' : 'bg-white/70'" class="rounded-lg p-2 text-center font-semibold cursor-pointer">Blur Halus</button>
                                    <button type="button" @click="bgFillMode = 'purple'" :class="bgFillMode === 'purple' ? 'ring-2 ring-[#8264AD] bg-white' : 'bg-white/70'" class="rounded-lg p-2 text-center font-semibold cursor-pointer">Ungu Brand</button>
                                    <button type="button" @click="bgFillMode = 'light'" :class="bgFillMode === 'light' ? 'ring-2 ring-[#8264AD] bg-white' : 'bg-white/70'" class="rounded-lg p-2 text-center font-semibold cursor-pointer">Putih Bersih</button>
                                </div>
                                <p class="text-[11px] text-[#7B7285]">Seluruh bagian foto asli Anda utuh tanpa terpotong sedikit pun.</p>
                            </div>

                            <div x-show="resizeMethod === 'ai_reframe'" class="space-y-2.5">
                                <p class="font-bold text-[#2D2935]">Perluas Latar dengan AI (Opsional)</p>
                                <label class="flex items-start gap-2">
                                    <input type="checkbox" x-model="aiReframeOptIn" class="mt-0.5 h-4 w-4 accent-[#8264AD]">
                                    <span class="text-[11px] leading-relaxed text-[#2D2935]">Saya setuju AI memperluas area latar di sekitar produk. Produk, logo, dan teks asli tetap sama persis.</span>
                                </label>
                            </div>

                            <div x-show="resizeMethod === 'manual'" class="space-y-3">
                                <p class="font-bold text-[#2D2935]">Atur Posisi Foto Manual</p>
                                <div>
                                    <div class="mb-1 flex justify-between"><span>Perbesar (Zoom)</span><span x-text="manualZoom + '%'"></span></div>
                                    <input type="range" min="80" max="180" x-model="manualZoom" class="w-full accent-[#8264AD]">
                                </div>
                                <div>
                                    <div class="mb-1 flex justify-between"><span>Geser Kiri / Kanan</span><span x-text="manualX + 'px'"></span></div>
                                    <input type="range" min="-40" max="40" x-model="manualX" class="w-full accent-[#8264AD]">
                                </div>
                                <div>
                                    <div class="mb-1 flex justify-between"><span>Geser Atas / Bawah</span><span x-text="manualY + 'px'"></span></div>
                                    <input type="range" min="-40" max="40" x-model="manualY" class="w-full accent-[#8264AD]">
                                </div>
                                <button type="button" @click="manualZoom = 100; manualX = 0; manualY = 0" class="sf-btn-outline">Reset Posisi</button>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-7 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-[#7B7285]">Cek Tampilan di Berbagai Ukuran</p>
                            <div class="flex gap-1">
                                @foreach (['1:1', '4:5', '9:16', '16:9'] as $ratio)
                                    <button
                                        type="button"
                                        @click="activeResizeTarget = '{{ $ratio }}'"
                                        :class="activeResizeTarget === '{{ $ratio }}' ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#7B7285]'"
                                        class="rounded-md px-2.5 py-1 text-xs font-semibold cursor-pointer"
                                    >{{ $ratio }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex min-h-[300px] items-center justify-center rounded-2xl border border-[#DED6EC] bg-[#F5F3F8] p-5">
                            <div
                                :class="{
                                    'w-full max-w-[220px] aspect-square': activeResizeTarget === '1:1',
                                    'w-full max-w-[200px] aspect-[4/5]': activeResizeTarget === '4:5',
                                    'w-full max-w-[170px] aspect-[9/16]': activeResizeTarget === '9:16',
                                    'w-full max-w-[300px] aspect-video': activeResizeTarget === '16:9',
                                    'bg-gradient-to-br from-[#8264AD] via-[#6F5299] to-[#2D2935]': !(resizeMethod === 'bg_fill' && bgFillMode === 'light'),
                                    'bg-white text-[#2D2935] border-2 border-[#DED6EC]': resizeMethod === 'bg_fill' && bgFillMode === 'light'
                                }"
                                class="relative flex items-center justify-center overflow-hidden rounded-xl text-white shadow-md transition-all duration-200"
                            >
                                <div x-show="showSafeZone" class="pointer-events-none absolute inset-3 rounded-lg border border-dashed border-white/55"></div>

                                <div
                                    :style="`transform: scale(${manualZoom / 100}) translate(${manualX}px, ${manualY}px)`"
                                    class="relative flex flex-col items-center px-3 pt-4 text-center transition-transform duration-150"
                                >
                                    <div :class="showDetectionBoxes ? 'ring-2 ring-[#16A34A] p-2.5 rounded-xl' : ''" class="relative">
                                        <span x-show="showDetectionBoxes" class="mb-1 inline-block rounded bg-[#16A34A] px-1.5 py-0.5 text-[9px] font-bold text-white">Produk Aman</span>
                                        <div class="mx-auto h-12 w-12 rounded-full bg-[#F06930] ring-4 ring-white/25"></div>
                                    </div>
                                    <p class="mt-2 text-xs font-bold" :class="(resizeMethod === 'bg_fill' && bgFillMode === 'light') ? 'text-[#2D2935]' : 'text-white'">GAYO HONEY</p>
                                    <span :class="showDetectionBoxes ? 'border border-dashed border-[#F59E0B] px-1.5 py-0.5 rounded mt-1' : 'mt-1'" class="text-[10px] opacity-85">PROMO LAUNCH</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <p class="text-xs text-[#7B7285]">File asli Anda tetap tersimpan utuh di Galeri Media.</p>
                            <div class="flex gap-2">
                                <button type="button" @click="smartResizeModal = false" class="sf-btn-outline">Tutup</button>
                                <button type="button" @click="cropQualityResolved = true; smartResizeModal = false; showToast('Semua ukuran foto sudah dirapikan dan disimpan.')" class="sf-btn-primary">Simpan &amp; Terapkan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </x-ui.modal>

        {{-- MODAL: AI IMAGE GENERATION ASSIST (OPSIONAL) --}}
        <x-ui.modal name="aiImageModal" title="Buat Gambar dengan AI (Opsional)" maxWidth="max-w-3xl">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-12">
                <div class="space-y-3.5 md:col-span-7">
                    <div>
                        <p class="mb-1.5 text-xs font-semibold text-[#2D2935]">Pilih Kebutuhan Gambar</p>
                        <div class="grid grid-cols-2 gap-1.5 rounded-lg bg-[#F5F3F8] p-1">
                            <button type="button" @click="aiImageMode = 'illustration'" :class="aiImageMode === 'illustration' ? 'bg-white text-[#5B4082] shadow-2xs font-semibold' : 'text-[#7B7285]'" class="rounded-md py-1.5 text-xs transition cursor-pointer">Gambar Baru dari Teks</button>
                            <button type="button" @click="aiImageMode = 'product_bg'" :class="aiImageMode === 'product_bg' ? 'bg-white text-[#5B4082] shadow-2xs font-semibold' : 'text-[#7B7285]'" class="rounded-md py-1.5 text-xs transition cursor-pointer">Ganti Latar Produk</button>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Jelaskan Gambar yang Anda Mau</label>
                        <textarea rows="3" x-model="aiImagePrompt" class="sf-input text-xs leading-relaxed" placeholder="Contoh: Foto cangkir kopi hangat di meja kayu dengan cahaya pagi..."></textarea>
                    </div>

                    <div>
                        <p class="mb-1.5 text-xs font-semibold text-[#2D2935]">Gaya Visual</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach (['Fotografi Produk', 'Minimalis Bersih', 'Editorial Hangat', 'Ilustrasi Modern'] as $st)
                                <button type="button" @click="aiImageStyle = '{{ $st }}'" :class="aiImageStyle === '{{ $st }}' ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#7B7285]'" class="rounded-md px-2.5 py-1 text-[11px] font-semibold cursor-pointer">{{ $st }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 text-xs font-semibold text-[#2D2935]">Ukuran Rasio</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach (['1:1', '4:5', '9:16', '1200×630'] as $rt)
                                <button type="button" @click="aiImageRatio = '{{ $rt }}'" :class="aiImageRatio === '{{ $rt }}' ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#7B7285]'" class="rounded-md px-2.5 py-1 text-[11px] font-semibold cursor-pointer">{{ $rt }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F5F3F8] px-3 py-2 text-[11px] text-[#7B7285]">
                        <span>Sisa Kredit AI Gambar: <strong class="text-[#2D2935]">{{ $aiImageRemaining }} / {{ $aiImageLimit }} gambar</strong></span>
                        <button type="button" :disabled="aiBusy" @click="generateStudioAiImage()" class="sf-btn-secondary">Generate Gambar AI</button>
                    </div>
                </div>

                <div class="flex flex-col justify-between gap-3 md:col-span-5">
                    <div class="flex min-h-[230px] flex-col items-center justify-center rounded-2xl border border-[#DED6EC] bg-[#F5F3F8] p-4 text-center">
                        <template x-if="!aiImageGenerated">
                            <div class="space-y-2 text-xs text-[#7B7285]">
                                <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-[#EFEBF6] text-[#8264AD]">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 16l-5-5-6 6-2-2-5 5"/></svg>
                                </div>
                                <p class="font-semibold text-[#2D2935]">Preview Hasil AI</p>
                                <p class="text-[11px]">Klik Generate Gambar AI untuk melihat pratinjau sebelum memakainya.</p>
                            </div>
                        </template>
                        <template x-if="aiImageGenerated">
                            <div class="w-full overflow-hidden rounded-xl bg-gradient-to-br from-[#5B4082] via-[#8264AD] to-[#F06930]/80 p-5 text-white shadow-sm">
                                <span class="rounded bg-white/20 px-2 py-0.5 text-[10px] font-bold uppercase" x-text="aiImageStyle + ' • ' + aiImageRatio"></span>
                                <div class="mx-auto my-4 h-16 w-16 rounded-2xl bg-white/20 ring-4 ring-white/25"></div>
                                <p class="text-xs font-bold">Visual Draft AI Siap Pakai</p>
                                <p class="mt-1 text-[10px] text-white/80" x-text="aiImageMode === 'product_bg' ? 'Produk asli dipertahankan 100%' : 'Tersimpan sebagai gambar baru'"></p>
                            </div>
                        </template>
                    </div>

                    <p class="text-[11px] leading-snug text-[#7B7285]">Hasil AI disimpan sebagai file baru dan tidak menimpa foto asli Anda.</p>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="aiImageModal = false" class="sf-btn-outline">Batal</button>
                        <button type="button" :disabled="!aiImageGenerated" @click="usingAiImage = true; aiImageModal = false; showToast('Gambar AI diterapkan ke editor.')" class="sf-btn-primary">Gunakan Gambar Ini</button>
                    </div>
                </div>
            </div>
        </x-ui.modal>
    </div>
</x-layouts.app>
