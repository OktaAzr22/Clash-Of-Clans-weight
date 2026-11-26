@extends('layouts.app')

@section('title', 'Klasifikasi Bangunan (Database)')

@section('content')
@php
    $unassignedCount = $definitions->whereNull('coc_sub_category_id')->count();
@endphp

{{-- Header Halaman --}}
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Klasifikasi Bangunan Berbasis Database MySQL</h1>
        <p class="text-sm text-slate-500 mt-1">
            Kelola pemisahan antara <strong>Pertahanan Desa Asal</strong>, <strong>Bangunan Pasukan</strong>, atau buat <strong>kelompok bangunan khusus baru</strong> langsung di database.
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <button type="button"
                onclick="MappingDrawer.open('all')"
                class="inline-flex items-center gap-2 bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm transition">
            <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/>
            </svg>
            <span>Pemetaan Bangunan</span>
            <span class="bg-slate-100 text-slate-700 text-xs font-bold px-2 py-0.5 rounded-full">
                {{ $definitions->count() }}
            </span>
        </button>

        <button type="button"
                onclick="openModal('createSubCategoryModal')"
                class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm transition">
            <span>+ Buat Kelompok Khusus</span>
        </button>
    </div>
</div>

{{-- Banner Info Jika Masih Ada Bangunan Belum Dikelompokkan --}}
@if ($unassignedCount > 0)
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700 font-bold text-sm">
                !
            </span>
            <p class="text-xs sm:text-sm text-amber-900">
                Ada <strong>{{ $unassignedCount }} bangunan</strong> yang belum dimasukkan ke kelompok mana pun.
            </p>
        </div>
        <button type="button"
                onclick="MappingDrawer.open('unassigned')"
                class="self-start sm:self-auto text-xs font-bold text-amber-900 bg-amber-200/80 hover:bg-amber-300/80 px-3 py-1.5 rounded-lg transition shrink-0">
            Petakan Sekarang →
        </button>
    </div>
@endif

