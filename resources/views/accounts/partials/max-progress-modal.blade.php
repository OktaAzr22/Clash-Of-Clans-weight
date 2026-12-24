@push('modals')
{{-- MODAL DETAIL BANGUNAN & PILIH PRIORITAS UPGRADE AKUN --}}
<x-modal id="account-detail-modal" size="max-w-5xl">
    <form id="modal-priority-form" method="POST" action="#" class="flex flex-col min-h-0 overflow-hidden">
        @csrf

        {{-- HEADER MODAL DENGAN GAMBAR TOWN HALL --}}
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-4 shrink-0">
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
                    class="rounded-lg p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 self-start transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- RINGKASAN PROGRES AKUN --}}
        <div class="px-6 py-3 bg-white border-b border-slate-100 grid grid-cols-2 sm:grid-cols-4 gap-3 text-center shrink-0">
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
        <div class="px-6 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-lg border border-indigo-200 bg-indigo-50/60 p-1">
                    <button type="button" onclick="setModalCategory('all')" id="mcat-all"
                            class="mcat-btn px-3 py-1 text-xs font-bold rounded-md bg-indigo-600 text-white transition">
                        Semua Bangunan
                    </button>
                    <button type="button" onclick="setModalCategory('defense')" id="mcat-defense"
                            class="mcat-btn px-3 py-1 text-xs font-bold rounded-md text-indigo-700 hover:bg-indigo-100/70 transition">
                        Pertahanan Saja
                    </button>
                </div>

                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1">
                    <button type="button" onclick="setModalFilter('all')" id="mbtn-all"
                            class="mfilter-btn px-3 py-1 text-xs font-semibold rounded-md bg-slate-900 text-white transition">
                        Semua
                    </button>
                    <button type="button" onclick="setModalFilter('incomplete')" id="mbtn-incomplete"
                            class="mfilter-btn px-3 py-1 text-xs font-semibold rounded-md text-slate-600 transition">
                        Belum Max
                    </button>
                    <button type="button" onclick="setModalFilter('max')" id="mbtn-max"
                            class="mfilter-btn px-3 py-1 text-xs font-semibold rounded-md text-slate-600 transition">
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
        <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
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
                        class="px-4 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 transition">
                    Tutup
                </button>
                <button type="submit"
                        class="px-4 py-1.5 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white transition">
                    Simpan Prioritas Akun Ini
                </button>
            </div>
        </div>
    </form>
</x-modal>
@endpush

