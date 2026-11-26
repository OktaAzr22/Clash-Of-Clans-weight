<div>
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div class="flex items-center gap-2 flex-wrap">
            <h3 class="text-base font-bold text-slate-900">Hasil Sinkronisasi File JSON</h3>
            @if (!empty($fileName))
                <span class="font-mono text-xs bg-slate-100 text-slate-600 px-2.5 py-1 rounded-md border border-slate-200">
                    {{ $fileName }}
                </span>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <button type="button"
                    id="syncJsonResyncBtn"
                    onclick="SyncJsonModal.resyncLastFile()"
                    class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold px-3 py-1.5 rounded-lg transition">
                Sync Ulang File Ini
            </button>
            <button type="button"
                    onclick="SyncJsonModal.resetToUpload()"
                    class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                Upload File Lain
            </button>
        </div>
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
            <div data-sync-row-tag="{{ $row['tag'] }}"
                 class="p-3.5 rounded-xl border transition
                {{ $row['status'] === 'NOT_REGISTERED' ? 'bg-rose-50/70 border-rose-200' : ($row['status'] === 'UPDATED' ? 'bg-emerald-50/70 border-emerald-200' : 'bg-slate-50 border-slate-200') }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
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
                        <button type="button"
                                onclick="SyncJsonModal.toggleQuickRegister('{{ $row['tag'] }}')"
                                class="shrink-0 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg text-center transition">
                            + Daftarkan Tag Ini
                        </button>
                    @elseif (!empty($row['account_id']))
                        <a href="{{ route('accounts.show', $row['account_id']) }}"
                           class="shrink-0 bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 text-xs font-semibold px-3 py-1.5 rounded-lg text-center transition">
                            Lihat Detail
                        </a>
                    @endif
                </div>

                {{-- Form Daftar Cepat Inline (Modal Tidak Tertutup) --}}
                @if ($row['status'] === 'NOT_REGISTERED')
                    <div data-quick-register-box class="hidden mt-3 pt-3 border-t border-rose-200/80">
                        <form method="POST"
                              action="{{ route('accounts.quick-store') }}"
                              onsubmit="SyncJsonModal.submitQuickRegister(event, this)"
                              data-no-loader
                              class="space-y-2.5">
                            <input type="hidden" name="tag" value="{{ $row['tag'] }}">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Akun *</label>
                                    <input type="text"
                                           name="name"
                                           required
                                           placeholder="Contoh: Rama 46"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                                    <input type="text"
                                           name="description"
                                           placeholder="Contoh: TH 15 Rush / Akun War"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                            </div>

                            <p data-quick-register-error class="hidden text-xs font-semibold text-rose-700"></p>

                            <div class="flex items-center justify-end gap-2">
                                <button type="button"
                                        onclick="SyncJsonModal.toggleQuickRegister('{{ $row['tag'] }}')"
                                        class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-bold transition">
                                    Simpan & Sync
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="text-center text-xs text-slate-500 py-6 bg-slate-50 rounded-xl border border-slate-200">
                Tidak ada data akun yang ditemukan di dalam file JSON tersebut.
            </div>
        @endforelse
    </div>

    <div class="mt-5 pt-4 border-t border-slate-200 flex justify-end">
        <button type="button"
                onclick="SyncJsonModal.close()"
                class="bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-semibold px-5 py-2.5 rounded-xl transition">
            Selesai & Tutup
        </button>
    </div>
</div>