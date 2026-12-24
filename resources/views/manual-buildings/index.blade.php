@extends('layouts.app')

@section('title', 'Edit Level Bangunan Manual')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Level Bangunan Manual</h1>
            <p class="text-sm text-slate-500 mt-1">
                Ubah level atau jumlah bangunan per akun langsung dari web tanpa upload ulang JSON.
            </p>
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
            <p class="font-semibold mb-1">Periksa kembali input berikut:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Pencarian Akun --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <form
            method="GET"
            action="{{ route('manual-buildings.index') }}"
            class="flex flex-col sm:flex-row sm:items-end gap-3"
        >
            <div class="flex-1 relative" id="account-search-wrapper" data-base-url="{{ route('manual-buildings.index') }}">
                <label for="account-search-input" class="block text-sm font-medium text-slate-700 mb-1">
                    Cari Akun
                    <span class="font-normal text-slate-400">({{ $accountsCount }} akun tersedia)</span>
                </label>
                <input
                    type="text"
                    id="account-search-input"
                    name="q"
                    value="{{ $accountQuery }}"
                    autocomplete="off"
                    placeholder="Ketik nama akun atau tag (contoh: rama atau #LUQU0GJRP)..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >

                {{-- Dropdown saran instan saat mengetik --}}
                <div
                    id="account-suggestions"
                    class="hidden absolute left-0 right-0 z-30 mt-1 max-h-72 overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg divide-y divide-slate-100"
                ></div>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white hover:bg-blue-700 transition"
                >
                    Search
                </button>
                @if ($accountQuery !== '' || $selectedAccount)
                    <a
                        href="{{ route('manual-buildings.index') }}"
                        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 transition"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Hasil pencarian akun jika lebih dari 1 akun cocok --}}
        @if ($accountQuery !== '' && $matchedAccounts->count() > 1)
            <div class="mt-4 pt-4 border-t border-slate-100">
                <p class="text-xs font-medium text-slate-500 mb-2">
                    @if ($selectedAccount)
                        Akun lain yang cocok dengan "{{ $accountQuery }}" ({{ $matchedAccounts->count() }} akun):
                    @else
                        Ditemukan {{ $matchedAccounts->count() }} akun untuk "{{ $accountQuery }}". Pilih salah satu:
                    @endif
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    @foreach ($matchedAccounts as $acc)
                        @php $isActive = $selectedAccount && $selectedAccount->id === $acc->id; @endphp
                        <a
                            href="{{ route('manual-buildings.index', ['account_id' => $acc->id, 'q' => $accountQuery]) }}"
                            class="flex items-center justify-between rounded-lg border px-3 py-2 text-sm transition {{ $isActive ? 'border-blue-500 bg-blue-50 text-blue-800 font-semibold' : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-blue-400 hover:bg-blue-50/60' }}"
                        >
                            <div class="min-w-0">
                                <div class="truncate">{{ $acc->name }}</div>
                                <div class="text-xs font-normal text-slate-500">{{ $acc->tag }}</div>
                            </div>
                            <span class="ml-2 shrink-0 rounded bg-white border border-slate-200 px-2 py-0.5 text-xs font-medium text-slate-700">
                                TH {{ $acc->town_hall_level ?? '-' }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @elseif ($accountQuery !== '' && $matchedAccounts->isEmpty() && !$selectedAccount)
            <div class="mt-4 pt-4 border-t border-slate-100 text-sm text-amber-700">
                Tidak ada akun yang cocok dengan <strong>"{{ $accountQuery }}"</strong>. Coba kata kunci nama atau potongan tag lain.
            </div>
        @endif

        @if ($selectedAccount)
            <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-600">
                <span>Akun: <strong class="text-slate-800">{{ $selectedAccount->name }}</strong></span>
                <span>Tag: <code class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-700">{{ $selectedAccount->tag }}</code></span>
                <span>Town Hall: <strong class="text-slate-800">TH {{ $selectedAccount->town_hall_level ?? '-' }}</strong></span>
                <span>Jumlah jenis bangunan: <strong class="text-slate-800">{{ $items->count() }}</strong></span>
                <span class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded px-2 py-0.5">
                    Perubahan manual mereset data_hash akun (upload JSON baru nanti tetap akan menimpa sesuai isi JSON).
                </span>
            </div>
        @endif
    </div>

    @if ($selectedAccount)
        {{-- Kolom Search Bangunan (filter cepat & sticky saat scroll) --}}
        <div class="sticky top-2 z-20 bg-white/95 backdrop-blur rounded-xl border border-slate-200 shadow-sm p-4">
            <form id="building-search-form" class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <div class="flex-1">
                    <label for="building-search" class="sr-only">Cari bangunan</label>
                    <input
                        type="text"
                        id="building-search"
                        value="{{ $buildingQuery }}"
                        autocomplete="off"
                        placeholder="Cari nama bangunan atau item code (contoh: Cannon, Inferno, 1000015)..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 transition"
                    >
                        Search
                    </button>
                    <button
                        type="button"
                        id="building-search-clear"
                        class="hidden rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 transition"
                    >
                        Reset
                    </button>
                </div>
            </form>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <span id="building-match-count">Menampilkan {{ $items->count() }} dari {{ $items->count() }} bangunan</span>
                <span>Ubah level lalu klik <strong>Simpan</strong> di tiap kartu. Baris dengan level sama otomatis digabung.</span>
            </div>
        </div>

        {{-- Daftar Bangunan --}}
        <div id="building-list" class="space-y-4">
            @forelse ($items as $item)
                @php
                    $rows = $parsedLevelsByItem[$item->id] ?? [['lvl' => 1, 'count' => 1]];
                @endphp
                <div
                    id="item-{{ $item->id }}"
                    data-building-card
                    data-search="{{ strtolower($item->item_name . ' ' . $item->item_code) }}"
                    class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 scroll-mt-32"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3 pb-3 mb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-semibold text-slate-800">
                                {{ $item->item_name }}
                                <span class="text-xs font-normal text-slate-400 ml-1">#{{ $item->item_code }}</span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Total: <strong class="text-slate-700">{{ $item->total_count }}</strong>
                                • Max Lv: <strong class="text-slate-700">{{ $item->max_level ?? '-' }}</strong>
                                @if ((int) $item->item_code === 1000001)
                                    <span class="ml-1 rounded bg-blue-50 border border-blue-200 px-1.5 py-0.5 text-blue-700">
                                        Otomatis update TH akun
                                    </span>
                                @endif
                            </p>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('manual-buildings.items.destroy', [$selectedAccount, $item]) }}"
                            data-confirm="Hapus {{ $item->item_name }} dari akun {{ $selectedAccount->name }}?"
                            onsubmit="return confirm(this.dataset.confirm);"
                        >
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="q" value="{{ $accountQuery }}">
                            <input type="hidden" name="building_q" value="{{ $buildingQuery }}" data-sync-building-q>
                            <button
                                type="submit"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 transition"
                            >
                                Hapus Bangunan
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('manual-buildings.items.update', [$selectedAccount, $item]) }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="q" value="{{ $accountQuery }}">
                        <input type="hidden" name="building_q" value="{{ $buildingQuery }}" data-sync-building-q>

                        <div class="space-y-2" data-rows-container data-next-index="{{ count($rows) }}">
                            @foreach ($rows as $idx => $row)
                                <div class="grid grid-cols-12 gap-2 items-center rounded-lg bg-slate-50 p-2.5 border border-slate-200" data-level-row>
                                    <div class="col-span-5 sm:col-span-4 flex items-center gap-1.5">
                                        <span class="text-xs font-medium text-slate-500 w-7">Lv</span>
                                        <button
                                            type="button"
                                            data-step-btn="-1"
                                            class="h-8 w-8 rounded-md border border-slate-300 bg-white text-slate-700 text-sm font-bold hover:bg-slate-100"
                                            title="Kurangi 1 level"
                                        >
                                            −
                                        </button>
                                        <input
                                            type="number"
                                            name="levels[{{ $idx }}][lvl]"
                                            value="{{ $row['lvl'] ?? 1 }}"
                                            min="0"
                                            max="99"
                                            required
                                            data-lvl-input
                                            class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-center text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                                        >
                                        <button
                                            type="button"
                                            data-step-btn="1"
                                            class="h-8 w-8 rounded-md border border-slate-300 bg-white text-slate-700 text-sm font-bold hover:bg-slate-100"
                                            title="Tambah 1 level"
                                        >
                                            +
                                        </button>
                                    </div>

                                    <div class="col-span-4 sm:col-span-3 flex items-center gap-1.5">
                                        <span class="text-xs font-medium text-slate-500">Jml</span>
                                        <input
                                            type="number"
                                            name="levels[{{ $idx }}][count]"
                                            value="{{ $row['count'] ?? 1 }}"
                                            min="1"
                                            max="500"
                                            required
                                            class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-center text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                                        >
                                    </div>

                                    <div class="col-span-3 sm:col-span-3 flex items-center gap-2">
                                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                            <input
                                                type="checkbox"
                                                name="levels[{{ $idx }}][gear_up]"
                                                value="1"
                                                @checked(!empty($row['gear_up']))
                                                class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                            >
                                            <span>Gear Up</span>
                                        </label>

                                        @if (!empty($row['upgrading_timer']))
                                            <input type="hidden" name="levels[{{ $idx }}][upgrading_timer]" value="{{ (int) $row['upgrading_timer'] }}">
                                            <span class="hidden md:inline-block rounded bg-amber-100 px-1.5 py-0.5 text-[11px] text-amber-800" title="Timer upgrade aktif tetap dipertahankan">
                                                Timer
                                            </span>
                                        @endif
                                    </div>

                                    <div class="col-span-12 sm:col-span-2 flex justify-end">
                                        <button
                                            type="button"
                                            data-remove-row
                                            class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-600 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700 transition"
                                        >
                                            Hapus baris
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <button
                                type="button"
                                data-add-row
                                class="rounded-lg border border-dashed border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:border-blue-400 hover:text-blue-700 transition"
                            >
                                + Tambah baris level
                            </button>

                            <button
                                type="submit"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 transition"
                            >
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada data bangunan pada akun ini. Gunakan form <strong>Tambah Bangunan Baru</strong> di bawah atau sync lewat JSON terlebih dahulu.
                </div>
            @endforelse

            <div
                id="building-empty-search"
                class="hidden bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500"
            >
                Tidak ada bangunan yang cocok dengan kata kunci pencarian tersebut.
            </div>
        </div>

        {{-- Tambah Bangunan Baru --}}
        @if ($availableDefinitions->isNotEmpty())
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <h2 class="text-base font-semibold text-slate-800 mb-3">Tambah Bangunan Baru ke Akun Ini</h2>
                <form method="POST" action="{{ route('manual-buildings.items.store', $selectedAccount) }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    @csrf
                    <input type="hidden" name="q" value="{{ $accountQuery }}">
                    <div class="md:col-span-5">
                        <label for="new_item_code" class="block text-xs font-medium text-slate-600 mb-1">Bangunan</label>
                        <select
                            id="new_item_code"
                            name="item_code"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                            <option value="">-- Pilih bangunan --</option>
                            @foreach ($availableDefinitions as $def)
                                @php $minTh = $minThMap[$def->item_code] ?? null; @endphp
                                <option value="{{ $def->item_code }}">
                                    {{ $def->item_name }} (#{{ $def->item_code }})@if($minTh) — TH {{ $minTh }}+@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label for="new_lvl" class="block text-xs font-medium text-slate-600 mb-1">Level</label>
                        <input
                            id="new_lvl"
                            type="number"
                            name="lvl"
                            min="0"
                            max="99"
                            value="1"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>
                    <div class="md:col-span-2">
                        <label for="new_count" class="block text-xs font-medium text-slate-600 mb-1">Jumlah</label>
                        <input
                            id="new_count"
                            type="number"
                            name="count"
                            min="1"
                            max="500"
                            value="1"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>
                    <div class="md:col-span-1 flex items-center h-9">
                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="gear_up" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span>Gear Up</span>
                        </label>
                    </div>
                    <div class="md:col-span-2">
                        <button
                            type="submit"
                            class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 transition"
                        >
                            + Tambahkan
                        </button>
                    </div>
                </form>
            </div>
        @endif
    @elseif ($accountQuery === '')
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Ketik nama atau tag akun di kolom <strong>Cari Akun</strong> di atas, lalu tekan <strong>Search</strong> atau pilih dari saran yang muncul.
        </div>
    @endif
</div>

<script type="application/json" id="accounts-data">@json($accountsPayload)</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Pencarian cepat akun + saran dropdown instan
    const accountWrapper = document.getElementById('account-search-wrapper');
    const accountInput = document.getElementById('account-search-input');
    const suggestionsBox = document.getElementById('account-suggestions');
    const accountsDataEl = document.getElementById('accounts-data');

    if (accountWrapper && accountInput && suggestionsBox && accountsDataEl) {
        const baseUrl = accountWrapper.dataset.baseUrl || '/manual-buildings';
        let allAccounts = [];
        try {
            allAccounts = JSON.parse(accountsDataEl.textContent || '[]');
        } catch (e) {
            allAccounts = [];
        }

        function hideSuggestions() {
            suggestionsBox.classList.add('hidden');
            suggestionsBox.innerHTML = '';
        }

        function renderSuggestions() {
            const raw = accountInput.value.trim();
            if (raw === '') {
                hideSuggestions();
                return;
            }

            const needleName = raw.toLowerCase();
            const needleTag = raw.replace(/\s+/g, '').replace(/^#+/, '').toUpperCase();

            const matches = allAccounts.filter(function (acc) {
                const nameOk = String(acc.name || '').toLowerCase().includes(needleName);
                const tagNorm = String(acc.tag || '').replace(/^#+/, '').toUpperCase();
                const tagOk = needleTag !== '' && tagNorm.includes(needleTag);
                return nameOk || tagOk;
            }).slice(0, 10);

            suggestionsBox.innerHTML = '';

            if (matches.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'px-3.5 py-2.5 text-xs text-slate-500';
                empty.textContent = 'Tidak ada akun yang cocok.';
                suggestionsBox.appendChild(empty);
                suggestionsBox.classList.remove('hidden');
                return;
            }

            matches.forEach(function (acc) {
                const link = document.createElement('a');
                link.href = baseUrl + '?account_id=' + encodeURIComponent(acc.id) + '&q=' + encodeURIComponent(raw);
                link.className = 'flex items-center justify-between px-3.5 py-2.5 text-sm hover:bg-blue-50 transition';

                const left = document.createElement('div');
                left.className = 'min-w-0';

                const nameEl = document.createElement('div');
                nameEl.className = 'font-medium text-slate-800 truncate';
                nameEl.textContent = acc.name;

                const tagEl = document.createElement('div');
                tagEl.className = 'text-xs text-slate-500';
                tagEl.textContent = acc.tag;

                left.appendChild(nameEl);
                left.appendChild(tagEl);

                const badge = document.createElement('span');
                badge.className = 'ml-2 shrink-0 rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600';
                badge.textContent = 'TH ' + (acc.th !== null && acc.th !== undefined ? acc.th : '-');

                link.appendChild(left);
                link.appendChild(badge);
                suggestionsBox.appendChild(link);
            });

            suggestionsBox.classList.remove('hidden');
        }

        accountInput.addEventListener('input', renderSuggestions);
        accountInput.addEventListener('focus', function () {
            if (accountInput.value.trim() !== '') {
                renderSuggestions();
            }
        });
        accountInput.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                hideSuggestions();
            }
        });
        document.addEventListener('click', function (event) {
            if (!accountWrapper.contains(event.target)) {
                hideSuggestions();
            }
        });
    }

    // 2. Pencarian cepat daftar bangunan (live filter + tersimpan setelah Simpan)
    const buildingForm = document.getElementById('building-search-form');
    const buildingInput = document.getElementById('building-search');
    const buildingClearBtn = document.getElementById('building-search-clear');
    const matchCountEl = document.getElementById('building-match-count');
    const emptySearchEl = document.getElementById('building-empty-search');
    const cards = Array.from(document.querySelectorAll('[data-building-card]'));
    const syncInputs = Array.from(document.querySelectorAll('[data-sync-building-q]'));

    function filterBuildings(updateUrl) {
        if (!buildingInput) return;

        const raw = buildingInput.value.trim();
        const keyword = raw.toLowerCase();
        let visible = 0;

        cards.forEach(function (card) {
            const text = card.dataset.search || '';
            const show = keyword === '' || text.includes(keyword);
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (matchCountEl) {
            matchCountEl.textContent = 'Menampilkan ' + visible + ' dari ' + cards.length + ' bangunan';
        }

        if (emptySearchEl) {
            const showEmpty = cards.length > 0 && visible === 0;
            emptySearchEl.classList.toggle('hidden', !showEmpty);
        }

        if (buildingClearBtn) {
            buildingClearBtn.classList.toggle('hidden', raw === '');
        }

        syncInputs.forEach(function (el) {
            el.value = raw;
        });

        if (updateUrl) {
            try {
                const url = new URL(window.location.href);
                if (raw !== '') {
                    url.searchParams.set('building_q', raw);
                } else {
                    url.searchParams.delete('building_q');
                }
                window.history.replaceState({}, '', url);
            } catch (e) {
                // Abaikan jika browser tidak mendukung URL API
            }
        }
    }

    if (buildingInput) {
        filterBuildings(false);
        buildingInput.addEventListener('input', function () {
            filterBuildings(true);
        });
    }

    if (buildingForm) {
        buildingForm.addEventListener('submit', function (event) {
            event.preventDefault();
            filterBuildings(true);
        });
    }

    if (buildingClearBtn && buildingInput) {
        buildingClearBtn.addEventListener('click', function () {
            buildingInput.value = '';
            filterBuildings(true);
            buildingInput.focus();
        });
    }

    // 3. Delegasi klik untuk tombol -1 / +1, tambah baris, hapus baris
    document.addEventListener('click', function (event) {
        const stepBtn = event.target.closest('[data-step-btn]');
        if (stepBtn) {
            const row = stepBtn.closest('[data-level-row]');
            const input = row ? row.querySelector('[data-lvl-input]') : null;
            if (input) {
                const delta = parseInt(stepBtn.dataset.stepBtn, 10) || 0;
                const current = parseInt(input.value, 10) || 0;
                const next = Math.min(99, Math.max(0, current + delta));
                input.value = next;
            }
            return;
        }

        const addBtn = event.target.closest('[data-add-row]');
        if (addBtn) {
            const form = addBtn.closest('form');
            const container = form ? form.querySelector('[data-rows-container]') : null;
            if (!container) return;

            const idx = parseInt(container.dataset.nextIndex || '0', 10);
            container.dataset.nextIndex = String(idx + 1);

            const row = document.createElement('div');
            row.className = 'grid grid-cols-12 gap-2 items-center rounded-lg bg-slate-50 p-2.5 border border-slate-200';
            row.setAttribute('data-level-row', '');
            row.innerHTML = `
                <div class="col-span-5 sm:col-span-4 flex items-center gap-1.5">
                    <span class="text-xs font-medium text-slate-500 w-7">Lv</span>
                    <button type="button" data-step-btn="-1" class="h-8 w-8 rounded-md border border-slate-300 bg-white text-slate-700 text-sm font-bold hover:bg-slate-100" title="Kurangi 1 level">−</button>
                    <input type="number" name="levels[${idx}][lvl]" value="1" min="0" max="99" required data-lvl-input class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-center text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <button type="button" data-step-btn="1" class="h-8 w-8 rounded-md border border-slate-300 bg-white text-slate-700 text-sm font-bold hover:bg-slate-100" title="Tambah 1 level">+</button>
                </div>
                <div class="col-span-4 sm:col-span-3 flex items-center gap-1.5">
                    <span class="text-xs font-medium text-slate-500">Jml</span>
                    <input type="number" name="levels[${idx}][count]" value="1" min="1" max="500" required class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-center text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div class="col-span-3 sm:col-span-3 flex items-center gap-2">
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="levels[${idx}][gear_up]" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Gear Up</span>
                    </label>
                </div>
                <div class="col-span-12 sm:col-span-2 flex justify-end">
                    <button type="button" data-remove-row class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-600 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700 transition">Hapus baris</button>
                </div>
            `;
            container.appendChild(row);
            return;
        }

        const removeBtn = event.target.closest('[data-remove-row]');
        if (removeBtn) {
            const container = removeBtn.closest('[data-rows-container]');
            const row = removeBtn.closest('[data-level-row]');
            if (!container || !row) return;

            if (container.querySelectorAll('[data-level-row]').length <= 1) {
                alert('Minimal harus ada 1 baris level. Untuk menghapus seluruh bangunan dari akun, gunakan tombol "Hapus Bangunan".');
                return;
            }
            row.remove();
        }
    });
});
</script>
@endsection