@push('scripts')
<script>
    const DETAIL_MODAL_ID = 'account-detail-modal';
    let modalAccounts = @json($modalData ?? []);
    let activeAccount = null;
    let activeModalFilter = 'all';
    let activeModalCategory = 'all';
    let draftSelections = {};

    function refreshModalAccountsFromDom() {
        const jsonEl = document.getElementById('modal-accounts-json');
        if (!jsonEl) return;
        try {
            modalAccounts = JSON.parse(jsonEl.textContent || '{}');
        } catch (e) {}
    }

    function findItemByCode(code) {
        if (!activeAccount || !Array.isArray(activeAccount.items)) return null;
        return activeAccount.items.find(i => String(i.item_code) === String(code)) || null;
    }

    function escapeHtml(text) {
        return String(text ?? '')
            .replace(/&/g, '&')
            .replace(/</g, '<')
            .replace(/>/g, '>')
            .replace(/"/g, '"');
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
            if (item.is_max) return;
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
        refreshModalAccountsFromDom();
        const data = modalAccounts[accountId];
        if (!data) return;

        activeAccount = data;
        draftSelections = {};

        const savedMap = data.priorities || {};
        (data.items || []).forEach(item => {
            const hasSaved = !item.is_max && Object.prototype.hasOwnProperty.call(savedMap, item.item_code);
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
        document.getElementById('modal-subtitle').textContent = `${data.tag} • Centang bangunan yang belum max untuk mengatur prioritas & target level`;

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

        if (typeof window.openModal === 'function') {
            window.openModal(DETAIL_MODAL_ID);
        } else {
            const modal = document.getElementById(DETAIL_MODAL_ID);
            const panel = modal?.querySelector('[data-modal-panel="true"]');
            if (modal) {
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
        }
    }

    function closeDetailModal() {
        if (typeof window.closeModal === 'function') {
            window.closeModal(DETAIL_MODAL_ID);
        } else {
            const modal = document.getElementById(DETAIL_MODAL_ID);
            const panel = modal?.querySelector('[data-modal-panel="true"]');
            if (modal) {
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
        }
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
        const item = findItemByCode(code);
        if (!item || item.is_max || !draftSelections[code]) return;
        draftSelections[code].selected = checked;
        updateSelectedSummary();
        renderModalRows();
    }

    function toggleRowClick(code) {
        const item = findItemByCode(code);
        if (!item || item.is_max || !draftSelections[code]) return;
        draftSelections[code].selected = !draftSelections[code].selected;
        updateSelectedSummary();
        renderModalRows();
    }

    function setDraftLevel(code, rawVal, maxLevel) {
        const item = findItemByCode(code);
        if (!item || item.is_max || !draftSelections[code]) return;
        draftSelections[code].target_level = clampTargetLevel(rawVal, maxLevel);
        draftSelections[code].selected = true;
        updateSelectedSummary();
        renderModalRows();
    }

    function stepDraftLevel(code, delta, maxLevel) {
        const item = findItemByCode(code);
        if (!item || item.is_max || !draftSelections[code]) return;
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
                let pillClass = 'bg-amber-50 text-amber-800 border-amber-200';

                if (lvl >= item.max_level) {
                    pillClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                } else if (lvl >= targetLevel) {
                    pillClass = 'bg-indigo-50 text-indigo-700 border-indigo-200';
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
            const isMax = Boolean(item.is_max);
            const state = draftSelections[item.item_code] || { selected: false, target_level: item.max_level };
            const codeEsc = escapeHtml(item.item_code);

            const isHiddenByCategory = (activeModalCategory === 'defense' && !item.is_defense);
            const isHiddenByTab = (activeModalFilter === 'max' && !isMax)
                || (activeModalFilter === 'incomplete' && isMax);
            const isHiddenBySearch = keyword
                && !item.item_name.toLowerCase().includes(keyword)
                && !item.item_code.toLowerCase().includes(keyword);

            const hiddenAttr = (isHiddenByCategory || isHiddenByTab || isHiddenBySearch) ? 'style="display:none"' : '';
            if (!hiddenAttr) count++;

            const calc = computeTargetDeficit(item, state.target_level);
            const rowBg = isMax
                ? 'bg-slate-50/40'
                : (state.selected ? 'bg-indigo-50/50 hover:bg-indigo-50/80' : 'hover:bg-slate-50');

            const categoryTag = item.is_defense
                ? '<span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-amber-50 text-amber-700 border border-amber-200/80">Pertahanan</span>'
                : '';

            const unitInfo = item.missing_count > 0
                ? `<span class="text-rose-600 font-bold">${item.owned_count}/${item.max_count} unit</span>`
                : `<span class="text-slate-500">${item.owned_count}/${item.max_count} unit</span>`;

            // Kolom 1: Checkbox hanya untuk bangunan yang belum max
            const selectCellHtml = isMax
                ? `<span title="Bangunan sudah maksimal untuk TH ini" class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-slate-100 text-slate-400">
                       <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                           <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                       </svg>
                   </span>`
                : `<input type="checkbox"
                          id="chk-${codeEsc}"
                          name="items[${codeEsc}][selected]"
                          value="1"
                          ${state.selected ? 'checked' : ''}
                          onchange="toggleDraftCheck('${codeEsc}', this.checked)"
                          class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">`;

            // Kolom 4: Input target level hanya untuk bangunan yang belum max
            let targetCellHtml = '';
            if (isMax) {
                targetCellHtml = `<span class="text-xs font-semibold text-slate-300 select-none">—</span>`;
            } else {
                const maxQuickBtn = state.target_level < item.max_level
                    ? `<button type="button" onclick="event.stopPropagation(); setDraftLevel('${codeEsc}', ${item.max_level}, ${item.max_level})"
                               class="ml-1 text-[10px] font-bold text-indigo-600 hover:underline">Max</button>`
                    : '';

                targetCellHtml = `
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
                `;
            }

            // Kolom 5: Status sisa upgrade
            let statusHtml = '';
            if (isMax) {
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

            const rowTriggerAttr = isMax
                ? 'class="px-4 py-3 select-none"'
                : `onclick="toggleRowClick('${codeEsc}')" class="px-4 py-3 cursor-pointer select-none"`;

            const pillsTriggerAttr = isMax
                ? 'class="px-4 py-3"'
                : `onclick="toggleRowClick('${codeEsc}')" class="px-4 py-3 cursor-pointer"`;

            html += `
                <tr class="transition-colors ${rowBg}" ${hiddenAttr}>
                    <td class="px-3 py-3 text-center">
                        ${selectCellHtml}
                    </td>

                    <td ${rowTriggerAttr}>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-slate-900 text-[13px]">${escapeHtml(item.item_name)}</span>
                            ${categoryTag}
                        </div>
                        <div class="text-[11px] mt-0.5">${unitInfo}</div>
                    </td>

                    <td ${pillsTriggerAttr}>
                        ${renderLevelPills(item, state.target_level)}
                    </td>

                    <td class="px-4 py-3 text-center">
                        ${targetCellHtml}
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
</script>
@endpush