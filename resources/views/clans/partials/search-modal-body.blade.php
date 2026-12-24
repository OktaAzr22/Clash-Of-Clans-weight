@if ($apiError)
    <!-- Header Modal Error -->
    <div class="px-6 py-4 bg-rose-50 border-b border-rose-200 flex items-center justify-between gap-4 shrink-0">
        <div class="flex items-center gap-3">
            <div class="grid h-9 w-9 place-items-center rounded-xl bg-rose-100 text-rose-600 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-rose-900">Gagal Mengambil Data Clan</h3>
                <p class="text-xs font-mono text-rose-700">Tag Pencarian: {{ $searchTag }}</p>
            </div>
        </div>

        <button type="button"
                onclick="ClanModalUI.close()"
                aria-label="Tutup modal"
                class="p-2 rounded-xl text-rose-500 hover:bg-rose-100 hover:text-rose-800 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Body Modal Error -->
    <div class="p-6 text-sm text-slate-700">
        <p class="leading-relaxed">{{ $apiError }}</p>
        <div class="mt-5 flex justify-end">
            <button type="button"
                    onclick="ClanModalUI.close()"
                    class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2 rounded-lg transition">
                Tutup &amp; Ubah Tag
            </button>
        </div>
    </div>
@elseif ($clan)
    <!-- Header Modal Hasil Pencarian -->
    <div class="px-5 sm:px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-start sm:items-center justify-between gap-4 shrink-0">
        <div class="flex items-center gap-3.5 min-w-0">
            @if (!empty($clan['badgeUrls']['medium']))
                <img src="{{ $clan['badgeUrls']['medium'] }}" alt="Badge {{ $clan['name'] }}" class="w-14 h-14 object-contain shrink-0">
            @endif
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 truncate">{{ $clan['name'] }}</h3>
                    <span class="font-mono text-xs font-bold bg-white text-slate-700 px-2 py-0.5 rounded-md border border-slate-200">
                        {{ $clan['tag'] }}
                    </span>
                    <span class="text-xs font-bold bg-amber-100 text-amber-800 px-2.5 py-0.5 rounded-full">
                        Level {{ $clan['clanLevel'] ?? '-' }}
                    </span>
                    <span class="text-xs font-semibold bg-indigo-50 text-indigo-700 px-2.5 py-0.5 rounded-full capitalize">
                        {{ $clan['type'] ?? '-' }}
                    </span>
                </div>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 mt-1">
                    <span>Lokasi: <strong class="text-slate-700">{{ $clan['location']['name'] ?? 'Tidak diatur' }}</strong></span>
                    <span>War League: <strong class="text-slate-700">{{ $clan['warLeague']['name'] ?? '-' }}</strong></span>
                    <span>Syarat TH: <strong class="text-slate-700">TH {{ $clan['requiredTownhallLevel'] ?? '-' }}</strong></span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <form method="POST" action="{{ route('clans.store') }}" data-ajax-modal-form data-no-loader class="hidden sm:block">
                @csrf
                <input type="hidden" name="clan_tag" value="{{ $clan['tag'] }}">
                <button type="submit"
                        class="{{ $savedClan ? 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }} text-xs font-semibold px-3.5 py-2 rounded-lg transition">
                    {{ $savedClan ? 'Perbarui Data Clan' : '+ Simpan Clan' }}
                </button>
            </form>

            @if ($savedClan)
                <a href="{{ route('clans.show', $savedClan) }}"
                   class="hidden md:inline-block bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-3.5 py-2 rounded-lg transition">
                    Kelola Detail
                </a>
            @endif

            <button type="button"
                    onclick="ClanModalUI.close()"
                    aria-label="Tutup modal"
                    class="p-2 rounded-xl text-slate-500 hover:bg-slate-200/70 hover:text-slate-800 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Body Modal (Scrollable) -->
    <div id="clanModalScrollBody" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-6">
        <!-- Tombol Aksi Mobile -->
        <div class="flex flex-wrap gap-2 sm:hidden">
            <form method="POST" action="{{ route('clans.store') }}" data-ajax-modal-form data-no-loader class="flex-1">
                @csrf
                <input type="hidden" name="clan_tag" value="{{ $clan['tag'] }}">
                <button type="submit"
                        class="w-full {{ $savedClan ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-indigo-600 text-white' }} text-xs font-semibold px-3.5 py-2 rounded-lg transition">
                    {{ $savedClan ? 'Perbarui Data Clan' : '+ Simpan Clan' }}
                </button>
            </form>

            @if ($savedClan)
                <a href="{{ route('clans.show', $savedClan) }}"
                   class="flex-1 text-center bg-slate-900 text-white text-xs font-semibold px-3.5 py-2 rounded-lg transition">
                    Kelola Detail
                </a>
            @endif
        </div>

        @if (!empty($clan['description']))
            <p class="text-xs sm:text-sm text-slate-600 bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 leading-relaxed">
                {{ $clan['description'] }}
            </p>
        @endif

        <!-- Statistik Ringkas Clan -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                <div class="text-[11px] font-bold uppercase text-slate-400">Anggota</div>
                <div class="text-lg font-extrabold text-slate-900 mt-0.5">{{ $clan['members'] ?? 0 }} / 50</div>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                <div class="text-[11px] font-bold uppercase text-slate-400">Clan Points</div>
                <div class="text-lg font-extrabold text-indigo-700 mt-0.5">{{ number_format($clan['clanPoints'] ?? 0) }}</div>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                <div class="text-[11px] font-bold uppercase text-slate-400">War Wins</div>
                <div class="text-lg font-extrabold text-emerald-700 mt-0.5">{{ number_format($clan['warWins'] ?? 0) }}</div>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                <div class="text-[11px] font-bold uppercase text-slate-400">War Win Streak</div>
                <div class="text-lg font-extrabold text-amber-600 mt-0.5">{{ $clan['warWinStreak'] ?? 0 }}</div>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                <div class="text-[11px] font-bold uppercase text-slate-400">War Losses</div>
                <div class="text-lg font-extrabold text-slate-700 mt-0.5">
                    {{ ($clan['isWarLogPublic'] ?? false) ? number_format($clan['warLosses'] ?? 0) : 'Privat' }}
                </div>
            </div>
        </div>

        <!-- Tabel Daftar Anggota Clan -->
        <div class="rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h4 class="text-sm font-bold text-slate-800">Daftar Anggota Clan ({{ count($clan['memberList'] ?? []) }} Pemain)</h4>
                    <p class="text-xs text-slate-500">Klik <strong>+ Simpan ke DB</strong> untuk mendaftarkan anggota tanpa menutup modal.</p>
                </div>

                <form method="POST" action="{{ route('clans.import-bulk') }}"
                      data-ajax-modal-form
                      data-no-loader
                      data-confirm="Daftarkan atau perbarui seluruh {{ $clan['members'] ?? 0 }} anggota clan ini ke database lokal?">
                    @csrf
                    <input type="hidden" name="clan_tag" value="{{ $clan['tag'] }}">
                    <button type="submit"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3.5 py-2 rounded-lg transition">
                        + Daftarkan Semua Member ({{ $clan['members'] ?? 0 }})
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-3.5 py-2.5">#</th>
                            <th class="px-3.5 py-2.5">Nama Pemain</th>
                            <th class="px-3.5 py-2.5">Tag</th>
                            <th class="px-3.5 py-2.5">Jabatan</th>
                            <th class="px-3.5 py-2.5">TH</th>
                            <th class="px-3.5 py-2.5">Trophies</th>
                            <th class="px-3.5 py-2.5">Donasi</th>
                            <th class="px-3.5 py-2.5">Status DB</th>
                            <th class="px-3.5 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($clan['memberList'] ?? [] as $member)
                            @php
                                $mTag = \App\Models\CocAccount::normalizeTag((string) ($member['tag'] ?? ''));
                                $localAcc = $registeredMap[$mTag] ?? null;
                                $roleMap = [
                                    'leader' => ['Leader', 'bg-rose-100 text-rose-800'],
                                    'coLeader' => ['Co-Leader', 'bg-amber-100 text-amber-800'],
                                    'admin' => ['Elder', 'bg-sky-100 text-sky-800'],
                                    'member' => ['Member', 'bg-slate-100 text-slate-700'],
                                ];
                                [$roleText, $roleBadge] = $roleMap[$member['role'] ?? 'member'] ?? [$member['role'] ?? '-', 'bg-slate-100 text-slate-700'];
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-3.5 py-2.5 text-slate-500 font-semibold">{{ $member['clanRank'] ?? $loop->iteration }}</td>
                                <td class="px-3.5 py-2.5 font-bold text-slate-900 whitespace-nowrap">{{ $member['name'] ?? '-' }}</td>
                                <td class="px-3.5 py-2.5 font-mono text-xs font-semibold text-indigo-700 whitespace-nowrap">{{ $mTag }}</td>
                                <td class="px-3.5 py-2.5 whitespace-nowrap">
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ $roleBadge }}">{{ $roleText }}</span>
                                </td>
                                <td class="px-3.5 py-2.5 whitespace-nowrap">
                                    <span class="bg-amber-100 text-amber-800 text-[11px] font-bold px-2 py-0.5 rounded-full">
                                        TH {{ $member['townHallLevel'] ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-3.5 py-2.5 font-semibold text-slate-700 whitespace-nowrap">{{ number_format($member['trophies'] ?? 0) }}</td>
                                <td class="px-3.5 py-2.5 text-xs text-slate-600 whitespace-nowrap">
                                    <span class="text-emerald-700 font-bold">{{ number_format($member['donations'] ?? 0) }}</span>
                                    /
                                    <span>{{ number_format($member['donationsReceived'] ?? 0) }}</span>
                                </td>
                                <td class="px-3.5 py-2.5 whitespace-nowrap">
                                    @if ($localAcc)
                                        <span class="bg-emerald-100 text-emerald-800 text-[11px] font-bold px-2 py-0.5 rounded-full">
                                            Terdaftar
                                        </span>
                                    @else
                                        <span class="bg-slate-100 text-slate-500 text-[11px] font-semibold px-2 py-0.5 rounded-full">
                                            Belum Ada
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                                    @if ($localAcc)
                                        <a href="{{ route('accounts.show', $localAcc) }}"
                                           class="inline-block bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold px-2.5 py-1 rounded-lg transition">
                                            Lihat Akun
                                        </a>
                                    @else
                                        <form method="POST" action="{{ route('clans.import-member') }}" data-ajax-modal-form data-no-loader class="inline">
                                            @csrf
                                            <input type="hidden" name="tag" value="{{ $mTag }}">
                                            <input type="hidden" name="name" value="{{ $member['name'] ?? '' }}">
                                            <input type="hidden" name="town_hall_level" value="{{ $member['townHallLevel'] ?? '' }}">
                                            <input type="hidden" name="clan_tag" value="{{ $clan['tag'] ?? '' }}">
                                            <input type="hidden" name="clan_name" value="{{ $clan['name'] ?? '' }}">
                                            <input type="hidden" name="role" value="{{ $member['role'] ?? '' }}">
                                            <button type="submit"
                                                    class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-2.5 py-1 rounded-lg transition">
                                                + Simpan ke DB
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif