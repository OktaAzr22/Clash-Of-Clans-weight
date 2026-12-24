<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocAccountItem;
use App\Models\CocAccountPriority;
use App\Models\CocItemDefinition;
use App\Models\CocMineralLog;
use App\Models\CocSubCategory;
use App\Models\CocThMaxStandard;
use App\Services\ClashOfClansApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use RuntimeException;

class CocAccountController extends Controller
{
    public const CATEGORY_LABELS = [
        'buildings' => 'Bangunan Home Village',
        'building_variants' => 'Varian Bangunan Home Village',
        'heroes' => 'Heroes (Home Village)',
        'pets' => 'Hero Pets',
        'equipment' => 'Hero Equipment',
        'units' => 'Pasukan (Troops)',
        'siege_machines' => 'Siege Machines',
        'spells' => 'Spells',
        'buildings2' => 'Bangunan Builder Base',
        'building_variants2' => 'Varian Bangunan Builder Base',
        'traps2' => 'Jebakan Builder Base',
        'units2' => 'Pasukan Builder Base',
        'heroes2' => 'Heroes Builder Base',
        'decos2' => 'Dekorasi Builder Base',
        'obstacles2' => 'Rintangan Builder Base',
        'skins2' => 'Skins Builder Base',
        'sceneries2' => 'Sceneries Builder Base',
    ];

    /**
     * Daftar item_code khusus bangunan pertahanan (fallback jika sub_category belum diisi)
     */
    private const DEFENSE_ITEM_CODES = [
        '1000008', // Cannon
        '1000009', // Archer Tower
        '1000011', // Wizard Tower
        '1000012', // Air Defense
        '1000013', // Mortar
        '1000019', // Hidden Tesla
        '1000021', // X-Bow
        '1000027', // Inferno Tower
        '1000028', // Air Sweeper
        '1000031', // Eagle Artillery
        '1000032', // Bomb Tower
        '1000067', // Scattershot
        '1000072', // Spell Tower
        '1000077', // Monolith
        '1000084', // Multi-Archer Tower
        '1000085', // Ricochet Cannon
        '1000089', // Firespitter
        '1000097', // Multi-Gear Tower
    ];

