<?php

namespace App\Http\Controllers;

use App\Models\Clasher;
use App\Models\ClasherBuilding;
use App\Models\ThBuilding;
use App\Services\ClashOfClansService;
use Illuminate\Http\Request;
use App\Services\TemplateLabelService;
use App\Services\UpgradeAnalyzerService;
use App\Services\ClasherSyncService;
use App\Http\Requests\StoreClasherRequest;
use App\Jobs\SyncAllTownHallJob;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Requests\SearchClanRequest;

class ClasherController extends Controller
{
    /**
     * Daftar clasher.
     */
    public function index(
        Request $request,
        UpgradeAnalyzerService $upgradeAnalyzer
    ) {
        $status = $request->status ?? 'all';
        $search = $request->search;

        $query = Clasher::withTemplate();

        $query
            ->when(
                $status === 'filled',
                fn ($query) => $query->filledProfile()
            )

            ->when(
                $status === 'empty',
                fn ($query) => $query->emptyProfile()
            )

            ->when(
                $search,
                fn ($query) => $query->where(
                    'name',
                    'like',
                    "%{$search}%"
                )
            );

        $clashers = $query
            ->latest()
            ->paginate(7)
            ->withQueryString();

        /*
         * Daftar akun yang membutuhkan upgrade.
         */
        $upgradeClashers = Clasher::needUpgrade()
            ->where('is_active', true)
            ->with([
                'buildings.building',
                'template.buildings.building',
            ])
            ->orderByDesc('town_hall')
            ->orderBy('name')
            ->get();

        $players = $upgradeAnalyzer->analyze($upgradeClashers);

        $totalPlayers = $players->count();

        

        return view(
            'clashers.index',
            compact(
                'clashers',
                'status',
                'search',
                'players',
                'totalPlayers'
            )
        );
    }


    /**
     * Tambah / sync clasher dari API Clash of Clans.
     */
    public function store(
        StoreClasherRequest $request,
        ClashOfClansService $coc,
        ClasherSyncService $clasherSync
    ) {
        try {

            $data = $coc->getPlayer(
                $request->validated('tag')
            );

        } catch (\Exception $e) {

            return back()
                ->withErrors([
                    'tag' => $e->getMessage(),
                ])
                ->withInput();
        }

        $clasherSync->sync($data);

        return redirect()
            ->route('clashers.index')
            ->with(
                'success',
                'Clasher berhasil disimpan.'
            );
    }


    /**
     * Form data war profile.
     */
    public function warProfile(Clasher $clasher)
    {
        if (! $clasher->is_active) {
        return redirect()
            ->route('clashers.index')
            ->with('error', 'Akun nonaktif tidak dapat mengubah data war profile.');
    }
        $buildings = ThBuilding::with('building')
            ->where(
                'town_hall',
                '<=',
                $clasher->town_hall
            )
            ->orderBy('town_hall')
            ->get()
            ->groupBy('building_id')
            ->map(
                fn ($items) => $items->last()
            );

        /*
         * Level building yang sudah dimiliki clasher.
         */
        $existingLevels = ClasherBuilding::where(
                'clasher_id',
                $clasher->id
            )
            ->get()
            ->keyBy(
                fn ($item) =>
                    $item->building_id . '_' . $item->slot
            );

        /*
         * Jika request AJAX,
         * kembalikan partial form saja.
         */
        if (request()->ajax()) {

            return view(
                'clashers.partials.war-profile-form',
                compact(
                    'clasher',
                    'buildings',
                    'existingLevels'
                )
            );
        }

        return view(
            'clashers.war-profile',
            compact(
                'clasher',
                'buildings',
                'existingLevels'
            )
        );
    }


