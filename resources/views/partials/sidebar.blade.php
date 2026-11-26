@php
    // Data contoh — 1 clan utama + beberapa sub-clan (nanti tinggal sambungkan ke DB/API)
    $clans = [
        ['name' => 'Rimba Senja',  'count' => 1,  'dot' => 'bg-amber-400'],
        ['name' => 'Badai Utara',  'count' => 0,  'dot' => 'bg-sky-400'],
        ['name' => 'Garuda Sakti', 'count' => 0,  'dot' => 'bg-violet-400'],
        ['name' => 'Naga Timur',   'count' => 0,  'dot' => 'bg-rose-400'],
        ['name' => 'Laut Selatan', 'count' => 0,  'dot' => 'bg-emerald-400'],
    ];
    $activeClan = request('clan', 'Rimba Senja');
@endphp

<aside id="sidebar" class="fixed inset-y-0 left-0 z-50 flex w-80 flex-col border-r border-white/5 bg-panel/95 backdrop-blur-xl">

    <div class="sidebar-brand flex h-16 shrink-0 items-center justify-between border-b border-white/5 px-5">
        <div class="flex items-center gap-3">
            <div class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-amber-400 to-orange-600 text-sm font-extrabold text-ink shadow-lg shadow-orange-500/25">C</div>
            <span class="sidebar-brand-text text-sm font-semibold text-white">Clan<span class="text-amber-400">Stats</span></span>
        </div>
        <button onclick="toggleSidebar()" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-white/5 lg:hidden">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
        <div>
            <p class="sidebar-section-title px-3 pb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-600">Utama</p>
            <ul class="space-y-1">

                {{-- Perang Liga --}}
                <li>
                    <a href="{{ route('perang-liga') }}" data-page
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium {{ request()->routeIs('perang-liga') ? 'active-nav' : '' }}">
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2z"/></svg>
                        <span class="sidebar-label flex-1">Perang Liga</span>
                    </a>
                </li>

                {{-- Rekrutmen --}}
                <li>
                    <a href="{{ route('rekrutmen') }}" data-page
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium {{ request()->routeIs('rekrutmen') ? 'active-nav' : '' }}">
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        <span class="sidebar-label flex-1">Rekrutmen</span>
                    </a>
                </li>

                {{-- Statistik --}}
                <li>
                    <a href="{{ route('statistik') }}" data-page
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium {{ request()->routeIs('statistik') ? 'active-nav' : '' }}">
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span class="sidebar-label flex-1">Statistik</span>
                    </a>
                </li>

                {{-- Anggota + sub-clan --}}
                <li>
                    <button onclick="toggleSubmenu('anggota', this)"
                            aria-expanded="{{ request()->routeIs('anggota.*') ? 'true' : 'false' }}"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium {{ request()->routeIs('anggota.*') ? 'active-nav' : '' }}" data-page>
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <a href="{{ route('anggota.index') }}" class="sidebar-label flex-1 text-left">Anggota</a>
                        <svg class="chev sidebar-label h-3.5 w-3.5 shrink-0 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div id="submenu-anggota" class="submenu-wrap acc-content {{ request()->routeIs('anggota.*') ? 'open' : '' }}">
                        <div>
                            <div class="ml-9 mt-1 space-y-0.5 border-l border-white/10 pb-1 pl-3">
                                @foreach($clans as $c)
                                    @php $isActive = $activeClan === $c['name']; @endphp
                                    <a href="{{ route('anggota.index', ['clan' => $c['name']]) }}"
                                       class="submenu-item flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium {{ $isActive ? 'active-sub' : 'text-slate-400' }}">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $c['dot'] }}"></span>
                                        <span class="flex-1 truncate">{{ $c['name'] }}</span>
                                        <span class="rounded-md bg-white/5 px-1.5 py-0.5 text-[10px] font-bold text-slate-400 ring-1 ring-inset ring-white/10">{{ $c['count'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </li>

            </ul>
        </div>
    </nav>

    <div class="sidebar-upgrade m-3 rounded-2xl bg-gradient-to-br from-amber-400/15 to-orange-600/10 p-4 ring-1 ring-inset ring-amber-400/20">
        <div class="flex items-center gap-2">
            <svg class="h-4 w-4 text-amber-400" fill="currentColor" viewBox="0 0 24 24"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            <p class="text-xs font-semibold text-white">Clan Boost</p>
        </div>
        <p class="mt-1.5 text-[11px] leading-relaxed text-slate-400">Poin clan 2× selama 7 hari.</p>
        <button onclick="showToast('Fitur boost akan segera hadir!', 'info')" class="mt-3 w-full rounded-lg bg-amber-400 px-3 py-1.5 text-[11px] font-bold text-ink hover:bg-amber-300">Aktifkan</button>
    </div>

    <div class="border-t border-white/5 p-3">
        <div class="flex items-center gap-3 rounded-xl p-2">
            <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-slate-600 to-slate-800 text-[11px] font-bold text-white ring-1 ring-white/10">KL</div>
            <div class="sidebar-user-info flex-1">
                <p class="text-xs font-semibold text-white">Klan Leader</p>
                <p class="text-[10px] text-slate-500">#2PQR8YJ0L</p>
            </div>
        </div>
    </div>
</aside>