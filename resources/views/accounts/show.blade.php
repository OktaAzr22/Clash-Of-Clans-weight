@extends('layouts.app')

@section('title', $account->name . ' (' . $account->tag . ')')

@section('content')
<div class="mb-5 flex items-center justify-between flex-wrap gap-2">
    <a href="{{ route('accounts.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 hover:underline transition">
        ← Kembali ke Daftar Akun
    </a>
    <div class="flex items-center gap-2">
        <form method="POST" action="{{ route('accounts.sync-api', $account) }}">
            @csrf
            <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold px-3.5 py-2 rounded-lg shadow-sm transition">
                Sync Nama & TH dari API CoC
            </button>
        </form>
        <form method="POST" action="{{ route('accounts.destroy', $account) }}" onsubmit="return confirm('Hapus akun {{ $account->name }}?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold px-3 py-2 rounded-lg transition">
                Hapus Akun
            </button>
        </form>
    </div>
</div>

<!-- Card Profil Akun -->
<div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-amber-400 via-amber-500 to-orange-500 text-slate-950 flex flex-col items-center justify-center shadow-sm shrink-0">
                @if ($account->town_hall_level)
                    <span class="text-[10px] font-extrabold uppercase tracking-wider leading-none opacity-80">TH</span>
                    <span class="text-2xl font-black leading-tight">{{ $account->town_hall_level }}</span>
                @else
                    <span class="text-lg font-black uppercase">{{ mb_substr($account->name, 0, 2) }}</span>
                @endif
            </div>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-extrabold text-slate-900 truncate">{{ $account->name }}</h1>
                    <span class="font-mono text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70 px-2.5 py-1 rounded-lg">
                        {{ $account->tag }}
                    </span>
                </div>

                @if ($account->description)
                    <p class="text-sm text-slate-600 mt-1.5 leading-relaxed">{{ $account->description }}</p>
                @else
                    <p class="text-xs text-slate-400 mt-1.5 italic">Tidak ada keterangan tambahan untuk akun ini.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Detail Metadata Profil -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5 pt-5 border-t border-slate-100">
        <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-100">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Clan</div>
            @if ($account->clan_name)
                <div class="mt-1">
                    @if ($account->clan_tag)
                        <a href="{{ route('clans.index', ['tag' => $account->clan_tag]) }}"
                           class="inline-flex items-center gap-1 text-sm font-bold text-indigo-700 hover:text-indigo-900 hover:underline">
                            <span>{{ $account->clan_name }}</span>
                        </a>
                        <div class="font-mono text-[11px] text-slate-500">{{ $account->clan_tag }}</div>
                    @else
                        <span class="text-sm font-bold text-slate-800">{{ $account->clan_name }}</span>
                    @endif
                </div>
            @else
                <div class="text-sm font-semibold text-slate-400 mt-1">Tanpa Clan</div>
            @endif
        </div>

        <div class="bg-amber-50/70 rounded-xl p-3.5 border border-amber-100">
            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Town Hall</div>
            <div class="text-sm font-extrabold text-amber-900 mt-1">
                {{ $account->town_hall_level ? 'Level ' . $account->town_hall_level : 'Belum diketahui' }}
            </div>
        </div>

        <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-100">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Builder Hall</div>
            <div class="text-sm font-extrabold text-slate-800 mt-1">
                {{ $account->builder_hall_level ? 'Level ' . $account->builder_hall_level : 'Belum diketahui' }}
            </div>
        </div>

        <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-100">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Update Terakhir</div>
            <div class="text-sm font-bold text-slate-800 mt-1">
                {{ $account->updated_at ? $account->updated_at->format('d M Y, H:i') : '-' }}
            </div>
        </div>
    </div>
</div>

@php
    $hasAccountItems = $defenseItems->isNotEmpty()
        || (isset($groupedByCategory) && $groupedByCategory->isNotEmpty())
        || filled($itemSearch)
        || filled($subCategoryFilter);
