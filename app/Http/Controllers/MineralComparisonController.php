<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocMineralLog;
use Illuminate\Http\Request;

class MineralComparisonController extends Controller
{
    /**
     * Katalog item CoC beserta kategorinya (Pertahanan vs Sumber Daya vs Hero vs Pasukan vs Tembok)
     */
    private const ITEM_CATALOG = [
        // Pertahanan
        1000001 => ['name' => 'Town Hall',           'cat' => 'Pertahanan'],
        1000008 => ['name' => 'Cannon',              'cat' => 'Pertahanan'],
        1000009 => ['name' => 'Archer Tower',        'cat' => 'Pertahanan'],
        1000011 => ['name' => 'Mortar',              'cat' => 'Pertahanan'],
        1000012 => ['name' => 'Air Defense',         'cat' => 'Pertahanan'],
        1000013 => ['name' => 'Wizard Tower',        'cat' => 'Pertahanan'],
        1000015 => ['name' => 'Air Sweeper',         'cat' => 'Pertahanan'],
        1000019 => ['name' => 'Hidden Tesla',        'cat' => 'Pertahanan'],
        1000020 => ['name' => 'Bomb Tower',          'cat' => 'Pertahanan'],
        1000021 => ['name' => 'X-Bow',               'cat' => 'Pertahanan'],
        1000027 => ['name' => 'Inferno Tower',       'cat' => 'Pertahanan'],
        1000031 => ['name' => 'Eagle Artillery',     'cat' => 'Pertahanan'],
        1000067 => ['name' => 'Scattershot',         'cat' => 'Pertahanan'],
        1000072 => ['name' => 'Spell Tower',         'cat' => 'Pertahanan'],
        1000077 => ['name' => 'Monolith',            'cat' => 'Pertahanan'],
        1000084 => ['name' => 'Multi-Archer Tower',  'cat' => 'Pertahanan'],
        1000085 => ['name' => 'Ricochet Cannon',     'cat' => 'Pertahanan'],
        1000089 => ['name' => 'Firespitter',         'cat' => 'Pertahanan'],

        // Hero
        28000000 => ['name' => 'Barbarian King',     'cat' => 'Hero'],
        28000001 => ['name' => 'Archer Queen',       'cat' => 'Hero'],
        28000002 => ['name' => 'Grand Warden',       'cat' => 'Hero'],
        28000004 => ['name' => 'Royal Champion',     'cat' => 'Hero'],
        28000006 => ['name' => 'Minion Prince',      'cat' => 'Hero'],

        // Sumber Daya
        1000002 => ['name' => 'Elixir Collector',    'cat' => 'Sumber Daya'],
        1000003 => ['name' => 'Elixir Storage',      'cat' => 'Sumber Daya'],
        1000004 => ['name' => 'Gold Mine',           'cat' => 'Sumber Daya'],
        1000005 => ['name' => 'Gold Storage',        'cat' => 'Sumber Daya'],
        1000023 => ['name' => 'Dark Elixir Drill',   'cat' => 'Sumber Daya'],
        1000024 => ['name' => 'Dark Elixir Storage', 'cat' => 'Sumber Daya'],

        // Pasukan / Utilitas
        1000000 => ['name' => 'Army Camp',           'cat' => 'Pasukan'],
        1000006 => ['name' => 'Barracks',            'cat' => 'Pasukan'],
        1000007 => ['name' => 'Laboratory',          'cat' => 'Pasukan'],
        1000014 => ['name' => 'Clan Castle',         'cat' => 'Pasukan'],
        1000022 => ['name' => 'Spell Factory',       'cat' => 'Pasukan'],
        1000026 => ['name' => 'Dark Barracks',       'cat' => 'Pasukan'],
        1000029 => ['name' => 'Dark Spell Factory',  'cat' => 'Pasukan'],
        1000059 => ['name' => 'Workshop',            'cat' => 'Pasukan'],
        1000068 => ['name' => 'Pet House',           'cat' => 'Pasukan'],
        1000070 => ['name' => 'Blacksmith',          'cat' => 'Pasukan'],
        1000071 => ['name' => 'Hero Hall',           'cat' => 'Pasukan'],

        // Tembok & Jebakan
        1000010 => ['name' => 'Wall',                'cat' => 'Tembok & Jebakan'],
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

        $scope = $request->input('scope', 'all');       // all | roster | needs_update
        $category = $request->input('cat', 'all');      // all | Pertahanan | Hero | Sumber Daya | Pasukan | Tembok & Jebakan
        $onlyDiff = $request->boolean('only_diff', true);

        $rawAccounts = CocAccount::with('items')
            ->when($selectedTh > 0, fn ($q) => $q->where('town_hall_level', $selectedTh))
            ->when($scope === 'roster', fn ($q) => $q->where('is_war_roster', true))
            ->when($scope === 'needs_update', fn ($q) => $q->where('needs_mineral_update', true))
            ->get();

        // Hitung skor per kategori tiap akun dan urutkan dari mineral terbesar / bobot pertahanan tertinggi
        $accounts = $rawAccounts->map(function (CocAccount $acc) {
            $catScores = [
                'Pertahanan'       => 0,
                'Hero'             => 0,
                'Sumber Daya'      => 0,
                'Pasukan'          => 0,
                'Tembok & Jebakan' => 0,
            ];

            foreach ($acc->items as $item) {
                $dataId = (int) $item->data_id;
                $cat = $this->resolveCategory($dataId);
                $catScores[$cat] = ($catScores[$cat] ?? 0) + ((int) $item->level * max(1, (int) ($item->count ?? 1)));
            }

            $acc->cat_scores = $catScores;
            $acc->has_json = $acc->items->isNotEmpty();
            return $acc;
        })->sort(function (CocAccount $a, CocAccount $b) {
            $geA = $a->war_mineral_ge ?? -1;
            $geB = $b->war_mineral_ge ?? -1;
            if ($geA !== $geB) {
                return $geB <=> $geA;
            }
            if ($a->cat_scores['Pertahanan'] !== $b->cat_scores['Pertahanan']) {
                return $b->cat_scores['Pertahanan'] <=> $a->cat_scores['Pertahanan'];
            }
            return strcmp((string) $a->name, (string) $b->name);
        })->values();

        // Bangun peta item untuk semua akun pada TH ini
        $accountMaps = [];
        $allDataIds = collect();

        foreach ($accounts as $acc) {
            $map = $this->buildItemMap($acc);
            $accountMaps[$acc->id] = $map;
            $allDataIds = $allDataIds->merge(array_keys($map));
        }
        $allDataIds = $allDataIds->unique()->sort()->values();

        // Hitung diagnosis & kesimpulan penyebab perbedaan setiap akun dibanding Akun #1 (tertinggi di TH ini)
        $baseline = $accounts->first();
        $accountCards = $accounts->map(function (CocAccount $acc, int $index) use ($baseline, $accountMaps, $allDataIds) {
            $mineralDiff = ($baseline && $baseline->war_mineral_ge !== null && $acc->war_mineral_ge !== null)
                ? ($acc->war_mineral_ge - $baseline->war_mineral_ge)
                : null;

            $diffByCategory = [
                'Pertahanan'       => [],
                'Hero'             => [],
                'Sumber Daya'      => [],
                'Pasukan'          => [],
                'Tembok & Jebakan' => [],
            ];

            if ($baseline && $baseline->id !== $acc->id && $baseline->has_json && $acc->has_json) {
                foreach ($allDataIds as $dataId) {
                    $bItem = $accountMaps[$baseline->id][$dataId] ?? null;
                    $aItem = $accountMaps[$acc->id][$dataId] ?? null;
                    $bText = $bItem['summary'] ?? 'Tidak ada';
                    $aText = $aItem['summary'] ?? 'Tidak ada';

                    if ($bText !== $aText) {
                        $cat = $this->resolveCategory((int) $dataId);
                        $name = $bItem['name'] ?? ($aItem['name'] ?? $this->resolveName((int) $dataId));
                        $diffByCategory[$cat][] = "{$name} ({$aText} vs #1: {$bText})";
                    }
                }
            }

            $reasonSummary = $this->buildReasonConclusion($acc, $baseline, $index, $mineralDiff, $diffByCategory);

            return [
                'rank'             => $index + 1,
                'account'          => $acc,
                'mineral_diff'     => $mineralDiff,
                'diff_by_category' => $diffByCategory,
                'reason_summary'   => $reasonSummary,
            ];
        });

        // Bangun baris matriks lengkap untuk semua akun di TH ini
        $accountsWithJson = $accounts->filter(fn ($a) => $a->has_json)->values();
        $matrixRows = [];

        foreach ($allDataIds as $dataId) {
            $cat = $this->resolveCategory((int) $dataId);
            if ($category !== 'all' && $cat !== $category) {
                continue;
            }

            $itemName = $this->resolveName((int) $dataId);
            $cells = [];
            $summaries = [];
            $scores = [];

            foreach ($accounts as $acc) {
                if (!$acc->has_json) {
                    $cells[$acc->id] = ['has_json' => false, 'text' => 'Belum JSON', 'score' => null];
                    continue;
                }

                $entry = $accountMaps[$acc->id][$dataId] ?? ['name' => $itemName, 'summary' => 'Tidak ada', 'score' => 0];
                $cells[$acc->id] = ['has_json' => true, 'text' => $entry['summary'], 'score' => $entry['score']];
                $summaries[] = $entry['summary'];
                $scores[] = $entry['score'];
            }

            $isDiff = $accountsWithJson->count() >= 2 && count(array_unique($summaries)) > 1;
            if ($onlyDiff && !$isDiff) {
                continue;
            }

            $matrixRows[] = [
                'data_id'   => $dataId,
                'name'      => $itemName,
                'category'  => $cat,
                'is_diff'   => $isDiff,
                'max_score' => !empty($scores) ? max($scores) : 0,
                'min_score' => !empty($scores) ? min($scores) : 0,
                'cells'     => $cells,
            ];
        }

        // Ambil riwayat perubahan mineral (Sebelum -> Sesudah + Kesimpulan) untuk TH ini
        $mineralLogs = CocMineralLog::with('account')
            ->when($selectedTh > 0, fn ($q) => $q->where('town_hall_level', $selectedTh))
            ->latest()
            ->limit(25)
            ->get();

        $needsUpdateTotal = CocAccount::where('needs_mineral_update', true)->count();

        return view('mineral-comparison.index', [
            'availableThs'     => $availableThs,
            'selectedTh'       => $selectedTh,
            'scope'            => $scope,
            'category'         => $category,
            'onlyDiff'         => $onlyDiff,
            'accounts'         => $accounts,
            'accountCards'     => $accountCards,
            'matrixRows'       => $matrixRows,
            'mineralLogs'      => $mineralLogs,
            'needsUpdateTotal' => $needsUpdateTotal,
        ]);
    }

