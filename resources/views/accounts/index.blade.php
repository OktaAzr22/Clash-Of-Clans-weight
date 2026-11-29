@extends('layouts.app')

@section('title', 'Daftar Akun Clash of Clans')

@section('content')
@php
    $warFilter     = $warFilter ?? 'all';
    $hasFilter     = $search !== '' || ($thFilter !== null && $thFilter !== '') || $warFilter !== 'all';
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
                Kelola seluruh akun yang tersimpan di perangkat lokal. Klik tombol <strong class="text-white">Ikut War / Cadangan</strong> pada kolom Status War untuk menandai roster war.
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
            <button type="button" onclick="SyncJsonModal.open()"
                    class="inline-flex items-center gap-2 bg-white text-slate-900 hover:bg-slate-100 active:scale-[0.98] text-sm font-bold px-4 py-2.5 rounded-xl transition shadow-sm cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Sync JSON
            </button>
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
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input id="accountSearchInput" type="text" name="search" value="{{ $search }}" autocomplete="off"
                       placeholder="Cari nama akun, #TAG, clan..."
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white pl-9 pr-9 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">

                <button type="button" id="resetFilterBtn" title="Reset pencarian & filter" aria-label="Reset pencarian"
                        class="{{ $hasFilter ? '' : 'hidden' }} absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>

                <svg id="accountSearchSpinner" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 animate-spin text-indigo-600 pointer-events-none" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
                </svg>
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

    {{-- Kontainer Tabel yang Diperbarui Otomatis via AJAX --}}
    <div id="accountsTableContainer" class="transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50/70 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 text-[11px] uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-5 py-3 font-bold">Nama Akun</th>
                        <th class="px-5 py-3 font-bold hidden md:table-cell">Clan</th>
                        <th class="px-5 py-3 font-bold">TH / BH</th>
                        <th class="px-5 py-3 font-bold">Status War</th>
                        <th class="px-5 py-3 font-bold hidden lg:table-cell">Status Data</th>
                        <th class="px-5 py-3 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($accounts as $account)
                        <tr class="group hover:bg-indigo-50/40 dark:hover:bg-slate-800/40 transition-colors">
                            {{-- Nama Akun & Tag --}}
                            <td class="px-5 py-3.5 align-middle">
                                <div class="flex flex-col items-start gap-1 min-w-0">
                                    <span class="font-bold text-slate-900 dark:text-white leading-tight truncate max-w-[220px]">{{ $account->name }}</span>
                                    <button type="button" onclick="copyTag(this, '{{ $account->tag }}')" title="Klik untuk menyalin tag"
                                            class="inline-flex items-center gap-1 font-mono text-[11px] font-semibold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/70 hover:bg-indigo-100 border border-indigo-100 dark:border-indigo-800 px-2 py-0.5 rounded-md transition">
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

                            {{-- Toggle Status War (Ikut War / Cadangan) --}}
                            <td class="px-5 py-3.5 align-middle">
                                @include('accounts.partials.war-roster-toggle', ['account' => $account])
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

                            {{-- Actions --}}
                            <td class="px-5 py-3.5 align-middle text-right whitespace-nowrap">
                                <a href="{{ route('accounts.show', ['account' => $account, 'view' => 'defense']) }}"
                                   class="inline-flex items-center gap-1.5 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                    <span>Pertahanan</span>
                                </a>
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

            if (search !== '' || th !== '' || warFilter !== 'all') {
                resetBtn.classList.remove('hidden');
            } else {
                resetBtn.classList.add('hidden');
            }
        },

        async fetchTable(customUrl = null) {
            const targetUrl = this.buildUrl(customUrl);
            const container = document.getElementById('accountsTableContainer');
            const spinner = document.getElementById('accountSearchSpinner');
            const resetBtn = document.getElementById('resetFilterBtn');

            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();

            if (resetBtn) resetBtn.classList.add('hidden');
            if (spinner) spinner.classList.remove('hidden');
            if (container) container.classList.add('opacity-60');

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
            } finally {
                if (spinner) spinner.classList.add('hidden');
                if (container) container.classList.remove('opacity-60');
                this.toggleResetBtn();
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
                    }, 280);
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
            }
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        AccountsLiveFilter.init();
    });
</script>
@include('accounts.partials.war-roster-scripts')
@endpush
@endsection