@php
    use Illuminate\Support\Facades\Route;

    $resolveRouteUrl = function (string $routeName, array $params = [], string $fallback = '#'): string {
        return Route::has($routeName) ? route($routeName, $params) : url($fallback);
    };

    $isClanActive = request()->routeIs('clans.*')
        ? true
        : (request()->routeIs('accounts.*') && request()->boolean('group_by_clan'));

    $sidebarSections = [
        [
            'title' => 'Menu Utama',
            'items' => [
                [
                    'key'      => 'dashboard',
                    'label'    => 'Dashboard',
                    'url'      => $resolveRouteUrl('dashboard', [], '/dashboard'),
                    'active'   => request()->routeIs('dashboard'),
                    'icon'     => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                    'children' => [],
                ],
                [
                    'key'      => 'accounts',
                    'label'    => 'Accoun',
                    'url'      => $resolveRouteUrl('accounts.index', [], '/accounts'),
                    'active'   => request()->routeIs('accounts.*') && !request()->boolean('group_by_clan'),
                    'icon'     => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                    'children' => [],
                ],
                [
                    'key'      => 'max-progress',
                    'label'    => 'Progres Max Akun',
                    'url'      => $resolveRouteUrl('max-progress.index', [], '/max-progress'),
                    'active'   => request()->routeIs('max-progress.*'),
                    'icon'     => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
                    'children' => [],
                ],
                [
                    'key'      => 'clans',
                    'label'    => 'Clan',
                    'url'      => '#',
                    'active'   => $isClanActive,
                    'icon'     => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                    'children' => [
                        [
                            'label'  => 'Api Clan',
                            'url'    => Route::has('clans.search')
                                ? route('clans.search')
                                : $resolveRouteUrl('clans.index', [], '/clans'),
                            'active' => request()->routeIs('clans.search*', 'clans.index', 'clans.show'),
                        ],
                        [
                            'label'  => 'Rotate War',
                            'url'    => $resolveRouteUrl('clans.rotation.index', [], '/clans/war-rotation'),
                            'active' => request()->routeIs('clans.rotation.*'),
                        ],
                    ],
                ],
                [
                    'key'      => 'grouping',
                    'label'    => 'Grup TH & Defense',
                    'url'      => $resolveRouteUrl('grouping.index', [], '/grouping'),
                    'active'   => request()->routeIs('grouping.*'),
                    'icon'     => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z',
                    'children' => [],
                ],
            ],
        ],
        [
            'title' => 'Data & Analisis',
            'items' => [
                [
                    'key'      => 'mineral-comparison',
                    'label'    => 'Perbandingan Mineral',
                    'url'      => $resolveRouteUrl('mineral-comparison.index', [], '/mineral-comparison'),
                    'active'   => request()->routeIs('mineral-comparison.*'),
                    'icon'     => 'M12 3v18m9-9H3m15.364-6.364l-12.728 12.728m0-12.728l12.728 12.728',
                    'children' => [],
                ],
                [
                    'key'      => 'mineral-estimation',
                    'label'    => 'Estimasi Perolehan Mineral',
                    'url'      => $resolveRouteUrl('mineral-estimation.index', [], '/mineral-estimation'),
                    'active'   => request()->routeIs('mineral-estimation.*'),
                    'icon'     => 'M12 3v18m9-9H3m15.364-6.364l-12.728 12.728m0-12.728l12.728 12.728',
                    'children' => [],
                ],
                [
                    'key'      => 'upgrade-priorities',
                    'label'    => 'Catatan Prioritas',
                    'url'      => $resolveRouteUrl('upgrade-priorities.index', [], '/upgrade-priorities'),
                    'active'   => request()->routeIs('upgrade-priorities.*'),
                    'icon'     => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                    'children' => [],
                ],
            ],
        ],
        [
            'title' => 'Pengaturan',
            'items' => [
                [
                    'key'      => 'settings',
                    'label'    => 'Pengaturan',
                    'url'      => '#',
                    'active'   => request()->routeIs(
                        'profile.*',
                        'help.*',
                        'bantuan*',
                        'manage.*',
                        'system.*',
                        'manual-buildings.*',
                        'account-tiers.*',
                        'th-standards.*',
                        'classifications.*'
                    ),
                    'icon'     => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                    'children' => [
                        [
                            'label'  => 'Manage Sistem',
                            'url'    => $resolveRouteUrl('system.manage', [], '/system/manage'),
                            'active' => request()->routeIs('system.*'),
                        ],
                        [
                            'label'  => 'Edit Bangunan Manual',
                            'url'    => $resolveRouteUrl('manual-buildings.index', [], '/manual-buildings'),
                            'active' => request()->routeIs('manual-buildings.*'),
                        ],
                        [
                            'label'  => 'Syarat Roster & Tier',
                            'url'    => $resolveRouteUrl('account-tiers.index', [], '/account-tiers'),
                            'active' => request()->routeIs('account-tiers.*'),
                        ],
                        [
                            'key'      => 'settings-konfigurasi',
                            'label'    => 'Konfigurasi',
                            'active'   => request()->routeIs('th-standards.*', 'classifications.*'),
                            'children' => [
                                [
                                    'label'  => 'Standar Max TH',
                                    'url'    => $resolveRouteUrl('th-standards.index', [], '/th-standards'),
                                    'active' => request()->routeIs('th-standards.*'),
                                ],
                                [
                                    'label'  => 'Klasifikasi Bangunan',
                                    'url'    => $resolveRouteUrl('classifications.index', [], '/classifications'),
                                    'active' => request()->routeIs('classifications.*'),
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $urlHome     = $resolveRouteUrl('dashboard', [], '/dashboard');
    $hasApiToken = !empty(config('services.clash_of_clans.token'));
@endphp

<!-- Backdrop Mobile Sidebar -->
<div id="mobileSidebarBackdrop"
     onclick="SidebarUI.closeMobile()"
     class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-[2px] hidden opacity-0 transition-opacity duration-300 lg:hidden"></div>

<!-- Sidebar Navigasi -->
<aside id="appSidebar"
       class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-300 border-r border-slate-800/90 flex flex-col transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:inset-auto lg:h-screen transition-all duration-300 ease-in-out select-none shrink-0">

    <!-- Brand Logo -->
    <div class="sidebar-brand-wrap h-16 px-4 flex items-center justify-between border-b border-slate-800/90 shrink-0">
        <a href="{{ $urlHome }}" class="flex items-center gap-3 min-w-0 group">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-400 via-amber-500 to-orange-600 text-slate-950 font-black text-base flex items-center justify-center shadow-lg shadow-amber-500/20 group-hover:scale-105 transition-transform shrink-0">
                SC
            </div>
            <div class="sidebar-label overflow-hidden">
                <div class="text-sm font-bold text-white tracking-tight truncate">Supercell Manager</div>
                <div class="text-[11px] text-slate-400 truncate">CoC Data & Base Sync</div>
            </div>
        </a>

        <button type="button"
                onclick="SidebarUI.closeMobile()"
                aria-label="Tutup menu"
                class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Navigasi Menu & Submenu -->
    <nav id="sidebarNav" class="flex-1 px-3 py-4 space-y-4 overflow-y-auto sidebar-scroll">
        @foreach ($sidebarSections as $section)
            <div class="space-y-1">
                <div class="sidebar-section-title px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    {{ $section['title'] }}
                </div>

                @foreach ($section['items'] as $menu)
                    @php
                        $hasChildren = !empty($menu['children']);
                        $isModalTrigger = !empty($menu['onclick']);
                    @endphp

                    @if (!$hasChildren)
                        @if ($isModalTrigger)
                            <button type="button"
                                    onclick="{{ $menu['onclick'] }}"
                                    class="sidebar-nav-link w-full text-left group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-300 hover:bg-slate-800/80 hover:text-white">
                                <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-110 text-slate-400 group-hover:text-indigo-400"
                                     fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['icon'] }}"/>
                                </svg>
                                <span class="sidebar-label truncate">{{ $menu['label'] }}</span>

                                <span class="sidebar-tooltip pointer-events-none fixed left-[84px] px-2.5 py-1.5 rounded-lg bg-slate-950 text-white text-xs font-semibold shadow-xl border border-slate-700 opacity-0 transition-opacity duration-150 whitespace-nowrap z-50">
                                    {{ $menu['label'] }}
                                </span>
                            </button>
                        @else
                            <a href="{{ $menu['url'] }}"
                               class="sidebar-nav-link group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 {{ $menu['active'] ? 'is-active bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                                @if ($menu['active'])
                                    <span class="sidebar-active-bar absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-amber-400"></span>
                                @endif

                                <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-110 {{ $menu['active'] ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}"
                                     fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['icon'] }}"/>
                                </svg>
                                <span class="sidebar-label truncate">{{ $menu['label'] }}</span>

                                <span class="sidebar-tooltip pointer-events-none fixed left-[84px] px-2.5 py-1.5 rounded-lg bg-slate-950 text-white text-xs font-semibold shadow-xl border border-slate-700 opacity-0 transition-opacity duration-150 whitespace-nowrap z-50">
                                    {{ $menu['label'] }}
                                </span>
                            </a>
                        @endif
                    @else
                        <div class="sidebar-parent-group relative" data-submenu-key="{{ $menu['key'] }}">
                            <button type="button"
                                    onclick="SidebarUI.toggleSubmenu('{{ $menu['key'] }}')"
                                    aria-expanded="{{ $menu['active'] ? 'true' : 'false' }}"
                                    class="sidebar-parent-btn w-full group relative flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 {{ $menu['active'] ? 'is-active bg-slate-800 text-white ring-1 ring-indigo-500/40' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                                @if ($menu['active'])
                                    <span class="sidebar-active-bar absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-indigo-400"></span>
                                @endif

                                <div class="flex items-center gap-3 min-w-0">
                                    <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-110 {{ $menu['active'] ? 'text-amber-400' : 'text-slate-400 group-hover:text-amber-400' }}"
                                         fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['icon'] }}"/>
                                    </svg>
                                    <span class="sidebar-label truncate">{{ $menu['label'] }}</span>
                                </div>

                                <svg data-chevron="{{ $menu['key'] }}"
                                     class="sidebar-label w-4 h-4 text-slate-400 transition-transform duration-200 shrink-0 {{ $menu['active'] ? 'rotate-180 text-white' : '' }}"
                                     fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div data-submenu-panel="{{ $menu['key'] }}"
                                 class="sidebar-submenu overflow-hidden transition-all duration-300 ease-in-out {{ $menu['active'] ? 'max-h-96 opacity-100 mt-1' : 'max-h-0 opacity-0' }}">
                                <div class="ml-4 pl-3 border-l border-slate-700/80 space-y-1 py-1">
                                    @foreach ($menu['children'] as $child)
                                        @php $hasGrandChildren = !empty($child['children']); @endphp

                                        @if (!$hasGrandChildren)
                                            <a href="{{ $child['url'] }}"
                                               class="group/sub flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-all duration-150 {{ $child['active'] ? 'bg-indigo-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:bg-slate-800/70 hover:text-white' }}">
                                                <span class="w-1.5 h-1.5 rounded-full transition-transform group-hover/sub:scale-125 {{ $child['active'] ? 'bg-amber-300' : 'bg-slate-500 group-hover/sub:bg-indigo-400' }}"></span>
                                                <span class="truncate">{{ $child['label'] }}</span>
                                            </a>
                                        @else
                                            <div data-nested-group="{{ $child['key'] }}">
                                                <button type="button"
                                                        onclick="SidebarNestedUI.toggle('{{ $child['key'] }}', event)"
                                                        aria-expanded="{{ $child['active'] ? 'true' : 'false' }}"
                                                        class="group/sub w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-xs font-medium transition-all duration-150 {{ $child['active'] ? 'bg-slate-800/90 text-white font-semibold' : 'text-slate-400 hover:bg-slate-800/70 hover:text-white' }}">
                                                    <span class="flex items-center gap-2.5 min-w-0">
                                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 transition-transform group-hover/sub:scale-125 {{ $child['active'] ? 'bg-amber-300' : 'bg-slate-500 group-hover/sub:bg-indigo-400' }}"></span>
                                                        <span class="truncate">{{ $child['label'] }}</span>
                                                    </span>
                                                    <svg data-nested-chevron="{{ $child['key'] }}"
                                                         class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 shrink-0 {{ $child['active'] ? 'rotate-180 text-white' : '' }}"
                                                         fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                                    </svg>
                                                </button>

                                                <div data-nested-panel="{{ $child['key'] }}"
                                                     class="overflow-hidden transition-all duration-300 ease-in-out {{ $child['active'] ? 'max-h-48 opacity-100 mt-1' : 'max-h-0 opacity-0' }}">
                                                    <div class="ml-3 pl-2.5 border-l border-slate-700/70 space-y-1 py-0.5">
                                                        @foreach ($child['children'] as $grandChild)
                                                            <a href="{{ $grandChild['url'] }}"
                                                               class="group/gsub flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11px] font-medium transition-all duration-150 {{ $grandChild['active'] ? 'bg-indigo-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:bg-slate-800/70 hover:text-white' }}">
                                                                <span class="w-1 h-1 rounded-full transition-transform group-hover/gsub:scale-125 {{ $grandChild['active'] ? 'bg-amber-300' : 'bg-slate-500 group-hover/gsub:bg-indigo-400' }}"></span>
                                                                <span class="truncate">{{ $grandChild['label'] }}</span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <div class="sidebar-flyout hidden fixed left-[76px] w-56 bg-slate-900 border border-slate-700/90 rounded-xl shadow-2xl p-2 z-50">
                                <div class="px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 mb-1">
                                    Menu {{ $menu['label'] }}
                                </div>
                                @foreach ($menu['children'] as $child)
                                    @if (empty($child['children']))
                                        <a href="{{ $child['url'] }}"
                                           class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium mt-0.5 first:mt-0 {{ $child['active'] ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                            <span>{{ $child['label'] }}</span>
                                        </a>
                                    @else
                                        <div class="mt-1.5 pt-1.5 border-t border-slate-800">
                                            <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                {{ $child['label'] }}
                                            </div>
                                            @foreach ($child['children'] as $grandChild)
                                                <a href="{{ $grandChild['url'] }}"
                                                   class="flex items-center gap-2 pl-4 pr-2.5 py-1.5 rounded-lg text-xs font-medium mt-0.5 {{ $grandChild['active'] ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                                    <span>{{ $grandChild['label'] }}</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endforeach
    </nav>

    <!-- Footer Sidebar -->
    <div class="p-3 border-t border-slate-800/90 space-y-2 shrink-0">
        <div class="sidebar-label px-2.5 py-2 rounded-xl bg-slate-800/60 border border-slate-700/60 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full shrink-0 {{ $hasApiToken ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' }}"></span>
            <span class="text-[11px] font-medium text-slate-300 truncate">
                {{ $hasApiToken ? 'CoC API Terhubung' : 'Token API Belum Diisi' }}
            </span>
        </div>

        <button type="button"
                onclick="SidebarUI.toggleDesktop()"
                class="hidden lg:flex w-full items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-slate-800 transition">
            <svg id="sidebarCollapseArrow" class="w-4 h-4 transition-transform duration-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
            </svg>
            <span class="sidebar-label">Perkecil Sidebar</span>
        </button>
    </div>
</aside>

<script>
(function () {
    const STORAGE_KEY = 'coc_sidebar_scroll_top';
    const nav = document.getElementById('sidebarNav');
    if (!nav) return;

    // 1. Pulihkan posisi scroll seketika sebelum frame dirender agar tidak lompat ke atas
    const savedScroll = sessionStorage.getItem(STORAGE_KEY);
    if (savedScroll !== null) {
        nav.scrollTop = parseInt(savedScroll, 10) || 0;
    }

    // Simpan posisi scroll setiap kali sidebar digeser
    nav.addEventListener('scroll', function () {
        sessionStorage.setItem(STORAGE_KEY, String(nav.scrollTop));
    }, { passive: true });

    // Simpan posisi scroll sebelum berpindah halaman lewat link menu
    nav.querySelectorAll('a[href]').forEach(function (link) {
        link.addEventListener('click', function () {
            sessionStorage.setItem(STORAGE_KEY, String(nav.scrollTop));
        });
    });

    // Pastikan menu aktif tetap terlihat setelah halaman selesai dimuat
    window.addEventListener('DOMContentLoaded', function () {
        if (savedScroll !== null) {
            nav.scrollTop = parseInt(savedScroll, 10) || 0;
        }
        const activeLink = nav.querySelector('a.bg-indigo-600');
        if (activeLink) {
            activeLink.scrollIntoView({ block: 'nearest' });
            sessionStorage.setItem(STORAGE_KEY, String(nav.scrollTop));
        }
    });

    // 2. Toggle submenu bersarang (Konfigurasi) tanpa menutup induk Pengaturan
    window.SidebarNestedUI = {
        toggle: function (key, event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }

            const panel = nav.querySelector('[data-nested-panel="' + key + '"]');
            const chevron = nav.querySelector('[data-nested-chevron="' + key + '"]');
            const btn = event ? event.currentTarget : null;
            if (!panel) return;

            const isOpen = panel.classList.contains('max-h-48');

            if (isOpen) {
                panel.classList.remove('max-h-48', 'opacity-100', 'mt-1');
                panel.classList.add('max-h-0', 'opacity-0');
                if (chevron) chevron.classList.remove('rotate-180', 'text-white');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            } else {
                panel.classList.remove('max-h-0', 'opacity-0');
                panel.classList.add('max-h-48', 'opacity-100', 'mt-1');
                if (chevron) chevron.classList.add('rotate-180', 'text-white');
                if (btn) btn.setAttribute('aria-expanded', 'true');

                // Geser sedikit ke bawah hanya jika isi Konfigurasi terpotong di bawah layar
                setTimeout(function () {
                    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    sessionStorage.setItem(STORAGE_KEY, String(nav.scrollTop));
                }, 220);
            }
        }
    };
})();
</script>