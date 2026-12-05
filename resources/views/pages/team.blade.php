<x-layouts.app
    title="Team &amp; Role"
    subtitle="Undang anggota tim ke workspace dan atur batas izin masing-masing peran."
    active="team"
>
    <div x-data="{ inviteModal: false }" class="space-y-5">
        @php
            $canManage = $canManageTeam ?? true;
        @endphp
        <div class="sf-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-bold text-[#2D2935]">{{ $membersCount }} Anggota Aktif • {{ $invitationsCount }} Undangan Tertunda (Kuota {{ $planName }}: {{ $membersLimit }} Anggota)</p>
                <p class="text-xs text-[#7B7285]">Setiap anggota hanya dapat melihat dan melakukan hal sesuai peran yang Anda pilih di workspace ini.</p>
            </div>
            @if ($canManage)
                <button type="button" @click="inviteModal = true" class="sf-btn-primary self-start sm:self-auto">+ Undang Anggota</button>
            @else
                <span class="rounded-lg bg-[#EFEBF6] px-3 py-1.5 text-xs font-semibold text-[#5B4082]">Peran Anda: {{ $currentWorkspaceRole ?? 'Anggota' }}</span>
            @endif
        </div>

        {{-- Members Table --}}
        <div class="sf-card overflow-hidden">
            <div class="border-b border-[#DED6EC]/70 px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#2D2935]">Anggota Workspace</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F5F3F8] text-[11px] font-semibold uppercase text-[#7B7285]">
                        <tr>
                            <th class="px-5 py-2.5">Anggota</th>
                            <th class="px-4 py-2.5">Peran (Role)</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Aktivitas Terakhir</th>
                            <th class="px-5 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DED6EC]/60">
                        @foreach ($members as $m)
                            <tr class="hover:bg-[#F5F3F8]/40">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#EFEBF6] text-xs font-bold text-[#5B4082]">{{ $m['initials'] }}</span>
                                        <div>
                                            <p class="font-bold text-[#2D2935]">{{ $m['name'] }}</p>
                                            <p class="text-[11px] text-[#7B7285]">{{ $m['email'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($m['role'] === 'Super Admin' && auth()->user()?->isSuperAdmin())
                                        <span class="rounded-md bg-[#8264AD] px-2.5 py-1 text-[11px] font-semibold text-white">Super Admin (Owner)</span>
                                    @elseif (in_array($m['role'], ['Super Admin', 'Workspace Owner'], true))
                                        <span class="rounded-md bg-[#8264AD] px-2.5 py-1 text-[11px] font-semibold text-white">Pemilik Workspace (Owner)</span>
                                    @elseif (! $canManage)
                                        <span class="rounded-md bg-[#F5F3F8] px-2.5 py-1 text-[11px] font-semibold text-[#2D2935]">{{ $m['role'] }}</span>
                                    @else
                                        <form method="POST" action="{{ $m['update_url'] }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="role" onchange="this.form.submit()" class="sf-input w-auto py-1 text-xs">
                                                @foreach (['Admin', 'Editor', 'Publisher', 'Viewer'] as $r)
                                                    <option value="{{ $r }}" @selected($m['role'] === $r)>{{ $r }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap"><x-ui.status-badge :status="$m['status']" /></td>
                                <td class="px-4 py-3 whitespace-nowrap text-[#7B7285]">{{ $m['last_active'] }}</td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    @if (! in_array($m['role'], ['Super Admin', 'Workspace Owner'], true) && $canManage)
                                        <form method="POST" action="{{ $m['destroy_url'] }}" onsubmit="return confirm('Hapus {{ $m['name'] }} dari workspace?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-[#DC2626] hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    @elseif (in_array($m['role'], ['Super Admin', 'Workspace Owner'], true))
                                        <span class="text-[11px] text-[#7B7285]">Pemilik</span>
                                    @else
                                        <span class="text-[11px] text-[#7B7285]">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pending Invitations & RBAC Matrix --}}
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            <div class="sf-card p-5 xl:col-span-5 space-y-3">
                <h2 class="text-sm font-bold text-[#2D2935]">Undangan Tertunda</h2>
                @forelse ($invitations as $inv)
                    <div class="rounded-xl border border-[#DED6EC] bg-[#F5F3F8]/60 p-3.5 text-xs space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="break-all font-bold text-[#2D2935]">{{ $inv['email'] }}</span>
                            <x-ui.status-badge :status="$inv['status']" />
                        </div>
                        <p class="text-[#7B7285]">Peran: <strong class="text-[#5B4082]">{{ $inv['role'] }}</strong> • Kedaluwarsa {{ $inv['expires_at'] }}</p>
                        @if ($canManage && ! empty($inv['accept_url']) && $inv['status'] === 'Menunggu Konfirmasi')
                            <code class="block truncate rounded-lg border border-[#DED6EC] bg-white px-2.5 py-1 font-mono text-[10px] text-[#5B4082]">{{ $inv['accept_url'] }}</code>
                        @endif
                        <div class="flex items-center gap-2.5">
                            @if ($canManage && ! empty($inv['accept_url']) && $inv['status'] === 'Menunggu Konfirmasi')
                                <button type="button" @click="navigator.clipboard?.writeText(@js($inv['accept_url'])); showToast('Tautan undangan disalin ke clipboard.')" class="sf-btn-sm">Salin Link Undangan</button>
                            @else
                                <button type="button" @click="showToast('Status undangan: {{ $inv['status'] }} ({{ $inv['expires_at'] }}).')" class="sf-btn-sm">{{ $inv['status'] }}</button>
                            @endif
                            @if ($canManage)
                                <form method="POST" action="{{ $inv['destroy_url'] }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] font-semibold text-[#DC2626] hover:underline cursor-pointer">Batalkan</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[#7B7285]">Tidak ada undangan tertunda saat ini.</p>
                @endforelse
            </div>

            <div class="sf-card p-5 xl:col-span-7 space-y-3">
                <h2 class="text-sm font-bold text-[#2D2935]">Matriks Hak Akses Role</h2>
                <div class="space-y-2.5">
                    @foreach ($roleMatrix as $rm)
                        <div class="rounded-xl border border-[#DED6EC]/80 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[#5B4082]">{{ $rm['role'] }}</span>
                                <span class="text-[11px] text-[#7B7285]">{{ $rm['desc'] }}</span>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($rm['perms'] as $perm)
                                    <span class="rounded-md bg-[#F5F3F8] px-2 py-0.5 text-[11px] font-medium text-[#2D2935]">✓ {{ $perm }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <x-ui.modal name="inviteModal" title="Undang Anggota ke Workspace">
            <form method="POST" action="{{ route('team.invitations.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Alamat Email Anggota</label>
                    <input type="email" name="email" required placeholder="nama@timanda.id" class="sf-input">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#2D2935]">Pilih Peran (Role)</label>
                    <select name="role" class="sf-input">
                        <option value="Admin">Admin — Kelola anggota, akun sosmed, &amp; konten</option>
                        <option value="Editor" selected>Editor — Buat &amp; edit draf konten tanpa langsung terbit</option>
                        <option value="Publisher">Publisher — Jadwalkan &amp; terbitkan konten yang siap</option>
                        <option value="Viewer">Viewer — Hanya melihat kalender &amp; laporan</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="inviteModal = false" class="sf-btn-outline">Batal</button>
                    <button type="submit" class="sf-btn-primary">Kirim Undangan</button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts.app>
