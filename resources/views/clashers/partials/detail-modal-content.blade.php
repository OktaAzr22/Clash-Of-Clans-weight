<div class="space-y-6">
    {{-- Header Profil --}}
    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h3 class="text-xl font-bold text-slate-800">{{ $clasher->name }}</h3>
                <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 text-xs font-bold">TH {{ $clasher->town_hall }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">Tag: <strong class="text-slate-700">{{ $clasher->tag }}</strong> | Clan: <strong class="text-slate-700">{{ $clasher->clan_name ?? 'Tanpa Clan' }}</strong></p>
        </div>

        <div class="grid grid-cols-4 gap-2 text-center text-xs">
            <div class="bg-white border px-3 py-1.5 rounded-lg"><span class="block text-slate-400">King</span><span class="font-bold">Lvl {{ $clasher->king ?? 0 }}</span></div>
            <div class="bg-white border px-3 py-1.5 rounded-lg"><span class="block text-slate-400">Queen</span><span class="font-bold">Lvl {{ $clasher->queen ?? 0 }}</span></div>
            <div class="bg-white border px-3 py-1.5 rounded-lg"><span class="block text-slate-400">Warden</span><span class="font-bold">Lvl {{ $clasher->warden ?? 0 }}</span></div>
            <div class="bg-white border px-3 py-1.5 rounded-lg"><span class="block text-slate-400">RC</span><span class="font-bold">Lvl {{ $clasher->champion ?? 0 }}</span></div>
        </div>
    </div>

    {{-- Bangunan Non-Priority --}}
    <div>
        <h4 class="text-sm font-bold text-slate-700 mb-3 flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span> Bangunan Non-Priority</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @forelse($nonPriorityBuildings as $item)
                <div class="bg-white p-3 rounded-xl border border-slate-200 flex items-center justify-between">
                    <div>
                        <p class="font-semibold text-slate-800 text-sm">{{ $item['building_name'] }}</p>
                        <p class="text-xs text-slate-400">Saran: Lvl {{ $item['suggested_level'] }}</p>
                    </div>
                    <div class="text-right">
                        @if(empty($item['slots']))
                            <span class="text-xs text-slate-400 italic">Belum diisi</span>
                        @else
                            <div class="flex flex-wrap gap-1 justify-end">
                                @foreach($item['slots'] as $slot => $lvl)
                                    <span class="px-2 py-1 text-xs font-bold rounded {{ $lvl >= $item['suggested_level'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}" title="Slot {{ $slot }}">
                                        Lvl {{ $lvl }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center text-xs text-slate-400 py-3">Belum ada data.</div>
            @endforelse
        </div>
    </div>

    {{-- Bangunan Priority --}}
    <div>
        <h4 class="text-sm font-bold text-slate-700 mb-3 flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Bangunan Priority</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @forelse($priorityBuildings as $item)
                <div class="bg-amber-50/40 p-3 rounded-xl border border-amber-200 flex items-center justify-between">
                    <div>
                        <p class="font-semibold text-slate-800 text-sm">{{ $item['building_name'] }}</p>
                        <p class="text-xs text-amber-700">Saran: Lvl {{ $item['suggested_level'] }}</p>
                    </div>
                    <div class="text-right">
                        @if(empty($item['slots']))
                            <span class="text-xs text-slate-400 italic">Belum diisi</span>
                        @else
                            <div class="flex flex-wrap gap-1 justify-end">
                                @foreach($item['slots'] as $slot => $lvl)
                                    <span class="px-2 py-1 text-xs font-bold rounded {{ $lvl >= $item['suggested_level'] ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}" title="Slot {{ $slot }}">
                                        Lvl {{ $lvl }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center text-xs text-slate-400 py-3">Belum ada data.</div>
            @endforelse
        </div>
    </div>

    <div class="flex justify-end border-t border-slate-200 pt-4 mt-6">
        <a href="{{ route('clashers.war-profile', $clasher->id) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs rounded-xl transition flex items-center gap-2">
            <i class="fa-solid fa-pen-to-square"></i> Edit Data Bangunan
        </a>
    </div>
</div>