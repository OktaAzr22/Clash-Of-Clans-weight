@extends('layouts.app')

@section('title', 'Perbandingan Mineral & Bangunan per TH')

@section('content')
@php
    $modalSubCategories = \App\Models\CocSubCategory::orderBy('sort_order')->get();
    $compareEndpointUrl = route('mineral-comparison.compare-two');
    $estimationEndpointUrl = route('mineral-estimation.index');
    $estimationCompareUrl = route('mineral-estimation.compare');
@endphp

<div class="space-y-6">
    {{-- HEADER & TOOLBAR --}}
    <div class="space-y-4">
        {{-- Baris 1: Judul Halaman & Tombol Alat Bantu --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400 mb-1">
                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                    Audit Bobot & Log Mineral
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                    Perbandingan Akun TH {{ $selectedTh }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Analisis selisih mineral, level pertahanan, estimasi akun kosong, serta perbandingan head-to-head antar akun.
                </p>
            </div>

            {{-- Kelompok Tombol Aksi (Seragam & Tidak Tabrakan Warna) --}}
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button"
                        onclick="MineralEstimationModal.open()"
                        class="h-10 inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-100 px-3.5 text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    <span>Estimasi Mineral</span>
                    @if (($missingMineralTotal ?? 0) > 0)
                        <span class="rounded-md bg-emerald-50 dark:bg-emerald-950 border border-emerald-200/80 dark:border-emerald-800 px-1.5 py-0.5 font-mono text-[11px] font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ $missingMineralTotal }}
                        </span>
                    @endif
                </button>

                <button type="button"
                        onclick="TwoAccountsModal.openFromDropdown()"
                        class="h-10 inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white px-4 text-xs sm:text-sm font-extrabold shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                    <span>Bandingkan 1 vs 1</span>
                </button>
            </div>
        </div>

        {{-- Baris 2: Control Bar Khusus Filter (Town Hall, Pencarian Nama & Scope Akun) --}}
        <form method="GET"
              action="{{ route('mineral-comparison.index') }}"
              class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-2.5 sm:px-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 shadow-xs">
            <input type="hidden" name="cat" value="{{ $category }}">
            <input type="hidden" name="only_diff" value="{{ $onlyDiff ? '1' : '0' }}">
            <input type="hidden" name="scope" id="headerScopeInput" value="{{ $scope }}">

            {{-- Kiri: Pemilih Town Hall & Pencarian Nama Akun --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 flex-1">
                <div class="flex items-center gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 pl-1 hidden md:inline">
                        Filter:
                    </span>
                    @if ($availableThs->isNotEmpty())
                        <div class="relative w-full sm:w-auto">
                            <select name="th"
                                    aria-label="Pilih Town Hall"
                                    onchange="this.form.submit()"
                                    class="h-9 w-full sm:w-40 appearance-none rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 pl-3 pr-8 text-xs sm:text-sm font-extrabold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                                @foreach ($availableThs as $th)
                                    <option value="{{ $th }}" @selected((int) $selectedTh === (int) $th)>
                                        Town Hall {{ $th }}
                                    </option>
                                @endforeach
                            </select>
                            <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    @endif
                </div>

                {{-- Input Pencarian Nama / Tag Akun (Real-time) --}}
                <div class="relative w-full sm:w-64 md:w-72">
                    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input id="accountSearchInput"
                           type="text"
                           autocomplete="off"
                           oninput="AccountSearch.apply()"
                           onkeydown="if(event.key==='Enter'){ event.preventDefault(); } else if(event.key==='Escape'){ AccountSearch.clear(); }"
                           placeholder="Cari nama atau #tag akun..."
                           class="h-9 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 pl-9 pr-16 text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">

                    <div class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1">
                        <span id="accountSearchCount"
                              class="hidden rounded-md bg-indigo-50 dark:bg-indigo-950 px-1.5 py-0.5 font-mono text-[10px] font-extrabold text-indigo-600 dark:text-indigo-300">
                            0
                        </span>
                        <button id="accountSearchClearBtn"
                                type="button"
                                onclick="AccountSearch.clear()"
                                title="Hapus pencarian"
                                class="hidden p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-slate-700 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Kanan: Segmented Tabs untuk Scope Akun (1-Klik Tanpa Buka Dropdown) --}}
            <div class="inline-flex flex-wrap items-center rounded-xl bg-slate-100/90 dark:bg-slate-800/70 p-1 gap-1">
                <button type="button"
                        onclick="document.getElementById('headerScopeInput').value='all'; this.form.submit();"
                        class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer {{ $scope === 'all'
                            ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white font-extrabold shadow-2xs'
                            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-bold' }}">
                    Semua Akun
                </button>

                <button type="button"
                        onclick="document.getElementById('headerScopeInput').value='roster'; this.form.submit();"
                        class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer {{ $scope === 'roster'
                            ? 'bg-white dark:bg-slate-900 text-indigo-600 dark:text-indigo-400 font-extrabold shadow-2xs'
                            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-bold' }}">
                    Ikut War
                </button>

                <button type="button"
                        onclick="document.getElementById('headerScopeInput').value='needs_update'; this.form.submit();"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition cursor-pointer {{ $scope === 'needs_update'
                            ? 'bg-white dark:bg-slate-900 text-amber-600 dark:text-amber-400 font-extrabold shadow-2xs'
                            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-bold' }}">
                    <span>Perlu Update</span>
                    @if ($needsUpdateTotal > 0)
                        <span class="rounded-full px-1.5 py-0.2 font-mono text-[10px] font-extrabold {{ $scope === 'needs_update'
                            ? 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-300'
                            : 'bg-amber-500/15 text-amber-700 dark:text-amber-400' }}">
                            {{ $needsUpdateTotal }}
                        </span>
                    @endif
                </button>
            </div>
        </form>
    </div>

    @if ($accounts->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-6 py-12 text-center">
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Tidak Ada Akun pada Filter Ini</h2>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Pilih Town Hall lain atau ubah filter di kanan atas.
            </p>
        </div>
    @else
        {{-- BAGIAN 1: RINGKASAN SEMUA AKUN DI TH TERPILIH --}}
        <div id="accountCardsGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($accountCards as $card)
                @php
                    $acc = $card['account'];
                    $mDiff = $card['mineral_diff'];
                    $defApiUrl = route('mineral-comparison.account-defenses', $acc->id);
                @endphp
                <div data-compare-card-id="{{ $acc->id }}"
                     data-acc-name="{{ mb_strtolower($acc->name) }}"
                     data-acc-tag="{{ mb_strtolower($acc->tag) }}"
                     class="rounded-2xl border {{ $acc->needs_mineral_update ? 'border-amber-300 dark:border-amber-700' : 'border-slate-200/80 dark:border-slate-800' }} bg-white dark:bg-slate-900 p-5 flex flex-col justify-between gap-4 shadow-xs transition">
                    <div class="space-y-3">
                        {{-- Baris Nama, Rank & Toggle Ikut War --}}
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono text-[11px] font-extrabold text-slate-700 dark:text-slate-300">
                                        #{{ $card['rank'] }}
                                    </span>
                                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">
                                        {{ $acc->name }}
                                    </h2>
                                </div>
                                <div class="font-mono text-[11px] text-slate-400 mt-0.5">{{ $acc->tag }}</div>
                            </div>

                            {{-- Tombol Klik Langsung Ikut War / Cadangan + Badge Update Mineral --}}
                            @include('accounts.partials.war-roster-toggle', ['account' => $acc])
                        </div>

                        {{-- Kotak Angka Mineral & Selisih vs #1 --}}
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/80 p-3 flex items-center justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Mineral (Gold / Elixir)</div>
                                <div class="font-mono text-lg font-extrabold text-amber-600 dark:text-amber-400">
                                    {{ $acc->formatted_mineral_ge }}
                                </div>
                                @if ($acc->war_mineral_de !== null)
                                    <div class="font-mono text-[11px] font-bold text-purple-600 dark:text-purple-400">
                                        DE: {{ number_format($acc->war_mineral_de, 0, ',', '.') }}
                                    </div>
                                @endif
                            </div>

                            <div class="text-right">
                                @if ($card['rank'] === 1)
                                    <span class="inline-block rounded-lg bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 px-2.5 py-1 text-[11px] font-extrabold">
                                        Acuan Tertinggi
                                    </span>
                                @elseif ($mDiff !== null)
                                    <span class="inline-block rounded-lg px-2.5 py-1 font-mono text-xs font-extrabold
                                        {{ $mDiff === 0
                                            ? 'bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300'
                                            : 'bg-rose-50 dark:bg-rose-950 text-rose-700 dark:text-rose-300' }}">
                                        {{ $mDiff === 0 ? 'Sama (0)' : number_format($mDiff, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Belum diisi</span>
                                @endif
                            </div>
                        </div>

                        {{-- Skor Pertahanan vs Sumber Daya --}}
                        @if ($acc->has_json)
                            <div class="grid grid-cols-3 gap-1.5 text-center text-[11px]">
                                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/40 py-1.5 px-2 border border-slate-100 dark:border-slate-800">
                                    <div class="text-slate-400">Pertahanan</div>
                                    <div class="font-mono font-extrabold text-slate-800 dark:text-slate-200">{{ $acc->cat_scores['Pertahanan'] }}</div>
                                </div>
                                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/40 py-1.5 px-2 border border-slate-100 dark:border-slate-800">
                                    <div class="text-slate-400">Hero</div>
                                    <div class="font-mono font-extrabold text-slate-800 dark:text-slate-200">{{ $acc->cat_scores['Hero'] }}</div>
                                </div>
                                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/40 py-1.5 px-2 border border-slate-100 dark:border-slate-800">
                                    <div class="text-slate-400">Sumber Daya</div>
                                    <div class="font-mono font-extrabold text-slate-800 dark:text-slate-200">{{ $acc->cat_scores['Sumber Daya'] }}</div>
                                </div>
                            </div>
                        @endif

                        {{-- Tombol Modal Data Bangunan Pertahanan (AJAX ke Controller) --}}
                        <button type="button"
                                onclick="DefenseDetailModal.open({
                                    id: {{ $acc->id }},
                                    rank: {{ $card['rank'] }},
                                    name: @js($acc->name),
                                    tag: @js($acc->tag),
                                    th: @js($selectedTh),
                                    mineral_ge: @js($acc->formatted_mineral_ge),
                                    mineral_de: @js($acc->war_mineral_de !== null ? number_format($acc->war_mineral_de, 0, ',', '.') : null),
                                    api_url: @js($defApiUrl),
                                    show_url: @js(route('accounts.show', ['account' => $acc, 'view' => 'defense']))
                                })"
                                class="w-full flex items-center justify-between gap-2.5 rounded-xl bg-indigo-50/80 hover:bg-indigo-100/90 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 border border-indigo-200/80 dark:border-indigo-800/80 px-3.5 py-2.5 text-left transition cursor-pointer group">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-indigo-600/10 dark:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-indigo-900 dark:text-indigo-200 group-hover:text-indigo-700 dark:group-hover:text-white truncate">
                                        Lihat Bangunan Pertahanan
                                    </div>
                                    <div class="text-[11px] text-indigo-600/80 dark:text-indigo-400 truncate">
                                        Klik untuk rincian level bangunan & kelompok
                                    </div>
                                </div>
                            </div>
                            <svg class="w-4 h-4 text-indigo-500 group-hover:translate-x-0.5 transition-transform shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    </div>

                    {{-- Baris Tombol Bawah: Pilih 1v1 + Masukkan / Perbarui Mineral --}}
                    <div class="pt-1 flex items-center gap-2">
                        <button type="button"
                                data-compare-btn-id="{{ $acc->id }}"
                                onclick="TwoAccountsModal.toggleSelect({{ $acc->id }}, @js($acc->name))"
                                title="Pilih akun ini untuk dibandingkan 1 vs 1"
                                class="shrink-0 inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-amber-50 dark:hover:bg-amber-950/40 px-3 py-2.5 text-xs font-extrabold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                            </svg>
                            <span data-compare-btn-label>Pilih 1v1</span>
                        </button>

                        <button type="button"
                                onclick="MineralModal.open({{ $acc->id }}, @js($acc->name), @js($acc->tag), '{{ $acc->war_mineral_ge ?? '' }}', '{{ $acc->war_mineral_de ?? '' }}', @js($acc->last_upgrade_summary ?? ''))"
                                class="flex-1 rounded-xl py-2.5 px-4 text-xs font-extrabold transition cursor-pointer
                                {{ $acc->war_mineral_ge === null
                                    ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs'
                                    : ($acc->needs_mineral_update
                                        ? 'bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-xs'
                                        : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100') }}">
                            {{ $acc->war_mineral_ge === null ? '+ Masukkan Mineral' : 'Perbarui Mineral' }}
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Pesan Kosong Saat Pencarian Nama Tidak Cocok --}}
        <div id="accountCardsSearchEmpty" class="hidden rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-6 py-10 text-center">
            <p class="text-sm font-extrabold text-slate-900 dark:text-white">
                Akun "<span id="accountSearchEmptyQuery" class="text-indigo-600 dark:text-indigo-400"></span>" tidak ditemukan pada TH {{ $selectedTh }}
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Periksa ejaan nama/tag atau ganti filter Town Hall di atas.
            </p>
            <button type="button"
                    onclick="AccountSearch.clear()"
                    class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-3.5 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                Reset Pencarian
            </button>
        </div>

        {{-- BAGIAN 2: MATRIKS RINCIAN SEMUA AKUN DI TH TERPILIH --}}
        <div id="matrixComparisonSection" class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                        Rincian Perbandingan Bangunan Semua Akun TH {{ $selectedTh }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan seluruh akun berdampingan agar mudah melihat item mana yang membuat mineral berbeda.
                    </p>
                </div>

                {{-- Filter Kategori Bangunan (AJAX tanpa reload agar posisi scroll tetap) --}}
                <form id="matrixFilterForm"
                      method="GET"
                      action="{{ route('mineral-comparison.index') }}"
                      onsubmit="event.preventDefault(); MatrixFilter.apply();"
                      data-no-loader
                      class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="th" value="{{ $selectedTh }}">
                    <input type="hidden" name="scope" value="{{ $scope }}">

                    <select id="matrixCatSelect"
                            name="cat"
                            onchange="MatrixFilter.apply()"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-xs font-bold text-slate-800 dark:text-slate-100 cursor-pointer">
                        <option value="all" @selected($category === 'all')>Semua Kategori</option>
                        <option value="Pertahanan" @selected($category === 'Pertahanan')>Pertahanan (Penentu Bobot)</option>
                        <option value="Hero" @selected($category === 'Hero')>Hero</option>
                        <option value="Sumber Daya" @selected($category === 'Sumber Daya')>Sumber Daya</option>
                        <option value="Pasukan" @selected($category === 'Pasukan')>Pasukan / Utilitas</option>
                        <option value="Tembok & Jebakan" @selected($category === 'Tembok & Jebakan')>Tembok & Jebakan</option>
                    </select>

                    <label class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                        <input id="matrixOnlyDiffCheckbox"
                               type="checkbox"
                               name="only_diff"
                               value="1"
                               @checked($onlyDiff)
                               onchange="MatrixFilter.apply()"
                               class="rounded border-slate-300 text-indigo-600">
                        <span>Hanya yang Berbeda</span>
                    </label>
                </form>
            </div>

            <div id="matrixTableWrapper" class="overflow-x-auto transition-opacity duration-150">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="sticky left-0 z-10 bg-slate-50 dark:bg-slate-800 px-4 py-3 font-extrabold min-w-[180px] border-r border-slate-200/80 dark:border-slate-700">
                                Bangunan / Item
                            </th>
                            @foreach ($accounts as $idx => $acc)
                                <th data-matrix-acc-id="{{ $acc->id }}" class="px-3.5 py-3 min-w-[145px]">
                                    <div class="font-extrabold text-slate-900 dark:text-white">
                                        #{{ $idx + 1 }} {{ $acc->name }}
                                    </div>
                                    <div class="font-mono text-[11px] font-extrabold text-amber-600 dark:text-amber-400 mt-0.5">
                                        {{ $acc->formatted_mineral_ge }}
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($matrixRows as $mRow)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="sticky left-0 z-10 bg-white dark:bg-slate-900 px-4 py-2.5 border-r border-slate-200/80 dark:border-slate-800">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $mRow['name'] }}</div>
                                    <span class="inline-block mt-0.5 rounded px-1.5 py-0.5 text-[10px] font-bold
                                        {{ $mRow['category'] === 'Pertahanan'
                                            ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'
                                            : ($mRow['category'] === 'Sumber Daya'
                                                ? 'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300'
                                                : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400') }}">
                                        {{ $mRow['category'] }}
                                    </span>
                                </td>

                                @foreach ($accounts as $acc)
                                    @php
                                        $cell = $mRow['cells'][$acc->id];
                                        $isHighest = $cell['has_json'] && $mRow['is_diff'] && $cell['score'] === $mRow['max_score'];
                                        $isLowest = $cell['has_json'] && $mRow['is_diff'] && $cell['score'] === $mRow['min_score'];
                                    @endphp
                                    <td data-matrix-acc-id="{{ $acc->id }}"
                                        class="px-3.5 py-2.5 font-mono
                                        {{ !$cell['has_json']
                                            ? 'text-slate-400 italic'
                                            : ($isHighest
                                                ? 'font-extrabold text-emerald-600 dark:text-emerald-400'
                                                : ($isLowest
                                                    ? 'font-bold text-amber-700 dark:text-amber-300'
                                                    : 'text-slate-700 dark:text-slate-300')) }}">
                                        {{ $cell['text'] }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $accounts->count() + 1 }}" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    Tidak ada item bangunan yang berbeda pada kategori ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- BAGIAN 3: CATATAN RIWAYAT PERUBAHAN MINERAL (SEBELUM -> SESUDAH + KESIMPULAN) --}}
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-xs">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                Catatan Riwayat Perubahan Mineral & Kesimpulan (TH {{ $selectedTh }})
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Setiap pembaruan mineral sebelum & sesudah upload JSON otomatis tercatat lengkap dengan kesimpulannya.
            </p>
        </div>

        @if ($mineralLogs->isEmpty())
            <div class="px-5 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                Belum ada riwayat perubahan mineral yang tercatat untuk TH {{ $selectedTh }}.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3 font-extrabold">Waktu</th>
                            <th class="px-4 py-3 font-extrabold">Akun</th>
                            <th class="px-4 py-3 font-extrabold text-right">Sebelum</th>
                            <th class="px-4 py-3 font-extrabold text-right">Sesudah</th>
                            <th class="px-4 py-3 font-extrabold text-right">Selisih</th>
                            <th class="px-4 py-3 font-extrabold">Kesimpulan Otomatis</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($mineralLogs as $log)
                            <tr data-log-acc-name="{{ mb_strtolower($log->account?->name ?? '') }}"
                                data-log-acc-tag="{{ mb_strtolower($log->account?->tag ?? '') }}"
                                class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="px-4 py-3 whitespace-nowrap text-slate-500 dark:text-slate-400">
                                    {{ $log->created_at->format('d M Y H:i') }}
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-900 dark:text-white whitespace-nowrap">
                                    {{ $log->account?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                    {{ $log->old_mineral_ge !== null ? number_format($log->old_mineral_ge, 0, ',', '.') : 'Belum ada' }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-extrabold text-amber-600 dark:text-amber-400 whitespace-nowrap">
                                    {{ number_format($log->new_mineral_ge, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-extrabold whitespace-nowrap">
                                    @if ($log->diff_ge === null)
                                        <span class="text-indigo-600 dark:text-indigo-400">Baru</span>
                                    @elseif ($log->diff_ge > 0)
                                        <span class="text-emerald-600 dark:text-emerald-400">+{{ number_format($log->diff_ge, 0, ',', '.') }}</span>
                                    @elseif ($log->diff_ge < 0)
                                        <span class="text-rose-600 dark:text-rose-400">{{ number_format($log->diff_ge, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-slate-400">0</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $log->conclusion }}
                                </td>
                            </tr>
                        @endforeach
                        <tr id="mineralLogsSearchEmpty" class="hidden">
                            <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                Tidak ada riwayat perubahan mineral untuk akun yang dicari.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- FLOATING BAR PILIH 2 AKUN --}}
<div id="twoAccountsFloatingBar"
     class="fixed bottom-4 left-1/2 -translate-x-1/2 z-40 hidden w-[94%] max-w-xl rounded-2xl bg-slate-900 dark:bg-slate-800 text-white border border-slate-700 shadow-2xl px-4 py-3">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <div class="text-[10px] font-bold uppercase tracking-wider text-amber-400">
                Perbandingan 2 Akun (<span id="floatingCompareCount">0</span>/2 dipilih)
            </div>
            <div id="floatingCompareNames" class="text-xs sm:text-sm font-extrabold truncate mt-0.5">
                Pilih 1 akun lagi...
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button"
                    onclick="TwoAccountsModal.clearSelection()"
                    class="rounded-xl bg-slate-700 hover:bg-slate-600 px-3 py-2 text-xs font-bold text-slate-200 cursor-pointer">
                Reset
            </button>
            <button id="floatingCompareGoBtn"
                    type="button"
                    disabled
                    onclick="TwoAccountsModal.openSelected()"
                    class="rounded-xl bg-amber-500 hover:bg-amber-600 disabled:opacity-40 disabled:cursor-not-allowed text-slate-950 px-3.5 py-2 text-xs font-extrabold cursor-pointer">
                Bandingkan
            </button>
        </div>
    </div>
</div>

@push('modals')
    {{-- MODAL 1: PERBANDINGAN KHUSUS 2 AKUN (HEAD-TO-HEAD: MINERAL + DETAIL BANGUNAN) --}}
    <x-modal id="twoAccountsCompareModal" size="max-w-5xl">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">
                    Head-to-Head Comparison
                </div>
                <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                    Perbandingan Detail 2 Akun (Mineral & Bangunan)
                </h3>
            </div>
            <button type="button"
                    onclick="TwoAccountsModal.close()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="px-5 py-3.5 bg-white border-b border-slate-200 shrink-0">
            <div class="grid grid-cols-1 md:grid-cols-[1fr_auto_1fr] items-center gap-2.5">
                <div>
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-indigo-600 mb-1">
                        Akun A (Kiri)
                    </label>
                    <select id="compareSelectA"
                            onchange="TwoAccountsModal.fetchComparison()"
                            class="w-full rounded-xl border-2 border-indigo-300 bg-slate-50 px-3 py-2 text-xs sm:text-sm font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @foreach ($allAccountsForCompare as $optAcc)
                            <option value="{{ $optAcc->id }}">
                                TH {{ $optAcc->town_hall_level ?? '-' }} • {{ $optAcc->name }} ({{ $optAcc->tag }}) — {{ $optAcc->war_mineral_ge !== null ? number_format($optAcc->war_mineral_ge, 0, ',', '.') : 'Belum mineral' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-center md:pt-4">
                    <button type="button"
                            onclick="TwoAccountsModal.swapAccounts()"
                            title="Tukar Posisi Akun A dan Akun B"
                            class="rounded-xl border border-slate-300 bg-slate-100 hover:bg-slate-200 p-2 text-slate-700 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </button>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-amber-600 mb-1">
                        Akun B (Kanan)
                    </label>
                    <select id="compareSelectB"
                            onchange="TwoAccountsModal.fetchComparison()"
                            class="w-full rounded-xl border-2 border-amber-300 bg-slate-50 px-3 py-2 text-xs sm:text-sm font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500">
                        @foreach ($allAccountsForCompare as $optAcc)
                            <option value="{{ $optAcc->id }}">
                                TH {{ $optAcc->town_hall_level ?? '-' }} • {{ $optAcc->name }} ({{ $optAcc->tag }}) — {{ $optAcc->war_mineral_ge !== null ? number_format($optAcc->war_mineral_ge, 0, ',', '.') : 'Belum mineral' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            <div id="twoCompLoading" class="hidden py-14 text-center text-xs text-slate-500">
                <svg class="w-6 h-6 animate-spin text-indigo-600 mx-auto mb-2" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
                </svg>
                Membandingkan mineral & detail bangunan kedua akun...
            </div>

            <div id="twoCompContent" class="hidden space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-stretch">
                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-3.5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-600">Akun A</span>
                                <span id="twoCompThA" class="rounded bg-indigo-100 px-2 py-0.5 font-mono text-[10px] font-extrabold text-indigo-800">TH -</span>
                            </div>
                            <div id="twoCompNameA" class="text-sm sm:text-base font-extrabold text-slate-900 mt-1 truncate">-</div>
                            <div id="twoCompTagA" class="font-mono text-[11px] text-slate-400">-</div>
                        </div>
                        <div class="mt-3 pt-2.5 border-t border-indigo-200/60">
                            <div class="text-[10px] font-semibold text-slate-500">Mineral Gold / Elixir</div>
                            <div id="twoCompGeA" class="font-mono text-lg font-extrabold text-amber-600">-</div>
                            <div id="twoCompDeA" class="font-mono text-[11px] font-bold text-purple-600 hidden"></div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 flex flex-col items-center justify-center text-center">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                            Selisih Mineral (A − B)
                        </div>
                        <div id="twoCompGeDiff" class="font-mono text-lg sm:text-xl font-extrabold text-slate-900 mt-1">
                            -
                        </div>
                        <div id="twoCompDeDiff" class="font-mono text-[11px] font-bold text-purple-600 mt-0.5 hidden"></div>
                        <div id="twoCompItemStatsBadge" class="mt-2.5 inline-block rounded-lg bg-white border border-slate-200 px-2.5 py-1 text-[11px] font-bold text-slate-700">
                            0 item berbeda
                        </div>
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-3.5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-600">Akun B</span>
                                <span id="twoCompThB" class="rounded bg-amber-100 px-2 py-0.5 font-mono text-[10px] font-extrabold text-amber-800">TH -</span>
                            </div>
                            <div id="twoCompNameB" class="text-sm sm:text-base font-extrabold text-slate-900 mt-1 truncate">-</div>
                            <div id="twoCompTagB" class="font-mono text-[11px] text-slate-400">-</div>
                        </div>
                        <div class="mt-3 pt-2.5 border-t border-amber-200/60">
                            <div class="text-[10px] font-semibold text-slate-500">Mineral Gold / Elixir</div>
                            <div id="twoCompGeB" class="font-mono text-lg font-extrabold text-amber-600">-</div>
                            <div id="twoCompDeB" class="font-mono text-[11px] font-bold text-purple-600 hidden"></div>
                        </div>
                    </div>
                </div>

                <div id="twoCompConclusion" class="rounded-xl bg-indigo-50/80 border border-indigo-200/80 px-4 py-3 text-xs font-semibold text-indigo-950"></div>

                <div id="twoCompCategoryGrid" class="grid grid-cols-2 sm:grid-cols-5 gap-2"></div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5 pt-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <select id="twoCompCatFilter"
                                onchange="TwoAccountsModal.renderTable()"
                                class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-800">
                            <option value="all">Semua Kategori</option>
                            <option value="Pertahanan">Pertahanan (Penentu Bobot)</option>
                            <option value="Hero">Hero</option>
                            <option value="Sumber Daya">Sumber Daya</option>
                            <option value="Pasukan">Pasukan / Utilitas</option>
                            <option value="Tembok & Jebakan">Tembok & Jebakan</option>
                        </select>

                        <label class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 cursor-pointer">
                            <input id="twoCompOnlyDiff"
                                   type="checkbox"
                                   onchange="TwoAccountsModal.renderTable()"
                                   class="rounded border-slate-300 text-indigo-600">
                            <span>Hanya yang Berbeda</span>
                        </label>
                    </div>

                    <input id="twoCompSearchInput"
                           type="text"
                           oninput="TwoAccountsModal.renderTable()"
                           placeholder="Cari bangunan / item..."
                           class="w-full sm:w-56 rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="rounded-xl border border-slate-200 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                                    <th class="px-4 py-2.5 font-extrabold">Bangunan / Item</th>
                                    <th id="twoCompColHeadA" class="px-4 py-2.5 font-extrabold text-indigo-700">Akun A</th>
                                    <th id="twoCompColHeadB" class="px-4 py-2.5 font-extrabold text-amber-700">Akun B</th>
                                    <th class="px-4 py-2.5 font-extrabold text-right">Status / Selisih</th>
                                </tr>
                            </thead>
                            <tbody id="twoCompTbody" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end shrink-0">
            <button type="button"
                    onclick="TwoAccountsModal.close()"
                    class="rounded-xl bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 text-xs font-bold transition cursor-pointer">
                Tutup
            </button>
        </div>
    </x-modal>

    {{-- MODAL 2: RINCIAN BANGUNAN PERTAHANAN AKUN (AJAX) --}}
    <x-modal id="defenseDetailModal" size="max-w-2xl">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="defModalRankBadge" class="rounded-md bg-indigo-100 text-indigo-700 px-2 py-0.5 font-mono text-[11px] font-extrabold">
                        #1
                    </span>
                    <h3 id="defModalTitle" class="text-base sm:text-lg font-extrabold text-slate-900 truncate">
                        Data Bangunan Pertahanan
                    </h3>
                </div>
                <div class="flex items-center gap-2 flex-wrap mt-1 text-xs">
                    <span id="defModalSub" class="font-mono text-slate-500"></span>
                    <span class="text-slate-300">•</span>
                    <span class="font-semibold text-slate-600">
                        Mineral: <strong id="defModalMineral" class="font-mono text-amber-600">-</strong>
                    </span>
                </div>
            </div>
            <button type="button"
                    onclick="DefenseDetailModal.close()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="px-5 py-3 border-b border-slate-200 bg-white flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
            <div class="relative flex-1">
                <select id="defModalGroupSelect"
                        onchange="DefenseDetailModal.renderRows()"
                        class="appearance-none w-full rounded-xl border-2 border-amber-400 bg-white pl-3.5 pr-9 py-2 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-400/40 transition cursor-pointer">
                    <option value="all_defense">Semua Pertahanan Desa Asal</option>
                    @foreach ($modalSubCategories as $subCat)
                        <option value="{{ $subCat->slug }}">Kelompok: {{ $subCat->name }}</option>
                    @endforeach
                    <option value="all_buildings">Semua Bangunan (Termasuk Non-Pertahanan)</option>
                </select>
                <svg class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>

            <input id="defModalSearchInput"
                   type="text"
                   oninput="DefenseDetailModal.renderRows()"
                   placeholder="Cari nama bangunan..."
                   class="w-full sm:w-48 rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="flex-1 overflow-y-auto">
            <div id="defModalLoading" class="hidden py-12 text-center text-xs text-slate-500">
                <svg class="w-5 h-5 animate-spin text-indigo-600 mx-auto mb-2" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
                </svg>
                Memuat data bangunan...
            </div>

            <div id="defModalEmpty" class="hidden px-5 py-12 text-center">
                <p id="defModalEmptyText" class="text-xs sm:text-sm font-semibold text-slate-500">
                    Tidak ada data bangunan pada kelompok ini.
                </p>
            </div>

            <table id="defModalTable" class="hidden w-full text-left border-collapse text-xs">
                <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5 font-extrabold">Bangunan</th>
                        <th class="px-3.5 py-2.5 font-extrabold hidden sm:table-cell">Kelompok</th>
                        <th class="px-3.5 py-2.5 font-extrabold text-center">Jumlah</th>
                        <th class="px-5 py-2.5 font-extrabold">Rincian Level</th>
                    </tr>
                </thead>
                <tbody id="defModalTbody" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>

        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3 shrink-0">
            <a id="defModalFullLink"
               href="#"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:underline">
                <span>Buka Halaman Pertahanan Lengkap</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
            </a>

            <button type="button"
                    onclick="DefenseDetailModal.close()"
                    class="rounded-xl bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 text-xs font-bold transition cursor-pointer">
                Tutup
            </button>
        </div>
    </x-modal>

    {{-- MODAL 3: MASUKKAN / PERBARUI MINERAL --}}
    <x-modal id="mineralInputModal" size="max-w-md">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between shrink-0">
            <div>
                <h3 id="mineralModalTitle" class="text-base font-extrabold text-slate-900">Masukkan Data Mineral</h3>
                <p id="mineralModalSub" class="text-xs font-mono text-slate-500 mt-0.5"></p>
            </div>
            <button type="button"
                    onclick="MineralModal.close()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="mineralModalForm" method="POST" action="" class="p-5 space-y-4">
            @csrf
            <div id="mineralModalUpgradeBanner" class="hidden rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800"></div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nominal Mineral Gold / Elixir Baru *
                </label>
                <input id="mineralInputGe"
                       type="number"
                       step="1"
                       min="0"
                       name="war_mineral_ge"
                       placeholder="Contoh: 623700"
                       required
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nominal Dark Elixir Baru (Opsional)
                </label>
                <input id="mineralInputDe"
                       type="number"
                       step="1"
                       min="0"
                       name="war_mineral_de"
                       placeholder="Contoh: 6400"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 cursor-pointer">
                <input type="checkbox" name="apply_to_twins" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Terapkan juga ke akun lain dengan bangunan 100% identik</span>
            </label>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button"
                        onclick="MineralModal.close()"
                        class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 text-xs font-bold shadow-xs cursor-pointer">
                    Simpan & Catat Perubahan
                </button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL 4: ESTIMASI MINERAL AKUN KOSONG (PINDAHAN DARI HALAMAN ESTIMASI) --}}
    <div id="mineralEstimationModal"
         onclick="if(event.target === this) MineralEstimationModal.close()"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/65 backdrop-blur-[2px] p-2.5 sm:p-5">
        <div class="w-full max-w-6xl max-h-[92vh] flex flex-col rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            {{-- Header Modal --}}
            <div class="px-5 py-4 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
                <div>
                    <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-600 dark:text-emerald-400 mb-0.5">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                        Kalkulator Referensi Bobot • Cocokkan Bangunan JSON
                    </div>
                    <h3 class="text-base sm:text-xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                        Estimasi Mineral Akun yang Belum Diisi
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Membandingkan level Pertahanan, Hero & Pasukan akun yang belum punya data mineral dengan akun referensi pada TH yang sama.
                    </p>
                </div>

                <div class="flex items-center gap-2.5 self-end lg:self-center">
                    <div class="flex items-center gap-2">
                        <label for="estModalThSelect" class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Town Hall:
                        </label>
                        <select id="estModalThSelect"
                                onchange="MineralEstimationModal.changeTh(this.value)"
                                class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-extrabold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer">
                            <option value="">Semua Town Hall</option>
                            @foreach ($availableThs as $th)
                                <option value="{{ $th }}">Town Hall {{ $th }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="button"
                            onclick="MineralEstimationModal.close()"
                            class="p-2 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Body Scrollable --}}
            <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4">
                {{-- Ringkasan Statistik --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-3.5">
                        <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Akun Belum Ada Mineral</div>
                        <div id="estStatMissing" class="font-mono text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white mt-0.5">-</div>
                        <div class="text-[11px] text-slate-400">Menunggu pengisian nominal</div>
                    </div>

                    <div class="rounded-2xl border border-emerald-200/80 dark:border-emerald-900/70 bg-emerald-50/40 dark:bg-emerald-950/20 p-3.5">
                        <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300">Siap Diestimasi Otomatis</div>
                        <div id="estStatReady" class="font-mono text-xl sm:text-2xl font-extrabold text-emerald-700 dark:text-emerald-400 mt-0.5">-</div>
                        <div class="text-[11px] text-emerald-600/80 dark:text-emerald-400/80">Sudah JSON & ada referensi TH</div>
                    </div>

                    <div class="rounded-2xl border border-indigo-200/80 dark:border-indigo-900/70 bg-indigo-50/40 dark:bg-indigo-950/20 p-3.5">
                        <div class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300">100% Identik Referensi</div>
                        <div id="estStatIdentical" class="font-mono text-xl sm:text-2xl font-extrabold text-indigo-700 dark:text-indigo-400 mt-0.5">-</div>
                        <div class="text-[11px] text-indigo-600/80 dark:text-indigo-400/80">Susunan bangunan kembar persis</div>
                    </div>

                    <div class="rounded-2xl border border-amber-200/80 dark:border-amber-900/70 bg-amber-50/40 dark:bg-amber-950/20 p-3.5">
                        <div class="text-[11px] font-bold text-amber-700 dark:text-amber-300">Bank Data Akun Referensi</div>
                        <div id="estStatReferences" class="font-mono text-xl sm:text-2xl font-extrabold text-amber-700 dark:text-amber-400 mt-0.5">-</div>
                        <div class="text-[11px] text-amber-600/80 dark:text-amber-400/80">Akun dengan mineral valid</div>
                    </div>
                </div>

                {{-- Bar Filter Tab & Pencarian --}}
                <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex flex-wrap rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 p-1 gap-1">
                        <button type="button" onclick="MineralEstimationModal.setStatus('all')" id="est-tab-all"
                                class="est-modal-tab px-3 py-1.5 text-xs font-extrabold rounded-lg bg-slate-900 dark:bg-indigo-600 text-white cursor-pointer">
                            Semua (<span id="estTabCountAll">0</span>)
                        </button>
                        <button type="button" onclick="MineralEstimationModal.setStatus('ready')" id="est-tab-ready"
                                class="est-modal-tab px-3 py-1.5 text-xs font-bold rounded-lg text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white cursor-pointer">
                            Siap Estimasi (<span id="estTabCountReady">0</span>)
                        </button>
                        <button type="button" onclick="MineralEstimationModal.setStatus('identical')" id="est-tab-identical"
                                class="est-modal-tab px-3 py-1.5 text-xs font-bold rounded-lg text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white cursor-pointer">
                            Identik 100% (<span id="estTabCountIdentical">0</span>)
                        </button>
                        <button type="button" onclick="MineralEstimationModal.setStatus('no_json')" id="est-tab-no_json"
                                class="est-modal-tab px-3 py-1.5 text-xs font-bold rounded-lg text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white cursor-pointer">
                            Belum JSON (<span id="estTabCountNoJson">0</span>)
                        </button>
                    </div>

                    <input type="text"
                           id="estModalSearchInput"
                           oninput="MineralEstimationModal.renderRows()"
                           placeholder="Cari nama atau tag akun..."
                           class="w-full sm:w-64 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                {{-- Tabel Estimasi Mineral --}}
                <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
                    <div id="estModalLoading" class="hidden py-14 text-center text-xs text-slate-500 dark:text-slate-400">
                        <svg class="w-6 h-6 animate-spin text-emerald-600 mx-auto mb-2" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
                        </svg>
                        Menghitung estimasi mineral & mencocokkan referensi...
                    </div>

                    <div id="estModalTableWrap" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-800/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <tr>
                                    <th class="px-4 py-3 text-center w-12">#</th>
                                    <th class="px-4 py-3 text-left">Akun</th>
                                    <th class="px-4 py-3 text-center w-20">TH</th>
                                    <th class="px-4 py-3 text-left w-60">Status & Catatan</th>
                                    <th class="px-4 py-3 text-right w-44">Estimasi Mineral</th>
                                    <th class="px-4 py-3 text-left">Referensi Terdekat</th>
                                    <th class="px-4 py-3 text-right w-36">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="estModalTableBody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Footer Modal --}}
            <div class="px-5 py-3 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end shrink-0">
                <button type="button"
                        onclick="MineralEstimationModal.close()"
                        class="rounded-xl bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 text-white px-4 py-2 text-xs font-bold transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 5 (SUB-MODAL z-[60]): SIMPAN ESTIMASI / INPUT MINERAL DARI ESTIMASI --}}
    <div id="applyEstimateModal"
         onclick="if(event.target === this) ApplyEstimateModal.close()"
         class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/65 backdrop-blur-[2px] p-4">
        <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="px-5 py-4 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h3 id="estSaveModalTitle" class="text-base font-extrabold text-slate-900 dark:text-white">Simpan Estimasi Mineral</h3>
                    <p id="estSaveModalSub" class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-0.5"></p>
                </div>
                <button type="button" onclick="ApplyEstimateModal.close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                    ✕
                </button>
            </div>

            <form id="estSaveModalForm" method="POST" action="" class="p-5 space-y-4">
                @csrf
                <div id="estSaveModalHint" class="hidden rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 p-3 text-xs text-emerald-800 dark:text-emerald-200">
                    Angka di bawah sudah terisi otomatis berdasarkan akun referensi terdekat. Anda dapat langsung menyimpan atau menyesuaikannya sedikit.
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                        Nominal Mineral Gold / Elixir *
                    </label>
                    <input id="estSaveInputGe"
                           type="number"
                           step="1"
                           min="0"
                           name="war_mineral_ge"
                           placeholder="Contoh: 623700"
                           required
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 font-mono text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                        Nominal Dark Elixir (Opsional)
                    </label>
                    <input id="estSaveInputDe"
                           type="number"
                           step="1"
                           min="0"
                           name="war_mineral_de"
                           placeholder="Contoh: 6400"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 font-mono text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" name="apply_to_twins" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Terapkan juga ke akun lain dengan bangunan 100% identik</span>
                </label>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button"
                            onclick="ApplyEstimateModal.close()"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 text-xs font-bold shadow-xs cursor-pointer">
                        Simpan ke Akun
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 6 (SUB-MODAL z-[60]): RINCIAN SELISIH BANGUNAN TARGET VS REFERENSI --}}
    <div id="refCompareModal"
         onclick="if(event.target === this) RefCompareModal.close()"
         class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/65 backdrop-blur-[2px] p-3 sm:p-5">
        <div class="w-full max-w-3xl max-h-[88vh] flex flex-col rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="px-5 py-4 bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 id="refCompTitle" class="text-base font-extrabold text-slate-900 dark:text-white">
                        Perbandingan Bangunan vs Referensi
                    </h3>
                    <p id="refCompSub" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"></p>
                </div>
                <button type="button" onclick="RefCompareModal.close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                    ✕
                </button>
            </div>

            <div class="px-5 py-2.5 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-between gap-2 shrink-0">
                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input id="refCompOnlyDiff" type="checkbox" checked onchange="RefCompareModal.renderRows()" class="rounded border-slate-300 text-indigo-600">
                    <span>Hanya tampilkan item yang berbeda</span>
                </label>
                <span id="refCompBadge" class="font-mono text-xs font-extrabold text-amber-600 dark:text-amber-400"></span>
            </div>

            <div class="flex-1 overflow-y-auto">
                <div id="refCompLoading" class="hidden py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                    Memuat detail bangunan kedua akun...
                </div>

                <table id="refCompTable" class="hidden w-full text-left border-collapse text-xs">
                    <thead class="sticky top-0 bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-2.5 font-extrabold">Bangunan / Item</th>
                            <th id="refCompColTarget" class="px-4 py-2.5 font-extrabold text-indigo-600 dark:text-indigo-400">Akun Target</th>
                            <th id="refCompColRef" class="px-4 py-2.5 font-extrabold text-amber-600 dark:text-amber-400">Akun Referensi</th>
                            <th class="px-4 py-2.5 font-extrabold text-right">Selisih</th>
                        </tr>
                    </thead>
                    <tbody id="refCompTbody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                </table>
            </div>

            <div class="px-5 py-3 bg-slate-50 dark:bg-slate-800/70 border-t border-slate-200 dark:border-slate-800 flex justify-end shrink-0">
                <button type="button" onclick="RefCompareModal.close()" class="rounded-xl bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 text-white px-4 py-2 text-xs font-bold cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
<script>
function showAppModal(modalId) {
    if (typeof window.openModal === 'function') {
        window.openModal(modalId);
        return;
    }
    const modal = document.getElementById(modalId);
    const panel = modal?.querySelector('[data-modal-panel="true"]');
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    requestAnimationFrame(() => {
        modal.classList.remove('opacity-0');
        modal.classList.add('opacity-100');
        if (panel) {
            panel.classList.remove('opacity-0', 'scale-95', 'translate-y-3');
            panel.classList.add('opacity-100', 'scale-100', 'translate-y-0');
        }
    });
    document.body.classList.add('overflow-hidden');
}

function hideAppModal(modalId) {
    if (typeof window.closeModal === 'function') {
        window.closeModal(modalId);
        return;
    }
    const modal = document.getElementById(modalId);
    const panel = modal?.querySelector('[data-modal-panel="true"]');
    if (!modal) return;
    modal.classList.remove('opacity-100');
    modal.classList.add('opacity-0');
    if (panel) {
        panel.classList.remove('opacity-100', 'scale-100', 'translate-y-0');
        panel.classList.add('opacity-0', 'scale-95', 'translate-y-3');
    }
    setTimeout(() => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }, 200);
}

const AccountSearch = {
    apply() {
        const input = document.getElementById('accountSearchInput');
        const clearBtn = document.getElementById('accountSearchClearBtn');
        const countBadge = document.getElementById('accountSearchCount');
        if (!input) return;

        const rawQuery = input.value.trim();
        const query = rawQuery.toLowerCase();
        const isSearching = query.length > 0;

        if (clearBtn) clearBtn.classList.toggle('hidden', !isSearching);
        if (countBadge) countBadge.classList.toggle('hidden', !isSearching);

        // 1. Filter Kartu Akun
        const cards = document.querySelectorAll('[data-compare-card-id]');
        const matchedIds = new Set();

        cards.forEach(card => {
            const id = card.getAttribute('data-compare-card-id');
            const name = card.getAttribute('data-acc-name') || '';
            const tag = card.getAttribute('data-acc-tag') || '';
            const isMatch = !isSearching || name.includes(query) || tag.includes(query);

            card.classList.toggle('hidden', !isMatch);
            if (isMatch && id) {
                matchedIds.add(id);
            }
        });

        if (countBadge && isSearching) {
            countBadge.textContent = `${matchedIds.size}/${cards.length}`;
        }

        const cardsEmpty = document.getElementById('accountCardsSearchEmpty');
        const emptyQuerySpan = document.getElementById('accountSearchEmptyQuery');
        if (cardsEmpty) {
            if (emptyQuerySpan) emptyQuerySpan.textContent = rawQuery;
            cardsEmpty.classList.toggle('hidden', cards.length === 0 || matchedIds.size > 0);
        }

        // 2. Filter Kolom Akun pada Matriks Bangunan
        const matrixSection = document.getElementById('matrixComparisonSection');
        if (matrixSection) {
            matrixSection.classList.toggle('hidden', cards.length > 0 && matchedIds.size === 0);
            matrixSection.querySelectorAll('[data-matrix-acc-id]').forEach(cell => {
                const colAccId = cell.getAttribute('data-matrix-acc-id');
                cell.classList.toggle('hidden', isSearching && !matchedIds.has(colAccId));
            });
        }

        // 3. Filter Baris Riwayat Perubahan Mineral
        const logRows = document.querySelectorAll('[data-log-acc-name]');
        let visibleLogs = 0;
        logRows.forEach(row => {
            const logName = row.getAttribute('data-log-acc-name') || '';
            const logTag = row.getAttribute('data-log-acc-tag') || '';
            const isMatch = !isSearching || logName.includes(query) || logTag.includes(query);

            row.classList.toggle('hidden', !isMatch);
            if (isMatch) visibleLogs++;
        });

        const logsEmptyRow = document.getElementById('mineralLogsSearchEmpty');
        if (logsEmptyRow) {
            logsEmptyRow.classList.toggle('hidden', logRows.length === 0 || visibleLogs > 0);
        }
    },

    clear() {
        const input = document.getElementById('accountSearchInput');
        if (!input) return;
        input.value = '';
        this.apply();
        input.focus();
    }
};

const MatrixFilter = {
    abortController: null,

    async apply() {
        const form = document.getElementById('matrixFilterForm');
        const wrapper = document.getElementById('matrixTableWrapper');
        const catSelect = document.getElementById('matrixCatSelect');
        const onlyDiffCb = document.getElementById('matrixOnlyDiffCheckbox');
        if (!form || !wrapper || !catSelect || !onlyDiffCb) return;

        const catVal = catSelect.value;
        const onlyDiffVal = onlyDiffCb.checked ? '1' : '0';

        const url = new URL(form.action, window.location.origin);
        const thVal = form.querySelector('input[name="th"]')?.value;
        const scopeVal = form.querySelector('input[name="scope"]')?.value;

        if (thVal) url.searchParams.set('th', thVal);
        if (scopeVal) url.searchParams.set('scope', scopeVal);
        url.searchParams.set('cat', catVal);
        url.searchParams.set('only_diff', onlyDiffVal);

        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', url.toString());
        }
        document.querySelectorAll('form input[name="cat"]').forEach(el => el.value = catVal);
        document.querySelectorAll('form input[name="only_diff"]').forEach(el => el.value = onlyDiffVal);

        if (this.abortController) this.abortController.abort();
        this.abortController = new AbortController();

        wrapper.classList.add('opacity-50', 'pointer-events-none');

        try {
            const res = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: this.abortController.signal,
            });
            if (!res.ok) throw new Error('Gagal memuat filter tabel.');

            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextWrapper = doc.getElementById('matrixTableWrapper');

            if (nextWrapper) {
                wrapper.innerHTML = nextWrapper.innerHTML;
                AccountSearch.apply();
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                form.submit();
            }
        } finally {
            wrapper.classList.remove('opacity-50', 'pointer-events-none');
        }
    }
};

const TwoAccountsModal = {
    modalId: 'twoAccountsCompareModal',
    endpoint: @js($compareEndpointUrl),
    selected: [],
    lastPayload: null,

    toggleSelect(id, name) {
        const numId = Number(id);
        const idx = this.selected.findIndex(item => item.id === numId);

        if (idx !== -1) {
            this.selected.splice(idx, 1);
            this.syncSelectionUi();
            return;
        }

        if (this.selected.length >= 2) {
            this.selected.shift();
        }
        this.selected.push({ id: numId, name: name });
        this.syncSelectionUi();

        if (this.selected.length === 2) {
            this.openWithPair(this.selected[0].id, this.selected[1].id);
        }
    },

    clearSelection() {
        this.selected = [];
        this.syncSelectionUi();
    },

    syncSelectionUi() {
        const bar = document.getElementById('twoAccountsFloatingBar');
        const countEl = document.getElementById('floatingCompareCount');
        const namesEl = document.getElementById('floatingCompareNames');
        const goBtn = document.getElementById('floatingCompareGoBtn');

        document.querySelectorAll('[data-compare-card-id]').forEach(card => {
            const cardId = Number(card.getAttribute('data-compare-card-id'));
            const pos = this.selected.findIndex(s => s.id === cardId);
            const btn = card.querySelector('[data-compare-btn-id]');
            const lbl = card.querySelector('[data-compare-btn-label]');

            if (pos !== -1) {
                card.classList.add('ring-2', 'ring-amber-400');
                if (btn) {
                    btn.classList.remove('bg-white', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-200', 'border-slate-300', 'dark:border-slate-700');
                    btn.classList.add('bg-amber-500', 'text-slate-950', 'border-amber-500');
                }
                if (lbl) lbl.textContent = pos === 0 ? 'Akun A ✓' : 'Akun B ✓';
            } else {
                card.classList.remove('ring-2', 'ring-amber-400');
                if (btn) {
                    btn.classList.add('bg-white', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-200', 'border-slate-300', 'dark:border-slate-700');
                    btn.classList.remove('bg-amber-500', 'text-slate-950', 'border-amber-500');
                }
                if (lbl) lbl.textContent = 'Pilih 1v1';
            }
        });

        if (!bar) return;

        if (this.selected.length === 0) {
            bar.classList.add('hidden');
            return;
        }

        bar.classList.remove('hidden');
        if (countEl) countEl.textContent = String(this.selected.length);
        if (namesEl) {
            namesEl.textContent = this.selected.length === 1
                ? `${this.selected[0].name} — Pilih 1 akun lagi`
                : `${this.selected[0].name}  vs  ${this.selected[1].name}`;
        }
        if (goBtn) goBtn.disabled = this.selected.length < 2;
    },

    openSelected() {
        if (this.selected.length === 2) {
            this.openWithPair(this.selected[0].id, this.selected[1].id);
        }
    },

    openFromDropdown() {
        const selA = document.getElementById('compareSelectA');
        const selB = document.getElementById('compareSelectB');
        if (!selA || !selB || selA.options.length === 0) return;

        if (this.selected.length === 2) {
            this.openWithPair(this.selected[0].id, this.selected[1].id);
            return;
        }

        const idA = selA.options[0].value;
        const idB = selB.options.length > 1 ? selB.options[1].value : idA;
        this.openWithPair(idA, idB);
    },

    openWithPair(idA, idB) {
        const selA = document.getElementById('compareSelectA');
        const selB = document.getElementById('compareSelectB');
        if (selA) selA.value = String(idA);
        if (selB) selB.value = String(idB);

        showAppModal(this.modalId);
        this.fetchComparison();
    },

    swapAccounts() {
        const selA = document.getElementById('compareSelectA');
        const selB = document.getElementById('compareSelectB');
        if (!selA || !selB) return;

        const tmp = selA.value;
        selA.value = selB.value;
        selB.value = tmp;
        this.fetchComparison();
    },

    close() {
        hideAppModal(this.modalId);
    },

    async fetchComparison() {
        const idA = document.getElementById('compareSelectA')?.value;
        const idB = document.getElementById('compareSelectB')?.value;
        if (!idA || !idB) return;

        const loading = document.getElementById('twoCompLoading');
        const content = document.getElementById('twoCompContent');
        if (content) content.classList.add('hidden');
        if (loading) loading.classList.remove('hidden');

        try {
            const url = `${this.endpoint}?account_a=${encodeURIComponent(idA)}&account_b=${encodeURIComponent(idB)}`;
            const res = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memuat perbandingan 2 akun.');
            }

            this.lastPayload = data;
            this.renderSummary(data);
            this.renderTable();

            if (content) content.classList.remove('hidden');
        } catch (err) {
            alert(err.message || 'Terjadi kesalahan saat membandingkan akun.');
        } finally {
            if (loading) loading.classList.add('hidden');
        }
    },

    renderSummary(data) {
        const a = data.account_a;
        const b = data.account_b;
        const diff = data.mineral_diff;

        document.getElementById('twoCompThA').textContent = `TH ${a.th ?? '-'}`;
        document.getElementById('twoCompNameA').textContent = a.name;
        document.getElementById('twoCompTagA').textContent = a.tag;
        document.getElementById('twoCompGeA').textContent = a.mineral_ge_fmt;

        const deAEl = document.getElementById('twoCompDeA');
        if (a.mineral_de_fmt) {
            deAEl.textContent = `DE: ${a.mineral_de_fmt}`;
            deAEl.classList.remove('hidden');
        } else {
            deAEl.classList.add('hidden');
        }

        document.getElementById('twoCompThB').textContent = `TH ${b.th ?? '-'}`;
        document.getElementById('twoCompNameB').textContent = b.name;
        document.getElementById('twoCompTagB').textContent = b.tag;
        document.getElementById('twoCompGeB').textContent = b.mineral_ge_fmt;

        const deBEl = document.getElementById('twoCompDeB');
        if (b.mineral_de_fmt) {
            deBEl.textContent = `DE: ${b.mineral_de_fmt}`;
            deBEl.classList.remove('hidden');
        } else {
            deBEl.classList.add('hidden');
        }

        const geDiffEl = document.getElementById('twoCompGeDiff');
        geDiffEl.textContent = diff.ge_fmt;
        geDiffEl.className = 'font-mono text-lg sm:text-xl font-extrabold mt-1 ' + (
            diff.ge === null
                ? 'text-slate-400'
                : (diff.ge === 0
                    ? 'text-emerald-600'
                    : (diff.ge > 0 ? 'text-indigo-600' : 'text-rose-600'))
        );

        const deDiffEl = document.getElementById('twoCompDeDiff');
        if (diff.de_fmt !== null) {
            deDiffEl.textContent = `Selisih DE: ${diff.de_fmt}`;
            deDiffEl.classList.remove('hidden');
        } else {
            deDiffEl.classList.add('hidden');
        }

        document.getElementById('twoCompItemStatsBadge').textContent =
            `${data.diff_items} dari ${data.total_items} item berbeda`;

        document.getElementById('twoCompConclusion').textContent = data.conclusion;

        document.getElementById('twoCompColHeadA').textContent = `Akun A: ${a.name}`;
        document.getElementById('twoCompColHeadB').textContent = `Akun B: ${b.name}`;

        const catGrid = document.getElementById('twoCompCategoryGrid');
        catGrid.innerHTML = (data.category_stats || []).map(cs => {
            const delta = cs.score_a - cs.score_b;
            const deltaText = delta === 0 ? 'Sama (0)' : (delta > 0 ? `A +${delta}` : `B +${Math.abs(delta)}`);
            const deltaColor = delta === 0 ? 'text-emerald-600' : 'text-amber-600';

            return `
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 text-center">
                    <div class="text-[10px] font-bold text-slate-500 truncate">${this.escapeHtml(cs.category)}</div>
                    <div class="font-mono text-xs font-extrabold text-slate-900 mt-0.5">
                        ${cs.score_a} <span class="text-slate-400 font-normal">vs</span> ${cs.score_b}
                    </div>
                    <div class="font-mono text-[10px] font-extrabold ${deltaColor} mt-0.5">${deltaText}</div>
                </div>
            `;
        }).join('');
    },

    renderTable() {
        const data = this.lastPayload;
        const tbody = document.getElementById('twoCompTbody');
        if (!data || !tbody) return;

        const catFilter = document.getElementById('twoCompCatFilter')?.value || 'all';
        const onlyDiff = Boolean(document.getElementById('twoCompOnlyDiff')?.checked);
        const keyword = (document.getElementById('twoCompSearchInput')?.value || '').toLowerCase().trim();

        const filtered = (data.rows || []).filter(r => {
            if (catFilter !== 'all' && r.category !== catFilter) return false;
            if (onlyDiff && !r.is_diff) return false;
            if (keyword !== '' && !(r.name || '').toLowerCase().includes(keyword)) return false;
            return true;
        });

        if (filtered.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                        Tidak ada item bangunan yang cocok dengan filter ini.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = filtered.map(r => {
            const rowBg = r.is_diff
                ? 'bg-amber-50/35 hover:bg-amber-50/70'
                : 'hover:bg-slate-50/70';

            const classA = !r.a.exists
                ? 'text-slate-400 italic'
                : (r.status === 'a_higher'
                    ? 'font-extrabold text-emerald-600'
                    : (r.is_diff ? 'font-bold text-slate-800' : 'text-slate-600'));

            const classB = !r.b.exists
                ? 'text-slate-400 italic'
                : (r.status === 'b_higher'
                    ? 'font-extrabold text-emerald-600'
                    : (r.is_diff ? 'font-bold text-slate-800' : 'text-slate-600'));

            const badgeClass = !r.is_diff
                ? 'bg-slate-100 text-slate-500'
                : (r.status === 'a_higher'
                    ? 'bg-indigo-100 text-indigo-700'
                    : (r.status === 'b_higher'
                        ? 'bg-amber-100 text-amber-800'
                        : 'bg-rose-100 text-rose-700'));

            return `
                <tr class="${rowBg} transition">
                    <td class="px-4 py-2.5">
                        <div class="font-bold text-slate-900">${this.escapeHtml(r.name)}</div>
                        <span class="inline-block mt-0.5 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">
                            ${this.escapeHtml(r.sub_group_name)}
                        </span>
                    </td>
                    <td class="px-4 py-2.5 font-mono ${classA}">${this.escapeHtml(r.a.text)}</td>
                    <td class="px-4 py-2.5 font-mono ${classB}">${this.escapeHtml(r.b.text)}</td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        <span class="inline-block rounded-md px-2 py-0.5 font-mono text-[11px] font-extrabold ${badgeClass}">
                            ${this.escapeHtml(r.diff_label)}
                        </span>
                    </td>
                </tr>
            `;
        }).join('');
    },

    escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&')
            .replace(/</g, '<')
            .replace(/>/g, '>')
            .replace(/"/g, '"');
    }
};

const DefenseDetailModal = {
    modalId: 'defenseDetailModal',
    cache: {},
    currentAccountId: null,

    async open(meta) {
        this.currentAccountId = String(meta.id);

        const groupSelect = document.getElementById('defModalGroupSelect');
        const searchInput = document.getElementById('defModalSearchInput');
        if (groupSelect) groupSelect.value = 'all_defense';
        if (searchInput) searchInput.value = '';

        document.getElementById('defModalRankBadge').textContent = `#${meta.rank}`;
        document.getElementById('defModalTitle').textContent = meta.name;
        document.getElementById('defModalSub').textContent = `${meta.tag} • TH ${meta.th}`;
        document.getElementById('defModalMineral').textContent = meta.mineral_de
            ? `${meta.mineral_ge} (DE: ${meta.mineral_de})`
            : meta.mineral_ge;
        document.getElementById('defModalFullLink').href = meta.show_url;

        showAppModal(this.modalId);

        if (this.cache[this.currentAccountId]) {
            this.populateGroupOptions(this.cache[this.currentAccountId]);
            this.renderRows();
            return;
        }

        const loading = document.getElementById('defModalLoading');
        const table = document.getElementById('defModalTable');
        const empty = document.getElementById('defModalEmpty');
        const emptyText = document.getElementById('defModalEmptyText');

        if (table) table.classList.add('hidden');
        if (empty) empty.classList.add('hidden');
        if (loading) loading.classList.remove('hidden');

        try {
            const res = await fetch(meta.api_url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await res.json();

            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memuat data bangunan.');
            }

            this.cache[this.currentAccountId] = data;
            this.populateGroupOptions(data);
            this.renderRows();
        } catch (err) {
            if (table) table.classList.add('hidden');
            if (empty) empty.classList.remove('hidden');
            if (emptyText) {
                emptyText.textContent = err.message || 'Gagal mengambil data bangunan.';
            }
        } finally {
            if (loading) loading.classList.add('hidden');
        }
    },

    close() {
        hideAppModal(this.modalId);
    },

    populateGroupOptions(data) {
        const select = document.getElementById('defModalGroupSelect');
        if (!select || !Array.isArray(data.groups)) return;

        select.innerHTML = data.groups.map(g =>
            `<option value="${this.escapeHtml(g.slug)}">${this.escapeHtml(g.label)} (${g.count})</option>`
        ).join('');

        select.value = 'all_defense';
    },

    renderRows() {
        const data = this.cache[this.currentAccountId];
        const table = document.getElementById('defModalTable');
        const tbody = document.getElementById('defModalTbody');
        const empty = document.getElementById('defModalEmpty');
        const emptyText = document.getElementById('defModalEmptyText');

        if (!data || !Array.isArray(data.items) || data.items.length === 0) {
            if (table) table.classList.add('hidden');
            if (empty) empty.classList.remove('hidden');
            if (emptyText) {
                emptyText.textContent = 'Akun ini belum memiliki data bangunan hasil sinkronisasi JSON.';
            }
            return;
        }

        const selectedSlug = document.getElementById('defModalGroupSelect')?.value || 'all_defense';
        const keyword = (document.getElementById('defModalSearchInput')?.value || '').toLowerCase().trim();

        const filtered = data.items.filter(item => {
            let matchGroup = true;
            if (selectedSlug === 'all_defense') {
                matchGroup = Boolean(item.is_defense);
            } else if (selectedSlug !== 'all_buildings') {
                matchGroup = item.sub_category_slug === selectedSlug;
            }

            const matchSearch = keyword === '' || (item.name || '').toLowerCase().includes(keyword);
            return matchGroup && matchSearch;
        });

        if (filtered.length === 0) {
            if (table) table.classList.add('hidden');
            if (empty) empty.classList.remove('hidden');
            if (emptyText) {
                emptyText.textContent = 'Tidak ada bangunan pada kelompok / pencarian ini.';
            }
            return;
        }

        if (empty) empty.classList.add('hidden');
        if (table) table.classList.remove('hidden');

        tbody.innerHTML = filtered.map(item => `
            <tr class="hover:bg-slate-50/80 transition">
                <td class="px-5 py-2.5 font-bold text-slate-900">${this.escapeHtml(item.name)}</td>
                <td class="px-3.5 py-2.5 hidden sm:table-cell">
                    <span class="inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">
                        ${this.escapeHtml(item.group)}
                    </span>
                </td>
                <td class="px-3.5 py-2.5 text-center font-mono font-bold text-slate-600">
                    ${item.count}x
                </td>
                <td class="px-5 py-2.5 font-mono font-extrabold text-indigo-600">
                    ${this.escapeHtml(item.levels_text)}
                </td>
            </tr>
        `).join('');
    },

    escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&')
            .replace(/</g, '<')
            .replace(/>/g, '>')
            .replace(/"/g, '"');
    }
};

const MineralModal = {
    modalId: 'mineralInputModal',

    open(accountId, name, tag, ge, de, upgradeNote) {
        const form = document.getElementById('mineralModalForm');
        const title = document.getElementById('mineralModalTitle');
        const sub = document.getElementById('mineralModalSub');
        const inputGe = document.getElementById('mineralInputGe');
        const inputDe = document.getElementById('mineralInputDe');
        const banner = document.getElementById('mineralModalUpgradeBanner');

        form.action = `/accounts/${accountId}/update-mineral`;
        title.textContent = ge ? 'Perbarui Data Mineral' : 'Masukkan Data Mineral';
        sub.textContent = `${name} (${tag})`;
        inputGe.value = ge || '';
        inputDe.value = de || '';

        if (upgradeNote) {
            banner.textContent = `Catatan Upgrade JSON: ${upgradeNote}`;
            banner.classList.remove('hidden');
        } else {
            banner.classList.add('hidden');
        }

        showAppModal(this.modalId);
        setTimeout(() => inputGe.focus(), 100);
    },

    close() {
        hideAppModal(this.modalId);
    }
};

const MineralEstimationModal = {
    modalId: 'mineralEstimationModal',
    endpoint: @js($estimationEndpointUrl),
    cache: {},
    currentTh: '',
    currentStatus: 'all',
    currentPayload: null,

    open(initialTh = null) {
        const modal = document.getElementById(this.modalId);
        const thSelect = document.getElementById('estModalThSelect');
        if (!modal) return;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');

        if (initialTh !== null && thSelect) {
            thSelect.value = String(initialTh);
        }
        this.currentTh = thSelect ? thSelect.value : '';
        this.loadData(this.currentTh);
    },

    close() {
        const modal = document.getElementById(this.modalId);
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    },

    changeTh(thVal) {
        this.currentTh = String(thVal ?? '');
        this.loadData(this.currentTh);
    },

    async loadData(thVal = '') {
        const key = thVal || 'all';
        if (this.cache[key]) {
            this.applyPayload(this.cache[key]);
            return;
        }

        const loading = document.getElementById('estModalLoading');
        const tableWrap = document.getElementById('estModalTableWrap');
        if (tableWrap) tableWrap.classList.add('hidden');
        if (loading) loading.classList.remove('hidden');

        try {
            const url = new URL(this.endpoint, window.location.origin);
            if (thVal) url.searchParams.set('th', thVal);

            const res = await fetch(url.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memuat estimasi mineral.');
            }

            this.cache[key] = data;
            this.applyPayload(data);
        } catch (err) {
            alert(err.message || 'Gagal memuat data estimasi mineral.');
        } finally {
            if (loading) loading.classList.add('hidden');
            if (tableWrap) tableWrap.classList.remove('hidden');
        }
    },

    applyPayload(data) {
        this.currentPayload = data;

        const stats = data.stats || {};
        document.getElementById('estStatMissing').textContent = stats.total_missing ?? 0;
        document.getElementById('estStatReady').textContent = stats.ready_estimated ?? 0;
        document.getElementById('estStatIdentical').textContent = stats.identical_count ?? 0;
        document.getElementById('estStatReferences').textContent = stats.total_references ?? 0;

        const counts = data.counts || {};
        document.getElementById('estTabCountAll').textContent = counts.all ?? 0;
        document.getElementById('estTabCountReady').textContent = counts.ready ?? 0;
        document.getElementById('estTabCountIdentical').textContent = counts.identical ?? 0;
        document.getElementById('estTabCountNoJson').textContent = counts.no_json ?? 0;

        this.renderRows();
    },

    setStatus(status) {
        this.currentStatus = status;
        document.querySelectorAll('.est-modal-tab').forEach(btn => {
            btn.classList.remove('bg-slate-900', 'dark:bg-indigo-600', 'text-white', 'font-extrabold');
            btn.classList.add('text-slate-600', 'dark:text-slate-300', 'font-bold');
        });
        const activeBtn = document.getElementById('est-tab-' + status);
        if (activeBtn) {
            activeBtn.classList.add('bg-slate-900', 'dark:bg-indigo-600', 'text-white', 'font-extrabold');
            activeBtn.classList.remove('text-slate-600', 'dark:text-slate-300', 'font-bold');
        }
        this.renderRows();
    },

    renderRows() {
        const tbody = document.getElementById('estModalTableBody');
        if (!tbody || !this.currentPayload) return;

        const allRows = this.currentPayload.estimations || [];
        const keyword = (document.getElementById('estModalSearchInput')?.value || '').toLowerCase().trim();

        const filtered = allRows.filter(est => {
            if (this.currentStatus === 'ready' && !est.can_estimate) return false;
            if (this.currentStatus === 'identical' && !est.is_identical_match) return false;
            if (this.currentStatus === 'no_json' && est.has_json) return false;

            if (keyword !== '') {
                const hay = `${est.account.name || ''} ${est.account.tag || ''}`.toLowerCase();
                if (!hay.includes(keyword)) return false;
            }
            return true;
        });

        if (filtered.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center">
                        <div class="text-sm font-extrabold text-slate-900 dark:text-white">
                            Tidak Ada Akun pada Filter Ini
                        </div>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Semua akun pada filter ini sudah memiliki data mineral, atau coba ubah filter Town Hall / tab status.
                        </p>
                    </td>
                </tr>
            `;
            return;
        }

        const toneMap = {
            emerald: 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
            indigo:  'bg-indigo-50 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800',
            amber:   'bg-amber-50 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800',
            slate:   'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
        };

        tbody.innerHTML = filtered.map((est, idx) => {
            const acc = est.account;
            const badgeCls = toneMap[est.confidence_tone] || toneMap.slate;

            const warBadge = acc.is_war_roster
                ? `<span class="rounded bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 px-1.5 py-0.5 text-[10px] font-extrabold">War</span>`
                : '';

            const scoreHtml = est.has_json
                ? `<div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Def: <strong class="text-slate-700 dark:text-slate-300">${est.def_score}</strong> •
                        Hero: <strong class="text-slate-700 dark:text-slate-300">${est.hero_score}</strong>
                   </div>`
                : '';

            const estimateHtml = est.can_estimate
                ? `<div class="text-base font-extrabold text-amber-600 dark:text-amber-400">± ${this.esc(est.estimated_ge_fmt)}</div>
                   ${est.estimated_de_fmt ? `<div class="text-[11px] font-bold text-purple-600 dark:text-purple-400 mt-0.5">DE: ± ${this.esc(est.estimated_de_fmt)}</div>` : ''}
                   ${est.range_text ? `<div class="text-[10px] text-slate-400 mt-1">${this.esc(est.range_text)}</div>` : ''}`
                : `<span class="text-xs text-slate-400">-</span>`;

            const refsHtml = (est.references && est.references.length > 0)
                ? `<div class="space-y-1.5">
                    ${est.references.map((r, rIdx) => {
                        const simCls = r.is_weight_identical
                            ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300'
                            : 'bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300';
                        const diffLine = (!r.is_weight_identical && r.diff_highlights && r.diff_highlights.length > 0)
                            ? `<div class="text-[10px] text-slate-400 truncate max-w-xs">Beda: ${this.esc(r.diff_highlights.join(', '))}</div>`
                            : '';

                        return `
                            <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 px-2.5 py-1.5 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-mono text-[10px] font-extrabold text-slate-400">#${rIdx + 1}</span>
                                        <span class="font-bold text-slate-800 dark:text-slate-100 truncate">${this.esc(r.name)}</span>
                                        <span class="rounded px-1.5 py-0.5 font-mono text-[10px] font-extrabold ${simCls}">${r.similarity}%</span>
                                    </div>
                                    ${diffLine}
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-mono text-xs font-extrabold text-amber-600 dark:text-amber-400">${this.esc(r.mineral_ge_fmt)}</span>
                                    <button type="button"
                                            onclick="RefCompareModal.open(${acc.id}, ${r.id})"
                                            class="rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 px-2 py-1 text-[10px] font-bold text-indigo-600 dark:text-indigo-400 transition cursor-pointer">
                                        Selisih
                                    </button>
                                </div>
                            </div>
                        `;
                    }).join('')}
                   </div>`
                : `<span class="text-xs text-slate-400">Tidak ada referensi</span>`;

            const safeNameAttr = this.esc(acc.name);
            const safeTagAttr = this.esc(acc.tag);

            const actionBtn = est.can_estimate
                ? `<button type="button"
                           data-acc-id="${acc.id}"
                           data-acc-name="${safeNameAttr}"
                           data-acc-tag="${safeTagAttr}"
                           data-est-ge="${est.estimated_ge ?? ''}"
                           data-est-de="${est.estimated_de ?? ''}"
                           data-from-est="1"
                           onclick="ApplyEstimateModal.openFromBtn(this)"
                           class="inline-flex items-center justify-center rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white py-2 px-3 text-xs font-extrabold shadow-xs transition cursor-pointer">
                       Simpan Estimasi
                   </button>`
                : `<button type="button"
                           data-acc-id="${acc.id}"
                           data-acc-name="${safeNameAttr}"
                           data-acc-tag="${safeTagAttr}"
                           data-est-ge=""
                           data-est-de=""
                           data-from-est="0"
                           onclick="ApplyEstimateModal.openFromBtn(this)"
                           class="inline-flex items-center justify-center rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white py-2 px-3 text-xs font-extrabold shadow-xs transition cursor-pointer">
                       + Input Manual
                   </button>`;

            return `
                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                    <td class="px-4 py-3 text-center font-mono text-xs font-bold text-slate-400 align-top">${idx + 1}</td>
                    <td class="px-4 py-3 align-top">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-extrabold text-slate-900 dark:text-white">${this.esc(acc.name)}</span>
                            ${warBadge}
                        </div>
                        <div class="font-mono text-[11px] text-slate-400 mt-0.5">${this.esc(acc.tag)}</div>
                        ${scoreHtml}
                    </td>
                    <td class="px-4 py-3 text-center align-top">
                        <span class="inline-block rounded-md bg-indigo-600 text-white px-2 py-0.5 font-mono text-xs font-extrabold">
                            TH ${acc.th ?? '-'}
                        </span>
                    </td>
                    <td class="px-4 py-3 align-top">
                        <span class="inline-block rounded-lg border px-2 py-0.5 text-[11px] font-extrabold ${badgeCls}">
                            ${this.esc(est.confidence_label)}
                        </span>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                            ${this.esc(est.direction_note)}
                        </p>
                    </td>
                    <td class="px-4 py-3 text-right align-top font-mono">${estimateHtml}</td>
                    <td class="px-4 py-3 align-top">${refsHtml}</td>
                    <td class="px-4 py-3 text-right align-top">${actionBtn}</td>
                </tr>
            `;
        }).join('');
    },

    esc(s) {
        return String(s ?? '')
            .replace(/&/g, '&')
            .replace(/</g, '<')
            .replace(/>/g, '>')
            .replace(/"/g, '"');
    }
};

const ApplyEstimateModal = {
    openFromBtn(btn) {
        this.open(
            btn.getAttribute('data-acc-id'),
            btn.getAttribute('data-acc-name'),
            btn.getAttribute('data-acc-tag'),
            btn.getAttribute('data-est-ge'),
            btn.getAttribute('data-est-de'),
            btn.getAttribute('data-from-est') === '1'
        );
    },

    open(accountId, name, tag, estGe, estDe, isFromEstimate) {
        const modal = document.getElementById('applyEstimateModal');
        const form = document.getElementById('estSaveModalForm');
        const title = document.getElementById('estSaveModalTitle');
        const sub = document.getElementById('estSaveModalSub');
        const hint = document.getElementById('estSaveModalHint');
        const inputGe = document.getElementById('estSaveInputGe');
        const inputDe = document.getElementById('estSaveInputDe');

        form.action = `/accounts/${accountId}/update-mineral`;
        title.textContent = isFromEstimate ? 'Simpan Estimasi Mineral' : 'Input Mineral Akun';
        sub.textContent = `${name} (${tag})`;
        inputGe.value = estGe || '';
        inputDe.value = estDe || '';

        if (isFromEstimate) {
            hint.classList.remove('hidden');
        } else {
            hint.classList.add('hidden');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => inputGe.focus(), 50);
    },

    close() {
        const modal = document.getElementById('applyEstimateModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
};

const RefCompareModal = {
    endpoint: @js($estimationCompareUrl),
    payload: null,

    async open(targetId, refId) {
        const modal = document.getElementById('refCompareModal');
        const loading = document.getElementById('refCompLoading');
        const table = document.getElementById('refCompTable');

        table.classList.add('hidden');
        loading.classList.remove('hidden');
        modal.classList.remove('hidden');
        modal.classList.add('flex');

        try {
            const url = `${this.endpoint}?target_id=${encodeURIComponent(targetId)}&ref_id=${encodeURIComponent(refId)}`;
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error('Gagal memuat perbandingan.');

            this.payload = data;
            document.getElementById('refCompTitle').textContent = `${data.target.name} vs ${data.reference.name}`;
            document.getElementById('refCompSub').textContent = `TH ${data.target.th} • Skor Pertahanan: ${data.target.def_score} vs ${data.reference.def_score}`;
            document.getElementById('refCompBadge').textContent = `Mineral Ref: ${data.reference.mineral_ge}`;
            document.getElementById('refCompColTarget').textContent = `Target: ${data.target.name}`;
            document.getElementById('refCompColRef').textContent = `Ref: ${data.reference.name}`;

            this.renderRows();
            table.classList.remove('hidden');
        } catch (e) {
            alert(e.message || 'Gagal mengambil data.');
            this.close();
        } finally {
            loading.classList.add('hidden');
        }
    },

    renderRows() {
        if (!this.payload) return;
        const onlyDiff = document.getElementById('refCompOnlyDiff').checked;
        const tbody = document.getElementById('refCompTbody');

        const rows = this.payload.rows.filter(r => !onlyDiff || r.is_diff);
        if (rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Semua bangunan kedua akun identik!</td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => `
            <tr class="${r.is_diff ? 'bg-amber-50/35 dark:bg-amber-950/15' : ''}">
                <td class="px-4 py-2.5">
                    <div class="font-bold text-slate-900 dark:text-white">${this.esc(r.name)}</div>
                    <span class="text-[10px] text-slate-400">${this.esc(r.sub_group)}</span>
                </td>
                <td class="px-4 py-2.5 font-mono ${r.status === 'target_higher' ? 'font-extrabold text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-300'}">
                    ${this.esc(r.target_txt)}
                </td>
                <td class="px-4 py-2.5 font-mono ${r.status === 'ref_higher' ? 'font-extrabold text-amber-600 dark:text-amber-400' : 'text-slate-700 dark:text-slate-300'}">
                    ${this.esc(r.ref_txt)}
                </td>
                <td class="px-4 py-2.5 text-right font-mono text-[11px] font-extrabold text-slate-600 dark:text-slate-300">
                    ${this.esc(r.diff_text)}
                </td>
            </tr>
        `).join('');
    },

    close() {
        const modal = document.getElementById('refCompareModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    },

    esc(s) {
        return String(s ?? '')
            .replace(/&/g, '&')
            .replace(/</g, '<')
            .replace(/>/g, '>')
            .replace(/"/g, '"');
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    if (params.get('open_estimation') === '1') {
        const thParam = params.get('th') || '';
        MineralEstimationModal.open(thParam);
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;

    const applyModal = document.getElementById('applyEstimateModal');
    const refModal = document.getElementById('refCompareModal');
    const estModal = document.getElementById('mineralEstimationModal');

    if (applyModal && !applyModal.classList.contains('hidden')) {
        ApplyEstimateModal.close();
        return;
    }
    if (refModal && !refModal.classList.contains('hidden')) {
        RefCompareModal.close();
        return;
    }
    if (estModal && !estModal.classList.contains('hidden')) {
        MineralEstimationModal.close();
    }
});
</script>
@include('accounts.partials.war-roster-scripts')
@endpush
@endsection