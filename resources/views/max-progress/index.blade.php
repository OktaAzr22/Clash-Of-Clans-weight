@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    {{-- Header & Dropdown Filter Town Hall --}}
    <div class="bg-white shadow-sm rounded-xl border border-slate-200 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Progres Max Bangunan Desa Asal</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Perbandingan bangunan desa asal setiap akun terhadap standar Town Hall masing-masing.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2">
                <label for="th-filter" class="text-xs font-bold uppercase text-slate-500">Town Hall:</label>
                <select id="th-filter"
                        onchange="window.location.href = this.value"
                        class="rounded-lg border-slate-300 text-sm font-semibold text-slate-800">
                    <option value="{{ route('max-progress.index') }}" @selected($selectedTh === null)>
                        Semua Town Hall
                    </option>
                    @foreach ($thLevels as $th)
                        <option value="{{ route('max-progress.index', ['th' => $th]) }}"
                                @selected($selectedTh === $th)>
                            Town Hall {{ $th }}
                        </option>
                    @endforeach
                </select>
            </div>

            <a href="{{ route('th-standards.index', $selectedTh ? ['th' => $selectedTh] : []) }}"
               class="px-3.5 py-2 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">
                Kelola Standar Bangunan →
            </a>
        </div>
    </div>

    {{-- 4 Kartu Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Akun</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $summary['total_accounts'] }}</div>
            <div class="text-xs text-slate-400 mt-1">
                {{ $selectedTh ? "Khusus TH {$selectedTh}" : 'Seluruh Town Hall' }}
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Akun Bangunan Max</div>
            <div class="mt-2 text-2xl font-bold text-emerald-600">
                {{ $summary['maxed_accounts'] }} / {{ $summary['total_accounts'] }}
            </div>
            <div class="text-xs text-slate-400 mt-1">100% bangunan & wall desa asal</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Rata-Rata Non-Wall</div>
            <div class="mt-2 text-2xl font-bold text-indigo-600">{{ $summary['avg_non_wall'] }}%</div>
            <div class="text-xs text-slate-400 mt-1">bangunan pertahanan & resource</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Rata-Rata Total</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $summary['avg_overall'] }}%</div>
            <div class="text-xs text-slate-400 mt-1">bangunan + wall desa asal</div>
        </div>
    </div>

    {{-- Filter Status & Pencarian Akun --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1">
            <button type="button" onclick="setStatusFilter('all')" id="btn-status-all"
                    class="status-btn px-3 py-1.5 text-xs font-semibold rounded-md bg-slate-900 text-white">
                Semua ({{ count($rows) }})
            </button>
            <button type="button" onclick="setStatusFilter('incomplete')" id="btn-status-incomplete"
                    class="status-btn px-3 py-1.5 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900">
                Belum Max
            </button>
            <button type="button" onclick="setStatusFilter('max')" id="btn-status-max"
                    class="status-btn px-3 py-1.5 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900">
                Sudah Max
            </button>
        </div>

        <input type="text" id="account-search" onkeyup="applyAccountFilters()"
               placeholder="Cari nama atau tag akun..."
               class="w-64 rounded-lg border-slate-300 text-xs py-2 px-3">
    </div>

    {{-- Tabel Daftar Akun & Progres --}}
    <div class="bg-white shadow-sm rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">#</th>
                        <th class="px-4 py-3 text-left">Akun</th>
                        <th class="px-4 py-3 text-center">TH</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-left w-44">Progres Non-Wall</th>
                        <th class="px-4 py-3 text-left w-44">Progres Wall</th>
                        <th class="px-4 py-3 text-left w-44">Progres Total</th>
                        <th class="px-4 py-3 text-right">Sisa Upgrade</th>
                        <th class="px-4 py-3 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $index => $row)
                        @php
                            $acc = $row['account'];
                            $rowStatus = !$row['has_standards'] ? 'unconfigured' : ($row['is_fully_max'] ? 'max' : 'incomplete');
                        @endphp
                        <tr class="acc-row hover:bg-slate-50/80"
                            data-status="{{ $rowStatus }}"
                            data-search="{{ strtolower(($acc->name ?? '') . ' ' . $acc->tag) }}">
                            <td class="px-4 py-3 text-center text-slate-400 font-medium">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $acc->name ?? $acc->tag }}</div>
                                <div class="text-xs text-slate-400">{{ $acc->tag }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 text-xs font-bold rounded bg-slate-100 text-slate-700">
                                    TH {{ $acc->town_hall_level }}
                                </span>
                            </td>

                            @if (!$row['has_standards'])
                                <td colspan="5" class="px-4 py-3 text-center text-xs text-amber-700">
                                    Standar bangunan TH {{ $acc->town_hall_level }} belum diatur.
                                    <a href="{{ route('th-standards.index', ['th' => $acc->town_hall_level]) }}"
                                       class="underline font-semibold ml-1">Atur sekarang</a>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-xs text-slate-300">-</span>
                                </td>
                            @else
                                <td class="px-4 py-3 text-center">
                                    @if ($row['is_fully_max'])
                                        <span class="inline-flex px-2.5 py-0.5 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">
                                            SUDAH MAX
                                        </span>
                                    @else
                                        <span class="inline-flex px-2.5 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-800">
                                            BELUM MAX
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs font-semibold text-slate-700 mb-1">
                                        {{ $row['progress_without_wall'] }}%
                                    </div>
                                    <div class="w-full bg-slate-100 h-1.5 rounded-full">
                                        <div class="bg-indigo-600 h-1.5 rounded-full"
                                             style="width: {{ min(100, $row['progress_without_wall']) }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs font-semibold text-slate-700 mb-1">
                                        {{ $row['progress_wall_only'] }}%
                                    </div>
                                    <div class="w-full bg-slate-100 h-1.5 rounded-full">
                                        <div class="bg-amber-500 h-1.5 rounded-full"
                                             style="width: {{ min(100, $row['progress_wall_only']) }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs font-bold text-slate-900 mb-1">
                                        {{ $row['progress_overall'] }}%
                                    </div>
                                    <div class="w-full bg-slate-100 h-1.5 rounded-full">
                                        <div class="bg-emerald-600 h-1.5 rounded-full"
                                             style="width: {{ min(100, $row['progress_overall']) }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-slate-700">
                                    {{ $row['total_missing_levels'] > 0 ? number_format($row['total_missing_levels']) . ' lvl' : '0' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button"
                                            onclick="openDetailModal({{ $acc->id }})"
                                            class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-800 hover:bg-slate-700 text-white">
                                        Detail
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-slate-400">
                                Belum ada data akun.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL DETAIL BANGUNAN DESA ASAL AKUN --}}
<div id="account-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div onclick="closeDetailModal()" class="fixed inset-0 bg-slate-900/60 transition-opacity"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-4xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 id="modal-title" class="text-lg font-bold text-slate-900">-</h2>
                        <span id="modal-badge" class="px-2.5 py-0.5 text-xs font-bold rounded-full"></span>
                    </div>
                    <p id="modal-subtitle" class="text-xs text-slate-500 mt-0.5">-</p>
                </div>

                <button type="button" onclick="closeDetailModal()"
                        class="rounded-lg p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-200/70">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="px-6 py-3.5 bg-white border-b border-slate-100 grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                <div class="p-2.5 rounded-lg bg-slate-50">
                    <div class="text-[11px] uppercase text-slate-500">Non-Wall</div>
                    <div id="m-nonwall" class="text-base font-bold text-indigo-600 mt-0.5">0%</div>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50">
                    <div class="text-[11px] uppercase text-slate-500">Wall</div>
                    <div id="m-wall" class="text-base font-bold text-amber-600 mt-0.5">0%</div>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50">
                    <div class="text-[11px] uppercase text-slate-500">Total Progres</div>
                    <div id="m-overall" class="text-base font-bold text-emerald-600 mt-0.5">0%</div>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50">
                    <div class="text-[11px] uppercase text-slate-500">Sisa Upgrade</div>
                    <div id="m-missing" class="text-base font-bold text-rose-600 mt-0.5">0 lvl</div>
                </div>
            </div>

            <div class="px-6 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1">
                    <button type="button" onclick="setModalFilter('all')" id="mbtn-all"
                            class="mfilter-btn px-3 py-1 text-xs font-semibold rounded-md bg-slate-900 text-white">
                        Semua Bangunan
                    </button>
                    <button type="button" onclick="setModalFilter('incomplete')" id="mbtn-incomplete"
                            class="mfilter-btn px-3 py-1 text-xs font-semibold rounded-md text-slate-600">
                        Belum Max Saja
                    </button>
                    <button type="button" onclick="setModalFilter('max')" id="mbtn-max"
                            class="mfilter-btn px-3 py-1 text-xs font-semibold rounded-md text-slate-600">
                        Sudah Max
                    </button>
                </div>

                <input type="text" id="m-search" onkeyup="renderModalRows()"
                       placeholder="Cari bangunan..."
                       class="w-52 rounded-lg border-slate-300 text-xs py-1.5 px-2.5">
            </div>

            <div class="max-h-[55vh] overflow-y-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase sticky top-0 z-10">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Bangunan Desa Asal</th>
                            <th class="px-4 py-2.5 text-center">Jumlah</th>
                            <th class="px-4 py-2.5 text-left">Level Akun</th>
                            <th class="px-4 py-2.5 text-center">Max TH</th>
                            <th class="px-4 py-2.5 text-center">Progres</th>
                            <th class="px-4 py-2.5 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody id="m-tbody" class="divide-y divide-slate-100 bg-white"></tbody>
                </table>
            </div>

            <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button type="button" onclick="closeDetailModal()"
                        class="px-4 py-1.5 text-xs font-semibold rounded-lg bg-slate-800 hover:bg-slate-700 text-white">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="modal-accounts-json">@json($modalData)</script>

<script>
    const modalAccounts = JSON.parse(document.getElementById('modal-accounts-json').textContent || '{}');
    let currentStatusFilter = 'all';
    let activeAccount = null;
    let activeModalFilter = 'all';

    function escapeHtml(text) {
        return String(text ?? '')
            .replace(/&/g, '&')
            .replace(/</g, '<')
            .replace(/>/g, '>')
            .replace(/"/g, '"');
    }

    function setStatusFilter(status) {
        currentStatusFilter = status;
        document.querySelectorAll('.status-btn').forEach(btn => {
            btn.classList.remove('bg-slate-900', 'text-white');
            btn.classList.add('text-slate-600');
        });
        const activeBtn = document.getElementById('btn-status-' + status);
        activeBtn.classList.add('bg-slate-900', 'text-white');
        activeBtn.classList.remove('text-slate-600');
        applyAccountFilters();
    }

    function applyAccountFilters() {
        const keyword = document.getElementById('account-search').value.toLowerCase().trim();
        document.querySelectorAll('.acc-row').forEach(row => {
            const st = row.getAttribute('data-status');
            const text = row.getAttribute('data-search');
            const matchStatus = (currentStatusFilter === 'all') || (st === currentStatusFilter);
            const matchText = !keyword || text.includes(keyword);
            row.style.display = (matchStatus && matchText) ? '' : 'none';
        });
    }

    function openDetailModal(accountId) {
        const data = modalAccounts[accountId];
        if (!data) return;

        activeAccount = data;
        document.getElementById('modal-title').textContent = data.name;
        document.getElementById('modal-subtitle').textContent = `${data.tag} • Town Hall ${data.town_hall_level} (Bangunan Desa Asal)`;

        const badge = document.getElementById('modal-badge');
        if (data.is_fully_max) {
            badge.textContent = 'SUDAH MAX';
            badge.className = 'px-2.5 py-0.5 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800';
        } else {
            badge.textContent = 'BELUM MAX';
            badge.className = 'px-2.5 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-800';
        }

        document.getElementById('m-nonwall').textContent = `${data.progress_without_wall}%`;
        document.getElementById('m-wall').textContent = `${data.progress_wall_only}%`;
        document.getElementById('m-overall').textContent = `${data.progress_overall}%`;
        document.getElementById('m-missing').textContent = `${Number(data.total_missing_levels).toLocaleString()} lvl`;

        document.getElementById('m-search').value = '';
        setModalFilter('all');

        document.getElementById('account-modal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeDetailModal() {
        document.getElementById('account-modal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function setModalFilter(mode) {
        activeModalFilter = mode;
        document.querySelectorAll('.mfilter-btn').forEach(btn => {
            btn.classList.remove('bg-slate-900', 'text-white');
            btn.classList.add('text-slate-600');
        });
        const activeBtn = document.getElementById('mbtn-' + mode);
        activeBtn.classList.add('bg-slate-900', 'text-white');
        activeBtn.classList.remove('text-slate-600');
        renderModalRows();
    }

    function renderModalRows() {
        if (!activeAccount) return;

        const tbody = document.getElementById('m-tbody');
        const keyword = document.getElementById('m-search').value.toLowerCase().trim();

        let html = '';
        let count = 0;

        (activeAccount.items || []).forEach(item => {
            if (activeModalFilter === 'max' && !item.is_max) return;
            if (activeModalFilter === 'incomplete' && item.is_max) return;
            if (keyword && !item.item_name.toLowerCase().includes(keyword) && !item.item_code.toLowerCase().includes(keyword)) {
                return;
            }

            count++;
            const countClass = item.missing_count > 0 ? 'text-rose-600 font-bold' : 'text-slate-700';
            const statusBadge = item.is_max
                ? '<span class="inline-flex px-2 py-0.5 text-[11px] font-semibold rounded bg-emerald-100 text-emerald-700">Max</span>'
                : `<span class="inline-flex px-2 py-0.5 text-[11px] font-semibold rounded bg-rose-100 text-rose-700">Kurang ${item.missing_levels} lvl${item.missing_count > 0 ? ` (${item.missing_count} unit)` : ''}</span>`;

            html += `
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-2.5 font-semibold text-slate-900">
                        ${escapeHtml(item.item_name)}
                        <span class="block text-[10px] font-normal text-slate-400">${escapeHtml(item.item_code)}</span>
                    </td>
                    <td class="px-4 py-2.5 text-center ${countClass}">
                        ${item.owned_count} / ${item.max_count}
                    </td>
                    <td class="px-4 py-2.5 text-slate-700">
                        ${escapeHtml(item.levels_summary)}
                    </td>
                    <td class="px-4 py-2.5 text-center font-medium text-slate-600">
                        Lvl ${item.max_level}
                    </td>
                    <td class="px-4 py-2.5 text-center font-semibold text-slate-800">
                        ${item.percentage}%
                    </td>
                    <td class="px-4 py-2.5 text-right">
                        ${statusBadge}
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = count > 0
            ? html
            : '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Tidak ada bangunan yang sesuai filter.</td></tr>';
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeDetailModal();
    });
</script>
@endsection