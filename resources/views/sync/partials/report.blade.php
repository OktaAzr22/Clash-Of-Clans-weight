<div class="pt-5 border-t border-slate-200">
    <div class="flex items-center justify-between gap-2 mb-4">
        <h3 class="text-base font-bold text-slate-900">Hasil Sinkronisasi File JSON</h3>
        @if (!empty($fileName))
            <span class="font-mono text-xs bg-slate-100 text-slate-600 px-2.5 py-1 rounded-md border border-slate-200">
                {{ $fileName }}
            </span>
        @endif
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
        <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            <div class="text-xs text-slate-500 font-semibold">Total di File</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $syncReport['summary']['total_in_file'] ?? 0 }}</div>
        </div>
        <div class="bg-emerald-50 p-3.5 rounded-xl border border-emerald-200">
            <div class="text-xs text-emerald-700 font-semibold">Diperbarui (Sync)</div>
            <div class="text-2xl font-extrabold text-emerald-800 mt-0.5">{{ $syncReport['summary']['updated'] ?? 0 }}</div>
        </div>
        <div class="bg-sky-50 p-3.5 rounded-xl border border-sky-200">
            <div class="text-xs text-sky-700 font-semibold">Sudah Terbaru</div>
            <div class="text-2xl font-extrabold text-sky-800 mt-0.5">{{ $syncReport['summary']['unchanged'] ?? 0 }}</div>
        </div>
        <div class="bg-rose-50 p-3.5 rounded-xl border border-rose-200">
            <div class="text-xs text-rose-700 font-semibold">Belum Ada di DB</div>
            <div class="text-2xl font-extrabold text-rose-800 mt-0.5">{{ $syncReport['summary']['not_registered'] ?? 0 }}</div>
        </div>
    </div>

    <div class="space-y-2.5">
        @forelse ($syncReport['results'] ?? [] as $row)
            <div class="p-3.5 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3
                {{ $row['status'] === 'NOT_REGISTERED' ? 'bg-rose-50/70 border-rose-200' : ($row['status'] === 'UPDATED' ? 'bg-emerald-50/70 border-emerald-200' : 'bg-slate-50 border-slate-200') }}">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono font-bold text-sm text-slate-900">{{ $row['tag'] }}</span>
                        @if ($row['status'] === 'NOT_REGISTERED')
                            <span class="bg-rose-100 text-rose-800 text-xs font-bold px-2 py-0.5 rounded-full">Belum Ada di DB</span>
                        @elseif ($row['status'] === 'UPDATED')
                            <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2 py-0.5 rounded-full">Updated</span>
                        @else
                            <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-0.5 rounded-full">Sama (Unchanged)</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-700 mt-1">{{ $row['message'] }}</p>
                </div>

                @if ($row['status'] === 'NOT_REGISTERED')
                    <a href="{{ route('accounts.create', ['tag' => $row['tag']]) }}"
                       class="shrink-0 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg text-center transition">
                        + Daftarkan Tag Ini
                    </a>
                @elseif (!empty($row['account_id']))
                    <a href="{{ route('accounts.show', $row['account_id']) }}"
                       class="shrink-0 bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 text-xs font-semibold px-3 py-1.5 rounded-lg text-center transition">
                        Lihat Detail
                    </a>
                @endif
            </div>
        @empty
            <div class="text-center text-xs text-slate-500 py-6 bg-slate-50 rounded-xl border border-slate-200">
                Tidak ada data akun yang ditemukan di dalam file JSON tersebut.
            </div>
        @endforelse
    </div>
</div>