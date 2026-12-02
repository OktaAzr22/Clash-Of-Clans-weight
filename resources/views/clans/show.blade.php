@extends('layouts.app')

@section('title', 'Detail Manajemen Clan - ' . $clan->name)

@section('content')
<!-- Breadcrumb & Tombol Aksi Utama -->
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('clans.index') }}" class="hover:text-indigo-600 transition">Manajemen & Pencarian Clan</a>
        <span>/</span>
        <span class="text-slate-900">{{ $clan->name }} ({{ $clan->tag }})</span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('clans.index', ['tag' => $clan->tag]) }}"
           class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold px-3.5 py-2 rounded-lg transition">
            Lihat Data Live API
        </a>

        <form method="POST" action="{{ route('clans.sync', $clan) }}">
            @csrf
            <button type="submit"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-3.5 py-2 rounded-lg transition">
                Sync Statistik API
            </button>
        </form>

        <form method="POST" action="{{ route('clans.import-bulk') }}"
              onsubmit="return confirm('Tarik dan sinkronkan seluruh anggota Clan {{ $clan->name }} ke database lokal?')">
            @csrf
            <input type="hidden" name="clan_tag" value="{{ $clan->tag }}">
            <button type="submit"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3.5 py-2 rounded-lg transition">
                Sync Semua Anggota ke DB
            </button>
        </form>

        <form method="POST" action="{{ route('clans.destroy', $clan) }}"
              onsubmit="return confirm('Hapus Clan {{ $clan->name }} dari daftar manajemen tersimpan? Data akun lokal tidak akan terhapus.')">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold px-3.5 py-2 rounded-lg transition">
                Hapus Clan
            </button>
        </form>
    </div>
</div>

<!-- Kartu Utama Profil Clan -->
<div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm mb-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex items-start gap-4">
            @if ($clan->badge_url)
                <img src="{{ $clan->badge_url }}" alt="Badge {{ $clan->name }}" class="w-20 h-20 object-contain shrink-0">
            @else
                <div class="w-20 h-20 rounded-2xl bg-slate-100 grid place-items-center text-base font-extrabold text-slate-500 shrink-0">
                    Lv.{{ $clan->clan_level }}
                </div>
            @endif

            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-2xl font-extrabold text-slate-900">{{ $clan->name }}</h1>
                    <span class="font-mono text-xs font-bold bg-slate-100 text-slate-700 px-2.5 py-1 rounded-md border border-slate-200">
                        {{ $clan->tag }}
                    </span>
                    <span class="text-xs font-bold bg-amber-100 text-amber-800 px-2.5 py-1 rounded-full">
                        Clan Level {{ $clan->clan_level }}
                    </span>
                    @if ($clan->type)
                        <span class="text-xs font-semibold bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-full capitalize">
                            {{ $clan->type }}
                        </span>
                    @endif
                    @if ($clan->clan_role === 'main')
                        <span class="text-xs font-extrabold bg-amber-400 text-slate-950 px-2.5 py-1 rounded-full">
                            Clan Utama
                        </span>
                    @elseif ($clan->clan_role === 'fodder')
                        <span class="text-xs font-extrabold bg-indigo-600 text-white px-2.5 py-1 rounded-full">
                            Clan Tumbal{{ $clan->short_label ? ' (' . $clan->short_label . ')' : '' }}
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap gap-x-5 gap-y-1.5 text-xs text-slate-500 mt-3">
                    <span>Lokasi: <strong class="text-slate-700">{{ $clan->location_name ?? 'Tidak diatur' }}</strong></span>
                    <span>War League: <strong class="text-slate-700">{{ $clan->war_league_name ?? '-' }}</strong></span>
                    <span>Frekuensi War: <strong class="text-slate-700 capitalize">{{ $clan->war_frequency ?? '-' }}</strong></span>
                    <span>Syarat TH Min: <strong class="text-slate-700">TH {{ $clan->required_townhall_level ?? '-' }}</strong></span>
                </div>

                <div class="text-[11px] text-slate-400 mt-2">
                    Terakhir disinkronkan:
                    <strong class="text-slate-600">
                        {{ $clan->last_synced_at ? $clan->last_synced_at->diffForHumans() . ' (' . $clan->last_synced_at->format('d M Y, H:i') . ')' : 'Belum pernah' }}
                    </strong>
                </div>
            </div>
        </div>
    </div>

    <!-- 6 Kartu Metrik Statistik -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mt-6 pt-5 border-t border-slate-100">
        <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
            <div class="text-[11px] font-bold uppercase text-slate-400">Anggota Clan</div>
            <div class="text-lg font-extrabold text-slate-900 mt-0.5">{{ $clan->members_count }} / 50</div>
        </div>
        <div class="bg-indigo-50/70 rounded-lg p-3 border border-indigo-100">
            <div class="text-[11px] font-bold uppercase text-indigo-500">Akun Lokal DB</div>
            <div class="text-lg font-extrabold text-indigo-700 mt-0.5">{{ $accounts->count() }} Akun</div>
        </div>
        <div class="bg-amber-50/70 rounded-lg p-3 border border-amber-100">
            <div class="text-[11px] font-bold uppercase text-amber-600">War Win Streak</div>
            <div class="text-lg font-extrabold text-amber-700 mt-0.5">{{ $clan->war_win_streak }}</div>
        </div>
        <div class="bg-emerald-50/70 rounded-lg p-3 border border-emerald-100">
            <div class="text-[11px] font-bold uppercase text-emerald-600">War Wins</div>
            <div class="text-lg font-extrabold text-emerald-700 mt-0.5">{{ number_format($clan->war_wins) }}</div>
        </div>
        <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
            <div class="text-[11px] font-bold uppercase text-slate-400">War Losses</div>
            <div class="text-lg font-extrabold text-slate-700 mt-0.5">
                {{ $clan->is_war_log_public ? number_format($clan->war_losses) : 'Privat' }}
            </div>
        </div>
        <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
            <div class="text-[11px] font-bold uppercase text-slate-400">Clan Points</div>
            <div class="text-lg font-extrabold text-slate-900 mt-0.5">{{ number_format($clan->clan_points) }}</div>
        </div>
    </div>
