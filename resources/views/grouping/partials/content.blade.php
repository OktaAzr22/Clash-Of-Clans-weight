@php
    $isModeThOnly       = $mode === 'th_only';
    $isModeMaxDefense   = $mode === 'th_and_max_defense';
    $isModeIdentical    = $mode === 'th_and_defense';
    $totalMode1Groups   = $isModeThOnly ? $thGroups->count() : 0;
    $totalDefenseGroups = !$isModeThOnly && $defenseGroupingResult ? $defenseGroupingResult['groups']->count() : 0;
    $unsynced           = collect($unsyncedAccounts ?? ($defenseGroupingResult['unsynced_accounts'] ?? []));
    $hasFilter          = ($thFilter !== null && $thFilter !== '')
                          ? true
                          : (!$isModeThOnly && $subCategorySlug !== 'all_defense');

    $modeLabel = match ($mode) {
        'th_only' => 'TH Sama',
        'th_and_max_defense' => 'TH + Pertahanan Sama (Lv Tertinggi)',
        default => 'TH + Pertahanan Identik',
    };
@endphp

{{-- ================= HERO BANNER ================= --}}
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-slate-900 text-white p-6 sm:p-8 mb-6 shadow-lg shadow-indigo-600/20">
    <div class="pointer-events-none absolute -right-24 -top-24 w-72 h-72 rounded-full bg-amber-400/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-28 -left-16 w-80 h-80 rounded-full bg-indigo-400/25 blur-3xl"></div>

    <div class="relative flex flex-col xl:flex-row xl:items-center justify-between gap-6">
        <div class="min-w-0">
            @if ($unsynced->isNotEmpty())
                <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.15em] text-amber-300 mb-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                    Akun Belum Tersinkronisasi
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                    <span class="text-amber-300">{{ $unsynced->count() }} Akun</span> Belum Tersinkronisasi
                </h1>
                <p class="text-sm text-indigo-100/85 mt-2 max-w-2xl leading-relaxed">
                    Akun berikut belum diunggah data JSON-nya sehingga belum ikut dikelompokkan berdasarkan pertahanan.
                </p>
            @else
                <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.15em] text-emerald-300 mb-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    Semua Akun Tersinkronisasi
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                    Kelompokkan <span class="text-amber-300">Akun</span> Secara Cerdas
                </h1>
                <p class="text-sm text-indigo-100/85 mt-2 max-w-2xl leading-relaxed">
                    Seluruh akun terdaftar sudah memiliki data JSON dan siap dikelompokkan berdasarkan Town Hall maupun komposisi pertahanan.
                </p>
            @endif

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 bg-white/10 border border-white/15 text-white text-xs font-semibold px-3 py-1.5 rounded-full">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    {{ $isModeThOnly ? $totalMode1Groups : $totalDefenseGroups }} grup ditemukan
                </span>
                <span class="inline-flex items-center gap-1.5 bg-white/10 border border-white/15 text-white text-xs font-semibold px-3 py-1.5 rounded-full">
                    <span class="w-1.5 h-1.5 rounded-full {{ $isModeThOnly ? 'bg-indigo-300' : ($isModeMaxDefense ? 'bg-emerald-400' : 'bg-amber-400') }}"></span>
                    Mode: {{ $modeLabel }}
                </span>
                @if ($hasFilter)
                    <span class="inline-flex items-center gap-1.5 bg-amber-400/20 border border-amber-300/40 text-amber-100 text-xs font-semibold px-3 py-1.5 rounded-full">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        Filter aktif
                    </span>
                @endif
            </div>
        </div>

        @if ($unsynced->isNotEmpty())
            <div class="shrink-0">
                <button type="button"
                        onclick="SyncJsonModal.open()"
                        class="inline-flex items-center gap-2 bg-amber-400 hover:bg-amber-300 active:scale-[0.98] text-slate-950 text-sm font-extrabold px-5 py-3 rounded-xl shadow-lg shadow-amber-500/20 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Upload JSON Sekarang</span>
                </button>
            </div>
        @endif
    </div>
</div>

