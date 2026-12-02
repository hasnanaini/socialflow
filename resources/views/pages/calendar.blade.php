<x-layouts.app
    title="Content Calendar"
    subtitle="Lihat jadwal konten per bulan, minggu, hari, atau daftar sesuai zona waktu workspace ({{ $timezoneLabel }})."
    active="calendar"
>
    <div
        x-data="{
            viewMode: 'month',
            filterPlatform: 'all',
            filterStatus: 'all',
            eventModal: false,
            activeEvent: null,
            events: {{ \Illuminate\Support\Js::from($events) }},
            statusLabel(st) {
                return {
                    'Published': 'Sudah Terbit',
                    'Published Manually': 'Sudah Diposting',
                    'Pending': 'Menunggu Jadwal',
                    'Processing': 'Sedang Diproses',
                    'Failed': 'Gagal',
                    'Needs Action': 'Perlu Tindakan',
                    'Draft': 'Draft',
                    'Scheduled Reminder': 'Pengingat WA',
                    'Reminder Sent': 'Waktunya Posting'
                }[st] || st;
            },
            get filteredEvents() {
                return this.events.filter(e => {
                    const pOk = this.filterPlatform === 'all' || e.platform === this.filterPlatform;
                    const sOk = this.filterStatus === 'all' || e.status === this.filterStatus;
                    return pOk && sOk;
                });
            },
            eventsOnDay(day) {
                return this.filteredEvents.filter(e => !e.next_month && e.day === day);
            },
            openEvent(ev) {
                this.activeEvent = { ...ev };
                this.eventModal = true;
            },
            shiftDate(days) {
                if (!this.activeEvent || !this.activeEvent.date_str) return;
                const d = new Date(this.activeEvent.date_str + 'T00:00:00');
                d.setDate(d.getDate() + days);
                this.activeEvent.date_str = d.toISOString().slice(0, 10);
            }
        }"
        class="space-y-5"
    >
        {{-- Controls & Filters --}}
        <div class="sf-card flex flex-col gap-3 p-3.5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex rounded-lg bg-[#F5F3F8] p-1">
                    @foreach (['month' => 'Bulanan', 'week' => 'Mingguan', 'day' => 'Harian', 'list' => 'Daftar'] as $k => $lbl)
                        <button
                            type="button"
                            @click="viewMode = '{{ $k }}'"
                            :class="viewMode === '{{ $k }}' ? 'bg-white text-[#5B4082] shadow-2xs font-semibold' : 'text-[#7B7285]'"
                            class="rounded-md px-3 py-1.5 text-xs transition cursor-pointer"
                        >{{ $lbl }}</button>
                    @endforeach
                </div>
                <span class="text-sm font-bold text-[#2D2935]">{{ $currentMonthLabel }}</span>
                <span class="rounded-md bg-[#EFEBF6] px-2 py-1 text-[11px] font-semibold text-[#5B4082]">Zona Waktu: {{ $timezoneLabel }}</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select x-model="filterPlatform" class="sf-input w-auto text-xs">
                    <option value="all">Semua Platform</option>
                    <option value="instagram">Instagram</option>
                    <option value="facebook">Facebook</option>
                    <option value="tiktok">TikTok</option>
                    <option value="youtube">YouTube</option>
                    <option value="linkedin">LinkedIn</option>
                    <option value="threads">Threads</option>
                    <option value="wordpress">WordPress</option>
                    <option value="whatsapp">WhatsApp Status</option>
                </select>
                <select x-model="filterStatus" class="sf-input w-auto text-xs">
                    <option value="all">Semua Status</option>
                    <option value="Pending">Menunggu Jadwal</option>
                    <option value="Processing">Sedang Diproses</option>
                    <option value="Published">Sudah Terbit</option>
                    <option value="Failed">Gagal</option>
                    <option value="Needs Action">Perlu Tindakan</option>
                    <option value="Scheduled Reminder">Pengingat WA</option>
                </select>
                <a href="{{ route('studio') }}" class="sf-btn-primary">+ Jadwalkan Konten</a>
            </div>
        </div>

        {{-- Color Legend --}}
        <div class="flex flex-wrap items-center gap-3 px-1 text-[11px] font-medium text-[#7B7285]">
            <span class="font-semibold text-[#2D2935]">Arti Warna:</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#16A34A]"></span>Sudah Terbit</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#F59E0B]"></span>Menunggu Jadwal / Pengingat WA</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#8264AD]"></span>Sedang Diproses</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#DC2626]"></span>Gagal / Perlu Tindakan</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#7B7285]"></span>Draft</span>
        </div>

        {{-- Bulanan (Month Grid) --}}
        <div x-show="viewMode === 'month'" class="sf-card overflow-x-auto">
            <div class="min-w-[820px]">
                <div class="grid grid-cols-7 border-b border-[#DED6EC] bg-[#F5F3F8] text-center text-xs font-bold text-[#7B7285]">
                    @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $d)
                        <div class="py-2.5">{{ $d }}</div>
                    @endforeach
                </div>
                <div class="grid grid-cols-7 divide-x divide-y divide-[#DED6EC]/70">
                    @for ($day = 1; $day <= $daysInMonth; $day++)
                        @php $dateStr = $currentMonthPrefix . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT); @endphp
                        <div class="group min-h-[112px] p-2 transition hover:bg-[#F5F3F8]/40 {{ $day === $todayDay ? 'bg-[#EFEBF6]/45' : 'bg-white' }}">
                            <div class="flex items-center justify-between gap-1">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $day === $todayDay ? 'bg-[#8264AD] text-white' : 'text-[#2D2935]' }}">{{ $day }}</span>
                                <div class="flex items-center gap-1">
                                    @if ($day === $todayDay)
                                        <span class="rounded bg-[#FFF1EB] px-1.5 py-0.5 text-[10px] font-bold text-[#F06930]">Hari Ini</span>
                                    @endif
                                    <a
                                        href="{{ route('studio', ['date' => $dateStr]) }}"
                                        title="Buat jadwal konten tanggal {{ $dateStr }}"
                                        class="flex h-5 w-5 items-center justify-center rounded-md bg-[#EFEBF6] text-xs font-bold text-[#5B4082] opacity-70 transition hover:bg-[#8264AD] hover:text-white group-hover:opacity-100"
                                    >+</a>
                                </div>
                            </div>
                            <div class="mt-1.5 space-y-1.5">
                                <template x-for="ev in eventsOnDay({{ $day }})" :key="ev.id">
                                    <button
                                        type="button"
                                        @click="openEvent(ev)"
                                        :class="{
                                            'bg-[#DCFCE7] text-[#166534] border-[#16A34A]/30': ev.status === 'Published' || ev.status === 'Published Manually',
                                            'bg-[#FEF3C7] text-[#92400E] border-[#F59E0B]/40': ev.status === 'Pending' || ev.status === 'Scheduled Reminder',
                                            'bg-[#EFEBF6] text-[#5B4082] border-[#8264AD]/30': ev.status === 'Processing' || ev.status === 'Reminder Sent',
                                            'bg-[#FEE2E2] text-[#991B1B] border-[#DC2626]/30': ev.status === 'Failed' || ev.status === 'Needs Action',
                                            'bg-[#F5F3F8] text-[#7B7285] border-[#DED6EC]': ev.status === 'Draft' || ev.status === 'Cancelled'
                                        }"
                                        class="block w-full rounded-md border px-2 py-1 text-left transition hover:opacity-90 cursor-pointer"
                                        title="Klik untuk lihat detail atau geser jam tayang"
                                    >
                                        <div class="flex items-center justify-between text-[10px] font-bold">
                                            <span x-text="ev.time"></span>
                                            <span class="uppercase opacity-75" x-text="ev.platform.slice(0, 2)"></span>
                                        </div>
                                        <p class="mt-0.5 line-clamp-2 text-[11px] font-medium leading-tight" x-text="ev.title"></p>
                                    </button>
                                </template>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        {{-- Mingguan (Week View) --}}
        <div x-show="viewMode === 'week'" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-7">
            @for ($d = max(1, $todayDay - 3); $d <= min($daysInMonth, max(7, $todayDay + 3)); $d++)
                <div class="sf-card p-3.5 space-y-2.5 {{ $d === $todayDay ? 'ring-2 ring-[#8264AD]' : '' }}">
                    <div class="flex items-center justify-between gap-2 border-b border-[#DED6EC]/60 pb-2">
                        <span class="text-xs font-bold text-[#2D2935]">Tanggal {{ $d }}</span>
                        @if ($d === $todayDay)
                            <span class="shrink-0 rounded bg-[#FFF1EB] px-1.5 py-0.5 text-[10px] font-bold text-[#F06930]">Hari Ini</span>
                        @endif
                    </div>
                    <div class="space-y-2">
                        <template x-for="ev in eventsOnDay({{ $d }})" :key="ev.id">
                            <div @click="openEvent(ev)" class="cursor-pointer rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/70 p-2.5 text-xs hover:border-[#8264AD]">
                                <p class="font-bold text-[#8264AD]" x-text="ev.time + ' {{ $tzShort }}'"></p>
                                <p class="mt-0.5 font-semibold leading-snug text-[#2D2935]" x-text="ev.title"></p>
                                <p class="mt-1 text-[11px] text-[#7B7285] uppercase" x-text="ev.platform + ' • ' + statusLabel(ev.status)"></p>
                            </div>
                        </template>
                        <p x-show="eventsOnDay({{ $d }}).length === 0" class="py-6 text-center text-[11px] text-[#7B7285]">Tidak ada jadwal</p>
                    </div>
                </div>
            @endfor
        </div>

        {{-- Harian (Day View) --}}
        <div x-show="viewMode === 'day'" x-cloak class="sf-card p-5 space-y-3">
            <h2 class="text-sm font-bold text-[#2D2935]">Jadwal Hari Ini — Tanggal {{ $todayDay }} {{ $currentMonthLabel }} ({{ $tzShort }})</h2>
            <div class="space-y-2.5">
                <template x-if="eventsOnDay({{ $todayDay }}).length === 0">
                    <p class="py-6 text-center text-xs text-[#7B7285]">Belum ada konten terjadwal untuk hari ini.</p>
                </template>
                <template x-for="ev in eventsOnDay({{ $todayDay }})" :key="ev.id">
                    <div @click="openEvent(ev)" class="flex flex-col justify-between gap-3 rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-4 sm:flex-row sm:items-center cursor-pointer hover:border-[#8264AD]">
                        <div class="flex items-center gap-3.5">
                            <span class="shrink-0 rounded-lg bg-[#8264AD] px-2.5 py-1.5 text-xs font-bold text-white" x-text="ev.time + ' {{ $tzShort }}'"></span>
                            <div>
                                <p class="text-sm font-bold text-[#2D2935]" x-text="ev.title"></p>
                                <p class="text-xs text-[#7B7285]" x-text="ev.platform.toUpperCase() + ' • ' + ev.account"></p>
                            </div>
                        </div>
                        <span class="self-start sm:self-auto rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-[#5B4082] ring-1 ring-[#DED6EC]" x-text="statusLabel(ev.status)"></span>
                    </div>
                </template>
            </div>
        </div>

        {{-- Daftar (List View) --}}
        <div x-show="viewMode === 'list'" x-cloak class="sf-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F5F3F8] text-[11px] font-semibold uppercase text-[#7B7285]">
                        <tr>
                            <th class="px-5 py-3">Tanggal &amp; Jam ({{ $tzShort }})</th>
                            <th class="px-4 py-3">Judul Konten</th>
                            <th class="px-4 py-3">Platform &amp; Akun</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DED6EC]/60">
                        <template x-for="ev in filteredEvents" :key="ev.id">
                            <tr class="hover:bg-[#F5F3F8]/40">
                                <td class="px-5 py-3 font-semibold text-[#2D2935] whitespace-nowrap" x-text="ev.date_str + ' • ' + ev.time + ' {{ $tzShort }}'"></td>
                                <td class="px-4 py-3 font-bold text-[#2D2935]" x-text="ev.title"></td>
                                <td class="px-4 py-3 text-[#7B7285] uppercase" x-text="ev.platform + ' (' + ev.account + ')'"></td>
                                <td class="px-4 py-3 font-semibold text-[#5B4082] whitespace-nowrap" x-text="statusLabel(ev.status)"></td>
                                <td class="px-5 py-3 text-right">
                                    <button type="button" @click="openEvent(ev)" class="sf-btn-sm">Ubah Jadwal</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Ubah Jadwal / Detail --}}
        <x-ui.modal name="eventModal" title="Detail &amp; Ubah Jadwal Konten">
            <template x-if="activeEvent">
                <form method="POST" :action="activeEvent.update_url" class="space-y-4 text-sm">
                    @csrf
                    @method('PATCH')
                    <div class="rounded-xl bg-[#F5F3F8] p-4 space-y-1.5">
                        <p class="text-xs font-bold uppercase text-[#8264AD]" x-text="activeEvent.platform + ' • ' + activeEvent.account"></p>
                        <p class="text-base font-bold text-[#2D2935]" x-text="activeEvent.title"></p>
                        <p class="text-xs text-[#7B7285]">Status saat ini: <strong x-text="statusLabel(activeEvent.status)"></strong></p>
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold text-[#2D2935]">Geser Cepat</p>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click="shiftDate(1); activeEvent.time = '09:00'" class="sf-btn-sm">Besok 09:00</button>
                            <button type="button" @click="shiftDate(1)" class="sf-btn-sm">+1 Hari</button>
                            <button type="button" @click="shiftDate(3)" class="sf-btn-sm">+3 Hari</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#2D2935]">Tanggal Baru</label>
                            <input type="date" name="date" x-model="activeEvent.date_str" required class="sf-input text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#2D2935]">Jam Baru ({{ $tzShort }})</label>
                            <input type="time" name="time" x-model="activeEvent.time" required class="sf-input text-xs">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="eventModal = false" class="sf-btn-outline">Tutup</button>
                        <button type="submit" class="sf-btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </template>
        </x-ui.modal>
    </div>
</x-layouts.app>
