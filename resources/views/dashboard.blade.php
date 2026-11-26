
@extends('layouts.app')

@section('title', 'Clan Dashboard')

@section('content')

<div class="space-y-6">

    {{-- PAGE HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">
                Clan Dashboard
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Ringkasan statistik dan performa clan Clash of Clans.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="px-3 py-2 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-bold">
                ● Clan Active
            </span>
            <span class="text-xs text-slate-400">
                Last updated: Today
            </span>
        </div>
    </div>


    {{-- CLAN PROFILE --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 p-6 sm:p-8 text-white shadow-xl">

        <div class="absolute -right-10 -top-16 w-64 h-64 rounded-full bg-amber-400/10 blur-3xl"></div>

        <div class="relative flex flex-col md:flex-row md:items-center gap-6">

            <div class="w-24 h-24 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0">
                <span class="text-3xl font-black text-amber-400">SC</span>
            </div>

            <div class="flex-1">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-400">
                        Official Clan
                    </span>
                    <span class="px-2 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 text-[10px] font-bold">
                        ACTIVE
                    </span>
                </div>

                <h2 class="text-2xl sm:text-3xl font-black">
                    Clash Warriors
                </h2>

                <p class="text-slate-300 text-sm mt-1">
                    #2CU0CORO9
                </p>

                <p class="text-slate-400 text-sm mt-3 max-w-xl">
                    Together we fight, together we rise.
                    Welcome to our clan community.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3 min-w-[180px]">
                <div class="bg-white/10 rounded-xl p-3 border border-white/10">
                    <p class="text-xs text-slate-400">Clan Level</p>
                    <p class="text-2xl font-black text-amber-400">15</p>
                </div>

                <div class="bg-white/10 rounded-xl p-3 border border-white/10">
                    <p class="text-xs text-slate-400">Members</p>
                    <p class="text-2xl font-black">45/50</p>
                </div>
            </div>

        </div>
    </div>


    {{-- STATISTICS --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-semibold text-slate-500">War Wins</p>
                    <h3 class="text-3xl font-black text-slate-900 mt-2">128</h3>
                    <p class="text-xs text-emerald-600 font-semibold mt-2">
                        +12 this season
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                    ⚔️
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-semibold text-slate-500">War Win Rate</p>
                    <h3 class="text-3xl font-black text-slate-900 mt-2">76.4%</h3>
                    <p class="text-xs text-emerald-600 font-semibold mt-2">
                        Excellent performance
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                    📈
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Total Donations</p>
                    <h3 class="text-3xl font-black text-slate-900 mt-2">24.8K</h3>
                    <p class="text-xs text-indigo-600 font-semibold mt-2">
                        This season
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                    🎁
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Clan Trophies</p>
                    <h3 class="text-3xl font-black text-slate-900 mt-2">38.5K</h3>
                    <p class="text-xs text-amber-600 font-semibold mt-2">
                        Current ranking
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                    🏆
                </div>
            </div>
        </div>

    </div>


    {{-- CHARTS --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

        {{-- WAR CHART --}}
        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">

            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-900">War Performance</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Statistik hasil war bulanan
                    </p>
                </div>

                <span class="text-xs font-semibold bg-slate-100 px-3 py-1.5 rounded-lg">
                    Last 6 Months
                </span>
            </div>

            <div class="h-64">
                <canvas id="warChart"></canvas>
            </div>

        </div>


        {{-- WAR SUMMARY --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">

            <h3 class="font-bold text-slate-900">War Summary</h3>
            <p class="text-xs text-slate-500 mt-1">Overall performance</p>

            <div class="mt-6 space-y-5">

                <div>
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-slate-600">Victory</span>
                        <b class="text-emerald-600">128</b>
                    </div>
                    <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-500 rounded-full" style="width:76%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-slate-600">Defeat</span>
                        <b class="text-rose-600">32</b>
                    </div>
                    <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-rose-500 rounded-full" style="width:20%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-slate-600">Draw</span>
                        <b class="text-amber-600">6</b>
                    </div>
                    <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-amber-400 rounded-full" style="width:4%"></div>
                    </div>
                </div>

            </div>

            <div class="mt-7 p-4 bg-indigo-50 rounded-xl">
                <p class="text-xs text-indigo-600 font-semibold">
                    Total Battles
                </p>
                <p class="text-2xl font-black text-indigo-900 mt-1">
                    166
                </p>
            </div>

        </div>

    </div>


    {{-- MEMBER DISTRIBUTION --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">

            <div class="flex justify-between items-center mb-5">
                <div>
                    <h3 class="font-bold text-slate-900">Town Hall Distribution</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Komposisi level Town Hall anggota
                    </p>
                </div>
                <span class="text-xs bg-indigo-50 text-indigo-600 px-3 py-1.5 rounded-lg font-bold">
                    45 Members
                </span>
            </div>

            <div class="space-y-4">

                @foreach([
                    ['TH18', 12, 27, 'bg-amber-500'],
                    ['TH17', 10, 22, 'bg-indigo-500'],
                    ['TH16', 8, 18, 'bg-violet-500'],
                    ['TH15', 7, 16, 'bg-blue-500'],
                    ['TH14', 5, 11, 'bg-emerald-500'],
                    ['TH13', 3, 6, 'bg-rose-500'],
                ] as $th)

                    <div>
                        <div class="flex justify-between text-xs mb-2">
                            <span class="font-bold text-slate-700">{{ $th[0] }}</span>
                            <span class="text-slate-500">{{ $th[1] }} Members ({{ $th[2] }}%)</span>
                        </div>

                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="{{ $th[3] }} h-full rounded-full"
                                 style="width:{{ $th[2] }}%">
                            </div>
                        </div>
                    </div>

                @endforeach

            </div>
        </div>


        {{-- TOP PLAYERS --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">

            <div class="flex justify-between items-center mb-5">
                <div>
                    <h3 class="font-bold text-slate-900">Top Players</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Anggota dengan kontribusi tertinggi
                    </p>
                </div>

                <span class="text-xs text-indigo-600 font-bold">
                    View All →
                </span>
            </div>

            @foreach([
                ['01', 'Warrior King', 'TH18', '5,820', 'bg-amber-100 text-amber-700'],
                ['02', 'Dragon Master', 'TH18', '5,640', 'bg-slate-100 text-slate-700'],
                ['03', 'Dark Legend', 'TH17', '5,420', 'bg-orange-100 text-orange-700'],
                ['04', 'Shadow Hunter', 'TH17', '5,210', 'bg-indigo-100 text-indigo-700'],
                ['05', 'Clash Hero', 'TH16', '4,980', 'bg-emerald-100 text-emerald-700'],
            ] as $player)

                <div class="flex items-center gap-3 py-3 border-b border-slate-100 last:border-0">

                    <div class="w-9 h-9 rounded-xl {{ $player[4] }} flex items-center justify-center text-xs font-black">
                        {{ $player[0] }}
                    </div>

                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-slate-800 truncate">
                            {{ $player[1] }}
                        </p>
                        <p class="text-xs text-slate-400">
                            {{ $player[2] }}
                        </p>
                    </div>

                    <div class="text-right">
                        <p class="text-sm font-bold text-slate-800">
                            {{ $player[3] }}
                        </p>
                        <p class="text-[10px] text-slate-400">Trophies</p>
                    </div>

                </div>

            @endforeach

        </div>

    </div>


    {{-- RECENT WAR --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">

        <div class="flex justify-between items-center mb-5">
            <div>
                <h3 class="font-bold text-slate-900">Recent Clan Wars</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Riwayat pertandingan clan
                </p>
            </div>
            <span class="text-xs font-bold text-indigo-600">
                War History →
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">

                <thead>
                    <tr class="text-xs uppercase text-slate-400 border-b border-slate-100">
                        <th class="py-3 font-semibold">Opponent</th>
                        <th class="py-3 font-semibold text-center">Our Stars</th>
                        <th class="py-3 font-semibold text-center">Enemy Stars</th>
                        <th class="py-3 font-semibold text-center">Destruction</th>
                        <th class="py-3 font-semibold text-right">Result</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @foreach([
                        ['Dragon Force', 45, 39, '98.4%', 'Victory'],
                        ['Night Raiders', 41, 43, '92.6%', 'Defeat'],
                        ['Elite Warriors', 44, 44, '96.8%', 'Draw'],
                        ['Dark Alliance', 45, 38, '99.2%', 'Victory'],
                    ] as $war)

                        <tr>
                            <td class="py-4 font-semibold text-slate-800">
                                {{ $war[0] }}
                            </td>

                            <td class="py-4 text-center font-bold">
                                {{ $war[1] }}
                            </td>

                            <td class="py-4 text-center font-bold text-slate-500">
                                {{ $war[2] }}
                            </td>

                            <td class="py-4 text-center text-slate-600">
                                {{ $war[3] }}
                            </td>

                            <td class="py-4 text-right">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold
                                    {{ $war[4] === 'Victory'
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : ($war[4] === 'Defeat'
                                            ? 'bg-rose-50 text-rose-700'
                                            : 'bg-amber-50 text-amber-700') }}">
                                    {{ $war[4] }}
                                </span>
                            </td>
                        </tr>

                    @endforeach

                </tbody>
            </table>
        </div>

    </div>

</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const canvas = document.getElementById('warChart');

    if (!canvas) return;

    new Chart(canvas, {
        type: 'bar',

        data: {
            labels: ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov'],

            datasets: [
                {
                    label: 'Victory',
                    data: [8, 10, 7, 12, 9, 11],
                    backgroundColor: '#10b981',
                    borderRadius: 6,
                },
                {
                    label: 'Defeat',
                    data: [2, 1, 3, 1, 2, 1],
                    backgroundColor: '#f43f5e',
                    borderRadius: 6,
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        padding: 20
                    }
                }
            },

            scales: {
                x: {
                    grid: { display: false }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: { precision: 0 }
                }
            }
        }
    });

});
</script>
@endpush
