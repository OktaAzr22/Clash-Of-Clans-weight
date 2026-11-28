<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use Illuminate\Http\Request;

class MineralComparisonController extends Controller
{
    /**
     * Peta nama item utama CoC berdasarkan data_id JSON
     */
    private const ITEM_NAMES = [
        1000001 => 'Town Hall',
        1000008 => 'Cannon',
        1000009 => 'Archer Tower',
        1000010 => 'Wall',
        1000011 => 'Mortar',
        1000012 => 'Air Defense',
        1000013 => 'Wizard Tower',
        1000014 => 'Clan Castle',
        1000015 => 'Air Sweeper',
        1000019 => 'Hidden Tesla',
        1000020 => 'Bomb Tower',
        1000021 => 'X-Bow',
        1000027 => 'Inferno Tower',
        1000031 => 'Eagle Artillery',
        1000067 => 'Scattershot',
        1000072 => 'Spell Tower',
        1000077 => 'Monolith',
        1000084 => 'Multi-Archer Tower',
        1000085 => 'Ricochet Cannon',
        1000089 => 'Firespitter',
        28000000 => 'Barbarian King',
        28000001 => 'Archer Queen',
        28000002 => 'Grand Warden',
        28000004 => 'Royal Champion',
        28000006 => 'Minion Prince',
    ];

    public function index(Request $request)
    {
        $availableThs = CocAccount::whereNotNull('town_hall_level')
            ->select('town_hall_level')
            ->distinct()
            ->orderByDesc('town_hall_level')
            ->pluck('town_hall_level');

        $selectedTh = $request->filled('th')
            ? (int) $request->input('th')
            : ($availableThs->first() ?? 0);

        $scope = $request->input('scope', 'all'); // all | roster | needs_update

        $query = CocAccount::with('items')
            ->when($selectedTh > 0, fn ($q) => $q->where('town_hall_level', $selectedTh))
            ->when($scope === 'roster', fn ($q) => $q->where('is_war_roster', true))
            ->when($scope === 'needs_update', fn ($q) => $q->where('needs_mineral_update', true))
            ->orderByDesc('war_mineral_ge')
            ->orderBy('name');

        $accounts = $query->get();

        // Hitung variasi mineral pada TH yang sedang dipilih
        $filledMinerals = $accounts->pluck('war_mineral_ge')->filter(fn ($v) => $v !== null)->unique()->values();
        $hasMineralDifference = $filledMinerals->count() > 1;
        $maxMineral = $filledMinerals->max();
        $minMineral = $filledMinerals->min();

        // Pilih Akun 1 dan Akun 2 untuk perbandingan detail side-by-side
        $account1Id = (int) $request->input('acc1', $accounts->get(0)?->id ?? 0);
        $account2Id = (int) $request->input('acc2', $accounts->get(1)?->id ?? 0);

        $account1 = $accounts->firstWhere('id', $account1Id) ?? $accounts->get(0);
        $account2 = $accounts->firstWhere('id', $account2Id) ?? ($accounts->count() > 1 ? $accounts->get(1) : null);

        $sideBySideDiff = null;
        if ($account1 && $account2 && $account1->id !== $account2->id) {
            $sideBySideDiff = $this->compareTwoAccounts($account1, $account2);
        }

        // Bandingkan setiap akun di tabel terhadap Akun #1 sebagai acuan cepat
        $baselineAccount = $accounts->first();
        $rowsWithDiff = $accounts->map(function (CocAccount $acc) use ($baselineAccount) {
            $diffSummary = [];
            if ($baselineAccount && $baselineAccount->id !== $acc->id) {
                $comp = $this->compareTwoAccounts($baselineAccount, $acc);
                $diffSummary = $comp['diffs'];
            }

            return [
                'account'     => $acc,
                'diffs'       => $diffSummary,
                'total_items' => $acc->items->sum('count'),
            ];
        });

        $needsUpdateTotal = CocAccount::where('needs_mineral_update', true)->count();

        return view('mineral-comparison.index', [
            'availableThs'         => $availableThs,
            'selectedTh'           => $selectedTh,
            'scope'                => $scope,
            'accounts'             => $accounts,
            'rowsWithDiff'         => $rowsWithDiff,
            'account1'             => $account1,
            'account2'             => $account2,
            'sideBySideDiff'       => $sideBySideDiff,
            'hasMineralDifference' => $hasMineralDifference,
            'maxMineral'           => $maxMineral,
            'minMineral'           => $minMineral,
            'needsUpdateTotal'     => $needsUpdateTotal,
        ]);
    }

