<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocSubCategory;
use App\Services\AccountGroupingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountGroupingController extends Controller
{
    public function index(Request $request, AccountGroupingService $groupingService): View
    {
        $mode = $request->query('mode', 'th_and_defense');
        if (!in_array($mode, ['th_only', 'th_and_defense'], true)) {
            $mode = 'th_and_defense';
        }

        $filterTh = $request->filled('th') ? (int) $request->query('th') : null;
        $subCategorySlug = (string) $request->query('sub_category', 'all_defense');

        $availableThLevels = CocAccount::whereNotNull('town_hall_level')
            ->distinct()
            ->orderByDesc('town_hall_level')
            ->pluck('town_hall_level');

        $subCategories = CocSubCategory::orderBy('sort_order')->get();

        $thGroups = collect();
        $defenseGroupingResult = [
            'groups' => collect(),
            'unsynced_accounts' => collect(),
            'target_sub_categories' => collect(),
        ];

        if ($mode === 'th_only') {
            $thGroups = $groupingService->groupByTownHall($filterTh);
        } else {
            $defenseGroupingResult = $groupingService->groupByTownHallAndDefenses($filterTh, $subCategorySlug);
        }

        return view('groups.index', compact(
            'mode',
            'filterTh',
            'subCategorySlug',
            'availableThLevels',
            'subCategories',
            'thGroups',
            'defenseGroupingResult'
        ));
    }
}