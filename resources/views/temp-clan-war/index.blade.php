@extends('layouts.app')

@section('title', 'Cek Susunan War Klan (Sementara)')

@section('content')
<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="max-w-2xl">
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-amber-600 dark:text-amber-400 mb-1">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                Live API Lookup • Fitur Sementara
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Cek War Klan & Mineral Akun
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Cari nama klan atau tempel <span class="font-mono font-bold">#TagKlan</span> untuk melihat ukuran war (berapa vs berapa), distribusi TH, serta mineral akun yang terdaftar di database.
            </p>
        </div>

        <a href="{{ route('mineral-comparison.index') }}"
           class="h-10 inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 px-3.5 text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 transition self-start md:self-auto">
            ← Kembali ke Perbandingan
        </a>
    </div>

    {{-- FORM PENCARIAN KLAN --}}
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs space-y-3">
        <form id="clanSearchForm" onsubmit="event.preventDefault(); ClanWarLookup.search();" class="flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input id="clanQueryInput"
                       type="text"
                       autocomplete="off"
                       placeholder="Ketik nama klan (misal: Rama Streak) atau langsung #TagKlan..."
                       class="h-11 w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 pl-10 pr-4 text-xs sm:text-sm font-semibold text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <button type="submit"
                    id="clanSearchBtn"
                    class="h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white px-5 text-xs sm:text-sm font-extrabold shadow-xs transition cursor-pointer shrink-0">
                <span>Cari & Cek War</span>
            </button>
        </form>

        {{-- Riwayat Pencarian Cepat (LocalStorage) --}}
        <div id="recentClansWrap" class="hidden flex-wrap items-center gap-2 pt-1">
            <span class="text-[11px] font-bold text-slate-400">Terakhir dicek:</span>
            <div id="recentClansList" class="flex flex-wrap items-center gap-1.5"></div>
        </div>
    </div>

    {{-- ALERT ERROR / INFO --}}
    <div id="lookupAlertBox" class="hidden rounded-2xl border px-4 py-3.5 text-xs sm:text-sm font-semibold"></div>

    {{-- LOADING --}}
    <div id="lookupLoadingBox" class="hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 py-14 text-center">
        <svg class="w-7 h-7 animate-spin text-indigo-600 mx-auto mb-2.5" viewBox="0 0 24 24" fill="none">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
        </svg>
        <p id="lookupLoadingText" class="text-xs sm:text-sm font-bold text-slate-600 dark:text-slate-300">
            Mengambil data dari server Clash of Clans...
        </p>
    </div>

    {{-- HASIL PENCARIAN DAFTAR KLAN --}}
    <div id="clanListSection" class="hidden space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                Pilih Klan untuk Mengecek War Aktif
            </h2>
            <span id="clanListCount" class="text-xs font-bold text-slate-500"></span>
        </div>

        <div id="clanListGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5"></div>
    </div>

    {{-- HASIL DETAIL WAR AKTIF --}}
    <div id="warResultSection" class="hidden space-y-5">
        {{-- Banner Header Matchup (Berapa vs Berapa) --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="warSizeBadge" class="rounded-lg bg-indigo-600 text-white px-3 py-1 font-mono text-xs sm:text-sm font-extrabold">
                        15 vs 15
                    </span>
                    <span id="warStateBadge" class="rounded-lg bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 px-2.5 py-1 text-xs font-extrabold">
                        Preparation Day
                    </span>
                </div>

                <button type="button"
                        id="warRefreshBtn"
                        onclick="ClanWarLookup.refreshCurrentWar()"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                    ↻ Refresh Data War
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-[1fr_auto_1fr] items-center gap-4 pt-4">
                {{-- Klan Utama --}}
                <div class="flex items-center gap-3">
                    <img id="warClanBadge" src="" alt="" class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 object-contain p-1 hidden">
                    <div class="min-w-0">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Klan Dicari</div>
                        <h3 id="warClanName" class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white truncate">-</h3>
                        <div class="flex items-center gap-2 text-xs text-slate-500 mt-0.5 flex-wrap">
                            <span id="warClanTag" class="font-mono">-</span>
                            <span>•</span>
                            <span id="warClanStats" class="font-mono font-bold text-slate-700 dark:text-slate-300">-</span>
                        </div>
                        <div id="warClanDbSummary" class="mt-1.5 inline-block rounded-md bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200/80 dark:border-emerald-800 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300"></div>
                    </div>
                </div>

                <div class="text-center font-mono text-sm font-extrabold text-slate-400">VS</div>

                {{-- Klan Lawan --}}
                <div class="flex items-center md:justify-end gap-3 md:text-right">
                    <div class="min-w-0 order-2 md:order-1">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-rose-600 dark:text-rose-400">Lawan</div>
                        <h3 id="warOppName" class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white truncate">-</h3>
                        <div class="flex items-center md:justify-end gap-2 text-xs text-slate-500 mt-0.5 flex-wrap">
                            <span id="warOppTag" class="font-mono">-</span>
                            <span>•</span>
                            <span id="warOppStats" class="font-mono font-bold text-slate-700 dark:text-slate-300">-</span>
                        </div>
                        <div id="warOppDbSummary" class="mt-1.5 inline-block rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-bold text-slate-600 dark:text-slate-300"></div>
                    </div>
                    <img id="warOppBadge" src="" alt="" class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 object-contain p-1 hidden order-1 md:order-2">
                </div>
            </div>
        </div>

        {{-- RINGKASAN KOMPOSISI TH (TH BERAPA SAJA) --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-xs">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                    Komposisi Town Hall (TH Berapa Saja)
                </h3>
                <span class="text-xs text-slate-500">Perbandingan jumlah akun per TH</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-2.5 font-extrabold">Level TH</th>
                            <th id="thTableClanHead" class="px-4 py-2.5 font-extrabold text-center text-indigo-600 dark:text-indigo-400">Klan</th>
                            <th id="thTableOppHead" class="px-4 py-2.5 font-extrabold text-center text-rose-600 dark:text-rose-400">Lawan</th>
                            <th class="px-4 py-2.5 font-extrabold text-right">Selisih</th>
                        </tr>
                    </thead>
                    <tbody id="thBreakdownBody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                </table>
            </div>
        </div>

        {{-- SUSUNAN PETA WAR (#1 s/d #N) + MINERAL DB --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-xs">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                        Susunan Roster Peta War (#1 – #<span id="rosterMaxNum">15</span>) & Data Mineral DB
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Akun yang cocok dengan <span class="font-mono">#tag</span> di database otomatis menampilkan nominal mineralnya.
                    </p>
                </div>

                <label class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                    <input id="onlyDbAccountsCheckbox"
                           type="checkbox"
                           onchange="ClanWarLookup.renderRosterTable()"
                           class="rounded border-slate-300 text-indigo-600">
                    <span>Hanya Baris yang Ada Akun DB</span>
                </label>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500">
                            <th class="px-3.5 py-3 font-extrabold text-center w-14">Pos</th>
                            <th id="rosterClanHead" class="px-4 py-3 font-extrabold text-indigo-600 dark:text-indigo-400">Anggota Klan & Mineral</th>
                            <th id="rosterOppHead" class="px-4 py-3 font-extrabold text-rose-600 dark:text-rose-400">Anggota Lawan & Mineral</th>
                        </tr>
                    </thead>
                    <tbody id="warRosterBody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const ClanWarLookup = {
    searchUrl: @js(route('temp-clan-war.search')),
    warUrl: @js(route('temp-clan-war.war')),
    storageKey: 'coc_temp_recent_clans_v1',
    currentWarPayload: null,
    currentClanTag: null,

    init() {
        this.renderRecentClans();
    },

    getRecentClans() {
        try {
            return JSON.parse(localStorage.getItem(this.storageKey) || '[]');
        } catch {
            return [];
        }
    },

    saveRecentClan(tag, name) {
        if (!tag) return;
        const list = this.getRecentClans().filter(item => item.tag !== tag);
        list.unshift({ tag, name: name || tag });
        localStorage.setItem(this.storageKey, JSON.stringify(list.slice(0, 6)));
        this.renderRecentClans();
    },

    renderRecentClans() {
        const wrap = document.getElementById('recentClansWrap');
        const container = document.getElementById('recentClansList');
        const list = this.getRecentClans();
        if (!wrap || !container) return;

        if (list.length === 0) {
            wrap.classList.add('hidden');
            wrap.classList.remove('flex');
            return;
        }

        wrap.classList.remove('hidden');
        wrap.classList.add('flex');
        container.innerHTML = list.map(c => `
            <button type="button"
                    onclick="ClanWarLookup.inspectWar('${this.esc(c.tag)}')"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-indigo-50 dark:hover:bg-indigo-950/60 px-2.5 py-1 text-[11px] font-bold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                <span>${this.esc(c.name)}</span>
                <span class="font-mono text-[10px] text-slate-400">${this.esc(c.tag)}</span>
            </button>
        `).join('');
    },

    showAlert(message, tone = 'error') {
        const box = document.getElementById('lookupAlertBox');
        if (!box) return;
        box.textContent = message;
        box.className = 'rounded-2xl border px-4 py-3.5 text-xs sm:text-sm font-semibold ' + (
            tone === 'info'
                ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200'
                : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300'
        );
    },

    hideAlert() {
        document.getElementById('lookupAlertBox')?.classList.add('hidden');
    },

    setLoading(active, text = 'Mengambil data dari server Clash of Clans...') {
        const box = document.getElementById('lookupLoadingBox');
        const label = document.getElementById('lookupLoadingText');
        if (label) label.textContent = text;
        if (box) box.classList.toggle('hidden', !active);
    },

    async search() {
        const q = (document.getElementById('clanQueryInput')?.value || '').trim();
        if (q.length < 2) {
            this.showAlert('Masukkan minimal 2 karakter nama klan atau #tag klan.');
            return;
        }

        this.hideAlert();
        document.getElementById('clanListSection')?.classList.add('hidden');
        document.getElementById('warResultSection')?.classList.add('hidden');
        this.setLoading(true, `Mencari klan "${q}"...`);

        try {
            const url = `${this.searchUrl}?q=${encodeURIComponent(q)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (!res.ok || !data.ok) {
                this.setLoading(false);
                this.showAlert(data.message || 'Gagal mencari klan.');
                return;
            }

            if (data.direct_tag) {
                await this.inspectWar(data.direct_tag);
                return;
            }

            this.setLoading(false);
            this.renderClanList(data.clans || []);
        } catch (err) {
            this.setLoading(false);
            this.showAlert('Terjadi kesalahan jaringan saat mencari klan.');
        }
    },

    renderClanList(clans) {
        const section = document.getElementById('clanListSection');
        const grid = document.getElementById('clanListGrid');
        const count = document.getElementById('clanListCount');
        if (!section || !grid) return;

        if (clans.length === 0) {
            this.showAlert('Tidak ada klan yang cocok dengan kata kunci tersebut.', 'info');
            return;
        }

        count.textContent = `${clans.length} klan ditemukan`;
        grid.innerHTML = clans.map(c => {
            const logBadge = c.is_war_log_public
                ? `<span class="rounded-md bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800 px-2 py-0.5 text-[10px] font-extrabold">War Log Public</span>`
                : `<span class="rounded-md bg-slate-100 dark:bg-slate-800 text-slate-500 px-2 py-0.5 text-[10px] font-bold">War Log Private</span>`;

            return `
                <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 flex flex-col justify-between gap-3 shadow-xs">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            ${c.badge_url ? `<img src="${this.esc(c.badge_url)}" alt="" class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 shrink-0">` : ''}
                            <div class="min-w-0">
                                <div class="font-extrabold text-sm text-slate-900 dark:text-white truncate">${this.esc(c.name)}</div>
                                <div class="font-mono text-[11px] text-slate-400">${this.esc(c.tag)} • Lv.${c.level}</div>
                            </div>
                        </div>
                        ${logBadge}
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-100 dark:border-slate-800">
                        <span>Member: <strong class="text-slate-800 dark:text-slate-200">${c.members}/50</strong> • Win: <strong>${c.war_wins}</strong></span>
                        <button type="button"
                                onclick="ClanWarLookup.inspectWar('${this.esc(c.tag)}')"
                                class="rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 text-xs font-extrabold transition cursor-pointer">
                            Cek War →
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        section.classList.remove('hidden');
    },

    async inspectWar(tag) {
        this.currentClanTag = tag;
        this.hideAlert();
        document.getElementById('warResultSection')?.classList.add('hidden');
        this.setLoading(true, `Mengambil susunan war klan ${tag}...`);

        try {
            const url = `${this.warUrl}?tag=${encodeURIComponent(tag)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            this.setLoading(false);

            if (!res.ok || !data.ok) {
                this.showAlert(data.message || 'Gagal mengambil data war klan.');
                return;
            }

            if (!data.in_war) {
                this.saveRecentClan(data.clan_tag || tag, data.clan_tag || tag);
                this.showAlert(data.message || 'Klan sedang tidak dalam war.', 'info');
                return;
            }

            this.currentWarPayload = data;
            this.saveRecentClan(data.clan.tag, data.clan.name);
            this.renderWarResult(data);
        } catch (err) {
            this.setLoading(false);
            this.showAlert('Terjadi kesalahan saat memuat data war.');
        }
    },

    refreshCurrentWar() {
        if (this.currentClanTag) {
            this.inspectWar(this.currentClanTag);
        }
    },

    renderWarResult(data) {
        const section = document.getElementById('warResultSection');
        if (!section) return;

        document.getElementById('warSizeBadge').textContent = `${data.team_size} vs ${data.team_size}`;
        document.getElementById('warStateBadge').textContent = data.state_label;
        document.getElementById('rosterMaxNum').textContent = data.team_size;

        // Info Klan Utama
        document.getElementById('warClanName').textContent = data.clan.name;
        document.getElementById('warClanTag').textContent = data.clan.tag;
        document.getElementById('warClanStats').textContent = `⭐ ${data.clan.stars} (${data.clan.destruction}%)`;
        document.getElementById('warClanDbSummary').textContent =
            `DB Terdeteksi: ${data.clan.db_matched_count} akun • Total Mineral: ${data.clan.db_mineral_sum_fmt}`;

        const cBadge = document.getElementById('warClanBadge');
        if (data.clan.badge_url) {
            cBadge.src = data.clan.badge_url;
            cBadge.classList.remove('hidden');
        } else {
            cBadge.classList.add('hidden');
        }

        // Info Klan Lawan
        document.getElementById('warOppName').textContent = data.opponent.name;
        document.getElementById('warOppTag').textContent = data.opponent.tag;
        document.getElementById('warOppStats').textContent = `⭐ ${data.opponent.stars} (${data.opponent.destruction}%)`;
        document.getElementById('warOppDbSummary').textContent =
            `DB Terdeteksi: ${data.opponent.db_matched_count} akun • Total Mineral: ${data.opponent.db_mineral_sum_fmt}`;

        const oBadge = document.getElementById('warOppBadge');
        if (data.opponent.badge_url) {
            oBadge.src = data.opponent.badge_url;
            oBadge.classList.remove('hidden');
        } else {
            oBadge.classList.add('hidden');
        }

        // Tabel Komposisi TH
        document.getElementById('thTableClanHead').textContent = data.clan.name;
        document.getElementById('thTableOppHead').textContent = data.opponent.name;
        document.getElementById('thBreakdownBody').innerHTML = (data.th_breakdown || []).map(row => {
            const diffTxt = row.diff === 0 ? '0' : (row.diff > 0 ? `+${row.diff}` : `${row.diff}`);
            const diffCls = row.diff === 0
                ? 'text-slate-400'
                : (row.diff > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400');

            return `
                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                    <td class="px-4 py-2.5 font-extrabold text-slate-900 dark:text-white">
                        <span class="inline-block rounded-md bg-indigo-600 text-white px-2 py-0.5 font-mono text-[11px]">TH ${row.th}</span>
                    </td>
                    <td class="px-4 py-2.5 text-center font-mono font-extrabold text-slate-800 dark:text-slate-100">${row.clan_count}</td>
                    <td class="px-4 py-2.5 text-center font-mono font-extrabold text-slate-800 dark:text-slate-100">${row.opp_count}</td>
                    <td class="px-4 py-2.5 text-right font-mono font-extrabold ${diffCls}">${diffTxt}</td>
                </tr>
            `;
        }).join('');

        // Tabel Roster Peta War
        document.getElementById('rosterClanHead').textContent = `${data.clan.name} (${data.clan.tag})`;
        document.getElementById('rosterOppHead').textContent = `${data.opponent.name} (${data.opponent.tag})`;
        this.renderRosterTable();

        section.classList.remove('hidden');
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    renderRosterTable() {
        const data = this.currentWarPayload;
        const tbody = document.getElementById('warRosterBody');
        if (!data || !tbody) return;

        const onlyDb = Boolean(document.getElementById('onlyDbAccountsCheckbox')?.checked);
        const clanList = data.clan.members || [];
        const oppList = data.opponent.members || [];
        const maxLen = Math.max(clanList.length, oppList.length);

        const rowsHtml = [];
        for (let i = 0; i < maxLen; i++) {
            const c = clanList[i] || null;
            const o = oppList[i] || null;
            const hasDbMatch = Boolean((c && c.in_db) || (o && o.in_db));

            if (onlyDb && !hasDbMatch) continue;

            const pos = (c?.map_position || o?.map_position || (i + 1));
            rowsHtml.push(`
                <tr class="${hasDbMatch ? 'bg-emerald-50/35 dark:bg-emerald-950/15' : ''} hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                    <td class="px-3.5 py-3 text-center font-mono font-extrabold text-slate-500 align-top">#${pos}</td>
                    <td class="px-4 py-3 align-top">${this.renderMemberCell(c)}</td>
                    <td class="px-4 py-3 align-top">${this.renderMemberCell(o)}</td>
                </tr>
            `);
        }

        tbody.innerHTML = rowsHtml.length > 0
            ? rowsHtml.join('')
            : `<tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">Tidak ada akun yang cocok dengan database lokal pada war ini.</td></tr>`;
    },

    renderMemberCell(member) {
        if (!member) return `<span class="text-slate-400 italic">-</span>`;

        const db = member.db_account;
        const dbBlock = db
            ? `<div class="mt-2 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/80 dark:bg-emerald-950/50 px-3 py-2">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                            ✓ Terdaftar di DB (${this.esc(db.name)})
                        </span>
                        <a href="${this.esc(db.show_url)}" class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                            Detail Akun →
                        </a>
                    </div>
                    <div class="mt-1 flex items-center gap-3 flex-wrap font-mono text-xs">
                        <span class="font-extrabold text-amber-600 dark:text-amber-400">
                            Mineral: ${this.esc(db.mineral_ge_fmt)}
                        </span>
                        ${db.mineral_de_fmt ? `<span class="font-bold text-purple-600 dark:text-purple-400">DE: ${this.esc(db.mineral_de_fmt)}</span>` : ''}
                        ${db.def_score !== null ? `<span class="text-[11px] text-slate-500">Def: <strong>${db.def_score}</strong></span>` : ''}
                    </div>
               </div>`
            : '';

        return `
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="rounded-md bg-slate-900 dark:bg-indigo-600 text-white px-2 py-0.5 font-mono text-[11px] font-extrabold">
                        TH ${member.th}
                    </span>
                    <span class="font-extrabold text-slate-900 dark:text-white text-xs sm:text-sm">
                        ${this.esc(member.name)}
                    </span>
                </div>
                <div class="font-mono text-[11px] text-slate-400 mt-0.5">${this.esc(member.tag)}</div>
                ${dbBlock}
            </div>
        `;
    },

    esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&')
            .replace(/</g, '<')
            .replace(/>/g, '>')
            .replace(/"/g, '"');
    }
};

document.addEventListener('DOMContentLoaded', () => ClanWarLookup.init());
</script>
@endpush
@endsection