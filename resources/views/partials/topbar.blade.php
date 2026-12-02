<header class="sticky top-0 z-30 border-b border-white/5 bg-ink/80 backdrop-blur-xl">
    <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
        <button onclick="toggleSidebar()" class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-slate-400 hover:bg-white/5 hover:text-white">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <nav class="hidden items-center gap-2 text-sm sm:flex">
            <span class="text-slate-500">Clan</span>
            <svg class="h-3 w-3 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <span class="font-medium text-white">@yield('breadcrumb', 'Dashboard')</span>
        </nav>

        <div class="relative ml-auto hidden md:block">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" placeholder="Cari..." class="w-56 rounded-xl border border-white/10 bg-white/[0.04] py-2 pl-9 pr-3 text-sm text-white placeholder:text-slate-500 outline-none focus:border-amber-400/40 focus:ring-2 focus:ring-amber-400/20 lg:w-64">
        </div>

        <div class="relative ml-auto md:ml-0">
            <button class="relative grid h-9 w-9 place-items-center rounded-xl text-slate-400 hover:bg-white/5 hover:text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-amber-400 ring-2 ring-ink"></span>
            </button>
        </div>

        <div class="grid h-9 w-9 place-items-center rounded-full bg-gradient-to-br from-slate-700 to-slate-900 text-xs font-bold text-white ring-1 ring-white/10">KL</div>
    </div>
</header>