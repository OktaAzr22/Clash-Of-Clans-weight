@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    @if (session('success'))
        <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            {{ session('success') }}
        </div>
    @endif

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

            <a href="{{ route('upgrade-priorities.index', $selectedTh ? ['th' => $selectedTh] : []) }}"
               class="px-3.5 py-2 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">
                Catatan Prioritas & PDF →
            </a>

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
                        <th class="px-4 py-3 text-right">Detail & Prioritas</th>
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
                                    <div class="inline-flex items-center gap-2">
                                        @if ($row['priority_count'] > 0)
                                            <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                {{ $row['priority_count'] }} prioritas
                                            </span>
                                        @endif
                                        <button type="button"
                                                onclick="openDetailModal({{ $acc->id }})"
                                                class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-800 hover:bg-slate-700 text-white">
                                            Detail
                                        </button>
                                    </div>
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

{{-- MODAL DETAIL BANGUNAN & PILIH PRIORITAS UPGRADE AKUN --}}
<div id="account-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div onclick="closeDetailModal()" class="fixed inset-0 bg-slate-900/60 transition-opacity"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <form id="modal-priority-form" method="POST" action="#"
              class="relative w-full max-w-5xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
            @csrf

            {{-- HEADER MODAL DENGAN GAMBAR TOWN HALL --}}
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="relative w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-br from-amber-100 via-orange-50 to-slate-100 border border-amber-200/80 shadow-xs flex items-center justify-center shrink-0 overflow-hidden p-1.5">
                        <img id="modal-th-img"
                             src=""
                             alt="Town Hall"
                             onerror="this.classList.add('hidden'); document.getElementById('modal-th-fallback').classList.remove('hidden');"
                             class="w-full h-full object-contain drop-shadow-sm">

                        <div id="modal-th-fallback" class="hidden flex flex-col items-center justify-center text-center">
                            <svg class="w-7 h-7 text-amber-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M4 21V10l8-6 8 6v11M9 21v-6h6v6"/>
                            </svg>
                            <span id="modal-th-fallback-text" class="text-[11px] font-black text-amber-900 mt-0.5">TH -</span>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 id="modal-title" class="text-lg sm:text-xl font-bold text-slate-900">-</h2>
                            <span id="modal-th-pill" class="px-2.5 py-0.5 text-xs font-extrabold rounded-md bg-indigo-600 text-white">
                                TH -
                            </span>
                            <span id="modal-badge" class="px-2.5 py-0.5 text-xs font-bold rounded-full"></span>
                        </div>
                        <p id="modal-subtitle" class="text-xs text-slate-500 mt-1">-</p>
                    </div>
                </div>

                <button type="button" onclick="closeDetailModal()"
                        class="rounded-lg p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 self-start">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- RINGKASAN PROGRES AKUN --}}
            <div class="px-6 py-3 bg-white border-b border-slate-100 grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                <div class="p-2 rounded-lg bg-slate-50">
                    <div class="text-[11px] uppercase text-slate-500">Non-Wall</div>
                    <div id="m-nonwall" class="text-base font-bold text-indigo-600 mt-0.5">0%</div>
                </div>
                <div class="p-2 rounded-lg bg-slate-50">
                    <div class="text-[11px] uppercase text-slate-500">Wall</div>
                    <div id="m-wall" class="text-base font-bold text-amber-600 mt-0.5">0%</div>
                </div>
                <div class="p-2 rounded-lg bg-slate-50">
                    <div class="text-[11px] uppercase text-slate-500">Total Progres</div>
                    <div id="m-overall" class="text-base font-bold text-emerald-600 mt-0.5">0%</div>
                </div>
                <div class="p-2 rounded-lg bg-slate-50">
                    <div class="text-[11px] uppercase text-slate-500">Sisa Max TH</div>
                    <div id="m-missing" class="text-base font-bold text-rose-600 mt-0.5">0 lvl</div>
                </div>
            </div>

            {{-- FILTER KATEGORI BANGUNAN, STATUS & RINGKASAN PILIHAN --}}
            <div class="px-6 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-lg border border-indigo-200 bg-indigo-50/60 p-1">
                        <button type="button" onclick="setModalCategory('all')" id="mcat-all"
                                class="mcat-btn px-3 py-1 text-xs font-bold rounded-md bg-indigo-600 text-white">
                            Semua Bangunan
                        </button>
                        <button type="button" onclick="setModalCategory('defense')" id="mcat-defense"
                                class="mcat-btn px-3 py-1 text-xs font-bold rounded-md text-indigo-700 hover:bg-indigo-100/70">
                            Pertahanan Saja
                        </button>
                    </div>

                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1">
                        <button type="button" onclick="setModalFilter('all')" id="mbtn-all"
                                class="mfilter-btn px-3 py-1 text-xs font-semibold rounded-md bg-slate-900 text-white">
                            Semua
                        </button>
                        <button type="button" onclick="setModalFilter('incomplete')" id="mbtn-incomplete"
                                class="mfilter-btn px-3 py-1 text-xs font-semibold rounded-md text-slate-600">
                            Belum Max
                        </button>
                        <button type="button" onclick="setModalFilter('max')" id="mbtn-max"
                                class="mfilter-btn px-3 py-1 text-xs font-semibold rounded-md text-slate-600">
                            Sudah Max
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span id="m-selected-summary"
                          class="px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-xs font-bold text-indigo-700">
                        0 dipilih
                    </span>
                    <input type="text" id="m-search" onkeyup="renderModalRows()"
                           placeholder="Cari bangunan..."
                           class="w-44 rounded-lg border-slate-300 text-xs py-1.5 px-2.5">
                </div>
            </div>

            {{-- TABEL BANGUNAN DALAM MODAL --}}
            <div class="max-h-[48vh] overflow-y-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase sticky top-0 z-10">
                        <tr>
                            <th class="px-3 py-2.5 text-center w-14">Pilih</th>
                            <th class="px-4 py-2.5 text-left">Bangunan & Jumlah Unit</th>
                            <th class="px-4 py-2.5 text-left">Kondisi Level Saat Ini</th>
                            <th class="px-4 py-2.5 text-center w-44">Target Level</th>
                            <th class="px-4 py-2.5 text-right w-40">Sisa Upgrade</th>
                        </tr>
                    </thead>
                    <tbody id="m-tbody" class="divide-y divide-slate-100 bg-white"></tbody>
                </table>
            </div>

            {{-- FOOTER MODAL --}}
            <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 text-[11px] text-slate-500">
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Max TH</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-indigo-500"></span> Sesuai Target</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Perlu Upgrade</span>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('upgrade-priorities.index') }}"
                       class="px-3 py-1.5 text-xs font-semibold text-indigo-600 hover:underline mr-1">
                        Lihat Rekap Prioritas →
                    </a>
                    <button type="button" onclick="closeDetailModal()"
                            class="px-4 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100">
                        Tutup
                    </button>
                    <button type="submit"
                            class="px-4 py-1.5 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">
                        Simpan Prioritas Akun Ini
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script type="application/json" id="modal-accounts-json">@json($modalData)</script>

