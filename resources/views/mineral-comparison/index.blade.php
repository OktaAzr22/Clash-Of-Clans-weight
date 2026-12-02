@extends('layouts.app')

@section('title', 'Perbandingan Mineral & Bangunan per TH')

@section('content')
@php
    $modalSubCategories = \App\Models\CocSubCategory::orderBy('sort_order')->get();
    $compareEndpointUrl = route('mineral-comparison.compare-two');
@endphp

<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400 mb-1">
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                Audit Bobot & Log Mineral • Per Town Hall
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Perbandingan Semua Akun TH {{ $selectedTh }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Lihat selisih mineral seluruh akun pada TH yang sama, cek rincian bangunan pertahanan tiap akun, atau bandingkan 2 akun pilihan secara berdampingan.
            </p>
        </div>

        {{-- Tombol Bandingkan 2 Akun & Filter Status --}}
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button"
                    onclick="TwoAccountsModal.openFromDropdown()"
                    class="inline-flex items-center gap-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 px-4 py-2.5 text-xs sm:text-sm font-extrabold shadow-xs transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                </svg>
                <span>Bandingkan 2 Akun (1 vs 1)</span>
            </button>

            <form method="GET" action="{{ route('mineral-comparison.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="th" value="{{ $selectedTh }}">
                <input type="hidden" name="cat" value="{{ $category }}">
                <input type="hidden" name="only_diff" value="{{ $onlyDiff ? '1' : '0' }}">

                <select name="scope"
                        onchange="this.form.submit()"
                        class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="all" @selected($scope === 'all')>Semua Akun TH {{ $selectedTh }}</option>
                    <option value="roster" @selected($scope === 'roster')>Hanya Peserta Ikut War</option>
                    <option value="needs_update" @selected($scope === 'needs_update')>
                        Perlu Update Mineral ({{ $needsUpdateTotal }})
                    </option>
                </select>
            </form>
        </div>
    </div>

    {{-- TAB TOWN HALL --}}
    @if ($availableThs->isNotEmpty())
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            @foreach ($availableThs as $th)
                <a href="{{ route('mineral-comparison.index', ['th' => $th, 'scope' => $scope, 'cat' => $category, 'only_diff' => $onlyDiff ? '1' : '0']) }}"
                   class="shrink-0 rounded-xl px-4 py-2 text-xs sm:text-sm font-extrabold border transition
                   {{ (int) $selectedTh === (int) $th
                       ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs'
                       : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                    TH {{ $th }}
                </a>
            @endforeach
        </div>
    @endif

    @if ($accounts->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-6 py-12 text-center">
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Tidak Ada Akun pada Filter Ini</h2>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Pilih tab Town Hall lain atau ubah filter di kanan atas.
            </p>
        </div>
    @else
        {{-- BAGIAN 1: RINGKASAN SEMUA AKUN DI TH TERPILIH --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($accountCards as $card)
                @php
                    $acc = $card['account'];
                    $mDiff = $card['mineral_diff'];
                    $defApiUrl = route('mineral-comparison.account-defenses', $acc->id);
                @endphp
                <div data-compare-card-id="{{ $acc->id }}"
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

        {{-- BAGIAN 2: MATRIKS RINCIAN SEMUA AKUN DI TH TERPILIH --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                        Rincian Perbandingan Bangunan Semua Akun TH {{ $selectedTh }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan seluruh akun berdampingan agar mudah melihat item mana yang membuat mineral berbeda.
                    </p>
                </div>

                {{-- Filter Kategori Bangunan --}}
                <form method="GET" action="{{ route('mineral-comparison.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="th" value="{{ $selectedTh }}">
                    <input type="hidden" name="scope" value="{{ $scope }}">

                    <select name="cat"
                            onchange="this.form.submit()"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-xs font-bold text-slate-800 dark:text-slate-100">
                        <option value="all" @selected($category === 'all')>Semua Kategori</option>
                        <option value="Pertahanan" @selected($category === 'Pertahanan')>Pertahanan (Penentu Bobot)</option>
                        <option value="Hero" @selected($category === 'Hero')>Hero</option>
                        <option value="Sumber Daya" @selected($category === 'Sumber Daya')>Sumber Daya</option>
                        <option value="Pasukan" @selected($category === 'Pasukan')>Pasukan / Utilitas</option>
                        <option value="Tembok & Jebakan" @selected($category === 'Tembok & Jebakan')>Tembok & Jebakan</option>
                    </select>

                    <label class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox"
                               name="only_diff"
                               value="1"
                               @checked($onlyDiff)
                               onchange="this.form.submit()"
                               class="rounded border-slate-300 text-indigo-600">
                        <span>Hanya yang Berbeda</span>
                    </label>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="sticky left-0 z-10 bg-slate-50 dark:bg-slate-800 px-4 py-3 font-extrabold min-w-[180px] border-r border-slate-200/80 dark:border-slate-700">
                                Bangunan / Item
                            </th>
                            @foreach ($accounts as $idx => $acc)
                                <th class="px-3.5 py-3 min-w-[145px]">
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
                                    <td class="px-3.5 py-2.5 font-mono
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
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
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

{{-- MODAL PERBANDINGAN KHUSUS 2 AKUN (HEAD-TO-HEAD: MINERAL + DETAIL BANGUNAN) --}}
<div id="twoAccountsCompareModal"
     onclick="if(event.target === this) TwoAccountsModal.close()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/65 backdrop-blur-[2px] p-2.5 sm:p-5">
    <div class="w-full max-w-5xl max-h-[92vh] flex flex-col rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
        {{-- Header Modal --}}
        <div class="px-5 py-4 bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                    Head-to-Head Comparison
                </div>
                <h3 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">
                    Perbandingan Detail 2 Akun (Mineral & Bangunan)
                </h3>
            </div>
            <button type="button"
                    onclick="TwoAccountsModal.close()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-200/60 dark:hover:bg-slate-800 transition cursor-pointer">
                ✕
            </button>
        </div>

        {{-- Pemilih Akun A vs Akun B --}}
        <div class="px-5 py-3.5 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 shrink-0">
            <div class="grid grid-cols-1 md:grid-cols-[1fr_auto_1fr] items-center gap-2.5">
                <div>
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 mb-1">
                        Akun A (Kiri)
                    </label>
                    <select id="compareSelectA"
                            onchange="TwoAccountsModal.fetchComparison()"
                            class="w-full rounded-xl border-2 border-indigo-300 dark:border-indigo-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs sm:text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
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
                            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 p-2 text-slate-700 dark:text-slate-200 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </button>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-amber-600 dark:text-amber-400 mb-1">
                        Akun B (Kanan)
                    </label>
                    <select id="compareSelectB"
                            onchange="TwoAccountsModal.fetchComparison()"
                            class="w-full rounded-xl border-2 border-amber-300 dark:border-amber-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs sm:text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                        @foreach ($allAccountsForCompare as $optAcc)
                            <option value="{{ $optAcc->id }}">
                                TH {{ $optAcc->town_hall_level ?? '-' }} • {{ $optAcc->name }} ({{ $optAcc->tag }}) — {{ $optAcc->war_mineral_ge !== null ? number_format($optAcc->war_mineral_ge, 0, ',', '.') : 'Belum mineral' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Body Konten Perbandingan --}}
        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            <div id="twoCompLoading" class="hidden py-14 text-center text-xs text-slate-500 dark:text-slate-400">
                <svg class="w-6 h-6 animate-spin text-indigo-600 mx-auto mb-2" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
                </svg>
                Membandingkan mineral & detail bangunan kedua akun...
            </div>

            <div id="twoCompContent" class="hidden space-y-4">
                {{-- Kartu Ringkasan Mineral & Selisih --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-stretch">
                    {{-- Ringkasan Akun A --}}
                    <div class="rounded-xl border border-indigo-200 dark:border-indigo-900/80 bg-indigo-50/40 dark:bg-indigo-950/25 p-3.5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Akun A</span>
                                <span id="twoCompThA" class="rounded bg-indigo-100 dark:bg-indigo-900/70 px-2 py-0.5 font-mono text-[10px] font-extrabold text-indigo-800 dark:text-indigo-200">TH -</span>
                            </div>
                            <div id="twoCompNameA" class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white mt-1 truncate">-</div>
                            <div id="twoCompTagA" class="font-mono text-[11px] text-slate-400">-</div>
                        </div>
                        <div class="mt-3 pt-2.5 border-t border-indigo-200/60 dark:border-indigo-800/50">
                            <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Mineral Gold / Elixir</div>
                            <div id="twoCompGeA" class="font-mono text-lg font-extrabold text-amber-600 dark:text-amber-400">-</div>
                            <div id="twoCompDeA" class="font-mono text-[11px] font-bold text-purple-600 dark:text-purple-400 hidden"></div>
                        </div>
                    </div>

                    {{-- Selisih di Tengah --}}
                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 p-3.5 flex flex-col items-center justify-center text-center">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Selisih Mineral (A − B)
                        </div>
                        <div id="twoCompGeDiff" class="font-mono text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white mt-1">
                            -
                        </div>
                        <div id="twoCompDeDiff" class="font-mono text-[11px] font-bold text-purple-600 dark:text-purple-400 mt-0.5 hidden"></div>
                        <div id="twoCompItemStatsBadge" class="mt-2.5 inline-block rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 px-2.5 py-1 text-[11px] font-bold text-slate-700 dark:text-slate-300">
                            0 item berbeda
                        </div>
                    </div>

                    {{-- Ringkasan Akun B --}}
                    <div class="rounded-xl border border-amber-200 dark:border-amber-900/80 bg-amber-50/40 dark:bg-amber-950/20 p-3.5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-600 dark:text-amber-400">Akun B</span>
                                <span id="twoCompThB" class="rounded bg-amber-100 dark:bg-amber-900/70 px-2 py-0.5 font-mono text-[10px] font-extrabold text-amber-800 dark:text-amber-200">TH -</span>
                            </div>
                            <div id="twoCompNameB" class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white mt-1 truncate">-</div>
                            <div id="twoCompTagB" class="font-mono text-[11px] text-slate-400">-</div>
                        </div>
                        <div class="mt-3 pt-2.5 border-t border-amber-200/60 dark:border-amber-800/50">
                            <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Mineral Gold / Elixir</div>
                            <div id="twoCompGeB" class="font-mono text-lg font-extrabold text-amber-600 dark:text-amber-400">-</div>
                            <div id="twoCompDeB" class="font-mono text-[11px] font-bold text-purple-600 dark:text-purple-400 hidden"></div>
                        </div>
                    </div>
                </div>

                {{-- Kesimpulan Otomatis 1 vs 1 --}}
                <div id="twoCompConclusion" class="rounded-xl bg-indigo-50/80 dark:bg-indigo-950/40 border border-indigo-200/80 dark:border-indigo-800/70 px-4 py-3 text-xs font-semibold text-indigo-950 dark:text-indigo-200"></div>

                {{-- Skor Kategori Berdampingan --}}
                <div id="twoCompCategoryGrid" class="grid grid-cols-2 sm:grid-cols-5 gap-2"></div>

                {{-- Filter Bar Detail Bangunan --}}
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5 pt-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <select id="twoCompCatFilter"
                                onchange="TwoAccountsModal.renderTable()"
                                class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                            <option value="all">Semua Kategori</option>
                            <option value="Pertahanan">Pertahanan (Penentu Bobot)</option>
                            <option value="Hero">Hero</option>
                            <option value="Sumber Daya">Sumber Daya</option>
                            <option value="Pasukan">Pasukan / Utilitas</option>
                            <option value="Tembok & Jebakan">Tembok & Jebakan</option>
                        </select>

                        <label class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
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
                           class="w-full sm:w-56 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                {{-- Tabel Rincian Bangunan Akun A vs Akun B --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-4 py-2.5 font-extrabold">Bangunan / Item</th>
                                    <th id="twoCompColHeadA" class="px-4 py-2.5 font-extrabold text-indigo-700 dark:text-indigo-300">Akun A</th>
                                    <th id="twoCompColHeadB" class="px-4 py-2.5 font-extrabold text-amber-700 dark:text-amber-300">Akun B</th>
                                    <th class="px-4 py-2.5 font-extrabold text-right">Status / Selisih</th>
                                </tr>
                            </thead>
                            <tbody id="twoCompTbody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer Modal --}}
        <div class="px-5 py-3 bg-slate-50 dark:bg-slate-800/70 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end shrink-0">
            <button type="button"
                    onclick="TwoAccountsModal.close()"
                    class="rounded-xl bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-4 py-2 text-xs font-bold transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- MODAL RINCIAN BANGUNAN PERTAHANAN AKUN (AJAX) --}}
<div id="defenseDetailModal"
     onclick="if(event.target === this) DefenseDetailModal.close()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-3 sm:p-5">
    <div class="w-full max-w-2xl max-h-[88vh] flex flex-col rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
        {{-- Header Modal --}}
        <div class="px-5 py-4 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="defModalRankBadge" class="rounded-md bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 px-2 py-0.5 font-mono text-[11px] font-extrabold">
                        #1
                    </span>
                    <h3 id="defModalTitle" class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white truncate">
                        Data Bangunan Pertahanan
                    </h3>
                </div>
                <div class="flex items-center gap-2 flex-wrap mt-1 text-xs">
                    <span id="defModalSub" class="font-mono text-slate-500 dark:text-slate-400"></span>
                    <span class="text-slate-300 dark:text-slate-700">•</span>
                    <span class="font-semibold text-slate-600 dark:text-slate-300">
                        Mineral: <strong id="defModalMineral" class="font-mono text-amber-600 dark:text-amber-400">-</strong>
                    </span>
                </div>
            </div>
            <button type="button"
                    onclick="DefenseDetailModal.close()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-200/60 dark:hover:bg-slate-800 transition cursor-pointer">
                ✕
            </button>
        </div>

        {{-- Dropdown Filter Kelompok (CocSubCategory) & Cari Bangunan --}}
        <div class="px-5 py-3 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
            <div class="relative flex-1">
                <select id="defModalGroupSelect"
                        onchange="DefenseDetailModal.renderRows()"
                        class="appearance-none w-full rounded-xl border-2 border-amber-400 dark:border-amber-500 bg-white dark:bg-slate-800 pl-3.5 pr-9 py-2 text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-400/40 transition cursor-pointer">
                    <option value="all_defense">Semua Pertahanan Desa Asal</option>
                    @foreach ($modalSubCategories as $subCat)
                        <option value="{{ $subCat->slug }}">Kelompok: {{ $subCat->name }}</option>
                    @endforeach
                    <option value="all_buildings">Semua Bangunan (Termasuk Non-Pertahanan)</option>
                </select>
                <svg class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>

            <input id="defModalSearchInput"
                   type="text"
                   oninput="DefenseDetailModal.renderRows()"
                   placeholder="Cari nama bangunan..."
                   class="w-full sm:w-48 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        {{-- Body Modal --}}
        <div class="flex-1 overflow-y-auto">
            <div id="defModalLoading" class="hidden py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                <svg class="w-5 h-5 animate-spin text-indigo-600 mx-auto mb-2" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
                </svg>
                Memuat data bangunan...
            </div>

            <div id="defModalEmpty" class="hidden px-5 py-12 text-center">
                <p id="defModalEmptyText" class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400">
                    Tidak ada data bangunan pada kelompok ini.
                </p>
            </div>

            <table id="defModalTable" class="hidden w-full text-left border-collapse text-xs">
                <thead class="sticky top-0 bg-slate-50 dark:bg-slate-800/95 border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-2.5 font-extrabold">Bangunan</th>
                        <th class="px-3.5 py-2.5 font-extrabold hidden sm:table-cell">Kelompok</th>
                        <th class="px-3.5 py-2.5 font-extrabold text-center">Jumlah</th>
                        <th class="px-5 py-2.5 font-extrabold">Rincian Level</th>
                    </tr>
                </thead>
                <tbody id="defModalTbody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
            </table>
        </div>

        {{-- Footer Modal --}}
        <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-800/70 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0">
            <a id="defModalFullLink"
               href="#"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                <span>Buka Halaman Pertahanan Lengkap</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
            </a>

            <button type="button"
                    onclick="DefenseDetailModal.close()"
                    class="rounded-xl bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-4 py-2 text-xs font-bold transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- MODAL MASUKKAN / PERBARUI MINERAL --}}
<div id="mineralInputModal"
     onclick="if(event.target === this) MineralModal.close()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4">
    <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <div>
                <h3 id="mineralModalTitle" class="text-base font-extrabold text-slate-900 dark:text-white">Masukkan Data Mineral</h3>
                <p id="mineralModalSub" class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-0.5"></p>
            </div>
            <button type="button" onclick="MineralModal.close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                ✕
            </button>
        </div>

        <form id="mineralModalForm" method="POST" action="" class="p-5 space-y-4">
            @csrf
            <div id="mineralModalUpgradeBanner" class="hidden rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 p-3 text-xs text-amber-800 dark:text-amber-200"></div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Nominal Mineral Gold / Elixir Baru *
                </label>
                <input id="mineralInputGe"
                       type="number"
                       step="1"
                       min="0"
                       name="war_mineral_ge"
                       placeholder="Contoh: 623700"
                       required
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 font-mono text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Nominal Dark Elixir Baru (Opsional)
                </label>
                <input id="mineralInputDe"
                       type="number"
                       step="1"
                       min="0"
                       name="war_mineral_de"
                       placeholder="Contoh: 6400"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 font-mono text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="apply_to_twins" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Terapkan juga ke akun lain dengan bangunan 100% identik</span>
            </label>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button"
                        onclick="MineralModal.close()"
                        class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 text-xs font-bold shadow-xs cursor-pointer">
                    Simpan & Catat Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
const TwoAccountsModal = {
    endpoint: @js($compareEndpointUrl),
    selected: [], // [{id, name}]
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

        const modal = document.getElementById('twoAccountsCompareModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');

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
        const modal = document.getElementById('twoAccountsCompareModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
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
                    ? 'text-emerald-600 dark:text-emerald-400'
                    : (diff.ge > 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-rose-600 dark:text-rose-400'))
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
            const deltaColor = delta === 0
                ? 'text-emerald-600 dark:text-emerald-400'
                : 'text-amber-600 dark:text-amber-400';

            return `
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-2.5 text-center">
                    <div class="text-[10px] font-bold text-slate-500 dark:text-slate-400 truncate">${this.escapeHtml(cs.category)}</div>
                    <div class="font-mono text-xs font-extrabold text-slate-900 dark:text-white mt-0.5">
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
                    <td colspan="4" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                        Tidak ada item bangunan yang cocok dengan filter ini.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = filtered.map(r => {
            const rowBg = r.is_diff
                ? 'bg-amber-50/35 dark:bg-amber-950/15 hover:bg-amber-50/70 dark:hover:bg-amber-950/25'
                : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40';

            const classA = !r.a.exists
                ? 'text-slate-400 italic'
                : (r.status === 'a_higher'
                    ? 'font-extrabold text-emerald-600 dark:text-emerald-400'
                    : (r.is_diff ? 'font-bold text-slate-800 dark:text-slate-100' : 'text-slate-600 dark:text-slate-300'));

            const classB = !r.b.exists
                ? 'text-slate-400 italic'
                : (r.status === 'b_higher'
                    ? 'font-extrabold text-emerald-600 dark:text-emerald-400'
                    : (r.is_diff ? 'font-bold text-slate-800 dark:text-slate-100' : 'text-slate-600 dark:text-slate-300'));

            const badgeClass = !r.is_diff
                ? 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'
                : (r.status === 'a_higher'
                    ? 'bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300'
                    : (r.status === 'b_higher'
                        ? 'bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300'
                        : 'bg-rose-100 dark:bg-rose-950 text-rose-700 dark:text-rose-300'));

            return `
                <tr class="${rowBg} transition">
                    <td class="px-4 py-2.5">
                        <div class="font-bold text-slate-900 dark:text-white">${this.escapeHtml(r.name)}</div>
                        <span class="inline-block mt-0.5 rounded bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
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

        const modal = document.getElementById('defenseDetailModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');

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
        const modal = document.getElementById('defenseDetailModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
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
            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                <td class="px-5 py-2.5 font-bold text-slate-900 dark:text-white">${this.escapeHtml(item.name)}</td>
                <td class="px-3.5 py-2.5 hidden sm:table-cell">
                    <span class="inline-block rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                        ${this.escapeHtml(item.group)}
                    </span>
                </td>
                <td class="px-3.5 py-2.5 text-center font-mono font-bold text-slate-600 dark:text-slate-300">
                    ${item.count}x
                </td>
                <td class="px-5 py-2.5 font-mono font-extrabold text-indigo-600 dark:text-indigo-400">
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
    open(accountId, name, tag, ge, de, upgradeNote) {
        const modal = document.getElementById('mineralInputModal');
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

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => inputGe.focus(), 50);
    },
    close() {
        const modal = document.getElementById('mineralInputModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
};

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        TwoAccountsModal.close();
        DefenseDetailModal.close();
        MineralModal.close();
    }
});
</script>
@include('accounts.partials.war-roster-scripts')
@endpush
@endsection