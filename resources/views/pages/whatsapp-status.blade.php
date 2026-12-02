<x-layouts.app
    title="WhatsApp Status"
    subtitle="Siapkan konten Status vertikal 9:16 dan terima pengingat tepat waktu agar tinggal unggah ke WhatsApp."
    active="whatsapp-status"
>
    <div
        x-data="{
            filterStatus: 'Semua',
            newStatusModal: false,
            waCaption: '',
            downloadedIds: {},
            copiedIds: {},
            items: {{ \Illuminate\Support\Js::from($statuses) }},
            activeItem: {{ \Illuminate\Support\Js::from($statuses[0] ?? null) }},
            statusLabel(st) {
                return {
                    'Draft': 'Draft',
                    'Scheduled Reminder': 'Menunggu Jadwal',
                    'Reminder Sent': 'Waktunya Posting',
                    'Published Manually': 'Sudah Diposting',
                    'Cancelled': 'Dibatalkan'
                }[st] || st;
            },
            get filtered() {
                if (this.filterStatus === 'Semua') return this.items;
                return this.items.filter(i => i.status === this.filterStatus);
            },
            markDownloaded(item) {
                this.downloadedIds[item.id] = true;
                showToast('1. Gambar/video ukuran pas Status WA (9:16) selesai disiapkan.');
            },
            markCopied(item) {
                this.copiedIds[item.id] = true;
                if (navigator.clipboard && item.caption) {
                    navigator.clipboard.writeText(item.caption).catch(() => {});
                }
                showToast('2. Teks caption Status disalin, siap ditempel di WhatsApp.');
            }
        }"
        class="space-y-5"
    >
        {{-- Official Compliance Notice (PRD Section 10 & 20) --}}
        <div class="sf-card flex flex-col gap-3 border-l-4 border-l-[#F59E0B] p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-xs">
                <p class="font-bold text-[#2D2935]">Cara Kerja Pengingat WhatsApp Status (Resmi &amp; Aman)</p>
                <p class="mt-0.5 leading-relaxed text-[#7B7285]">WhatsApp tidak mengizinkan aplikasi luar memposting Status otomatis. SocialFlow menyiapkan media ukuran 9:16 dan mengingatkan Anda saat jam tayang tiba. Anda tinggal klik <strong>1. Unduh → 2. Salin → 3. Tandai Sudah Posting</strong>.</p>
            </div>
            <button type="button" @click="newStatusModal = true" class="sf-btn-primary self-start sm:self-auto shrink-0">+ Jadwalkan Pengingat Status</button>
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            {{-- Queue List --}}
            <div class="space-y-4 xl:col-span-8">
                <div class="flex flex-wrap gap-1.5">
                    @foreach ([
                        'Semua' => 'Semua',
                        'Draft' => 'Draft',
                        'Scheduled Reminder' => 'Menunggu Jadwal',
                        'Reminder Sent' => 'Waktunya Posting',
                        'Published Manually' => 'Sudah Diposting',
                        'Cancelled' => 'Dibatalkan',
                    ] as $key => $label)
                        <button
                            type="button"
                            @click="filterStatus = '{{ $key }}'"
                            :class="filterStatus === '{{ $key }}' ? 'bg-[#8264AD] text-white' : 'bg-white text-[#7B7285] border border-[#DED6EC] hover:bg-[#EFEBF6]'"
                            class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer"
                        >{{ $label }}</button>
                    @endforeach
                </div>

                <div class="space-y-3">
                    <template x-if="filtered.length === 0">
                        <div class="sf-card p-6 text-center text-xs text-[#7B7285]">
                            Belum ada pengingat WhatsApp Status pada filter ini.
                        </div>
                    </template>
                    <template x-for="item in filtered" :key="item.db_id">
                        <div
                            @click="activeItem = item"
                            :class="activeItem && activeItem.id === item.id ? 'border-[#8264AD] ring-1 ring-[#8264AD]' : 'border-[#DED6EC]/80'"
                            class="sf-card cursor-pointer p-4 transition"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-[#8264AD]" x-text="item.id"></span>
                                        <h3 class="text-sm font-bold text-[#2D2935]" x-text="item.title"></h3>
                                    </div>
                                    <p class="text-xs text-[#7B7285]" x-text="item.media_type + ' • Jadwal: ' + item.scheduled_at + ' • PIC: ' + item.pic"></p>
                                </div>
                                <span
                                    :class="{
                                        'bg-[#DCFCE7] text-[#16A34A]': item.status === 'Published Manually',
                                        'bg-[#FEF3C7] text-[#B45309]': item.status === 'Scheduled Reminder',
                                        'bg-[#EFEBF6] text-[#5B4082]': item.status === 'Reminder Sent',
                                        'bg-[#F5F3F8] text-[#7B7285]': item.status === 'Draft' || item.status === 'Cancelled'
                                    }"
                                    class="inline-flex shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                    x-text="statusLabel(item.status)"
                                ></span>
                            </div>

                            <p class="mt-3 rounded-xl bg-[#F5F3F8] p-3 text-xs leading-relaxed text-[#2D2935]" x-text="item.caption"></p>
                            <p class="mt-2 text-[11px] text-[#7B7285]" x-text="item.note"></p>

                            {{-- 3-Step Beginner Action Flow --}}
                            <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-[#DED6EC]/60 pt-3">
                                <button
                                    type="button"
                                    @click.stop="markDownloaded(item)"
                                    :class="downloadedIds[item.id] ? 'border-[#16A34A]/50 bg-[#DCFCE7] text-[#166534]' : ''"
                                    class="sf-btn-outline"
                                >
                                    <span x-text="downloadedIds[item.id] ? '✓ 1. Gambar Diunduh' : '1. Unduh Gambar'"></span>
                                </button>
                                <button
                                    type="button"
                                    @click.stop="markCopied(item)"
                                    :class="copiedIds[item.id] ? 'border-[#16A34A]/50 bg-[#DCFCE7] text-[#166534]' : ''"
                                    class="sf-btn-outline"
                                >
                                    <span x-text="copiedIds[item.id] ? '✓ 2. Teks Disalin' : '2. Salin Teks'"></span>
                                </button>
                                <form
                                    x-show="item.status === 'Scheduled Reminder' || item.status === 'Reminder Sent'"
                                    method="POST"
                                    :action="item.mark_url"
                                    @click.stop
                                    class="ml-auto"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="sf-btn-primary">3. Tandai Sudah Posting</button>
                                </form>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Right 9:16 Phone Preview --}}
            <div class="sf-card p-5 xl:col-span-4 self-start space-y-4" x-show="activeItem">
                <template x-if="activeItem">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-[#2D2935]">Pratinjau Layar HP (9:16)</h2>
                            <span class="rounded bg-[#EFEBF6] px-2 py-0.5 text-[11px] font-semibold text-[#5B4082]">1080 × 1920</span>
                        </div>
                        <div class="mx-auto w-60 overflow-hidden rounded-[1.75rem] border-4 border-[#2D2935] bg-[#1F1B24] p-2 text-white shadow-md">
                            <div class="relative flex aspect-[9/16] flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-b from-[#8264AD] via-[#5B4082] to-[#2D2935] p-4">
                                <div class="space-y-2">
                                    <div class="h-1 w-full rounded-full bg-white/30"><div class="h-full w-3/4 rounded-full bg-white"></div></div>
                                    <p class="text-[11px] font-semibold">Status Saya • <span x-text="activeItem.pic"></span></p>
                                </div>
                                <div class="px-2 text-center">
                                    <div class="mx-auto mb-3 h-16 w-16 rounded-2xl bg-[#F06930] ring-4 ring-white/25"></div>
                                    <p class="text-sm font-bold leading-snug" x-text="activeItem.title"></p>
                                </div>
                                <div class="rounded-xl bg-black/50 p-2.5 text-[11px] leading-snug" x-text="activeItem.caption"></div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <x-ui.modal name="newStatusModal" title="Buat Pengingat WhatsApp Status">
            <form method="POST" action="{{ route('whatsapp-status.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Judul Promo / Status</label>
                    <input type="text" name="title" required placeholder="Promo Jam Makan Siang" class="sf-input">
                </div>
                <div>
                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-semibold text-[#2D2935]">Teks Status</label>
                        <button type="button" @click="waCaption = 'Spesial siang ini! Beli 2 menu favorit Kopi Nusantara GRATIS 1 khusus jam 12.00 - 15.00 WIB. Balas Status ini untuk pesan cepat!'; showToast('Draf caption WhatsApp Status dibuat.');" class="sf-btn-tonal py-0.5 px-2 text-[11px]">Bantu Tulis Singkat</button>
                    </div>
                    <textarea rows="3" name="caption" x-model="waCaption" required class="sf-input" placeholder="Teks pendukung yang akan disalin saat posting..."></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Tanggal Pengingat</label>
                        <input type="date" name="date" value="{{ $defaultDate }}" required class="sf-input text-xs">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Jam Pengingat (WIB)</label>
                        <input type="time" name="time" value="11:45" required class="sf-input text-xs">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="newStatusModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary">Jadwalkan Pengingat</button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts.app>
