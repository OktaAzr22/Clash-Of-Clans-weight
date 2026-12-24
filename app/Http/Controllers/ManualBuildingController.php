<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocAccountItem;
use App\Models\CocItemDefinition;
use App\Services\AccountTierEvaluatorService;
use App\Services\SupercellJsonSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ManualBuildingController extends Controller
{
    public function index(Request $request): View
    {
        $accounts = CocAccount::query()
            ->orderByDesc('town_hall_level')
            ->orderBy('name')
            ->get(['id', 'name', 'tag', 'town_hall_level', 'last_synced_at']);

        $accountQuery = trim((string) $request->query('q', ''));
        $buildingQuery = trim((string) $request->query('building_q', ''));
        $selectedAccountId = $request->integer('account_id') ?: null;

        $matchedAccounts = collect();
        if ($accountQuery !== '') {
            $needleName = mb_strtolower($accountQuery);
            $needleTag = ltrim(strtoupper(str_replace(' ', '', $accountQuery)), '#');

            $matchedAccounts = $accounts->filter(function ($acc) use ($needleName, $needleTag) {
                $nameMatch = str_contains(mb_strtolower((string) $acc->name), $needleName);
                $tagNormalized = ltrim(strtoupper((string) $acc->tag), '#');
                $tagMatch = $needleTag !== '' && str_contains($tagNormalized, $needleTag);

                return $nameMatch || $tagMatch;
            })->values();
        }

        $selectedAccount = $selectedAccountId
            ? $accounts->firstWhere('id', $selectedAccountId)
            : null;

        // Jika mencari lewat tombol Search dan hanya ada 1 akun yang cocok, langsung buka akun tersebut
        if (!$selectedAccount && $accountQuery !== '' && $matchedAccounts->count() === 1) {
            $selectedAccount = $matchedAccounts->first();
        }

        $items = collect();
        $parsedLevelsByItem = [];
        $availableDefinitions = collect();

        if ($selectedAccount) {
            $items = CocAccountItem::query()
                ->where('coc_account_id', $selectedAccount->id)
                ->where('category', 'buildings')
                ->orderBy('item_name')
                ->get();

            foreach ($items as $item) {
                $rawLevels = is_array($item->levels_detail)
                    ? $item->levels_detail
                    : (json_decode((string) $item->levels_detail, true) ?: []);

                if (count($rawLevels) === 0) {
                    $rawLevels = [[
                        'lvl' => $item->max_level ?? 1,
                        'count' => max(1, (int) $item->total_count),
                    ]];
                }

                usort($rawLevels, fn ($a, $b) => ($a['lvl'] ?? 0) <=> ($b['lvl'] ?? 0));
                $parsedLevelsByItem[$item->id] = array_values($rawLevels);
            }

            $existingCodes = $items->pluck('item_code')->all();
            $excludedCodes = array_values(array_unique(array_merge(
                SupercellJsonSyncService::IGNORED_ITEM_CODES,
                $existingCodes
            )));

            $availableDefinitions = CocItemDefinition::query()
                ->where('category', 'buildings')
                ->when(count($excludedCodes) > 0, fn ($q) => $q->whereNotIn('item_code', $excludedCodes))
                ->orderBy('item_name')
                ->get(['id', 'item_code', 'item_name']);
        }

        $accountsPayload = $accounts->map(function ($acc) {
            return [
                'id' => $acc->id,
                'name' => $acc->name,
                'tag' => $acc->tag,
                'th' => $acc->town_hall_level,
            ];
        })->values();

        return view('manual-buildings.index', [
            'accountsCount' => $accounts->count(),
            'accountsPayload' => $accountsPayload,
            'accountQuery' => $accountQuery,
            'buildingQuery' => $buildingQuery,
            'matchedAccounts' => $matchedAccounts,
            'selectedAccount' => $selectedAccount,
            'items' => $items,
            'parsedLevelsByItem' => $parsedLevelsByItem,
            'availableDefinitions' => $availableDefinitions,
            'minThMap' => SupercellJsonSyncService::MIN_TH_ITEM_CODES,
        ]);
    }

    public function updateItem(Request $request, CocAccount $account, CocAccountItem $item): RedirectResponse
    {
        abort_if(
            (int) $item->coc_account_id !== (int) $account->id || $item->category !== 'buildings',
            404
        );

        $validated = $request->validate([
            'levels' => ['required', 'array', 'min:1'],
            'levels.*.lvl' => ['required', 'integer', 'min:0', 'max:99'],
            'levels.*.count' => ['required', 'integer', 'min:1', 'max:500'],
            'levels.*.gear_up' => ['nullable'],
            'levels.*.upgrading_timer' => ['nullable', 'integer', 'min:0'],
        ], [
            'levels.required' => 'Minimal harus ada 1 baris level bangunan.',
            'levels.min' => 'Minimal harus ada 1 baris level bangunan.',
            'levels.*.lvl.required' => 'Level wajib diisi.',
            'levels.*.lvl.integer' => 'Level harus berupa angka.',
            'levels.*.count.required' => 'Jumlah bangunan wajib diisi.',
            'levels.*.count.min' => 'Jumlah bangunan minimal 1.',
        ]);

        // Gabungkan baris level yang identik agar JSON levels_detail tetap rapi
        $grouped = [];
        foreach ($validated['levels'] as $row) {
            $lvl = (int) $row['lvl'];
            $cnt = (int) $row['count'];
            $gearUp = !empty($row['gear_up']);
            $timer = isset($row['upgrading_timer']) && $row['upgrading_timer'] !== '' && (int) $row['upgrading_timer'] > 0
                ? (int) $row['upgrading_timer']
                : null;

            $key = $lvl . '|' . ($gearUp ? '1' : '0') . '|' . ($timer ?? '');
            if (!isset($grouped[$key])) {
                $entry = [
                    'lvl' => $lvl,
                    'count' => 0,
                ];
                if ($timer !== null) {
                    $entry['upgrading_timer'] = $timer;
                }
                if ($gearUp) {
                    $entry['gear_up'] = true;
                }
                $grouped[$key] = $entry;
            }
            $grouped[$key]['count'] += $cnt;
        }

        $normalizedLevels = array_values($grouped);
        usort($normalizedLevels, fn ($a, $b) => ($a['lvl'] <=> $b['lvl']));

        $totalCount = array_sum(array_column($normalizedLevels, 'count'));
        $maxLevel = max(array_column($normalizedLevels, 'lvl'));

        DB::transaction(function () use ($account, $item, $normalizedLevels, $totalCount, $maxLevel) {
            DB::table('coc_account_items')
                ->where('id', $item->id)
                ->update([
                    'total_count' => $totalCount,
                    'max_level' => $maxLevel,
                    'levels_detail' => json_encode($normalizedLevels),
                    'updated_at' => now(),
                ]);

            $accountUpdate = [
                'data_hash' => null,
                'updated_at' => now(),
            ];

            if ((int) $item->item_code === 1000001) {
                $accountUpdate['town_hall_level'] = $maxLevel;
            }

            DB::table('coc_accounts')
                ->where('id', $account->id)
                ->update($accountUpdate);
        });

        app(AccountTierEvaluatorService::class)->evaluateAccount($account->id);

        $redirectParams = $this->buildRedirectParams($request, $account->id, true);

        return redirect()
            ->route('manual-buildings.index', $redirectParams)
            ->withFragment('item-' . $item->id)
            ->with('success', "Berhasil memperbarui {$item->item_name} (Total: {$totalCount}, Max Lv: {$maxLevel}) untuk akun {$account->name}.");
    }

    public function storeItem(Request $request, CocAccount $account): RedirectResponse
    {
        $validated = $request->validate([
            'item_code' => [
                'required',
                'integer',
                Rule::exists('coc_item_definitions', 'item_code')->where('category', 'buildings'),
            ],
            'lvl' => ['required', 'integer', 'min:0', 'max:99'],
            'count' => ['required', 'integer', 'min:1', 'max:500'],
            'gear_up' => ['nullable'],
        ], [
            'item_code.required' => 'Pilih bangunan terlebih dahulu.',
            'item_code.exists' => 'Bangunan tidak ditemukan di daftar definisi.',
            'lvl.required' => 'Level awal wajib diisi.',
            'count.required' => 'Jumlah awal wajib diisi.',
        ]);

        $itemCode = (int) $validated['item_code'];
        $redirectParams = $this->buildRedirectParams($request, $account->id, false);

        if (in_array($itemCode, SupercellJsonSyncService::IGNORED_ITEM_CODES, true)) {
            return redirect()
                ->route('manual-buildings.index', $redirectParams)
                ->with('error', "Item #{$itemCode} sedang masuk daftar IGNORED_ITEM_CODES di SupercellJsonSyncService.");
        }

        $exists = CocAccountItem::query()
            ->where('coc_account_id', $account->id)
            ->where('category', 'buildings')
            ->where('item_code', $itemCode)
            ->exists();

        if ($exists) {
            return redirect()
                ->route('manual-buildings.index', $redirectParams)
                ->with('error', 'Bangunan tersebut sudah ada pada akun ini. Silakan ubah langsung dari daftar di bawah.');
        }

        $definition = CocItemDefinition::query()
            ->where('category', 'buildings')
            ->where('item_code', $itemCode)
            ->firstOrFail();

        $lvl = (int) $validated['lvl'];
        $cnt = (int) $validated['count'];
        $row = ['lvl' => $lvl, 'count' => $cnt];
        if (!empty($validated['gear_up'])) {
            $row['gear_up'] = true;
        }

        $newId = DB::transaction(function () use ($account, $definition, $itemCode, $row, $lvl, $cnt) {
            $now = now();

            $id = DB::table('coc_account_items')->insertGetId([
                'coc_account_id' => $account->id,
                'category' => 'buildings',
                'item_code' => $itemCode,
                'item_name' => $definition->item_name,
                'total_count' => $cnt,
                'max_level' => $lvl,
                'levels_detail' => json_encode([$row]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $accountUpdate = [
                'data_hash' => null,
                'updated_at' => $now,
            ];

            if ($itemCode === 1000001) {
                $accountUpdate['town_hall_level'] = $lvl;
            }

            DB::table('coc_accounts')
                ->where('id', $account->id)
                ->update($accountUpdate);

            return $id;
        });

        app(AccountTierEvaluatorService::class)->evaluateAccount($account->id);

        // Sengaja tidak menyertakan building_q agar bangunan yang baru ditambahkan langsung terlihat
        return redirect()
            ->route('manual-buildings.index', $redirectParams)
            ->withFragment('item-' . $newId)
            ->with('success', "Bangunan {$definition->item_name} berhasil ditambahkan ke akun {$account->name}.");
    }

    public function destroyItem(Request $request, CocAccount $account, CocAccountItem $item): RedirectResponse
    {
        abort_if(
            (int) $item->coc_account_id !== (int) $account->id || $item->category !== 'buildings',
            404
        );

        $itemName = $item->item_name;

        DB::transaction(function () use ($account, $item) {
            DB::table('coc_account_items')->where('id', $item->id)->delete();

            DB::table('coc_accounts')
                ->where('id', $account->id)
                ->update([
                    'data_hash' => null,
                    'updated_at' => now(),
                ]);
        });

        app(AccountTierEvaluatorService::class)->evaluateAccount($account->id);

        $redirectParams = $this->buildRedirectParams($request, $account->id, true);

        return redirect()
            ->route('manual-buildings.index', $redirectParams)
            ->with('success', "Bangunan {$itemName} berhasil dihapus dari akun {$account->name}.");
    }

    private function buildRedirectParams(Request $request, int $accountId, bool $includeBuildingQuery): array
    {
        $params = ['account_id' => $accountId];

        $q = trim((string) $request->input('q', ''));
        if ($q !== '') {
            $params['q'] = $q;
        }

        if ($includeBuildingQuery) {
            $buildingQ = trim((string) $request->input('building_q', ''));
            if ($buildingQ !== '') {
                $params['building_q'] = $buildingQ;
            }
        }

        return $params;
    }
}