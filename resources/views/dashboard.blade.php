@extends('layouts.app')

@section('title', 'Dashboard Manajemen Clash of Clans')

@section('content')
{{-- HEADER & AKSI CEPAT --}}
<div class="mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-2.5 flex-wrap mb-1">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-indigo-600">
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-600"></span>
                Dashboard Operasional
            </span>

            @if ($lastWarSyncAt)
                <span class="inline-flex items-center gap-1 rounded-full bg-slate-200/70 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Sync API: {{ $lastWarSyncAt->diffForHumans() }}
                </span>
            @endif
        </div>

        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
            Ringkasan War & Akun
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Pantau jadwal rotasi war aktif, win streak clan utama, serta kesiapan level pertahanan seluruh akun.
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <button type="button"
                data-open-sync-modal
                class="inline-flex items-center gap-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold px-4 py-2.5 shadow-xs transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
            </svg>
            <span>Upload JSON</span>
        </button>

        <form method="POST" action="{{ route('clans.rotation.sync') }}">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-extrabold px-4 py-2.5 shadow-xs transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Sync War API</span>
            </button>
        </form>

        <a href="{{ route('accounts.defense-gap') }}"
           class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold px-4 py-2.5 transition">
            <span>Matriks Pertahanan</span>
        </a>
    </div>
</div>

{{-- 4 KARTU STATISTIK UTAMA --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    {{-- Kartu 1: Total Akun --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Akun Terdaftar</span>
            <span class="rounded-lg bg-indigo-50 text-indigo-700 text-[11px] font-bold px-2 py-0.5">
                {{ $accountsWithJson }} JSON
            </span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
            <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $totalAccounts }}</span>
            <span class="text-xs text-slate-500">akun lokal</span>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500">{{ $thBreakdown->count() }} variasi Town Hall</span>
            <a href="{{ route('accounts.index') }}" class="font-bold text-indigo-600 hover:underline">Kelola →</a>
        </div>
    </div>

    {{-- Kartu 2: Win Streak Tertinggi --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Win Streak Tertinggi</span>
            <span class="rounded-lg bg-amber-100 text-amber-800 text-[11px] font-bold px-2 py-0.5">
                {{ $mainClans->count() }} Utama
            </span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
            <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $highestStreak }}</span>
            <span class="text-xs text-slate-500">kemenangan beruntun</span>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500">{{ $fodderCount }} Clan Tumbal aktif</span>
            <a href="{{ route('clans.index') }}" class="font-bold text-indigo-600 hover:underline">Lihat Clan →</a>
        </div>
    </div>

    {{-- Kartu 3: Progres Siklus War --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">
                {{ $activeCycleNumber > 0 ? 'Siklus Aktif #' . $activeCycleNumber : 'Rotasi War' }}
            </span>
            <span class="rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-bold px-2 py-0.5">
                {{ $cycleProgressPct }}%
            </span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
            <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $cycleDoneSlots }}</span>
            <span class="text-xs text-slate-500">/ {{ $cycleTotalSlots }} putaran selesai</span>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
            <div class="w-28 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $cycleProgressPct }}%"></div>
            </div>
            <a href="{{ route('clans.rotation.index') }}" class="font-bold text-indigo-600 hover:underline">Papan Rotasi →</a>
        </div>
    </div>

    {{-- Kartu 4: Kesiapan Pertahanan TH Aktif --}}
    @php
        $gapActiveTh = $gapMatrix['active_th'];
        $gapSummary = $gapMatrix['accounts_summary'];
        $readyCount = $gapSummary->where('total_missing_levels', 0)->count();
    @endphp
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">
                Pertahanan {{ $gapActiveTh ? 'TH ' . $gapActiveTh : '' }}
            </span>
            <span class="rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold px-2 py-0.5">
                {{ $gapSummary->count() }} Akun
            </span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
            <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $readyCount }}</span>
            <span class="text-xs text-slate-500">/ {{ $gapSummary->count() }} level tertinggi</span>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500">{{ max(0, $gapSummary->count() - $readyCount) }} akun perlu upgrade</span>
            <a href="{{ route('accounts.defense-gap') }}" class="font-bold text-indigo-600 hover:underline">Detail Gap →</a>
        </div>
    </div>
</div>

