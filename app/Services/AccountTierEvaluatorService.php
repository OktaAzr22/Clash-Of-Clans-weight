<?php

namespace App\Services;

use App\Models\CocAccount;
use App\Models\CocAccountItem;
use App\Models\CocItemDefinition;
use App\Models\CocSubCategory;
use App\Models\CocThTierRequirement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AccountTierEvaluatorService
{
    /**
     * Ambil daftar definisi bangunan yang termasuk kategori Pertahanan Desa Asal.
     */
    public function getDefenseDefinitions(): Collection
    {
        $defenseSubCategoryIds = CocSubCategory::query()
            ->where('is_defense', true)
            ->pluck('id');

        if ($defenseSubCategoryIds->isEmpty()) {
            return collect();
        }

        $ignoredCodes = SupercellJsonSyncService::IGNORED_ITEM_CODES;

        return CocItemDefinition::query()
            ->where('category', 'buildings')
            ->whereIn('coc_sub_category_id', $defenseSubCategoryIds)
            ->when(count($ignoredCodes) > 0, fn ($q) => $q->whereNotIn('item_code', $ignoredCodes))
            ->orderBy('item_name')
            ->get(['id', 'item_code', 'item_name', 'coc_sub_category_id']);
    }

    /**
     * Evaluasi satu akun dan simpan hasilnya ke coc_accounts.
     */
    public function evaluateAccount(CocAccount|int $account): ?array
    {
        $acc = $account instanceof CocAccount
            ? $account
            : CocAccount::find($account);

        if (!$acc) {
            return null;
        }

        $th = (int) ($acc->town_hall_level ?? 0);
        if ($th <= 0) {
            return null;
        }

        $defenseDefs = $this->getDefenseDefinitions()->keyBy('item_code');
        $reqsByTier = $this->getValidRequirementsForTh($th, $defenseDefs);

        $itemsByCode = CocAccountItem::query()
            ->where('coc_account_id', $acc->id)
            ->where('category', 'buildings')
            ->get(['item_code', 'item_name', 'total_count', 'max_level', 'levels_detail'])
            ->keyBy('item_code');

        $evaluation = $this->computeEvaluation($reqsByTier, $itemsByCode, $defenseDefs);

        $pursuing = (bool) $acc->is_pursuing_roster;
        if ($evaluation['tier'] === 'roster' && $pursuing) {
            $pursuing = false;
        }

        DB::table('coc_accounts')
            ->where('id', $acc->id)
            ->update([
                'account_tier' => $evaluation['tier'],
                'is_pursuing_roster' => $pursuing,
                'tier_evaluated_at' => now(),
            ]);

        $acc->account_tier = $evaluation['tier'];
        $acc->is_pursuing_roster = $pursuing;

        return $evaluation;
    }

    /**
     * Evaluasi sekumpulan akun sekaligus (misal setelah Update Bangunan Massal).
     */
    public function evaluateAccounts(iterable $accounts): void
    {
        foreach ($accounts as $acc) {
            $this->evaluateAccount($acc);
        }
    }

    /**
     * Evaluasi seluruh akun pada Town Hall tertentu (misal setelah aturan syarat diubah).
     */
    public function evaluateTownHall(int $townHallLevel): int
    {
        $accounts = CocAccount::query()
            ->where('town_hall_level', $townHallLevel)
            ->get();

        foreach ($accounts as $acc) {
            $this->evaluateAccount($acc);
        }

        return $accounts->count();
    }

    /**
     * Evaluasi semua akun di database.
     */
    public function evaluateAll(): int
    {
        $accounts = CocAccount::query()->get();

        foreach ($accounts as $acc) {
            $this->evaluateAccount($acc);
        }

        return $accounts->count();
    }

    /**
     * Inspeksi detail kesiapan & kekurangan satu akun untuk ditampilkan di UI.
     */
    public function inspectAccount(
        CocAccount $account,
        ?Collection $allRequirements = null,
        ?Collection $defenseDefsByCode = null,
        ?Collection $accountBuildingItemsByCode = null
    ): array {
        $th = (int) ($account->town_hall_level ?? 0);
        $defenseDefs = $defenseDefsByCode ?? $this->getDefenseDefinitions()->keyBy('item_code');

        if ($allRequirements !== null) {
            $thReqs = $allRequirements->where('town_hall_level', $th);
            $reqsByTier = $this->filterValidRequirements($th, $thReqs, $defenseDefs);
        } else {
            $reqsByTier = $this->getValidRequirementsForTh($th, $defenseDefs);
        }

        $itemsByCode = $accountBuildingItemsByCode ?? CocAccountItem::query()
            ->where('coc_account_id', $account->id)
            ->where('category', 'buildings')
            ->get(['item_code', 'item_name', 'total_count', 'max_level', 'levels_detail'])
            ->keyBy('item_code');

        return $this->computeEvaluation($reqsByTier, $itemsByCode, $defenseDefs);
    }

    private function getValidRequirementsForTh(int $th, Collection $defenseDefs): array
    {
        $rows = CocThTierRequirement::query()
            ->where('town_hall_level', $th)
            ->get();

        return $this->filterValidRequirements($th, $rows, $defenseDefs);
    }

    private function filterValidRequirements(int $th, Collection $rows, Collection $defenseDefs): array
    {
        $minThMap = SupercellJsonSyncService::MIN_TH_ITEM_CODES;

        $valid = $rows->filter(function ($row) use ($th, $defenseDefs, $minThMap) {
            $code = (int) $row->item_code;
            if (!$defenseDefs->has($code)) {
                return false;
            }
            if (isset($minThMap[$code]) && $th < (int) $minThMap[$code]) {
                return false;
            }

            return true;
        });

        return [
            'roster' => $valid->where('tier', CocThTierRequirement::TIER_ROSTER)->values(),
            'standar' => $valid->where('tier', CocThTierRequirement::TIER_STANDAR)->values(),
        ];
    }

    private function computeEvaluation(array $reqsByTier, Collection $itemsByCode, Collection $defenseDefs): array
    {
        $rosterReqs = $reqsByTier['roster'];
        $standarReqs = $reqsByTier['standar'];

        $hasRosterRules = $rosterReqs->isNotEmpty();
        $hasStandarRules = $standarReqs->isNotEmpty();

        if (!$hasRosterRules && !$hasStandarRules) {
            return [
                'tier' => null,
                'has_roster_rules' => false,
                'has_standar_rules' => false,
                'roster_total_rules' => 0,
                'roster_passed_rules' => 0,
                'roster_readiness_pct' => 0,
                'roster_deficits' => [],
                'standar_deficits' => [],
            ];
        }

        $rosterCheck = $this->checkTierRequirements($rosterReqs, $itemsByCode, $defenseDefs);
        $standarCheck = $this->checkTierRequirements($standarReqs, $itemsByCode, $defenseDefs);

        $tier = 'prematur';
        if ($hasRosterRules && count($rosterCheck['deficits']) === 0) {
            $tier = 'roster';
        } elseif ($hasStandarRules && count($standarCheck['deficits']) === 0) {
            $tier = 'standar';
        }

        $totalRules = $rosterReqs->count();
        $passedRules = $rosterCheck['passed'];
        $readinessPct = $totalRules > 0
            ? (int) round(($passedRules / $totalRules) * 100)
            : 0;

        return [
            'tier' => $tier,
            'has_roster_rules' => $hasRosterRules,
            'has_standar_rules' => $hasStandarRules,
            'roster_total_rules' => $totalRules,
            'roster_passed_rules' => $passedRules,
            'roster_readiness_pct' => $readinessPct,
            'roster_deficits' => $rosterCheck['deficits'],
            'standar_deficits' => $standarCheck['deficits'],
        ];
    }

    private function checkTierRequirements(Collection $reqs, Collection $itemsByCode, Collection $defenseDefs): array
    {
        $deficits = [];
        $passed = 0;

        foreach ($reqs as $req) {
            $code = (int) $req->item_code;
            $minRequired = (int) $req->min_level;
            $def = $defenseDefs->get($code);
            $itemName = $def ? $def->item_name : ('Item #' . $code);

            $item = $itemsByCode->get($code);
            if (!$item || (int) $item->total_count <= 0) {
                $deficits[] = [
                    'item_code' => $code,
                    'item_name' => $itemName,
                    'current_min_level' => 0,
                    'target_level' => $minRequired,
                    'affected_units' => 0,
                    'total_units' => 0,
                    'missing_building' => true,
                ];
                continue;
            }

            $rows = is_array($item->levels_detail)
                ? $item->levels_detail
                : (json_decode((string) $item->levels_detail, true) ?: []);

            if (count($rows) === 0) {
                $rows = [[
                    'lvl' => $item->max_level !== null ? (int) $item->max_level : 0,
                    'count' => max(1, (int) $item->total_count),
                ]];
            }

            $lowestLvl = null;
            $affectedUnits = 0;
            $totalUnits = 0;

            foreach ($rows as $r) {
                if (!is_array($r)) {
                    continue;
                }
                $lvl = isset($r['lvl']) && is_numeric($r['lvl']) ? (int) $r['lvl'] : 0;
                $cnt = isset($r['count']) && (int) $r['count'] > 0 ? (int) $r['count'] : 1;

                $totalUnits += $cnt;
                if ($lowestLvl === null || $lvl < $lowestLvl) {
                    $lowestLvl = $lvl;
                }
                if ($lvl < $minRequired) {
                    $affectedUnits += $cnt;
                }
            }

            if ($affectedUnits > 0) {
                $deficits[] = [
                    'item_code' => $code,
                    'item_name' => $itemName,
                    'current_min_level' => $lowestLvl ?? 0,
                    'target_level' => $minRequired,
                    'affected_units' => $affectedUnits,
                    'total_units' => $totalUnits,
                    'missing_building' => false,
                ];
            } else {
                $passed++;
            }
        }

        usort($deficits, fn ($a, $b) => strcmp($a['item_name'], $b['item_name']));

        return [
            'passed' => $passed,
            'deficits' => $deficits,
        ];
    }
}