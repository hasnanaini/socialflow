<x-layouts.app
    title="Panel Super Admin"
    subtitle="Kontrol pemilik platform SaaS: manajemen tenant workspace, paket &amp; batas kuota, preset gambar, dan log sistem."
    active="super-admin"
>
    <div x-data="{ adminTab: 'overview', addPresetModal: false }" class="space-y-5">
        {{-- Top Role Banner --}}
        <div class="sf-card flex flex-wrap items-center justify-between gap-3 border-l-4 border-l-[#8264AD] p-4">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="rounded-md bg-[#8264AD] px-2 py-0.5 text-[11px] font-bold text-white">SUPER ADMIN (OWNER)</span>
                <p class="text-xs text-[#2D2935]">Mode percobaan: peran Owner disatukan ke Super Admin dengan akses penuh ke workspace dan konsol platform SaaS SocialFlow.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-[#8264AD] hover:underline">Kembali ke Beranda →</a>
        </div>

        {{-- Navigation Tabs --}}
        <div class="sf-card inline-flex flex-wrap gap-1 p-1.5">
            @foreach ([
                'overview' => 'Ringkasan SaaS',
                'workspaces' => 'Workspace & Pelanggan',
                'plans' => 'Batas Paket Langganan',
                'presets' => '12 Preset Platform & API',
                'ai' => 'Otak AI & Kredit',
                'logs' => 'Log Sistem & Cron',
            ] as $k => $lbl)
                <button
                    type="button"
                    @click="adminTab = '{{ $k }}'"
                    :class="adminTab === '{{ $k }}' ? 'bg-[#8264AD] text-white' : 'text-[#7B7285] hover:bg-[#F5F3F8]'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer"
                >{{ $lbl }}</button>
            @endforeach
        </div>

        {{-- Overview --}}
        <div x-show="adminTab === 'overview'" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card label="Total Workspace Aktif" :value="$workspacesTotal" hint="Terisolasi per workspace_id di database" />
            <x-ui.stat-card label="Estimasi MRR Aktif" :value="$mrrFormatted" hint="Total nilai langganan workspace aktif" accent="success" />
            <x-ui.stat-card label="Job Antrean Database" value="{{ $pendingJobsCount }} Pending" hint="Scheduler: socialflow:dispatch-due-posts" />
            <x-ui.stat-card label="Preset Platform Aktif" value="{{ count($presets) }} Preset" hint="Tersimpan dinamis di database" accent="success" />
        </div>

        {{-- Workspaces Management --}}
        <div x-show="adminTab === 'workspaces'" x-cloak class="sf-card overflow-hidden">
            <div class="border-b border-[#DED6EC]/70 px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#2D2935]">Daftar Workspace Pelanggan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F5F3F8] text-[11px] font-semibold uppercase text-[#7B7285]">
                        <tr>
                            <th class="px-5 py-2.5">Workspace</th>
                            <th class="px-4 py-2.5">Paket</th>
                            <th class="px-4 py-2.5">Zona Waktu</th>
                            <th class="px-4 py-2.5">Anggota / Akun</th>
                            <th class="px-5 py-2.5 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DED6EC]/60">
                        @foreach ($workspaces as $ws)
                            <tr>
                                <td class="px-5 py-3 font-bold text-[#2D2935]">{{ $ws['name'] }}</td>
                                <td class="px-4 py-3 font-semibold text-[#5B4082]">{{ $ws['plan'] }}</td>
                                <td class="px-4 py-3 text-[#7B7285]">{{ $ws['timezone'] }}</td>
                                <td class="px-4 py-3 text-[#2D2935]">{{ $ws['members_count'] }} anggota • {{ $ws['accounts_count'] }} akun</td>
                                <td class="px-5 py-3 text-right">
                                    <x-ui.status-badge :status="$ws['is_active'] ? 'Aktif' : 'Nonaktif'" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Plan Limits Editor --}}
        <div x-show="adminTab === 'plans'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            @foreach ($plans as $plan)
                <form method="POST" action="{{ route('super-admin.plans.update', $plan['id']) }}" class="sf-card flex flex-col justify-between gap-4 p-4">
                    @csrf
                    @method('PATCH')
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-[#2D2935]">{{ $plan['name'] }}</h3>
                            <span class="text-xs font-bold text-[#8264AD]">{{ $plan['monthly_price'] }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Maks Workspace</label>
                                <input type="number" name="max_workspaces" value="{{ $plan['max_workspaces'] ?? 5 }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Maks Sosmed</label>
                                <input type="number" name="max_social_accounts" value="{{ $plan['max_social_accounts'] }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Maks WordPress</label>
                                <input type="number" name="max_wordpress_sites" value="{{ $plan['max_wordpress_sites'] }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Maks Anggota</label>
                                <input type="number" name="max_members" value="{{ $plan['max_members'] }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Storage (MB)</label>
                                <input type="number" name="max_storage_mb" value="{{ $plan['max_storage_mb'] ?? 20480 }}" class="sf-input text-xs">
                            </div>
                            <div>
                                <label class="text-[11px] text-[#7B7285]">Kredit AI Teks</label>
                                <input type="number" name="max_ai_text_credits" value="{{ $plan['max_ai_text_credits'] }}" class="sf-input text-xs">
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="sf-btn-tonal">Simpan Batas Kuota</button>
                    </div>
                </form>
            @endforeach
        </div>

        {{-- 12 Platform Presets --}}
        <div x-show="adminTab === 'presets'" x-cloak class="space-y-5">
            <div class="sf-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#DED6EC]/70 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-[#2D2935]">Konfigurasi Preset Gambar &amp; Video</h2>
                        <p class="text-xs text-[#7B7285]">Preset tersimpan dinamis di database agar dapat diperbarui tanpa deploy ulang kode.</p>
                    </div>
                    <button type="button" @click="addPresetModal = true" class="sf-btn-primary">+ Tambah Preset</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#F5F3F8] text-[11px] font-semibold uppercase text-[#7B7285]">
                            <tr>
                                <th class="px-5 py-2.5">Platform &amp; Format</th>
                                <th class="px-4 py-2.5">Resolusi</th>
                                <th class="px-4 py-2.5">Rasio</th>
                                <th class="px-4 py-2.5">Jenis &amp; Maks File</th>
                                <th class="px-4 py-2.5">Safe Zone</th>
                                <th class="px-5 py-2.5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DED6EC]/60">
                            @foreach ($presets as $pr)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-[#2D2935]">{{ $pr['platform_label'] }} — {{ $pr['format'] }}</td>
                                    <td class="px-4 py-3 font-mono whitespace-nowrap">{{ $pr['width'] }} × {{ $pr['height'] }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $pr['ratio'] }}</td>
                                    <td class="px-4 py-3 text-[#7B7285] whitespace-nowrap">{{ $pr['media_type'] }} • {{ $pr['max_size'] }}</td>
                                    <td class="px-4 py-3 text-[#7B7285]">{{ $pr['safe_zone'] }}</td>
                                    <td class="px-5 py-3 text-right"><x-ui.status-badge :status="$pr['active'] ? 'Aktif' : 'Nonaktif'" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Otak AI & Kredit --}}
        <div x-show="adminTab === 'ai'" x-cloak class="space-y-5">
            <div class="sf-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#2D2935]">Kebijakan Global Asisten AI Opsional</h2>
                        <p class="text-xs text-[#7B7285]">Bantuan AI bersifat opsional dan tetap berjalan mulus secara manual jika kuota habis.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3 text-xs">
                    <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-3.5">
                        <strong class="block text-[#2D2935]">Bantuan AI Teks</strong>
                        <span class="text-[#7B7285]">Caption sosial media &amp; kerangka artikel WordPress SEO.</span>
                    </div>
                    <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-3.5">
                        <strong class="block text-[#2D2935]">Generate Gambar AI</strong>
                        <span class="text-[#7B7285]">Tercatat di tabel ai_generations &amp; usage_records per workspace.</span>
                    </div>
                    <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-3.5">
                        <strong class="block text-[#2D2935]">Mode Manual Penuh</strong>
                        <span class="text-[#7B7285]">Workspace tetap berfungsi normal 100% tanpa API AI eksternal.</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- System & Cron Logs --}}
        <div x-show="adminTab === 'logs'" x-cloak class="sf-card p-5 space-y-3">
            <h2 class="text-sm font-bold text-[#2D2935]">Log Eksekusi Antrean &amp; Publikasi Database</h2>
            <div class="rounded-xl bg-[#2D2935] p-4 font-mono text-xs text-white/90 space-y-1.5 overflow-x-auto">
                @forelse ($recentLogs as $rlog)
                    <p>
                        <span class="text-[#16A34A]">[{{ $rlog->created_at?->format('Y-m-d H:i:s') }}]</span>
                        <span class="text-[#F59E0B]">[{{ $rlog->scheduledPost?->job_code ?? 'JOB' }}]</span>
                        {{ $rlog->status }} — {{ $rlog->message }}
                    </p>
                @empty
                    <p>Belum ada log eksekusi antrean.</p>
                @endforelse
            </div>
        </div>

        <x-ui.modal name="addPresetModal" title="Tambah Preset Ukuran Platform">
            <form method="POST" action="{{ route('super-admin.presets.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold">Platform</label>
                        <select name="platform" class="sf-input">
                            <option value="instagram">Instagram</option>
                            <option value="facebook">Facebook</option>
                            <option value="tiktok">TikTok</option>
                            <option value="youtube">YouTube</option>
                            <option value="linkedin">LinkedIn</option>
                            <option value="threads">Threads</option>
                            <option value="wordpress">WordPress</option>
                            <option value="whatsapp">WhatsApp</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Nama Format</label>
                        <input type="text" name="format" required placeholder="Carousel Slide" class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Lebar (px)</label>
                        <input type="number" name="width" required value="1080" class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Tinggi (px)</label>
                        <input type="number" name="height" required value="1350" class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Rasio</label>
                        <input type="text" name="ratio" required value="4:5" class="sf-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Maks File (MB)</label>
                        <input type="number" name="max_size_mb" required value="8" class="sf-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Jenis Media</label>
                    <input type="text" name="media_type" required value="Gambar" class="sf-input">
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Catatan Safe Zone</label>
                    <input type="text" name="safe_zone" placeholder="Margin 60px semua sisi" class="sf-input">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addPresetModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary">Simpan Preset</button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts.app>
