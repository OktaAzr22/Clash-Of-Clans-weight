<?php

namespace App\Services;

use App\Models\CocAccount;

class DefenseGapAnalyzerService
{
    public const DEFENSE_DISPLAY_ORDER = [
        'Cannon',
        'Double Cannon',
        'Ricochet Cannon',
        'Archer Tower',
        'Multi-Archer Tower',
        'Multi-Gear Tower',
        'Mortar',
        'Air Defense',
        'Wizard Tower',
        'Air Sweeper',
        'Hidden Tesla',
        'Bomb Tower',
        'X-Bow',
        'Inferno Tower',
        'Eagle Artillery',
        'Scattershot',
        "Builder's Hut",
        'Spell Tower',
        'Monolith',
        'Firespitter',
    ];

    /**
     * Aturan bangunan hasil merge: 1 unit bangunan hasil merge menggantikan 2 unit bangunan dasar.
     */
    private const MERGED_BUILDING_MAP = [
        'Cannon' => [
            'merged_name' => 'Ricochet Cannon',
            'consumed_per_unit' => 2,
        ],
        'Archer Tower' => [
            'merged_name' => 'Multi-Archer Tower',
            'consumed_per_unit' => 2,
        ],
    ];

    public function buildTownHallMatrix(?int $selectedTh = null): array
    {
        $availableTownHalls = CocAccount::whereNotNull('town_hall_level')
            ->where('town_hall_level', '>', 0)
            ->distinct()
            ->orderByDesc('town_hall_level')
            ->pluck('town_hall_level')
            ->map(fn($th) => (int) $th)
            ->values();

        if ($availableTownHalls->isEmpty()) {
            return [
                'available_ths' => collect(),
                'active_th' => null,
                'accounts_summary' => collect(),
                'no_json_accounts' => collect(),
                'building_rows' => [],
            ];
        }

        $activeTh = ($selectedTh && $availableTownHalls->contains($selectedTh))
            ? $selectedTh
            : $availableTownHalls->first();

        $accounts = CocAccount::with(['items.definition'])
            ->where('town_hall_level', $activeTh)
            ->orderBy('name')
            ->get();

        $parsed = [];
        $noJsonAccounts = collect();

        foreach ($accounts as $acc) {
            $defenses = $this->extractHomeDefenses($acc);
            if (empty($defenses)) {
                $noJsonAccounts->push($acc);
                continue;
            }

            $parsed[] = [
                'account' => $acc,
                'defenses' => $defenses,
            ];
        }

        if (empty($parsed)) {
            return [
                'available_ths' => $availableTownHalls,
                'active_th' => $activeTh,
                'accounts_summary' => collect(),
                'no_json_accounts' => $noJsonAccounts,
                'building_rows' => [],
            ];
        }

        // 1. Kumpulkan semua jenis bangunan pertahanan yang ada di TH ini
        $allBuildingNames = [];
        foreach ($parsed as $item) {
            foreach (array_keys($item['defenses']) as $bName) {
                $allBuildingNames[$bName] = true;
            }
        }
        $allBuildingNames = array_keys($allBuildingNames);

        $standardOrder = array_flip(self::DEFENSE_DISPLAY_ORDER);
        usort($allBuildingNames, function ($a, $b) use ($standardOrder) {
            $posA = $standardOrder[$a] ?? 999;
            $posB = $standardOrder[$b] ?? 999;
            return $posA === $posB ? strcmp($a, $b) : ($posA <=> $posB);
        });

        // 2. Hitung patokan level tertinggi per unit untuk setiap jenis bangunan
        $benchmarks = [];
        foreach ($allBuildingNames as $bName) {
            $maxUnits = 0;
            foreach ($parsed as $item) {
                $maxUnits = max($maxUnits, count($item['defenses'][$bName] ?? []));
            }

            $targetLevels = [];
            for ($i = 0; $i < $maxUnits; $i++) {
                $highestLv = 0;
                foreach ($parsed as $item) {
                    $lv = (int) ($item['defenses'][$bName][$i] ?? 0);
                    if ($lv > $highestLv) {
                        $highestLv = $lv;
                    }
                }
                $targetLevels[] = $highestLv;
            }

            $benchmarks[$bName] = $targetLevels;
        }

        // 3. Susun baris matriks per bangunan & hitung total kekurangan tiap akun
        $accountTotals = [];
        foreach ($parsed as $item) {
            $accId = $item['account']->id;
            $accountTotals[$accId] = [
                'account' => $item['account'],
                'total_missing_levels' => 0,
                'total_missing_units' => 0,
                'short_notes' => [],
            ];
        }

        $buildingRows = [];

        foreach ($allBuildingNames as $bName) {
            $targetLevels = $benchmarks[$bName];
            $targetCount = count($targetLevels);
            $hasAnyGapInRow = false;
            $cells = [];

            foreach ($parsed as $item) {
                $acc = $item['account'];
                $accLevels = $item['defenses'][$bName] ?? [];

                // Hitung pengurangan slot target jika akun sudah menggabungkan (merge) bangunan ini
                $mergedCredits = 0;
                if (isset(self::MERGED_BUILDING_MAP[$bName])) {
                    $rule = self::MERGED_BUILDING_MAP[$bName];
                    $accMergedCount = count($item['defenses'][$rule['merged_name']] ?? []);
                    $mergedCredits = $accMergedCount * $rule['consumed_per_unit'];
                }

                // Jumlah slot bangunan dasar yang relevan untuk akun ini setelah dikurangi unit yang sudah di-merge
                $effectiveTargetLevels = $targetLevels;
                if ($mergedCredits > 0 && count($accLevels) < $targetCount) {
                    $neededUnmerged = max(count($accLevels), $targetCount - $mergedCredits);
                    $effectiveTargetLevels = array_slice($targetLevels, 0, $neededUnmerged);
                }

                $missingLv = 0;
                $missingUnits = 0;
                $unitGaps = [];

                foreach ($effectiveTargetLevels as $i => $reqLv) {
                    $hasUnit = array_key_exists($i, $accLevels);
                    $curLv = $hasUnit ? (int) $accLevels[$i] : 0;

                    if (!$hasUnit) {
                        $missingLv += $reqLv;
                        $missingUnits++;
                        $unitGaps[] = [
                            'unit' => $i + 1,
                            'type' => 'unbuilt',
                            'current' => null,
                            'target' => $reqLv,
                            'gap' => $reqLv,
                        ];
                    } elseif ($curLv < $reqLv) {
                        $diff = $reqLv - $curLv;
                        $missingLv += $diff;
                        $unitGaps[] = [
                            'unit' => $i + 1,
                            'type' => 'under',
                            'current' => $curLv,
                            'target' => $reqLv,
                            'gap' => $diff,
                        ];
                    }
                }

                if ($missingLv > 0) {
                    $hasAnyGapInRow = true;
                    $accountTotals[$acc->id]['total_missing_levels'] += $missingLv;
                    $accountTotals[$acc->id]['total_missing_units'] += $missingUnits;
                    $accountTotals[$acc->id]['short_notes'][] = "{$bName} (-{$missingLv} Lv)";
                }

                $cells[$acc->id] = [
                    'levels' => $accLevels,
                    'levels_summary' => $this->formatLevelsCompact($accLevels),
                    'missing_levels' => $missingLv,
                    'missing_units' => $missingUnits,
                    'unit_gaps' => $unitGaps,
                ];
            }

            $buildingRows[] = [
                'building_name' => $bName,
                'target_levels' => $targetLevels,
                'target_summary' => $this->formatLevelsCompact($targetLevels),
                'target_max_lv' => !empty($targetLevels) ? max($targetLevels) : 0,
                'target_count' => $targetCount,
                'has_any_gap' => $hasAnyGapInRow,
                'cells' => $cells,
            ];
        }

        $accountsSummary = collect($accountTotals)
            ->sortBy('total_missing_levels')
            ->values();

        return [
            'available_ths' => $availableTownHalls,
            'active_th' => $activeTh,
            'accounts_summary' => $accountsSummary,
            'no_json_accounts' => $noJsonAccounts,
            'building_rows' => $buildingRows,
        ];
    }

