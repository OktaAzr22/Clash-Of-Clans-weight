<div class="relative ml-auto md:ml-0" id="notifBellWrapper">
    <button type="button"
            id="notifBellBtn"
            aria-label="Riwayat Notifikasi"
            aria-expanded="false"
            class="relative grid h-9 w-9 place-items-center rounded-xl text-slate-400 transition hover:bg-white/5 hover:text-white">
        <!-- Icon Bell -->
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>

        <!-- Indikator notifikasi -->
        <span id="notifBellDot"
              class="hidden absolute right-2 top-2 h-2 w-2 rounded-full bg-amber-400 ring-2 ring-slate-900"></span>
    </button>

    <!-- Dropdown Riwayat Notifikasi -->
    <div id="notifBellDropdown"
         class="hidden absolute right-0 mt-2 w-80 origin-top-right overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 text-slate-200 shadow-2xl z-50">
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Notifikasi Terbaru</span>
            <button type="button"
                    id="notifClearBtn"
                    class="text-[11px] font-medium text-slate-400 transition hover:text-amber-400">
                Bersihkan
            </button>
        </div>

        <div id="notifBellList" class="max-h-72 divide-y divide-slate-800/80 overflow-y-auto">
            <div class="px-4 py-8 text-center text-xs text-slate-500">
                Belum ada aktivitas notifikasi.
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const STORAGE_KEY = 'coc_notif_history';
    const DOT_COLOR = {
        success: 'bg-emerald-400',
        error: 'bg-rose-400',
        warning: 'bg-amber-400',
        info: 'bg-sky-400'
    };

    const wrapper = document.getElementById('notifBellWrapper');
    const btn = document.getElementById('notifBellBtn');
    const dot = document.getElementById('notifBellDot');
    const dropdown = document.getElementById('notifBellDropdown');
    const listEl = document.getElementById('notifBellList');
    const clearBtn = document.getElementById('notifClearBtn');

    if (!wrapper || !btn) return;

    function getHistory() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY)) || [];
        } catch {
            return [];
        }
    }

    function renderBell() {
        const items = getHistory();
        const hasUnread = items.some((item) => item.unread);

        dot.classList.toggle('hidden', !hasUnread);

        if (items.length === 0) {
            listEl.innerHTML = `<div class="px-4 py-8 text-center text-xs text-slate-500">Belum ada aktivitas notifikasi.</div>`;
            return;
        }

        listEl.innerHTML = '';
        items.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'flex items-start gap-3 px-4 py-3 transition hover:bg-white/[0.03]';

            const badgeColor = DOT_COLOR[item.type] || DOT_COLOR.info;
            row.innerHTML = `
                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full ${badgeColor}"></span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <p data-title class="text-xs font-semibold text-white truncate"></p>
                        <span data-time class="shrink-0 font-mono text-[10px] text-slate-500"></span>
                    </div>
                    <p data-msg class="mt-0.5 text-xs text-slate-400 break-words"></p>
                </div>
            `;
            row.querySelector('[data-title]').textContent = item.title;
            row.querySelector('[data-time]').textContent = item.time;
            row.querySelector('[data-msg]').textContent = item.message;
            listEl.appendChild(row);
        });
    }

    function markAllRead() {
        const items = getHistory().map((item) => ({ ...item, unread: false }));
        localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
        dot.classList.add('hidden');
    }

    btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const willOpen = dropdown.classList.contains('hidden');
        dropdown.classList.toggle('hidden', !willOpen);
        btn.setAttribute('aria-expanded', String(willOpen));
        if (willOpen) {
            markAllRead();
        }
    });

    clearBtn.addEventListener('click', () => {
        localStorage.removeItem(STORAGE_KEY);
        renderBell();
    });

    document.addEventListener('click', (e) => {
        if (!wrapper.contains(e.target)) {
            dropdown.classList.add('hidden');
            btn.setAttribute('aria-expanded', 'false');
        }
    });

    window.addEventListener('coc:notification-updated', renderBell);
    document.addEventListener('DOMContentLoaded', renderBell);
})();
</script>