{{-- TARGET PUTARAN BERIKUTNYA (CLAN UTAMA) --}}
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
        <div>
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                Target War Berikutnya {{ $activeCycleNumber > 0 ? '(Siklus #' . $activeCycleNumber . ')' : '' }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Jadwal lawan berikutnya untuk masing-masing Clan Utama berdasarkan rotasi terkunci.
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if (!empty($copyAllScheduleText))
                <button type="button"
                        data-copy-text="{{ $copyAllScheduleText }}"
                        onclick="copyDashboardText(this)"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-lg transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <span>Salin Semua Jadwal</span>
                </button>
            @endif

            <a href="{{ route('clans.rotation.index') }}"
               class="text-xs font-bold text-indigo-600 hover:text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                Lihat Semua Putaran →
            </a>
        </div>
    </div>

    @if ($mainClanTargets->isEmpty())
        <div class="p-8 text-center">
            <p class="text-sm font-bold text-slate-800">Belum Ada Clan Utama Dikonfigurasi</p>
            <p class="text-xs text-slate-500 mt-1 mb-4">Atur peran Clan Utama dan Clan Tumbal pada menu Rotasi War.</p>
            <a href="{{ route('clans.rotation.index') }}"
               class="inline-flex items-center rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800 transition">
                Atur Rotasi War
            </a>
        </div>
    @else
        <div class="p-5 grid grid-cols-1 lg:grid-cols-3 gap-4">
            @foreach ($mainClanTargets as $item)
                @php
                    $mClan = $item['clan'];
                    $next = $item['next_slot'];
                @endphp
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-4 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('clans.show', $mClan) }}"
                                   class="font-extrabold text-sm sm:text-base text-slate-900 hover:text-indigo-600 truncate block">
                                    {{ $mClan->name }}
                                </a>
                                <div class="font-mono text-[11px] text-slate-500">
                                    {{ $mClan->tag }} • {{ $item['team_size'] }}v{{ $item['team_size'] }}
                                </div>
                            </div>

                            <span class="shrink-0 rounded-lg bg-amber-100 text-amber-900 text-xs font-extrabold px-2.5 py-1">
                                Streak {{ $mClan->war_win_streak }}
                            </span>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-200/70">
                            @if ($next)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                        Putaran #{{ $next->round_number }} • {{ $next->war_date ? \Illuminate\Support\Carbon::parse($next->war_date)->format('d M Y') : '-' }}
                                    </span>

                                    @if ($item['copy_text'])
                                        <button type="button"
                                                data-copy-text="{{ $item['copy_text'] }}"
                                                onclick="copyDashboardText(this)"
                                                title="Salin jadwal putaran ini"
                                                class="text-[11px] font-bold text-slate-500 hover:text-indigo-600 transition">
                                            Salin
                                        </button>
                                    @endif
                                </div>

                                <div class="mt-1 font-extrabold text-sm text-indigo-700">
                                    vs {{ $item['fodder_label'] }}
                                </div>
                            @elseif ($item['total_count'] > 0)
                                <div class="text-xs font-bold text-emerald-700">
                                    ✓ Semua {{ $item['total_count'] }} putaran siklus ini selesai
                                </div>
                            @else
                                <div class="text-xs text-slate-500">
                                    Jadwal putaran belum digenerate.
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Progres: <strong class="text-slate-800">{{ $item['done_count'] }}/{{ $item['total_count'] }}</strong></span>
                        <a href="{{ route('clans.show', $mClan) }}" class="font-bold text-slate-700 hover:text-indigo-600">
                            Riwayat Clan →
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- GRID BAWAH: RINGKASAN GAP PERTAHANAN & AKTIVITAS SYNC JSON --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kiri (2 Kolom): Status Gap Pertahanan per Town Hall --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                    Status Level Pertahanan {{ $gapActiveTh ? '(Town Hall ' . $gapActiveTh . ')' : '' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Perbandingan langsung terhadap bangunan tertinggi di Town Hall yang sama.
                </p>
            </div>

            @if ($gapMatrix['available_ths']->isNotEmpty())
                <form method="GET" action="{{ route('dashboard') }}">
                    <select name="gap_th"
                            onchange="this.form.submit()"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-extrabold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        @foreach ($gapMatrix['available_ths'] as $thOpt)
                            <option value="{{ $thOpt }}" @selected($gapActiveTh === (int) $thOpt)>
                                Town Hall {{ $thOpt }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @if ($gapSummary->isEmpty())
            <div class="p-8 text-center">
                <p class="text-xs sm:text-sm text-slate-500">
                    Belum ada data bangunan pertahanan yang terbaca untuk Town Hall ini.
                </p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($gapSummary as $row)
                    @php
                        $gAcc = $row['account'];
                        $gMissing = $row['total_missing_levels'];
                    @endphp
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-slate-50/70 transition">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('accounts.show', $gAcc) }}"
                                   class="font-bold text-sm text-slate-900 hover:text-indigo-600 truncate">
                                    {{ $gAcc->name }}
                                </a>
                                <span class="font-mono text-[11px] text-slate-400">{{ $gAcc->tag }}</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5 truncate">
                                @if ($gMissing === 0)
                                    Semua bangunan pertahanan sudah berada di level tertinggi.
                                @else
                                    Kurang di: {{ implode(', ', $row['short_notes']) }}
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center gap-2.5 shrink-0">
                            @if ($gMissing === 0)
                                <span class="rounded-lg bg-emerald-100 text-emerald-800 text-[11px] font-extrabold px-2.5 py-1">
                                    ✓ Tertinggi
                                </span>
                            @else
                                <span class="rounded-lg bg-amber-400 text-slate-950 text-xs font-extrabold px-2.5 py-1">
                                    -{{ $gMissing }} Lv
                                </span>
                            @endif

                            <a href="{{ route('accounts.defense-gap', ['th' => $gapActiveTh]) }}"
                               class="text-xs font-bold text-indigo-600 hover:underline">
                                Matriks
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Kanan (1 Kolom): Distribusi TH, Akun Tanpa JSON & Sync Terakhir --}}
    <div class="space-y-6">
        {{-- Distribusi Akun per TH --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <h2 class="text-sm font-extrabold text-slate-900">Komposisi Akun per TH</h2>
            <p class="text-xs text-slate-500 mt-0.5 mb-3.5">Jumlah akun lokal berdasarkan level Town Hall.</p>

            @if ($thBreakdown->isEmpty())
                <p class="text-xs text-slate-400">Belum ada data Town Hall akun.</p>
            @else
                <div class="flex flex-wrap gap-2">
                    @foreach ($thBreakdown as $tb)
                        <a href="{{ route('accounts.defense-gap', ['th' => $tb->town_hall_level]) }}"
                           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 hover:border-indigo-300 hover:bg-indigo-50/50 px-3 py-1.5 transition">
                            <span class="text-xs font-extrabold text-slate-800">TH {{ $tb->town_hall_level }}</span>
                            <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200/80">
                                {{ $tb->total }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Peringatan Akun Belum Upload JSON --}}
        @if ($missingJsonAccounts->isNotEmpty())
            <div class="bg-amber-50/60 rounded-2xl border border-amber-200/90 p-5">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <h2 class="text-sm font-extrabold text-amber-950">
                        Belum Upload JSON ({{ $missingJsonAccounts->count() }})
                    </h2>
                    <button type="button" data-open-sync-modal class="text-xs font-bold text-amber-800 hover:underline">
                        Upload →
                    </button>
                </div>
                <p class="text-[11px] text-amber-800/90 mb-2.5">
                    Akun berikut belum memiliki data bangunan di database:
                </p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($missingJsonAccounts->take(10) as $mAcc)
                        <a href="{{ route('accounts.show', $mAcc) }}"
                           class="inline-flex items-center gap-1 rounded-lg bg-white border border-amber-200 px-2.5 py-1 text-[11px] font-bold text-slate-800 hover:border-amber-400 transition">
                            <span>{{ $mAcc->name }}</span>
                            @if ($mAcc->town_hall_level)
                                <span class="text-[10px] text-amber-700">TH{{ $mAcc->town_hall_level }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Update JSON Terakhir --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-extrabold text-slate-900">Sync JSON Terakhir</h2>
                <button type="button" data-open-sync-modal class="text-xs font-bold text-indigo-600 hover:underline">
                    + Upload
                </button>
            </div>

            @if ($recentSyncedAccounts->isEmpty())
                <p class="text-xs text-slate-400">Belum ada riwayat upload JSON.</p>
            @else
                <ul class="divide-y divide-slate-100 text-xs">
                    @foreach ($recentSyncedAccounts as $rAcc)
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('accounts.show', $rAcc) }}" class="font-bold text-slate-800 hover:text-indigo-600 truncate block">
                                    {{ $rAcc->name }}
                                </a>
                                <span class="text-[11px] text-slate-400">TH {{ $rAcc->town_hall_level ?? '?' }} • {{ $rAcc->tag }}</span>
                            </div>
                            <span class="text-[11px] text-slate-500 shrink-0">
                                {{ $rAcc->last_synced_at->diffForHumans() }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyDashboardText(buttonEl) {
    const text = buttonEl.getAttribute('data-copy-text');
    if (!text) return;

    navigator.clipboard.writeText(text).then(() => {
        if (window.showToast) {
            showToast('Jadwal berhasil disalin ke clipboard!', 'success');
        }
    });
}
</script>
@endpush