<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocAccountItem;
use App\Models\CocAccountPriority;
use App\Models\CocItemDefinition;
use App\Models\CocThMaxStandard;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MaxProgressController extends Controller
{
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
        $thLevels = CocAccount::distinct()
            ->orderBy('town_hall_level', 'asc')
            ->pluck('town_hall_level')
            ->map(fn ($th) => (int) $th)
            ->values();

        $selectedTh = $request->query('th');
        $selectedTh = ($selectedTh !== null && $selectedTh !== '' && $selectedTh !== 'all')
            ? (int) $selectedTh
            : null;

        $accountsQuery = CocAccount::orderBy('town_hall_level', 'asc')
            ->orderBy('name', 'asc');

        if ($selectedTh !== null) {
            $accountsQuery->where('town_hall_level', $selectedTh);
        }

        $accounts = $accountsQuery->get();

        // Filter khusus Bangunan Desa Asal (category = 'buildings')
        $buildingCodes = CocItemDefinition::where('category', 'buildings')->pluck('item_code');

        $relevantThs = $accounts->pluck('town_hall_level')->unique()->values();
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

        // Ambil catatan prioritas yang sudah tersimpan per akun
        $prioritiesByAccount = CocAccountPriority::whereIn('coc_account_id', $accounts->pluck('id'))
            ->get()
            ->groupBy('coc_account_id')
            ->map(fn (Collection $items) => $items->pluck('target_level', 'item_code'));

        $rows = [];
        $modalData = [];

        foreach ($accounts as $account) {
            $th = (int) $account->town_hall_level;
            $standards = $standardsByTh->get($th, collect());
            $ownedItems = $itemsByAccount->get($account->id, collect());
            $accountPriorities = $prioritiesByAccount->get($account->id, collect());

            $eval = $this->evaluateAccount($standards, $ownedItems);

            $rows[] = [
                'account'               => $account,
                'has_standards'         => $eval['has_standards'],
                'is_fully_max'          => $eval['is_fully_max'],
                'total_missing_levels'  => $eval['total_missing_levels'],
                'progress_without_wall' => $eval['progress_without_wall'],
                'progress_wall_only'    => $eval['progress_wall_only'],
                'progress_overall'      => $eval['progress_overall'],
                'priority_count'        => $accountPriorities->count(),
            ];

            if ($eval['has_standards']) {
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
        }

        usort($rows, function ($a, $b) {
            return [
                $a['account']->town_hall_level,
                $b['has_standards'],
                $b['progress_without_wall'],
                $b['progress_overall'],
            ] <=> [
                $b['account']->town_hall_level,
                $a['has_standards'],
                $a['progress_without_wall'],
                $a['progress_overall'],
            ];
        });

        $evaluatedRows = collect($rows)->where('has_standards', true);
        $summary = [
            'total_accounts' => count($rows),
            'maxed_accounts' => $evaluatedRows->where('is_fully_max', true)->count(),
            'avg_non_wall'   => $evaluatedRows->isNotEmpty() ? round($evaluatedRows->avg('progress_without_wall'), 2) : 0,
            'avg_overall'    => $evaluatedRows->isNotEmpty() ? round($evaluatedRows->avg('progress_overall'), 2) : 0,
        ];

        return view('max-progress.index', [
            'thLevels'   => $thLevels,
            'selectedTh' => $selectedTh,
            'rows'       => $rows,
            'modalData'  => $modalData,
            'summary'    => $summary,
        ]);
    }

    private function evaluateAccount(Collection $standards, Collection $ownedItems): array
    {
        if ($standards->isEmpty()) {
            return [
                'has_standards'         => false,
                'is_fully_max'          => false,
                'total_missing_levels'  => 0,
                'progress_without_wall' => 0,
                'progress_wall_only'    => 0,
                'progress_overall'      => 0,
                'items'                 => [],
            ];
        }

        $nonWallEarned = 0;
        $nonWallTarget = 0;
        $wallEarned = 0;
        $wallTarget = 0;
        $totalMissingLevels = 0;
        $itemsList = [];

        foreach ($standards as $std) {
            $owned = $ownedItems->get($std->item_code);
            $itemName = $std->definition?->item_name ?? $owned?->item_name ?? $std->item_code;
            $subCategoryName = $std->definition?->subCategory?->name;

            $maxCount = (int) $std->max_count;
            $maxLevel = (int) $std->max_level;
            $targetPoints = $maxCount * $maxLevel;

            $ownedCount = $owned ? (int) $owned->total_count : 0;
            $earnedPoints = min($targetPoints, $this->calculateEarnedPoints($owned, $maxLevel));

            $missingCount = max(0, $maxCount - $ownedCount);
            $missingLevels = max(0, $targetPoints - $earnedPoints);
            $isItemMax = ($missingCount === 0 && $missingLevels === 0);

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

        // Tampilkan bangunan yang belum max di atas, urut abjad
        usort($itemsList, fn ($a, $b) => [$a['is_max'], $a['item_name']] <=> [$b['is_max'], $b['item_name']]);

        $totalTarget = $nonWallTarget + $wallTarget;
        $totalEarned = $nonWallEarned + $wallEarned;

        return [
            'has_standards'         => true,
            'is_fully_max'          => $totalMissingLevels === 0,
            'total_missing_levels'  => $totalMissingLevels,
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
                $lvl = min((int) ($entry['lvl'] ?? 0), $capLevel);
                $cnt = (int) ($entry['count'] ?? 1);
                $points += ($lvl * $cnt);
            }
            return $points;
        }

        return min((int) $owned->max_level, $capLevel) * (int) ($owned->total_count ?? 1);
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
}