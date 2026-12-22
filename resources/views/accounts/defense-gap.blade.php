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
    @php
        $thAccountsList = $accounts_summary->map(function ($item) {
            $acc = $item['account'];
            return [
                'id' => $acc->id,
                'name' => $acc->name,
                'tag' => $acc->tag ?? '',
                'missing' => (int) ($item['total_missing_levels'] ?? 0),
            ];
        })->values();
    @endphp

    {{-- TABEL PERBANDINGAN LANGSUNG SEMUA AKUN VS PATOKAN TERTINGGI --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                    Tabel Perbandingan Bangunan Pertahanan (TH {{ $active_th }})
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Kolom <strong>Patokan Tertinggi</strong> otomatis mengambil level maksimal tiap slot bangunan dari seluruh akun di bawah.
                    <span id="accountFilterStatus" class="font-semibold text-indigo-700 ml-1"></span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Ceklis Tampilkan yang Masih Kurang Saja --}}
                <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none bg-white border border-slate-300 px-3 py-1.5 rounded-xl hover:bg-slate-50">
                    <input type="checkbox"
                           id="toggleOnlyGaps"
                           onchange="applyDefenseMatrixFilters()"
                           class="rounded text-indigo-600 focus:ring-indigo-500">
                    <span>Tampilkan yang masih kurang saja</span>
                </label>

                {{-- Search Nama Akun Khusus TH Aktif (di samping ceklis) --}}
                <div class="relative" id="thAccountSearchWrapper">
                    <div class="relative flex items-center">
                        <svg class="pointer-events-none absolute left-3 h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                        </svg>
                        <input type="text"
                               id="accountNameSearch"
                               autocomplete="off"
                               placeholder="Cari akun TH {{ $active_th }} (pisah koma)..."
                               class="w-60 sm:w-72 rounded-xl border border-slate-300 bg-white pl-8 pr-8 py-1.5 text-xs font-semibold text-slate-800 placeholder:font-normal placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <button type="button"
                                id="clearAccountSearch"
                                title="Reset pencarian akun"
                                class="hidden absolute right-2 rounded-md px-1.5 py-0.5 text-xs font-bold text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            ×
                        </button>
                    </div>

                    {{-- Saran Nama Akun yang Terkait dengan TH Aktif --}}
                    <div id="thAccountSuggestions"
                         class="hidden absolute right-0 z-40 mt-1.5 w-72 max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl divide-y divide-slate-100">
                    </div>
                </div>
            </div>
        </div>

        {{-- Info jika tidak ada akun TH aktif yang cocok dengan pencarian --}}
        <div id="noMatchingAccountNotice" class="hidden px-5 py-8 text-center text-xs sm:text-sm text-slate-500 bg-slate-50/60 border-b border-slate-200">
            Tidak ada akun di <strong>Town Hall {{ $active_th }}</strong> yang cocok dengan nama atau tag tersebut.
        </div>

        {{-- Wadah scroll vertikal & horizontal agar thead (Bangunan, Patokan, Nama Akun) tetap sticky --}}
        <div id="defenseMatrixTableWrapper" class="overflow-auto max-h-[75vh] relative">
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
                            @php
                                $acc = $item['account'];
                                $searchKey = strtolower(trim($acc->name . ' ' . ($acc->tag ?? '') . ' ' . ltrim((string) ($acc->tag ?? ''), '#')));
                            @endphp
                            <th data-account-col="{{ $acc->id }}"
                                data-account-search="{{ $searchKey }}"
                                class="px-4 py-3.5 sticky top-0 bg-slate-900 z-20 min-w-[210px]">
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
                                <td data-account-col="{{ $accId }}"
                                    data-cell-gap="{{ $cell['missing_levels'] > 0 ? '1' : '0' }}"
                                    class="px-4 py-3.5 align-top">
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

    <script type="application/json" id="thAccountsJson">@json($thAccountsList)</script>
@endif

