@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    @if (session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Header & Tombol Aksi --}}
    <div class="bg-white shadow-xs rounded-2xl border border-slate-200 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Catatan Prioritas Upgrade Bangunan</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Daftar bangunan prioritas lintas akun beserta target level dan sisa kekurangannya.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('accounts.index', $selectedTh ? ['th' => $selectedTh] : []) }}"
               class="px-3.5 py-2 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">
                ← Kembali ke Daftar Akun
            </a>

            <a href="{{ route('upgrade-priorities.pdf', request()->query()) }}"
               target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-lg bg-rose-600 hover:bg-rose-700 text-white shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Export PDF
            </a>

            @php
                $visiblePriorityIds = collect($rows)->pluck('id')->filter()->values()->all();
                $isFiltered = !empty($selectedTh)
                    || !empty($selectedAccountId)
                    || (!empty($selectedStatus) && $selectedStatus !== 'all')
                    || trim((string) request('search')) !== '';
            @endphp

            @if (count($visiblePriorityIds) > 0)
                <div class="flex flex-wrap items-center gap-2">
                    @if ($isFiltered)
                        <form method="POST"
                              action="{{ route('upgrade-priorities.destroy-all') }}"
                              onsubmit="return confirm('Hapus semua ({{ count($visiblePriorityIds) }}) catatan prioritas yang sedang tampil sesuai filter?');"
                              class="inline">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="mode" value="filtered">
                            <input type="hidden" name="ids_csv" value="{{ implode(',', $visiblePriorityIds) }}">
                            <button type="submit"
                                    class="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                                Hapus yang Tampil ({{ count($visiblePriorityIds) }})
                            </button>
                        </form>
                    @endif

                    <form method="POST"
                          action="{{ route('upgrade-priorities.destroy-all') }}"
                          onsubmit="return confirm('PERINGATAN: Hapus SEMUA catatan prioritas dari seluruh akun? Tindakan ini tidak bisa dibatalkan.');"
                          class="inline">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="mode" value="all">
                        <button type="submit"
                                class="rounded-lg bg-rose-600 px-3 py-2 text-xs font-semibold text-white hover:bg-rose-700 transition">
                            Hapus Semua Data
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    {{-- 4 Kartu Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Catatan</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900">{{ $summary['total_items'] }}</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-xs font-medium text-slate-500 uppercase">Belum Tercapai</div>
            <div class="mt-1.5 text-2xl font-bold text-rose-600">{{ $summary['pending_items'] }}</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-xs font-medium text-slate-500 uppercase">Sudah Tercapai</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-600">{{ $summary['achieved_items'] }}</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Sisa Upgrade</div>
            <div class="mt-1.5 text-2xl font-bold text-indigo-600">{{ number_format($summary['missing_levels']) }} lvl</div>
        </div>
    </div>

    {{-- Filter Dropdown --}}
    <form method="GET" action="{{ route('upgrade-priorities.index') }}"
          class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <select name="th" onchange="this.form.submit()"
                    class="rounded-lg border-slate-300 text-xs font-semibold text-slate-700 py-2">
                <option value="all" @selected($selectedTh === null)>Semua Town Hall</option>
                @foreach ($thLevels as $th)
                    <option value="{{ $th }}" @selected($selectedTh === $th)>Town Hall {{ $th }}</option>
                @endforeach
            </select>

            <select name="account_id" onchange="this.form.submit()"
                    class="rounded-lg border-slate-300 text-xs font-semibold text-slate-700 py-2">
                <option value="all" @selected($selectedAccountId === null)>Semua Akun</option>
                @foreach ($accountsWithPriorities as $accOption)
                    <option value="{{ $accOption->id }}" @selected($selectedAccountId === (int) $accOption->id)>
                        {{ $accOption->name ?? $accOption->tag }} (TH {{ $accOption->town_hall_level }})
                    </option>
                @endforeach
            </select>

            <select name="status" onchange="this.form.submit()"
                    class="rounded-lg border-slate-300 text-xs font-semibold text-slate-700 py-2">
                <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                <option value="pending" @selected($selectedStatus === 'pending')>Belum Tercapai</option>
                <option value="achieved" @selected($selectedStatus === 'achieved')>Sudah Tercapai</option>
            </select>
        </div>

        <input type="text" id="priority-search" onkeyup="filterPriorityTable()"
               placeholder="Cari akun atau bangunan..."
               class="w-full sm:w-64 rounded-lg border-slate-300 text-xs py-2 px-3">
    </form>

    {{-- Tabel Catatan Prioritas --}}
    <div class="bg-white shadow-xs rounded-2xl border border-slate-200 overflow-visible">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">#</th>
                        <th class="px-4 py-3 text-left">Akun</th>
                        <th class="px-4 py-3 text-left">Bangunan</th>
                        <th class="px-4 py-3 text-left w-56">Level Saat Ini</th>
                        <th class="px-4 py-3 text-center whitespace-nowrap">Target Upgrade</th>
                        <th class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($rows as $index => $row)
                        @php
                            $acc = $row['account'];
                            $searchStr = strtolower(($acc->name ?? '') . ' ' . $acc->tag . ' ' . $row['item_name']);
                        @endphp
                        <tr class="prio-row hover:bg-slate-50/90 transition-colors" data-search="{{ $searchStr }}">
                            {{-- Nomor --}}
                            <td class="px-4 py-3.5 text-center text-xs font-semibold text-slate-400 whitespace-nowrap">
                                {{ $index + 1 }}
                            </td>

                            {{-- Akun --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900">{{ $acc->name ?? $acc->tag }}</span>
                                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-slate-100 text-slate-600">
                                        TH {{ $acc->town_hall_level }}
                                    </span>
                                </div>
                                <div class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $acc->tag }}</div>
                            </td>

                            {{-- Bangunan --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $row['item_name'] }}</div>
                                @if ($row['th_max_level'])
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        Max TH {{ $acc->town_hall_level }}: Lvl {{ $row['th_max_level'] }}
                                    </div>
                                @endif
                            </td>

                            {{-- Level Saat Ini (Truncate ... + Hover Span Tooltip) --}}
                            <td class="px-4 py-3.5 max-w-[220px]">
                                <div class="relative group inline-flex items-center max-w-full">
                                    <span class="block truncate text-xs font-medium text-slate-700 cursor-help">
                                        {{ $row['current_text'] }}
                                    </span>

                                    {{-- Hover Span Tooltip --}}
                                    <span class="pointer-events-none invisible opacity-0 group-hover:visible group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-0 mb-2 z-30 w-max max-w-xs rounded-lg bg-slate-900 px-3 py-2 text-xs font-medium text-white shadow-lg whitespace-normal leading-relaxed">
                                        {{ $row['current_text'] }}
                                        <span class="absolute top-full left-4 border-4 border-transparent border-t-slate-900"></span>
                                    </span>
                                </div>
                            </td>

                            {{-- Form Ubah Target Level --}}
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <form method="POST"
                                      action="{{ route('upgrade-priorities.update', $row['id']) }}"
                                      class="inline-flex items-center justify-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <span class="text-xs font-medium text-slate-500">
                                        {{ $row['target_count'] }}x Lvl
                                    </span>
                                    <input type="number"
                                           name="target_level"
                                           value="{{ $row['target_level'] }}"
                                           min="1"
                                           max="{{ $row['th_max_level'] ?? 150 }}"
                                           class="w-14 rounded-lg border-slate-300 text-xs font-bold text-center text-slate-900 py-1 px-1.5 focus:ring-indigo-500 focus:border-indigo-500">
                                    <button type="submit"
                                            class="px-2.5 py-1 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 transition">
                                        Ubah
                                    </button>
                                </form>
                            </td>

                            {{-- Status Pill (1 baris rapi) --}}
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @if ($row['is_achieved'])
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                        ✓ Tercapai
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200/80">
                                        Kurang {{ $row['missing_levels'] }} lvl
                                    </span>
                                @endif
                            </td>

                            {{-- Hapus --}}
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <form method="POST"
                                      action="{{ route('upgrade-priorities.destroy', $row['id']) }}"
                                      onsubmit="return confirm('Hapus {{ $row['item_name'] }} dari catatan prioritas?')"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="text-xs font-semibold text-rose-600 hover:text-rose-800 hover:underline px-1.5 py-1">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">
                                Belum ada catatan prioritas upgrade. Pilih melalui tombol <strong>Detail & Prioritas</strong> di halaman <a href="{{ route('accounts.index') }}" class="font-semibold text-indigo-600 hover:underline">Daftar Akun</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function filterPriorityTable() {
        const keyword = (document.getElementById('priority-search')?.value || '').toLowerCase().trim();
        document.querySelectorAll('.prio-row').forEach(row => {
            const text = row.getAttribute('data-search') || '';
            row.style.display = (!keyword || text.includes(keyword)) ? '' : 'none';
        });
    }
</script>
@endsection