<script>
    const modalAccounts = JSON.parse(document.getElementById('modal-accounts-json').textContent || '{}');
    let currentStatusFilter = 'all';
    let activeAccount = null;
    let activeModalFilter = 'all';
    let activeModalCategory = 'all';
    let draftSelections = {};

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

    function clampTargetLevel(rawVal, maxLevel) {
        const parsed = parseInt(rawVal, 10);
        if (isNaN(parsed) || parsed < 1) return 1;
        if (parsed > maxLevel) return maxLevel;
        return parsed;
    }

    function computeTargetDeficit(item, targetLevel) {
        const breakdown = Array.isArray(item.levels_breakdown) ? item.levels_breakdown : [];
        let missingLevels = 0;
        let unitsBelowTarget = 0;

        breakdown.forEach(group => {
            const lvl = parseInt(group.lvl || 0, 10);
            const cnt = parseInt(group.count || 0, 10);
            if (lvl < targetLevel && cnt > 0) {
                missingLevels += (targetLevel - lvl) * cnt;
                unitsBelowTarget += cnt;
            }
        });

        const unbuiltUnits = Math.max(0, (item.max_count || 0) - (item.owned_count || 0));
        if (unbuiltUnits > 0) {
            missingLevels += targetLevel * unbuiltUnits;
            unitsBelowTarget += unbuiltUnits;
        }

        return { missingLevels, unitsBelowTarget, unbuiltUnits };
    }

    function updateSelectedSummary() {
        if (!activeAccount) return;
        let selectedCount = 0;
        let totalUpgradeLevels = 0;

        (activeAccount.items || []).forEach(item => {
            const st = draftSelections[item.item_code];
            if (st && st.selected) {
                selectedCount++;
                const calc = computeTargetDeficit(item, st.target_level);
                totalUpgradeLevels += calc.missingLevels;
            }
        });

        const badge = document.getElementById('m-selected-summary');
        badge.textContent = selectedCount > 0
            ? `${selectedCount} dipilih • +${totalUpgradeLevels.toLocaleString()} lvl`
            : '0 dipilih';
    }

    function openDetailModal(accountId) {
        const data = modalAccounts[accountId];
        if (!data) return;

        activeAccount = data;
        draftSelections = {};

        const savedMap = data.priorities || {};
        (data.items || []).forEach(item => {
            const hasSaved = Object.prototype.hasOwnProperty.call(savedMap, item.item_code);
            const initialTarget = hasSaved
                ? clampTargetLevel(savedMap[item.item_code], item.max_level)
                : item.max_level;

            draftSelections[item.item_code] = {
                selected: hasSaved,
                target_level: initialTarget
            };
        });

        const thImg = document.getElementById('modal-th-img');
        const thFallback = document.getElementById('modal-th-fallback');
        const thFallbackText = document.getElementById('modal-th-fallback-text');

        thFallback.classList.add('hidden');
        thImg.classList.remove('hidden');
        thImg.src = data.th_image;
        thImg.alt = `Town Hall ${data.town_hall_level}`;
        thFallbackText.textContent = `TH ${data.town_hall_level}`;

        document.getElementById('modal-priority-form').action = data.sync_url;
        document.getElementById('modal-title').textContent = data.name;
        document.getElementById('modal-th-pill').textContent = `TH ${data.town_hall_level}`;
        document.getElementById('modal-subtitle').textContent = `${data.tag} • Klik bangunan untuk memilih prioritas & atur target level`;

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
        activeModalCategory = 'all';
        activeModalFilter = 'all';
        syncModalFilterButtons();
        updateSelectedSummary();
        renderModalRows();

        document.getElementById('account-modal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeDetailModal() {
        document.getElementById('account-modal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function setModalCategory(category) {
        activeModalCategory = category;
        syncModalFilterButtons();
        renderModalRows();
    }

    function setModalFilter(mode) {
        activeModalFilter = mode;
        syncModalFilterButtons();
        renderModalRows();
    }

    function syncModalFilterButtons() {
        document.querySelectorAll('.mcat-btn').forEach(btn => {
            btn.classList.remove('bg-indigo-600', 'text-white');
            btn.classList.add('text-indigo-700');
        });
        const activeCatBtn = document.getElementById('mcat-' + activeModalCategory);
        if (activeCatBtn) {
            activeCatBtn.classList.add('bg-indigo-600', 'text-white');
            activeCatBtn.classList.remove('text-indigo-700');
        }

        document.querySelectorAll('.mfilter-btn').forEach(btn => {
            btn.classList.remove('bg-slate-900', 'text-white');
            btn.classList.add('text-slate-600');
        });
        const activeStatusBtn = document.getElementById('mbtn-' + activeModalFilter);
        if (activeStatusBtn) {
            activeStatusBtn.classList.add('bg-slate-900', 'text-white');
            activeStatusBtn.classList.remove('text-slate-600');
        }
    }

    function toggleDraftCheck(code, checked) {
        if (!draftSelections[code]) return;
        draftSelections[code].selected = checked;
        updateSelectedSummary();
        renderModalRows();
    }

    function toggleRowClick(code) {
        if (!draftSelections[code]) return;
        draftSelections[code].selected = !draftSelections[code].selected;
        updateSelectedSummary();
        renderModalRows();
    }

    function setDraftLevel(code, rawVal, maxLevel) {
        if (!draftSelections[code]) return;
        draftSelections[code].target_level = clampTargetLevel(rawVal, maxLevel);
        draftSelections[code].selected = true;
        updateSelectedSummary();
        renderModalRows();
    }

    function stepDraftLevel(code, delta, maxLevel) {
        if (!draftSelections[code]) return;
        const nextVal = clampTargetLevel(draftSelections[code].target_level + delta, maxLevel);
        setDraftLevel(code, nextVal, maxLevel);
    }

    function renderLevelPills(item, targetLevel) {
        const breakdown = Array.isArray(item.levels_breakdown) ? item.levels_breakdown : [];
        let pillsHtml = '';

        if (breakdown.length === 0 && (item.owned_count || 0) === 0) {
            pillsHtml = `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-500">Belum dibangun</span>`;
        } else if (breakdown.length === 0) {
            pillsHtml = `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700">${escapeHtml(item.levels_summary)}</span>`;
        } else {
            pillsHtml = breakdown.map(g => {
                const lvl = parseInt(g.lvl || 0, 10);
                const cnt = parseInt(g.count || 0, 10);
                let pillClass = 'bg-amber-50 text-amber-800 border-amber-200'; // perlu upgrade

                if (lvl >= item.max_level) {
                    pillClass = 'bg-emerald-50 text-emerald-700 border-emerald-200'; // sudah max TH
                } else if (lvl >= targetLevel) {
                    pillClass = 'bg-indigo-50 text-indigo-700 border-indigo-200'; // sudah capai target wajib
                }

                return `<span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-bold ${pillClass}">${cnt}× Lv ${lvl}</span>`;
            }).join(' ');
        }

        const unbuilt = Math.max(0, (item.max_count || 0) - (item.owned_count || 0));
        if (unbuilt > 0) {
            pillsHtml += ` <span class="inline-flex items-center px-2 py-0.5 rounded-md border border-rose-200 bg-rose-50 text-rose-700 text-[11px] font-bold">+${unbuilt} unit belum ada</span>`;
        }

        return `<div class="flex flex-wrap items-center gap-1.5">${pillsHtml}</div>`;
    }

    function renderModalRows() {
        if (!activeAccount) return;

        const tbody = document.getElementById('m-tbody');
        const keyword = document.getElementById('m-search').value.toLowerCase().trim();

        let html = '';
        let count = 0;

        (activeAccount.items || []).forEach(item => {
            const state = draftSelections[item.item_code] || { selected: false, target_level: item.max_level };
            const codeEsc = escapeHtml(item.item_code);

            const isHiddenByCategory = (activeModalCategory === 'defense' && !item.is_defense);
            const isHiddenByTab = (activeModalFilter === 'max' && !item.is_max)
                || (activeModalFilter === 'incomplete' && item.is_max);
            const isHiddenBySearch = keyword
                && !item.item_name.toLowerCase().includes(keyword)
                && !item.item_code.toLowerCase().includes(keyword);

            const hiddenAttr = (isHiddenByCategory || isHiddenByTab || isHiddenBySearch) ? 'style="display:none"' : '';
            if (!hiddenAttr) count++;

            const calc = computeTargetDeficit(item, state.target_level);
            const rowBg = state.selected ? 'bg-indigo-50/50 hover:bg-indigo-50/80' : 'hover:bg-slate-50';

            const categoryTag = item.is_defense
                ? '<span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-amber-50 text-amber-700 border border-amber-200/80">Pertahanan</span>'
                : '';

            const unitInfo = item.missing_count > 0
                ? `<span class="text-rose-600 font-bold">${item.owned_count}/${item.max_count} unit</span>`
                : `<span class="text-slate-500">${item.owned_count}/${item.max_count} unit</span>`;

            let statusHtml = '';
            if (item.is_max) {
                statusHtml = `<span class="inline-flex px-2.5 py-1 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-800">✓ Sudah Max</span>`;
            } else if (calc.missingLevels === 0) {
                statusHtml = `
                    <span class="inline-flex px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-indigo-100 text-indigo-700">✓ Capai Target</span>
                    <span class="block text-[10px] text-slate-400 mt-0.5">Sisa ke Max: ${item.missing_levels} lvl</span>
                `;
            } else {
                const subNote = state.target_level < item.max_level
                    ? `Target Lv ${state.target_level} (${calc.unitsBelowTarget} unit)`
                    : `${calc.unitsBelowTarget} unit perlu naik`;
                statusHtml = `
                    <span class="inline-flex px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-rose-100 text-rose-700">Kurang ${calc.missingLevels} lvl</span>
                    <span class="block text-[10px] text-slate-500 mt-0.5">${subNote}</span>
                `;
            }

            const maxQuickBtn = state.target_level < item.max_level
                ? `<button type="button" onclick="event.stopPropagation(); setDraftLevel('${codeEsc}', ${item.max_level}, ${item.max_level})"
                           class="ml-1 text-[10px] font-bold text-indigo-600 hover:underline">Max</button>`
                : '';

            html += `
                <tr class="transition-colors ${rowBg}" ${hiddenAttr}>
                    <td class="px-3 py-3 text-center">
                        <input type="checkbox"
                               id="chk-${codeEsc}"
                               name="items[${codeEsc}][selected]"
                               value="1"
                               ${state.selected ? 'checked' : ''}
                               onchange="toggleDraftCheck('${codeEsc}', this.checked)"
                               class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                    </td>

                    <td onclick="toggleRowClick('${codeEsc}')" class="px-4 py-3 cursor-pointer select-none">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-slate-900 text-[13px]">${escapeHtml(item.item_name)}</span>
                            ${categoryTag}
                        </div>
                        <div class="text-[11px] mt-0.5">${unitInfo}</div>
                    </td>

                    <td onclick="toggleRowClick('${codeEsc}')" class="px-4 py-3 cursor-pointer">
                        ${renderLevelPills(item, state.target_level)}
                    </td>

                    <td class="px-4 py-3 text-center">
                        <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white overflow-hidden shadow-2xs">
                            <button type="button"
                                    onclick="stepDraftLevel('${codeEsc}', -1, ${item.max_level})"
                                    class="px-2 py-1 text-slate-600 hover:bg-slate-100 font-bold leading-none">-</button>
                            <input type="number"
                                   name="items[${codeEsc}][target_level]"
                                   value="${state.target_level}"
                                   min="1"
                                   max="${item.max_level}"
                                   onchange="setDraftLevel('${codeEsc}', this.value, ${item.max_level})"
                                   class="w-12 border-0 border-x border-slate-200 text-xs py-1 px-1 text-center font-bold text-slate-900 focus:ring-0">
                            <button type="button"
                                    onclick="stepDraftLevel('${codeEsc}', 1, ${item.max_level})"
                                    class="px-2 py-1 text-slate-600 hover:bg-slate-100 font-bold leading-none">+</button>
                        </div>
                        <div class="text-[10px] text-slate-400 mt-1">
                            Max TH: Lvl ${item.max_level}${maxQuickBtn}
                        </div>
                    </td>

                    <td class="px-4 py-3 text-right">
                        ${statusHtml}
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = count > 0
            ? html
            : '<tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Tidak ada bangunan yang sesuai filter.</td></tr>';
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeDetailModal();
    });
</script>
@endsection