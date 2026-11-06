@extends('layouts.app')

@section('content')

@include('clashers.partials.create-modal')
@include('clashers.partials.list-upgrade-modal')


<div class="space-y-6">


    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

        <div>
            <h2 class="text-2xl font-bold text-slate-800">
                Daftar Clasher
            </h2>

            <p class="text-sm text-slate-500 mt-1">
                Kelola data pemain Clash of Clans dan profil war mereka.
            </p>
        </div>

        
<div class="flex gap-2">

    {{-- Account Active --}}
    <a
        href="{{ route('clashers.active-accounts') }}"
        class="group relative inline-flex items-center justify-center w-10 h-10 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
    >
        <i class="fa-solid fa-user-check"></i>

        <span class="absolute top-full mt-2 px-2 py-1 rounded-md bg-slate-800 text-white text-xs whitespace-nowrap opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50">
            Account Active
        </span>
    </a>

    {{-- List Akun Prioritas --}}
    <x-button data-modal-target="upgrade-modal"
        class="group relative !w-10 !h-10 !p-0 !gap-0"
    >
        <i class="fa-solid fa-arrow-trend-up"></i>

        <span class="absolute top-full mt-2 px-2 py-1 rounded-md bg-slate-800 text-white text-xs whitespace-nowrap opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50">
            List Akun Prioritas
        </span>
    </x-button>

    {{-- Tambah Clasher --}}
    <x-button data-modal-target="createClasherModal"
        class="group relative !w-10 !h-10 !p-0 !gap-0"
    >
        <i class="fa-solid fa-plus"></i>

        <span class="absolute top-full mt-2 px-2 py-1 rounded-md bg-slate-800 text-white text-xs whitespace-nowrap opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50">
            Tambah Clasher
        </span>
    </x-button>

    {{-- Data TH & Building --}}
    <a
        href="{{ route('clashers.overview') }}"
        class="group relative inline-flex items-center justify-center w-10 h-10 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
    >
        <i class="fa-solid fa-building"></i>

        <span class="absolute top-full mt-2 px-2 py-1 rounded-md bg-slate-800 text-white text-xs whitespace-nowrap opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50">
            Lihat Data TH & Building
        </span>
    </a>

