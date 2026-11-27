<div>
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div class="flex items-center gap-2 flex-wrap">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Hasil Sinkronisasi File JSON</h3>
            @if (!empty($fileName))
                <span class="font-mono text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700">
                    {{ $fileName }}
                </span>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <button type="button"
                    id="syncJsonResyncBtn"
                    onclick="SyncJsonModal.resyncLastFile()"
                    class="bg-indigo-50 dark:bg-indigo-950/70 hover:bg-indigo-100 dark:hover:bg-indigo-900/70 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 text-xs font-bold px-3 py-1.5 rounded-lg transition">
                Sync Ulang File Ini
            </button>
            <button type="button"
                    onclick="SyncJsonModal.resetToUpload()"
                    class="bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                Upload File Lain
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
        <div class="bg-slate-50 dark:bg-slate-800/70 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700">
            <div class="text-xs text-slate-500 dark:text-slate-400 font-semibold">Total di File</div>
            <div class="text-2xl font-extrabold text-slate-900 dark:text-white mt-0.5">{{ $syncReport['summary']['total_in_file'] ?? 0 }}</div>
        </div>
        <div class="bg-emerald-50 dark:bg-emerald-950/50 p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800">
            <div class="text-xs text-emerald-700 dark:text-emerald-300 font-semibold">Diperbarui (Sync)</div>
            <div class="text-2xl font-extrabold text-emerald-800 dark:text-emerald-200 mt-0.5">{{ $syncReport['summary']['updated'] ?? 0 }}</div>
        </div>
        <div class="bg-sky-50 dark:bg-sky-950/50 p-3.5 rounded-xl border border-sky-200 dark:border-sky-800">
            <div class="text-xs text-sky-700 dark:text-sky-300 font-semibold">Sudah Terbaru</div>
            <div class="text-2xl font-extrabold text-sky-800 dark:text-sky-200 mt-0.5">{{ $syncReport['summary']['unchanged'] ?? 0 }}</div>
        </div>
        <div class="bg-rose-50 dark:bg-rose-950/50 p-3.5 rounded-xl border border-rose-200 dark:border-rose-800">
            <div class="text-xs text-rose-700 dark:text-rose-300 font-semibold">Belum Ada di DB</div>
            <div class="text-2xl font-extrabold text-rose-800 dark:text-rose-200 mt-0.5">{{ $syncReport['summary']['not_registered'] ?? 0 }}</div>
        </div>
    </div>

    <div class="space-y-2.5">
        @forelse ($syncReport['results'] ?? [] as $row)
            @php
                $normalizedRowTag = strtoupper(trim($row['tag'] ?? ''));
                if ($normalizedRowTag !== '' && !str_starts_with($normalizedRowTag, '#')) {
                    $normalizedRowTag = '#' . $normalizedRowTag;
                }
                $wasAutoRegistered = !empty($autoRegisteredTags[$normalizedRowTag]);
                $apiErrorMsg = $apiErrors[$normalizedRowTag] ?? null;
            @endphp

            <div data-sync-row-tag="{{ $row['tag'] }}"
                 class="p-3.5 rounded-xl border transition
                {{ $row['status'] === 'NOT_REGISTERED'
                    ? 'bg-rose-50/70 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800'
                    : ($row['status'] === 'UPDATED'
                        ? 'bg-emerald-50/70 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800'
                        : 'bg-slate-50 dark:bg-slate-800/60 border-slate-200 dark:border-slate-700') }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono font-bold text-sm text-slate-900 dark:text-white">{{ $row['tag'] }}</span>

                            @if ($wasAutoRegistered)
                                <span class="bg-indigo-100 dark:bg-indigo-950 text-indigo-800 dark:text-indigo-300 text-xs font-bold px-2 py-0.5 rounded-full">
                                    Baru via API ({{ $autoRegisteredTags[$normalizedRowTag] }})
                                </span>
                            @endif

                            @if ($row['status'] === 'NOT_REGISTERED')
                                <span class="bg-rose-100 dark:bg-rose-950 text-rose-800 dark:text-rose-300 text-xs font-bold px-2 py-0.5 rounded-full">Belum Ada di DB</span>
                            @elseif ($row['status'] === 'UPDATED')
                                <span class="bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 text-xs font-bold px-2 py-0.5 rounded-full">Updated</span>
                            @else
                                <span class="bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300 text-xs font-bold px-2 py-0.5 rounded-full">Sama (Unchanged)</span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-700 dark:text-slate-300 mt-1">{{ $row['message'] }}</p>

                        @if ($row['status'] === 'NOT_REGISTERED' && $apiErrorMsg)
                            <p class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 mt-1">
                                Info API: {{ $apiErrorMsg }}
                            </p>
                        @endif
                    </div>

                    @if ($row['status'] === 'NOT_REGISTERED')
                        <button type="button"
                                onclick="SyncJsonModal.quickRegisterFromApi('{{ $row['tag'] }}', this)"
                                class="shrink-0 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-xs font-semibold px-3.5 py-1.5 rounded-lg text-center transition cursor-pointer">
                            + Ambil dari API & Sync
                        </button>
                    @elseif (!empty($row['account_id']))
                        <a href="{{ route('accounts.show', $row['account_id']) }}"
                           class="shrink-0 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-300 dark:border-slate-700 text-xs font-semibold px-3 py-1.5 rounded-lg text-center transition">
                            Lihat Detail
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="text-center text-xs text-slate-500 dark:text-slate-400 py-6 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700">
                Tidak ada data akun yang ditemukan di dalam file JSON tersebut.
            </div>
        @endforelse
    </div>

    <div class="mt-5 pt-4 border-t border-slate-200 dark:border-slate-800 flex justify-end">
        <button type="button"
                onclick="SyncJsonModal.close()"
                class="bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold px-5 py-2.5 rounded-xl transition">
            Selesai & Tutup
        </button>
    </div>
</div>