    /**
     * Simpan data war profile.
     *
     * Setelah data building disimpan,
     * TemplateLabelService langsung menghitung:
     *
     * - label
     * - ready
     * - template
     * - needs_upgrade
     */
    public function saveWarProfile(
        Request $request,
        Clasher $clasher,
        TemplateLabelService $templateLabelService
    ) {

        if (! $clasher->is_active) {
        return redirect()
            ->route('clashers.index')
            ->with(
                'error',
                'Akun nonaktif tidak dapat mengubah data war profile.'
            );
    }
        foreach ($request->levels ?? [] as $buildingId => $slots) {

            foreach ($slots as $slot => $level) {

                ClasherBuilding::updateOrCreate(
                    [
                        'clasher_id' => $clasher->id,
                        'building_id' => $buildingId,
                        'slot' => $slot,
                    ],
                    [
                        'level' => $level,
                    ]
                );
            }
        }

        /*
         * Refresh data clasher beserta building.
         *
         * Penting:
         * Kita harus menggunakan data terbaru setelah
         * updateOrCreate di atas.
         */
        $clasher->load('buildings');

        /*
         * Analisa template.
         */
        $result = $templateLabelService->analyze($clasher);

        /*
         * Simpan hasil analisa.
         */
        $clasher->update([
            'label' => $result['label'],

            /*
             * READY ditentukan sepenuhnya oleh service.
             *
             * TRUE hanya jika seluruh building template
             * sama persis dengan building clasher.
             */
            'is_ready_war' => $result['ready'],

            /*
             * Template terbaik yang digunakan.
             */
            'town_hall_template_id' =>
                $result['template']?->id,

            /*
             * Waktu terakhir profile diperbarui.
             */
            'last_war_profile_update' => now(),

            /*
             * Daftar building yang masih kurang level.
             */
            'upgrade_notes' =>
                $result['needs_upgrade'],
        ]);

        return redirect('/clashers')
            ->with(
                'success',
                'Data bangunan berhasil disimpan.'
            );
    }


    /**
     * Overview kekuatan building clasher.
     */
    public function overview(Request $request)
    {
        $selectedTh = $request->th ?? 'all';

        $query = Clasher::with([
                'clasherBuildings.building'
            ])
            ->has('clasherBuildings');

        if ($selectedTh !== 'all') {
            $query->where(
                'town_hall',
                $selectedTh
            );
        }

        $clashers = $query->get();

        /*
         * Hitung total level building.
         */
        $clashers->each(function ($clasher) {

            $clasher->total_level =
                $clasher->clasherBuildings->sum('level');
        });

        /*
         * Jika memilih TH tertentu:
         * urutkan berdasarkan total level.
         */
        if ($selectedTh !== 'all') {

            $clashers = $clashers
                ->sortBy('total_level')
                ->values();

        } else {

            /*
             * Jika semua TH:
             *
             * TH terbesar dahulu,
             * kemudian total level terkecil.
             */
            $clashers = $clashers
                ->sortBy([
                    ['town_hall', 'desc'],
                    ['total_level', 'asc'],
                ])
                ->values();
        }

        $townHalls = Clasher::select('town_hall')
            ->distinct()
            ->orderByDesc('town_hall')
            ->pluck('town_hall');

        /*
         * Response AJAX.
         */
        if ($request->ajax()) {

            return view(
                'clashers.partials.overview-list',
                compact('clashers')
            )->render();
        }

        return view(
            'clashers.overview',
            compact(
                'clashers',
                'townHalls',
                'selectedTh'
            )
        );
    }


    /**
     * Sinkronisasi label + status ready semua clasher.
     */
    public function syncLabels(
        TemplateLabelService $templateLabelService
    ) {

        /*
         * Ambil semua clasher yang memiliki
         * data building.
         */
        $clashers = Clasher::with('buildings')
            ->has('clasherBuildings')
            ->get();

        $updated = 0;

        foreach ($clashers as $clasher) {

            /*
             * Analisa ulang berdasarkan template.
             */
            $result = $templateLabelService
                ->analyze($clasher);

            /*
             * Simpan seluruh hasil analisa.
             */
            $clasher->update([
                'label' =>
                    $result['label'],

                'is_ready_war' =>
                    $result['ready'],

                'upgrade_notes' =>
                    $result['needs_upgrade'],

                'town_hall_template_id' =>
                    $result['template']?->id,

                'last_war_profile_update' =>
                    now(),
            ]);

            $updated++;
        }

        return back()->with(
            'success',
            "{$updated} clasher berhasil disinkronkan."
        );
    }


    /**
     * Sinkronisasi seluruh Town Hall.
     */
    public function syncAllTownHall()
    {
        SyncAllTownHallJob::dispatch();

        return back()->with(
            'success',
            'Sinkronisasi Town Hall sedang diproses di background.'
        );
    }