@push('scripts')
<script>
function applyDefenseMatrixFilters() {
    const searchInput = document.getElementById('accountNameSearch');
    const clearBtn = document.getElementById('clearAccountSearch');
    const onlyGapsCb = document.getElementById('toggleOnlyGaps');
    const statusEl = document.getElementById('accountFilterStatus');
    const noMatchEl = document.getElementById('noMatchingAccountNotice');
    const tableWrapper = document.getElementById('defenseMatrixTableWrapper');

    const rawQuery = searchInput ? searchInput.value.trim().toLowerCase() : '';
    const tokens = rawQuery
        ? rawQuery.split(',').map(t => t.trim().replace(/^#+/, '')).filter(Boolean)
        : [];
    const onlyGaps = onlyGapsCb ? onlyGapsCb.checked : false;

    if (clearBtn) {
        clearBtn.classList.toggle('hidden', rawQuery === '');
    }

    const headerCols = Array.from(document.querySelectorAll('th[data-account-col]'));
    const visibleAccountIds = new Set();

    headerCols.forEach(th => {
        const searchText = th.dataset.accountSearch || '';
        const matches = tokens.length === 0 || tokens.some(tok => searchText.includes(tok));
        th.classList.toggle('hidden', !matches);
        if (matches) {
            visibleAccountIds.add(th.dataset.accountCol);
        }
    });

    document.querySelectorAll('td[data-account-col]').forEach(td => {
        const isVisible = visibleAccountIds.has(td.dataset.accountCol);
        td.classList.toggle('hidden', !isVisible);
    });

    if (noMatchEl && tableWrapper) {
        const noneMatched = headerCols.length > 0 && visibleAccountIds.size === 0;
        noMatchEl.classList.toggle('hidden', !noneMatched);
        tableWrapper.classList.toggle('hidden', noneMatched);
    }

    if (statusEl) {
        if (tokens.length > 0) {
            statusEl.textContent = `(Menampilkan ${visibleAccountIds.size} dari ${headerCols.length} akun TH {{ $active_th }})`;
        } else {
            statusEl.textContent = '';
        }
    }

    document.querySelectorAll('.defense-matrix-row').forEach(row => {
        if (!onlyGaps) {
            row.classList.remove('hidden');
            return;
        }

        // Cek apakah ada akun yang sedang tampil yang masih memiliki kekurangan pada bangunan ini
        const visibleCells = Array.from(row.querySelectorAll('td[data-account-col]'))
            .filter(td => visibleAccountIds.has(td.dataset.accountCol));
        const hasVisibleGap = visibleCells.some(td => td.dataset.cellGap === '1');

        row.classList.toggle('hidden', !hasVisibleGap);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.getElementById('thAccountSearchWrapper');
    const searchInput = document.getElementById('accountNameSearch');
    const clearBtn = document.getElementById('clearAccountSearch');
    const suggestionsEl = document.getElementById('thAccountSuggestions');
    const jsonEl = document.getElementById('thAccountsJson');

    if (!searchInput || !suggestionsEl || !jsonEl) return;

    let thAccounts = [];
    try {
        thAccounts = JSON.parse(jsonEl.textContent || '[]');
    } catch (e) {
        thAccounts = [];
    }

    function hideSuggestions() {
        suggestionsEl.classList.add('hidden');
    }

    function renderSuggestions() {
        const raw = searchInput.value;
        const parts = raw.split(',');
        const currentToken = parts[parts.length - 1].trim().replace(/^#+/, '').toLowerCase();

        const matches = thAccounts.filter(acc => {
            if (currentToken === '') return true;
            const nameMatch = String(acc.name || '').toLowerCase().includes(currentToken);
            const tagNorm = String(acc.tag || '').replace(/^#+/, '').toLowerCase();
            return nameMatch || tagNorm.includes(currentToken);
        });

        suggestionsEl.innerHTML = '';

        const header = document.createElement('div');
        header.className = 'px-3 py-1.5 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500';
        header.textContent = 'Akun Town Hall {{ $active_th }} (' + matches.length + ')';
        suggestionsEl.appendChild(header);

        if (matches.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'px-3 py-2.5 text-xs text-slate-500';
            empty.textContent = 'Tidak ada akun TH {{ $active_th }} yang cocok.';
            suggestionsEl.appendChild(empty);
            suggestionsEl.classList.remove('hidden');
            return;
        }

        matches.forEach(acc => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'w-full text-left px-3 py-2 text-xs hover:bg-indigo-50 flex items-center justify-between gap-2 transition';

            const left = document.createElement('div');
            left.className = 'min-w-0';

            const nameDiv = document.createElement('div');
            nameDiv.className = 'font-bold text-slate-800 truncate';
            nameDiv.textContent = acc.name;

            const tagDiv = document.createElement('div');
            tagDiv.className = 'font-mono text-[10px] text-slate-500';
            tagDiv.textContent = acc.tag;

            left.appendChild(nameDiv);
            left.appendChild(tagDiv);

            const badge = document.createElement('span');
            if (acc.missing === 0) {
                badge.className = 'shrink-0 rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800';
                badge.textContent = 'Lengkap';
            } else {
                badge.className = 'shrink-0 rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800';
                badge.textContent = '-' + acc.missing + ' Lv';
            }

            btn.appendChild(left);
            btn.appendChild(badge);

            btn.addEventListener('click', function () {
                const existing = searchInput.value.split(',').slice(0, -1).map(s => s.trim()).filter(Boolean);
                if (!existing.some(s => s.toLowerCase() === acc.name.toLowerCase())) {
                    existing.push(acc.name);
                }
                searchInput.value = existing.join(', ');
                applyDefenseMatrixFilters();
                hideSuggestions();
            });

            suggestionsEl.appendChild(btn);
        });

        suggestionsEl.classList.remove('hidden');
    }

    searchInput.addEventListener('focus', renderSuggestions);
    searchInput.addEventListener('input', function () {
        applyDefenseMatrixFilters();
        renderSuggestions();
    });
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            hideSuggestions();
        }
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            applyDefenseMatrixFilters();
            hideSuggestions();
            searchInput.focus();
        });
    }

    document.addEventListener('click', function (e) {
        if (wrapper && !wrapper.contains(e.target)) {
            hideSuggestions();
        }
    });
});
</script>
@endpush
@endsection