    private function buildReasonConclusion(CocAccount $acc, ?CocAccount $baseline, int $index, ?int $mineralDiff, array $diffByCategory): string
    {
        if ($index === 0) {
            return 'Acuan tertinggi (#1) pada TH ini. Semua akun lain dibandingkan terhadap susunan bangunan akun ini.';
        }
        if (!$acc->has_json || !$baseline || !$baseline->has_json) {
            return 'Belum ada data JSON lengkap untuk membandingkan detail bangunan dengan #1.';
        }

        $hasDefDiff = !empty($diffByCategory['Pertahanan']);
        $hasHeroDiff = !empty($diffByCategory['Hero']);
        $hasResDiff = !empty($diffByCategory['Sumber Daya']);
        $hasArmyDiff = !empty($diffByCategory['Pasukan']);
        $hasWallDiff = !empty($diffByCategory['Tembok & Jebakan']);

        if (!$hasDefDiff && !$hasHeroDiff && !$hasResDiff && !$hasArmyDiff && !$hasWallDiff) {
            if ($mineralDiff !== null && $mineralDiff !== 0) {
                return 'Seluruh bangunan & hero 100% IDENTIK dengan #1, tetapi nilai mineral berbeda. Kemungkinan angka mineral salah satu akun belum diperbarui.';
            }
            return 'Susunan bangunan 100% identik dengan #1 dan nilai mineral sudah selaras.';
        }

        $causes = [];
        if ($hasDefDiff) {
            $causes[] = 'Pertahanan berbeda (' . count($diffByCategory['Pertahanan']) . ' item)';
        }
        if ($hasHeroDiff) {
            $causes[] = 'Hero berbeda (' . count($diffByCategory['Hero']) . ' hero)';
        }
        if ($hasArmyDiff) {
            $causes[] = 'Pasukan/Utilitas berbeda (' . count($diffByCategory['Pasukan']) . ' item)';
        }

        if (!empty($causes)) {
            $text = 'Penyebab utama selisih bobot: ' . implode(', ', $causes) . '.';
            if ($hasResDiff) {
                $text .= ' (Bangunan Sumber Daya juga berbeda, namun tidak menambah bobot war).';
            }
            return $text;
        }

        // Jika Pertahanan & Hero sama, tapi Sumber Daya / Wall saja yang beda:
        $minor = [];
        if ($hasResDiff) $minor[] = 'Sumber Daya';
        if ($hasWallDiff) $minor[] = 'Tembok/Jebakan';

        return 'Pertahanan & Hero SAMA dengan #1 (perbedaan hanya pada ' . implode(' & ', $minor) . '). Nilai mineral seharusnya sama atau hampir identik.';
    }

    private function buildItemMap(CocAccount $account): array
    {
        $grouped = [];

        foreach ($account->items as $item) {
            $dataId = (int) $item->data_id;
            $level = (int) $item->level;
            $count = max(1, (int) ($item->count ?? 1));

            if (!isset($grouped[$dataId])) {
                $grouped[$dataId] = [
                    'name'   => $item->name ?? $this->resolveName($dataId),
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

    private function resolveName(int $dataId): string
    {
        return self::ITEM_CATALOG[$dataId]['name'] ?? "Item #{$dataId}";
    }

    private function resolveCategory(int $dataId): string
    {
        if (isset(self::ITEM_CATALOG[$dataId]['cat'])) {
            return self::ITEM_CATALOG[$dataId]['cat'];
        }
        // Trap di CoC JSON umumnya menggunakan ID awalan 12000xxx
        if ($dataId >= 12000000 && $dataId < 13000000) {
            return 'Tembok & Jebakan';
        }
        return 'Pasukan';
    }
}