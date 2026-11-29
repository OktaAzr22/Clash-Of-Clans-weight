@extends('layouts.app')

@section('title', 'Perbandingan Mineral & Bangunan per TH')

@section('content')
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
                Lihat selisih mineral seluruh akun pada TH yang sama, cek penyebabnya (<strong>Pertahanan</strong> vs <strong>Sumber Daya</strong>), dan catat setiap pembaruan.
            </p>
        </div>

        {{-- Filter Status --}}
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
        {{-- BAGIAN 1: RINGKASAN SEMUA AKUN DI TH TERPILIH + KESIMPULAN PENYEBAB PERBEDAAN --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($accountCards as $card)
                @php
                    $acc = $card['account'];
                    $mDiff = $card['mineral_diff'];
                    $diffsByCat = $card['diff_by_category'];
                @endphp
                <div class="rounded-2xl border {{ $acc->needs_mineral_update ? 'border-amber-300 dark:border-amber-700' : 'border-slate-200/80 dark:border-slate-800' }} bg-white dark:bg-slate-900 p-5 flex flex-col justify-between gap-4 shadow-xs">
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

                        {{-- Diagnosis / Kesimpulan Penyebab Perbedaan --}}
                        <div class="rounded-xl bg-indigo-50/60 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/60 p-3 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                            <span class="font-extrabold text-indigo-700 dark:text-indigo-300">Analisis: </span>
                            {{ $card['reason_summary'] }}

                            @if (!empty($diffsByCat['Pertahanan']))
                                <div class="mt-1.5 text-[11px] text-rose-700 dark:text-rose-300">
                                    <strong>Pertahanan beda:</strong> {{ implode(', ', array_slice($diffsByCat['Pertahanan'], 0, 3)) }}{{ count($diffsByCat['Pertahanan']) > 3 ? ' (+' . (count($diffsByCat['Pertahanan']) - 3) . ' lainnya)' : '' }}
                                </div>
                            @endif

                            @if (!empty($diffsByCat['Sumber Daya']))
                                <div class="mt-1 text-[11px] text-sky-700 dark:text-sky-300">
                                    <strong>Sumber Daya beda:</strong> {{ implode(', ', array_slice($diffsByCat['Sumber Daya'], 0, 2)) }}{{ count($diffsByCat['Sumber Daya']) > 2 ? ' (+' . (count($diffsByCat['Sumber Daya']) - 2) . ' lainnya)' : '' }}
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Tombol Masukkan / Perbarui Mineral --}}
                    <div class="pt-1">
                        <button type="button"
                                onclick="MineralModal.open({{ $acc->id }}, @js($acc->name), @js($acc->tag), '{{ $acc->war_mineral_ge ?? '' }}', '{{ $acc->war_mineral_de ?? '' }}', @js($acc->last_upgrade_summary ?? ''))"
                                class="w-full rounded-xl py-2.5 px-4 text-xs font-extrabold transition cursor-pointer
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
            <button type="button" onclick="MineralModal.close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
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
                       step="1000"
                       name="war_mineral_ge"
                       placeholder="Contoh: 1000000"
                       required
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 font-mono text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Nominal Dark Elixir Baru (Opsional)
                </label>
                <input id="mineralInputDe"
                       type="number"
                       step="10"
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
                        class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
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
</script>
@include('accounts.partials.war-roster-scripts')
@endpush
@endsection