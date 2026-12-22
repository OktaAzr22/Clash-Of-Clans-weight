<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocSubCategory;
use App\Services\AccountGroupingService;
use Illuminate\Http\Request;

class CocGroupingController extends Controller
{
    public function index(Request $request, AccountGroupingService$groupingService)
    {
        $requestedMode = (string)$request->query('mode', 'th_and_defense');
        $mode = in_array($requestedMode, ['th_only', 'th_and_defense', 'th_and_max_defense'], true)
            ? $requestedMode
            : 'th_and_defense';

        $thFilter =$request->query('th');
        $parsedTh = ($thFilter !== null && $thFilter !== '') ? (int)$thFilter : null;
        $subCategorySlug =$request->query('sub_category', 'all_defense');

        $availableTh = CocAccount::whereNotNull('town_hall_level')
            ->distinct()
            ->orderByDesc('town_hall_level')
            ->pluck('town_hall_level');

        $subCategories = CocSubCategory::orderBy('sort_order')->get();

        $thGroups = collect();$defenseGroupingResult = null;

        if ($mode === 'th_only') {$thGroups = $groupingService->groupByTownHall($parsedTh);

            $unsyncedAccounts = CocAccount::whereNull('last_synced_at')
                ->when($parsedTh !== null, fn ($q) => $q->where('town_hall_level',$parsedTh))
                ->orderBy('name')
                ->get();
        } elseif ($mode === 'th_and_max_defense') {
            $defenseGroupingResult =$groupingService->groupByTownHallAndMaxDefenses($parsedTh,$subCategorySlug);
            $unsyncedAccounts =$defenseGroupingResult['unsynced_accounts'] ?? collect();
        } else {
            $defenseGroupingResult =$groupingService->groupByTownHallAndDefenses($parsedTh,$subCategorySlug);
            $unsyncedAccounts =$defenseGroupingResult['unsynced_accounts'] ?? collect();
        }

        $viewData = [
            'mode' => $mode,
            'thFilter' => $thFilter,
            'subCategorySlug' => $subCategorySlug,
            'availableTh' => $availableTh,
            'subCategories' => $subCategories,
            'thGroups' => $thGroups,
            'defenseGroupingResult' => $defenseGroupingResult,
            'unsyncedAccounts' => $unsyncedAccounts,
        ];

        $isJsonRequest = $request->ajax() ? true : $request->wantsJson();

        if ($isJsonRequest) {
            return response()->json([
                'ok' => true,
                'html' => view('grouping.partials.content', $viewData)->render(),
            ]);
        }

        return view('grouping.index', $viewData);
    }
}