{{-- ================= MODE SELECTION (3 MODE) ================= --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">
    {{-- Mode 1: TH Sama --}}
    <a href="{{ route('grouping.index', ['mode' => 'th_only', 'th' => $thFilter]) }}"
       data-grouping-ajax
       class="group relative flex items-start gap-3.5 p-4 rounded-2xl border-2 transition-all duration-200
              {{ $isModeThOnly
                    ? 'border-indigo-500 bg-indigo-50/60 shadow-md shadow-indigo-500/10'
                    : 'border-slate-200 bg-white hover:border-indigo-300 hover:bg-slate-50' }}">
        <div class="shrink-0 w-11 h-11 rounded-xl flex items-center justify-center transition
                    {{ $isModeThOnly ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-100 group-hover:text-indigo-600' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-extrabold uppercase tracking-wider px-1.5 py-0.5 rounded {{ $isModeThOnly ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-600' }}">Mode 1</span>
                @if ($isModeThOnly)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Aktif
                    </span>
                @endif
            </div>
            <div class="font-bold text-slate-900 text-sm mt-1">Berdasarkan TH Sama</div>
            <div class="text-xs text-slate-500 mt-0.5 leading-relaxed">Semua akun dengan Town Hall sama akan dikelompokkan.</div>
        </div>
    </a>

    {{-- Mode 2: TH Sama + Pertahanan Identik --}}
    <a href="{{ route('grouping.index', ['mode' => 'th_and_defense', 'th' => $thFilter, 'sub_category' => $subCategorySlug]) }}"
       data-grouping-ajax
       class="group relative flex items-start gap-3.5 p-4 rounded-2xl border-2 transition-all duration-200
              {{ $isModeIdentical
                    ? 'border-amber-500 bg-amber-50/60 shadow-md shadow-amber-500/10'
                    : 'border-slate-200 bg-white hover:border-amber-300 hover:bg-slate-50' }}">
        <div class="shrink-0 w-11 h-11 rounded-xl flex items-center justify-center transition
                    {{ $isModeIdentical ? 'bg-amber-500 text-slate-950 shadow-md shadow-amber-500/30' : 'bg-slate-100 text-slate-500 group-hover:bg-amber-100 group-hover:text-amber-600' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-extrabold uppercase tracking-wider px-1.5 py-0.5 rounded {{ $isModeIdentical ? 'bg-amber-500 text-slate-950' : 'bg-slate-200 text-slate-600' }}">Mode 2</span>
                @if ($isModeIdentical)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Aktif
                    </span>
                @endif
            </div>
            <div class="font-bold text-slate-900 text-sm mt-1">TH Sama + Pertahanan Identik</div>
            <div class="text-xs text-slate-500 mt-0.5 leading-relaxed">Kelompokkan berdasarkan jumlah & level tiap unit pertahanan yang persis sama.</div>
        </div>
    </a>

    {{-- Mode 3: TH Sama + Pertahanan Sama (Level Tertinggi) --}}
    <a href="{{ route('grouping.index', ['mode' => 'th_and_max_defense', 'th' => $thFilter, 'sub_category' => $subCategorySlug]) }}"
       data-grouping-ajax
       class="group relative flex items-start gap-3.5 p-4 rounded-2xl border-2 transition-all duration-200
              {{ $isModeMaxDefense
                    ? 'border-emerald-500 bg-emerald-50/60 shadow-md shadow-emerald-500/10'
                    : 'border-slate-200 bg-white hover:border-emerald-300 hover:bg-slate-50' }}">
        <div class="shrink-0 w-11 h-11 rounded-xl flex items-center justify-center transition
                    {{ $isModeMaxDefense ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30' : 'bg-slate-100 text-slate-500 group-hover:bg-emerald-100 group-hover:text-emerald-600' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-extrabold uppercase tracking-wider px-1.5 py-0.5 rounded {{ $isModeMaxDefense ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600' }}">Mode 3</span>
                @if ($isModeMaxDefense)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Aktif
                    </span>
                @endif
            </div>
            <div class="font-bold text-slate-900 text-sm mt-1">TH Sama + Pertahanan Sama</div>
            <div class="text-xs text-slate-500 mt-0.5 leading-relaxed">Ambil level tertinggi tiap bangunan pertahanan; akun dengan level tertinggi sama dijadikan satu grup.</div>
        </div>
    </a>
</div>

{{-- ================= FILTER BAR (AJAX TANPA RELOAD) ================= --}}
<form id="groupingFilterForm"
      method="GET"
      action="{{ route('grouping.index') }}"
      data-no-loader
      class="bg-white rounded-2xl border border-slate-200 p-3 sm:p-4 mb-5 shadow-sm flex flex-col sm:flex-row gap-2.5 sm:items-center">
    <input type="hidden" name="mode" value="{{ $mode }}">

    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400 px-1 shrink-0">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
        <span>Filter</span>
    </div>

    <div class="relative flex-1 min-w-0">
        <select name="th"
                data-grouping-select
                class="appearance-none w-full rounded-xl border border-slate-300 pl-3.5 pr-9 py-2.5 text-sm font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition cursor-pointer">
            <option value="">Semua Level TH</option>
            @foreach ($availableTh as $th)
                <option value="{{ $th }}" @selected((string)$thFilter === (string)$th)>Town Hall {{ $th }}</option>
            @endforeach
        </select>
        <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
    </div>

    @if (!$isModeThOnly)
        <div class="relative flex-1 min-w-0">
            <select name="sub_category"
                    data-grouping-select
                    class="appearance-none w-full rounded-xl border border-slate-300 pl-3.5 pr-9 py-2.5 text-sm font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition cursor-pointer">
                <option value="all_defense" @selected($subCategorySlug === 'all_defense')>Semua Pertahanan Desa Asal</option>
                @foreach ($subCategories as $sc)
                    <option value="{{ $sc->slug }}" @selected($subCategorySlug === $sc->slug)>Kelompok: {{ $sc->name }}</option>
                @endforeach
            </select>
            <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </div>
    @endif

    <span id="groupingFilterSpinner" class="hidden items-center gap-1.5 text-xs font-semibold text-indigo-600 px-2 shrink-0">
        <svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
        </svg>
        <span>Memuat...</span>
    </span>

    @if ($hasFilter)
        <a href="{{ route('grouping.index', ['mode' => $mode]) }}"
           data-grouping-ajax
           class="inline-flex items-center justify-center gap-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-sm font-semibold px-4 py-2.5 rounded-xl transition shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            <span>Reset</span>
        </a>
    @endif
</form>

{{-- ================= HASIL PENGELOMPOKAN ================= --}}
<div id="groupingResultsArea" class="transition-opacity duration-150">

    @if ($isModeThOnly)
        @if ($thGroups->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div>
                        <div class="text-base font-bold text-slate-800">
                            {{ $hasFilter ? 'Tidak ada akun untuk filter ini' : 'Belum ada akun terdaftar' }}
                        </div>
                        <p class="text-sm text-slate-500 mt-1 max-w-sm mx-auto">
                            {{ $hasFilter
                                ? 'Coba ubah filter Town Hall atau reset untuk melihat semua akun.'
                                : 'Daftarkan akun terlebih dahulu melalui menu Daftar Akun.' }}
                        </p>
                    </div>
                    @if ($hasFilter)
                        <a href="{{ route('grouping.index', ['mode' => 'th_only']) }}"
                           data-grouping-ajax
                           class="inline-flex items-center gap-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition">
                            Reset Filter
                        </a>
                    @else
                        <a href="{{ route('accounts.create') }}"
                           class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition">
                            + Daftar Akun
                        </a>
                    @endif
                </div>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($thGroups as $group)
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-4 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="shrink-0 w-11 h-11 rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-700 text-white flex items-center justify-center shadow-md shadow-indigo-600/25">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                </div>
                                <div class="min-w-0">
                                    <h2 class="font-extrabold text-slate-900 text-base truncate">{{ $group['label'] }}</h2>
                                    <p class="text-xs text-slate-500">Semua akun dengan Town Hall yang sama</p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1.5 bg-indigo-100 text-indigo-800 text-xs font-extrabold px-3.5 py-1.5 rounded-full">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ $group['count'] }} Akun
                            </span>
                        </div>

                        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach ($group['accounts'] as $acc)
                                <a href="{{ route('accounts.show', $acc) }}"
                                   class="group/card relative p-3.5 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/40 hover:shadow-sm transition-all flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-sm text-slate-900 truncate group-hover/card:text-indigo-700 transition">{{ $acc->name }}</div>
                                        <div class="font-mono text-[11px] text-indigo-700 truncate">{{ $acc->tag }}</div>
                                        @if ($acc->description)
                                            <div class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $acc->description }}</div>
                                        @endif
                                    </div>
                                    <svg class="w-4 h-4 text-slate-300 group-hover/card:text-indigo-600 group-hover/card:translate-x-0.5 transition shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    @elseif ($defenseGroupingResult)
        @php
            $groups = $defenseGroupingResult['groups'];
        @endphp

        @if ($groups->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-16 h-16 rounded-2xl {{ $isModeMaxDefense ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600' }} flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <div>
                        <div class="text-base font-bold text-slate-800">
                            {{ $hasFilter ? 'Tidak ada kelompok untuk filter ini' : 'Belum ada akun tersinkronisasi' }}
                        </div>
                        <p class="text-sm text-slate-500 mt-1 max-w-sm mx-auto">
                            {{ $hasFilter
                                ? 'Coba ubah pilihan Town Hall atau Kelompok Pertahanan di filter atas.'
                                : 'Upload data JSON terlebih dahulu agar akun dapat dikelompokkan berdasarkan pertahanan.' }}
                        </p>
                    </div>
                    @if ($hasFilter)
                        <a href="{{ route('grouping.index', ['mode' => $mode]) }}"
                           data-grouping-ajax
                           class="inline-flex items-center gap-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition">
                            Reset Filter
                        </a>
                    @else
                        <button type="button"
                                onclick="SyncJsonModal.open()"
                                class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Upload JSON Sekarang
                        </button>
                    @endif
                </div>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($groups as $grp)
                    <details @if ($loop->iteration <= 5) open @endif class="group/grp bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <summary class="list-none [&::-webkit-details-marker]:hidden cursor-pointer select-none px-5 py-4 bg-gradient-to-r {{ $isModeMaxDefense ? 'from-emerald-50 to-white border-b border-emerald-200 hover:bg-emerald-50/80' : 'from-amber-50 to-white border-b border-amber-200 hover:bg-amber-50/80' }} transition">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="inline-flex items-center gap-1 {{ $isModeMaxDefense ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-slate-950' }} text-xs font-extrabold px-2.5 py-1 rounded-md shadow-sm">
                                            TH {{ $grp['th_level'] ?? '-' }}
                                        </span>
                                        <h2 class="font-extrabold text-slate-900 text-base">
                                            Kelompok #{{ $loop->iteration }}
                                        </h2>
                                        <span class="inline-flex items-center gap-1 font-mono text-[11px] text-slate-500 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded">
                                            #{{ $grp['short_hash'] }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1">
                                        @if ($isModeMaxDefense)
                                            <span class="font-semibold text-slate-800">{{ $grp['total_defense_types'] }} jenis bangunan pertahanan</span> · patokan level tertinggi tiap bangunan sama
                                        @else
                                            <span class="font-semibold text-slate-800">{{ $grp['total_defense_buildings'] }} total bangunan pertahanan</span>
                                        @endif
                                    </p>
                                </div>

                                <div class="flex items-center gap-2.5 shrink-0">
                                    <span class="inline-flex items-center gap-1.5 bg-emerald-100 text-emerald-800 text-xs font-extrabold px-3.5 py-1.5 rounded-full">
                                        {{ $grp['accounts']->count() }} {{ $isModeMaxDefense ? 'Akun Sama Lv Tertinggi' : 'Akun Sama Persis' }}
                                    </span>
                                    <span class="p-1.5 rounded-lg bg-white border border-slate-200 text-slate-500">
                                        <svg class="w-4 h-4 transition-transform duration-200 group-open/grp:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </span>
                                </div>
                            </div>
                        </summary>

                        <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-6">
                            {{-- Daftar Anggota --}}
                            <div class="lg:col-span-4 border-b lg:border-b-0 lg:border-r border-slate-200 pb-5 lg:pb-0 lg:pr-5">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span>Anggota</span>
                                    </div>
                                    <span class="text-[11px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">
                                        {{ $grp['accounts']->count() }} akun
                                    </span>
                                </div>

                                <div class="space-y-2 max-h-[420px] overflow-y-auto pr-0.5">
                                    @foreach ($grp['accounts'] as $acc)
                                        <a href="{{ route('accounts.show', ['account' => $acc, 'view' => 'defense']) }}"
                                           class="group/member flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 hover:border-indigo-400 hover:bg-indigo-50/50 transition">
                                            <div class="min-w-0 flex-1">
                                                <div class="font-bold text-xs sm:text-sm text-slate-900 truncate group-hover/member:text-indigo-700 transition">
                                                    {{ $acc->name }}
                                                </div>
                                                <div class="font-mono text-[11px] font-medium text-indigo-600 truncate mt-0.5">
                                                    {{ $acc->tag }}
                                                </div>
                                            </div>
                                            <svg class="w-4 h-4 text-slate-300 group-hover/member:text-indigo-600 group-hover/member:translate-x-0.5 transition shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                        </a>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Tabel Komposisi Pertahanan --}}
                            <div class="lg:col-span-8">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                        <span>{{ $isModeMaxDefense ? 'Patokan Level Tertinggi Pertahanan' : 'Komposisi Pertahanan' }}</span>
                                    </div>
                                    <span class="text-[11px] font-bold {{ $isModeMaxDefense ? 'text-emerald-800 bg-emerald-100/80' : 'text-amber-800 bg-amber-100/80' }} px-2.5 py-0.5 rounded-full">
                                        {{ count($grp['shared_defenses']) }} jenis bangunan
                                    </span>
                                </div>

                                <div class="max-h-[420px] overflow-y-auto overflow-x-auto rounded-xl border border-slate-200">
                                    @if ($isModeMaxDefense)
                                        <table class="w-full text-left border-collapse">
                                            <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500 shadow-[0_1px_0_0_#e2e8f0]">
                                                <tr>
                                                    <th class="py-2.5 px-3.5">Bangunan Pertahanan</th>
                                                    <th class="py-2.5 px-3 text-center w-24">Jumlah</th>
                                                    <th class="py-2.5 px-3.5">Level Tertinggi</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                                                @foreach ($grp['shared_defenses'] as $defItem)
                                                    @php
                                                        $countLabel = $defItem['min_count'] === $defItem['max_count']
                                                            ? $defItem['max_count'] . '×'
                                                            : $defItem['min_count'] . '–' . $defItem['max_count'] . '×';
                                                    @endphp
                                                    <tr class="hover:bg-slate-50/90 transition-colors">
                                                        <td class="py-2.5 px-3.5 font-semibold text-slate-800 whitespace-nowrap">
                                                            {{ $defItem['item_name'] }}
                                                        </td>
                                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                                            <span class="inline-flex items-center justify-center min-w-[2.25rem] bg-slate-100 text-slate-700 text-xs font-extrabold px-2 py-0.5 rounded-md">
                                                                {{ $countLabel }}
                                                            </span>
                                                        </td>
                                                        <td class="py-2.5 px-3.5">
                                                            <span class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-extrabold text-emerald-800">
                                                                {{ $defItem['max_level'] !== null ? 'Maks Lv. ' . $defItem['max_level'] : 'Dimiliki' }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    @else
                                        <table class="w-full text-left border-collapse">
                                            <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500 shadow-[0_1px_0_0_#e2e8f0]">
                                                <tr>
                                                    <th class="py-2.5 px-3.5">Bangunan Pertahanan</th>
                                                    <th class="py-2.5 px-3 text-center w-20">Jumlah</th>
                                                    <th class="py-2.5 px-3.5">Rincian Level</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                                                @foreach ($grp['shared_defenses'] as $defItem)
                                                    <tr class="hover:bg-slate-50/90 transition-colors">
                                                        <td class="py-2.5 px-3.5 font-semibold text-slate-800 whitespace-nowrap">
                                                            {{ $defItem['item_name'] }}
                                                        </td>
                                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                                            <span class="inline-flex items-center justify-center min-w-[2.25rem] bg-amber-100 text-amber-900 text-xs font-extrabold px-2 py-0.5 rounded-md">
                                                                {{ $defItem['total_count'] }}×
                                                            </span>
                                                        </td>
                                                        <td class="py-2.5 px-3.5">
                                                            <div class="flex flex-wrap items-center gap-1.5">
                                                                @foreach ($defItem['levels'] as $lv)
                                                                    <span class="inline-flex items-center overflow-hidden rounded-md border border-slate-200 bg-white text-xs">
                                                                        <span class="px-2 py-0.5 font-bold text-slate-700">
                                                                            {{ isset($lv['lvl']) && $lv['lvl'] !== '' ? 'Lv. ' . $lv['lvl'] : 'Dimiliki' }}
                                                                        </span>
                                                                        @if (!empty($lv['gear_up']))
                                                                            <span class="bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 border-l border-slate-200">
                                                                                Geared Up
                                                                            </span>
                                                                        @endif
                                                                        <span class="bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-bold text-slate-600 border-l border-slate-200">
                                                                            ×{{ $lv['count'] }}
                                                                        </span>
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>
        @endif
    @endif
</div>