    public function extractHomeDefenses(CocAccount $account): array
    {
        $grouped = [];

        foreach ($account->items as $item) {
            if ((string) $item->category !== 'buildings') {
                continue;
            }

            $name = trim((string) ($item->item_name ?? $item->definition?->item_name ?? ''));
            if ($name === '') {
                continue;
            }

            $subCategoryId = (int) ($item->definition?->coc_sub_category_id ?? 0);
            $isDefense = ($subCategoryId === 1) || in_array($name, self::DEFENSE_DISPLAY_ORDER, true);

            if (!$isDefense) {
                continue;
            }

            $levelsDetail = is_array($item->levels_detail)
                ? $item->levels_detail
                : json_decode((string) $item->levels_detail, true);

            if (is_array($levelsDetail) && !empty($levelsDetail)) {
                foreach ($levelsDetail as $entry) {
                    $lvl = (int) ($entry['lvl'] ?? $entry['level'] ?? 0);
                    $cnt = max(1, (int) ($entry['count'] ?? $entry['cnt'] ?? 1));

                    for ($c = 0; $c < $cnt; $c++) {
                        $grouped[$name][] = $lvl;
                    }
                }
            } elseif ((int) $item->total_count > 0) {
                $lvl = (int) $item->max_level;
                $cnt = (int) $item->total_count;

                for ($c = 0; $c < $cnt; $c++) {
                    $grouped[$name][] = $lvl;
                }
            }
        }

        ksort($grouped);
        foreach ($grouped as &$levels) {
            rsort($levels);
        }

        return $grouped;
    }

    private function formatLevelsCompact(array $levels): string
    {
        if (empty($levels)) {
            return 'Belum ada';
        }

        $counts = array_count_values($levels);
        krsort($counts);

        $parts = [];
        foreach ($counts as $lv => $cnt) {
            $parts[] = $cnt > 1 ? "Lv {$lv} (×{$cnt})" : "Lv {$lv}";
        }

        return implode(', ', $parts);
    }
}