    public function index(Request $request)
    {
        $search    = trim((string) $request->input('search', ''));
        $thFilter  = $request->input('th');
        $warFilter = (string) $request->input('war_filter', 'all');

        $query = CocAccount::query()->withCount('items');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('tag', 'like', "%{$search}%")
                  ->orWhere('clan_name', 'like', "%{$search}%")
                  ->orWhere('clan_tag', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($thFilter !== null && $thFilter !== '') {
            $query->where('town_hall_level', (int) $thFilter);
        }

        if ($warFilter === 'roster') {
            $query->where('is_war_roster', true);
        } elseif ($warFilter === 'needs_update') {
            $query->where('needs_mineral_update', true);
        }

        $accounts = $query->orderByDesc('updated_at')->paginate(15)->withQueryString();

        // Hitung Progres Max Akun & siapkan data modal Detail & Prioritas
        $modalData = $this->attachMaxProgressAndModalData($accounts->getCollection());

        $availableTh = CocAccount::whereNotNull('town_hall_level')
            ->distinct()
            ->orderByDesc('town_hall_level')
            ->pluck('town_hall_level');

        $warRosterCount          = CocAccount::where('is_war_roster', true)->count();
        $needsMineralUpdateCount = CocAccount::where('needs_mineral_update', true)->count();

        return view('accounts.index', compact(
            'accounts',
            'modalData',
            'search',
            'thFilter',
            'availableTh',
            'warFilter',
            'warRosterCount',
            'needsMineralUpdateCount'
        ));
    }

    /**
     * Menghitung persentase progres maksimal bangunan Home Village dan membangun
     * payload modal Detail Bangunan & Pilih Prioritas Upgrade untuk setiap akun.
     */
    private function attachMaxProgressAndModalData(Collection $accounts): array
    {
        foreach ($accounts as $account) {
            $account->max_progress_no_wall = null;
            $account->max_progress_current = 0;
            $account->max_progress_target  = 0;
            $account->has_th_standards     = false;
            $account->priority_count       = 0;
        }

        if ($accounts->isEmpty()) {
            return [];
        }

        $relevantThs = $accounts->pluck('town_hall_level')
            ->filter(fn ($th) => $th !== null && (int) $th > 0)
            ->map(fn ($th) => (int) $th)
            ->unique()
            ->values();

        if ($relevantThs->isEmpty()) {
            return [];
        }

        $buildingCodes = CocItemDefinition::where('category', 'buildings')->pluck('item_code');

        $standardsByTh = CocThMaxStandard::with('definition.subCategory')
            ->whereIn('town_hall_level', $relevantThs)
            ->whereIn('item_code', $buildingCodes)
            ->get()
            ->groupBy('town_hall_level');

        $itemsByAccount = CocAccountItem::whereIn('coc_account_id', $accounts->pluck('id'))
            ->where('category', 'buildings')
            ->get()
            ->groupBy('coc_account_id')
            ->map(fn (Collection $items) => $items->keyBy('item_code'));

        $prioritiesByAccount = CocAccountPriority::whereIn('coc_account_id', $accounts->pluck('id'))
            ->get()
            ->groupBy('coc_account_id')
            ->map(fn (Collection $items) => $items->pluck('target_level', 'item_code'));

        $modalData = [];

        foreach ($accounts as $account) {
            $th = (int) ($account->town_hall_level ?? 0);
            if ($th <= 0) {
                continue;
            }

            $standards         = $standardsByTh->get($th, collect());
            $ownedItems        = $itemsByAccount->get($account->id, collect());
            $accountPriorities = $prioritiesByAccount->get($account->id, collect());

            $account->priority_count = $accountPriorities->count();

            if ($standards->isEmpty()) {
                continue;
            }

            $eval = $this->evaluateAccountStandards($standards, $ownedItems);
            $account->has_th_standards = true;

            if ($ownedItems->isNotEmpty() && $eval['non_wall_target'] > 0) {
                $account->max_progress_no_wall = $eval['progress_without_wall'];
                $account->max_progress_current = $eval['non_wall_earned'];
                $account->max_progress_target  = $eval['non_wall_target'];
            }

            $modalData[$account->id] = [
                'id'                    => $account->id,
                'name'                  => $account->name ?? $account->tag,
                'tag'                   => $account->tag,
                'town_hall_level'       => $th,
                'th_image'              => $this->resolveThImageUrl($th),
                'is_fully_max'          => $eval['is_fully_max'],
                'total_missing_levels'  => $eval['total_missing_levels'],
                'progress_without_wall' => $eval['progress_without_wall'],
                'progress_wall_only'    => $eval['progress_wall_only'],
                'progress_overall'      => $eval['progress_overall'],
                'items'                 => $eval['items'],
                'priorities'            => $accountPriorities->all(),
                'sync_url'              => route('upgrade-priorities.sync-account', $account->id),
            ];
        }

        return $modalData;
    }

    private function evaluateAccountStandards(Collection $standards, Collection $ownedItems): array
    {
        $nonWallEarned      = 0;
        $nonWallTarget      = 0;
        $wallEarned         = 0;
        $wallTarget         = 0;
        $totalMissingLevels = 0;
        $itemsList          = [];

        foreach ($standards as $std) {
            $owned           = $ownedItems->get($std->item_code);
            $itemName        = $std->definition?->item_name ?? $owned?->item_name ?? (string) $std->item_code;
            $subCategoryName = $std->definition?->subCategory?->name;

            $maxCount     = (int) $std->max_count;
            $maxLevel     = (int) $std->max_level;
            $targetPoints = $maxCount * $maxLevel;

            $ownedCount   = $owned ? (int) $owned->total_count : 0;
            $earnedPoints = min($targetPoints, $this->calculateEarnedPoints($owned, $maxLevel));

            $missingCount  = max(0, $maxCount - $ownedCount);
            $missingLevels = max(0, $targetPoints - $earnedPoints);
            $isItemMax     = ($missingCount === 0 && $missingLevels === 0);

            $totalMissingLevels += $missingLevels;

            if ((string) $std->item_code === '1000010' || strtolower($itemName) === 'wall') {
                $wallEarned += $earnedPoints;
                $wallTarget += $targetPoints;
            } else {
                $nonWallEarned += $earnedPoints;
                $nonWallTarget += $targetPoints;
            }

            $isDefense = $this->isDefenseBuilding((string) $std->item_code, $subCategoryName);

            $itemsList[] = [
                'item_code'        => $std->item_code,
                'item_name'        => $itemName,
                'sub_category'     => $subCategoryName ?? ($isDefense ? 'Pertahanan' : 'Non-Pertahanan'),
                'is_defense'       => $isDefense,
                'owned_count'      => $ownedCount,
                'max_count'        => $maxCount,
                'missing_count'    => $missingCount,
                'max_level'        => $maxLevel,
                'missing_levels'   => $missingLevels,
                'levels_summary'   => $this->formatLevelsSummary($owned),
                'levels_breakdown' => $this->extractLevelsBreakdown($owned),
                'percentage'       => $targetPoints > 0 ? round(($earnedPoints / $targetPoints) * 100, 1) : 100.0,
                'is_max'           => $isItemMax,
            ];
        }

        usort($itemsList, fn ($a, $b) => [$a['is_max'], $a['item_name']] <=> [$b['is_max'], $b['item_name']]);

        $totalTarget = $nonWallTarget + $wallTarget;
        $totalEarned = $nonWallEarned + $wallEarned;

        return [
            'is_fully_max'          => $totalMissingLevels === 0,
            'total_missing_levels'  => $totalMissingLevels,
            'non_wall_earned'       => $nonWallEarned,
            'non_wall_target'       => $nonWallTarget,
            'progress_without_wall' => $nonWallTarget > 0 ? round(($nonWallEarned / $nonWallTarget) * 100, 2) : 0,
            'progress_wall_only'    => $wallTarget > 0 ? round(($wallEarned / $wallTarget) * 100, 2) : 0,
            'progress_overall'      => $totalTarget > 0 ? round(($totalEarned / $totalTarget) * 100, 2) : 0,
            'items'                 => $itemsList,
        ];
    }

    private function extractLevelsBreakdown(?CocAccountItem $owned): array
    {
        if (!$owned) {
            return [];
        }

        $details = is_string($owned->levels_detail)
            ? json_decode($owned->levels_detail, true)
            : $owned->levels_detail;

        if (!is_array($details) || empty($details)) {
            $cnt = (int) ($owned->total_count ?? 0);
            $lvl = (int) ($owned->max_level ?? 0);
            return $cnt > 0 ? [['lvl' => $lvl, 'count' => $cnt]] : [];
        }

        $grouped = [];
        foreach ($details as $entry) {
            $lvl = (int) ($entry['lvl'] ?? 0);
            $cnt = (int) ($entry['count'] ?? 1);
            $grouped[$lvl] = ($grouped[$lvl] ?? 0) + $cnt;
        }

        krsort($grouped);

        $result = [];
        foreach ($grouped as $lvl => $cnt) {
            $result[] = [
                'lvl'   => (int) $lvl,
                'count' => (int) $cnt,
            ];
        }

        return $result;
    }

    private function isDefenseBuilding(string $itemCode, ?string $subCategoryName): bool
    {
        if ($subCategoryName !== null) {
            $lower = mb_strtolower($subCategoryName);
            if (str_contains($lower, 'pertahanan') || str_contains($lower, 'defense')) {
                return true;
            }
        }

        return in_array($itemCode, self::DEFENSE_ITEM_CODES, true);
    }

    private function resolveThImageUrl(int $th): string
    {
        foreach (['png', 'webp', 'jpg'] as $ext) {
            $relativePath = "images/th/th-{$th}.{$ext}";
            if (file_exists(public_path($relativePath))) {
                return asset($relativePath);
            }
        }

        return asset("images/th/th-{$th}.png");
    }

    private function formatLevelsSummary(?CocAccountItem $owned): string
    {
        if (!$owned) {
            return 'Belum dibangun';
        }

        $details = is_string($owned->levels_detail)
            ? json_decode($owned->levels_detail, true)
            : $owned->levels_detail;

        if (!is_array($details) || empty($details)) {
            return "{$owned->total_count}x Lvl {$owned->max_level}";
        }

        usort($details, fn ($a, $b) => ((int) ($b['lvl'] ?? 0)) <=> ((int) ($a['lvl'] ?? 0)));

        $parts = [];
        foreach ($details as $entry) {
            $cnt = (int) ($entry['count'] ?? 1);
            $lvl = (int) ($entry['lvl'] ?? 0);
            $parts[] = "{$cnt}x Lvl {$lvl}";
        }

        return implode(', ', $parts);
    }

    private function calculateEarnedPoints(?CocAccountItem $owned, int $capLevel): int
    {
        if (!$owned) {
            return 0;
        }

        $details = is_string($owned->levels_detail)
            ? json_decode($owned->levels_detail, true)
            : $owned->levels_detail;

        if (is_array($details) && !empty($details)) {
            $points = 0;
            foreach ($details as $entry) {
                $lvl     = min((int) ($entry['lvl'] ?? 0), $capLevel);
                $cnt     = (int) ($entry['count'] ?? 1);
                $points += ($lvl * $cnt);
            }
            return $points;
        }

        return min((int) $owned->max_level, $capLevel) * (int) ($owned->total_count ?? 1);
    }

    public function create(Request $request)
    {
        $prefillTag = CocAccount::normalizeTag((string) $request->query('tag', ''));
        return view('accounts.create', compact('prefillTag'));
    }

    /**
     * Endpoint AJAX untuk mengambil nama pemain & TH langsung dari API Resmi CoC saat mendaftarkan akun.
     */
    public function fetchPlayerFromApi(Request $request, ClashOfClansApiService $cocApi)
    {
        $rawTag = (string) $request->input('tag', '');
        try {
            $player = $cocApi->getPlayerByTag($rawTag);
            return response()->json([
                'success' => true,
                'tag' => $player['tag'] ?? CocAccount::normalizeTag($rawTag),
                'name' => $player['name'] ?? '',
                'town_hall_level' => $player['townHallLevel'] ?? null,
                'builder_hall_level' => $player['builderHallLevel'] ?? null,
                'clan_tag' => $player['clan']['tag'] ?? null,
                'clan_name' => $player['clan']['name'] ?? null,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function store(Request $request)
    {
        $normalizedTag = CocAccount::normalizeTag((string) $request->input('tag'));
        $request->merge(['tag' => $normalizedTag]);

        $validated = $request->validate([
            'tag' => ['required', 'string', 'max:20', 'regex:/^#[A-Z0-9]{3,16}$/', 'unique:coc_accounts,tag'],
            'name' => ['required', 'string', 'max:120'],
            'clan_tag' => ['nullable', 'string', 'max:20'],
            'clan_name' => ['nullable', 'string', 'max:120'],
            'town_hall_level' => ['nullable', 'integer', 'min:1', 'max:25'],
            'builder_hall_level' => ['nullable', 'integer', 'min:1', 'max:15'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'tag.unique' => "Tag {$normalizedTag} sudah terdaftar di database lokal.",
            'tag.regex' => 'Format Tag Clash of Clans tidak valid (contoh: #90J8RQPY2).',
        ]);

        if (!empty($validated['clan_tag'])) {
            $validated['clan_tag'] = CocAccount::normalizeTag($validated['clan_tag']);
        }

        $account = CocAccount::create($validated);

        return redirect()
            ->route('accounts.show', $account)
            ->with('success', "Akun {$account->name} ({$account->tag}) berhasil didaftarkan. Sekarang silakan unggah file JSON in-game untuk mengisi detail bangunannya.");
    }

    public function show(Request $request, CocAccount $account)
    {
        // Hitung persentase Progres Max Akun & siapkan data modal Detail & Prioritas
        $modalData = $this->attachMaxProgressAndModalData(collect([$account]));

        $viewMode = $request->query('view', 'defense'); // 'defense' atau 'all'
        $subCategoryFilter = $request->query('sub_category', '');
        $itemSearch = trim((string) $request->query('q', ''));

        $subCategories = CocSubCategory::orderBy('sort_order')->get();
        $codeToSubCatMap = CocItemDefinition::with('subCategory')
            ->get()
            ->keyBy('item_code');

        $allItems = $account->items()
            ->orderBy('item_name')
            ->get();

        // Ambil nilai mineral aktual, atau fallback otomatis ke akun kembar / estimasi TH yang sama
        $mineralInfo = $this->resolveAccountMineralDisplay($account, $allItems);

        // Filter khusus Pertahanan Desa Asal saja
        $defenseSubCatIds = $subCategories->where('is_defense', true)->pluck('id')->all();

        $defenseItems = $allItems->filter(function ($item) use ($codeToSubCatMap, $defenseSubCatIds, $itemSearch) {
            if ($item->category !== 'buildings') {
                return false;
            }
            $def = $codeToSubCatMap->get($item->item_code);
            if (!$def || !in_array($def->coc_sub_category_id, $defenseSubCatIds, true)) {
                return false;
            }
            if ($itemSearch !== '' && !str_contains(strtolower($item->item_name), strtolower($itemSearch))) {
                return false;
            }
            return true;
        })->values();

        // Filter Semua Kategori (dengan opsi filter sub-kategori bangunan atau pencarian nama)
        $filteredAllItems = $allItems->filter(function ($item) use ($codeToSubCatMap, $subCategoryFilter, $itemSearch) {
            if ($subCategoryFilter !== '') {
                if ($item->category !== 'buildings') {
                    return false;
                }
                $def = $codeToSubCatMap->get($item->item_code);
                if ($subCategoryFilter === 'unassigned') {
                    if ($def && $def->coc_sub_category_id !== null) {
                        return false;
                    }
                } else {
                    if (!$def || (string) $def->coc_sub_category_id !== (string) $subCategoryFilter) {
                        return false;
                    }
                }
            }

            if ($itemSearch !== '' && !str_contains(strtolower($item->item_name), strtolower($itemSearch))) {
                return false;
            }

            return true;
        });

        $groupedByCategory = collect();
        foreach (self::CATEGORY_LABELS as $catKey => $catLabel) {
            $catItems = $filteredAllItems->where('category', $catKey)->values();
            if ($catItems->isNotEmpty()) {
                $groupedByCategory->put($catKey, [
                    'label' => $catLabel,
                    'items' => $catItems,
                    'total_units' => $catItems->sum('total_count'),
                ]);
            }
        }

        return view('accounts.show', [
            'account' => $account,
            'modalData' => $modalData,
            'mineralInfo' => $mineralInfo,
            'viewMode' => $viewMode,
            'subCategories' => $subCategories,
            'subCategoryFilter' => $subCategoryFilter,
            'itemSearch' => $itemSearch,
            'defenseItems' => $defenseItems,
            'groupedByCategory' => $groupedByCategory,
            'codeToSubCatMap' => $codeToSubCatMap,
        ]);
    }

    /**
     * Mengambil nilai mineral akun; jika belum diisi, cari dari akun identik atau terdekat pada TH yang sama.
     */
    private function resolveAccountMineralDisplay(CocAccount $account, Collection $allItems): array
    {
        if ($account->war_mineral_ge !== null) {
            return [
                'ge' => (int) $account->war_mineral_ge,
                'de' => $account->war_mineral_de !== null ? (int) $account->war_mineral_de : null,
                'source' => 'exact',
                'ref_name' => null,
            ];
        }

        if (!$account->town_hall_level) {
            return [
                'ge' => null,
                'de' => null,
                'source' => 'empty',
                'ref_name' => null,
            ];
        }

        $candidates = CocAccount::with(['items' => function ($q) {
            $q->whereIn('category', ['buildings', 'traps', 'heroes']);
        }])
            ->where('id', '!=', $account->id)
            ->where('town_hall_level', $account->town_hall_level)
            ->whereNotNull('war_mineral_ge')
            ->get();

        if ($candidates->isEmpty()) {
            return [
                'ge' => null,
                'de' => null,
                'source' => 'empty',
                'ref_name' => null,
            ];
        }

        $myRelevantItems = $allItems->whereIn('category', ['buildings', 'traps', 'heroes']);
        [$mySig, $myScore] = $this->buildWeightSignature($myRelevantItems);

        if ($mySig !== '') {
            // 1. Prioritaskan akun dengan susunan bangunan/hero 100% identik
            foreach ($candidates as $cand) {
                [$candSig] = $this->buildWeightSignature($cand->items);
                if ($candSig === $mySig) {
                    return [
                        'ge' => (int) $cand->war_mineral_ge,
                        'de' => $cand->war_mineral_de !== null ? (int) $cand->war_mineral_de : null,
                        'source' => 'twin',
                        'ref_name' => $cand->name,
                    ];
                }
            }

            // 2. Jika tidak ada yang 100% identik, ambil estimasi dari bobot terdekat di TH yang sama
            $closest = $candidates
                ->filter(fn (CocAccount $c) => $c->items->isNotEmpty())
                ->sortBy(function (CocAccount $cand) use ($myScore) {
                    [, $candScore] = $this->buildWeightSignature($cand->items);
                    return abs($candScore - $myScore);
                })
                ->first();

            if ($closest) {
                return [
                    'ge' => (int) $closest->war_mineral_ge,
                    'de' => $closest->war_mineral_de !== null ? (int) $closest->war_mineral_de : null,
                    'source' => 'estimate',
                    'ref_name' => $closest->name,
                ];
            }
        }

        $fallback = $candidates->sortByDesc('war_mineral_ge')->first();

        return [
            'ge' => (int) $fallback->war_mineral_ge,
            'de' => $fallback->war_mineral_de !== null ? (int) $fallback->war_mineral_de : null,
            'source' => 'estimate',
            'ref_name' => $fallback->name,
        ];
    }

    /**
     * Menghasilkan signature susunan level & total skor bobot item (kecuali Wall).
     */
    private function buildWeightSignature(Collection $items): array
    {
        $parts = [];
        $totalScore = 0;

        $sorted = $items->sortBy(fn ($i) => "{$i->category}:{$i->item_code}");

        foreach ($sorted as $item) {
            // Abaikan Wall (1000010) karena tidak memengaruhi bobot war
            if ((int) $item->item_code === 1000010) {
                continue;
            }

            $details = is_string($item->levels_detail)
                ? json_decode($item->levels_detail, true)
                : $item->levels_detail;

            $levelTokens = [];
            if (is_array($details) && !empty($details)) {
                foreach ($details as $lv) {
                    $lvl = (int) ($lv['lvl'] ?? 0);
                    $cnt = max(1, (int) ($lv['count'] ?? 1));
                    $totalScore += ($lvl * $cnt);
                    $levelTokens[] = "{$lvl}x{$cnt}";
                }
                sort($levelTokens);
            } else {
                $cnt = (int) ($item->total_count ?? 0);
                $levelTokens[] = "u{$cnt}";
            }

            $parts[] = "{$item->category}:{$item->item_code}:" . implode(',', $levelTokens);
        }

        return [implode('|', $parts), $totalScore];
    }

    public function update(Request $request, CocAccount $account)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'clan_tag' => ['nullable', 'string', 'max:20'],
            'clan_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        if (!empty($validated['clan_tag'])) {
            $validated['clan_tag'] = CocAccount::normalizeTag($validated['clan_tag']);
        }

        $account->update($validated);

        return redirect()
            ->route('accounts.show', $account)
            ->with('success', 'Profil & keterangan akun berhasil diperbarui.');
    }

    /**
     * Sinkronkan nama pemain, clan, dan level TH/BH langsung dari API Resmi Clash of Clans.
     */
    public function syncProfileWithApi(CocAccount $account, ClashOfClansApiService $cocApi)
    {
        try {
            $player = $cocApi->getPlayerByTag($account->tag);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $account->update([
            'name' => $player['name'] ?? $account->name,
            'town_hall_level' => $player['townHallLevel'] ?? $account->town_hall_level,
            'builder_hall_level' => $player['builderHallLevel'] ?? $account->builder_hall_level,
            'clan_tag' => $player['clan']['tag'] ?? null,
            'clan_name' => $player['clan']['name'] ?? null,
        ]);

        return back()->with('success', "Profil akun berhasil disinkronkan dari API Resmi CoC (Nama: {$account->name}, TH {$account->town_hall_level}).");
    }

    public function destroy(CocAccount $account)
    {
        $name = $account->name;
        $tag = $account->tag;
        $account->delete();

        return redirect()
            ->route('accounts.index')
            ->with('success', "Akun {$name} ({$tag}) telah dihapus.");
    }

    public function quickStore(Request $request)
    {
        $validated = $request->validate([
            'tag' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $normalizedTag = CocAccount::normalizeTag($validated['tag']);

        $account = CocAccount::firstOrCreate(
            ['tag' => $normalizedTag],
            [
                'name' => trim($validated['name']),
                'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => "Akun {$account->name} ({$account->tag}) berhasil didaftarkan & disinkronkan.",
            'account_id' => $account->id,
        ]);
    }

    public function toggleWarRoster(Request $request, CocAccount $account)
    {
        $account->is_war_roster = !$account->is_war_roster;

        // Jika dikeluarkan dari list war, bersihkan flag pengingat update mineral
        if (!$account->is_war_roster) {
            $account->needs_mineral_update = false;
        }

        $account->save();

        $statusLabel = $account->is_war_roster ? 'masuk list Ikut War' : 'diubah ke Cadangan';
        $message = "Akun {$account->name} ({$account->tag}) {$statusLabel}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'                   => true,
                'is_war_roster'        => $account->is_war_roster,
                'needs_mineral_update' => $account->needs_mineral_update,
                'message'              => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function updateWarMineral(Request $request, CocAccount $account)
    {
        $rawGe = preg_replace('/\D/', '', (string) $request->input('war_mineral_ge', ''));
        $rawDe = preg_replace('/\D/', '', (string) $request->input('war_mineral_de', ''));

        if ($rawGe === '') {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Nominal mineral Gold/Elixir wajib diisi (contoh: 1000000).',
                ], 422);
            }
            return back()->with('error', 'Nominal mineral Gold/Elixir wajib diisi.');
        }

        $geValue = (int) $rawGe;
        $deValue = $rawDe !== '' ? (int) $rawDe : null;

        // Rekam log perubahan Sebelum -> Sesudah + Kesimpulan Otomatis
        $this->recordMineralChangeLog($account, $geValue, $deValue);

        $twinCount = 0;

        if ($request->boolean('apply_to_twins') && $account->town_hall_level) {
            $account->loadMissing(['items' => fn ($q) => $q->whereIn('category', ['buildings', 'traps', 'heroes'])]);
            [$baseSig] = $this->buildWeightSignature($account->items);

            if ($baseSig !== '') {
                $candidates = CocAccount::with(['items' => fn ($q) => $q->whereIn('category', ['buildings', 'traps', 'heroes'])])
                    ->where('id', '!=', $account->id)
                    ->where('town_hall_level', $account->town_hall_level)
                    ->get();

                foreach ($candidates as $cand) {
                    [$candSig] = $this->buildWeightSignature($cand->items);

                    if ($candSig === $baseSig) {
                        $this->recordMineralChangeLog($cand, $geValue, $deValue, 'Disamakan otomatis dengan akun kembar ' . $account->name);
                        $twinCount++;
                    }
                }
            }
        }

        $formattedGe = number_format($geValue, 0, ',', '.');
        $formattedDe = $deValue !== null ? number_format($deValue, 0, ',', '.') : null;
        $message = "Mineral {$account->name} diperbarui menjadi {$formattedGe}"
            . ($formattedDe ? " (DE: {$formattedDe})" : '')
            . ($twinCount > 0 ? " + {$twinCount} akun kembar ikut dicatat." : '.');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'             => true,
                'message'        => $message,
                'war_mineral_ge' => $geValue,
                'war_mineral_de' => $deValue,
                'formatted_ge'   => $formattedGe,
                'formatted_de'   => $formattedDe,
                'twin_count'     => $twinCount,
            ]);
        }

        return back()->with('success', $message);
    }

    private function recordMineralChangeLog(CocAccount $account, int $newGe, ?int $newDe, ?string $customNote = null): void
    {
        $oldGe = $account->war_mineral_ge;
        $oldDe = $account->war_mineral_de;
        $diffGe = $oldGe !== null ? ($newGe - $oldGe) : null;
        $diffDe = ($oldDe !== null && $newDe !== null) ? ($newDe - $oldDe) : null;
        $upgradeNote = $customNote ?: $account->last_upgrade_summary;

        $newGeFmt = number_format($newGe, 0, ',', '.');

        if ($oldGe === null) {
            $conclusion = "Input data awal mineral sebesar {$newGeFmt}"
                . ($upgradeNote ? " (Catatan JSON: {$upgradeNote})." : '.');
        } else {
            $oldGeFmt = number_format($oldGe, 0, ',', '.');
            if ($diffGe > 0) {
                $diffFmt = '+' . number_format($diffGe, 0, ',', '.');
                $conclusion = "Naik {$diffFmt} (dari {$oldGeFmt} menjadi {$newGeFmt}) karena kenaikan bobot bangunan"
                    . ($upgradeNote ? ": {$upgradeNote}." : '.');
            } elseif ($diffGe < 0) {
                $diffFmt = number_format($diffGe, 0, ',', '.');
                $conclusion = "Turun {$diffFmt} (dari {$oldGeFmt} menjadi {$newGeFmt}) setelah penyesuaian data"
                    . ($upgradeNote ? " ({$upgradeNote})." : '.');
            } else {
                $conclusion = "Tetap di angka {$newGeFmt} (tidak ada kenaikan nominal mineral meski ada pembaruan: "
                    . ($upgradeNote ?: 'update JSON') . ').';
            }
        }

        CocMineralLog::create([
            'coc_account_id'  => $account->id,
            'town_hall_level' => $account->town_hall_level,
            'old_mineral_ge'  => $oldGe,
            'new_mineral_ge'  => $newGe,
            'diff_ge'         => $diffGe,
            'old_mineral_de'  => $oldDe,
            'new_mineral_de'  => $newDe,
            'diff_de'         => $diffDe,
            'upgrade_notes'   => $upgradeNote,
            'conclusion'      => $conclusion,
        ]);

        $account->update([
            'war_mineral_ge'       => $newGe,
            'war_mineral_de'       => $newDe,
            'needs_mineral_update' => false,
            'last_upgrade_summary' => null,
            'mineral_updated_at'   => now(),
        ]);
    }

    public function bulkWarRoster(Request $request)
    {
        $request->validate([
            'account_ids'   => ['required', 'array', 'min:1'],
            'account_ids.*' => ['integer', 'exists:coc_accounts,id'],
            'is_war_roster' => ['required', 'boolean'],
        ]);

        $isRoster = $request->boolean('is_war_roster');
        $payload = ['is_war_roster' => $isRoster];

        if (!$isRoster) {
            $payload['needs_mineral_update'] = false;
        }

        $affected = CocAccount::whereIn('id', $request->input('account_ids'))->update($payload);
        $label = $isRoster ? 'Ikut War' : 'Cadangan';
        $message = "{$affected} akun berhasil ditandai sebagai {$label}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}