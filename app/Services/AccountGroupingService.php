<?php

namespace App\Services;

use App\Models\CocAccount;
use App\Models\CocItemDefinition;
use App\Models\CocSubCategory;
use Illuminate\Support\Collection;

class AccountGroupingService
{
    public function groupByTownHall(?int $filterTh = null): Collection
    {
        $query = CocAccount::query()->withCount('items');

        if ($filterTh !== null) {
            $query->where('town_hall_level',$filterTh);
        }

        $accounts =$query
            ->orderByDesc('town_hall_level')
            ->orderBy('name')
            ->get();

        return $accounts->groupBy(function (CocAccount$acc) {
            return $acc->town_hall_level !== null ? (string) $acc->town_hall_level : 'unassigned';
        })->map(function (Collection $groupAccounts, string $thKey) {$thLevel = $thKey === 'unassigned' ? null : (int) $thKey;
            return [
                'th_level' => $thLevel,
                'label' => $thLevel !== null ? "Town Hall {$thLevel}" : 'Belum Tersinkronisasi JSON (TH -)',
                'accounts' => $groupAccounts,
                'count' => $groupAccounts->count(),
            ];
        })->values();
    }

    public function groupByTownHallAndDefenses(?int $filterTh = null, ?string $subCategorySlug = null): array
    {
        ['target_sub_categories' => $targetSubCategories, 'synced_accounts' => $syncedAccounts, 'unsynced_accounts' =>$unsyncedAccounts]
            = $this->fetchDefenseGroupingDataset($filterTh,$subCategorySlug);

        $buckets = [];

        foreach ($syncedAccounts as$account) {
            $th =$account->town_hall_level ?? 0;
            $normalizedSignatureItems = [];

            foreach ($account->items as $item) {$cleanLevels = [];
                foreach ($item->levels_detail ?? [] as $lv) {$cleanLevels[] = [
                        'lvl' => isset($lv['lvl']) ? (int)$lv['lvl'] : null,
                        'count' => isset($lv['count']) ? (int) $lv['count'] : 1, 'gear_up' => !empty($lv['gear_up']),
                    ];
                }

                usort($cleanLevels, fn($a,$b) => [$a['lvl'],$a['count']] <=> [$b['lvl'],$b['count']]);

                $normalizedSignatureItems[] = [
                    'item_code' => (int) $item->item_code,
                    'item_name' => $item->item_name,
                    'total_count' => (int) $item->total_count,
                    'levels' => $cleanLevels,
                ];
            }

            usort($normalizedSignatureItems, fn($a,$b) => $a['item_code'] <=>$b['item_code']);

            $signatureHash = hash('sha256', json_encode([
                'th' => $th,
                'defenses' => $normalizedSignatureItems,
            ]));

            $bucketKey = "TH{$th}_{$signatureHash}";

            if (!isset($buckets[$bucketKey])) {
                $displayItems =$normalizedSignatureItems;
                usort($displayItems, fn($a,$b) => strcmp($a['item_name'],$b['item_name']));

                $buckets[$bucketKey] = [
                    'bucket_key' => $bucketKey,
                    'th_level' => $account->town_hall_level,
                    'short_hash' => strtoupper(substr($signatureHash, 0, 8)), 'shared_defenses' =>$displayItems,
                    'total_defense_buildings' => array_sum(array_column($displayItems, 'total_count')),
                    'accounts' => collect(),
                ];
            }

            $buckets[$bucketKey]['accounts']->push($account);
        }

        $groupedList = collect(array_values($buckets))->sort(function ($a, $b) {$thCompare = ($b['th_level'] ?? 0) <=> ($a['th_level'] ?? 0);
            if ($thCompare !== 0) {
                return $thCompare;
            }
            return $b['accounts']->count() <=>$a['accounts']->count();
        })->values();

        return [
            'groups' => $groupedList,
            'unsynced_accounts' => $unsyncedAccounts,
            'target_sub_categories' => $targetSubCategories,
        ];
    }

