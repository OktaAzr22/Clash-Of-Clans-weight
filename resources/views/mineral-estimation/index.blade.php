@extends('layouts.app')

@section('title', 'Estimasi Mineral Akun Kosong')

@section('content')
@php
    $compareRefUrl = route('mineral-estimation.compare');
@endphp

<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-600 dark:text-emerald-400 mb-1">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                Kalkulator Referensi Bobot • Cocokkan Bangunan JSON
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Estimasi Mineral Akun yang Belum Diisi
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Membandingkan level Pertahanan, Hero & Pasukan akun yang belum punya data mineral dengan akun referensi pada TH yang sama.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('mineral-comparison.index', $selectedTh ? ['th' => $selectedTh] : []) }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 px-4 py-2.5 text-xs sm:text-sm font-extrabold text-slate-800 dark:text-slate-100 transition">
                <span>← Perbandingan Semua Akun</span>
            </a>
        </div>
    </div>

    {{-- RINGKASAN STATISTIK --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Akun Belum Ada Mineral</div>
            <div class="font-mono text-2xl font-extrabold text-slate-900 dark:text-white mt-1">
                {{ $stats['total_missing'] }}
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">Menunggu pengisian nominal</div>
        </div>

        <div class="rounded-2xl border border-emerald-200/80 dark:border-emerald-900/70 bg-emerald-50/40 dark:bg-emerald-950/20 p-4">
            <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300">Siap Diestimasi Otomatis</div>
            <div class="font-mono text-2xl font-extrabold text-emerald-700 dark:text-emerald-400 mt-1">
                {{ $stats['ready_estimated'] }}
            </div>
            <div class="text-[11px] text-emerald-600/80 dark:text-emerald-400/80 mt-0.5">Sudah JSON & ada referensi TH</div>
        </div>

        <div class="rounded-2xl border border-indigo-200/80 dark:border-indigo-900/70 bg-indigo-50/40 dark:bg-indigo-950/20 p-4">
            <div class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300">100% Identik Referensi</div>
            <div class="font-mono text-2xl font-extrabold text-indigo-700 dark:text-indigo-400 mt-1">
                {{ $stats['identical_count'] }}
            </div>
            <div class="text-[11px] text-indigo-600/80 dark:text-indigo-400/80 mt-0.5">Susunan bangunan kembar persis</div>
        </div>

        <div class="rounded-2xl border border-amber-200/80 dark:border-amber-900/70 bg-amber-50/40 dark:bg-amber-950/20 p-4">
            <div class="text-[11px] font-bold text-amber-700 dark:text-amber-300">Bank Data Akun Referensi</div>
            <div class="font-mono text-2xl font-extrabold text-amber-700 dark:text-amber-400 mt-1">
                {{ $stats['total_references'] }}
            </div>
            <div class="text-[11px] text-amber-600/80 dark:text-amber-400/80 mt-0.5">Akun dengan mineral valid</div>
        </div>
    </div>

    {{-- TAB TOWN HALL & FILTER --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        {{-- Tab TH --}}
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('mineral-estimation.index', ['status' => $statusFilter, 'q' => $search]) }}"
               class="shrink-0 rounded-xl px-4 py-2 text-xs sm:text-sm font-extrabold border transition
               {{ $selectedTh === null
                   ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs'
                   : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                Semua TH
            </a>

            @foreach ($availableThs as $th)
                <a href="{{ route('mineral-estimation.index', ['th' => $th, 'status' => $statusFilter, 'q' => $search]) }}"
                   class="shrink-0 rounded-xl px-4 py-2 text-xs sm:text-sm font-extrabold border transition
                   {{ $selectedTh === (int) $th
                       ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs'
                       : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                    TH {{ $th }}
                </a>
            @endforeach
        </div>

        {{-- Filter Status & Cari --}}
        <form method="GET" action="{{ route('mineral-estimation.index') }}" class="flex flex-wrap items-center gap-2">
            @if ($selectedTh !== null)
                <input type="hidden" name="th" value="{{ $selectedTh }}">
            @endif

            <select name="status"
                    onchange="this.form.submit()"
                    class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                <option value="all" @selected($statusFilter === 'all')>Semua Akun Kosong</option>
                <option value="ready" @selected($statusFilter === 'ready')>Siap Diestimasi (Ada Referensi)</option>
                <option value="high_match" @selected($statusFilter === 'high_match')>Kemiripan Tinggi (≥ 95%)</option>
                <option value="no_json" @selected($statusFilter === 'no_json')>Belum Upload JSON</option>
            </select>

            <input type="text"
                   name="q"
                   value="{{ $search }}"
                   placeholder="Cari nama / tag akun..."
                   class="w-44 sm:w-52 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </form>
    </div>

    {{-- DAFTAR KARTU ESTIMASI AKUN --}}
    @if ($estimations->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-6 py-12 text-center">
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">
                Tidak Ada Akun pada Filter Ini
            </h2>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Semua akun pada filter ini sudah memiliki data mineral, atau coba pilih tab Town Hall lain.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            @foreach ($estimations as $est)
                @php
                    /** @var \App\Models\CocAccount $acc */
                    $acc = $est['account'];
                    $tone = $est['confidence_tone'];
                    $badgeClasses = match ($tone) {
                        'emerald' => 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                        'indigo'  => 'bg-indigo-50 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800',
                        'amber'   => 'bg-amber-50 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800',
                        default   => 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                    };
                @endphp

                <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 flex flex-col justify-between gap-4 shadow-xs">
                    <div class="space-y-4">
                        {{-- Baris Identitas Akun & Badge Akurasi --}}
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="rounded-md bg-indigo-600 text-white px-2 py-0.5 font-mono text-[11px] font-extrabold">
                                        TH {{ $acc->town_hall_level ?? '-' }}
                                    </span>
                                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">
                                        {{ $acc->name }}
                                    </h2>
                                    @if ($acc->is_war_roster)
                                        <span class="rounded-md bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 px-2 py-0.5 text-[10px] font-extrabold">
                                            Ikut War
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-0.5 font-mono">
                                    <span>{{ $acc->tag }}</span>
                                    @if ($est['has_json'])
                                        <span>•</span>
                                        <span>Skor Pertahanan: <strong class="text-slate-600 dark:text-slate-300">{{ $est['def_score'] }}</strong></span>
                                        <span>•</span>
                                        <span>Hero: <strong class="text-slate-600 dark:text-slate-300">{{ $est['hero_score'] }}</strong></span>
                                    @endif
                                </div>
                            </div>

                            <span class="shrink-0 rounded-lg border px-2.5 py-1 text-[11px] font-extrabold {{ $badgeClasses }}">
                                {{ $est['confidence_label'] }}
                            </span>
                        </div>

                        {{-- Kotak Hasil Estimasi Mineral --}}
                        @if ($est['can_estimate'])
                            <div class="rounded-xl bg-gradient-to-r from-amber-50/90 to-indigo-50/60 dark:from-amber-950/30 dark:to-indigo-950/30 border border-amber-200/80 dark:border-amber-800/60 p-4">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            Estimasi Mineral (Gold / Elixir)
                                        </div>
                                        <div class="font-mono text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-0.5">
                                            ± {{ number_format($est['estimated_ge'], 0, ',', '.') }}
                                        </div>
                                        @if ($est['estimated_de'] !== null)
                                            <div class="font-mono text-xs font-bold text-purple-600 dark:text-purple-400 mt-0.5">
                                                Estimasi DE: ± {{ number_format($est['estimated_de'], 0, ',', '.') }}
                                            </div>
                                        @endif
                                    </div>

                                    @if ($est['range_min_ge'] !== null && $est['range_max_ge'] !== null)
                                        <div class="sm:text-right">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                Rentang Referensi Terdekat
                                            </div>
                                            <div class="font-mono text-xs font-extrabold text-slate-700 dark:text-slate-200 mt-0.5">
                                                @if ($est['range_min_ge'] === $est['range_max_ge'])
                                                    {{ number_format($est['range_min_ge'], 0, ',', '.') }} (Tepat)
                                                @else
                                                    {{ number_format($est['range_min_ge'], 0, ',', '.') }} – {{ number_format($est['range_max_ge'], 0, ',', '.') }}
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <p class="mt-2.5 pt-2.5 border-t border-amber-200/60 dark:border-amber-800/50 text-xs text-slate-700 dark:text-slate-300">
                                    {{ $est['direction_note'] }}
                                </p>
                            </div>
                        @else
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-4 text-xs text-slate-600 dark:text-slate-300">
                                {{ $est['direction_note'] }}
                            </div>
                        @endif

                        {{-- Daftar Top-3 Akun Referensi Terdekat --}}
                        @if ($est['references']->isNotEmpty())
                            <div class="space-y-2">
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Akun Referensi Terdekat (TH {{ $acc->town_hall_level }})
                                </div>

                                <div class="divide-y divide-slate-100 dark:divide-slate-800 rounded-xl border border-slate-200/80 dark:border-slate-800 overflow-hidden">
                                    @foreach ($est['references'] as $rIdx => $refItem)
                                        @php
                                            /** @var \App\Models\CocAccount $refAcc */
                                            $refAcc = $refItem['account'];
                                        @endphp
                                        <div class="px-3.5 py-2.5 bg-slate-50/50 dark:bg-slate-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="rounded bg-slate-200/80 dark:bg-slate-700 px-1.5 py-0.5 font-mono text-[10px] font-extrabold text-slate-700 dark:text-slate-200">
                                                        Ref #{{ $rIdx + 1 }}
                                                    </span>
                                                    <span class="font-extrabold text-slate-900 dark:text-white truncate">
                                                        {{ $refAcc->name }}
                                                    </span>
                                                    <span class="rounded-md px-1.5 py-0.5 font-mono text-[10px] font-extrabold
                                                        {{ $refItem['is_weight_identical']
                                                            ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300'
                                                            : 'bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300' }}">
                                                        Mirip {{ $refItem['similarity'] }}%
                                                    </span>
                                                </div>

                                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                                    @if ($refItem['is_weight_identical'])
                                                        Bangunan Pertahanan & Hero 100% identik
                                                    @elseif (!empty($refItem['diff_highlights']))
                                                        Beda: {{ implode(', ', $refItem['diff_highlights']) }}
                                                    @else
                                                        Skor Pertahanan: {{ $refItem['def_score'] }} (Target: {{ $est['def_score'] }})
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                                <div class="text-right font-mono">
                                                    <div class="font-extrabold text-amber-600 dark:text-amber-400">
                                                        {{ number_format($refAcc->war_mineral_ge, 0, ',', '.') }}
                                                    </div>
                                                    @if ($refAcc->war_mineral_de !== null)
                                                        <div class="text-[10px] text-purple-600 dark:text-purple-400">
                                                            DE: {{ number_format($refAcc->war_mineral_de, 0, ',', '.') }}
                                                        </div>
                                                    @endif
                                                </div>

                                                <button type="button"
                                                        onclick="RefCompareModal.open({{ $acc->id }}, {{ $refAcc->id }})"
                                                        class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 px-2.5 py-1.5 text-[11px] font-bold text-indigo-600 dark:text-indigo-400 transition cursor-pointer">
                                                    Cek Selisih
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Tombol Aksi Bawah --}}
                    <div class="pt-1 flex items-center gap-2">
                        @if ($est['can_estimate'])
                            <button type="button"
                                    onclick="ApplyEstimateModal.open({{ $acc->id }}, @js($acc->name), @js($acc->tag), '{{ $est['estimated_ge'] }}', '{{ $est['estimated_de'] ?? '' }}', true)"
                                    class="flex-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white py-2.5 px-4 text-xs font-extrabold shadow-xs transition cursor-pointer">
                                Gunakan & Simpan Estimasi ({{ number_format($est['estimated_ge'], 0, ',', '.') }})
                            </button>
                        @else
                            <button type="button"
                                    onclick="ApplyEstimateModal.open({{ $acc->id }}, @js($acc->name), @js($acc->tag), '', '', false)"
                                    class="flex-1 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white py-2.5 px-4 text-xs font-extrabold shadow-xs transition cursor-pointer">
                                + Input Mineral Manual
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- MODAL SIMPAN ESTIMASI / INPUT MINERAL --}}
<div id="applyEstimateModal"
     onclick="if(event.target === this) ApplyEstimateModal.close()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4">
    <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <div>
                <h3 id="estModalTitle" class="text-base font-extrabold text-slate-900 dark:text-white">Simpan Estimasi Mineral</h3>
                <p id="estModalSub" class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-0.5"></p>
            </div>
            <button type="button" onclick="ApplyEstimateModal.close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                ✕
            </button>
        </div>

        <form id="estModalForm" method="POST" action="" class="p-5 space-y-4">
            @csrf
            <div id="estModalHint" class="hidden rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 p-3 text-xs text-emerald-800 dark:text-emerald-200">
                Angka di bawah sudah terisi otomatis berdasarkan akun referensi terdekat. Anda dapat langsung menyimpan atau menyesuaikannya sedikit.
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Nominal Mineral Gold / Elixir *
                </label>
                <input id="estInputGe"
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
                <input id="estInputDe"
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

{{-- MODAL RINCIAN SELISIH BANGUNAN TARGET VS REFERENSI --}}
<div id="refCompareModal"
     onclick="if(event.target === this) RefCompareModal.close()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/65 backdrop-blur-[2px] p-3 sm:p-5">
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

@push('scripts')
<script>
const ApplyEstimateModal = {
    open(accountId, name, tag, estGe, estDe, isFromEstimate) {
        const modal = document.getElementById('applyEstimateModal');
        const form = document.getElementById('estModalForm');
        const title = document.getElementById('estModalTitle');
        const sub = document.getElementById('estModalSub');
        const hint = document.getElementById('estModalHint');
        const inputGe = document.getElementById('estInputGe');
        const inputDe = document.getElementById('estInputDe');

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
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
};

const RefCompareModal = {
    endpoint: @js($compareRefUrl),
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
            const url = `${this.endpoint}?target_id=${targetId}&ref_id=${refId}`;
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
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    },

    esc(s) {
        return String(s ?? '').replace(/&/g, '&').replace(/</g, '<').replace(/>/g, '>').replace(/"/g, '"');
    }
};

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        ApplyEstimateModal.close();
        RefCompareModal.close();
    }
});
</script>
@endpush
@endsection