{{-- Daftar Kelompok di DB (Full Grid) --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
        <div>
            <h2 class="text-base font-bold text-slate-900">Daftar Kelompok di Database</h2>
            <p class="text-xs text-slate-500 mt-0.5">Klik kartu kelompok untuk membuka drawer pemetaan bangunan pada kelompok tersebut.</p>
        </div>
        <button type="button"
                onclick="openModal('createSubCategoryModal')"
                class="self-start sm:self-auto text-xs font-bold text-indigo-600 hover:text-indigo-800">
            + Tambah Kelompok
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
        @foreach ($subCategories as $sc)
            <div onclick="MappingDrawer.open('{{ $sc->id }}')"
                 role="button"
                 tabindex="0"
                 onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();MappingDrawer.open('{{ $sc->id }}')}"
                 class="group p-4 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-indigo-50/40 hover:border-indigo-300 transition cursor-pointer flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-bold text-sm text-slate-900 group-hover:text-indigo-700 transition">
                            {{ $sc->name }}
                        </span>
                        @if ($sc->is_defense)
                            <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded-md">
                                Pertahanan
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                        {{ $sc->description ?: $sc->slug }}
                    </p>
                </div>

                <div class="text-right shrink-0 flex flex-col items-end gap-1.5">
                    <span class="bg-indigo-100 text-indigo-800 text-xs font-bold px-2.5 py-0.5 rounded-full">
                        {{ $sc->definitions_count }} item
                    </span>
                    <span class="text-[11px] font-semibold text-slate-400 group-hover:text-indigo-600 transition">
                        Atur →
                    </span>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('modals')
    {{-- Modal Buat Kelompok Khusus --}}
    <x-modal id="createSubCategoryModal"
             title="Buat Kelompok Bangunan Khusus"
             subtitle="Kelompok baru akan langsung tersedia untuk pemetaan seluruh akun."
             size="md"
             :show="$errors->has('name') || $errors->has('description')">
        <form id="formCreateSubCategory" method="POST" action="{{ route('classifications.sub-categories.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Nama Kelompok <span class="text-rose-600">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       placeholder="Contoh: Pertahanan Udara / Bangunan Khusus"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi (Opsional)</label>
                <input type="text" name="description" value="{{ old('description') }}"
                       placeholder="Keterangan kelompok ini..."
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer pt-1">
                <input type="checkbox" name="is_defense" value="1" @checked(old('is_defense'))
                       class="rounded border-slate-300 text-indigo-600">
                <span>Termasuk dalam filter "Pertahanan Desa Asal"</span>
            </label>
        </form>

        <x-slot:footer>
            <button type="button"
                    onclick="closeModal('createSubCategoryModal')"
                    class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                Batal
            </button>
            <button type="submit"
                    form="formCreateSubCategory"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-4 py-2 rounded-lg">
                Simpan Kelompok Baru
            </button>
        </x-slot:footer>
    </x-modal>

    {{-- Drawer Pemetaan Bangunan ke Kelompok DB --}}
    <div id="buildingMappingDrawer"
         class="fixed inset-0 z-50 hidden justify-end"
         aria-labelledby="mappingDrawerTitle"
         role="dialog"
         aria-modal="true">
        {{-- Backdrop --}}
        <div id="buildingMappingBackdrop"
             onclick="MappingDrawer.close()"
             class="fixed inset-0 bg-slate-950/50 backdrop-blur-[1px] opacity-0 transition-opacity duration-200"></div>

        {{-- Panel Drawer Kanan --}}
        <div id="buildingMappingPanel"
             class="relative z-10 w-full max-w-2xl bg-white h-full shadow-2xl border-l border-slate-200 flex flex-col transform translate-x-full transition-transform duration-200 ease-out">

            {{-- Drawer Header --}}
            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-start justify-between gap-3 shrink-0">
                <div>
                    <h2 id="mappingDrawerTitle" class="text-base sm:text-lg font-bold text-slate-900">
                        Pemetaan Setiap Bangunan ke Kelompok DB
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pilih kelompok untuk setiap bangunan lalu klik <strong>Simpan Perubahan Pemetaan</strong>.
                    </p>
                </div>
                <button type="button"
                        onclick="MappingDrawer.close()"
                        aria-label="Tutup drawer"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Toolbar Pencarian & Filter di Dalam Drawer --}}
            <div class="px-5 py-3 bg-white border-b border-slate-200 flex flex-col sm:flex-row gap-2.5 shrink-0">
                <div class="relative flex-1">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 10.5a7.5 7.5 0 0013.15 6.15z"/>
                    </svg>
                    <input id="drawerBuildingSearch"
                           type="text"
                           oninput="MappingDrawer.filterRows()"
                           placeholder="Cari nama bangunan atau kode ID..."
                           class="w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <select id="drawerGroupFilter"
                        onchange="MappingDrawer.filterRows()"
                        class="sm:w-56 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="all">Semua Kelompok ({{ $definitions->count() }})</option>
                    <option value="unassigned">Belum Dikelompokkan ({{ $unassignedCount }})</option>
                    @foreach ($subCategories as $sc)
                        <option value="{{ $sc->id }}">{{ $sc->name }} ({{ $sc->definitions_count }})</option>
                    @endforeach
                </select>
            </div>

            {{-- Body Drawer (Scrollable Table) --}}
            <form id="formAssignDefinitions"
                  method="POST"
                  action="{{ route('classifications.assign') }}"
                  class="flex-1 overflow-y-auto">
                @csrf
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 text-[11px] uppercase border-b border-slate-200 sticky top-0 z-10">
                        <tr>
                            <th class="px-5 py-2.5 w-28">Kode ID</th>
                            <th class="px-4 py-2.5">Nama Bangunan</th>
                            <th class="px-5 py-2.5 w-60">Kelompok di Database</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($definitions as $def)
                            <tr data-building-row
                                data-search="{{ strtolower($def->item_code . ' ' . $def->item_name) }}"
                                class="hover:bg-slate-50 transition-colors">
                                <td class="px-5 py-2.5 font-mono text-xs text-slate-500 whitespace-nowrap">
                                    {{ $def->item_code }}
                                </td>
                                <td class="px-4 py-2.5 font-bold text-xs sm:text-sm text-slate-900">
                                    {{ $def->item_name }}
                                </td>
                                <td class="px-5 py-2.5">
                                    <select name="assignments[{{ $def->id }}]"
                                            data-initial="{{ $def->coc_sub_category_id ?? '' }}"
                                            onchange="MappingDrawer.handleSelectChange(this)"
                                            class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        <option value="">-- Belum Dikelompokkan --</option>
                                        @foreach ($subCategories as $sc)
                                            <option value="{{ $sc->id }}" @selected($def->coc_sub_category_id === $sc->id)>
                                                {{ $sc->name }} {{ $sc->is_defense ? '[Pertahanan]' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div id="drawerEmptySearch" class="hidden py-12 px-5 text-center text-xs text-slate-500">
                    Tidak ada bangunan yang cocok dengan pencarian atau filter kelompok ini.
                </div>
            </form>

            {{-- Footer Drawer (Sticky Bottom) --}}
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="text-xs text-slate-500">
                    Menampilkan <strong id="drawerVisibleCount" class="text-slate-800">{{ $definitions->count() }}</strong> item
                    <span id="drawerChangedBadge" class="hidden ml-2 bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-full">
                        0 diubah
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button"
                            onclick="MappingDrawer.close()"
                            class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                        Tutup
                    </button>
                    <button type="submit"
                            form="formAssignDefinitions"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2 rounded-lg shadow-sm transition">
                        Simpan Perubahan Pemetaan
                    </button>
                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
<script>
const MappingDrawer = {
    isOpen: false,

    open(groupFilter = 'all') {
        const drawer = document.getElementById('buildingMappingDrawer');
        const backdrop = document.getElementById('buildingMappingBackdrop');
        const panel = document.getElementById('buildingMappingPanel');
        const filterSelect = document.getElementById('drawerGroupFilter');
        const searchInput = document.getElementById('drawerBuildingSearch');

        if (!drawer || !backdrop || !panel) return;

        if (searchInput) searchInput.value = '';
        if (filterSelect) {
            const hasOption = Array.from(filterSelect.options).some(opt => opt.value === String(groupFilter));
            filterSelect.value = hasOption ? String(groupFilter) : 'all';
        }
        this.filterRows();

        drawer.classList.remove('hidden');
        drawer.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        this.isOpen = true;

        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('translate-x-full');
            panel.classList.add('translate-x-0');
        });
    },

    close() {
        const drawer = document.getElementById('buildingMappingDrawer');
        const backdrop = document.getElementById('buildingMappingBackdrop');
        const panel = document.getElementById('buildingMappingPanel');

        if (!drawer || !this.isOpen) return;

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        panel.classList.remove('translate-x-0');
        panel.classList.add('translate-x-full');
        this.isOpen = false;

        setTimeout(() => {
            drawer.classList.add('hidden');
            drawer.classList.remove('flex');
            if (!document.querySelector('[data-modal="true"].flex')) {
                document.body.classList.remove('overflow-hidden');
            }
        }, 200);
    },

    filterRows() {
        const query = (document.getElementById('drawerBuildingSearch')?.value || '').toLowerCase().trim();
        const groupFilter = document.getElementById('drawerGroupFilter')?.value || 'all';
        const rows = document.querySelectorAll('tr[data-building-row]');
        let visibleCount = 0;

        rows.forEach((row) => {
            const searchText = row.dataset.search || '';
            const select = row.querySelector('select');
            const currentVal = select ? select.value : '';

            const matchSearch = !query || searchText.includes(query);
            let matchGroup = true;

            if (groupFilter === 'unassigned') {
                matchGroup = currentVal === '';
            } else if (groupFilter !== 'all') {
                matchGroup = currentVal === groupFilter;
            }

            if (matchSearch && matchGroup) {
                row.classList.remove('hidden');
                visibleCount++;
            } else {
                row.classList.add('hidden');
            }
        });

        const countEl = document.getElementById('drawerVisibleCount');
        const emptyEl = document.getElementById('drawerEmptySearch');
        if (countEl) countEl.textContent = visibleCount;
        if (emptyEl) emptyEl.classList.toggle('hidden', visibleCount > 0);
    },

    handleSelectChange(selectEl) {
        const row = selectEl.closest('tr');
        const isChanged = selectEl.value !== (selectEl.dataset.initial || '');
        if (row) {
            row.classList.toggle('bg-amber-50/70', isChanged);
        }
        this.updateChangedCounter();
    },

    updateChangedCounter() {
        const selects = document.querySelectorAll('#formAssignDefinitions select[data-initial]');
        let changed = 0;

        selects.forEach((sel) => {
            if (sel.value !== (sel.dataset.initial || '')) {
                changed++;
            }
        });

        const badge = document.getElementById('drawerChangedBadge');
        if (badge) {
            badge.textContent = `${changed} diubah`;
            badge.classList.toggle('hidden', changed === 0);
        }
    }
};

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && MappingDrawer.isOpen) {
        MappingDrawer.close();
    }
});
</script>
@endpush