    public function groupByTownHallAndMaxDefenses(?int $filterTh = null, ?string $subCategorySlug = null): array
    {
        ['target_sub_categories' => $targetSubCategories, 'synced_accounts' => $syncedAccounts, 'unsynced_accounts' =>$unsyncedAccounts]
            = $this->fetchDefenseGroupingDataset($filterTh,$subCategorySlug);

        $buckets = [];

        foreach ($syncedAccounts as$account) {
            $th =$account->town_hall_level ?? 0;
            $normalizedSignatureItems = [];$accountItemCounts = [];

            foreach ($account->items as $item) {$maxLevel = null;
                foreach ($item->levels_detail ?? [] as $lv) {
                    if (isset($lv['lvl']) && is_numeric($lv['lvl'])) {$val = (int) $lv['lvl'];$maxLevel = $maxLevel === null ? $val : max($maxLevel,$val);
                    }
                }

                if ($maxLevel === null &&$item->max_level !== null) {
                    $maxLevel = (int)$item->max_level;
                }

                $code = (int)$item->item_code;
                $accountItemCounts[$code] = (int)$item->total_count;

                $normalizedSignatureItems[] = [
                    'item_code' => $code,
                    'item_name' => $item->item_name,
                    'max_level' => $maxLevel,
                ];
            }

            usort($normalizedSignatureItems, fn($a,$b) => $a['item_code'] <=>$b['item_code']);

            $signatureHash = hash('sha256', json_encode([
                'th' => $th,
                'max_defenses' => $normalizedSignatureItems,
            ]));

            $bucketKey = "TH{$th}_MAX_{$signatureHash}";

            if (!isset($buckets[$bucketKey])) {$displayMap = [];
                foreach ($normalizedSignatureItems as $sigItem) {$code = $sigItem['item_code'];$cnt = $accountItemCounts[$code] ?? 0;
                    $displayMap[$code] = [
                        'item_code' => $code,
                        'item_name' => $sigItem['item_name'],
                        'max_level' => $sigItem['max_level'],
                        'min_count' => $cnt,
                        'max_count' => $cnt,
                    ];
                }

                $buckets[$bucketKey] = [
                    'bucket_key' => $bucketKey,
                    'th_level' => $account->town_hall_level,
                    'short_hash' => strtoupper(substr($signatureHash, 0, 8)), 'display_map' =>$displayMap,
                    'accounts' => collect(),
                ];
            } else {
                foreach ($accountItemCounts as $code =>$cnt) {
                    if (isset($buckets[$bucketKey]['display_map'][$code])) {$buckets[$bucketKey]['display_map'][$code]['min_count'] = min(
                            $buckets[$bucketKey]['display_map'][$code]['min_count'],$cnt
                        );
                        $buckets[$bucketKey]['display_map'][$code]['max_count'] = max(
                            $buckets[$bucketKey]['display_map'][$code]['max_count'],$cnt
                        );
                    }
                }
            }

            $buckets[$bucketKey]['accounts']->push($account);
        }

        $groupedList = collect(array_values($buckets))->map(function (array$bucket) {
            $sharedDefenses = array_values($bucket['display_map']);
            usort($sharedDefenses, fn($a,$b) => strcmp($a['item_name'],$b['item_name']));
            unset($bucket['display_map']);

            $bucket['shared_defenses'] =$sharedDefenses;
            $bucket['total_defense_types'] = count($sharedDefenses);

            return $bucket;
        })->sort(function ($a, $b) {$thCompare = ($b['th_level'] ?? 0) <=> ($a['th_level'] ?? 0);
            if ($thCompare !== 0) {
                return $thCompare;
            }
            return $b['accounts']->count() <=>$a['accounts']->count();
        })->values();

        return [
            'groups' => $groupedList,
            'unsynced_accounts' => $unsyncedAccounts,
            'target_sub_categories' => $targetSubCategories,
        ];
    }

    private function fetchDefenseGroupingDataset(?int $filterTh = null, ?string $subCategorySlug = null): array
    {
        if ($subCategorySlug &&$subCategorySlug !== 'all_defense') {
            $targetSubCategories = CocSubCategory::where('slug',$subCategorySlug)->get();
        } else {
            $targetSubCategories = CocSubCategory::where('is_defense', true)->orderBy('sort_order')->get();
        }

        $targetSubCatIds =$targetSubCategories->pluck('id')->all();
        $targetItemCodes = CocItemDefinition::whereIn('coc_sub_category_id',$targetSubCatIds)
            ->pluck('item_code')
            ->map(fn($c) => (int)$c)
            ->all();

        $query = CocAccount::query()
            ->whereNotNull('last_synced_at')
            ->with(['items' => function ($q) use ($targetItemCodes) {$q->where('category', 'buildings')
                  ->whereIn('item_code', $targetItemCodes)
                  ->orderBy('item_name')
                  ->orderBy('item_code');
            }]);

        if ($filterTh !== null) {
            $query->where('town_hall_level',$filterTh);
        }

        $syncedAccounts =$query
            ->orderByDesc('town_hall_level')
            ->orderBy('name')
            ->get();

        $unsyncedAccounts = CocAccount::query()
            ->whereNull('last_synced_at')
            ->when($filterTh !== null, fn($q) => $q->where('town_hall_level',$filterTh))
            ->orderBy('name')
            ->get();

        return [
            'target_sub_categories' => $targetSubCategories,
            'synced_accounts' => $syncedAccounts,
            'unsynced_accounts' => $unsyncedAccounts,
        ];
    }
}