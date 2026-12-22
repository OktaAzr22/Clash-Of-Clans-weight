@extends('layouts.app')

@section('title', 'Dashboard Manajemen Clash of Clans')

@section('content')
{{-- HEADER & AKSI CEPAT --}}
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="min-w-0">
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

    <div class="flex items-center gap-2 shrink-0">
        <form method="POST" action="{{ route('clans.rotation.sync') }}">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-extrabold px-4 py-2.5 shadow-xs transition cursor-pointer">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Sync War API</span>
            </button>
        </form>
    </div>
</div>

{{-- 4 KARTU STATISTIK UTAMA (4 KOLOM SEJAJAR DI XL SEPERTI SEBELUMNYA) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    {{-- Kartu 1: Total Akun --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between min-w-0">
        <div>
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 truncate">Akun Terdaftar</span>
                <span class="shrink-0 rounded-lg bg-indigo-50 text-indigo-700 text-[11px] font-bold px-2 py-0.5">
                    {{ $accountsWithJson }} JSON
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $totalAccounts }}</span>
                <span class="text-xs text-slate-500">akun lokal</span>
            </div>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
            <span class="text-slate-500 truncate">{{ $thBreakdown->count() }} variasi Town Hall</span>
            <a href="{{ route('accounts.index') }}"
               class="group inline-flex items-center font-bold text-indigo-600 hover:underline shrink-0">
                <span>Kelola</span>
                <span aria-hidden="true" class="inline-block max-w-0 overflow-hidden opacity-0 group-hover:max-w-[1.25rem] group-hover:pl-1 group-hover:opacity-100 transition-all duration-200">→</span>
            </a>
        </div>
    </div>

    {{-- Kartu 2: Win Streak Tertinggi --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between min-w-0">
        <div>
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 truncate">Win Streak Tertinggi</span>
                <span class="shrink-0 rounded-lg bg-amber-100 text-amber-800 text-[11px] font-bold px-2 py-0.5">
                    {{ $mainClans->count() }} Utama
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $highestStreak }}</span>
                <span class="text-xs text-slate-500">kemenangan beruntun</span>
            </div>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
            <span class="text-slate-500 truncate">{{ $fodderCount }} Clan Tumbal aktif</span>
            <a href="{{ route('clans.index') }}"
               class="group inline-flex items-center font-bold text-indigo-600 hover:underline shrink-0">
                <span>Lihat Clan</span>
                <span aria-hidden="true" class="inline-block max-w-0 overflow-hidden opacity-0 group-hover:max-w-[1.25rem] group-hover:pl-1 group-hover:opacity-100 transition-all duration-200">→</span>
            </a>
        </div>
    </div>

    {{-- Kartu 3: Progres Siklus War --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between min-w-0">
        <div>
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 truncate">
                    {{ $activeCycleNumber > 0 ? 'Siklus Aktif #' . $activeCycleNumber : 'Rotasi War' }}
                </span>
                <span class="shrink-0 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-bold px-2 py-0.5">
                    {{ $cycleProgressPct }}%
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $cycleDoneSlots }}</span>
                <span class="text-xs text-slate-500 truncate">/ {{ $cycleTotalSlots }} putaran selesai</span>
            </div>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2.5 text-xs">
            <div class="flex-1 max-w-[6.5rem] h-1.5 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $cycleProgressPct }}%"></div>
            </div>
            <a href="{{ route('clans.rotation.index') }}"
               class="group inline-flex items-center font-bold text-indigo-600 hover:underline shrink-0">
                <span>Papan Rotasi</span>
                <span aria-hidden="true" class="inline-block max-w-0 overflow-hidden opacity-0 group-hover:max-w-[1.25rem] group-hover:pl-1 group-hover:opacity-100 transition-all duration-200">→</span>
            </a>
        </div>
    </div>

    {{-- Kartu 4: Kesiapan Pertahanan TH Aktif --}}
    @php
        $gapActiveTh = $gapMatrix['active_th'];
        $gapSummary = $gapMatrix['accounts_summary'];
        $readyCount = $gapSummary->where('total_missing_levels', 0)->count();
    @endphp
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between min-w-0">
        <div>
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 truncate">
                    Pertahanan {{ $gapActiveTh ? 'TH ' . $gapActiveTh : '' }}
                </span>
                <span class="shrink-0 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold px-2 py-0.5">
                    {{ $gapSummary->count() }} Akun
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $readyCount }}</span>
                <span class="text-xs text-slate-500 truncate">/ {{ $gapSummary->count() }} level tertinggi</span>
            </div>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
            <span class="text-slate-500 truncate">{{ max(0, $gapSummary->count() - $readyCount) }} akun perlu upgrade</span>
            <a href="{{ route('accounts.defense-gap') }}"
               class="group inline-flex items-center font-bold text-indigo-600 hover:underline shrink-0">
                <span>Detail Gap</span>
                <span aria-hidden="true" class="inline-block max-w-0 overflow-hidden opacity-0 group-hover:max-w-[1.25rem] group-hover:pl-1 group-hover:opacity-100 transition-all duration-200">→</span>
            </a>
        </div>
    </div>
</div>

