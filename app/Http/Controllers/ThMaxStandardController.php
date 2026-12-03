<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocAccountItem;
use App\Models\CocItemDefinition;
use App\Models\CocThMaxStandard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ThMaxStandardController extends Controller
{
    public function index(Request $request)
    {
        $accountThs = CocAccount::distinct()->pluck('town_hall_level');
        $standardThs = CocThMaxStandard::distinct()->pluck('town_hall_level');

        // Urutkan dari TH terkecil ke TH terbesar
        $thLevels = $accountThs->merge($standardThs)
            ->map(fn ($th) => (int) $th)
            ->unique()
            ->sort()
            ->values();

        if ($thLevels->isEmpty()) {
            $thLevels = collect(range(2, 17));
        }

        $selectedTh = (int) ($request->query('th') ?? $thLevels->first());

        // Hanya Bangunan Desa Asal (category = 'buildings')
        $definitions = CocItemDefinition::where('category', 'buildings')
            ->orderBy('item_name')
            ->get();

        $buildingCodes = $definitions->pluck('item_code');

        $savedStandards = CocThMaxStandard::where('town_hall_level', $selectedTh)
            ->whereIn('item_code', $buildingCodes)
            ->get()
            ->keyBy('item_code');

        // Nilai tertinggi dari semua TH di bawah $selectedTh sebagai batas bawah logis
        $lowerStandards = CocThMaxStandard::where('town_hall_level', '<', $selectedTh)
            ->whereIn('item_code', $buildingCodes)
            ->get()
            ->groupBy('item_code')
            ->map(fn ($rows) => [
                'max_count' => (int) $rows->max('max_count'),
                'max_level' => (int) $rows->max('max_level'),
            ]);

        $accountsInTh = CocAccount::where('town_hall_level', $selectedTh)
            ->orderBy('name')
            ->get();

        return view('th-standards.index', [
            'thLevels'       => $thLevels,
            'selectedTh'     => $selectedTh,
            'definitions'    => $definitions,
            'savedStandards' => $savedStandards,
            'lowerStandards' => $lowerStandards,
            'accountsInTh'   => $accountsInTh,
        ]);
    }

    /**
     * Mengambil data bangunan desa asal berurutan dari TH terkecil ke TH terbesar.
     */
    public function generateAll()
    {
        $thLevels = CocAccount::distinct()
            ->orderBy('town_hall_level', 'asc')
            ->pluck('town_hall_level')
            ->map(fn ($th) => (int) $th)
            ->values();

        if ($thLevels->isEmpty()) {
            return back()->with('error', 'Belum ada data akun di database.');
        }

        $buildingCodes = CocItemDefinition::where('category', 'buildings')->pluck('item_code');

        $runningMaxLevel = [];
        $runningMaxCount = [];
        $totalSaved = 0;

        DB::transaction(function () use ($thLevels, $buildingCodes, &$runningMaxLevel, &$runningMaxCount, &$totalSaved) {
            // Bersihkan data selain bangunan desa asal jika masih tersisa dari percobaan sebelumnya
            CocThMaxStandard::whereNotIn('item_code', $buildingCodes)->delete();

            foreach ($thLevels as $th) {
                $observed = CocAccountItem::query()
                    ->join('coc_accounts', 'coc_accounts.id', '=', 'coc_account_items.coc_account_id')
                    ->where('coc_accounts.town_hall_level', $th)
                    ->where('coc_account_items.category', 'buildings')
                    ->whereNotNull('coc_account_items.max_level')
                    ->groupBy('coc_account_items.item_code')
                    ->selectRaw('coc_account_items.item_code, MAX(coc_account_items.total_count) as max_count, MAX(coc_account_items.max_level) as max_level')
                    ->get()
                    ->keyBy('item_code');

                $allCodes = collect(array_keys($runningMaxLevel))
                    ->merge($observed->keys())
                    ->unique();

                foreach ($allCodes as $code) {
                    $obs = $observed->get($code);

                    if ($obs) {
                        $count = (int) ($obs->max_count ?? 1);
                        $level = max((int) $obs->max_level, $runningMaxLevel[$code] ?? 0);
                    } else {
                        $count = $runningMaxCount[$code] ?? 1;
                        $level = $runningMaxLevel[$code] ?? 1;
                    }

                    $runningMaxCount[$code] = $count;
                    $runningMaxLevel[$code] = $level;

                    CocThMaxStandard::updateOrCreate(
                        [
                            'town_hall_level' => $th,
                            'item_code'       => $code,
                        ],
                        [
                            'max_count'   => $count,
                            'max_level'   => $level,
                            'is_verified' => true,
                        ]
                    );

                    $totalSaved++;
                }
            }
        });

        return redirect()
            ->route('th-standards.index', ['th' => $thLevels->first()])
            ->with('success', "Berhasil menyusun {$totalSaved} standar bangunan desa asal dari TH {$thLevels->first()} sampai TH {$thLevels->last()}.");
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'town_hall_level'   => ['required', 'integer', 'min:1', 'max:25'],
            'items'             => ['required', 'array'],
            'items.*.max_count' => ['nullable', 'integer', 'min:0', 'max:500'],
            'items.*.max_level' => ['nullable', 'integer', 'min:1', 'max:150'],
        ]);

        $thLevel = (int) $validated['town_hall_level'];
        $buildingCodes = CocItemDefinition::where('category', 'buildings')->pluck('item_code')->flip();
        $savedCount = 0;

        DB::transaction(function () use ($thLevel, $validated, $buildingCodes, &$savedCount) {
            foreach ($validated['items'] as $itemCode => $values) {
                if (!$buildingCodes->has($itemCode)) {
                    continue;
                }

                $count = $values['max_count'] ?? null;
                $level = $values['max_level'] ?? null;

                if ($count === null || $count === '' || $level === null || $level === '') {
                    CocThMaxStandard::where('town_hall_level', $thLevel)
                        ->where('item_code', $itemCode)
                        ->delete();
                    continue;
                }

                CocThMaxStandard::updateOrCreate(
                    [
                        'town_hall_level' => $thLevel,
                        'item_code'       => $itemCode,
                    ],
                    [
                        'max_count'   => (int) $count,
                        'max_level'   => (int) $level,
                        'is_verified' => true,
                    ]
                );

                $savedCount++;
            }
        });

        return back()->with('success', "Berhasil menyimpan {$savedCount} standar bangunan untuk TH {$thLevel}.");
    }

    public function copyFromAccount(Request $request)
    {
        $validated = $request->validate([
            'town_hall_level' => ['required', 'integer', 'min:1', 'max:25'],
            'account_id'      => ['required', 'exists:coc_accounts,id'],
        ]);

        $thLevel = (int) $validated['town_hall_level'];
        $account = CocAccount::findOrFail($validated['account_id']);
        $buildingCodes = CocItemDefinition::where('category', 'buildings')->pluck('item_code');

        $lowerMaxLevels = CocThMaxStandard::where('town_hall_level', '<', $thLevel)
            ->whereIn('item_code', $buildingCodes)
            ->groupBy('item_code')
            ->selectRaw('item_code, MAX(max_level) as highest_level')
            ->pluck('highest_level', 'item_code')
            ->map(fn ($lvl) => (int) $lvl)
            ->all();

        $items = CocAccountItem::where('coc_account_id', $account->id)
            ->where('category', 'buildings')
            ->whereNotNull('max_level')
            ->get();

        DB::transaction(function () use ($thLevel, $items, $lowerMaxLevels) {
            foreach ($items as $item) {
                $level = max((int) $item->max_level, $lowerMaxLevels[$item->item_code] ?? 0);

                CocThMaxStandard::updateOrCreate(
                    [
                        'town_hall_level' => $thLevel,
                        'item_code'       => $item->item_code,
                    ],
                    [
                        'max_count'   => (int) ($item->total_count ?? 1),
                        'max_level'   => $level,
                        'is_verified' => true,
                    ]
                );
            }
        });

        return back()->with('success', "Data bangunan {$account->name} disalin ke TH {$thLevel}.");
    }
}