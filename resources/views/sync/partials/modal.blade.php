<div id="syncJsonModal"
     data-modal="true"
     data-close-backdrop="true"
     onclick="SyncJsonModal.handleBackdrop(event)"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-3 sm:p-5 opacity-0 transition-opacity duration-200">

    <div data-modal-panel="true"
         class="relative w-full max-w-3xl max-h-[90vh] flex flex-col rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden opacity-0 scale-95 translate-y-3 transition-all duration-200">

        <!-- Header Modal (Sticky Top) -->
        <div class="px-5 sm:px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-600 text-white shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 truncate">Upload & Sinkronisasi JSON Export</h2>
                    <p class="text-xs text-slate-500 truncate">Perbarui level bangunan akun terdaftar dari file <code>.json</code> in-game.</p>
                </div>
            </div>

            <button type="button"
                    onclick="SyncJsonModal.close()"
                    aria-label="Tutup modal"
                    class="p-2 rounded-xl text-slate-500 hover:bg-slate-200/70 hover:text-slate-800 transition shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Body Modal (Scrollable) -->
        <div id="syncModalScrollBody" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5">
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed bg-indigo-50/60 border border-indigo-100 rounded-xl px-4 py-3">
                Unggah file <code>.json</code> hasil export dari <strong>Supercell JSON Data Collector</strong>.
                Akun yang <code>#TAG</code>-nya sudah terdaftar di database lokal akan diperbarui otomatis jika ada kenaikan level; jika belum ada di DB akan diberi tahu.
            </p>

            <!-- Alert Error -->
            <div id="syncModalErrorBox" class="hidden rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs sm:text-sm text-rose-800">
                <div class="font-bold text-rose-900">Gagal Memproses File JSON</div>
                <p id="syncModalErrorText" class="mt-1"></p>
            </div>

            <!-- Form Upload JSON -->
            <form id="syncJsonModalForm" method="POST" action="{{ route('sync.process') }}" enctype="multipart/form-data" data-no-loader>
                @csrf
                <div class="mb-4">
                    <label for="syncJsonFileInput" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Pilih File JSON (.json)
                    </label>
                    <input id="syncJsonFileInput" type="file" name="json_file" accept=".json,application/json" required
                           class="block w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs sm:file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 rounded-xl p-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="flex items-center justify-end gap-2.5">
                    <button type="button"
                            onclick="SyncJsonModal.close()"
                            class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold px-4 py-2.5 rounded-xl transition">
                        Tutup
                    </button>
                    <button type="submit"
                            id="syncJsonSubmitBtn"
                            class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-xs sm:text-sm font-semibold px-5 py-2.5 rounded-xl shadow-sm transition">
                        <svg id="syncJsonBtnSpinner" class="hidden w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
                        </svg>
                        <span id="syncJsonBtnText">Proses & Sinkronkan Sekarang</span>
                    </button>
                </div>
            </form>

            <!-- Wadah Hasil Sinkronisasi (Muncul Otomatis Setelah Upload) -->
            <div id="syncModalReportContainer" class="hidden"></div>
        </div>
    </div>
</div>

<script>
const SyncJsonModal = {
    hasUpdatedData: false,

    open() {
        const errorBox = document.getElementById('syncModalErrorBox');
        if (errorBox) errorBox.classList.add('hidden');
        openModal('syncJsonModal');
    },

    close() {
        closeModal('syncJsonModal');
        if (this.hasUpdatedData) {
            this.hasUpdatedData = false;
            if (window.AccountsLiveFilter && typeof window.AccountsLiveFilter.fetchTable === 'function') {
                window.AccountsLiveFilter.fetchTable();
            }
        }
    },

    handleBackdrop(event) {
        const modal = document.getElementById('syncJsonModal');
        if (modal && event.target === modal) {
            this.close();
        }
    },

    showError(message) {
        const errorBox = document.getElementById('syncModalErrorBox');
        const errorText = document.getElementById('syncModalErrorText');
        if (errorText) errorText.textContent = message;
        if (errorBox) errorBox.classList.remove('hidden');
    },

    async handleSubmit(form) {
        const fileInput = document.getElementById('syncJsonFileInput');
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            this.showError('Silakan pilih file .json terlebih dahulu.');
            return;
        }

        const submitBtn = document.getElementById('syncJsonSubmitBtn');
        const spinner = document.getElementById('syncJsonBtnSpinner');
        const btnText = document.getElementById('syncJsonBtnText');
        const errorBox = document.getElementById('syncModalErrorBox');
        const reportContainer = document.getElementById('syncModalReportContainer');

        if (errorBox) errorBox.classList.add('hidden');
        if (submitBtn) submitBtn.disabled = true;
        if (spinner) spinner.classList.remove('hidden');
        if (btnText) btnText.textContent = 'Memproses JSON...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            const data = await response.json();

            if (!response.ok || !data.ok) {
                const validationMsg = data.errors?.json_file?.[0] || data.message || 'Gagal memproses file JSON.';
                throw new Error(validationMsg);
            }

            if (reportContainer && data.html) {
                reportContainer.innerHTML = data.html;
                reportContainer.classList.remove('hidden');
            }

            this.hasUpdatedData = true;
            form.reset();

            if (window.showToast) {
                showToast(data.message || 'Sinkronisasi file JSON selesai!', 'success');
            }

            if (reportContainer) {
                reportContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } catch (err) {
            this.showError(err.message || 'Terjadi kesalahan saat mengunggah file.');
            if (window.showToast) {
                showToast(err.message || 'Gagal sinkronisasi JSON.', 'error');
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
            if (spinner) spinner.classList.add('hidden');
            if (btnText) btnText.textContent = 'Proses & Sinkronkan Sekarang';
        }
    },

    init() {
        const form = document.getElementById('syncJsonModalForm');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleSubmit(form);
            });
        }

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-open-sync-modal]');
            if (trigger) {
                e.preventDefault();
                this.open();
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    SyncJsonModal.init();
});

document.addEventListener('DOMContentLoaded', () => {
    SyncJsonModal.init();
});
</script>