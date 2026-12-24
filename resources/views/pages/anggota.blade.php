@extends('layouts.app')

@section('title', 'Anggota')
@section('breadcrumb', 'Anggota')

@php
    // Data contoh: 1 member. Ganti nanti dengan data dari DB/API.
    $members = [
        (object) [
            'name'            => 'ArkaPutra',
            'tag'             => '#ABC123XYZ',
            'role'            => 'Leader',
            'town_hall'       => 15,
            'trophies'        => 5312,
            'donations_given' => 12400,
            'donations_received' => 8200,
            'war_stars'       => 1240,
            'attacks'         => 6,
            'attacks_total'   => 6,
            'avatar_initial'  => 'AP',
            'avatar_gradient' => 'from-amber-400 to-orange-600',
            'show_avatar'     => true,
            'activity'        => 'Aktif',
            'activity_color'  => 'emerald',
            'joined'          => '2 tahun lalu',
            'donation_pct'    => 83,
        ],
    ];

    $selectedClan = request('clan', 'Rimba Senja');
@endphp

@section('content')

<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
            Anggota — {{ $selectedClan }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            {{ count($members) }} dari 50 anggota · {{ 50 - count($members) }} slot tersedia
        </p>
    </div>
    <button onclick="openModal('inviteModal')" class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-4 py-2.5 text-xs font-bold text-ink shadow-lg shadow-amber-500/20 hover:bg-amber-300">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Undang Anggota
    </button>
</div>

{{-- Filter bar (UI only) --}}
<div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="relative flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" id="memberSearch" oninput="filterMembers()" placeholder="Cari nama anggota..." class="w-full rounded-xl border border-white/10 bg-white/[0.04] py-2.5 pl-10 pr-3 text-sm text-white placeholder:text-slate-500 outline-none focus:border-amber-400/40 focus:ring-2 focus:ring-amber-400/20">
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            <button onclick="setRoleFilter('all', this)" data-role-chip class="rounded-lg bg-white/10 px-3 py-2 text-[11px] font-semibold text-white ring-1 ring-inset ring-white/10 transition">Semua</button>
            <button onclick="setRoleFilter('Leader', this)" data-role-chip class="rounded-lg bg-white/[0.03] px-3 py-2 text-[11px] font-semibold text-slate-400 ring-1 ring-inset ring-white/5 transition hover:text-white">Leader</button>
            <button onclick="setRoleFilter('Co-Leader', this)" data-role-chip class="rounded-lg bg-white/[0.03] px-3 py-2 text-[11px] font-semibold text-slate-400 ring-1 ring-inset ring-white/5 transition hover:text-white">Co-Leader</button>
            <button onclick="setRoleFilter('Elder', this)" data-role-chip class="rounded-lg bg-white/[0.03] px-3 py-2 text-[11px] font-semibold text-slate-400 ring-1 ring-inset ring-white/5 transition hover:text-white">Elder</button>
            <button onclick="setRoleFilter('Member', this)" data-role-chip class="rounded-lg bg-white/[0.03] px-3 py-2 text-[11px] font-semibold text-slate-400 ring-1 ring-inset ring-white/5 transition hover:text-white">Member</button>
        </div>
    </div>
</div>

{{-- Tabel --}}
<div class="overflow-hidden rounded-2xl border border-white/10 bg-white/[0.03]">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[820px] text-left">
            <thead>
                <tr class="border-b border-white/5 text-[11px] uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-3 font-semibold">#</th>
                    <th class="px-4 py-3 font-semibold">Pemain</th>
                    <th class="px-4 py-3 font-semibold">Pangkat</th>
                    <th class="px-4 py-3 text-center font-semibold">TH</th>
                    <th class="px-4 py-3 text-right font-semibold">Piala</th>
                    <th class="px-4 py-3 font-semibold">Donasi</th>
                    <th class="px-4 py-3 text-center font-semibold">Serangan</th>
                    <th class="px-6 py-3 text-right font-semibold">Status</th>
                </tr>
            </thead>
            <tbody id="membersBody" class="divide-y divide-white/5 text-sm">
                @foreach($members as $i => $m)
                    @php
                        $rs = [
                            'Leader'    => ['bg'=>'bg-amber-400/10','text'=>'text-amber-300','ring'=>'ring-amber-400/20'],
                            'Co-Leader' => ['bg'=>'bg-violet-400/10','text'=>'text-violet-300','ring'=>'ring-violet-400/20'],
                            'Elder'     => ['bg'=>'bg-sky-400/10','text'=>'text-sky-300','ring'=>'ring-sky-400/20'],
                            'Member'    => ['bg'=>'bg-white/5','text'=>'text-slate-400','ring'=>'ring-white/10'],
                        ][$m->role] ?? ['bg'=>'bg-white/5','text'=>'text-slate-400','ring'=>'ring-white/10'];
                        $dot = $m->activity_color === 'emerald' ? 'bg-emerald-400' : 'bg-slate-500';
                        $txt = $m->activity_color === 'emerald' ? 'text-emerald-400' : 'text-slate-400';
                    @endphp
                    <tr data-role="{{ $m->role }}" data-name="{{ strtolower($m->name) }}"
                        onclick="openDrawer()" class="cursor-pointer transition hover:bg-white/[0.04]">
                        <td class="px-6 py-3.5 text-xs font-medium text-slate-600">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td class="px-4 py-3.5">
                            @if($m->show_avatar)
                                <div class="flex items-center gap-3">
                                    <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gradient-to-br {{ $m->avatar_gradient }} text-[11px] font-bold text-white">{{ $m->avatar_initial }}</div>
                                    <span class="font-medium text-white">{{ $m->name }}</span>
                                </div>
                            @else
                                <div class="flex h-9 items-center"><span class="font-medium text-white">{{ $m->name }}</span></div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="rounded-md {{ $rs['bg'] }} px-2 py-1 text-[11px] font-semibold {{ $rs['text'] }} ring-1 ring-inset {{ $rs['ring'] }}">{{ $m->role }}</span>
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <span class="rounded-md bg-white/5 px-2 py-1 text-[11px] font-bold text-slate-300 ring-1 ring-inset ring-white/10">{{ $m->town_hall }}</span>
                        </td>
                        <td class="px-4 py-3.5 text-right font-medium text-slate-300">{{ number_format($m->trophies, 0, ',', '.') }}</td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-2">
                                <div class="h-1.5 w-16 overflow-hidden rounded-full bg-white/10">
                                    <div class="h-full rounded-full bg-amber-400" style="width: {{ $m->donation_pct }}%"></div>
                                </div>
                                <span class="text-xs text-slate-400">{{ number_format($m->donations_given / 1000, 1) }}k</span>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-center text-xs font-medium text-slate-300">{{ $m->attacks }}/{{ $m->attacks_total }}</td>
                        <td class="px-6 py-3.5 text-right">
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium {{ $txt }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span> {{ $m->activity }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex items-center justify-between border-t border-white/5 px-6 py-4">
        <p class="text-xs text-slate-500">Menampilkan <span id="memberCount" class="font-medium text-slate-300">{{ count($members) }}</span> anggota</p>
    </div>
</div>

@endsection

@push('scripts')
<script>
    let roleFilter = 'all';

    function setRoleFilter(role, btn) {
        roleFilter = role;
        document.querySelectorAll('[data-role-chip]').forEach(b => {
            b.className = 'rounded-lg bg-white/[0.03] px-3 py-2 text-[11px] font-semibold text-slate-400 ring-1 ring-inset ring-white/5 transition hover:text-white';
        });
        btn.className = 'rounded-lg bg-white/10 px-3 py-2 text-[11px] font-semibold text-white ring-1 ring-inset ring-white/10 transition';
        filterMembers();
    }

    function filterMembers() {
        const q = (document.getElementById('memberSearch')?.value || '').toLowerCase();
        let shown = 0;
        document.querySelectorAll('#membersBody tr').forEach(tr => {
            const role = tr.dataset.role;
            const name = tr.dataset.name;
            const okRole = roleFilter === 'all' || role === roleFilter;
            const okSearch = !q || name.includes(q);
            tr.style.display = (okRole && okSearch) ? '' : 'none';
            if (okRole && okSearch) shown++;
        });
        document.getElementById('memberCount').textContent = shown;
    }
</script>
@endpush