    /**
     * Export daftar upgrade ke PDF.
     */
    public function exportPdf(Request $request)
    {
        $query = Clasher::with([
    'buildings.building',
    'template.buildings.building',
])
    ->where('is_active', true)
    ->where('label', 'perlu up');

        /*
         * Filter TH jika diberikan.
         */
        if ($request->filled('th')) {

            $query->where(
                'town_hall',
                $request->th
            );
        }

        $clashers = $query
            ->orderByDesc('town_hall')
            ->orderBy('name')
            ->get();

        $players = collect();

        foreach ($clashers as $clasher) {

            /*
             * Tidak ada template.
             */
            if (!$clasher->template) {
                continue;
            }

            $upgrades = collect();

            foreach (
                $clasher->template->buildings
                as $templateBuilding
            ) {

                /*
                 * Cari building clasher berdasarkan:
                 *
                 * building_id
                 * slot
                 */
                $current = $clasher->buildings->first(
                    function ($building) use ($templateBuilding) {

                        return
                            $building->building_id
                            ==
                            $templateBuilding->building_id

                            &&

                            $building->slot
                            ==
                            $templateBuilding->slot;
                    }
                );

                /*
                 * Building tidak ditemukan.
                 */
                if (!$current) {
                    continue;
                }

                /*
                 * Level clasher masih di bawah template.
                 */
                if (
                    $current->level
                    <
                    $templateBuilding->level
                ) {

                    $upgrades->push([
                        'building' =>
                            $templateBuilding
                                ->building
                                ->name,

                        'slot' =>
                            $templateBuilding->slot,

                        'current' =>
                            $current->level,

                        'target' =>
                            $templateBuilding->level,

                        'difference' =>
                            $templateBuilding->level
                            -
                            $current->level,
                    ]);
                }
            }

            /*
             * Hanya masukkan player yang memang
             * mempunyai daftar upgrade.
             */
            if ($upgrades->isNotEmpty()) {

                $players->push([
                    'player' =>
                        $clasher,

                    'upgrades' =>
                        $upgrades,
                ]);
            }
        }

        $pdf = Pdf::loadView(
            'clashers.partials.pdf',
            [
                'players' => $players,
            ]
        )->setPaper(
            'a4',
            'portrait'
        );

        return $pdf->download(
            'list-upgrade-'
            . now()->format('Y-m-d')
            . '.pdf'
        );
    }

    public function searchClan()
    {
        return view('clashers.search-clan');
    }

    public function fetchClan(
        SearchClanRequest $request,
        ClashOfClansService $coc
    ) {
        try {
            $clan = $coc->getClan($request->validated('tag'));

            return view('clashers.search-clan', compact('clan'));
        } catch (\Exception $e) {
            return back()
                ->withErrors(['tag' => $e->getMessage()])
                ->withInput();
        }
    }


    public function storeClanMembers( Request $request, ClashOfClansService $coc, ClasherSyncService $clasherSync) {
        $tagsInput = $request->input('tags', []);

        if (empty($tagsInput)) {
            return back()->with('error', 'Tidak ada tag clasher untuk disimpan.');
        }

        // 1. Ambil tag yang SUDAH terdaftar di DB
        $existingTags = Clasher::whereIn('tag', $tagsInput)
            ->pluck('tag')
            ->toArray();

        // 2. Filter HANYA tag yang BELUM terdaftar
        $unregisteredTags = array_diff($tagsInput, $existingTags);

        if (empty($unregisteredTags)) {
            return back()->with('info', 'Semua anggota dari daftar ini sudah terdaftar di database.');
        }

        $savedCount = 0;
        $failedCount = 0;

        // 3. Loop dan simpan HANYA tag yang belum terdaftar
        foreach ($unregisteredTags as $tag) {
            try {
                // Fetch detail player dari API CoC
                $playerData = $coc->getPlayer($tag);

                // Sync / simpan ke database
                $clasherSync->sync($playerData);

                $savedCount++;
            } catch (\Exception $e) {
                $failedCount++;
            }
        }

        return redirect()->route('clashers.index')->with(
            'success',
            "Berhasil menyimpan {$savedCount} clasher baru." . ($failedCount > 0 ? " ({$failedCount} gagal diproses)" : "")
        );
    }