</div>

<!-- Arsip & Riwayat War Clan (Per Siklus) -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-6">
    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between flex-wrap gap-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Arsip & Riwayat War ({{ $clan->name }})</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Catatan seluruh jadwal dan riwayat war clan ini di setiap siklus rotasi.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            @if ($warHistory->isNotEmpty())
                <span class="bg-emerald-100 text-emerald-800 text-xs font-extrabold px-2.5 py-1 rounded-lg">
                    {{ $warHistory->where('is_verified', true)->count() }}/{{ $warHistory->count() }} Done
                </span>
            @endif
            <a href="{{ route('clans.rotation.index') }}"
               class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                Buka Monitoring Rotasi
            </a>
        </div>
    </div>

    @if ($warCycles->isEmpty())
        <div class="p-8 text-center">
            <p class="text-sm font-semibold text-slate-700">Belum ada riwayat war untuk clan ini.</p>
            <p class="text-xs text-slate-500 mt-1">
                Jadwal dan arsip war akan otomatis muncul di sini setelah clan ini dimasukkan ke rotasi war.
            </p>
        </div>
    @else
        <div class="p-5 space-y-4">
            @foreach ($warCycles as $cycleNum => $rows)
                @php
                    $isCurrentCycle = ((int) $cycleNum === $activeCycleNumber);
                    $firstDate = $rows->min('war_date');
                    $lastDate = $rows->max('war_date');
                    $doneInCycle = $rows->where('is_verified', true)->count();
                @endphp

                <details @if ($loop->first) open @endif class="group/cycle rounded-xl border border-slate-200 overflow-hidden">
                    <summary class="list-none [&::-webkit-details-marker]:hidden cursor-pointer select-none px-4 py-3 bg-slate-50 hover:bg-slate-100/80 border-b border-slate-200 flex items-center justify-between gap-3 flex-wrap transition">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="text-xs font-extrabold px-2.5 py-1 rounded-md {{ $isCurrentCycle ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-white' }}">
                                {{ $isCurrentCycle ? 'Siklus Aktif #' . $cycleNum : 'Arsip Siklus #' . $cycleNum }}
                            </span>
                            @if ($firstDate && $lastDate)
                                <span class="text-xs font-semibold text-slate-600">
                                    {{ \Carbon\Carbon::parse($firstDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($lastDate)->format('d M Y') }}
                                </span>
                            @endif
                            <span class="bg-emerald-100 text-emerald-800 text-[11px] font-extrabold px-2.5 py-0.5 rounded-full">
                                {{ $doneInCycle }}/{{ $rows->count() }} Done
                            </span>
                        </div>

                        <span class="p-1 rounded-lg bg-white border border-slate-200 text-slate-500">
                            <svg class="w-4 h-4 transition-transform duration-200 group-open/cycle:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </span>
                    </summary>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs sm:text-sm text-left">
                            <thead class="bg-slate-50/70 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-2.5 w-16">Putaran</th>
                                    <th class="px-4 py-2.5">Pertandingan</th>
                                    <th class="px-4 py-2.5">Tanggal</th>
                                    <th class="px-4 py-2.5">Format</th>
                                    <th class="px-4 py-2.5">Skor Bintang</th>
                                    <th class="px-4 py-2.5 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/80">
                                @foreach ($rows as $row)
                                    @php
                                        $isMainSide = ((int) $row->main_clan_id === (int) $clan->id);

                                        if ($isMainSide) {
                                            $opponentLabel = $row->fodderClan?->display_label
                                                ?? $row->plannedFodderClan?->display_label
                                                ?? $row->opponent_name
                                                ?? '-';
                                            $clanStars = $row->main_stars;
                                            $oppStars = $row->opponent_stars;
                                        } else {
                                            $opponentLabel = $row->mainClan?->name ?? '-';
                                            $clanStars = $row->opponent_stars;
                                            $oppStars = $row->main_stars;
                                        }
                                    @endphp
                                    <tr class="hover:bg-slate-50/80">
                                        <td class="px-4 py-2.5 font-mono font-bold text-slate-500">
                                            #{{ $row->round_number }}
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <div class="font-bold text-slate-900">
                                                {{ $clan->name }} <span class="text-slate-400 font-normal">vs</span> {{ $opponentLabel }}
                                            </div>
                                            @if ($isMainSide && $row->is_verified && $row->match_status === 'mismatched' && $row->plannedFodderClan)
                                                <div class="text-[11px] text-amber-700 mt-0.5">
                                                    Jadwal awal: vs {{ $row->plannedFodderClan->display_label }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5 text-xs text-slate-600 whitespace-nowrap">
                                            {{ $row->war_date ? $row->war_date->format('d M Y') : '-' }}
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <span class="bg-slate-100 text-slate-700 text-[11px] font-bold px-2 py-0.5 rounded">
                                                {{ $row->team_size }}v{{ $row->team_size }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 font-bold text-slate-800 whitespace-nowrap">
                                            @if ($clanStars !== null && $oppStars !== null)
                                                ★ {{ $clanStars }} - {{ $oppStars }}
                                            @else
                                                <span class="text-slate-400 font-normal">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                            @if ($row->is_verified && $row->match_status === 'matched')
                                                <span class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-800 text-[11px] font-extrabold px-2.5 py-0.5 rounded-md">
                                                    ✓ Done
                                                </span>
                                            @elseif ($row->is_verified && $row->match_status === 'mismatched')
                                                <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-800 text-[11px] font-extrabold px-2.5 py-0.5 rounded-md">
                                                    !? Done
                                                </span>
                                            @elseif ($isCurrentCycle)
                                                <span class="inline-flex items-center bg-indigo-50 text-indigo-700 text-[11px] font-semibold px-2.5 py-0.5 rounded-md">
                                                    Menunggu
                                                </span>
                                            @else
                                                <span class="inline-flex items-center bg-slate-100 text-slate-500 text-[11px] font-semibold px-2.5 py-0.5 rounded-md">
                                                    Lewat
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endforeach
        </div>
    @endif
</div>

<!-- Tabel Daftar Akun Lokal di Clan Ini -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
        <div>
            <h3 class="text-sm font-bold text-slate-800">Daftar Akun Lokal Anggota Clan ({{ $accounts->count() }} Akun)</h3>
            <p class="text-xs text-slate-500 mt-0.5">Kelola detail bangunan, upload JSON in-game, atau cek grup pertahanan masing-masing akun.</p>
        </div>
    </div>

    @if ($accounts->isEmpty())
        <div class="p-8 text-center">
            <p class="text-sm font-semibold text-slate-700">Belum ada anggota clan ini di database lokal.</p>
            <p class="text-xs text-slate-500 mt-1 mb-4">Tarik daftar anggota dari API Supercell agar bisa mulai mengunggah JSON bangunan.</p>
            <form method="POST" action="{{ route('clans.import-bulk') }}">
                @csrf
                <input type="hidden" name="clan_tag" value="{{ $clan->tag }}">
                <button type="submit"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg transition">
                    + Tarik & Daftarkan Semua Anggota Sekarang
                </button>
            </form>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Nama Akun</th>
                        <th class="px-4 py-3">Player Tag</th>
                        <th class="px-4 py-3">Level TH</th>
                        <th class="px-4 py-3">Keterangan / Jabatan</th>
                        <th class="px-4 py-3">Terakhir Diperbarui</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($accounts as $acc)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-500 font-semibold">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $acc->name }}</td>
                            <td class="px-4 py-3 font-mono font-semibold text-indigo-700">{{ $acc->tag }}</td>
                            <td class="px-4 py-3">
                                <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-0.5 rounded-full">
                                    TH {{ $acc->town_hall_level ?? '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $acc->description ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">
                                {{ $acc->updated_at ? $acc->updated_at->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('accounts.show', $acc) }}"
                                   class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                                    Detail Akun & JSON
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection