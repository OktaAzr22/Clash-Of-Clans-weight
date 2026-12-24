<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Clash Of Clans') - CoC Manager</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

{{-- Terapkan state sidebar sebelum body dirender agar tidak berkedip saat pindah halaman --}}
<script>
    (function () {
        document.documentElement.classList.add('sidebar-no-transition');
        try {
            if (window.innerWidth >= 1024 && localStorage.getItem('coc_manager_sidebar_collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    })();
</script>

@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    <script src="https://cdn.tailwindcss.com"></script>
@endif
<script>
    if (typeof tailwind !== 'undefined') {
        tailwind.config = {
            darkMode: 'class',
        };
    }

    if (localStorage.getItem('coc_theme') === 'dark') {
        document.documentElement.classList.add('dark');
    }
</script>
<style>
    .sidebar-scroll::-webkit-scrollbar { width: 5px; }
    .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
    .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.25); border-radius: 9999px; }
    .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: rgba(148, 163, 184, 0.45); }

    html.sidebar-no-transition #appSidebar,
    html.sidebar-no-transition #appSidebar * {
        transition: none !important;
    }

    @media (min-width: 1024px) {
        html.sidebar-collapsed #appSidebar {
            width: 5rem !important;
        }
        html.sidebar-collapsed #appSidebar .sidebar-brand-wrap {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        html.sidebar-collapsed #appSidebar .sidebar-label,
        html.sidebar-collapsed #appSidebar .sidebar-section-title,
        html.sidebar-collapsed #appSidebar .sidebar-active-bar {
            display: none !important;
        }
        html.sidebar-collapsed #appSidebar .sidebar-submenu {
            max-height: 0 !important;
            opacity: 0 !important;
            margin-top: 0 !important;
        }
        html.sidebar-collapsed #sidebarCollapseArrow {
            transform: rotate(180deg);
        }
        html.sidebar-collapsed #appSidebar .sidebar-nav-link,
        html.sidebar-collapsed #appSidebar .sidebar-parent-btn {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            box-shadow: none !important;
            --tw-ring-shadow: 0 0 #0000 !important;
        }
        html.sidebar-collapsed #appSidebar .sidebar-nav-link.is-active,
        html.sidebar-collapsed #appSidebar .sidebar-parent-btn.is-active {
            background-color: rgba(30, 41, 59, 0.75) !important;
        }
        html.sidebar-collapsed #appSidebar .sidebar-nav-link.is-active svg {
            color: #fbbf24 !important;
        }
    }

    @keyframes cocFadeSlideUp {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .coc-enter {
        opacity: 0;
        animation: cocFadeSlideUp 0.42s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    .coc-delay-1 { animation-delay: 40ms; }
    .coc-delay-2 { animation-delay: 90ms; }
    .coc-delay-3 { animation-delay: 140ms; }
    .coc-delay-4 { animation-delay: 190ms; }
    .coc-delay-5 { animation-delay: 240ms; }

    @media (prefers-reduced-motion: reduce) {
        .coc-enter {
            opacity: 1 !important;
            animation: none !important;
            transform: none !important;
        }
    }
</style>
@stack('styles')