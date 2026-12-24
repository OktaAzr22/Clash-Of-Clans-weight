@extends('layouts.app')

@section('title', 'Syarat Roster & Klasifikasi Akun')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Syarat Roster & Klasifikasi Akun</h1>
            <p class="text-sm text-slate-500 mt-1">
                Atur minimal level <strong>bangunan pertahanan desa asal</strong> untuk kategori <strong>Roster</strong> dan <strong>Standar</strong> per Town Hall. Status akun diperbarui otomatis saat sync JSON maupun edit manual.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($summary['pursuing'] > 0)
                <form
                    method="POST"
                    action="{{ route('account-tiers.push-all-pursuing') }}"
                    onsubmit="return confirm('Kirim semua bangunan pertahanan yang kurang dari {{ $summary['pursuing'] }} akun yang sedang mengejar Roster ke Catatan Prioritas?');"
                >
                    @csrf
                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700 transition"
                    >
                        Kirim Semua Target Roster ({{ $summary['pursuing'] }} Akun) ke Catatan Prioritas
                    </button>
                </form>
            @endif

            <form method="POST" action="{{ route('account-tiers.recalculate') }}">
                @csrf
                <button
                    type="submit"
                    class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition"
                >
                    Evaluasi Ulang Semua Akun
                </button>
            </form>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($defenseDefinitionsCount === 0)
        <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Belum ada item yang terpetakan ke sub-kategori <strong>Pertahanan</strong> (<code>is_defense = true</code>). Pastikan pemetaan di halaman <strong>Klasifikasi Bangunan</strong> sudah diisi terlebih dahulu.
        </div>
    @endif

    {{-- Kartu Ringkasan --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <button type="button" data-quick-tab="all" data-quick-th="" class="text-left rounded-xl border border-slate-200 bg-white p-4 shadow-sm hover:border-slate-400 transition">
            <div class="text-xs text-slate-500">Total Akun</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ $summary['total'] }}</div>
        </button>

        <button type="button" data-quick-tab="pursuing" data-quick-th="" class="text-left rounded-xl border border-indigo-200 bg-indigo-50/70 p-4 shadow-sm hover:border-indigo-400 transition">
            <div class="text-xs font-medium text-indigo-700">Mengejar Roster</div>
            <div class="text-2xl font-bold text-indigo-800 mt-1">{{ $summary['pursuing'] }}</div>
        </button>

        <button type="button" data-quick-tab="roster" data-quick-th="" class="text-left rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 shadow-sm hover:border-emerald-400 transition">
            <div class="text-xs font-medium text-emerald-700">Roster</div>
            <div class="text-2xl font-bold text-emerald-800 mt-1">{{ $summary['roster'] }}</div>
        </button>

        <button type="button" data-quick-tab="standar" data-quick-th="" class="text-left rounded-xl border border-blue-200 bg-blue-50/70 p-4 shadow-sm hover:border-blue-400 transition">
            <div class="text-xs font-medium text-blue-700">Standar</div>
            <div class="text-2xl font-bold text-blue-800 mt-1">{{ $summary['standar'] }}</div>
        </button>

        <button type="button" data-quick-tab="prematur" data-quick-th="" class="text-left rounded-xl border border-amber-200 bg-amber-50/70 p-4 shadow-sm hover:border-amber-400 transition">
            <div class="text-xs font-medium text-amber-700">Prematur</div>
            <div class="text-2xl font-bold text-amber-800 mt-1">{{ $summary['prematur'] }}</div>
        </button>

        <button type="button" data-quick-tab="unset" data-quick-th="" class="text-left rounded-xl border border-slate-200 bg-slate-50 p-4 shadow-sm hover:border-slate-400 transition">
            <div class="text-xs text-slate-500">Belum Diatur</div>
            <div class="text-2xl font-bold text-slate-700 mt-1">{{ $summary['unset'] }}</div>
        </button>
    </div>

    {{-- Bagian 1: Rekap Pecahan per TH & Pengaturan Syarat Pertahanan --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Rekap Pecahan per TH --}}
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-3">
            <div>
                <h2 class="text-base font-semibold text-slate-800">1. Pecahan Akun per Town Hall</h2>
                <p class="text-xs text-slate-500 mt-0.5">Klik angka untuk memfilter daftar akun di bawah.</p>
            </div>

            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 uppercase text-slate-500">
                        <tr>
                            <th class="px-2.5 py-2 text-left">TH</th>
                            <th class="px-2 py-2 text-center">Total</th>
                            <th class="px-2 py-2 text-center text-emerald-700">Roster</th>
                            <th class="px-2 py-2 text-center text-blue-700">Standar</th>
                            <th class="px-2 py-2 text-center text-amber-700">Prematur</th>
                            <th class="px-2 py-2 text-center text-indigo-700">Kejar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($thBreakdown as $row)
                            <tr class="hover:bg-slate-50 {{ (int) $row['th'] === (int) $selectedTh ? 'bg-blue-50/40' : '' }}">
                                <td class="px-2.5 py-2 font-semibold text-slate-800">
                                    <a href="{{ route('account-tiers.index', ['th' => $row['th'], 'rule_tier' => $selectedTierTab]) }}" class="hover:text-blue-600 hover:underline">
                                        TH {{ $row['th'] }}
                                    </a>
                                </td>
                                <td class="px-2.5 py-2 text-center font-medium text-slate-700">{{ $row['total'] }}</td>
                                <td class="px-2.5 py-2 text-center">
                                    @if ($row['roster'] > 0)
                                        <button type="button" data-quick-tab="roster" data-quick-th="{{ $row['th'] }}" class="rounded bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800 hover:opacity-80">
                                            {{ $row['roster'] }}
                                        </button>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                                <td class="px-2.5 py-2 text-center">
                                    @if ($row['standar'] > 0)
                                        <button type="button" data-quick-tab="standar" data-quick-th="{{ $row['th'] }}" class="rounded bg-blue-100 px-2 py-0.5 font-semibold text-blue-800 hover:opacity-80">
                                            {{ $row['standar'] }}
                                        </button>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                                <td class="px-2.5 py-2 text-center">
                                    @if ($row['prematur'] > 0)
                                        <button type="button" data-quick-tab="prematur" data-quick-th="{{ $row['th'] }}" class="rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-800 hover:opacity-80">
                                            {{ $row['prematur'] }}
                                        </button>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                                <td class="px-2.5 py-2 text-center">
                                    @if ($row['pursuing'] > 0)
                                        <button type="button" data-quick-tab="pursuing" data-quick-th="{{ $row['th'] }}" class="rounded bg-indigo-100 px-2 py-0.5 font-semibold text-indigo-800 hover:opacity-80">
                                            {{ $row['pursuing'] }}
                                        </button>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-6 text-center text-slate-500">Belum ada data akun.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pengaturan Syarat Minimal Pertahanan per TH --}}
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">2. Syarat Minimal Pertahanan (TH {{ $selectedTh }})</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Semua unit bangunan yang tercantum wajib mencapai level minimal di bawah.
                    </p>
                </div>

                {{-- Pilih TH & Tab Roster / Standar --}}
                <div class="flex flex-wrap items-center gap-2">
                    <form method="GET" action="{{ route('account-tiers.index') }}" class="flex items-center gap-1.5">
                        <input type="hidden" name="rule_tier" value="{{ $selectedTierTab }}">
                        <select
                            name="th"
                            onchange="this.form.submit()"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800"
                        >
                            @foreach ($thLevels as $th)
                                <option value="{{ $th }}" @selected((int) $selectedTh === (int) $th)>TH {{ $th }}</option>
                            @endforeach
                        </select>
                    </form>

                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs">
                        <a
                            href="{{ route('account-tiers.index', ['th' => $selectedTh, 'rule_tier' => 'roster']) }}"
                            class="rounded-md px-3 py-1 font-semibold transition {{ $selectedTierTab === 'roster' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                        >
                            Syarat Roster
                        </a>
                        <a
                            href="{{ route('account-tiers.index', ['th' => $selectedTh, 'rule_tier' => 'standar']) }}"
                            class="rounded-md px-3 py-1 font-semibold transition {{ $selectedTierTab === 'standar' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                        >
                            Syarat Standar
                        </a>
                    </div>
                </div>
            </div>

            {{-- Form Tambah Syarat Bangunan Pertahanan + Tombol Salin dari Max Standard --}}
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-3">
                <form method="POST" action="{{ route('account-tiers.requirements.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                    @csrf
                    <input type="hidden" name="town_hall_level" value="{{ $selectedTh }}">
                    <input type="hidden" name="tier" value="{{ $selectedTierTab }}">

                    <div class="sm:col-span-6">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Bangunan Pertahanan</label>
                        <select
                            name="item_code"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none"
                        >
                            <option value="">-- Pilih pertahanan ({{ $availableDefenses->count() }} tersedia) --</option>
                            @foreach ($availableDefenses as $def)
                                <option value="{{ $def->item_code }}">{{ $def->item_name }} (#{{ $def->item_code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Minimal Level</label>
                        <input
                            type="number"
                            name="min_level"
                            min="1"
                            max="99"
                            value="1"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-center font-semibold text-slate-800 focus:border-blue-500 focus:outline-none"
                        >
                    </div>

                    <div class="sm:col-span-3">
                        <button
                            type="submit"
                            class="w-full rounded-lg {{ $selectedTierTab === 'roster' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-blue-600 hover:bg-blue-700' }} px-3 py-2 text-xs font-semibold text-white transition"
                        >
                            + Tambah Syarat
                        </button>
                    </div>
                </form>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/80 text-xs">
                    <span class="text-slate-500">
                        Ingin isi cepat dari patokan max TH {{ $selectedTh }}?
                    </span>
                    <form
                        method="POST"
                        action="{{ route('account-tiers.requirements.copy-max') }}"
                        onsubmit="return confirm('Salin semua bangunan pertahanan dari Standar Max TH {{ $selectedTh }} ke syarat {{ strtoupper($selectedTierTab) }}? Nilai yang sudah ada akan disesuaikan.');"
                    >
                        @csrf
                        <input type="hidden" name="town_hall_level" value="{{ $selectedTh }}">
                        <input type="hidden" name="tier" value="{{ $selectedTierTab }}">
                        <button
                            type="submit"
                            class="rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-100 transition"
                        >
                            Salin dari Standar Max TH {{ $selectedTh }}
                        </button>
                    </form>
                </div>
            </div>

            {{-- Daftar Syarat Terpasang --}}
            <div class="overflow-x-auto rounded-lg border border-slate-200 max-h-80 overflow-y-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 uppercase text-slate-500 sticky top-0">
                        <tr>
                            <th class="px-3 py-2 text-left">Bangunan Pertahanan</th>
                            <th class="px-3 py-2 text-center w-44">Wajib Minimal Level</th>
                            <th class="px-3 py-2 text-right w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($currentRules as $rule)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-medium text-slate-800">
                                    {{ $rule->item_name }}
                                    <span class="text-slate-400 font-normal ml-1">#{{ $rule->item_code }}</span>
                                </td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('account-tiers.requirements.update', $rule) }}" class="flex items-center justify-center gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <span class="text-slate-500">Lv</span>
                                        <input
                                            type="number"
                                            name="min_level"
                                            value="{{ $rule->min_level }}"
                                            min="1"
                                            max="99"
                                            required
                                            class="w-16 rounded border border-slate-300 px-2 py-1 text-center font-semibold text-slate-800"
                                        >
                                        <button
                                            type="submit"
                                            class="rounded bg-slate-800 px-2 py-1 text-[11px] font-medium text-white hover:bg-slate-900"
                                        >
                                            Simpan
                                        </button>
                                    </form>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <form
                                        method="POST"
                                        action="{{ route('account-tiers.requirements.destroy', $rule) }}"
                                        onsubmit="return confirm('Hapus {{ $rule->item_name }} dari syarat {{ strtoupper($selectedTierTab) }} TH {{ $selectedTh }}?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-medium text-rose-600 hover:text-rose-800 hover:underline">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-3 py-6 text-center text-slate-500">
                                    Belum ada syarat pertahanan untuk <strong>{{ strtoupper($selectedTierTab) }} TH {{ $selectedTh }}</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Bagian 2: Daftar Akun, Status & Kekurangan Bangunan --}}
    <div id="account-tier-list-section" class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4 scroll-mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-800">3. Daftar Akun, Progres Mengejar Roster & Kekurangan Pertahanan</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Tandai akun <strong>Prematur</strong> atau <strong>Standar</strong> dengan <strong>Kejar Roster</strong> untuk memantau progresnya, lalu kirim kekurangannya ke <strong>Catatan Prioritas</strong>.
                </p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-5">
                <input
                    type="text"
                    id="tier-account-search"
                    placeholder="Cari nama atau tag akun (pisah koma: gm 1, gm 8, rama 45)..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
            </div>

            <div class="md:col-span-3">
                <select
                    id="tier-th-filter"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none"
                >
                    <option value="">Semua Town Hall</option>
                    @foreach ($thLevels as $th)
                        <option value="{{ $th }}">TH {{ $th }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-4">
                <select
                    id="tier-status-filter"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none"
                >
                    <option value="all">Semua Kategori</option>
                    <option value="pursuing">Sedang Mengejar Roster ({{ $summary['pursuing'] }})</option>
                    <option value="roster">Roster ({{ $summary['roster'] }})</option>
                    <option value="standar">Standar ({{ $summary['standar'] }})</option>
                    <option value="prematur">Prematur ({{ $summary['prematur'] }})</option>
                    <option value="unset">Belum Diatur ({{ $summary['unset'] }})</option>
                </select>
            </div>
        </div>

        <div id="tier-visible-info" class="text-xs text-slate-500"></div>

        {{-- Tabel Daftar Akun --}}
        <div class="overflow-x-auto rounded-lg border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5 text-left">Akun</th>
                        <th class="px-3 py-2.5 text-center w-20">TH</th>
                        <th class="px-3 py-2.5 text-center w-40">Status Kategori</th>
                        <th class="px-3 py-2.5 text-center w-36">Kesiapan Roster</th>
                        <th class="px-3 py-2.5 text-left">Kekurangan Pertahanan</th>
                        <th class="px-3 py-2.5 text-right w-56">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($accounts as $acc)
                        @php
                            $info = $inspections[$acc->id];
                            $tier = $info['tier'];
                            $deficits = $info['roster_deficits'];
                            $searchText = strtolower($acc->name . ' ' . $acc->tag . ' ' . ltrim($acc->tag, '#'));
                        @endphp
                        <tr
                            data-tier-row
                            data-search="{{ $searchText }}"
                            data-th="{{ $acc->town_hall_level ?? '' }}"
                            data-tier="{{ $tier ?? 'unset' }}"
                            data-pursuing="{{ $acc->is_pursuing_roster ? '1' : '0' }}"
                            class="align-top hover:bg-slate-50/80 {{ $acc->is_pursuing_roster ? 'bg-indigo-50/30' : '' }}"
                        >
                            <td class="px-3 py-3">
                                <div class="font-semibold text-slate-800">{{ $acc->name }}</div>
                                <div class="text-xs text-slate-500">{{ $acc->tag }}</div>
                            </td>

                            <td class="px-3 py-3 text-center">
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
                                    TH {{ $acc->town_hall_level ?? '-' }}
                                </span>
                            </td>

                            <td class="px-3 py-3 text-center space-y-1">
                                @if ($tier === 'roster')
                                    <span class="inline-block rounded-full border border-emerald-200 bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                        Roster
                                    </span>
                                @elseif ($tier === 'standar')
                                    <span class="inline-block rounded-full border border-blue-200 bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-800">
                                        Standar
                                    </span>
                                @elseif ($tier === 'prematur')
                                    <span class="inline-block rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                        Prematur
                                    </span>
                                @else
                                    <span class="inline-block rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">
                                        Belum Diatur
                                    </span>
                                @endif

                                @if ($acc->is_pursuing_roster && $tier !== 'roster')
                                    <div>
                                        <span class="inline-block rounded-full border border-indigo-200 bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-800">
                                            Mengejar Roster
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <td class="px-3 py-3 text-center">
                                @if ($info['has_roster_rules'])
                                    <div class="text-xs font-bold text-slate-800">
                                        {{ $info['roster_passed_rules'] }}/{{ $info['roster_total_rules'] }} ({{ $info['roster_readiness_pct'] }}%)
                                    </div>
                                    <div class="w-full h-1.5 rounded-full bg-slate-200 mt-1 overflow-hidden">
                                        <div
                                            class="h-full rounded-full {{ $info['roster_readiness_pct'] === 100 ? 'bg-emerald-500' : 'bg-indigo-500' }}"
                                            style="width: {{ $info['roster_readiness_pct'] }}%"
                                        ></div>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            <td class="px-3 py-3 text-xs">
                                @if (!$info['has_roster_rules'] && !$info['has_standar_rules'])
                                    <span class="text-slate-400 italic">Aturan syarat pertahanan TH {{ $acc->town_hall_level }} belum diisi.</span>
                                @elseif ($tier === 'roster')
                                    <span class="text-emerald-700 font-medium">Semua syarat pertahanan Roster terpenuhi.</span>
                                @elseif (count($deficits) > 0)
                                    <div class="font-medium text-slate-700 mb-1">
                                        Kurang {{ count($deficits) }} jenis pertahanan menuju Roster:
                                    </div>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($deficits as $d)
                                            <span class="inline-flex items-center rounded bg-rose-50 border border-rose-200 px-2 py-0.5 text-[11px] text-rose-800">
                                                @if ($d['missing_building'])
                                                    {{ $d['item_name'] }} (Belum ada → min Lv {{ $d['target_level'] }})
                                                @else
                                                    {{ $d['item_name'] }} (Lv {{ $d['current_min_level'] }} → min Lv {{ $d['target_level'] }}, {{ $d['affected_units'] }}/{{ $d['total_units'] }} unit)
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-500">Syarat Roster belum diisi untuk TH ini.</span>
                                @endif
                            </td>

                            <td class="px-3 py-3 text-right space-y-1.5">
                                @if ($tier !== 'roster' && $info['has_roster_rules'])
                                    <form method="POST" action="{{ route('account-tiers.toggle-pursuing', $acc) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="w-full rounded-lg px-2.5 py-1.5 text-xs font-semibold transition {{ $acc->is_pursuing_roster ? 'border border-indigo-300 bg-indigo-100 text-indigo-800 hover:bg-indigo-200' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100' }}"
                                        >
                                            {{ $acc->is_pursuing_roster ? 'Lepas Kejar Roster' : '+ Kejar Roster' }}
                                        </button>
                                    </form>
                                @endif

                                @if (count($deficits) > 0)
                                    <form method="POST" action="{{ route('account-tiers.push-priorities', $acc) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="w-full rounded-lg bg-blue-600 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-blue-700 transition"
                                        >
                                            Kirim ke Catatan Prioritas
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = Array.from(document.querySelectorAll('[data-tier-row]'));
    const searchInput = document.getElementById('tier-account-search');
    const thSelect = document.getElementById('tier-th-filter');
    const statusSelect = document.getElementById('tier-status-filter');
    const infoEl = document.getElementById('tier-visible-info');

    function applyFilters() {
        const raw = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const tokens = raw
            ? raw.split(',').map(function (t) { return t.trim().replace(/^#+/, ''); }).filter(Boolean)
            : [];
        const thVal = thSelect ? thSelect.value : '';
        const statusVal = statusSelect ? statusSelect.value : 'all';

        let visible = 0;
        rows.forEach(function (row) {
            const text = row.dataset.search || '';
            const matchText = tokens.length === 0 || tokens.some(function (tok) { return text.includes(tok); });
            const matchTh = thVal === '' || row.dataset.th === thVal;

            let matchStatus = true;
            if (statusVal === 'pursuing') {
                matchStatus = row.dataset.pursuing === '1';
            } else if (statusVal !== 'all') {
                matchStatus = row.dataset.tier === statusVal;
            }

            const show = matchText && matchTh && matchStatus;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });

        if (infoEl) {
            infoEl.textContent = 'Menampilkan ' + visible + ' dari ' + rows.length + ' akun.';
        }
    }

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (thSelect) thSelect.addEventListener('change', applyFilters);
    if (statusSelect) statusSelect.addEventListener('change', applyFilters);

    document.querySelectorAll('[data-quick-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (statusSelect) statusSelect.value = btn.dataset.quickTab || 'all';
            if (thSelect) thSelect.value = btn.dataset.quickTh || '';
            if (searchInput) searchInput.value = '';
            applyFilters();
            const section = document.getElementById('account-tier-list-section');
            if (section) section.scrollIntoView({ behavior: 'smooth' });
        });
    });

    applyFilters();
});
</script>
@endsection