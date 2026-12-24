<header id="appMainHeader"
        class="sticky top-0 z-30 h-16 bg-white dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/90 dark:border-slate-800/90 px-4 sm:px-6 flex items-center justify-between gap-4 transition-all duration-300 ease-out">
    <div class="flex items-center gap-3 min-w-0">
        <button type="button"
                onclick="SidebarUI.handleToggle()"
                title="Buka / Tutup Sidebar"
                aria-label="Buka atau tutup sidebar"
                class="p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 transition shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16"/>
            </svg>
        </button>

        <x-breadcrumb />
    </div>

    <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
        <button type="button"
                onclick="SyncJsonModal.open()"
                class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold px-3.5 py-2 rounded-xl shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            <span>Sync Data</span>
        </button>

        <x-notification-bell />
    </div>
</header>

<script>
(function () {
    const header = document.getElementById('appMainHeader');
    if (!header) return;

    const topClasses = ['bg-white', 'dark:bg-slate-900/95', 'border-slate-200/90', 'dark:border-slate-800/90'];
    const scrolledClasses = ['bg-white/80', 'dark:bg-slate-900/80', 'border-slate-200/60', 'dark:border-slate-800/60', 'shadow-sm'];

    let isScrolled = null;
    let ticking = false;

    function updateHeaderGlass() {
        const nextState = window.scrollY > 12;
        if (nextState !== isScrolled) {
            isScrolled = nextState;
            if (isScrolled) {
                header.classList.remove(...topClasses);
                header.classList.add(...scrolledClasses);
            } else {
                header.classList.remove(...scrolledClasses);
                header.classList.add(...topClasses);
            }
        }
        ticking = false;
    }

    updateHeaderGlass();

    window.addEventListener('scroll', function () {
        if (!ticking) {
            window.requestAnimationFrame(updateHeaderGlass);
            ticking = true;
        }
    }, { passive: true });
})();
</script>