{{-- TARGET PUTARAN BERIKUTNYA (CLAN UTAMA) --}}
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                Target War Berikutnya {{ $activeCycleNumber > 0 ? '(Siklus #' . $activeCycleNumber . ')' : '' }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Jadwal lawan berikutnya untuk masing-masing Clan Utama berdasarkan rotasi terkunci.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if (!empty($copyAllScheduleText))
                <button type="button"
                        data-copy-text="{{ $copyAllScheduleText }}"
                        onclick="copyDashboardText(this)"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-lg transition cursor-pointer">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <span>Salin Semua Jadwal</span>
                </button>
            @endif

            <a href="{{ route('clans.rotation.index') }}"
            class="group inline-flex items-center text-xs font-bold text-indigo-600 hover:text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                <span>Lihat Semua Putaran</span>
                <span aria-hidden="true" class="inline-block max-w-0 overflow-hidden opacity-0 group-hover:max-w-[1.25rem] group-hover:pl-1 group-hover:opacity-100 transition-all duration-200">&rarr;</span>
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
        <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($mainClanTargets as $item)
                @php
                    $mClan = $item['clan'];
                    $next = $item['next_slot'];
                @endphp
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-4 flex flex-col justify-between min-w-0">
                    <div>
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('clans.show', $mClan) }}"
                                   class="font-extrabold text-sm sm:text-base text-slate-900 hover:text-indigo-600 truncate block">
                                    {{ $mClan->name }}
                                </a>
                                <div class="font-mono text-[11px] text-slate-500 truncate mt-0.5">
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
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 truncate">
                                        Putaran #{{ $next->round_number }} • {{ $next->war_date ? \Illuminate\Support\Carbon::parse($next->war_date)->format('d M Y') : '-' }}
                                    </span>

                                    @if ($item['copy_text'])
                                        <button type="button"
                                                data-copy-text="{{ $item['copy_text'] }}"
                                                onclick="copyDashboardText(this)"
                                                title="Salin jadwal putaran ini"
                                                class="shrink-0 text-[11px] font-bold text-slate-500 hover:text-indigo-600 transition cursor-pointer">
                                            Salin
                                        </button>
                                    @endif
                                </div>

                                <div class="mt-1 font-extrabold text-sm text-indigo-700 truncate">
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

                    <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-center justify-between gap-2 text-[11px] text-slate-500">
                        <span>Progres: <strong class="text-slate-800">{{ $item['done_count'] }}/{{ $item['total_count'] }}</strong></span>
                        <a href="{{ route('clans.show', $mClan) }}" class="font-bold text-slate-700 hover:text-indigo-600 shrink-0">
                            Riwayat Clan →
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- GRID BAWAH: DAFTAR CLAN DI DB & KOMPOSISI AKUN --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
    {{-- Kiri (2 Kolom): Daftar Seluruh Clan di Database --}}
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden min-w-0">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                        Daftar Clan Terdaftar
                    </h2>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-extrabold text-slate-700">
                        {{ $allClans->count() }} Clan
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Seluruh clan utama dan clan tumbal yang tersimpan di database.
                </p>
            </div>

            <a href="{{ route('clans.index') }}"
               class="group inline-flex items-center text-xs font-bold text-indigo-600 hover:underline shrink-0">
                <span>Kelola Clan</span>
                <span aria-hidden="true" class="inline-block max-w-0 overflow-hidden opacity-0 group-hover:max-w-[1.25rem] group-hover:pl-1 group-hover:opacity-100 transition-all duration-200">→</span>
            </a>
        </div>

        @if ($allClans->isEmpty())
            <div class="p-8 text-center">
                <p class="text-sm font-bold text-slate-800">Belum Ada Clan di Database</p>
                <p class="text-xs text-slate-500 mt-1 mb-4">Tambahkan atau cari clan melalui menu Api Clan.</p>
                <a href="{{ route('clans.index') }}"
                   class="inline-flex items-center rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-xs font-bold text-white transition">
                    + Tambah Clan
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-3 px-4 w-12 text-center">#</th>
                            <th class="py-3 px-4">Nama Clan</th>
                            <th class="py-3 px-4 w-28">Peran</th>
                            <th class="py-3 px-4 w-28 text-center">Win Streak</th>
                            <th class="py-3 px-4 w-24 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($allClans as $clan)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 text-center font-bold text-slate-400">
                                    {{ $loop->iteration }}
                                </td>
                                <td class="py-3 px-4 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if ($clan->short_label)
                                            <span class="rounded bg-slate-800 px-1.5 py-0.5 font-mono text-[10px] font-extrabold text-white">
                                                {{ $clan->short_label }}
                                            </span>
                                        @endif
                                        <a href="{{ route('clans.show', $clan) }}"
                                           class="font-bold text-slate-900 hover:text-indigo-600 transition">
                                            {{ $clan->name }}
                                        </a>
                                    </div>
                                    <div class="font-mono text-[11px] text-slate-400 mt-0.5">
                                        {{ $clan->tag }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if ($clan->clan_role === 'main')
                                        <span class="inline-flex items-center rounded-lg bg-indigo-50 border border-indigo-200/70 px-2.5 py-0.5 text-[11px] font-extrabold text-indigo-700">
                                            Utama
                                        </span>
                                    @elseif ($clan->clan_role === 'fodder')
                                        <span class="inline-flex items-center rounded-lg bg-slate-100 border border-slate-200 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">
                                            Tumbal
                                        </span>
                                    @else
                                        <span class="text-[11px] text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-lg bg-amber-100/80 px-2.5 py-0.5 text-xs font-extrabold text-amber-900">
                                        {{ $clan->war_win_streak ?? 0 }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('clans.show', $clan) }}"
                                       class="group inline-flex items-center text-xs font-bold text-indigo-600 hover:underline">
                                        <span>Detail</span>
                                        <span aria-hidden="true" class="inline-block max-w-0 overflow-hidden opacity-0 group-hover:max-w-[1.25rem] group-hover:pl-1 group-hover:opacity-100 transition-all duration-200">→</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Kanan (1 Kolom): Komposisi Akun per TH & Akun Belum Upload JSON --}}
    <div class="space-y-6 min-w-0">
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
                    <button type="button" data-open-sync-modal class="text-xs font-bold text-amber-800 hover:underline shrink-0 cursor-pointer">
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