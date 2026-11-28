@extends('layouts.app')

@section('title', 'Perbandingan Mineral & Bangunan per TH')

@section('content')
<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400 mb-1">
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                Analisis Bobot War • Per Town Hall
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Perbandingan Mineral & Bangunan
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Bandingkan nilai mineral antar akun pada <strong>Town Hall yang sama</strong> untuk melihat apakah perbedaan berasal dari level bangunan atau perlu pembaruan data.
            </p>
        </div>

        {{-- Filter Status Akun --}}
        <form method="GET" action="{{ route('mineral-comparison.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="th" value="{{ $selectedTh }}">
            <select name="scope"
                    onchange="this.form.submit()"
                    class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="all" @selected($scope === 'all')>Semua Akun di TH Ini</option>
                <option value="roster" @selected($scope === 'roster')>Hanya Peserta Ikut War</option>
                <option value="needs_update" @selected($scope === 'needs_update')>
                    Perlu Update Mineral ({{ $needsUpdateTotal }})
                </option>
            </select>
        </form>
    </div>

    {{-- TAB PILIH TOWN HALL --}}
    @if ($availableThs->isNotEmpty())
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            @foreach ($availableThs as $th)
                <a href="{{ route('mineral-comparison.index', ['th' => $th, 'scope' => $scope]) }}"
                   class="shrink-0 rounded-xl px-4 py-2 text-xs sm:text-sm font-extrabold border transition
                   {{ (int) $selectedTh === (int) $th
                       ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs'
                       : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                    TH {{ $th }}
                </a>
            @endforeach
        </div>
    @endif

    @if ($accounts->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-6 py-12 text-center">
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Tidak Ada Akun pada Filter Ini</h2>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Pilih tab Town Hall lain atau ubah filter status di kanan atas.
            </p>
        </div>
    @else
        {{-- BANNER RINGKASAN KESERAGAMAN MINERAL PADA TH TERPILIH --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
            <div class="flex items-start sm:items-center gap-3.5">
                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $hasMineralDifference ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                        Status Mineral TH {{ $selectedTh }} ({{ $accounts->count() }} Akun)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        @if ($maxMineral === null)
                            Belum ada nilai mineral yang dimasukkan pada TH {{ $selectedTh }}. Klik <strong>Masukkan Mineral</strong> pada tabel di bawah.
                        @elseif ($hasMineralDifference)
                            Terdapat perbedaan nilai mineral pada TH {{ $selectedTh }} (Tertinggi: <strong class="text-amber-600 dark:text-amber-400">{{ number_format($maxMineral, 0, ',', '.') }}</strong> vs Terendah: <strong class="text-slate-700 dark:text-slate-200">{{ number_format($minMineral, 0, ',', '.') }}</strong>). Cek detail selisih bangunan di bawah.
                        @else
                            Semua akun yang sudah terisi pada TH {{ $selectedTh }} memiliki nilai mineral seragam (<strong class="text-emerald-600 dark:text-emerald-400">{{ number_format($maxMineral, 0, ',', '.') }}</strong>).
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- KARTU PERBANDINGAN LANGSUNG: AKUN 1 VS AKUN 2 --}}
        @if ($accounts->count() >= 2 && $account1 && $account2)
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-5 shadow-xs">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                            Bandingkan 2 Akun (TH {{ $selectedTh }})
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Pilih dua akun untuk melihat penyebab perbedaan mineral berdasarkan susunan bangunan & hero.
                        </p>
                    </div>

                    <form method="GET" action="{{ route('mineral-comparison.index') }}" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="th" value="{{ $selectedTh }}">
                        <input type="hidden" name="scope" value="{{ $scope }}">

                        <select name="acc1"
                                onchange="this.form.submit()"
                                class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-xs font-bold text-slate-900 dark:text-white">
                            @foreach ($accounts as $opt)
                                <option value="{{ $opt->id }}" @selected($account1->id === $opt->id)>
                                    Akun 1: {{ $opt->name }} ({{ $opt->formatted_mineral_ge }})
                                </option>
                            @endforeach
                        </select>

                        <span class="text-xs font-extrabold text-slate-400">VS</span>

                        <select name="acc2"
                                onchange="this.form.submit()"
                                class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-xs font-bold text-slate-900 dark:text-white">
                            @foreach ($accounts as $opt)
                                <option value="{{ $opt->id }}" @selected($account2->id === $opt->id)>
                                    Akun 2: {{ $opt->name }} ({{ $opt->formatted_mineral_ge }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>

                {{-- Ringkasan Angka Mineral Akun 1 vs Akun 2 --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ([['label' => 'Akun 1', 'acc' => $account1], ['label' => 'Akun 2', 'acc' => $account2]] as $side)
                        @php $a = $side['acc']; @endphp
                        <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 p-4 flex items-center justify-between gap-3">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                                    {{ $side['label'] }}
                                </span>
                                <div class="text-base font-extrabold text-slate-900 dark:text-white">
                                    {{ $a->name }}
                                    <span class="font-mono text-xs font-normal text-slate-400">{{ $a->tag }}</span>
                                </div>
                                <div class="mt-1 flex items-center gap-3 text-xs">
                                    <span>
                                        Mineral:
                                        <strong class="font-mono font-extrabold text-amber-600 dark:text-amber-400">
                                            {{ $a->formatted_mineral_ge }}
                                        </strong>
                                    </span>
                                    @if ($a->war_mineral_de)
                                        <span class="font-mono text-purple-600 dark:text-purple-400 font-bold">
                                            DE: {{ number_format($a->war_mineral_de, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <button type="button"
                                    onclick="MineralModal.open({{ $a->id }}, @js($a->name), @js($a->tag), '{{ $a->war_mineral_ge ?? '' }}', '{{ $a->war_mineral_de ?? '' }}')"
                                    class="shrink-0 rounded-xl {{ $a->war_mineral_ge === null ? 'bg-indigo-600 hover:bg-indigo-700 text-white' : 'bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-700' }} px-3 py-2 text-xs font-bold transition cursor-pointer">
                                {{ $a->war_mineral_ge === null ? 'Masukkan Mineral' : 'Perbarui Mineral' }}
                            </button>
                        </div>
                    @endforeach
                </div>

                {{-- Analisis Penyebab Perbedaan (Diff Bangunan & Hero) --}}
                @if ($sideBySideDiff)
                    @if ($sideBySideDiff['no_json_data'])
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-4 text-xs text-slate-600 dark:text-slate-300">
                            Salah satu akun belum memiliki data bangunan hasil <strong>Upload JSON</strong>, sehingga perbandingan level bangunan belum bisa ditampilkan.
                        </div>
                    @elseif ($sideBySideDiff['is_identical'])
                        <div class="rounded-xl bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-xs text-emerald-800 dark:text-emerald-200">
                            <strong>Susunan Bangunan & Hero 100% Identik:</strong> Kedua akun memiliki level bangunan yang sama persis. Jika nilai mineralnya masih berbeda, berarti salah satu akun belum diperbarui angkanya.
                        </div>
                    @else
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                    Penyebab Perbedaan: {{ count($sideBySideDiff['diffs']) }} Bangunan / Hero Berbeda
                                </h4>
                            </div>

                            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase text-slate-500 dark:text-slate-400">
                                        <tr>
                                            <th class="px-3.5 py-2.5 font-extrabold">Bangunan / Hero</th>
                                            <th class="px-3.5 py-2.5 font-extrabold">{{ $account1->name }}</th>
                                            <th class="px-3.5 py-2.5 font-extrabold">{{ $account2->name }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        @foreach ($sideBySideDiff['diffs'] as $d)
                                            <tr>
                                                <td class="px-3.5 py-2 font-bold text-slate-900 dark:text-white">
                                                    {{ $d['name'] }}
                                                </td>
                                                <td class="px-3.5 py-2 font-mono {{ $d['acc1_score'] > $d['acc2_score'] ? 'font-extrabold text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300' }}">
                                                    {{ $d['acc1_text'] }}
                                                </td>
                                                <td class="px-3.5 py-2 font-mono {{ $d['acc2_score'] > $d['acc1_score'] ? 'font-extrabold text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300' }}">
                                                    {{ $d['acc2_text'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        @endif

        {{-- TABEL SEMUA AKUN PADA TH TERPILIH + TOMBOL MASUKKAN / PERBARUI MINERAL --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                        Daftar Akun TH {{ $selectedTh }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Klik tombol <strong>Masukkan Mineral</strong> atau <strong>Perbarui Mineral</strong> di sebelah kanan untuk memperbarui angka akun terkait.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3 font-extrabold">Akun</th>
                            <th class="px-4 py-3 font-extrabold">Status War</th>
                            <th class="px-4 py-3 font-extrabold text-right">Mineral (Gold/Elixir)</th>
                            <th class="px-4 py-3 font-extrabold text-right">Dark Elixir</th>
                            <th class="px-4 py-3 font-extrabold">Perbandingan Bangunan vs #1</th>
                            <th class="px-4 py-3 font-extrabold text-right">Aksi Mineral</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($rowsWithDiff as $idx => $item)
                            @php $acc = $item['account']; @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-bold text-slate-900 dark:text-white">{{ $acc->name }}</span>
                                        @if ($acc->needs_mineral_update)
                                            <span class="inline-flex items-center rounded-md bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-700 px-2 py-0.5 text-[10px] font-extrabold">
                                                ⚠ Perlu Update
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-[11px] text-slate-400">{{ $acc->tag }}</div>
                                </td>

                                <td class="px-4 py-3.5">
                                    @if ($acc->is_war_roster)
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 px-2.5 py-1 text-[11px] font-extrabold">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Ikut War
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 px-2.5 py-1 text-[11px] font-semibold">
                                            Cadangan
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 text-right font-mono font-extrabold text-amber-600 dark:text-amber-400">
                                    {{ $acc->formatted_mineral_ge }}
                                </td>

                                <td class="px-4 py-3.5 text-right font-mono font-bold text-purple-600 dark:text-purple-400">
                                    {{ $acc->war_mineral_de !== null ? number_format($acc->war_mineral_de, 0, ',', '.') : '-' }}
                                </td>

                                <td class="px-4 py-3.5 text-xs">
                                    @if ($idx === 0)
                                        <span class="font-semibold text-indigo-600 dark:text-indigo-400">Acuan #1 TH {{ $selectedTh }}</span>
                                    @elseif ($item['total_items'] === 0)
                                        <span class="text-slate-400 italic">Belum ada data JSON</span>
                                    @elseif (empty($item['diffs']))
                                        <span class="font-semibold text-emerald-600 dark:text-emerald-400">✓ Bangunan sama dengan #1</span>
                                    @else
                                        <span class="font-semibold text-amber-700 dark:text-amber-300">
                                            {{ count($item['diffs']) }} item berbeda ({{ collect($item['diffs'])->take(2)->pluck('name')->implode(', ') }}{{ count($item['diffs']) > 2 ? ', ...' : '' }})
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 text-right">
                                    <button type="button"
                                            onclick="MineralModal.open({{ $acc->id }}, @js($acc->name), @js($acc->tag), '{{ $acc->war_mineral_ge ?? '' }}', '{{ $acc->war_mineral_de ?? '' }}')"
                                            class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition cursor-pointer
                                            {{ $acc->war_mineral_ge === null
                                                ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs'
                                                : ($acc->needs_mineral_update
                                                    ? 'bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-xs'
                                                    : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100') }}">
                                        <span>{{ $acc->war_mineral_ge === null ? 'Masukkan Mineral' : 'Perbarui Mineral' }}</span>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

{{-- MODAL KHUSUS MASUKKAN / PERBARUI MINERAL --}}
<div id="mineralInputModal"
     onclick="if(event.target === this) MineralModal.close()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4">
    <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <div>
                <h3 id="mineralModalTitle" class="text-base font-extrabold text-slate-900 dark:text-white">Masukkan Data Mineral</h3>
                <p id="mineralModalSub" class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-0.5"></p>
            </div>
            <button type="button" onclick="MineralModal.close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                ✕
            </button>
        </div>

        <form id="mineralModalForm" method="POST" action="" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Nominal Mineral Gold / Elixir *
                </label>
                <input id="mineralInputGe"
                       type="number"
                       step="1000"
                       name="war_mineral_ge"
                       placeholder="Contoh: 1000000"
                       required
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 font-mono text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Nominal Dark Elixir (Opsional)
                </label>
                <input id="mineralInputDe"
                       type="number"
                       step="10"
                       name="war_mineral_de"
                       placeholder="Contoh: 6400"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 font-mono text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="apply_to_twins" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Terapkan juga ke akun lain dengan susunan bangunan 100% identik</span>
            </label>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button"
                        onclick="MineralModal.close()"
                        class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 text-xs font-bold shadow-xs cursor-pointer">
                    Simpan Mineral
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const MineralModal = {
    open(accountId, name, tag, ge, de) {
        const modal = document.getElementById('mineralInputModal');
        const form = document.getElementById('mineralModalForm');
        const title = document.getElementById('mineralModalTitle');
        const sub = document.getElementById('mineralModalSub');
        const inputGe = document.getElementById('mineralInputGe');
        const inputDe = document.getElementById('mineralInputDe');

        form.action = `/accounts/${accountId}/update-mineral`;
        title.textContent = ge ? 'Perbarui Data Mineral' : 'Masukkan Data Mineral';
        sub.textContent = `${name} (${tag})`;
        inputGe.value = ge || '';
        inputDe.value = de || '';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => inputGe.focus(), 50);
    },
    close() {
        const modal = document.getElementById('mineralInputModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
};
</script>
@endsection