</div>


    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

        <form method="GET"
            class="px-6 py-4 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">

            <div>
                <h3 class="font-semibold text-slate-800">
                    Data Clasher
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    Filter akun berdasarkan status overview bangunan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <input
                    type="hidden"
                    name="status"
                    value="{{ $status }}"
                >

                <div class="flex flex-wrap gap-2 p-1 bg-slate-100 rounded-xl">

                    <a href="{{ route('clashers.index', [
                        'status' => 'all',
                        'search' => request('search')
                    ]) }}"
                    class="px-4 py-2 rounded-lg text-xs font-medium transition
                    {{ $status == 'all'
                        ? 'bg-white text-blue-600 shadow'
                        : 'text-slate-600 hover:text-slate-800' }}">
                        Semua
                    </a>

                    <a href="{{ route('clashers.index', [
                        'status' => 'filled',
                        'search' => request('search')
                    ]) }}"
                    class="px-4 py-2 rounded-lg text-xs font-medium transition
                    {{ $status == 'filled'
                        ? 'bg-white text-blue-600 shadow'
                        : 'text-slate-600 hover:text-slate-800' }}">
                        Sudah Ada Overview
                    </a>

                    <a href="{{ route('clashers.index', [
                        'status' => 'empty',
                        'search' => request('search')
                    ]) }}"
                    class="px-4 py-2 rounded-lg text-xs font-medium transition
                    {{ $status == 'empty'
                        ? 'bg-white text-blue-600 shadow'
                        : 'text-slate-600 hover:text-slate-800' }}">
                        Belum Ada Overview
                    </a>

                </div>

                <div class="relative">
                    <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>

                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama clasher..."
                        onkeyup="clearTimeout(this.delay); this.delay=setTimeout(() => this.form.submit(), 500)"
                        class="pl-10 pr-4 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                </div>

            </div>

        </form>
        <div class="overflow-x-auto">

            <table class="w-full text-sm">

                <thead class="bg-slate-50">

                    <tr class="text-slate-600">

                        <th class="px-6 py-4 text-left font-semibold">
                            Nama
                        </th>

                        <th class="px-6 py-4 text-left font-semibold">
                            Tag
                        </th>

                        <th class="px-6 py-4 text-left font-semibold">
                            Clan
                        </th>

                        <th class="px-6 py-4 text-left font-semibold">
                            TH
                        </th>

                        <th class="px-6 py-4 text-left font-semibold">
                            Template
                        </th>

                        <th class="px-6 py-4 text-left font-semibold">
                            Status
                        </th>

                        <th class="px-6 py-4 text-center font-semibold">
                            War
                        </th>

                        <th class="px-6 py-4 text-center font-semibold">
                            Aksi
                        </th>

                    </tr>

                </thead>


                <tbody class="divide-y divide-slate-100">

                    @forelse($clashers as $clasher)

                        <tr class="hover:bg-slate-50 transition">

                            {{-- Nama --}}
                            <td class="px-6 py-4 font-medium text-slate-800">
                                {{ $clasher->name }}
                            </td>


                            {{-- Tag --}}
                            <td class="px-6 py-4">

                                <span class="font-mono text-slate-600">
                                    {{ $clasher->tag }}
                                </span>

                            </td>


                            {{-- Clan --}}
                            <td class="px-6 py-4">
                                {{ $clasher->clan_name }}
                            </td>


                            {{-- TH --}}
                            <td class="px-6 py-4">

                                <span
                                    class="inline-flex items-center px-3 py-1 rounded-full
                                        bg-amber-100 text-amber-700
                                        text-xs font-medium"
                                >
                                    TH {{ $clasher->town_hall }}
                                </span>

                            </td>


                            {{-- Template --}}
                            <td class="px-6 py-4">

                                @if ($clasher->template)

                                    <span
                                        class="inline-flex items-center px-3 py-1 rounded-full
                                            bg-blue-100 text-blue-700
                                            text-xs font-medium"
                                    >
                                        {{ $clasher->template->name }}
                                    </span>

                                @else

                                    <span class="text-slate-400 text-xs">
                                        Belum ada template
                                    </span>

                                @endif

                            </td>


                            {{-- STATUS --}}
                            <td class="px-6 py-4">

                                @php
                                    $labels = [
                                        'stay' => [
                                            'text' => 'Stay',
                                            'class' => 'bg-green-100 text-green-700',
                                        ],

                                        'perlu up' => [
                                            'text' => 'Perlu Up',
                                            'class' => 'bg-yellow-100 text-yellow-700',
                                        ],

                                        'over' => [
                                            'text' => 'Over',
                                            'class' => 'bg-red-100 text-red-700',
                                        ],
                                    ];

                                    $label = $labels[$clasher->label] ?? [
                                        'text' => '-',
                                        'class' => 'bg-slate-100 text-slate-500',
                                    ];
                                @endphp

                                <span
                                    class="inline-flex items-center px-3 py-1 rounded-full
                                        text-xs font-medium
                                        {{ $label['class'] }}"
                                >
                                    {{ $label['text'] }}
                                </span>

                            </td>


                            {{-- READY WAR --}}
                            <td class="px-6 py-4 text-center">

                                @if ($clasher->is_ready_war)

                                    <span
                                        class="inline-flex items-center gap-1
                                            px-3 py-1 rounded-full
                                            text-xs font-semibold
                                            bg-green-100 text-green-700"
                                    >
                                        <i class="fa-solid fa-circle-check"></i>
                                        READY
                                    </span>

                                @else

                                    <span
                                        class="inline-flex items-center gap-1
                                            px-3 py-1 rounded-full
                                            text-xs font-semibold
                                            bg-red-100 text-red-700"
                                    >
                                        <i class="fa-solid fa-circle-xmark"></i>
                                        BELUM READY
                                    </span>

                                @endif

                            </td>


                            {{-- AKSI --}}
                            <td class="px-6 py-4">

    <div class="flex items-center justify-center gap-2">

        @if ($clasher->is_active)

            <x-button
                class="open-war-profile"
                data-id="{{ $clasher->id }}"
                data-modal-target="warProfileModal"
            >
                <i class="fa-solid fa-hammer mr-2"></i>
                Kelola Bangunan
            </x-button>

        @else

            <button
                type="button"
                disabled
                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg font-medium bg-slate-200 text-slate-400 cursor-not-allowed"
                title="Akun nonaktif tidak dapat mengubah data"
            >
                <i class="fa-solid fa-lock"></i>
                Kelola Bangunan
            </button>

        @endif

    </div>

</td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="8"
                                class="px-6 py-12 text-center"
                            >

                                <div class="flex flex-col items-center">

                                    <i
                                        class="fa-regular fa-user text-4xl
                                            text-slate-300 mb-3"
                                    ></i>

                                    <p class="text-slate-500">
                                        Belum ada data clasher.
                                    </p>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>
            
            {{ $clashers->links() }}

        </div>

    </div>

</div>

<x-modal
    id="warProfileModal"
    title="Kelola Bangunan"
    size="4xl"
>
    <div id="warProfileContent">
        

        <div class="py-10 text-center text-slate-500">
            Memuat data...
        </div>

    </div>
</x-modal>
@endsection

<script>
document.addEventListener('DOMContentLoaded', () => {

    const content = document.getElementById('warProfileContent');

    document.querySelectorAll('.open-war-profile')
        .forEach(button => {

            button.addEventListener('click', async () => {

                const id = button.dataset.id;

                content.innerHTML = `
                    <div class="py-10 text-center text-slate-500">
                        Memuat data...
                    </div>
                `;

                try {

                    const response = await fetch(
                        `/clashers/${id}/war-profile`,
                        {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        }
                    );

                    content.innerHTML = await response.text();

                } catch (e) {

                    content.innerHTML = `
                        <div class="py-10 text-center text-red-500">
                            Gagal memuat data.
                        </div>
                    `;
                }
            });

        });

});
</script>