@endphp

@if (!$hasAccountItems)
    <!-- Empty State Saat Akun Belum Memiliki Data JSON -->
    <div class="bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center">
        <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-amber-50 text-amber-600">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
            </svg>
        </div>
        <h2 class="text-sm font-bold text-slate-900">Data Bangunan & Item Belum Tersedia</h2>
        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto leading-relaxed">
            Akun <strong>{{ $account->name }}</strong> belum memiliki data rincian bangunan. Unggah file ekspor JSON in-game pada halaman <strong>Sync & Upload JSON</strong> untuk melihat daftar pertahanan dan kategori lengkap.
        </p>
        <div class="mt-4">
            <a href="{{ \Illuminate\Support\Facades\Route::has('sync.index') ? route('sync.index') : url('/sync') }}"
               class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg transition">
                Ke Halaman Sync & Upload JSON
            </a>
        </div>
    </div>
@else
    <!-- Tab Navigasi Tampilan: Pertahanan Desa Asal Saja vs Semua Kategori -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('accounts.show', ['account' => $account, 'view' => 'defense']) }}"
               class="px-4 py-2 rounded-lg text-sm font-bold transition {{ $viewMode === 'defense' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Pertahanan Desa Asal Saja ({{ $defenseItems->count() }} jenis)
            </a>
            <a href="{{ route('accounts.show', ['account' => $account, 'view' => 'all']) }}"
               class="px-4 py-2 rounded-lg text-sm font-bold transition {{ $viewMode === 'all' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Semua Kategori Lengkap
            </a>
        </div>

        <form method="GET" action="{{ route('accounts.show', $account) }}" class="flex flex-wrap gap-2 items-center">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            @if ($viewMode === 'all')
                <select name="sub_category" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold bg-white">
                    <option value="">Semua Sub-Kelompok</option>
                    @foreach ($subCategories as $sc)
                        <option value="{{ $sc->id }}" @selected((string)$subCategoryFilter === (string)$sc->id)>{{ $sc->name }}</option>
                    @endforeach
                    <option value="unassigned" @selected($subCategoryFilter === 'unassigned')>Belum Dikelompokkan</option>
                </select>
            @endif
            <input type="text" name="q" value="{{ $itemSearch }}" placeholder="Cari nama item (misal: Cannon)..."
                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs min-w-[200px]">
            <button type="submit" class="bg-slate-800 text-white text-xs font-semibold px-3 py-2 rounded-lg">Cari</button>
        </form>
    </div>

    <!-- KONTEN MODE 1: PERTAHANAN DESA ASAL SAJA -->
    @if ($viewMode === 'defense')
        @if ($defenseItems->isEmpty())
            <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
                Tidak ada bangunan pertahanan yang cocok dengan pencarian <strong>"{{ $itemSearch }}"</strong>.
            </div>
        @else
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-amber-50 border-b border-amber-200 flex justify-between items-center flex-wrap gap-2">
                    <div>
                        <h2 class="font-bold text-amber-950 text-base">Daftar Pertahanan Desa Asal — {{ $account->name }}</h2>
                        <p class="text-xs text-amber-800">Hanya menampilkan bangunan yang masuk dalam kategori pertahanan di database MySQL.</p>
                    </div>
                    <span class="text-xs font-bold bg-amber-200 text-amber-950 px-3 py-1 rounded-full">
                        {{ $defenseItems->count() }} Jenis • Total {{ $defenseItems->sum('total_count') }} Bangunan
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3 w-12">No</th>
                                <th class="px-5 py-3">Nama Bangunan Pertahanan</th>
                                <th class="px-5 py-3 w-28">Jumlah</th>
                                <th class="px-5 py-3">Rincian Level</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($defenseItems as $item)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                    <td class="px-5 py-3 font-bold text-slate-900">
                                        {{ $item->item_name }}
                                        <span class="text-xs font-mono font-normal text-slate-400">#{{ $item->item_code }}</span>
                                    </td>
                                    <td class="px-5 py-3">
                                        <span class="bg-indigo-100 text-indigo-800 font-bold text-xs px-2.5 py-1 rounded-full">
                                            {{ $item->total_count }} unit
                                        </span>
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($item->levels_detail ?? [] as $lv)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold border
                                                    {{ !empty($lv['upgrading_timer']) ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-slate-100 border-slate-200 text-slate-800' }}">
                                                    <span>{{ isset($lv['lvl']) ? 'Lv. ' . $lv['lvl'] : 'Dimiliki' }}</span>
                                                    @if (($lv['count'] ?? 1) > 1)
                                                        <span class="bg-indigo-600 text-white text-[11px] font-bold px-1.5 rounded">×{{ $lv['count'] }}</span>
                                                    @endif
                                                    @if (!empty($lv['gear_up']))
                                                        <span class="text-emerald-700 font-bold">(Geared Up)</span>
                                                    @endif
                                                    @if (!empty($lv['upgrading_timer']))
                                                        <span class="text-amber-700">(Upgrading)</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @else
        <!-- KONTEN MODE 2: SEMUA KATEGORI LENGKAP -->
        @if ($groupedByCategory->isEmpty())
            <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
                Belum ada rincian item yang cocok dengan filter ini.
            </div>
        @else
            <div class="space-y-6">
                @foreach ($groupedByCategory as $catKey => $section)
                    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
                            <div>
                                <h2 class="font-bold text-slate-900 text-base">{{ $section['label'] }}</h2>
                                <span class="text-xs font-mono text-slate-400">{{ $catKey }}</span>
                            </div>
                            <span class="text-xs font-bold bg-slate-200 text-slate-700 px-3 py-1 rounded-full">
                                {{ $section['items']->count() }} jenis • {{ $section['total_units'] }} unit
                            </span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-slate-50/60 text-slate-500 text-xs uppercase border-b border-slate-200">
                                    <tr>
                                        <th class="px-5 py-2.5 w-12">No</th>
                                        <th class="px-5 py-2.5">Nama Item</th>
                                        <th class="px-5 py-2.5 w-28">Jumlah</th>
                                        <th class="px-5 py-2.5">Rincian Level</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($section['items'] as $item)
                                        @php
                                            $defSub = $codeToSubCatMap->get($item->item_code)?->subCategory;
                                        @endphp
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-5 py-3 text-slate-400">{{ $loop->iteration }}</td>
                                            <td class="px-5 py-3 font-bold text-slate-900">
                                                {{ $item->item_name }}
                                                @if ($defSub)
                                                    <span class="ml-1.5 text-[11px] font-semibold px-2 py-0.5 rounded {{ $defSub->is_defense ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                                                        {{ $defSub->name }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3">
                                                <span class="bg-indigo-100 text-indigo-800 font-bold text-xs px-2.5 py-0.5 rounded-full">
                                                    {{ $item->total_count }} unit
                                                </span>
                                            </td>
                                            <td class="px-5 py-3">
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach ($item->levels_detail ?? [] as $lv)
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold border
                                                            {{ !empty($lv['upgrading_timer']) ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-slate-100 border-slate-200 text-slate-800' }}">
                                                            <span>{{ isset($lv['lvl']) ? 'Lv. ' . $lv['lvl'] : 'Dimiliki' }}</span>
                                                            @if (($lv['count'] ?? 1) > 1)
                                                                <span class="bg-indigo-600 text-white text-[11px] font-bold px-1.5 rounded">×{{ $lv['count'] }}</span>
                                                            @endif
                                                            @if (!empty($lv['gear_up']))
                                                                <span class="text-emerald-700 font-bold">(Geared Up)</span>
                                                            @endif
                                                            @if (!empty($lv['upgrading_timer']))
                                                                <span class="text-amber-700">(Upgrading)</span>
                                                            @endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
@endif
@endsection