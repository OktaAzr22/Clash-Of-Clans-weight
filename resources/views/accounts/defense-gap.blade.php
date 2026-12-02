@extends('layouts.app')

@section('title', 'Perbandingan Level Pertahanan per Town Hall')

@section('content')
{{-- HEADER & TAB PILIH TOWN HALL --}}
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white p-6 sm:p-7 mb-6 shadow-lg">
    <div class="pointer-events-none absolute -right-24 -top-24 w-72 h-72 rounded-full bg-amber-400/20 blur-3xl"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.15em] text-amber-300 mb-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                Patokan Otomatis Level Tertinggi
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                Perbandingan Pertahanan <span class="text-amber-300">{{ $active_th ? 'Town Hall ' . $active_th : '' }}</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl">
                Sistem otomatis mengambil level bangunan tertinggi dari semua akun di Town Hall ini sebagai patokan, lalu langsung menghitung kekurangan tiap akun.
            </p>
        </div>

        {{-- Dropdown Pilih Town Hall --}}
        @if ($available_ths->isNotEmpty())
            <form method="GET" action="{{ route('accounts.defense-gap') }}" class="shrink-0">
                <label for="thSelector" class="sr-only">Pilih Town Hall</label>
                <select id="thSelector"
                        name="th"
                        onchange="this.form.submit()"
                        class="rounded-xl bg-white/10 hover:bg-white/15 border border-white/20 text-white text-xs sm:text-sm font-extrabold px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400 cursor-pointer">
                    @foreach ($available_ths as $thOpt)
                        <option value="{{ $thOpt }}" class="text-slate-900 font-bold" @selected($active_th === (int) $thOpt)>
                            Town Hall {{ $thOpt }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>
</div>

@if ($accounts_summary->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-200/80 px-6 py-14 text-center shadow-xs">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
            </svg>
        </div>

        <h2 class="text-base font-bold tracking-tight text-slate-900">
            Belum Ada Data Pertahanan TH {{ $active_th ?? '?' }}
        </h2>
        <p class="mx-auto mt-1.5 max-w-md text-xs sm:text-sm leading-relaxed text-slate-500">
            Unggah file export JSON desa asal pada salah satu akun TH {{ $active_th ?? '?' }} untuk menampilkan perbandingan otomatis.
        </p>

        <div class="mt-6 flex items-center justify-center gap-2.5">
            <button type="button"
                    data-open-sync-modal
                    class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
                <span>Upload JSON</span>
            </button>

            <a href="{{ route('accounts.index') }}"
               class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition">
                Lihat Daftar Akun
            </a>
        </div>
    </div>
@else
    {{-- KARTU RINGKASAN STATUS SETIAP AKUN DI TH INI --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-6">
        @foreach ($accounts_summary as $item)
            @php
                $acc = $item['account'];
                $missing = $item['total_missing_levels'];
            @endphp
            <div class="bg-white rounded-2xl border {{ $missing === 0 ? 'border-emerald-300' : 'border-amber-300' }} p-4 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('accounts.show', $acc) }}"
                               class="font-extrabold text-base text-slate-900 hover:text-indigo-600 truncate block">
                                {{ $acc->name }}
                            </a>
                            <span class="font-mono text-[11px] text-slate-500">{{ $acc->tag }}</span>
                        </div>

                        @if ($missing === 0)
                            <span class="shrink-0 bg-emerald-100 text-emerald-800 text-[11px] font-extrabold px-2.5 py-1 rounded-lg">
                                ✓ Tertinggi
                            </span>
                        @else
                            <span class="shrink-0 bg-amber-400 text-slate-950 text-xs font-extrabold px-2.5 py-1 rounded-lg">
                                -{{ $missing }} Lv
                            </span>
                        @endif
                    </div>

                    <div class="mt-3 text-xs">
                        @if ($missing === 0)
                            <p class="text-emerald-700 font-semibold">
                                Semua bangunan sudah berada di level tertinggi TH {{ $active_th }}.
                            </p>
                        @else
                            <p class="text-slate-600 leading-relaxed">
                                <span class="font-bold text-slate-800">Kurang di:</span>
                                {{ implode(', ', $item['short_notes']) }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">
                        {{ $acc->last_synced_at ? 'Update ' . $acc->last_synced_at->diffForHumans() : '' }}
                    </span>
                    <a href="{{ route('accounts.show', $acc) }}" class="font-bold text-indigo-600 hover:underline">
                        Update JSON →
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    {{-- TABEL PERBANDINGAN LANGSUNG SEMUA AKUN VS PATOKAN TERTINGGI --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                    Tabel Perbandingan Bangunan Pertahanan (TH {{ $active_th }})
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Kolom <strong>Patokan Tertinggi</strong> otomatis mengambil level maksimal tiap slot bangunan dari seluruh akun di bawah.
                </p>
            </div>

            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none bg-white border border-slate-300 px-3 py-1.5 rounded-xl hover:bg-slate-50">
                <input type="checkbox"
                       id="toggleOnlyGaps"
                       onchange="filterGapRows(this.checked)"
                       class="rounded text-indigo-600 focus:ring-indigo-500">
                <span>Tampilkan yang masih kurang saja</span>
            </label>
        </div>

        {{-- Wadah scroll vertikal & horizontal agar thead (Bangunan, Patokan, Nama Akun) tetap sticky --}}
        <div class="overflow-auto max-h-[75vh] relative">
            <table class="w-full text-left text-xs sm:text-sm border-collapse">
                <thead class="bg-slate-900 text-white text-[11px] uppercase sticky top-0 z-20 shadow-sm">
                    <tr>
                        <th class="px-4 py-3.5 sticky top-0 left-0 bg-slate-900 z-30 min-w-[160px] border-r border-slate-800">
                            Bangunan
                        </th>
                        <th class="px-4 py-3.5 sticky top-0 bg-indigo-950 text-amber-300 z-20 min-w-[180px] border-r border-indigo-900/60">
                            Patokan Tertinggi TH {{ $active_th }}
                        </th>
                        @foreach ($accounts_summary as $item)
                            @php $acc = $item['account']; @endphp
                            <th class="px-4 py-3.5 sticky top-0 bg-slate-900 z-20 min-w-[210px]">
                                <div class="font-extrabold text-white text-xs">{{ $acc->name }}</div>
                                <div class="font-mono text-[10px] text-slate-400 font-normal">
                                    {{ $item['total_missing_levels'] === 0 ? 'Lengkap (0 kurang)' : 'Total kurang ' . $item['total_missing_levels'] . ' Lv' }}
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($building_rows as $row)
                        <tr data-has-gap="{{ $row['has_any_gap'] ? '1' : '0' }}"
                            class="defense-matrix-row {{ $row['has_any_gap'] ? 'bg-amber-50/20' : 'hover:bg-slate-50/70' }}">
                            {{-- Kolom 1: Nama Bangunan (Tetap saat scroll horizontal) --}}
                            <td class="px-4 py-3.5 font-extrabold text-slate-900 sticky left-0 bg-white border-r border-slate-200/80 z-10">
                                <div>{{ $row['building_name'] }}</div>
                                <div class="text-[11px] font-normal text-slate-400">
                                    Maks {{ $row['target_count'] }} unit
                                </div>
                            </td>

                            {{-- Kolom 2: Patokan Level Tertinggi Otomatis --}}
                            <td class="px-4 py-3.5 bg-indigo-50/50 border-r border-indigo-100">
                                <div class="font-extrabold text-indigo-950 text-xs">
                                    {{ $row['target_summary'] }}
                                </div>
                            </td>

                            {{-- Kolom 3+: Kondisi Tiap Akun --}}
                            @foreach ($accounts_summary as $item)
                                @php
                                    $accId = $item['account']->id;
                                    $cell = $row['cells'][$accId];
                                @endphp
                                <td class="px-4 py-3.5 align-top">
                                    @if ($cell['missing_levels'] === 0)
                                        <div class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-800 text-[11px] font-extrabold px-2.5 py-0.5 rounded-md">
                                            ✓ Sama
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-1">
                                            {{ $cell['levels_summary'] }}
                                        </div>
                                    @else
                                        <div class="inline-flex items-center gap-1 bg-amber-400 text-slate-950 text-[11px] font-extrabold px-2.5 py-0.5 rounded-md mb-1.5">
                                            Kurang {{ $cell['missing_levels'] }} Lv
                                        </div>
                                        <div class="space-y-1">
                                            @foreach ($cell['unit_gaps'] as $ug)
                                                @if ($ug['type'] === 'unbuilt')
                                                    <div class="text-[11px] font-bold text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded">
                                                        Unit #{{ $ug['unit'] }}: Belum bangun → Lv {{ $ug['target'] }} (-{{ $ug['gap'] }})
                                                    </div>
                                                @else
                                                    <div class="text-[11px] font-bold text-amber-950 bg-amber-100/80 border border-amber-300 px-2 py-0.5 rounded">
                                                        Unit #{{ $ug['unit'] }}: Lv {{ $ug['current'] }} → {{ $ug['target'] }} (-{{ $ug['gap'] }})
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($no_json_accounts->isNotEmpty())
        <div class="mt-4 p-3.5 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600">
            <strong>Belum upload JSON bangunan ({{ $no_json_accounts->count() }} akun):</strong>
            {{ $no_json_accounts->pluck('name')->join(', ') }}.
        </div>
    @endif
@endif

@push('scripts')
<script>
function filterGapRows(onlyGaps) {
    document.querySelectorAll('.defense-matrix-row').forEach(row => {
        if (onlyGaps && row.dataset.hasGap === '0') {
            row.classList.add('hidden');
        } else {
            row.classList.remove('hidden');
        }
    });
}
</script>
@endpush
@endsection