    /**
     * Membandingkan susunan bangunan & hero antara Akun 1 dan Akun 2
     */
    private function compareTwoAccounts(CocAccount $acc1, CocAccount $acc2): array
    {
        $map1 = $this->buildItemSignatureMap($acc1);
        $map2 = $this->buildItemSignatureMap($acc2);

        $allDataIds = collect(array_keys($map1))
            ->merge(array_keys($map2))
            ->unique()
            ->sort()
            ->values();

        $diffs = [];

        foreach ($allDataIds as $dataId) {
            $item1 = $map1[$dataId] ?? ['name' => $this->resolveItemName($dataId), 'summary' => 'Tidak ada', 'score' => 0];
            $item2 = $map2[$dataId] ?? ['name' => $this->resolveItemName($dataId), 'summary' => 'Tidak ada', 'score' => 0];

            if ($item1['summary'] !== $item2['summary']) {
                $diffs[] = [
                    'data_id'    => $dataId,
                    'name'       => $item1['name'] ?: $item2['name'],
                    'acc1_text'  => $item1['summary'],
                    'acc2_text'  => $item2['summary'],
                    'acc1_score' => $item1['score'],
                    'acc2_score' => $item2['score'],
                ];
            }
        }

        $ge1 = $acc1->war_mineral_ge;
        $ge2 = $acc2->war_mineral_ge;
        $mineralDiff = ($ge1 !== null && $ge2 !== null) ? ($ge1 - $ge2) : null;

        return [
            'diffs'        => $diffs,
            'is_identical' => empty($diffs) && ($acc1->items->isNotEmpty() || $acc2->items->isNotEmpty()),
            'no_json_data' => $acc1->items->isEmpty() || $acc2->items->isEmpty(),
            'mineral_diff' => $mineralDiff,
        ];
    }

    private function buildItemSignatureMap(CocAccount $account): array
    {
        $grouped = [];

        foreach ($account->items as $item) {
            $dataId = (int) $item->data_id;
            // Lewati Wall (1000010) atau Trap jika ingin fokus ke bangunan utama & hero, atau tetap tampilkan semua:
            $level = (int) $item->level;
            $count = max(1, (int) ($item->count ?? 1));

            if (!isset($grouped[$dataId])) {
                $grouped[$dataId] = [
                    'name'   => $item->name ?? $this->resolveItemName($dataId),
                    'levels' => [],
                    'score'  => 0,
                ];
            }

            $grouped[$dataId]['levels'][$level] = ($grouped[$dataId]['levels'][$level] ?? 0) + $count;
            $grouped[$dataId]['score'] += ($level * $count);
        }

        $result = [];
        foreach ($grouped as $dataId => $info) {
            krsort($info['levels']);
            $parts = [];
            foreach ($info['levels'] as $lvl => $cnt) {
                $parts[] = "{$cnt}x Lv.{$lvl}";
            }
            $result[$dataId] = [
                'name'    => $info['name'],
                'summary' => implode(', ', $parts),
                'score'   => $info['score'],
            ];
        }

        return $result;
    }

    private function resolveItemName(int $dataId): string
    {
        return self::ITEM_NAMES[$dataId] ?? "Item #{$dataId}";
    }
}