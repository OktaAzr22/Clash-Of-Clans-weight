<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100 dark:bg-slate-950">
<head>
    @include('layouts.partials.head')
</head>
<body class="h-full bg-slate-100 dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased selection:bg-indigo-600 selection:text-white font-['Inter'] transition-colors duration-200">
    <x-loading-indicator />

    <div class="min-h-screen flex bg-slate-100 dark:bg-slate-950 transition-colors duration-200">
        @include('layouts.partials.sidebar')

        <div class="flex-1 flex flex-col min-w-0">
            @include('layouts.partials.header')

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                @yield('content')
            </main>
        </div>
    </div>

    <x-toast-system />

    @include('sync.partials.modal')
    @stack('modals')

    @include('layouts.partials.scripts')
    @stack('scripts')
</body>
</html>