    public function checkMembers(Request $request, ClashOfClansService $coc)
    {
        $tag = $request->input('clan_tag');

        if (!$tag) {
            return back()->with('error', 'Tag Clan tidak ditemukan.');
        }

        try {
            $clan = $coc->getClan($tag);
            $memberList = collect($clan['memberList'] ?? []);

            // Ambil semua tag anggota dari API CoC
            $apiTags = $memberList->pluck('tag')->toArray();

            // Cari tag yang sudah terdaftar di database
            $registeredTags = Clasher::whereIn('tag', $apiTags)->pluck('tag')->toArray();

            // Pisahkan anggota terdaftar dan belum terdaftar
            $registeredMembers = $memberList->whereIn('tag', $registeredTags)->values();
            $unregisteredMembers = $memberList->whereNotIn('tag', $registeredTags)->values();

            // Simpan hasil pemeriksaan dan data anggota belum terdaftar di session
            $info = [
                'clan_name' => $clan['name'],
                'clan_tag' => $clan['tag'],
                'total_members' => $memberList->count(),
                'registered_count' => $registeredMembers->count(),
                'unregistered_count' => $unregisteredMembers->count(),
                'unregistered_tags' => $unregisteredMembers->pluck('tag')->toArray(),
            ];

            return view('clashers.search-clan', compact('clan'))
                ->with('info', $info);

        } catch (\Exception $e) {
            return back()->withErrors(['tag' => $e->getMessage()]);
        }
    }

   public function activeAccounts(Request $request)
{
    $thSummary = Clasher::where('is_active', true)
        ->selectRaw('town_hall, count(*) as total')
        ->groupBy('town_hall')
        ->orderByDesc('town_hall')
        ->get();

    $selectedTh = $request->get('th');

    $query = Clasher::where('is_active', true)
        ->withCount('clasherBuildings');

    if ($selectedTh) {
        $query->where('town_hall', $selectedTh);
    }

    $clashers = $query->orderByDesc('town_hall')
        ->orderBy('name')
        ->paginate(12)
        ->withQueryString();

    $buildingBenchmarks = collect();
    
    if ($selectedTh) {
        // PERBAIKAN: Ambil semua bangunan dari TH 1 s/d TH terpilih (Warisan)
        $allThBuildings = ThBuilding::with('building')
            ->where('town_hall', '<=', $selectedTh)
            ->get()
            ->groupBy('building_id')
            ->map(fn ($items) => $items->last()); // Ambil metadata bangunan terbaru

        $activeClashersInTh = Clasher::where('is_active', true)
            ->where('town_hall', $selectedTh)
            ->with('clasherBuildings')
            ->get();

        foreach ($allThBuildings as $thBuilding) {
            $buildingId = $thBuilding->building_id;
            $maxLevel = 0;
            $bestOwner = '-';

            foreach ($activeClashersInTh as $clasherItem) {
                $userMaxLvl = $clasherItem->clasherBuildings
                    ->where('building_id', $buildingId)
                    ->max('level');

                if ($userMaxLvl && $userMaxLvl > $maxLevel) {
                    $maxLevel = $userMaxLvl;
                    $bestOwner = $clasherItem->name;
                }
            }

            // Fallback: Jika belum ada akun di TH ini yang mengisi, pakai max level global
            if ($maxLevel === 0) {
                $globalMax = ClasherBuilding::where('building_id', $buildingId)->max('level');
                if ($globalMax) {
                    $maxLevel = $globalMax;
                    $bestOwner = 'Sampel Global';
                } else {
                    $maxLevel = $thBuilding->max_level;
                    $bestOwner = 'Standar TH ' . $thBuilding->town_hall;
                }
            }

            $buildingBenchmarks->put($buildingId, [
                'building_name'   => $thBuilding->building->name,
                'is_priority'     => $thBuilding->building->is_priority,
                'suggested_level' => $maxLevel,
                'sample_from'     => $bestOwner,
            ]);
        }
    }

    return view('clashers.active-accounts', compact(
        'clashers',
        'thSummary',
        'selectedTh',
        'buildingBenchmarks'
    ));
}

public function detailModal(Clasher $clasher)
{
    $userBuildings = $clasher->clasherBuildings()
        ->with('building')
        ->get()
        ->groupBy('building_id');

    // PERBAIKAN: Ambil semua daftar bangunan sampai level TH clasher ini (Warisan)
    $thBuildings = ThBuilding::with('building')
        ->where('town_hall', '<=', $clasher->town_hall)
        ->get()
        ->groupBy('building_id')
        ->map(fn ($items) => $items->last());

    $allClashersInTh = Clasher::where('is_active', true)
        ->where('town_hall', $clasher->town_hall)
        ->with('clasherBuildings')
        ->get();

    $mappedBuildings = $thBuildings->map(function ($target) use ($userBuildings, $allClashersInTh) {
        $buildingId = $target->building_id;
        $items = $userBuildings->get($buildingId, collect());

        $suggestedLvl = 0;
        foreach ($allClashersInTh as $c) {
            $maxLvl = $c->clasherBuildings->where('building_id', $buildingId)->max('level');
            if ($maxLvl > $suggestedLvl) {
                $suggestedLvl = $maxLvl;
            }
        }

        // Fallback jika belum ada sampel di TH ini
        if ($suggestedLvl === 0) {
            $suggestedLvl = ClasherBuilding::where('building_id', $buildingId)->max('level') ?? $target->max_level;
        }

        return [
            'building_name'   => $target->building->name,
            'is_priority'     => (bool) $target->building->is_priority,
            'suggested_level' => $suggestedLvl,
            'slots'           => $items->pluck('level', 'slot')->toArray(),
        ];
    });

    $priorityBuildings = $mappedBuildings->where('is_priority', true)->values();
    $nonPriorityBuildings = $mappedBuildings->where('is_priority', false)->values();

    return view(
        'clashers.partials.detail-modal-content',
        compact('clasher', 'priorityBuildings', 'nonPriorityBuildings')
    )->render();
}

