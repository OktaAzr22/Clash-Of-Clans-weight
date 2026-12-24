@extends('layouts.app')

@section('title', 'Daftar Akun Clash of Clans')

@push('styles')
<style>
    /* Ubah tombol partial Status War menjadi tombol ikon ringkas di kolom Aksi */
    .war-icon-wrap button {
        width: 2.125rem !important;
        height: 2.125rem !important;
        padding: 0 !important;
        border-radius: 0.5rem !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 0 !important;
        line-height: 0 !important;
        gap: 0 !important;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .war-icon-wrap button svg {
        width: 1rem !important;
        height: 1rem !important;
        flex-shrink: 0 !important;
    }

    .war-icon-wrap button .war-legacy-dot {
        display: none !important;
    }
</style>
@endpush

@section('content')
@php
    $search        = $search ?? '';
    $thFilter      = $thFilter ?? '';
    $availableTh   = $availableTh ?? ($availableThLevels ?? collect());
    $warFilter     = $warFilter ?? 'all';
    $hasFilter     = $search !== '' ? true : (($thFilter !== null && $thFilter !== '') ? true : $warFilter !== 'all');
    $totalAccounts = $accounts->total();
    $shownCount    = $accounts->count();
@endphp

{{-- ================= HERO HEADER ================= --}}
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-slate-900 text-white p-6 sm:p-8 mb-6 shadow-lg shadow-indigo-600/20">
    <div class="pointer-events-none absolute -right-24 -top-24 w-72 h-72 rounded-full bg-amber-400/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-28 -left-16 w-80 h-80 rounded-full bg-indigo-400/25 blur-3xl"></div>

    <div class="relative flex flex-col xl:flex-row xl:items-center justify-between gap-6">
        <div class="min-w-0">
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.15em] text-amber-300 mb-2">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                Manajemen Akun
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                Daftar Akun <span class="text-amber-300">Clash of Clans</span>
            </h1>
            <p class="text-sm text-indigo-100/80 mt-2 max-w-2xl leading-relaxed">
                Kelola seluruh akun yang tersimpan di perangkat lokal. Klik ikon <strong class="text-white">Status War (Ikut War / Cadangan)</strong> pada kolom Aksi untuk menandai roster war.
            </p>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 bg-white/10 backdrop-blur-sm border border-white/15 text-white text-xs font-semibold px-3 py-1.5 rounded-full">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span id="heroTotalAccounts">{{ $totalAccounts }}</span> akun terdaftar
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap shrink-0">
            <a href="{{ route('accounts.defense-gap') }}"
               class="inline-flex items-center gap-1.5 bg-indigo-500/40 hover:bg-indigo-500/60 border border-white/20 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl transition">
                Cek Gap Pertahanan
            </a>
            <a href="{{ route('accounts.create') }}"
               class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/20 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Akun Baru
            </a>
        </div>
    </div>
</div>

