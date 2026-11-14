@extends('layouts.app')

@section('content')


<div class="space-y-6">
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Analisis Benchmark TH {{ $selectedTh }}</h2>
        <p class="text-sm text-slate-500 mt-1">
            Sampel level tertinggi diambil dari akun terbaik di TH {{ $selectedTh }} sebagai acuan rekomendasi upgrade.
        </p>
    </div>

    <div class="flex items-center gap-2">
        {{-- Tombol Export PDF --}}
        <a 
            href="{{ route('clashers.th-analysis.export-pdf', ['th' => $selectedTh]) }}" 
            class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-xl text-xs font-bold transition shadow-sm"
        >
            <i class="fa-solid fa-file-pdf text-sm"></i>
            Export PDF (TH {{ $selectedTh }})
        </a>

        {{-- Dropdown Filter TH --}}
        <form method="GET" action="{{ route('clashers.active-accounts') }}" class="flex items-center gap-2">
          <select name="th" onchange="this.form.submit()" class="rounded-xl border-slate-300 text-xs font-bold text-blue-600 focus:ring-blue-500 shadow-sm py-2">
              <option value="">Semua TH</option>
              @foreach($thSummary as $summary)
                  <option value="{{ $summary->town_hall }}" @selected($selectedTh == $summary->town_hall)>
                      TH {{ $summary->town_hall }} ({{ $summary->total }})
                  </option>
              @endforeach
          </select>
        </form>
    </div>

</div>

    {{-- TABEL BENCHMARK (Hanya Muncul Jika TH Dipilih) --}}
    @if($selectedTh && $buildingBenchmarks->isNotEmpty())
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-square-poll-vertical text-blue-600"></i>
                    Sampel Level Disarankan (TH {{ $selectedTh }})
                </h3>
                <span class="text-xs text-slate-500">1 Jenis Bangunan = 1 Baris Sampel Tertinggi</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-100/70 text-slate-600 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-3">Nama Bangunan</th>
                            <th class="px-6 py-3 text-center">Kategori</th>
                            <th class="px-6 py-3 text-center">Level Disarankan</th>
                            <th class="px-6 py-3 text-left">Sampel Dari Akun</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($buildingBenchmarks as $info)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-3 font-medium text-slate-800">{{ $info['building_name'] }}</td>
                                <td class="px-6 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $info['is_priority'] ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $info['is_priority'] ? 'Priority' : 'Non-Priority' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-center font-extrabold text-blue-600">Lvl {{ $info['suggested_level'] }}</td>
                                <td class="px-6 py-3 text-slate-700 text-xs"><i class="fa-solid fa-user text-slate-400 mr-1"></i> {{ $info['sample_from'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Grid List Akun --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($clashers as $clasher)
            <div 
                class="btn-open-detail bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md hover:border-blue-300 transition cursor-pointer flex flex-col justify-between"
                data-url="{{ route('clashers.detail-modal', $clasher->id) }}"
                data-modal-target="clasherDetailModal"
            >
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-blue-100 text-blue-700 text-xs font-bold">
                            TH {{ $clasher->town_hall }}
                        </span>
                        <span class="text-xs font-mono text-slate-400">{{ $clasher->tag }}</span>
                    </div>

                    <h3 class="text-lg font-bold text-slate-800">{{ $clasher->name }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Clan: <span class="font-semibold text-slate-700">{{ $clasher->clan_name ?? 'Tanpa Clan' }}</span></p>

                    <div class="grid grid-cols-4 gap-2 my-4 bg-slate-50 p-2.5 rounded-xl text-center text-xs">
                        <div><span class="block text-slate-400">King</span><span class="font-bold text-slate-700">Bk {{ $clasher->king ?? 0 }}</span></div>
                        <div><span class="block text-slate-400">Queen</span><span class="font-bold text-slate-700">Aq {{ $clasher->queen ?? 0 }}</span></div>
                        <div><span class="block text-slate-400">Warden</span><span class="font-bold text-slate-700">Gw {{ $clasher->warden ?? 0 }}</span></div>
                        <div><span class="block text-slate-400">RC</span><span class="font-bold text-slate-700">Rc {{ $clasher->champion ?? 0 }}</span></div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
                    <span class="text-slate-400">Profile: <strong>{{ $clasher->clasher_buildings_count > 0 ? 'Sudah Diisi' : 'Belum Diisi' }}</strong></span>
                    <span class="text-blue-600 font-semibold flex items-center gap-1">Lihat Detail <i class="fa-solid fa-chevron-right text-[10px]"></i></span>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                Belum ada akun aktif terdaftar {{ $selectedTh ? "untuk TH {$selectedTh}" : '' }}.
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $clashers->links() }}</div>
</div>

{{-- Modal Detail Clasher --}}
<x-modal id="clasherDetailModal" title="Detail Akun & Evaluasi Bangunan" size="xl">
    <div id="modalDetailContent" class="py-4">
        <div class="flex flex-col items-center justify-center py-10">
            <i class="fa-solid fa-spinner fa-spin text-3xl text-blue-600 mb-3"></i>
            <p class="text-sm text-slate-500">Memuat data detail akun...</p>
        </div>
    </div>
</x-modal>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const detailButtons = document.querySelectorAll('.btn-open-detail');
    const modalContent = document.getElementById('modalDetailContent');

    detailButtons.forEach(card => {
        card.addEventListener('click', function () {
            const url = this.getAttribute('data-url');
            modalContent.innerHTML = `
                <div class="flex flex-col items-center justify-center py-10">
                    <i class="fa-solid fa-spinner fa-spin text-3xl text-blue-600 mb-3"></i>
                    <p class="text-sm text-slate-500">Memuat data detail akun...</p>
                </div>
            `;
            fetch(url).then(r => r.text()).then(html => modalContent.innerHTML = html);
        });
    });
});
</script>
@endsection