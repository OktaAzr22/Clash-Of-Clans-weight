@extends('layouts.app')

@section('title', $account->name . ' (' . $account->tag . ')')

@push('styles')
<style>
    @keyframes cocFadeSlideUp {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .coc-enter {
        opacity: 0;
        animation: cocFadeSlideUp 0.42s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    .coc-delay-1 { animation-delay: 40ms; }
    .coc-delay-2 { animation-delay: 90ms; }
    .coc-delay-3 { animation-delay: 140ms; }
    .coc-delay-4 { animation-delay: 190ms; }
    .coc-delay-5 { animation-delay: 240ms; }

    @media (prefers-reduced-motion: reduce) {
        .coc-enter {
            opacity: 1;
            animation: none;
        }
    }
</style>
@endpush

@section('content')

<!-- Card Profil Akun -->
<div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm mb-6 coc-enter coc-delay-1">
    <div class="flex items-start justify-between gap-4">
        {{-- Sisi Kiri: Badge TH + Nama, Tag, & Update Terakhir --}}
        <div class="flex items-start sm:items-center gap-4 min-w-0 flex-1">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-amber-400 via-amber-500 to-orange-500 text-slate-950 flex flex-col items-center justify-center shadow-sm shrink-0">
                @if ($account->town_hall_level)
                    <span class="text-[10px] font-extrabold uppercase tracking-wider leading-none opacity-80">TH</span>
                    <span class="text-2xl font-black leading-tight">{{ $account->town_hall_level }}</span>
                @else
                    <span class="text-lg font-black uppercase">{{ mb_substr($account->name, 0, 2) }}</span>
                @endif
            </div>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-extrabold text-slate-900 truncate">{{ $account->name }}</h1>
                    <span class="font-mono text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70 px-2.5 py-1 rounded-lg">
                        {{ $account->tag }}
                    </span>
                </div>

                <p class="text-xs font-medium text-slate-500 mt-1.5 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Update terakhir: <strong class="font-semibold text-slate-700">{{ $account->updated_at ? $account->updated_at->format('d M Y, H:i') : '-' }}</strong></span>
                </p>
            </div>
        </div>

        {{-- Sisi Kanan: Tombol Hapus Akun di Sudut Kanan --}}
        <div class="flex items-center gap-2 shrink-0">
            <form method="POST" action="{{ route('accounts.destroy', $account) }}" onsubmit="return confirm('Hapus akun {{ $account->name }}?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold px-3 py-2 rounded-lg transition">
                    Hapus Akun
                </button>
            </form>
        </div>
    </div>

    <!-- Detail Metadata Profil: 70% Kiri (4 Card) & 30% Kanan (Chart Lingkaran Progres) -->
    @php
        $maxPct = $account->max_progress_no_wall ?? null;
        $clampedPct = $maxPct !== null ? min(100, max(0, (float) $maxPct)) : 0;
        $radius = 48;
        $circumference = round(2 * M_PI * $radius, 2);
        $dashOffset = round($circumference * (1 - ($clampedPct / 100)), 2);
    @endphp
    <div class="flex flex-col lg:flex-row items-stretch gap-3.5 mt-5 pt-5 border-t border-slate-100">
        {{-- KIRI (70%): 4 Card Metadata dalam Grid 2x2 --}}
        <div class="w-full lg:w-[70%] grid grid-cols-1 sm:grid-cols-2 gap-3">
            {{-- 1. Clan --}}
            <div class="bg-slate-50 rounded-xl p-4 border border-slate-100 flex flex-col justify-center coc-enter coc-delay-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Clan</div>
                @if ($account->clan_name)
                    <div class="mt-1">
                        @if ($account->clan_tag)
                            <a href="{{ route('clans.index', ['tag' => $account->clan_tag]) }}"
                               class="inline-flex items-center gap-1 text-sm font-bold text-indigo-700 hover:text-indigo-900 hover:underline">
                                <span>{{ $account->clan_name }}</span>
                            </a>
                            <div class="font-mono text-[11px] text-slate-500">{{ $account->clan_tag }}</div>
                        @else
                            <span class="text-sm font-bold text-slate-800">{{ $account->clan_name }}</span>
                        @endif
                    </div>
                @else
                    <div class="text-sm font-semibold text-slate-400 mt-1">Tanpa Clan</div>
                @endif
            </div>

            {{-- 2. Town Hall --}}
            <div class="bg-amber-50/70 rounded-xl p-4 border border-amber-100 flex flex-col justify-center coc-enter coc-delay-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Town Hall</div>
                <div class="text-sm font-extrabold text-amber-900 mt-1">
                    {{ $account->town_hall_level ? 'Level ' . $account->town_hall_level : 'Belum diketahui' }}
                </div>
            </div>

            {{-- 3. Builder Hall --}}
            <div class="bg-slate-50 rounded-xl p-4 border border-slate-100 flex flex-col justify-center coc-enter coc-delay-3">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Builder Hall</div>
                <div class="text-sm font-extrabold text-slate-800 mt-1">
                    {{ $account->builder_hall_level ? 'Level ' . $account->builder_hall_level : 'Belum diketahui' }}
                </div>
            </div>

            {{-- 4. Nilai Mineral --}}
            @php
                $mGe = $mineralInfo['ge'] ?? $account->war_mineral_ge;
                $mDe = $mineralInfo['de'] ?? $account->war_mineral_de;
                $mSource = $mineralInfo['source'] ?? ($account->war_mineral_ge !== null ? 'exact' : 'empty');
                $mRefName = $mineralInfo['ref_name'] ?? null;
            @endphp
            <div class="bg-emerald-50/60 rounded-xl p-4 border border-emerald-100 flex flex-col justify-center coc-enter coc-delay-3">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Nilai Mineral</span>
                    <div class="flex items-center gap-1">
                        @if ($account->needs_mineral_update)
                            <span class="text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 px-1.5 py-0.5 rounded">
                                Perlu Update
                            </span>
                        @elseif ($mSource === 'twin' && $mRefName)
                            <span class="text-[10px] font-bold bg-teal-100 text-teal-800 border border-teal-200 px-1.5 py-0.5 rounded" title="Susunan bangunan identik dengan {{ $mRefName }}">
                                Identik: {{ $mRefName }}
                            </span>
                        @elseif ($mSource === 'estimate' && $mRefName)
                            <span class="text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-200 px-1.5 py-0.5 rounded" title="Estimasi dari akun terdekat di TH {{ $account->town_hall_level }} ({{ $mRefName }})">
                                Estimasi
                            </span>
                        @endif

                        <button type="button"
                                onclick="document.getElementById('inlineMineralForm').classList.toggle('hidden')"
                                class="text-[10px] font-bold text-emerald-700 hover:text-emerald-950 bg-white/80 hover:bg-white border border-emerald-200 px-1.5 py-0.5 rounded transition">
                            {{ $mSource === 'exact' ? 'Edit' : '+ Input' }}
                        </button>
                    </div>
                </div>

                @if ($mGe !== null)
                    <div class="text-sm font-extrabold text-emerald-950 mt-1 font-mono">
                        {{ number_format($mGe, 0, ',', '.') }}
                        <span class="font-sans text-[11px] font-semibold text-emerald-700">GE</span>
                    </div>
                    @if ($mDe !== null)
                        <div class="text-[11px] font-semibold text-slate-600 font-mono mt-0.5">
                            DE: {{ number_format($mDe, 0, ',', '.') }}
                        </div>
                    @endif
                @else
                    <div class="text-sm font-semibold text-slate-400 mt-1">Belum diisi</div>
                @endif

                <form id="inlineMineralForm" method="POST" action="{{ route('accounts.update-mineral', $account) }}"
                      class="hidden mt-2.5 pt-2.5 border-t border-emerald-200/70 space-y-1.5">
                    @csrf
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="text" name="war_mineral_ge"
                               value="{{ $mGe ?? '' }}"
                               placeholder="Gold/Elixir"
                               class="w-full rounded border border-emerald-300 bg-white px-2 py-1 text-xs font-mono focus:outline-none focus:ring-1 focus:ring-emerald-500"
                               required>
                        <input type="text" name="war_mineral_de"
                               value="{{ $mDe ?? '' }}"
                               placeholder="Dark Elixir"
                               class="w-full rounded border border-emerald-300 bg-white px-2 py-1 text-xs font-mono focus:outline-none focus:ring-1 focus:ring-emerald-500">
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <label class="inline-flex items-center gap-1 text-[10px] text-slate-600 cursor-pointer">
                            <input type="checkbox" name="apply_to_twins" value="1" checked class="rounded border-slate-300 text-emerald-600">
                            <span>Salin ke akun kembar</span>
                        </label>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold px-2.5 py-1 rounded transition">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- KANAN (30%): Satu Kotak Berisi Chart Lingkaran Progres Akun --}}
        <div class="w-full lg:w-[30%] bg-indigo-50/50 rounded-xl p-4 border border-indigo-100 flex flex-col justify-between coc-enter coc-delay-3">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">Progres Akun</span>
                <span class="text-[10px] font-semibold bg-indigo-100/80 text-indigo-700 px-2 py-0.5 rounded-full">Tanpa Wall</span>
            </div>

            @if ($maxPct !== null)
                @php
                    $isComplete = $maxPct >= 100;
                    $strokeColor = $isComplete
                        ? 'stroke-emerald-500'
                        : ($maxPct >= 75
                            ? 'stroke-indigo-600'
                            : ($maxPct >= 45 ? 'stroke-amber-500' : 'stroke-rose-500'));
                    $textColor = $isComplete
                        ? 'text-emerald-700'
                        : ($maxPct >= 75
                            ? 'text-indigo-900'
                            : ($maxPct >= 45 ? 'text-amber-700' : 'text-rose-700'));
                    $decimals = fmod((float) $maxPct, 1.0) === 0.0 ? 0 : 1;
                    $formattedPct = number_format($maxPct, $decimals);
                @endphp

                <div class="my-2 flex items-center justify-center">
                    <div class="relative w-28 h-28 flex items-center justify-center">
                        <svg class="w-full h-full" viewBox="0 0 120 120" aria-label="Progres Akun {{ $formattedPct }}%">
                            <circle cx="60" cy="60" r="{{ $radius }}"
                                    fill="none" stroke-width="10"
                                    class="stroke-indigo-200/70" />
                            <circle id="progressDonutRing"
                                    cx="60" cy="60" r="{{ $radius }}"
                                    fill="none" stroke-width="10"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ $circumference }}"
                                    stroke-dashoffset="{{ $circumference }}"
                                    data-circumference="{{ $circumference }}"
                                    data-target-offset="{{ $dashOffset }}"
                                    transform="rotate(-90 60 60)"
                                    class="{{ $strokeColor }}" />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span id="progressPctCounter"
                                  data-target-pct="{{ $clampedPct }}"
                                  data-decimals="{{ $decimals }}"
                                  data-final-text="{{ $formattedPct }}%"
                                  class="text-xl font-black leading-none {{ $textColor }}">0%</span>
                            <span class="text-[10px] font-semibold text-slate-400 mt-1">
                                {{ $isComplete ? 'Max TH' : 'Selesai' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="text-center font-mono text-[11px] font-semibold text-slate-600">
                        {{ number_format($account->max_progress_current) }} / {{ number_format($account->max_progress_target) }} <span class="font-sans text-slate-400 font-normal">level</span>
                    </div>

                    @if ($account->has_th_standards ?? false)
                        <button type="button"
                                onclick="openDetailModal({{ $account->id }})"
                                class="mt-2.5 w-full inline-flex items-center justify-center gap-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold px-3 py-1.5 shadow-xs transition cursor-pointer">
                            <span>Detail & Prioritas</span>
                            @if (($account->priority_count ?? 0) > 0)
                                <span class="px-1.5 py-0.2 rounded-full bg-white/20 text-[10px]">{{ $account->priority_count }}</span>
                            @endif
                        </button>
                    @endif
                </div>
            @else
                <div class="my-2 flex items-center justify-center">
                    <div class="relative w-28 h-28 flex items-center justify-center">
                        <svg class="w-full h-full" viewBox="0 0 120 120" aria-label="Progres belum tersedia">
                            <circle cx="60" cy="60" r="{{ $radius }}"
                                    fill="none" stroke-width="10"
                                    class="stroke-slate-200" />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-lg font-extrabold text-slate-400">—</span>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="text-center text-[11px] font-medium text-slate-400">
                        Belum tersedia
                    </div>

                    @if ($account->has_th_standards ?? false)
                        <button type="button"
                                onclick="openDetailModal({{ $account->id }})"
                                class="mt-2.5 w-full inline-flex items-center justify-center gap-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold px-3 py-1.5 shadow-xs transition cursor-pointer">
                            <span>Detail & Prioritas</span>
                            @if (($account->priority_count ?? 0) > 0)
                                <span class="px-1.5 py-0.2 rounded-full bg-white/20 text-[10px]">{{ $account->priority_count }}</span>
                            @endif
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

@php
    $hasAccountItems = $defenseItems->isNotEmpty()
        || (isset($groupedByCategory) && $groupedByCategory->isNotEmpty())
        || filled($itemSearch)
        || filled($subCategoryFilter);
@endphp

@if (!$hasAccountItems)
    <!-- Empty State Saat Akun Belum Memiliki Data JSON -->
    <div class="bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center coc-enter coc-delay-4">
        <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-amber-50 text-amber-600">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
            </svg>
        </div>
        <h2 class="text-sm font-bold text-slate-900">Data Bangunan & Item Belum Tersedia</h2>
        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto leading-relaxed">
            Akun <strong>{{ $account->name }}</strong> belum memiliki data rincian bangunan. Unggah file ekspor JSON in-game melalui tombol <strong>Sync / Upload JSON</strong> untuk melihat daftar pertahanan dan kategori lengkap.
        </p>
        <div class="mt-4">
            <a href="{{ route('accounts.index') }}"
               class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg transition">
                Ke Daftar Akun
            </a>
        </div>
    </div>
@else
    <!-- Tab Navigasi Tampilan: Pertahanan Desa Asal Saja vs Semua Kategori -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 coc-enter coc-delay-4">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('accounts.show', ['account' => $account, 'view' => 'defense']) }}"
               class="px-4 py-2 rounded-lg text-sm font-bold transition {{ $viewMode === 'defense' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Pertahanan Desa Asal Saja (<span id="defenseTabCount">{{ $defenseItems->count() }}</span> jenis)
            </a>
            <a href="{{ route('accounts.show', ['account' => $account, 'view' => 'all']) }}"
               class="px-4 py-2 rounded-lg text-sm font-bold transition {{ $viewMode === 'all' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Semua Kategori Lengkap
            </a>
        </div>

        <form id="itemLiveFilterForm" method="GET" action="{{ route('accounts.show', $account) }}" data-no-loader
              class="flex flex-wrap gap-2 items-center">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            @if ($viewMode === 'all')
                <select name="sub_category" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold bg-white">
                    <option value="">Semua Sub-Kelompok</option>
                    @foreach ($subCategories as $sc)
                        <option value="{{ $sc->id }}" @selected((string)$subCategoryFilter === (string)$sc->id)>{{ $sc->name }}</option>
                    @endforeach
                    <option value="unassigned" @selected($subCategoryFilter === 'unassigned')>Belum Dikelompokkan</option>
                </select>
            @endif

            <div class="relative min-w-[230px] flex-1 sm:flex-initial">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input id="itemLiveSearchInput" type="text" name="q" value="{{ $itemSearch }}" autocomplete="off"
                       placeholder="Cari nama item (misal: Cannon)..."
                       class="w-full rounded-lg border border-slate-300 pl-8 pr-8 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                <button type="button" id="clearItemSearchBtn" title="Hapus pencarian"
                        class="{{ filled($itemSearch) ? '' : 'hidden' }} absolute right-2 top-1/2 -translate-y-1/2 p-0.5 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    <div id="accountItemsContainer" class="coc-enter coc-delay-5">
        <!-- Empty State Dinamis untuk Live Search -->
        <div id="liveSearchEmptyState" class="hidden bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-500 text-sm mb-6">
            Tidak ada item yang cocok dengan pencarian <strong id="liveSearchEmptyQuery" class="text-slate-800">""</strong>.
        </div>

        <!-- KONTEN MODE 1: PERTAHANAN DESA ASAL SAJA -->
        @if ($viewMode === 'defense')
            @if ($defenseItems->isEmpty())
                <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
                    Tidak ada bangunan pertahanan yang cocok dengan pencarian <strong>"{{ $itemSearch }}"</strong>.
                </div>
            @else
                <div id="defenseTableCard" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-amber-50 border-b border-amber-200 flex justify-between items-center flex-wrap gap-2">
                        <div>
                            <h2 class="font-bold text-amber-950 text-base">Daftar Pertahanan Desa Asal — {{ $account->name }}</h2>
                            <p class="text-xs text-amber-800">Hanya menampilkan bangunan yang masuk dalam kategori pertahanan di database MySQL.</p>
                        </div>
                        <span id="defenseSummaryBadge" class="text-xs font-bold bg-amber-200 text-amber-950 px-3 py-1 rounded-full">
                            {{ $defenseItems->count() }} Jenis • Total {{ $defenseItems->sum('total_count') }} Bangunan
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-3 w-12">No</th>
                                    <th class="px-5 py-3">Nama Bangunan Pertahanan</th>
                                    <th class="px-5 py-3 w-28">Jumlah</th>
                                    <th class="px-5 py-3">Rincian Level</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($defenseItems as $item)
                                    <tr data-item-row
                                        data-search-text="{{ mb_strtolower($item->item_name . ' ' . $item->item_code) }}"
                                        data-unit-count="{{ (int) $item->total_count }}"
                                        class="hover:bg-slate-50">
                                        <td data-row-num class="px-5 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                        <td class="px-5 py-3 font-bold text-slate-900">
                                            {{ $item->item_name }}
                                            <span class="text-xs font-mono font-normal text-slate-400">#{{ $item->item_code }}</span>
                                        </td>
                                        <td class="px-5 py-3">
                                            <span class="bg-indigo-100 text-indigo-800 font-bold text-xs px-2.5 py-1 rounded-full">
                                                {{ $item->total_count }} unit
                                            </span>
                                        </td>
                                        <td class="px-5 py-3">
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($item->levels_detail ?? [] as $lv)
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold border
                                                        {{ !empty($lv['upgrading_timer']) ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-slate-100 border-slate-200 text-slate-800' }}">
                                                        <span>{{ isset($lv['lvl']) ? 'Lv. ' . $lv['lvl'] : 'Dimiliki' }}</span>
                                                        @if (($lv['count'] ?? 1) > 1)
                                                            <span class="bg-indigo-600 text-white text-[11px] font-bold px-1.5 rounded">×{{ $lv['count'] }}</span>
                                                        @endif
                                                        @if (!empty($lv['gear_up']))
                                                            <span class="text-emerald-700 font-bold">(Geared Up)</span>
                                                        @endif
                                                        @if (!empty($lv['upgrading_timer']))
                                                            <span class="text-amber-700">(Upgrading)</span>
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @else
            <!-- KONTEN MODE 2: SEMUA KATEGORI LENGKAP -->
            @if ($groupedByCategory->isEmpty())
                <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
                    Belum ada rincian item yang cocok dengan filter ini.
                </div>
            @else
                <div class="space-y-6">
                    @foreach ($groupedByCategory as $catKey => $section)
                        <div data-category-card class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
                                <div>
                                    <h2 class="font-bold text-slate-900 text-base">{{ $section['label'] }}</h2>
                                    <span class="text-xs font-mono text-slate-400">{{ $catKey }}</span>
                                </div>
                                <span data-category-badge class="text-xs font-bold bg-slate-200 text-slate-700 px-3 py-1 rounded-full">
                                    {{ $section['items']->count() }} jenis • {{ $section['total_units'] }} unit
                                </span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-slate-50/60 text-slate-500 text-xs uppercase border-b border-slate-200">
                                        <tr>
                                            <th class="px-5 py-2.5 w-12">No</th>
                                            <th class="px-5 py-2.5">Nama Item</th>
                                            <th class="px-5 py-2.5 w-28">Jumlah</th>
                                            <th class="px-5 py-2.5">Rincian Level</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($section['items'] as $item)
                                            @php
                                                $defSub = $codeToSubCatMap->get($item->item_code)?->subCategory;
                                                $searchBlob = mb_strtolower($item->item_name . ' ' . $item->item_code . ($defSub ? ' ' . $defSub->name : ''));
                                            @endphp
                                            <tr data-item-row
                                                data-search-text="{{ $searchBlob }}"
                                                data-unit-count="{{ (int) $item->total_count }}"
                                                class="hover:bg-slate-50">
                                                <td data-row-num class="px-5 py-3 text-slate-400">{{ $loop->iteration }}</td>
                                                <td class="px-5 py-3 font-bold text-slate-900">
                                                    {{ $item->item_name }}
                                                    @if ($defSub)
                                                        <span class="ml-1.5 text-[11px] font-semibold px-2 py-0.5 rounded {{ $defSub->is_defense ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                                                            {{ $defSub->name }}
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-5 py-3">
                                                    <span class="bg-indigo-100 text-indigo-800 font-bold text-xs px-2.5 py-0.5 rounded-full">
                                                        {{ $item->total_count }} unit
                                                    </span>
                                                </td>
                                                <td class="px-5 py-3">
                                                    <div class="flex flex-wrap gap-1.5">
                                                        @foreach ($item->levels_detail ?? [] as $lv)
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold border
                                                                {{ !empty($lv['upgrading_timer']) ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-slate-100 border-slate-200 text-slate-800' }}">
                                                                <span>{{ isset($lv['lvl']) ? 'Lv. ' . $lv['lvl'] : 'Dimiliki' }}</span>
                                                                @if (($lv['count'] ?? 1) > 1)
                                                                    <span class="bg-indigo-600 text-white text-[11px] font-bold px-1.5 rounded">×{{ $lv['count'] }}</span>
                                                                @endif
                                                                @if (!empty($lv['gear_up']))
                                                                    <span class="text-emerald-700 font-bold">(Geared Up)</span>
                                                                @endif
                                                                @if (!empty($lv['upgrading_timer']))
                                                                    <span class="text-amber-700">(Upgrading)</span>
                                                                @endif
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Animasi Chart Lingkaran & Counter Persentase Progres Akun saat awal masuk
        const ringEl = document.getElementById('progressDonutRing');
        const counterEl = document.getElementById('progressPctCounter');

        if (ringEl && counterEl) {
            const circumference = parseFloat(ringEl.dataset.circumference || '0');
            const targetOffset = parseFloat(ringEl.dataset.targetOffset || '0');
            const targetPct = parseFloat(counterEl.dataset.targetPct || '0');
            const decimals = parseInt(counterEl.dataset.decimals || '0', 10);
            const finalText = counterEl.dataset.finalText || `${targetPct}%`;
            const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (reduceMotion) {
                ringEl.style.strokeDashoffset = String(targetOffset);
                counterEl.textContent = finalText;
            } else {
                const duration = 850;
                const delay = 180;

                setTimeout(() => {
                    const startTime = performance.now();

                    const step = (now) => {
                        const elapsed = now - startTime;
                        const progress = Math.min(1, elapsed / duration);
                        // Ease-out cubic
                        const eased = 1 - Math.pow(1 - progress, 3);

                        const currentOffset = circumference + (targetOffset - circumference) * eased;
                        ringEl.style.strokeDashoffset = currentOffset.toFixed(2);

                        const currentPct = targetPct * eased;
                        counterEl.textContent = `${currentPct.toFixed(decimals)}%`;

                        if (progress < 1) {
                            requestAnimationFrame(step);
                        } else {
                            ringEl.style.strokeDashoffset = String(targetOffset);
                            counterEl.textContent = finalText;
                        }
                    };

                    requestAnimationFrame(step);
                }, delay);
            }
        }

        // 2. Live Search & Filter Instan
        const form = document.getElementById('itemLiveFilterForm');
        const input = document.getElementById('itemLiveSearchInput');
        const clearBtn = document.getElementById('clearItemSearchBtn');
        const container = document.getElementById('accountItemsContainer');

        if (!input || !container) return;

        let initialServerQuery = @js($itemSearch);
        let abortController = null;

        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                applyFilter(input.value);
            });
        }

        function updateUrlParam(query) {
            if (!window.history || !window.history.replaceState) return;
            const url = new URL(window.location.href);
            if (query !== '') {
                url.searchParams.set('q', query);
            } else {
                url.searchParams.delete('q');
            }
            window.history.replaceState({}, '', url.toString());
        }

        async function fetchFreshList(query) {
            if (abortController) abortController.abort();
            abortController = new AbortController();

            const url = new URL(window.location.href);
            if (query !== '') {
                url.searchParams.set('q', query);
            } else {
                url.searchParams.delete('q');
            }

            try {
                const res = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: abortController.signal,
                });
                if (!res.ok) return;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextContainer = doc.getElementById('accountItemsContainer');
                if (nextContainer) {
                    container.innerHTML = nextContainer.innerHTML;
                    initialServerQuery = query;
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    console.error('Gagal memuat ulang daftar item:', err);
                }
            }
        }

        function filterDomRows(rawQuery) {
            const needle = rawQuery.trim().toLowerCase();
            const emptyState = document.getElementById('liveSearchEmptyState');
            const emptyQueryEl = document.getElementById('liveSearchEmptyQuery');
            const defenseCard = document.getElementById('defenseTableCard');
            const defenseBadge = document.getElementById('defenseSummaryBadge');
            const defenseTabCount = document.getElementById('defenseTabCount');
            const categoryCards = container.querySelectorAll('[data-category-card]');

            let totalVisibleItems = 0;

            if (defenseCard) {
                const rows = defenseCard.querySelectorAll('tr[data-item-row]');
                let visibleCount = 0;
                let visibleUnits = 0;

                rows.forEach((row) => {
                    const hay = row.dataset.searchText || '';
                    const match = needle === '' || hay.includes(needle);
                    row.classList.toggle('hidden', !match);

                    if (match) {
                        visibleCount++;
                        visibleUnits += parseInt(row.dataset.unitCount || '0', 10);
                        const numCell = row.querySelector('[data-row-num]');
                        if (numCell) numCell.textContent = String(visibleCount);
                    }
                });

                totalVisibleItems = visibleCount;
                defenseCard.classList.toggle('hidden', visibleCount === 0);

                if (defenseBadge) {
                    defenseBadge.textContent = `${visibleCount} Jenis • Total ${visibleUnits} Bangunan`;
                }
                if (defenseTabCount) {
                    defenseTabCount.textContent = String(visibleCount);
                }
            } else if (categoryCards.length > 0) {
                categoryCards.forEach((card) => {
                    const rows = card.querySelectorAll('tr[data-item-row]');
                    let visibleCount = 0;
                    let visibleUnits = 0;

                    rows.forEach((row) => {
                        const hay = row.dataset.searchText || '';
                        const match = needle === '' || hay.includes(needle);
                        row.classList.toggle('hidden', !match);

                        if (match) {
                            visibleCount++;
                            visibleUnits += parseInt(row.dataset.unitCount || '0', 10);
                            const numCell = row.querySelector('[data-row-num]');
                            if (numCell) numCell.textContent = String(visibleCount);
                        }
                    });

                    totalVisibleItems += visibleCount;
                    card.classList.toggle('hidden', visibleCount === 0);

                    const badge = card.querySelector('[data-category-badge]');
                    if (badge) {
                        badge.textContent = `${visibleCount} jenis • ${visibleUnits} unit`;
                    }
                });
            }

            if (emptyState) {
                const showEmpty = needle !== '' && totalVisibleItems === 0;
                emptyState.classList.toggle('hidden', !showEmpty);
                if (showEmpty && emptyQueryEl) {
                    emptyQueryEl.textContent = `"${rawQuery.trim()}"`;
                }
            }
        }

        async function applyFilter(rawQuery) {
            const trimmed = rawQuery.trim();
            if (clearBtn) {
                clearBtn.classList.toggle('hidden', rawQuery === '');
            }
            updateUrlParam(trimmed);

            if (initialServerQuery !== '' && !trimmed.toLowerCase().includes(initialServerQuery.toLowerCase())) {
                await fetchFreshList(trimmed);
                filterDomRows(trimmed);
                return;
            }

            filterDomRows(rawQuery);
        }

        input.addEventListener('input', () => {
            applyFilter(input.value);
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && input.value !== '') {
                e.preventDefault();
                input.value = '';
                applyFilter('');
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                input.value = '';
                applyFilter('');
                input.focus();
            });
        }
    });
</script>
@endpush

@include('accounts.partials.max-progress-modal', ['modalData' => $modalData ?? []])
@endsection