{{-- ================= TABLE CARD (TERMASUK LIVE SEARCH & FILTER) ================= --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
    {{-- Card Header + Live Search & Filter --}}
    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Akun Tersimpan</h2>
                <p id="accountsCountText" class="text-xs text-slate-500 dark:text-slate-400">Menampilkan {{ $shownCount }} dari {{ $totalAccounts }} akun</p>
            </div>
        </div>

        {{-- Live Search + Filter TH + Filter Status War --}}
        <form id="accountsLiveFilterForm" method="GET" action="{{ route('accounts.index') }}" data-no-loader
              class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full lg:w-auto">
            <div class="relative flex-1 sm:w-64">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input id="accountSearchInput" type="text" name="search" value="{{ $search }}" autocomplete="off"
                       placeholder="Cari nama akun, #TAG, clan..."
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white pl-8 pr-8 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">

                <button type="button" id="resetFilterBtn" title="Reset pencarian & filter" aria-label="Reset pencarian"
                        class="{{ $hasFilter ? '' : 'hidden' }} absolute right-2 top-1/2 -translate-y-1/2 p-0.5 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Filter Town Hall --}}
            <div class="relative">
                <select id="accountThSelect" name="th"
                        class="appearance-none w-full sm:w-auto rounded-xl border border-slate-300 dark:border-slate-700 pl-3 pr-8 py-2 text-xs sm:text-sm bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition cursor-pointer">
                    <option value="">Semua Town Hall</option>
                    @foreach ($availableTh as $th)
                        <option value="{{ $th }}" @selected((string)$thFilter === (string)$th)>Town Hall {{ $th }}</option>
                    @endforeach
                </select>
                <svg class="absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </div>

            {{-- Filter Status War --}}
            <div class="relative">
                <select id="accountWarSelect" name="war_filter"
                        class="appearance-none w-full sm:w-auto rounded-xl border border-slate-300 dark:border-slate-700 pl-3 pr-8 py-2 text-xs sm:text-sm font-semibold bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition cursor-pointer">
                    <option value="all" @selected($warFilter === 'all')>Semua Status War</option>
                    <option value="roster" @selected($warFilter === 'roster')>Ikut War ({{ $warRosterCount ?? 0 }})</option>
                    <option value="needs_update" @selected($warFilter === 'needs_update')>Perlu Update Mineral ({{ $needsMineralUpdateCount ?? 0 }})</option>
                </select>
                <svg class="absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </div>
        </form>
    </div>

    {{-- Kontainer Tabel yang Diperbarui Otomatis --}}
    <div id="accountsTableContainer">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50/80 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 text-[11px] uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-5 py-3 font-bold">Nama Akun</th>
                        <th class="px-5 py-3 font-bold hidden md:table-cell">Clan</th>
                        <th class="px-5 py-3 font-bold">TH / BH</th>
                        <th class="px-5 py-3 font-bold">
                            <div>Progres Max</div>
                            <div class="text-[9px] font-medium normal-case tracking-normal text-slate-400">Tanpa Wall</div>
                        </th>
                        <th class="px-5 py-3 font-bold hidden lg:table-cell">Status Data</th>
                        <th class="px-5 py-3 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($accounts as $account)
                        @php
                            $isFirstRow  = $loop->first;
                            $isWarRoster = (bool) ($account->is_war_roster ?? false);
                            $maxPct      = $account->max_progress_no_wall;
                        @endphp
                        <tr class="group hover:bg-indigo-100/65 dark:hover:bg-indigo-950/45 transition-colors duration-150">
                            {{-- Nama Akun & Tag --}}
                            <td class="px-5 py-3.5 align-middle">
                                <div class="flex flex-col items-start gap-1 min-w-0">
                                    <span class="font-bold text-slate-900 dark:text-white group-hover:text-indigo-950 dark:group-hover:text-indigo-200 leading-tight truncate max-w-[220px] transition-colors">
                                        {{ $account->name }}
                                    </span>
                                    <button type="button" onclick="copyTag(this, '{{ $account->tag }}')" title="Klik untuk menyalin tag"
                                            class="inline-flex items-center gap-1 font-mono text-[11px] font-semibold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/70 hover:bg-indigo-200/70 border border-indigo-100 dark:border-indigo-800 px-2 py-0.5 rounded-md transition">
                                        <span class="tag-text">{{ $account->tag }}</span>
                                        <svg class="w-3 h-3 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    </button>
                                </div>
                            </td>

                            {{-- Clan & Tag Clan --}}
                            <td class="px-5 py-3.5 align-middle hidden md:table-cell">
                                @if ($account->clan_name)
                                    <div class="flex flex-col items-start gap-0.5 min-w-0">
                                        <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs sm:text-sm leading-tight truncate max-w-[220px]">
                                            {{ $account->clan_name }}
                                        </span>
                                        @if ($account->clan_tag)
                                            <span class="font-mono text-[11px] font-medium text-slate-500 dark:text-slate-400 leading-tight">
                                                {{ $account->clan_tag }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-slate-400 text-xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                        Tanpa Clan
                                    </span>
                                @endif
                            </td>

                            {{-- TH / BH --}}
                            <td class="px-5 py-3.5 align-middle whitespace-nowrap">
                                @if ($account->town_hall_level && $account->builder_hall_level)
                                    <div class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200">
                                        TH {{ $account->town_hall_level }}
                                        <span class="text-slate-300 font-normal mx-1">/</span>
                                        <span class="font-semibold text-slate-600 dark:text-slate-400">BH {{ $account->builder_hall_level }}</span>
                                    </div>
                                @elseif ($account->town_hall_level)
                                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200">TH {{ $account->town_hall_level }}</span>
                                @elseif ($account->builder_hall_level)
                                    <span class="text-xs sm:text-sm font-semibold text-slate-600 dark:text-slate-400">BH {{ $account->builder_hall_level }}</span>
                                @else
                                    <span class="text-slate-400 text-xs">—</span>
                                @endif
                            </td>

                            {{-- Progres Max Akun (Tidak Termasuk Wall) --}}
                            <td class="px-5 py-3.5 align-middle whitespace-nowrap">
                                @if ($maxPct !== null)
                                    @php
                                        $isComplete = $maxPct >= 100;
                                        $barColor = $isComplete
                                            ? 'bg-emerald-500'
                                            : ($maxPct >= 75
                                                ? 'bg-indigo-600'
                                                : ($maxPct >= 45 ? 'bg-amber-500' : 'bg-rose-500'));
                                        $textColor = $isComplete
                                            ? 'text-emerald-700 dark:text-emerald-300'
                                            : ($maxPct >= 75
                                                ? 'text-indigo-700 dark:text-indigo-300'
                                                : ($maxPct >= 45 ? 'text-amber-700 dark:text-amber-300' : 'text-rose-700 dark:text-rose-300'));
                                        $formattedPct = fmod((float) $maxPct, 1.0) === 0.0
                                            ? number_format($maxPct, 0)
                                            : number_format($maxPct, 1);
                                    @endphp
                                    <div class="w-28 sm:w-32" title="{{ number_format($account->max_progress_current) }} / {{ number_format($account->max_progress_target) }} level (tanpa Wall)">
                                        <div class="flex items-baseline justify-between gap-1.5 mb-1">
                                            <span class="text-xs font-extrabold {{ $textColor }}">
                                                {{ $formattedPct }}%
                                            </span>
                                            <span class="font-mono text-[10px] text-slate-400 dark:text-slate-500">
                                                {{ $account->max_progress_current }}/{{ $account->max_progress_target }}
                                            </span>
                                        </div>
                                        <div class="w-full h-1.5 rounded-full bg-slate-200/80 dark:bg-slate-800 overflow-hidden">
                                            <div class="h-full rounded-full {{ $barColor }} transition-all duration-300"
                                                 style="width: {{ min(100, max(0, $maxPct)) }}%"></div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-xs">—</span>
                                @endif
                            </td>

                            {{-- Sync status --}}
                            <td class="px-5 py-3.5 align-middle hidden lg:table-cell">
                                @if ($account->last_synced_at)
                                    <span class="inline-flex items-center gap-1.5 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Tersinkron
                                    </span>
                                    <div class="text-[11px] text-slate-400 mt-1">
                                        {{ $account->items_count }} jenis · {{ $account->last_synced_at->format('d M Y H:i') }}
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Belum Sinkron
                                    </span>
                                    <div class="text-[11px] text-slate-400 mt-1">Menunggu upload JSON</div>
                                @endif
                            </td>

                            {{-- Actions (Hanya Icon + Span Muncul Saat Hover Area Icon) --}}
                            <td class="px-5 py-3.5 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    {{-- Icon Toggle Status War --}}
                                    <div class="war-icon-wrap group/war relative inline-flex items-center justify-center">
                                        @include('accounts.partials.war-roster-toggle', ['account' => $account])
                                        <span class="war-tooltip pointer-events-none absolute {{ $isFirstRow ? 'top-full mt-2' : 'bottom-full mb-2' }} left-1/2 -translate-x-1/2 px-2.5 py-1 rounded-lg bg-slate-900 dark:bg-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 scale-95 group-hover/war:opacity-100 group-hover/war:scale-100 transition-all duration-150 z-30">
                                            <span class="war-tooltip-text">{{ $isWarRoster ? 'Ikut War' : 'Cadangan' }}</span>
                                            <span class="absolute {{ $isFirstRow ? 'bottom-full border-b-slate-900 dark:border-b-slate-700' : 'top-full border-t-slate-900 dark:border-t-slate-700' }} left-1/2 -translate-x-1/2 border-4 border-transparent"></span>
                                        </span>
                                    </div>

                                    {{-- Icon Pertahanan --}}
                                    <div class="group/def relative inline-flex items-center justify-center">
                                        <a href="{{ route('accounts.show', ['account' => $account, 'view' => 'defense']) }}"
                                           aria-label="Pertahanan"
                                           class="w-[2.125rem] h-[2.125rem] inline-flex items-center justify-center bg-amber-50 dark:bg-amber-950/60 hover:bg-amber-100 dark:hover:bg-amber-900/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 rounded-lg transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                            </svg>
                                        </a>
                                        <span class="pointer-events-none absolute {{ $isFirstRow ? 'top-full mt-2' : 'bottom-full mb-2' }} left-1/2 -translate-x-1/2 px-2.5 py-1 rounded-lg bg-slate-900 dark:bg-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 scale-95 group-hover/def:opacity-100 group-hover/def:scale-100 transition-all duration-150 z-30">
                                            Pertahanan
                                            <span class="absolute {{ $isFirstRow ? 'bottom-full border-b-slate-900 dark:border-b-slate-700' : 'top-full border-t-slate-900 dark:border-t-slate-700' }} left-1/2 -translate-x-1/2 border-4 border-transparent"></span>
                                        </span>
                                    </div>

                                    {{-- Icon Detail Progres & Prioritas Upgrade --}}
                                    <div class="group/detail relative inline-flex items-center justify-center">
                                        @if ($account->has_th_standards)
                                            <button type="button"
                                                    onclick="openDetailModal({{ $account->id }})"
                                                    aria-label="Detail Progres & Prioritas"
                                                    class="relative w-[2.125rem] h-[2.125rem] inline-flex items-center justify-center bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 rounded-lg transition cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                                </svg>
                                                @if ($account->priority_count > 0)
                                                    <span class="absolute -top-1.5 -right-1.5 min-w-[1.05rem] h-[1.05rem] px-1 rounded-full bg-indigo-600 text-white text-[9px] font-extrabold flex items-center justify-center shadow-xs">
                                                        {{ $account->priority_count }}
                                                    </span>
                                                @endif
                                            </button>
                                            <span class="pointer-events-none absolute {{ $isFirstRow ? 'top-full mt-2' : 'bottom-full mb-2' }} right-0 px-2.5 py-1 rounded-lg bg-slate-900 dark:bg-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 scale-95 group-hover/detail:opacity-100 group-hover/detail:scale-100 transition-all duration-150 z-30">
                                                Detail & Prioritas{{ $account->priority_count > 0 ? " ({$account->priority_count})" : '' }}
                                                <span class="absolute {{ $isFirstRow ? 'bottom-full border-b-slate-900 dark:border-b-slate-700' : 'top-full border-t-slate-900 dark:border-t-slate-700' }} right-3 border-4 border-transparent"></span>
                                            </span>
                                        @else
                                            <a href="{{ route('th-standards.index', $account->town_hall_level ? ['th' => $account->town_hall_level] : []) }}"
                                               aria-label="Atur Standar TH"
                                               class="w-[2.125rem] h-[2.125rem] inline-flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-amber-700 border border-slate-200 dark:border-slate-700 rounded-lg transition">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                                </svg>
                                            </a>
                                            <span class="pointer-events-none absolute {{ $isFirstRow ? 'top-full mt-2' : 'bottom-full mb-2' }} right-0 px-2.5 py-1 rounded-lg bg-slate-900 dark:bg-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 scale-95 group-hover/detail:opacity-100 group-hover/detail:scale-100 transition-all duration-150 z-30">
                                                Standar TH belum diatur
                                                <span class="absolute {{ $isFirstRow ? 'bottom-full border-b-slate-900 dark:border-b-slate-700' : 'top-full border-t-slate-900 dark:border-t-slate-700' }} right-3 border-4 border-transparent"></span>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16">
                                <div class="flex flex-col items-center gap-3 text-center">
                                    <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </div>
                                    <div>
                                        <div class="text-base font-bold text-slate-800 dark:text-white">
                                            @if ($hasFilter) Tidak ada akun yang cocok @else Belum ada akun terdaftar @endif
                                        </div>
                                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-sm mx-auto">
                                            @if ($hasFilter)
                                                Coba ubah kata kunci pencarian atau tekan ikon X untuk melihat seluruh akun.
                                            @else
                                                Mulai dengan mencari clan melalui API atau mendaftarkan akun secara manual.
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($accounts->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40" data-ajax-pagination>
                {{ $accounts->links() }}
            </div>
        @endif

        <script type="application/json" id="modal-accounts-json">@json($modalData ?? [])</script>
    </div>
</div>

@push('scripts')
<script>
    function copyTag(btn, tag) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(tag).then(() => {
            const label = btn.querySelector('.tag-text');
            if (!label) return;
            const original  = label.textContent;
            const prevBg    = btn.style.backgroundColor;
            const prevColor = btn.style.color;

            label.textContent         = '✓ Tersalin';
            btn.style.backgroundColor = '#d1fae5';
            btn.style.color           = '#065f46';

            setTimeout(() => {
                label.textContent         = original;
                btn.style.backgroundColor = prevBg;
                btn.style.color           = prevColor;
            }, 1100);
        }).catch(() => {});
    }

    function syncWarIconButtons(root = document) {
        const activeIconSvg = `<svg data-war-icon class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
        const benchIconSvg  = `<svg data-war-icon class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;

        root.querySelectorAll('.war-icon-wrap').forEach((wrap) => {
            const btn = wrap.querySelector('button');
            const tooltipText = wrap.querySelector('.war-tooltip-text');
            if (!btn) return;

            const rawText = (btn.textContent || '').trim();
            const isActive = /ikut\s*war/i.test(rawText);
            const label = rawText !== '' ? rawText : (isActive ? 'Ikut War' : 'Cadangan');

            if (tooltipText && tooltipText.textContent !== label) {
                tooltipText.textContent = label;
            }
            btn.setAttribute('aria-label', label);

            // Sembunyikan titik bulat bawaan jika ada agar digantikan ikon SVG
            const dot = btn.querySelector('span:not([data-war-icon])');
            if (dot && !dot.classList.contains('war-legacy-dot')) {
                dot.classList.add('war-legacy-dot');
            }

            const desiredState = isActive ? 'active' : 'bench';
            const existingIcon = btn.querySelector('[data-war-icon]');
            if (!existingIcon || btn.dataset.warIconState !== desiredState) {
                if (existingIcon) existingIcon.remove();
                btn.insertAdjacentHTML('afterbegin', isActive ? activeIconSvg : benchIconSvg);
                btn.dataset.warIconState = desiredState;
            }
        });
    }

    const AccountsLiveFilter = {
        baseUrl: @js(route('accounts.index')),
        debounceTimer: null,
        abortController: null,

        buildUrl(pageUrl = null) {
            const url = new URL(pageUrl || this.baseUrl, window.location.origin);
            const search = (document.getElementById('accountSearchInput')?.value || '').trim();
            const th = document.getElementById('accountThSelect')?.value || '';
            const warFilter = document.getElementById('accountWarSelect')?.value || 'all';

            if (search !== '') {
                url.searchParams.set('search', search);
            } else {
                url.searchParams.delete('search');
            }

            if (th !== '') {
                url.searchParams.set('th', th);
            } else {
                url.searchParams.delete('th');
            }

            if (warFilter !== '' && warFilter !== 'all') {
                url.searchParams.set('war_filter', warFilter);
            } else {
                url.searchParams.delete('war_filter');
            }

            return url.toString();
        },

        toggleResetBtn() {
            const search = (document.getElementById('accountSearchInput')?.value || '').trim();
            const th = document.getElementById('accountThSelect')?.value || '';
            const warFilter = document.getElementById('accountWarSelect')?.value || 'all';
            const resetBtn = document.getElementById('resetFilterBtn');
            if (!resetBtn) return;

            resetBtn.classList.toggle('hidden', search === '' && th === '' && warFilter === 'all');
        },

        async fetchTable(customUrl = null) {
            const targetUrl = this.buildUrl(customUrl);
            const container = document.getElementById('accountsTableContainer');

            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();

            try {
                const response = await fetch(targetUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this.abortController.signal,
                });

                if (!response.ok) return;

                const html = await response.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');

                const newContainer = doc.getElementById('accountsTableContainer');
                const newCountText = doc.getElementById('accountsCountText');

                if (container && newContainer) {
                    container.innerHTML = newContainer.innerHTML;
                    syncWarIconButtons(container);
                }
                if (newCountText) {
                    const currentCount = document.getElementById('accountsCountText');
                    if (currentCount) currentCount.textContent = newCountText.textContent;
                }

                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, '', targetUrl);
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    console.error('Gagal memuat data akun:', err);
                }
            }
        },

        reset() {
            const searchInput = document.getElementById('accountSearchInput');
            const thSelect = document.getElementById('accountThSelect');
            const warSelect = document.getElementById('accountWarSelect');
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            if (thSelect) thSelect.value = '';
            if (warSelect) warSelect.value = 'all';
            this.toggleResetBtn();
            this.fetchTable();
        },

        init() {
            const form = document.getElementById('accountsLiveFilterForm');
            const searchInput = document.getElementById('accountSearchInput');
            const thSelect = document.getElementById('accountThSelect');
            const warSelect = document.getElementById('accountWarSelect');
            const resetBtn = document.getElementById('resetFilterBtn');
            const container = document.getElementById('accountsTableContainer');

            if (form) {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    clearTimeout(this.debounceTimer);
                    this.fetchTable();
                });
            }

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    this.toggleResetBtn();
                    clearTimeout(this.debounceTimer);
                    this.debounceTimer = setTimeout(() => {
                        this.fetchTable();
                    }, 150);
                });

                searchInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && (searchInput.value !== '' || (thSelect && thSelect.value !== '') || (warSelect && warSelect.value !== 'all'))) {
                        e.preventDefault();
                        this.reset();
                    }
                });
            }

            if (thSelect) {
                thSelect.addEventListener('change', () => {
                    this.toggleResetBtn();
                    clearTimeout(this.debounceTimer);
                    this.fetchTable();
                });
            }

            if (warSelect) {
                warSelect.addEventListener('change', () => {
                    this.toggleResetBtn();
                    clearTimeout(this.debounceTimer);
                    this.fetchTable();
                });
            }

            if (resetBtn) {
                resetBtn.addEventListener('click', () => this.reset());
            }

            if (container) {
                container.addEventListener('click', (e) => {
                    const pageLink = e.target.closest('[data-ajax-pagination] a[href]');
                    if (!pageLink) return;
                    e.preventDefault();
                    this.fetchTable(pageLink.href);
                });

                // Sinkronkan ulang ikon & tooltip saat tombol Status War diklik (AJAX toggle)
                const observer = new MutationObserver(() => {
                    syncWarIconButtons(container);
                });
                observer.observe(container, {
                    childList: true,
                    subtree: true,
                    characterData: true,
                });
            }
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        syncWarIconButtons();
        AccountsLiveFilter.init();
    });
</script>
@include('accounts.partials.war-roster-scripts')
@endpush

@include('accounts.partials.max-progress-modal', ['modalData' => $modalData ?? []])
@endsection