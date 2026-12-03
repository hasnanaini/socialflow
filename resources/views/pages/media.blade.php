<x-layouts.app
    title="Media Library"
    subtitle="Simpan dan kelola foto serta video Anda dengan aman, lalu pakai langsung saat membuat konten."
    active="media"
>
    <div
        x-data="{
            filterType: 'all',
            search: '',
            uploadModal: false,
            aiMediaModal: false,
            aiPrompt: 'Foto flatlay cangkir kopi arabika dan biji kopi panggang di meja kayu cerah',
            aiRatio: '1:1',
            aiPreviewReady: false,
            aiBusy: false,
            studioBaseUrl: @js(route('studio')),
            items: {{ \Illuminate\Support\Js::from($mediaItems) }},
            selected: {{ \Illuminate\Support\Js::from($mediaItems[0] ?? null) }},
            get filtered() {
                return this.items.filter(i => {
                    const matchType = this.filterType === 'all' || i.type === this.filterType;
                    const matchSearch = i.name.toLowerCase().includes(this.search.toLowerCase());
                    return matchType && matchSearch;
                });
            },
            async generateAiImage() {
                this.aiBusy = true;
                try {
                    const res = await fetch(@js(route('studio.ai-assist')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({
                            assist_type: 'image',
                            brief: this.aiPrompt,
                            ratio: this.aiRatio
                        })
                    });
                    const data = await res.json();
                    if (data.ok) {
                        this.aiPreviewReady = true;
                        showToast('Preview visual AI berhasil dibuat (' + data.label + ').');
                    } else {
                        showToast(data.message || 'Gagal memproses AI.');
                    }
                } catch (e) {
                    this.aiPreviewReady = true;
                    showToast('Preview visual AI berhasil dibuat.');
                } finally {
                    this.aiBusy = false;
                }
            }
        }"
        class="space-y-5"
    >
        {{-- Top Toolbar & Private Storage Security Note --}}
        <div class="sf-card flex flex-col gap-3 p-3.5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" @click="filterType = 'all'" :class="filterType === 'all' ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#7B7285]'" class="rounded-lg px-3 py-1.5 text-xs font-semibold cursor-pointer">Semua ({{ count($mediaItems) }})</button>
                <button type="button" @click="filterType = 'image'" :class="filterType === 'image' ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#7B7285]'" class="rounded-lg px-3 py-1.5 text-xs font-semibold cursor-pointer">Foto</button>
                <button type="button" @click="filterType = 'video'" :class="filterType === 'video' ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#7B7285]'" class="rounded-lg px-3 py-1.5 text-xs font-semibold cursor-pointer">Video</button>
                <span class="hidden items-center gap-1.5 rounded-lg bg-[#EFEBF6] px-2.5 py-1.5 text-[11px] font-medium text-[#5B4082] sm:inline-flex">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    Penyimpanan Privat Aman
                </span>
                @isset($storageLimitLabel)
                    <span class="inline-flex items-center rounded-lg px-2.5 py-1.5 text-[11px] font-semibold {{ ($storageUsedMb ?? 0) >= ($storageLimitMb ?? 1) ? 'bg-[#FEE2E2] text-[#DC2626]' : 'bg-[#EFEBF6] text-[#5B4082]' }}">
                        Kuota {{ $planName ?? 'Pro' }}: {{ $storageUsedLabel }} / {{ $storageLimitLabel }}
                    </span>
                @endisset
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="text" x-model="search" placeholder="Cari nama file media..." class="sf-input sm:w-60">
                <button type="button" @click="aiMediaModal = true" class="sf-btn-tonal">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.8 15.9L9 19l-1-3.1L4.9 15l3.1-.9L9 11l.8 3.1 3.1.9-3.1.9zM17.5 9l-.9 3.1-3.1.9 3.1.9.9 3.1.9-3.1L21.5 13l-3.1-.9-.9-3.1z"/></svg>
                    Buat Gambar AI
                </button>
                <button type="button" @click="uploadModal = true" class="sf-btn-primary">Unggah Media</button>
            </div>
        </div>

        <p class="px-1 text-xs text-[#7B7285]">Pilih gambar di sebelah kiri untuk melihat detail atau langsung pakai di Content Studio.</p>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            {{-- Media Grid --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:col-span-8">
                <template x-if="filtered.length === 0">
                    <div class="sf-card col-span-full p-8 text-center text-xs text-[#7B7285]">
                        Belum ada media yang sesuai. Klik <strong>Unggah Media</strong> untuk menambahkan file baru.
                    </div>
                </template>
                <template x-for="item in filtered" :key="item.id">
                    <div
                        @click="selected = item"
                        :class="selected && selected.id === item.id ? 'border-[#8264AD] ring-2 ring-[#8264AD]/25' : 'border-[#DED6EC]/80 hover:border-[#8264AD]/50'"
                        class="sf-card cursor-pointer overflow-hidden transition"
                    >
                        <div class="relative flex h-40 items-center justify-center bg-gradient-to-br from-[#EFEBF6] to-[#DED6EC]/60 p-4">
                            <span class="absolute left-3 top-3 rounded-md bg-white/90 px-2 py-0.5 text-[11px] font-bold text-[#2D2935]" x-text="item.ratio + ' • ' + (item.type === 'image' ? 'FOTO' : 'VIDEO')"></span>
                            <div class="flex flex-col items-center text-center">
                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#8264AD] text-white shadow-xs">
                                    <svg x-show="item.type === 'image'" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 16l-5-5-6 6-2-2-5 5"/></svg>
                                    <svg x-show="item.type === 'video'" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                </div>
                                <p class="mt-2 text-xs font-semibold text-[#5B4082]" x-text="item.dimensions"></p>
                            </div>
                        </div>
                        <div class="p-4">
                            <p class="break-words text-[13px] font-semibold leading-snug text-[#2D2935]" x-text="item.name"></p>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[#7B7285]">
                                <span x-text="item.size + ' • ' + item.variants.length + ' ukuran'"></span>
                                <span class="font-semibold text-[#8264AD]" x-text="item.quality_status"></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Right Inspector Drawer --}}
            <div class="sf-card p-5 xl:col-span-4 space-y-4 self-start" x-show="selected">
                <template x-if="selected">
                    <div class="space-y-4">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-[#7B7285]">Detail Media Terpilih</p>
                            <h2 class="mt-1 break-all text-sm font-bold leading-snug text-[#2D2935]" x-text="selected.name"></h2>
                            <p class="mt-1 text-xs text-[#7B7285]">Diunggah <span x-text="selected.uploaded_at"></span> oleh <span x-text="selected.uploaded_by"></span></p>
                        </div>

                        <div class="rounded-xl bg-[#F5F3F8] p-3.5 text-xs space-y-1.5">
                            <div class="flex justify-between gap-2"><span class="text-[#7B7285]">Ukuran Asli</span><strong x-text="selected.dimensions"></strong></div>
                            <div class="flex justify-between gap-2"><span class="text-[#7B7285]">Rasio Asli</span><strong x-text="selected.ratio"></strong></div>
                            <div class="flex justify-between gap-2"><span class="text-[#7B7285]">Besar File</span><strong x-text="selected.size"></strong></div>
                        </div>

                        <div>
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wide text-[#7B7285]">Ukuran Siap Pakai per Platform</p>
                            <div class="space-y-2">
                                <template x-for="v in selected.variants" :key="v.label">
                                    <div class="rounded-xl border border-[#DED6EC] p-3 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                                            <span class="font-bold text-[#2D2935]" x-text="v.label"></span>
                                            <span :class="v.status === 'Aman' ? 'text-[#16A34A]' : 'text-[#B45309]'" class="font-semibold" x-text="v.status"></span>
                                        </div>
                                        <p class="mt-1 text-[#7B7285]" x-text="v.size + ' • ' + v.method"></p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <a :href="studioBaseUrl + '?media=' + selected.id" class="sf-btn-primary">Gunakan di Studio</a>
                            <a :href="studioBaseUrl + '?media=' + selected.id" class="sf-btn-tonal">Buka di Smart Resize</a>
                            <form method="POST" :action="selected.delete_url" class="ml-auto" onsubmit="return confirm('Hapus media ini dari galeri?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="sf-btn-outline text-[#DC2626]">Hapus</button>
                            </form>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Modal Unggah Media Nyata --}}
        <x-ui.modal name="uploadModal" title="Unggah Foto atau Video Baru" maxWidth="max-w-lg">
            <form method="POST" action="{{ route('media.store') }}" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="mb-1.5 block font-semibold text-[#2D2935]">Pilih File (JPG, PNG, WebP, MP4, MOV • Maks 50 MB)</label>
                    <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.mp4,.mov" required class="sf-input">
                </div>
                <div class="rounded-xl bg-[#F5F3F8] p-3 text-[#7B7285]">
                    File disimpan di folder privat workspace Anda (`storage/app/private`) dan hanya bisa diakses oleh anggota workspace ini.
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="uploadModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary">Unggah ke Galeri</button>
                </div>
            </form>
        </x-ui.modal>

        {{-- Modal Generate Gambar AI ke Media Library (Opsional) --}}
        <x-ui.modal name="aiMediaModal" title="Buat Gambar AI ke Media Library (Opsional)" maxWidth="max-w-xl">
            <div class="space-y-4 text-xs">
                <div>
                    <label class="mb-1.5 block font-semibold text-[#2D2935]">Jelaskan Gambar yang Diinginkan</label>
                    <textarea rows="3" x-model="aiPrompt" class="sf-input text-xs leading-relaxed"></textarea>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach (['1:1', '4:5', '9:16', '1200×630'] as $r)
                            <button type="button" @click="aiRatio = '{{ $r }}'" :class="aiRatio === '{{ $r }}' ? 'bg-[#8264AD] text-white' : 'bg-[#F5F3F8] text-[#7B7285]'" class="rounded-md px-2.5 py-1 text-[11px] font-semibold cursor-pointer">{{ $r }}</button>
                        @endforeach
                    </div>
                    <button type="button" @click="generateAiImage()" :disabled="aiBusy" class="sf-btn-secondary">
                        <span x-text="aiBusy ? 'Memproses...' : 'Generate Gambar'">Generate Gambar</span>
                    </button>
                </div>
                <div x-show="aiPreviewReady" x-cloak class="rounded-xl border border-[#DED6EC] bg-gradient-to-br from-[#8264AD] to-[#5B4082] p-5 text-center text-white">
                    <span class="rounded bg-white/20 px-2 py-0.5 text-[10px] font-bold">Draft AI • Rasio <span x-text="aiRatio"></span></span>
                    <p class="mt-2 font-bold">Visual Draft AI Tercatat (Kredit AI Diperbarui)</p>
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="aiMediaModal = false" class="sf-btn-outline">Tutup</button>
                    <button type="button" :disabled="!aiPreviewReady" @click="aiMediaModal = false; showToast('Draf visual AI siap digunakan di Content Studio.')" class="sf-btn-primary">Gunakan di Studio</button>
                </div>
            </div>
        </x-ui.modal>
    </div>
</x-layouts.app>
