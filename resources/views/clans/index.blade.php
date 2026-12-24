@extends('layouts.app')

@section('title', 'Manajemen & Pencarian Clan CoC')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Manajemen &amp; Pencarian Clan CoC</h1>
    <p class="text-sm text-slate-500 mt-0.5">
        Cari clan menggunakan <code>#TAG</code> via API resmi Supercell untuk melihat detail dan mengimpor anggota dalam modal tanpa memuat ulang halaman.
    </p>
</div>

<!-- Form Pencarian Tag Clan -->
<div id="cari-clan" class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm mb-8">
    <form id="clanSearchForm" method="GET" action="{{ route('clans.index') }}" data-no-loader
          class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
        <div class="flex-1">
            <label for="clanTagInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tag Clan Clash of Clans</label>
            <input id="clanTagInput" type="text" name="tag" value="{{ $searchTag }}" required
                   placeholder="Contoh: #2PP atau #2Y89G09J2"
                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="flex items-center gap-2">
            <button type="submit"
                    class="flex-1 sm:flex-none bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-6 py-2.5 rounded-lg transition">
                Cari Clan
            </button>

            <button type="button"
                    id="reopenClanModalBtn"
                    onclick="ClanModalUI.openLast()"
                    class="{{ ($clan || $apiError) ? '' : 'hidden' }} bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold px-4 py-2.5 rounded-lg transition whitespace-nowrap">
                Buka Hasil Terakhir
            </button>
        </div>
    </form>
</div>

<!-- Daftar Clan Tersimpan -->
<div id="clan-tersimpan">
    

    @if ($savedClans->isEmpty())
        <div class="bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center">
            <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <h3 class="text-sm font-bold text-slate-900">Belum Ada Clan Tersimpan</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                Masukkan <code>#TAG</code> clan pada kolom pencarian di atas, lalu klik <strong>+ Simpan Clan</strong> di dalam jendela modal hasil pencarian.
            </p>
        </div>
    @else

        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Daftar Clan Tersimpan ({{ $savedClans->count() }})</h2>
                <p class="text-xs text-slate-500">Klik <strong>Kelola Detail</strong> untuk mengatur catatan dan komposisi akun lokal, atau <strong>Live API</strong> untuk membuka data terbaru di modal.</p>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($savedClans as $item)
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-start gap-3.5">
                            @if ($item->badge_url)
                                <img src="{{ $item->badge_url }}" alt="Badge {{ $item->name }}" class="w-14 h-14 object-contain shrink-0">
                            @else
                                <div class="w-14 h-14 rounded-xl bg-slate-100 grid place-items-center text-xs font-bold text-slate-500 shrink-0">
                                    Lv.{{ $item->clan_level }}
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-extrabold text-slate-900 truncate">{{ $item->name }}</h3>
                                    <span class="shrink-0 text-[11px] font-bold bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">
                                        Lv.{{ $item->clan_level }}
                                    </span>
                                </div>
                                <div class="font-mono text-xs font-semibold text-slate-500 mt-0.5">{{ $item->tag }}</div>

                                <div class="flex flex-wrap gap-1.5 mt-2.5">
                                    <span class="text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/70 px-2 py-0.5 rounded-md">
                                        Streak: {{ $item->war_win_streak }}
                                    </span>
                                    <span class="text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70 px-2 py-0.5 rounded-md">
                                        {{ $item->accounts_count }} / {{ $item->members_count }} Akun Lokal
                                    </span>
                                </div>
                            </div>
                        </div>

                        @if ($item->notes)
                            <p class="mt-3 text-xs text-slate-600 bg-slate-50 border border-slate-100 rounded-lg px-3 py-2 line-clamp-2">
                                {{ $item->notes }}
                            </p>
                        @endif
                    </div>

                    <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('clans.show', $item) }}"
                               class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                                Kelola Detail
                            </a>
                            <button type="button"
                                    onclick="ClanModalUI.search('{{ $item->tag }}')"
                                    class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-2.5 py-1.5 rounded-lg transition">
                                Live API
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('clans.sync', $item) }}">
                                @csrf
                                <button type="submit" title="Sync Statistik Terbaru dari API"
                                        class="border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-semibold px-2.5 py-1.5 rounded-lg transition">
                                    Sync
                                </button>
                            </form>

                            <form method="POST" action="{{ route('clans.destroy', $item) }}"
                                  onsubmit="return confirm('Hapus clan {{ $item->name }} dari daftar tersimpan? Data akun lokal tidak akan terhapus.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus dari Daftar Tersimpan"
                                        class="border border-rose-200 hover:bg-rose-50 text-rose-600 text-xs font-semibold px-2.5 py-1.5 rounded-lg transition">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('modals')
    <div id="clanSearchResultModal"
         data-modal="true"
         data-close-backdrop="true"
         onclick="ClanModalUI.handleBackdrop(event)"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-3 sm:p-5 opacity-0 transition-opacity duration-200">

        <div data-modal-panel="true"
             id="clanModalContent"
             class="relative w-full max-w-5xl max-h-[90vh] flex flex-col rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden opacity-0 scale-95 translate-y-3 transition-all duration-200">
            @include('clans.partials.search-modal-body', [
                'searchTag' => $searchTag,
                'clan' => $clan,
                'apiError' => $apiError,
                'registeredMap' => $registeredMap,
                'savedClan' => $savedClan,
            ])
        </div>
    </div>