   public function exportThAnalysisPdf(Request $request)
{
    $selectedTh = (int) $request->get('th', 10);

    // 1. Ambil akun aktif di TH terpilih
    $clashers = Clasher::where('is_active', true)
        ->where('town_hall', $selectedTh)
        ->with(['clasherBuildings.building'])
        ->get();

    // 2. PERBAIKAN WARISAN: Ambil seluruh daftar bangunan dari TH 1 s/d TH terpilih
    $allThBuildings = ThBuilding::with('building')
        ->where('town_hall', '<=', $selectedTh)
        ->get()
        ->groupBy('building_id')
        ->map(fn ($items) => $items->last());

    // 3. Hitung sampel level tertinggi per jenis bangunan
    $buildingBenchmarks = [];
    foreach ($allThBuildings as $buildingId => $thBuilding) {
        $maxLevel = 0;
        $bestOwner = '-';

        foreach ($clashers as $clasher) {
            $userMax = $clasher->clasherBuildings
                ->where('building_id', $buildingId)
                ->max('level');

            if ($userMax && $userMax > $maxLevel) {
                $maxLevel = $userMax;
                $bestOwner = $clasher->name;
            }
        }

        // Fallback jika belum ada yang isi data di TH ini
        if ($maxLevel === 0) {
            $globalMax = ClasherBuilding::where('building_id', $buildingId)->max('level');
            if ($globalMax) {
                $maxLevel = $globalMax;
                $bestOwner = 'Sampel Global';
            } else {
                $maxLevel = $thBuilding->max_level;
                $bestOwner = 'Standar TH ' . $thBuilding->town_hall;
            }
        }

        $buildingBenchmarks[$buildingId] = [
            'building_name'   => $thBuilding->building->name,
            'is_priority'     => (bool) $thBuilding->building->is_priority,
            'suggested_level' => $maxLevel,
            'sample_from'     => $bestOwner,
        ];
    }

    // 4. Evaluasi setiap akun terhadap benchmark warisan
    $analysisResults = $clashers->map(function ($clasher) use ($buildingBenchmarks) {
        $evaluations = [];
        $totalDeficit = 0;
        $needsUpgrade = false;

        foreach ($buildingBenchmarks as $buildingId => $benchmark) {
            $suggestedLvl = $benchmark['suggested_level'];

            $userBuildings = $clasher->clasherBuildings->where('building_id', $buildingId);
            $currentLvl = $userBuildings->isNotEmpty() ? $userBuildings->min('level') : 0;

            $diff = max(0, $suggestedLvl - $currentLvl);
            if ($diff > 0) {
                $totalDeficit += $diff;
                $needsUpgrade = true;
            }

            $evaluations[] = [
                'building_name' => $benchmark['building_name'],
                'is_priority'   => $benchmark['is_priority'],
                'current_level' => $currentLvl,
                'suggested_lvl' => $suggestedLvl,
                'deficit'       => $diff,
            ];
        }

        return [
            'clasher'       => $clasher,
            'needs_upgrade' => $needsUpgrade,
            'total_deficit' => $totalDeficit,
            'evaluations'   => $evaluations,
        ];
    });

    // 5. Generate PDF View
    $pdf = Pdf::loadView('clashers.partials.th-analysis-pdf', [
        'selectedTh'         => $selectedTh,
        'buildingBenchmarks' => $buildingBenchmarks,
        'analysisResults'   => $analysisResults,
        'generatedAt'       => now()->format('d M Y H:i'),
    ])->setPaper('a4', 'landscape');

    return $pdf->download("laporan-analisis-th-{$selectedTh}-" . now()->format('Ymd-His') . ".pdf");
}
   
}

