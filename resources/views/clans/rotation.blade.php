@extends('layouts.app')

@section('title', 'Monitoring Rotasi 10 Putaran War')

@section('content')
{{-- HERO BANNER --}}
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white p-6 sm:p-8 mb-6 shadow-lg">
    <div class="pointer-events-none absolute -right-24 -top-24 w-72 h-72 rounded-full bg-amber-400/20 blur-3xl"></div>
    <div class="relative flex flex-col xl:flex-row xl:items-center justify-between gap-5">
        <div>
            <div class="flex items-center gap-2 flex-wrap mb-2">
                <span class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.15em] text-amber-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                    Rotasi 10 Putaran Serentak
                </span>
                @if ($activeCycleNumber > 0)
                    <span class="bg-indigo-500/40 border border-indigo-400/40 text-indigo-100 text-[11px] font-extrabold px-2.5 py-0.5 rounded-full">
                        Siklus Aktif #{{ $activeCycleNumber }}
                    </span>
                @endif
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                Monitoring <span class="text-amber-300">{{ $mainClans->count() }} Clan Utama</span> vs <span class="text-indigo-300">{{ $fodderClans->count() }} Clan Tumbal</span>
            </h1>
            <p class="text-sm text-slate-300 mt-1.5 max-w-2xl">
                Satu kali generate untuk memutar 10 Clan Tumbal otomatis ke ke-3 Clan Utama. Saat generate siklus baru, siklus lama otomatis tersimpan rapi di <strong>Arsip Siklus</strong> di bagian bawah.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button"
                    onclick="openModal('clanRolesModal')"
                    class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl transition">
                <span>1. Atur Utama & Tumbal</span>
            </button>

            <button type="button"
                    onclick="openModal('generateRoundsModal')"
                    class="inline-flex items-center gap-2 bg-indigo-500 hover:bg-indigo-400 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl shadow-md transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>2. Generate Siklus #{{ $activeCycleNumber + 1 }}</span>
            </button>

            <form method="POST" action="{{ route('clans.rotation.sync') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs sm:text-sm font-extrabold px-4 py-2.5 rounded-xl shadow-lg shadow-amber-500/20 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>3. Sync War Aktif (API)</span>
                </button>
            </form>
        </div>
    </div>
</div>

@if ($mainClans->isEmpty() || $fodderClans->isEmpty())
    <div class="mb-6 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-6 py-12 text-center flex flex-col items-center justify-center transition-colors">
    <div class="mx-auto mb-4 grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
        </svg>
    </div>

    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">
        Peran Clan Belum Dikonfigurasi
    </h2>

    <p class="mt-1.5 max-w-md text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
        Tentukan terlebih dahulu mana <strong class="font-semibold text-slate-700 dark:text-slate-200">3 Clan Utama</strong> (seperti <em>Rama Streak</em>) dan mana <strong class="font-semibold text-slate-700 dark:text-slate-200">Clan Tumbal</strong> dari daftar clan tersimpan.
    </p>

    <button type="button"
            onclick="openModal('clanRolesModal')"
            class="mt-5 inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold px-4 py-2.5 shadow-xs transition cursor-pointer">
        <span>Atur Sekarang</span>
    </button>
</div>
@elseif ($rotationsByMain->isEmpty())
    <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center mb-6 shadow-sm">
        <h2 class="font-extrabold text-slate-900 text-lg">Jadwal Siklus #1 Belum Digenerate</h2>
        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-lg mx-auto">
            Klik tombol di bawah untuk membagi rotasi <strong>{{ $fodderClans->count() }} Clan Tumbal</strong> secara otomatis ke ke-<strong>{{ $mainClans->count() }} Clan Utama</strong>.
        </p>
        <button type="button"
                onclick="openModal('generateRoundsModal')"
                class="mt-4 inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl shadow-sm transition">
            Generate Siklus #1 Sekarang
        </button>
    </div>
@else
    {{-- KETERANGAN SIMBOL STATUS --}}
    <div class="bg-white rounded-xl border border-slate-200 px-4 py-3 mb-5 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="font-extrabold text-slate-800">
            Siklus Aktif #{{ $activeCycleNumber }}
        </div>
        <div class="flex flex-wrap items-center gap-4 font-semibold">
            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                Jadwal Terkunci (Menunggu Match)
            </span>
            <span class="inline-flex items-center gap-1.5 text-emerald-700">
                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-600 text-white text-[10px] font-black">✓</span>
                Ketemu & Cocok Jadwal
            </span>
            <span class="inline-flex items-center gap-1.5 text-rose-700">
                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-rose-600 text-white text-[10px] font-black">!</span>
                Tidak Match (Ketemu Lawan Berbeda)
            </span>
        </div>
    </div>

    {{-- ================= 3 KOLOM CLAN UTAMA (SIKLUS AKTIF) ================= --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-8">
        @foreach ($mainClans as $main)
            @php
                $slots = $rotationsByMain->get($main->id, collect());
                $activeSlot = $slots->first(fn($s) => !$s->is_verified);
                $clanTeamSize = $slots->first()?->team_size ?? 5;
            @endphp

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                {{-- Header Clan Utama --}}
                <div class="p-4 sm:p-5 bg-gradient-to-r from-slate-900 to-indigo-950 text-white">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-1.5">
                                <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-amber-400 text-slate-950">
                                    Clan Utama #{{ $loop->iteration }}
                                </span>
                                <span class="inline-block text-[11px] font-extrabold px-2.5 py-0.5 rounded-md bg-indigo-500/40 border border-indigo-400/40 text-indigo-100">
                                    Format {{ $clanTeamSize }}v{{ $clanTeamSize }}
                                </span>
                            </div>
                            <h2 class="font-extrabold text-base sm:text-lg text-white truncate">{{ $main->name }}</h2>
                            <div class="font-mono text-xs text-indigo-300 mt-0.5">
                                {{ $main->tag }} • Win Streak: <strong class="text-amber-300">{{ $main->war_win_streak }}</strong>
                            </div>
                        </div>
                    </div>

                    {{-- Highlight Target Putaran Aktif Clan Utama Ini --}}
                    @if ($slots->isNotEmpty())
                        <div class="mt-4 pt-3 border-t border-white/10 flex items-center justify-between text-xs">
                            @if ($activeSlot)
                                <span class="text-slate-300">Target Berikutnya (Putaran #{{ $activeSlot->round_number }}):</span>
                                <span class="font-extrabold text-amber-300">
                                    vs {{ $activeSlot->plannedFodderClan?->short_label ?? $activeSlot->plannedFodderClan?->name }}
                                </span>
                            @else
                                <span class="text-emerald-300 font-bold">✓ Semua {{ $slots->count() }} putaran selesai</span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Daftar 10 Putaran Terkunci --}}
                <div class="p-4 flex-1 space-y-2">
                    @foreach ($slots as $slot)
                        @php
                            $isCurrentTarget = $activeSlot && $activeSlot->id === $slot->id;
                            $isMatched = $slot->is_verified && $slot->match_status === 'matched';
                            $isMismatched = $slot->is_verified && $slot->match_status === 'mismatched';
                        @endphp

                        <div class="p-3 rounded-xl border transition
                                    {{ $isMatched
                                        ? 'bg-emerald-50/70 border-emerald-300'
                                        : ($isMismatched
                                            ? 'bg-rose-50/80 border-rose-300'
                                            : ($isCurrentTarget
                                                ? 'bg-indigo-50/60 border-indigo-300 ring-1 ring-indigo-300'
                                                : 'bg-slate-50/60 border-slate-200')) }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-[11px] font-extrabold px-2 py-0.5 rounded {{ $isCurrentTarget ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-700' }}">
                                            #{{ $slot->round_number }}
                                        </span>
                                        @if ($slot->war_date)
                                            <span class="text-[11px] font-medium text-slate-500">
                                                {{ $slot->war_date->format('d M Y') }} • {{ $slot->team_size }}v{{ $slot->team_size }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-1.5 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" title="Jadwal terkunci">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                        </svg>
                                        <span class="font-extrabold text-xs sm:text-sm text-slate-900 truncate">
                                            vs {{ $slot->plannedFodderClan?->display_label ?? '-' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if ($isMatched)
                                        <span class="inline-flex items-center gap-1 bg-emerald-600 text-white text-[11px] font-extrabold px-2.5 py-1 rounded-lg shadow-sm" title="Ketemu sesuai jadwal">
                                            ✓ Match
                                        </span>
                                    @elseif ($isMismatched)
                                        <span class="inline-flex items-center gap-1 bg-rose-600 text-white text-[11px] font-extrabold px-2.5 py-1 rounded-lg shadow-sm" title="Lawan yang ketemu tidak sesuai jadwal">
                                            !? Tidak Match
                                        </span>
                                    @else
                                        <span class="text-[11px] font-semibold text-slate-400 px-1.5">
                                            Menunggu
                                        </span>
                                    @endif

                                    <form method="POST" action="{{ route('clans.rotation.verify', $slot) }}">
                                        @csrf
                                        <button type="submit"
                                                title="{{ $slot->is_verified ? 'Reset status putaran ini' : 'Tandai sudah ketemu (✓)' }}"
                                                class="w-7 h-7 rounded-lg border flex items-center justify-center text-xs font-black transition
                                                       {{ $slot->is_verified
                                                            ? 'bg-white border-slate-300 text-slate-500 hover:text-rose-600 hover:border-rose-300'
                                                            : 'bg-white border-slate-300 text-slate-400 hover:border-emerald-500 hover:text-emerald-600' }}">
                                            {!! $slot->is_verified ? '↺' : '✓' !!}
                                        </button>
                                    </form>
                                </div>
                            </div>

                            @if ($isMismatched)
                                <div class="mt-2 pt-2 border-t border-rose-200 text-[11px] text-rose-800 flex items-center justify-between gap-2">
                                    <span>
                                        <strong>!? Ketemu lawan lain:</strong>
                                        {{ $slot->fodderClan?->display_label ?? $slot->opponent_name }}
                                    </span>
                                    @if ($slot->main_stars !== null)
                                        <span class="font-extrabold shrink-0">★ {{ $slot->main_stars }} - {{ $slot->opponent_stars }}</span>
                                    @endif
                                </div>
                            @elseif ($isMatched && $slot->main_stars !== null)
                                <div class="mt-2 pt-1.5 border-t border-emerald-200/80 text-[11px] text-emerald-800 flex items-center justify-between">
                                    <span>{{ $slot->status === 'warEnded' ? 'War Selesai' : ($slot->status === 'inWar' ? 'Battle Day' : 'Preparation') }}</span>
                                    <span class="font-extrabold">★ {{ $slot->main_stars }} - {{ $slot->opponent_stars }}</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- ================= ARSIP SIKLUS SEBELUMNYA ================= --}}
@if ($archivedCycles->isNotEmpty())
    <div class="mt-8">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 flex items-center gap-2">
                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                </svg>
                <span>Arsip Siklus Sebelumnya ({{ $archivedCycles->count() }} Siklus)</span>
            </h2>
            <span class="text-xs text-slate-500">Klik kartu siklus untuk melihat riwayat lawan & tanggal</span>
        </div>

        <div class="space-y-4">
            @foreach ($archivedCycles as $cycleNum => $cycleRows)
                @php
                    $firstDate = $cycleRows->min('war_date');
                    $lastDate = $cycleRows->max('war_date');
                    $doneCount = $cycleRows->where('is_verified', true)->count();
                    $totalCount = $cycleRows->count();
                    $rowsByMain = $cycleRows->groupBy('main_clan_id');
                @endphp

                <details @if ($loop->first) open @endif class="group/arch bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <summary class="list-none [&::-webkit-details-marker]:hidden cursor-pointer select-none px-5 py-4 bg-slate-50 hover:bg-slate-100/80 border-b border-slate-200 transition flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 flex-wrap">
                            <span class="bg-slate-900 text-white text-xs font-extrabold px-3 py-1 rounded-lg">
                                Siklus #{{ $cycleNum }}
                            </span>
                            @if ($firstDate && $lastDate)
                                <span class="text-xs font-semibold text-slate-600">
                                    {{ \Carbon\Carbon::parse($firstDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($lastDate)->format('d M Y') }}
                                </span>
                            @endif
                            <span class="bg-emerald-100 text-emerald-800 text-xs font-extrabold px-2.5 py-0.5 rounded-full">
                                {{ $doneCount }}/{{ $totalCount }} Done
                            </span>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST"
                                  action="{{ route('clans.rotation.destroy-cycle', $cycleNum) }}"
                                  onsubmit="return confirm('Hapus arsip Siklus #{{ $cycleNum }} secara permanen?')"
                                  onclick="event.stopPropagation()">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="text-[11px] font-semibold text-slate-400 hover:text-rose-600 px-2 py-1 rounded transition">
                                    Hapus Arsip
                                </button>
                            </form>

                            <span class="p-1.5 rounded-lg bg-white border border-slate-200 text-slate-500">
                                <svg class="w-4 h-4 transition-transform duration-200 group-open/arch:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </span>
                        </div>
                    </summary>

                    {{-- Daftar Ringkas Arsip per Clan Utama --}}
                    <div class="p-5 grid grid-cols-1 lg:grid-cols-3 gap-4">
                        @foreach ($mainClans as $main)
                            @php
                                $mRows = $rowsByMain->get($main->id, collect())->sortBy('round_number');
                            @endphp
                            @if ($mRows->isNotEmpty())
                                <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50/40">
                                    <div class="px-3.5 py-2.5 bg-slate-100 border-b border-slate-200 flex items-center justify-between">
                                        <span class="font-extrabold text-xs text-slate-900 truncate">{{ $main->name }}</span>
                                        <span class="text-[11px] font-bold text-slate-500">
                                            {{ $mRows->first()->team_size }}v{{ $mRows->first()->team_size }}
                                        </span>
                                    </div>

                                    <ul class="divide-y divide-slate-200/80 text-xs">
                                        @foreach ($mRows as $r)
                                            @php
                                                $actualOpponent = $r->fodderClan?->short_label
                                                    ?? $r->fodderClan?->name
                                                    ?? $r->plannedFodderClan?->short_label
                                                    ?? $r->plannedFodderClan?->name
                                                    ?? '-';
                                            @endphp
                                            <li class="px-3.5 py-2 flex items-center justify-between gap-2 bg-white">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-slate-800 truncate">
                                                        <span class="text-slate-400 font-mono mr-1">#{{ $r->round_number }}</span>
                                                        {{ $main->name }} vs {{ $actualOpponent }}
                                                    </div>
                                                    <div class="text-[11px] text-slate-500">
                                                        {{ $r->war_date ? $r->war_date->format('d M Y') : '-' }}
                                                        @if ($r->main_stars !== null)
                                                            • <strong class="text-slate-700">★ {{ $r->main_stars }}-{{ $r->opponent_stars }}</strong>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="shrink-0">
                                                    @if ($r->is_verified && $r->match_status === 'matched')
                                                        <span class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-800 text-[11px] font-extrabold px-2 py-0.5 rounded-md">
                                                            ✓ Done
                                                        </span>
                                                    @elseif ($r->is_verified && $r->match_status === 'mismatched')
                                                        <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-800 text-[11px] font-extrabold px-2 py-0.5 rounded-md">
                                                            !? Done
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center bg-slate-100 text-slate-500 text-[11px] font-semibold px-2 py-0.5 rounded-md">
                                                            Lewat
                                                        </span>
                                                    @endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </details>
            @endforeach
        </div>
    </div>
@endif
@endsection

@push('modals')
{{-- Modal 1: Atur Clan Utama & Clan Tumbal --}}
<x-modal id="clanRolesModal"
         title="Atur Clan Utama & Clan Tumbal"
         subtitle="Tentukan peran clan yang sudah tersimpan di database."
         size="lg">

    @if ($allClans->isEmpty())
        <div class="my-2 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40 px-6 py-10 text-center flex flex-col items-center justify-center">
            <div class="mx-auto mb-3.5 grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                </svg>
            </div>

            <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                Belum Ada Clan Tersimpan
            </h3>

            <p class="mt-1 max-w-md text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                Database clan masih kosong. Silakan cari dan simpan <strong class="font-semibold text-slate-700 dark:text-slate-200">#TAG</strong> clan terlebih dahulu sebelum mengatur peran rotasi.
            </p>

            <a href="{{ route('clans.index') }}"
               class="mt-5 inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold px-4 py-2.5 shadow-xs transition">
                <span>+ Tambah / Impor Clan</span>
            </a>
        </div>
    @else
        <form id="formClanRoles" method="POST" action="{{ route('clans.rotation.roles') }}" class="max-h-[65vh] overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-800">
            @csrf
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 sticky top-0 z-10">
                    <tr>
                        <th class="px-4 py-2.5">Nama Clan</th>
                        <th class="px-4 py-2.5 w-44">Peran Rotasi</th>
                        <th class="px-4 py-2.5 w-44">Label Pendek</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @foreach ($allClans as $c)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $c->name }}</div>
                                <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $c->tag }}</div>
                            </td>
                            <td class="px-4 py-2.5">
                                <select name="roles[{{ $c->id }}]"
                                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="general" @selected($c->clan_role === 'general')>Umum (Tidak Ikut)</option>
                                    <option value="main" @selected($c->clan_role === 'main')>Clan Utama (Streak)</option>
                                    <option value="fodder" @selected($c->clan_role === 'fodder')>Clan Tumbal</option>
                                </select>
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="text"
                                       name="labels[{{ $c->id }}]"
                                       value="{{ $c->short_label }}"
                                       placeholder="Misal: Tumbal 01"
                                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </form>
    @endif

    <x-slot:footer>
        @if ($allClans->isEmpty())
            <button type="button"
                    onclick="closeModal('clanRolesModal')"
                    class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                Tutup
            </button>
        @else
            <button type="button"
                    onclick="closeModal('clanRolesModal')"
                    class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                Batal
            </button>
            <button type="submit"
                    form="formClanRoles"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2 rounded-lg shadow-xs transition cursor-pointer">
                Simpan Peran
            </button>
        @endif
    </x-slot:footer>
</x-modal>


{{-- Modal 2: Generate Siklus Baru (Dengan Pengaman Siklus Belum Selesai) --}}
<x-modal id="generateRoundsModal"
         title="{{ $activeCycleUnfinished > 0 ? 'Konfirmasi Buat Siklus Baru' : 'Generate Siklus #' . ($activeCycleNumber + 1) . ' (10 Putaran)' }}"
         subtitle="10 Clan Tumbal otomatis berotasi dengan jarak 1 clan tumbal antar Clan Utama."
         size="md">
    <form id="formGenerateRounds"
          method="POST"
          action="{{ route('clans.rotation.generate') }}"
          onsubmit="return GenerateSafety.confirmSubmit(this)"
          class="space-y-4">
        @csrf

        {{-- Peringatan Jika Siklus Aktif Belum Selesai --}}
        @if ($activeCycleNumber > 0 && $activeCycleUnfinished > 0)
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-3.5 space-y-2.5">
                <div class="flex items-start gap-2.5">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-500 text-slate-950 text-xs font-black">
                        !
                    </span>
                    <div class="text-xs text-amber-950">
                        <div class="font-extrabold">
                            Siklus #{{ $activeCycleNumber }} Belum Selesai ({{ $activeCycleDone }}/{{ $activeCycleTotal }} selesai)
                        </div>
                        <p class="mt-0.5 text-amber-900">
                            Masih ada <strong>{{ $activeCycleUnfinished }} putaran</strong> berstatus <em>Menunggu</em>. Pilih tindakan untuk Siklus #{{ $activeCycleNumber }} sebelum membuat jadwal baru:
                        </p>
                    </div>
                </div>

                <div class="space-y-2 pt-1">
                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg border border-amber-200 bg-white cursor-pointer hover:border-indigo-400 transition">
                        <input type="radio"
                               name="unfinished_action"
                               value="archive"
                               checked
                               class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                        <div class="text-xs">
                            <div class="font-bold text-slate-900">
                                Arsipkan Siklus #{{ $activeCycleNumber }} & Buat Siklus #{{ $activeCycleNumber + 1 }}
                            </div>
                            <div class="text-[11px] text-slate-500">
                                Siklus #{{ $activeCycleNumber }} dianggap selesai dan disimpan ke Arsip Siklus Sebelumnya.
                            </div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg border border-amber-200 bg-white cursor-pointer hover:border-rose-400 transition">
                        <input type="radio"
                               name="unfinished_action"
                               value="delete"
                               class="mt-0.5 text-rose-600 focus:ring-rose-500">
                        <div class="text-xs">
                            <div class="font-bold text-rose-700">
                                Hapus Siklus #{{ $activeCycleNumber }} & Buat Ulang
                            </div>
                            <div class="text-[11px] text-slate-500">
                                Seluruh jadwal Siklus #{{ $activeCycleNumber }} yang belum selesai dihapus permanen.
                            </div>
                        </div>
                    </label>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Mulai Putaran #1</label>
                <input type="date"
                       name="start_date"
                       value="{{ $today->toDateString() }}"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jarak Antar Putaran</label>
                <select name="interval_days" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="2" selected>Setiap 2 Hari (1 Cycle War)</option>
                    <option value="1">Setiap 1 Hari (Harian)</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                Jumlah War (Format) Tiap Clan Utama
            </label>
            <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                @foreach ($mainClans as $mIdx => $main)
                    @php
                        $selectedSize = $defaultTeamSizes[$main->id] ?? 5;
                        $startFodder = $fodderClans->isNotEmpty()
                            ? $fodderClans[($mIdx * 2) % $fodderClans->count()]
                            : null;
                    @endphp
                    <div class="flex items-center justify-between gap-3 bg-white px-3 py-2 rounded-lg border border-slate-200">
                        <div class="min-w-0">
                            <div class="font-bold text-xs text-slate-900 truncate">
                                #{{ $loop->iteration }} {{ $main->name }}
                            </div>
                            <div class="text-[10px] text-indigo-600 font-semibold truncate">
                                Mulai Putaran #1: vs {{ $startFodder?->short_label ?? $startFodder?->name ?? '-' }}
                            </div>
                        </div>

                        <select name="team_sizes[{{ $main->id }}]"
                                class="w-28 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-extrabold text-indigo-700 bg-white shrink-0">
                            @foreach ([5, 10, 15, 20] as $sz)
                                <option value="{{ $sz }}" @selected($selectedSize === $sz)>{{ $sz }}v{{ $sz }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($activeCycleNumber > 0 && $activeCycleUnfinished === 0)
            <p class="text-[11px] text-emerald-900 bg-emerald-50 border border-emerald-200 rounded-lg p-2.5 leading-relaxed">
                <strong>Siklus #{{ $activeCycleNumber }} Sudah Selesai:</strong> Siklus #{{ $activeCycleNumber }} otomatis dipindahkan ke <strong>Arsip Siklus Sebelumnya</strong> saat Siklus #{{ $activeCycleNumber + 1 }} dibuat.
            </p>
        @endif
    </form>

    <x-slot:footer>
        <button type="button" onclick="closeModal('generateRoundsModal')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700">
            Batal
        </button>
        <button type="submit" form="formGenerateRounds" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2 rounded-lg">
            Proses Generate Jadwal
        </button>
    </x-slot:footer>
</x-modal>
@endpush

@push('scripts')
<script>
const GenerateSafety = {
    confirmSubmit(form) {
        const selectedAction = form.querySelector('input[name="unfinished_action"]:checked');
        if (!selectedAction) {
            return true;
        }

        if (selectedAction.value === 'delete') {
            return confirm('Yakin ingin MENGHAPUS permanen Siklus #{{ $activeCycleNumber }} yang belum selesai dan menggantinya dengan jadwal baru?');
        }

        return confirm('Siklus #{{ $activeCycleNumber }} belum selesai. Yakin ingin mengarsipkannya (dianggap selesai) dan membuat Siklus #{{ $activeCycleNumber + 1 }}?');
    }
};
</script>
@endpush