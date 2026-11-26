<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Supercell Account Manager')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
            extend: {
                fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui'] },
                colors: { ink: '#0A0E15', panel: '#0F151F' },
            },
            },
        };
    </script>

    <style>
        html { scroll-behavior: smooth; }
        body { -webkit-font-smoothing: antialiased; }
        ::selection { background: #f59e0b; color: #0A0E15; }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 999px; }
        ::-webkit-scrollbar-thumb:hover { background: #334155; }

        @keyframes fadeIn  { from { opacity: 0; } to { opacity: 1; } }
        @keyframes scaleIn { from { opacity: 0; transform: scale(.96) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        @keyframes toastIn { from { opacity: 0; transform: translateX(110%); } to { opacity: 1; transform: translateX(0); } }
        @keyframes toastOut{ from { opacity: 1; transform: translateX(0); } to { opacity: 0; transform: translateX(110%); } }
        @keyframes pageIn  { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

        .animate-fade-in  { animation: fadeIn .2s ease-out; }
        .animate-scale-in { animation: scaleIn .25s cubic-bezier(.16,1,.3,1); }
        .toast-in  { animation: toastIn .35s cubic-bezier(.16,1,.3,1); }
        .toast-out { animation: toastOut .3s ease-in forwards; }
        .page-enter { animation: pageIn .35s cubic-bezier(.16,1,.3,1); }

        /* Sidebar nav active */
        [data-page] { color: #94a3b8; transition: all .15s ease; }
        [data-page]:hover { background: rgba(255,255,255,.05); color: #fff; }
        [data-page].active-nav {
            background: rgba(255,255,255,.06);
            color: #fff;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.1);
        }

        /* Accordion */
        .acc-content { display: grid; grid-template-rows: 0fr; transition: grid-template-rows .3s ease; }
        .acc-content.open { grid-template-rows: 1fr; }
        .acc-content > div { overflow: hidden; }

        /* Sidebar collapse */
        #sidebar { transition: width .3s ease, transform .3s ease; }
        @media (min-width: 1024px) {
            #sidebar { transform: translateX(0); }
            #mainWrapper { padding-left: 18rem; transition: padding-left .3s ease; }
            body.sidebar-collapsed #sidebar { width: 5rem; }
            body.sidebar-collapsed #mainWrapper { padding-left: 5rem; }
            body.sidebar-collapsed .sidebar-label,
            body.sidebar-collapsed .sidebar-section-title,
            body.sidebar-collapsed .sidebar-brand-text,
            body.sidebar-collapsed .sidebar-user-info,
            body.sidebar-collapsed .sidebar-upgrade,
            body.sidebar-collapsed .sidebar-badge { display: none; }
            body.sidebar-collapsed [data-page] { justify-content: center; padding-left: .65rem; padding-right: .65rem; }
            body.sidebar-collapsed .sidebar-brand { justify-content: center; padding-left: 0; padding-right: 0; }
        }
        @media (max-width: 1023px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
            #mainWrapper { padding-left: 0; }
        }

        /* Chevron rotate */
        .chev { transition: transform .3s ease; }

        /* Sembunyikan submenu saat sidebar collapsed */
        @media (min-width: 1024px) {
        body.sidebar-collapsed .submenu-wrap { display: none; }
        }

        /* Sub-item hover + active */
        .submenu-item { transition: all .15s ease; }
        .submenu-item:hover { background: rgba(255,255,255,.05); color: #fff; }
        .submenu-item.active-sub { background: rgba(255,255,255,.06); color: #fff; }
    </style>
</head>
<body class="min-h-screen bg-ink font-sans text-slate-300 antialiased">
    @include('partials.sidebar')

    <!-- Navbar -->
    <nav class="bg-slate-900 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 flex-wrap gap-2">
                <div class="flex items-center gap-3">
                    <span class="bg-amber-500 text-slate-950 font-extrabold px-2.5 py-1 rounded-lg text-sm">COC</span>
                    <a href="{{ route('accounts.index') }}" class="font-bold text-base tracking-tight">Supercell Account Manager</a>
                </div>
                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                    <a href="{{ route('clans.search') }}"
                       class="px-3 py-2 rounded-lg text-xs sm:text-sm font-semibold {{ request()->routeIs('clans.*') ? 'bg-amber-500 text-slate-950' : 'text-amber-300 hover:bg-slate-800' }}">
                        Cari Clan (API)
                    </a>
                    <a href="{{ route('accounts.index') }}"
                       class="px-3 py-2 rounded-lg text-xs sm:text-sm font-medium {{ request()->routeIs('accounts.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        Daftar Akun
                    </a>
                    <a href="{{ route('grouping.index') }}"
                       class="px-3 py-2 rounded-lg text-xs sm:text-sm font-medium {{ request()->routeIs('grouping.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        Pengelompokan
                    </a>
                    <a href="{{ route('classifications.index') }}"
                       class="px-3 py-2 rounded-lg text-xs sm:text-sm font-medium {{ request()->routeIs('classifications.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        Klasifikasi Bangunan
                    </a>
                    <a href="{{ route('sync.index') }}"
                       class="px-3 py-2 rounded-lg text-xs sm:text-sm font-medium {{ request()->routeIs('sync.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        Upload &amp; Sync JSON
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-7 flex-1">
        @if (session('success'))
            <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <div id="mainWrapper">
        @yield('content')
    </div>

    @stack('modals')

    <script>
        const MODAL_ANIMATION_DURATION = 200; // Harus selaras dengan class duration-200 (200ms)

        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal) return;

            // Batalkan timer penutupan jika modal dibuka kembali saat sedang animasi tutup
            if (modal._closeTimer) {
                clearTimeout(modal._closeTimer);
                modal._closeTimer = null;
            }
            delete modal.dataset.closing;

            const panel = modal.querySelector('[data-modal-panel="true"]');

            // Tampilkan flex terlebih dahulu dalam kondisi awal (opacity-0, scale-95, translate-y-3)
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');

            // Jalankan transisi pada frame berikutnya agar animasi CSS terbaca browser
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    modal.classList.remove('opacity-0');
                    modal.classList.add('opacity-100');

                    if (panel) {
                        panel.classList.remove('opacity-0', 'scale-95', 'translate-y-3');
                        panel.classList.add('opacity-100', 'scale-100', 'translate-y-0');
                    }
                });
            });

            const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
            if (firstInput) {
                setTimeout(() => firstInput.focus(), 80);
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal || modal.classList.contains('hidden') || modal.dataset.closing === 'true') return;

            modal.dataset.closing = 'true';
            const panel = modal.querySelector('[data-modal-panel="true"]');

            // Jalankan animasi keluar (fade-out & scale-down)
            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0');

            if (panel) {
                panel.classList.remove('opacity-100', 'scale-100', 'translate-y-0');
                panel.classList.add('opacity-0', 'scale-95', 'translate-y-3');
            }

            // Sembunyikan display setelah durasi animasi selesai
            modal._closeTimer = setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                delete modal.dataset.closing;
                modal._closeTimer = null;

                const anyOpen = document.querySelector('[data-modal="true"].flex');
                if (!anyOpen) {
                    document.body.classList.remove('overflow-hidden');
                }
            }, MODAL_ANIMATION_DURATION);
        }

        function handleModalBackdropClick(event, modalId) {
            const modal = document.getElementById(modalId);
            if (!modal) return;
            if (event.target === modal && modal.dataset.closeBackdrop === 'true') {
                closeModal(modalId);
            }
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                const openModals = document.querySelectorAll('[data-modal="true"].flex:not([data-closing="true"])');
                if (openModals.length > 0) {
                    const topModal = openModals[openModals.length - 1];
                    closeModal(topModal.id);
                }
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            if (document.querySelector('[data-modal="true"].flex')) {
                document.body.classList.add('overflow-hidden');
            }
        });
    </script>


    <script>
        function navigate(page) {
        document.querySelectorAll('.page-section').forEach(s => s.classList.add('hidden'));
        const target = document.getElementById('page-' + page);
        if (!target) return;

        target.classList.remove('hidden');
        target.classList.add('page-enter');
        setTimeout(() => target.classList.remove('page-enter'), 400);

        document.querySelectorAll('[data-page]').forEach(a => {
            a.classList.toggle('active-nav', a.dataset.page === page);
        });

        document.getElementById('breadcrumb-page').textContent = pageLabels[page] || 'Dashboard';

        if (window.innerWidth < 1024) {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (sidebar.classList.contains('open')) {
            sidebar.classList.remove('open');
            backdrop.classList.add('hidden');
            }
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        /* ================================================================
        SIDEBAR
        ================================================================ */
        function toggleSidebar() {
        if (window.innerWidth >= 1024) {
            document.body.classList.toggle('sidebar-collapsed');
        } else {
            const sidebar  = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const isOpen   = sidebar.classList.contains('open');

            if (isOpen) {
            sidebar.classList.remove('open');
            backdrop.classList.add('hidden');
            } else {
            sidebar.classList.add('open');
            backdrop.classList.remove('hidden');
            }
        }
        }
    </script>

    @stack('scripts')   

</body>
</html>