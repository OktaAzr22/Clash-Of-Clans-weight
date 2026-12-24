@extends('layouts.app')

@section('title', 'Standar Bangunan Desa Asal per TH')

@section('content')
@php
    $filledCount = 0;
    $liftedCount = 0;
    $groupCounts = $definitions->countBy('building_group');

    foreach ($definitions as $def) {
        $std = $savedStandards->get($def->item_code);
        $lower = $lowerStandards->get($def->item_code);
        $lowerLvl = (int) ($lower['max_level'] ?? 0);
        $currentLvl = (int) ($std?->max_level ?? 0);
        $effectiveLvl = max($currentLvl, $lowerLvl);

        if ($effectiveLvl > 0) {
            $filledCount++;
        }
        if ($lowerLvl > 0 && $currentLvl < $lowerLvl) {
            $liftedCount++;
        }
    }
@endphp

<div class="space-y-6">
    {{-- HEADER & CONTROL BAR TH --}}
    <div class="space-y-4">
        {{-- Baris 1: Judul Halaman --}}
        <div class="max-w-2xl">
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400 mb-1">
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                Referensi Bobot • Desa Asal
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Standar Bangunan TH {{ $selectedTh }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Khusus bangunan desa asal untuk <strong class="text-slate-700 dark:text-slate-200">Town Hall {{ $selectedTh }}</strong> (tidak termasuk troops, spell, jebakan, hero, equipment, skin & desa malam).
            </p>
        </div>

        {{-- Baris 2: Control Bar Pemilih Town Hall (Kiri) & Tombol Ambil Semua TH (Sudut Kanan) --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-2.5 sm:px-3.5 flex flex-wrap items-center justify-between gap-2.5 shadow-xs">
            {{-- Kiri: Dropdown TH & Ringkasan Progres --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 pl-1 hidden sm:inline">
                    Town Hall:
                </span>
                <div class="relative">
                    <select id="th-select"
                            aria-label="Pilih Town Hall"
                            onchange="window.location.href = this.value"
                            class="h-9 w-40 appearance-none rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 pl-3 pr-8 text-xs sm:text-sm font-extrabold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        @foreach ($thLevels as $th)
                            <option value="{{ route('th-standards.index', ['th' => $th]) }}"
                                    @selected($th === $selectedTh)>
                                Town Hall {{ $th }}
                            </option>
                        @endforeach
                    </select>
                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                <div class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100/90 dark:bg-slate-800/70 px-2.5 py-1.5 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                    <span>Terisi:</span>
                    <span class="font-mono font-extrabold text-indigo-600 dark:text-indigo-400">{{ $filledCount }}/{{ $definitions->count() }}</span>
                </div>

                @if ($liftedCount > 0)
                    <div class="inline-flex items-center gap-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200/80 dark:border-amber-800/70 px-2.5 py-1.5 text-[11px] font-bold text-amber-800 dark:text-amber-300">
                        <span>Naik dari TH bawah:</span>
                        <span class="font-mono font-extrabold">{{ $liftedCount }}</span>
                    </div>
                @endif
            </div>

            {{-- Sudut Kanan: Tombol Ambil Semua TH --}}
            <form action="{{ route('th-standards.generate-all') }}" method="POST" class="ml-auto">
                @csrf
                <button type="submit"
                        onclick="return confirm('Ambil data bangunan desa asal dari semua akun berurutan mulai TH terkecil ke TH terbesar?')"
                        class="h-9 inline-flex items-center gap-2 rounded-xl border border-emerald-200 dark:border-emerald-800/80 bg-emerald-50/80 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 px-3.5 text-xs font-extrabold transition cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Ambil Semua TH (Kecil → Besar)</span>
                </button>
            </form>
        </div>
    </div>

    {{-- FORM SIMPAN MASSAL --}}
    <form action="{{ route('th-standards.save') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="town_hall_level" value="{{ $selectedTh }}">

        {{-- Sticky Bar: Kategori Bangunan, Pencarian & Filter Status --}}
        <div class="sticky top-2 z-20 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs p-3 sm:px-4 flex flex-col md:flex-row md:items-center justify-between gap-2.5 shadow-sm">
            <div class="flex flex-wrap items-center gap-2.5 flex-1">
                {{-- Dropdown Filter Kategori Bangunan --}}
                <div class="relative w-full sm:w-52">
                    <select id="filter-group"
                            aria-label="Filter Kategori Bangunan"
                            onchange="StandardFilter.apply()"
                            class="h-9 w-full appearance-none rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 pl-3 pr-8 text-xs font-extrabold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        <option value="all">Semua Bangunan ({{ $definitions->count() }})</option>
                        <option value="Pertahanan">Pertahanan ({{ $groupCounts->get('Pertahanan', 0) }})</option>
                        <option value="Sumber Daya">Sumber Daya ({{ $groupCounts->get('Sumber Daya', 0) }})</option>
                        <option value="Pasukan">Pasukan / Utilitas ({{ $groupCounts->get('Pasukan', 0) }})</option>
                        @if ($groupCounts->get('Tembok', 0) > 0)
                            <option value="Tembok">Tembok ({{ $groupCounts->get('Tembok', 0) }})</option>
                        @endif
                    </select>
                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                {{-- Input Pencarian --}}
                <div class="relative w-full sm:w-64">
                    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text"
                           id="filter-search"
                           autocomplete="off"
                           oninput="StandardFilter.apply()"
                           onkeydown="if(event.key==='Enter'){ event.preventDefault(); } else if(event.key==='Escape'){ StandardFilter.clearSearch(); }"
                           placeholder="Cari bangunan..."
                           class="h-9 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 pl-9 pr-8 text-xs font-medium text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    <button type="button"
                            id="filter-search-clear"
                            onclick="StandardFilter.clearSearch()"
                            title="Hapus pencarian"
                            class="hidden absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-slate-700 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Segmented Tabs Status --}}
            <div class="inline-flex flex-wrap items-center rounded-xl bg-slate-100/90 dark:bg-slate-800/70 p-1 gap-1 self-start md:self-auto">
                <button type="button"
                        id="std-tab-all"
                        onclick="StandardFilter.setMode('all')"
                        class="std-filter-tab px-2.5 py-1 rounded-lg text-xs bg-white dark:bg-slate-900 text-slate-900 dark:text-white font-extrabold shadow-2xs transition cursor-pointer">
                    Semua
                </button>
                <button type="button"
                        id="std-tab-filled"
                        onclick="StandardFilter.setMode('filled')"
                        class="std-filter-tab px-2.5 py-1 rounded-lg text-xs text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-bold transition cursor-pointer">
                    Terisi
                </button>
                <button type="button"
                        id="std-tab-empty"
                        onclick="StandardFilter.setMode('empty')"
                        class="std-filter-tab px-2.5 py-1 rounded-lg text-xs text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-bold transition cursor-pointer">
                    Kosong
                </button>
            </div>
        </div>

        {{-- Tabel Input --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs sm:text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3 text-center w-12">#</th>
                            <th class="px-4 py-3 text-left">Bangunan Desa Asal</th>
                            <th class="px-4 py-3 text-center w-36">Jumlah Max</th>
                            <th class="px-4 py-3 text-center w-48">Level Max</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($definitions as $idx => $def)
                            @php
                                $std = $savedStandards->get($def->item_code);
                                $lower = $lowerStandards->get($def->item_code);

                                $displayCount = $std ? $std->max_count : ($lower['max_count'] ?? null);
                                $lowerLvl = (int) ($lower['max_level'] ?? 0);
                                $currentLvl = (int) ($std?->max_level ?? 0);
                                $effectiveLvl = max($currentLvl, $lowerLvl);
                                $displayLevel = $effectiveLvl > 0 ? $effectiveLvl : null;
                                $liftedFromLower = ($lowerLvl > 0 && $currentLvl < $lowerLvl);
                                $isFilled = $displayLevel !== null;

                                $group = $def->building_group ?? 'Pasukan';
                                $groupBadgeClass = match ($group) {
                                    'Pertahanan' => 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300',
                                    'Sumber Daya' => 'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300',
                                    'Tembok' => 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300',
                                    default => 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300',
                                };
                            @endphp
                            <tr class="std-row transition {{ $isFilled ? 'bg-emerald-50/30 dark:bg-emerald-950/15' : '' }} hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                data-name="{{ mb_strtolower($def->item_name . ' ' . $def->item_code) }}"
                                data-group="{{ $group }}"
                                data-filled="{{ $isFilled ? '1' : '0' }}">
                                <td class="px-4 py-2.5 text-center font-mono text-xs font-bold text-slate-400">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-bold text-slate-900 dark:text-white">
                                            {{ $def->item_name }}
                                        </span>
                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $groupBadgeClass }}">
                                            {{ $group === 'Pasukan' ? 'Pasukan / Utilitas' : $group }}
                                        </span>
                                        <span class="rounded bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                            {{ $def->item_code }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <input type="number"
                                           name="items[{{ $def->item_code }}][max_count]"
                                           value="{{ $displayCount }}"
                                           min="0" max="500"
                                           placeholder="-"
                                           class="w-24 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-center font-mono text-xs sm:text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <input type="number"
                                           name="items[{{ $def->item_code }}][max_level]"
                                           value="{{ $displayLevel }}"
                                           min="1" max="150"
                                           placeholder="-"
                                           class="w-24 rounded-xl border px-2.5 py-1.5 text-center font-mono text-xs sm:text-sm font-extrabold focus:outline-none focus:ring-2 focus:ring-indigo-500 transition
                                           {{ $liftedFromLower
                                               ? 'border-amber-400 dark:border-amber-600 bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300'
                                               : 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white' }}">
                                    @if ($liftedFromLower)
                                        <span class="mt-1 inline-block rounded-md bg-amber-100/80 dark:bg-amber-950/70 px-1.5 py-0.5 font-mono text-[10px] font-bold text-amber-800 dark:text-amber-300">
                                            ↑ Dari TH bawah (Lvl {{ $lowerLvl }})
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                        <tr id="std-empty-row" class="hidden">
                            <td colspan="4" class="px-4 py-10 text-center text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                                Tidak ada bangunan yang cocok dengan kategori, status, atau kata kunci pencarian ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Baris Bawah: Satu Tombol Simpan --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Seluruh perubahan pada semua kategori bangunan akan disimpan untuk <strong class="text-slate-700 dark:text-slate-200">Town Hall {{ $selectedTh }}</strong>.
            </p>

            <button type="submit"
                    class="h-10 inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white px-5 text-xs sm:text-sm font-extrabold shadow-xs transition cursor-pointer shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Simpan Standar TH {{ $selectedTh }}</span>
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const StandardFilter = {
    mode: 'all',

    setMode(nextMode) {
        this.mode = nextMode;
        document.querySelectorAll('.std-filter-tab').forEach(btn => {
            btn.classList.remove('bg-white', 'dark:bg-slate-900', 'text-slate-900', 'dark:text-white', 'font-extrabold', 'shadow-2xs');
            btn.classList.add('text-slate-600', 'dark:text-slate-400', 'font-bold');
        });

        const activeBtn = document.getElementById('std-tab-' + nextMode);
        if (activeBtn) {
            activeBtn.classList.add('bg-white', 'dark:bg-slate-900', 'text-slate-900', 'dark:text-white', 'font-extrabold', 'shadow-2xs');
            activeBtn.classList.remove('text-slate-600', 'dark:text-slate-400', 'font-bold');
        }

        this.apply();
    },

    apply() {
        const input = document.getElementById('filter-search');
        const clearBtn = document.getElementById('filter-search-clear');
        const groupSelect = document.getElementById('filter-group');

        const keyword = (input?.value || '').toLowerCase().trim();
        const selectedGroup = groupSelect?.value || 'all';

        if (clearBtn) {
            clearBtn.classList.toggle('hidden', keyword.length === 0);
        }

        let visibleCount = 0;
        document.querySelectorAll('.std-row').forEach(row => {
            const name = row.getAttribute('data-name') || '';
            const rowGroup = row.getAttribute('data-group') || '';
            const isFilled = row.getAttribute('data-filled') === '1';

            const matchGroup = selectedGroup === 'all' || rowGroup === selectedGroup;
            const matchSearch = !keyword || name.includes(keyword);
            const matchMode = this.mode === 'all'
                || (this.mode === 'filled' && isFilled)
                || (this.mode === 'empty' && !isFilled);

            const show = matchGroup && matchSearch && matchMode;
            row.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        const emptyRow = document.getElementById('std-empty-row');
        if (emptyRow) {
            emptyRow.classList.toggle('hidden', visibleCount > 0);
        }
    },

    clearSearch() {
        const input = document.getElementById('filter-search');
        if (!input) return;
        input.value = '';
        this.apply();
        input.focus();
    }
};
</script>
@endpush
@endsection