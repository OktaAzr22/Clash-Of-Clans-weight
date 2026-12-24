@extends('layouts.app')

@section('title', 'Pengelompokan Akun Supercell')

@section('content')
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-5 border-b border-slate-200">
            <div>
                <h1 class="text-lg font-bold text-slate-900">Pengelompokan Akun Clash of Clans</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Kelompokkan seluruh akun berdasarkan <strong>Town Hall yang sama</strong>, atau berdasarkan <strong>Town Hall yang sama + Bangunan Pertahanan yang identik</strong> (jenis, jumlah unit, dan level sama persis).
                </p>
            </div>

            <!-- Mode Switcher -->
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('groups.index', ['mode' => 'th_only', 'th' => $filterTh]) }}"
                   class="px-4 py-2 rounded-lg text-xs font-bold border transition {{ $mode === 'th_only' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    1. Berdasarkan TH Sama
                </a>
                <a href="{{ route('groups.index', ['mode' => 'th_and_defense', 'th' => $filterTh, 'sub_category' => $subCategorySlug]) }}"
                   class="px-4 py-2 rounded-lg text-xs font-bold border transition {{ $mode === 'th_and_defense' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    2. TH Sama + Pertahanan Identik
                </a>
            </div>
        </div>

        <!-- Filter Parameter -->
        <form method="GET" action="{{ route('groups.index') }}" class="pt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="hidden" name="mode" value="{{ $mode }}">

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Filter Level Town Hall</label>
                <select name="th" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Semua Town Hall</option>
                    @foreach ($availableThLevels as $thLvl)
                        <option value="{{ $thLvl }}" @selected((string) $filterTh === (string) $thLvl)>
                            Town Hall {{ $thLvl }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($mode === 'th_and_defense')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kriteria Kelompok Bangunan</label>
                    <select name="sub_category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="all_defense" @selected($subCategorySlug === 'all_defense')>
                            Semua Pertahanan Desa Asal (Default)
                        </option>
                        @foreach ($subCategories as $sc)
                            <option value="{{ $sc->slug }}" @selected($subCategorySlug === $sc->slug)>
                                Khusus: {{ $sc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="flex items-end">
                <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold">
                    Terapkan Pengelompokan
                </button>
            </div>
        </form>
    </div>

    <!-- ================================================================= -->
    <!-- MODE 1: PENGELOMPOKAN BERDASARKAN TOWN HALL YANG SAMA             -->
    <!-- ================================================================= -->
    @if ($mode === 'th_only')
        <div class="space-y-5">
            @forelse ($thGroups as $group)
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="px-3 py-1 rounded-lg text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                                {{ $group['label'] }}
                            </span>
                        </div>
                        <span class="text-xs font-bold text-slate-700">
                            {{ $group['count'] }} Akun
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="text-xs uppercase text-slate-500 border-b border-slate-200">
                                    <th class="py-2.5 px-4 w-12">No</th>
                                    <th class="py-2.5 px-4">Nama Akun</th>
                                    <th class="py-2.5 px-4">Tag</th>
                                    <th class="py-2.5 px-4">Keterangan</th>
                                    <th class="py-2.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($group['accounts'] as $idx => $acc)
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-2.5 px-4 text-slate-400">{{ $idx + 1 }}</td>
                                        <td class="py-2.5 px-4 font-bold text-slate-900">{{ $acc->name }}</td>
                                        <td class="py-2.5 px-4 font-mono text-xs">{{ $acc->tag }}</td>
                                        <td class="py-2.5 px-4 text-xs text-slate-600">{{ $acc->description ?: '-' }}</td>
                                        <td class="py-2.5 px-4 text-right whitespace-nowrap">
                                            <a href="{{ route('accounts.show', ['account' => $acc, 'filter' => 'defense']) }}"
                                               class="inline-block px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-500 hover:bg-amber-400 text-slate-950">
                                                Pertahanan
                                            </a>
                                            <a href="{{ route('accounts.show', $acc) }}"
                                               class="inline-block px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white ml-1">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada akun untuk dikelompokkan.
                </div>
            @endforelse
        </div>
    @endif

    <!-- ================================================================= -->
    <!-- MODE 2: PENGELOMPOKAN TH SAMA + BANGUNAN PERTAHANAN IDENTIK       -->
    <!-- ================================================================= -->
    @if ($mode === 'th_and_defense')
        <div class="space-y-6">
            @forelse ($defenseGroupingResult['groups'] as $gIdx => $cluster)
                @php
                    $accCount = $cluster['accounts']->count();
                    $isMultiMatch = $accCount > 1;
                @endphp
                <div class="bg-white rounded-xl border {{ $isMultiMatch ? 'border-emerald-300' : 'border-slate-200' }} shadow-sm overflow-hidden">
                    <div class="px-5 py-4 {{ $isMultiMatch ? 'bg-emerald-50 border-b border-emerald-200' : 'bg-slate-50 border-b border-slate-200' }} flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-lg text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                                TH {{ $cluster['th_level'] ?? '-' }}
                            </span>
                            <h2 class="font-bold text-slate-900 text-sm">
                                Kelompok #{{ $gIdx + 1 }} &bull; Kode Struktur Pertahanan: <span class="font-mono">{{ $cluster['short_hash'] }}</span>
                            </h2>
                            @if ($isMultiMatch)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-600 text-white">
                                    {{ $accCount }} Akun Pertahanan Sama Persis
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-700">
                                    1 Akun (Struktur Unik)
                                </span>
                            @endif
                        </div>
                        <span class="text-xs font-semibold text-slate-600">
                            Total {{ $cluster['total_defense_buildings'] }} unit bangunan pertahanan
                        </span>
                    </div>

                    <!-- Daftar Akun dalam Kelompok Identik Ini -->
                    <div class="p-4 border-b border-slate-200 bg-white">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2.5">
                            Akun dalam Kelompok Ini ({{ $accCount }} Akun):
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($cluster['accounts'] as $acc)
                                <a href="{{ route('accounts.show', ['account' => $acc, 'filter' => 'defense']) }}"
                                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-300 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 transition text-xs">
                                    <span class="font-bold text-slate-900">{{ $acc->name }}</span>
                                    <span class="font-mono text-slate-500">{{ $acc->tag }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Rincian Bangunan & Level Pertahanan yang Dimiliki Kelompok Ini -->
                    <div class="p-4 bg-slate-50/60">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2.5">
                            Komposisi Bangunan &amp; Level Kelompok Ini:
                        </p>
                        @if (count($cluster['shared_defenses']) === 0)
                            <p class="text-xs text-slate-400">Tidak ada bangunan pada sub-kategori terpilih.</p>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                @foreach ($cluster['shared_defenses'] as $defItem)
                                    <div class="p-2.5 rounded-lg bg-white border border-slate-200 flex items-center justify-between gap-2 text-xs">
                                        <div>
                                            <span class="font-bold text-slate-900">{{ $defItem['item_name'] }}</span>
                                            <span class="text-slate-400 ml-1">({{ $defItem['total_count'] }} unit)</span>
                                        </div>
                                        <div class="flex flex-wrap justify-end gap-1">
                                            @foreach ($defItem['levels'] as $lv)
                                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-800 border border-indigo-200 font-semibold text-[11px]">
                                                    Lv.{{ $lv['lvl'] ?? '-' }}{{ ($lv['count'] ?? 1) > 1 ? ' ×' . $lv['count'] : '' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada akun yang tersinkronisasi JSON untuk dikelompokkan berdasarkan pertahanan.
                </div>
            @endforelse

            @if ($defenseGroupingResult['unsynced_accounts']->isNotEmpty())
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-xs text-amber-900">
                    <strong>Catatan:</strong> Terdapat {{ $defenseGroupingResult['unsynced_accounts']->count() }} akun terdaftar yang belum memiliki data JSON sehingga belum masuk ke pengelompokan pertahanan:
                    {{ $defenseGroupingResult['unsynced_accounts']->pluck('name')->join(', ') }}.
                </div>
            @endif
        </div>
    @endif
@endsection