@endpush

@push('scripts')
<script>
const ClanModalUI = {
    searchUrl: "{{ route('clans.index') }}",
    currentTag: "{{ $searchTag }}",
    hasInitialResult: {{ ($clan || $apiError) ? 'true' : 'false' }},
    savedListChanged: false,

    normalizeTag(tag) {
        const clean = String(tag || '').trim().toUpperCase().replace(/^#+/, '');
        return clean ? '#' + clean : '';
    },

    renderLoading(tag) {
        const box = document.getElementById('clanModalContent');
        if (!box) return;

        box.innerHTML = `
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="text-sm font-bold text-slate-800">Mencari Data Clan</span>
                    <span class="font-mono text-xs font-bold bg-white text-indigo-700 px-2 py-0.5 rounded-md border border-slate-200">${tag}</span>
                </div>
                <button type="button" onclick="ClanModalUI.close()" aria-label="Tutup modal"
                        class="p-2 rounded-xl text-slate-500 hover:bg-slate-200/70 hover:text-slate-800 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-14 flex flex-col items-center justify-center text-center">
                <svg class="h-9 w-9 animate-spin text-indigo-600 mb-3.5" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="62.83" stroke-dashoffset="45"></circle>
                </svg>
                <p class="text-sm font-bold text-slate-800">Menghubungi API Resmi Clash of Clans...</p>
                <p class="text-xs text-slate-500 mt-1">Mengambil profil dan daftar anggota untuk ${tag}</p>
            </div>
        `;
    },

    async search(rawTag, preserveScroll = false) {
        const tag = this.normalizeTag(rawTag);
        if (!tag) return;

        const input = document.getElementById('clanTagInput');
        if (input) input.value = tag;

        const box = document.getElementById('clanModalContent');
        const prevScroll = preserveScroll
            ? (document.getElementById('clanModalScrollBody')?.scrollTop || 0)
            : 0;

        this.currentTag = tag;

        if (!preserveScroll) {
            this.renderLoading(tag);
            openModal('clanSearchResultModal');
        }

        const reopenBtn = document.getElementById('reopenClanModalBtn');
        if (reopenBtn) reopenBtn.classList.remove('hidden');

        try {
            const res = await fetch(`${this.searchUrl}?tag=${encodeURIComponent(tag)}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await res.json();

            if (box && data.html) {
                box.innerHTML = data.html;
                if (preserveScroll) {
                    const scrollBody = document.getElementById('clanModalScrollBody');
                    if (scrollBody) scrollBody.scrollTop = prevScroll;
                }
            }
        } catch (err) {
            if (box) {
                box.innerHTML = `
                    <div class="p-6 text-sm text-rose-700">
                        <p class="font-bold">Gagal terhubung ke server.</p>
                        <p class="mt-1 text-xs text-slate-600">Periksa koneksi internet atau server lokal Anda lalu coba lagi.</p>
                        <button type="button" onclick="ClanModalUI.close()" class="mt-4 bg-slate-900 text-white text-xs font-semibold px-4 py-2 rounded-lg">Tutup</button>
                    </div>
                `;
            }
        }
    },

    openLast() {
        const box = document.getElementById('clanModalContent');
        const input = document.getElementById('clanTagInput');
        if (box && box.innerHTML.trim() !== '') {
            openModal('clanSearchResultModal');
        } else if (input && input.value.trim() !== '') {
            this.search(input.value);
        }
    },

    async submitModalForm(form) {
        const confirmMsg = form.dataset.confirm;
        if (confirmMsg && !confirm(confirmMsg)) {
            return;
        }

        const btn = form.querySelector('button[type="submit"]');
        const originalText = btn ? btn.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        }

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });
            const data = await res.json();

            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memproses permintaan.');
            }

            this.savedListChanged = true;
            if (window.showToast) showToast(data.message, 'success');

            if (this.currentTag) {
                await this.search(this.currentTag, true);
            }
        } catch (err) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = originalText;
            }
            if (window.showToast) showToast(err.message, 'error');
        }
    },

    close() {
        closeModal('clanSearchResultModal');
        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', this.searchUrl);
        }
        if (this.savedListChanged) {
            this.savedListChanged = false;
            setTimeout(() => window.location.reload(), 220);
        }
    },

    handleBackdrop(event) {
        const modal = document.getElementById('clanSearchResultModal');
        if (modal && event.target === modal) {
            this.close();
        }
    },

    init() {
        const searchForm = document.getElementById('clanSearchForm');
        if (searchForm) {
            searchForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const input = document.getElementById('clanTagInput');
                this.search(input ? input.value : '');
            });
        }

        const modalContent = document.getElementById('clanModalContent');
        if (modalContent) {
            modalContent.addEventListener('submit', (e) => {
                const form = e.target.closest('form[data-ajax-modal-form]');
                if (!form) return;
                e.preventDefault();
                this.submitModalForm(form);
            });
        }

        if (this.hasInitialResult) {
            openModal('clanSearchResultModal');
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    ClanModalUI.init();
});
</script>
@endpush