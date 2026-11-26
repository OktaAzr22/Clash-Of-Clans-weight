@props([
    'items' => null,
    'homeLabel' => 'Beranda',
    'homeRoute' => 'dashboard',
])

@php
    $homeUrl = \Illuminate\Support\Facades\Route::has($homeRoute)
        ? route($homeRoute)
        : url('/dashboard');

    // Jika prop :items tidak dikirim manual, bangun breadcrumb otomatis dari route aktif
    if (!is_array($items)) {
        $route = request()->route();
        $routeName = $route?->getName() ?? '';
        $params = $route?->parameters() ?? [];

        // Helper untuk mengambil label dari parameter route (Model atau string/angka)
        $resolveParamLabel = function (string $key, string $fallback = 'Detail') use ($params): string {
            if (!isset($params[$key])) {
                return $fallback;
            }
            $val = $params[$key];
            if (is_object($val)) {
                if (!empty($val->name) && !empty($val->tag)) {
                    return "{$val->name} ({$val->tag})";
                }
                return (string) ($val->name ?? $val->title ?? $val->tag ?? $val->id ?? $fallback);
            }
            return (string) $val;
        };

        $urlAccounts = \Illuminate\Support\Facades\Route::has('accounts.index') ? route('accounts.index') : url('/accounts');
        $urlClans    = \Illuminate\Support\Facades\Route::has('clans.index') ? route('clans.index') : url('/clans');

        // Pemetaan struktur breadcrumb berdasarkan nama route Laravel
        $routeMap = [
            // Kosongkan saat di halaman Dashboard agar hanya tampil "Beranda"
            'dashboard' => [],

            'accounts.index' => request()->boolean('group_by_clan')
                ? [
                    ['label' => 'Clan', 'url' => $urlClans],
                    ['label' => 'Direktori Clan Terdaftar', 'url' => null],
                ]
                : [
                    ['label' => 'Daftar Akun', 'url' => null],
                ],

            'accounts.create' => [
                ['label' => 'Daftar Akun', 'url' => $urlAccounts],
                ['label' => 'Tambah Akun', 'url' => null],
            ],

            'accounts.show' => [
                ['label' => 'Daftar Akun', 'url' => $urlAccounts],
                ['label' => $resolveParamLabel('account', 'Detail Akun'), 'url' => null],
            ],

            'accounts.edit' => [
                ['label' => 'Daftar Akun', 'url' => $urlAccounts],
                ['label' => $resolveParamLabel('account', 'Edit Akun'), 'url' => null],
            ],

            'accounts.defense-gap' => [
                ['label' => 'Daftar Akun', 'url' => $urlAccounts],
                ['label' => 'Matriks Pertahanan (Gap)', 'url' => null],
            ],

            'clans.rotation.index' => [
                ['label' => 'Clan', 'url' => $urlClans],
                ['label' => 'Rotasi War', 'url' => null],
            ],

            'clans.search' => [
                ['label' => 'Clan', 'url' => $urlClans],
                ['label' => 'Cari & Impor Clan (API)', 'url' => null],
            ],

            'clans.index' => [
                ['label' => 'Clan', 'url' => $urlClans],
                ['label' => 'Direktori Clan Terdaftar', 'url' => null],
            ],

            'clans.show' => [
                ['label' => 'Clan', 'url' => $urlClans],
                ['label' => $resolveParamLabel('clan', 'Detail Clan'), 'url' => null],
            ],

            'grouping.index' => [
                ['label' => 'Grup TH & Defense', 'url' => null],
            ],

            'sync.index' => [
                ['label' => 'Sync & Upload JSON', 'url' => null],
            ],

            'classifications.index' => [
                ['label' => 'Klasifikasi Bangunan', 'url' => null],
            ],
        ];

        if (isset($routeMap[$routeName])) {
            $items = $routeMap[$routeName];
        } elseif ($routeName !== '') {
            $segments = explode('.', $routeName);
            $items = [];
            foreach ($segments as $segment) {
                $label = ucwords(str_replace(['-', '_'], ' ', $segment));
                $items[] = [
                    'label' => $label,
                    'url' => null,
                ];
            }
        } else {
            $items = [];
        }
    }

    $isHomeActive = empty($items);
@endphp

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'flex items-center text-xs sm:text-sm min-w-0']) }}>
    <ol class="flex items-center gap-1.5 sm:gap-2 truncate">
        <!-- Root / Beranda -->
        <li>
            @if ($isHomeActive)
                <span class="flex items-center gap-1.5 font-bold text-slate-800">
                    <svg class="w-4 h-4 shrink-0 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span>{{ $homeLabel }}</span>
                </span>
            @else
                <a href="{{ $homeUrl }}"
                   class="flex items-center gap-1.5 text-slate-400 hover:text-indigo-600 transition font-medium">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span class="hidden md:inline">{{ $homeLabel }}</span>
                </a>
            @endif
        </li>

        <!-- Item Trail dari Route -->
        @foreach ($items as $item)
            <li class="text-slate-300 select-none">/</li>
            <li class="truncate">
                @if (!empty($item['url']) && !$loop->last)
                    <a href="{{ $item['url'] }}" class="text-slate-500 hover:text-indigo-600 font-medium transition">
                        {{ $item['label'] }}
                    </a>
                @else
                    <span class="font-bold text-slate-800">
                        {{ $item['label'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>