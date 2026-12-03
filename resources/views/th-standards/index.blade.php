@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">

    @if (session('success'))
        <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header & Dropdown TH (Urut TH Terkecil ke Terbesar) --}}
    <div class="bg-white shadow-sm rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Standar Bangunan Desa Asal per TH</h1>
                <p class="text-sm text-slate-500 mt-0.5">
                    Khusus bangunan desa asal untuk <strong>Town Hall {{ $selectedTh }}</strong> (tidak termasuk troops, spell, jebakan, hero, equipment, skin & desa malam).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <form action="{{ route('th-standards.generate-all') }}" method="POST">
                    @csrf
                    <button type="submit"
                            onclick="return confirm('Ambil data bangunan desa asal dari semua akun berurutan mulai TH terkecil ke TH terbesar?')"
                            class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-xs">
                        Ambil Semua TH (Kecil → Besar)
                    </button>
                </form>

                <div class="flex items-center gap-2">
                    <label for="th-select" class="text-xs font-bold uppercase text-slate-500">Town Hall:</label>
                    <select id="th-select"
                            onchange="window.location.href = this.value"
                            class="rounded-lg border-slate-300 text-sm font-semibold text-slate-800">
                        @foreach ($thLevels as $th)
                            <option value="{{ route('th-standards.index', ['th' => $th]) }}"
                                    @selected($th === $selectedTh)>
                                TH {{ $th }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        @if ($accountsInTh->isNotEmpty())
            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs text-slate-500">Atau salin ulang bangunan TH {{ $selectedTh }} dari satu akun:</span>
                <form action="{{ route('th-standards.copy') }}" method="POST" class="flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="town_hall_level" value="{{ $selectedTh }}">
                    <select name="account_id" class="rounded-lg border-slate-300 text-xs py-1.5">
                        @foreach ($accountsInTh as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name ?? $acc->tag }}</option>
                        @endforeach
                    </select>
                    <button type="submit"
                            class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg border border-slate-300">
                        Salin ke TH {{ $selectedTh }}
                    </button>
                </form>
            </div>
        @endif
    </div>

    {{-- Form Simpan Massal --}}
    <form action="{{ route('th-standards.save') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="town_hall_level" value="{{ $selectedTh }}">

        {{-- Filter & Tombol Simpan --}}
        <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 sticky top-2 z-20 shadow-xs">
            <div class="flex items-center gap-3">
                <input type="text" id="filter-search" onkeyup="filterTable()"
                       placeholder="Cari nama bangunan (misal: Cannon, Wall, X-Bow)..."
                       class="w-72 rounded-lg border-slate-300 text-xs py-2 px-3">
                <span class="text-xs text-slate-400">Total {{ $definitions->count() }} bangunan</span>
            </div>

            <button type="submit"
                    class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm">
                Simpan Standar TH {{ $selectedTh }}
            </button>
        </div>

        {{-- Tabel Input --}}
        <div class="bg-white shadow-sm rounded-xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Bangunan Desa Asal</th>
                            <th class="px-4 py-3 text-center w-36">Jumlah Max</th>
                            <th class="px-4 py-3 text-center w-44">Level Max</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($definitions as $def)
                            @php
                                $std = $savedStandards->get($def->item_code);
                                $lower = $lowerStandards->get($def->item_code);

                                $displayCount = $std ? $std->max_count : ($lower['max_count'] ?? null);
                                $lowerLvl = (int) ($lower['max_level'] ?? 0);
                                $currentLvl = (int) ($std?->max_level ?? 0);
                                $effectiveLvl = max($currentLvl, $lowerLvl);
                                $displayLevel = $effectiveLvl > 0 ? $effectiveLvl : null;
                                $liftedFromLower = ($lowerLvl > 0 && $currentLvl < $lowerLvl);
                            @endphp
                            <tr class="std-row hover:bg-slate-50 {{ $displayLevel ? 'bg-emerald-50/20' : '' }}"
                                data-name="{{ strtolower($def->item_name . ' ' . $def->item_code) }}">
                                <td class="px-4 py-2.5 font-medium text-slate-900">
                                    {{ $def->item_name }}
                                    <span class="text-xs text-slate-400 ml-1">({{ $def->item_code }})</span>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <input type="number"
                                           name="items[{{ $def->item_code }}][max_count]"
                                           value="{{ $displayCount }}"
                                           min="0" max="500"
                                           placeholder="-"
                                           class="w-24 rounded-lg border-slate-300 text-sm py-1 px-2 text-center">
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <input type="number"
                                           name="items[{{ $def->item_code }}][max_level]"
                                           value="{{ $displayLevel }}"
                                           min="1" max="150"
                                           placeholder="-"
                                           class="w-24 rounded-lg border-slate-300 text-sm py-1 px-2 text-center font-semibold {{ $liftedFromLower ? 'border-amber-400 bg-amber-50' : '' }}">
                                    @if ($liftedFromLower)
                                        <span class="block text-[10px] text-amber-700 mt-0.5">
                                            Naik dari TH bawah (Lvl {{ $lowerLvl }})
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>

<script>
    function filterTable() {
        const keyword = document.getElementById('filter-search').value.toLowerCase().trim();
        document.querySelectorAll('.std-row').forEach(row => {
            const matchName = !keyword || row.getAttribute('data-name').includes(keyword);
            row.style.display = matchName ? '' : 'none';
        });
    }
</script>
@endsection