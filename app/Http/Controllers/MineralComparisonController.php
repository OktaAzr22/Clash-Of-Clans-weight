<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocItemDefinition;
use App\Models\CocMineralLog;
use App\Models\CocSubCategory;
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
        1000011 => ['name' => 'Wizard Tower',        'cat' => 'Pertahanan'],
        1000012 => ['name' => 'Air Defense',         'cat' => 'Pertahanan'],
        1000013 => ['name' => 'Mortar',              'cat' => 'Pertahanan'],
        1000019 => ['name' => 'Hidden Tesla',        'cat' => 'Pertahanan'],
        1000021 => ['name' => 'X-Bow',               'cat' => 'Pertahanan'],
        1000027 => ['name' => 'Inferno Tower',       'cat' => 'Pertahanan'],
        1000028 => ['name' => 'Air Sweeper',         'cat' => 'Pertahanan'],
        1000031 => ['name' => 'Eagle Artillery',     'cat' => 'Pertahanan'],
        1000032 => ['name' => 'Bomb Tower',          'cat' => 'Pertahanan'],
        1000067 => ['name' => 'Scattershot',         'cat' => 'Pertahanan'],
        1000072 => ['name' => 'Spell Tower',         'cat' => 'Pertahanan'],
        1000077 => ['name' => 'Monolith',            'cat' => 'Pertahanan'],
        1000084 => ['name' => 'Multi-Archer Tower',  'cat' => 'Pertahanan'],
        1000085 => ['name' => 'Ricochet Cannon',     'cat' => 'Pertahanan'],
        1000089 => ['name' => 'Firespitter',         'cat' => 'Pertahanan'],
        1000097 => ['name' => 'Multi-Gear Tower',    'cat' => 'Pertahanan'],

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
        1000015 => ['name' => "Builder's Hut",       'cat' => 'Pasukan'],
        1000020 => ['name' => 'Spell Factory',       'cat' => 'Pasukan'],
        1000026 => ['name' => 'Dark Barracks',       'cat' => 'Pasukan'],
        1000029 => ['name' => 'Dark Spell Factory',  'cat' => 'Pasukan'],
        1000059 => ['name' => 'Workshop',            'cat' => 'Pasukan'],
        1000064 => ['name' => "B.O.B's Hut",         'cat' => 'Pasukan'],
        1000068 => ['name' => 'Pet House',           'cat' => 'Pasukan'],
        1000070 => ['name' => 'Blacksmith',          'cat' => 'Pasukan'],
        1000071 => ['name' => 'Hero Hall',           'cat' => 'Pasukan'],
        1000093 => ['name' => 'Helper Hut',          'cat' => 'Pasukan'],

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

        $selectedTh =$request->filled('th')
            ? (int) $request->input('th')
            : ($availableThs->first() ?? 0);

        $scope =$request->input('scope', 'all');       // all | roster | needs_update
        $category =$request->input('cat', 'all');      // all | Pertahanan | Hero | Sumber Daya | Pasukan | Tembok & Jebakan
        $onlyDiff =$request->boolean('only_diff', true);

        $rawAccounts = CocAccount::with(['items' => function ($q) {$q->whereIn('category', ['buildings', 'traps', 'heroes']);
        }])
            ->when($selectedTh > 0, fn ($q) => $q->where('town_hall_level',$selectedTh))
            ->when($scope === 'roster', fn ($q) =>$q->where('is_war_roster', true))
            ->when($scope === 'needs_update', fn ($q) =>$q->where('needs_mineral_update', true))
            ->get();

        // Hitung skor per kategori tiap akun dan urutkan dari mineral terbesar / bobot pertahanan tertinggi
        $accounts =$rawAccounts->map(function (CocAccount $acc) {$catScores = [
                'Pertahanan'       => 0,
                'Hero'             => 0,
                'Sumber Daya'      => 0,
                'Pasukan'          => 0,
                'Tembok & Jebakan' => 0,
            ];

            foreach ($acc->items as$item) {
                $code = (int)$item->item_code;
                $cat =$this->resolveCategory($code, (string)$item->category);

                $itemScore = 0;
                foreach ($item->levels_detail ?? [] as $lv) {$lvl = (int) ($lv['lvl'] ?? 0);$cnt = max(1, (int) ($lv['count'] ?? 1));$itemScore += ($lvl * $cnt);
                }

                $catScores[$cat] = ($catScores[$cat] ?? 0) +$itemScore;
            }

            $acc->cat_scores =$catScores;
            $acc->has_json =$acc->items->isNotEmpty();
            return $acc;
        })->sort(function (CocAccount $a, CocAccount$b) {
            $geA =$a->war_mineral_ge ?? -1;
            $geB =$b->war_mineral_ge ?? -1;
            if ($geA !==$geB) {
                return $geB <=>$geA;
            }
            if ($a->cat_scores['Pertahanan'] !==$b->cat_scores['Pertahanan']) {
                return $b->cat_scores['Pertahanan'] <=>$a->cat_scores['Pertahanan'];
            }
            return strcmp((string) $a->name, (string)$b->name);
        })->values();

        // Bangun peta item untuk semua akun pada TH ini
        $accountMaps = [];
        $allItemCodes = collect();$resolvedNames = [];

        foreach ($accounts as$acc) {
            $map =$this->buildItemMap($acc);$accountMaps[$acc->id] =$map;
            $allItemCodes = $allItemCodes->merge(array_keys($map));

            foreach ($map as $code =>$entry) {
                if (!isset($resolvedNames[$code]) && !empty($entry['name'])) {$resolvedNames[$code] =$entry['name'];
                }
            }
        }
        $allItemCodes =$allItemCodes->unique()->sort()->values();

        // Hitung diagnosis & kesimpulan penyebab perbedaan setiap akun dibanding Akun #1
        $baseline =$accounts->first();
        $accountCards =$accounts->map(function (CocAccount $acc, int$index) use ($baseline,$accountMaps, $allItemCodes,$resolvedNames) {
            $mineralDiff = ($baseline && $baseline->war_mineral_ge !== null &&$acc->war_mineral_ge !== null)
                ? ($acc->war_mineral_ge -$baseline->war_mineral_ge)
                : null;

            $diffByCategory = [
                'Pertahanan'       => [],
                'Hero'             => [],
                'Sumber Daya'      => [],
                'Pasukan'          => [],
                'Tembok & Jebakan' => [],
            ];

            if ($baseline && $baseline->id !==$acc->id && $baseline->has_json &&$acc->has_json) {
                foreach ($allItemCodes as$code) {
                    $bItem =$accountMaps[$baseline->id][$code] ?? null;
                    $aItem =$accountMaps[$acc->id][$code] ?? null;
                    $bText =$bItem['summary'] ?? 'Tidak ada';
                    $aText =$aItem['summary'] ?? 'Tidak ada';

                    if ($bText !== $aText) {$cat = $this->resolveCategory((int)$code);
                        $name =$resolvedNames[$code] ?? $this->resolveName((int) $code);$diffByCategory[$cat][] = "{$name} ({$aText} vs #1: {$bText})";
                    }
                }
            }

            $reasonSummary = $this->buildReasonConclusion($acc, $baseline,$index, $mineralDiff,$diffByCategory);

            return [
                'rank'             => $index + 1, 'account'          =>$acc,
                'mineral_diff'     => $mineralDiff,
                'diff_by_category' => $diffByCategory,
                'reason_summary'   => $reasonSummary,
            ];
        });

        // Bangun baris matriks lengkap untuk semua akun di TH ini
        $accountsWithJson = $accounts->filter(fn ($a) => $a->has_json)->values();$matrixRows = [];

        foreach ($allItemCodes as $code) {$cat = $this->resolveCategory((int)$code);
            if ($category !== 'all' && $cat !==$category) {
                continue;
            }

            $itemName =$resolvedNames[$code] ?? $this->resolveName((int) $code);$cells = [];
            $summaries = [];$scores = [];

            foreach ($accounts as$acc) {
                if (!$acc->has_json) {
                    $cells[$acc->id] = ['has_json' => false, 'text' => 'Belum JSON', 'score' => null];
                    continue;
                }

                $entry = $accountMaps[$acc->id][$code] ?? ['name' =>$itemName, 'summary' => 'Tidak ada', 'score' => 0];
                $cells[$acc->id] = ['has_json' => true, 'text' => $entry['summary'], 'score' =>$entry['score']];
                $summaries[] =$entry['summary'];
                $scores[] =$entry['score'];
            }

            $isDiff = $accountsWithJson->count() >= 2 && count(array_unique($summaries)) > 1;
            if ($onlyDiff && !$isDiff) {
                continue;
            }

            $matrixRows[] = [
                'data_id'   => $code,
                'name'      => $itemName,
                'category'  => $cat,
                'is_diff'   => $isDiff,
                'max_score' => !empty($scores) ? max($scores) : 0, 'min_score' => !empty($scores) ? min($scores) : 0, 'cells'     =>$cells,
            ];
        }

        // Ambil riwayat perubahan mineral untuk TH ini
        $mineralLogs = CocMineralLog::with('account')
            ->when($selectedTh > 0, fn ($q) => $q->where('town_hall_level',$selectedTh))
            ->latest()
            ->limit(25)
            ->get();

        $needsUpdateTotal = CocAccount::where('needs_mineral_update', true)->count();
        $missingMineralTotal = CocAccount::whereNull('war_mineral_ge')->count();

        // Daftar semua akun untuk dropdown perbandingan 2 akun (1 vs 1)
        $allAccountsForCompare = CocAccount::orderByDesc('town_hall_level')
            ->orderByDesc('war_mineral_ge')
            ->orderBy('name')
            ->get(['id', 'name', 'tag', 'town_hall_level', 'war_mineral_ge', 'war_mineral_de']);

        return view('mineral-comparison.index', [
            'availableThs'          => $availableThs,
            'selectedTh'            => $selectedTh,
            'scope'                 => $scope,
            'category'              => $category,
            'onlyDiff'              => $onlyDiff,
            'accounts'              => $accounts,
            'accountCards'          => $accountCards,
            'matrixRows'            => $matrixRows,
            'mineralLogs'           => $mineralLogs,
            'needsUpdateTotal'      => $needsUpdateTotal,
            'missingMineralTotal'   => $missingMineralTotal,
            'allAccountsForCompare' => $allAccountsForCompare,
        ]);
    }

    /**
     * Endpoint AJAX JSON: perbandingan khusus 2 akun pilihan (Mineral + Detail Bangunan)
     */
    public function compareTwo(Request $request)
    {
        $validated = $request->validate([
            'account_a' => ['required', 'integer', 'exists:coc_accounts,id'],
            'account_b' => ['required', 'integer', 'exists:coc_accounts,id'],
        ]);

        $accountA = CocAccount::with(['items' => function ($q) {
            $q->whereIn('category', ['buildings', 'traps', 'heroes']);
        }])->findOrFail((int) $validated['account_a']);

        $accountB = CocAccount::with(['items' => function ($q) {
            $q->whereIn('category', ['buildings', 'traps', 'heroes']);
        }])->findOrFail((int) $validated['account_b']);

        $definitionsByCode = CocItemDefinition::with('subCategory')
            ->where('category', 'buildings')
            ->get()
            ->keyBy(fn (CocItemDefinition $def) => (int) $def->item_code);

        $mapA = $this->buildDetailedCompareMap($accountA, $definitionsByCode);
        $mapB = $this->buildDetailedCompareMap($accountB, $definitionsByCode);

        $allCodes = collect(array_merge(array_keys($mapA), array_keys($mapB)))
            ->unique()
            ->values();

        $catOrder = [
            'Pertahanan'       => 1,
            'Hero'             => 2,
            'Sumber Daya'      => 3,
            'Pasukan'          => 4,
            'Tembok & Jebakan' => 5,
        ];

        $categoryStats = [];
        foreach (array_keys($catOrder) as $cName) {
            $categoryStats[$cName] = [
                'category'   => $cName,
                'score_a'    => 0,
                'score_b'    => 0,
                'diff_count' => 0,
            ];
        }

        $rows = [];
        $diffByCategory = [
            'Pertahanan'       => [],
            'Hero'             => [],
            'Sumber Daya'      => [],
            'Pasukan'          => [],
            'Tembok & Jebakan' => [],
        ];

        foreach ($allCodes as $code) {
            $code = (int) $code;
            $entryA = $mapA[$code] ?? null;
            $entryB = $mapB[$code] ?? null;
            $sample = $entryA ?? $entryB;

            $name = $sample['name'];
            $category = $sample['category'];
            $subGroupName = $sample['sub_group_name'];
            $subGroupSlug = $sample['sub_group_slug'];
            $sortOrder = $sample['sort_order'];

            $scoreA = $entryA['score'] ?? 0;
            $scoreB = $entryB['score'] ?? 0;
            $countA = $entryA['total_count'] ?? 0;
            $countB = $entryB['total_count'] ?? 0;
            $textA = $entryA['summary'] ?? 'Tidak ada';
            $textB = $entryB['summary'] ?? 'Tidak ada';
            $sigA = $entryA['signature'] ?? 'none';
            $sigB = $entryB['signature'] ?? 'none';

            $isDiff = ($sigA !== $sigB);

            if (isset($categoryStats[$category])) {
                $categoryStats[$category]['score_a'] += $scoreA;
                $categoryStats[$category]['score_b'] += $scoreB;
                if ($isDiff) {
                    $categoryStats[$category]['diff_count']++;
                }
            }

            if ($isDiff && isset($diffByCategory[$category])) {
                $diffByCategory[$category][] = $name;
            }

            if (!$isDiff) {
                $status = 'same';
                $diffLabel = 'Identik';
            } elseif ($entryA === null) {
                $status = 'b_higher';
                $diffLabel = 'Hanya di Akun B';
            } elseif ($entryB === null) {
                $status = 'a_higher';
                $diffLabel = 'Hanya di Akun A';
            } elseif ($scoreA > $scoreB) {
                $diffVal = $scoreA - $scoreB;
                $status = 'a_higher';
                $diffLabel = "Akun A +{$diffVal} Lv";
            } elseif ($scoreB > $scoreA) {
                $diffVal = $scoreB - $scoreA;
                $status = 'b_higher';
                $diffLabel = "Akun B +{$diffVal} Lv";
            } else {
                $status = 'different';
                $diffLabel = 'Sebaran Level Beda';
            }

            $rows[] = [
                'item_code'      => $code,
                'name'           => $name,
                'category'       => $category,
                'cat_order'      => $catOrder[$category] ?? 99,
                'sub_group_name' => $subGroupName,
                'sub_group_slug' => $subGroupSlug,
                'sort_order'     => $sortOrder,
                'is_diff'        => $isDiff,
                'status'         => $status,
                'diff_label'     => $diffLabel,
                'a'              => [
                    'exists' => $entryA !== null,
                    'count'  => $countA,
                    'text'   => $textA,
                    'score'  => $scoreA,
                ],
                'b'              => [
                    'exists' => $entryB !== null,
                    'count'  => $countB,
                    'text'   => $textB,
                    'score'  => $scoreB,
                ],
            ];
        }

        // Urutkan: yang berbeda tampil paling atas, lalu urut kategori & nama bangunan
        usort($rows, function (array $x, array $y) {
            if ($x['is_diff'] !== $y['is_diff']) {
                return $y['is_diff'] <=> $x['is_diff'];
            }
            if ($x['cat_order'] !== $y['cat_order']) {
                return $x['cat_order'] <=> $y['cat_order'];
            }
            if ($x['sort_order'] !== $y['sort_order']) {
                return $x['sort_order'] <=> $y['sort_order'];
            }
            return strcmp($x['name'], $y['name']);
        });

        $geA = $accountA->war_mineral_ge;
        $geB = $accountB->war_mineral_ge;
        $geDiff = ($geA !== null && $geB !== null) ? ($geA - $geB) : null;

        $deA = $accountA->war_mineral_de;
        $deB = $accountB->war_mineral_de;
        $deDiff = ($deA !== null && $deB !== null) ? ($deA - $deB) : null;

        $hasJsonA = $accountA->items->isNotEmpty();
        $hasJsonB = $accountB->items->isNotEmpty();

        $conclusion = $this->buildPairConclusion(
            $accountA,
            $accountB,
            $hasJsonA,
            $hasJsonB,
            $geDiff,
            $diffByCategory
        );

        return response()->json([
            'ok'        => true,
            'account_a' => [
                'id'            => $accountA->id,
                'name'          => $accountA->name,
                'tag'           => $accountA->tag,
                'th'            => $accountA->town_hall_level,
                'is_war_roster' => (bool) $accountA->is_war_roster,
                'has_json'      => $hasJsonA,
                'mineral_ge'    => $geA,
                'mineral_ge_fmt'=> $accountA->formatted_mineral_ge ?? ($geA !== null ? number_format($geA, 0, ',', '.') : '-'),
                'mineral_de'    => $deA,
                'mineral_de_fmt'=> $deA !== null ? number_format($deA, 0, ',', '.') : null,
                'show_url'      => route('accounts.show', ['account' => $accountA, 'view' => 'defense']),
            ],
            'account_b' => [
                'id'            => $accountB->id,
                'name'          => $accountB->name,
                'tag'           => $accountB->tag,
                'th'            => $accountB->town_hall_level,
                'is_war_roster' => (bool) $accountB->is_war_roster,
                'has_json'      => $hasJsonB,
                'mineral_ge'    => $geB,
                'mineral_ge_fmt'=> $accountB->formatted_mineral_ge ?? ($geB !== null ? number_format($geB, 0, ',', '.') : '-'),
                'mineral_de'    => $deB,
                'mineral_de_fmt'=> $deB !== null ? number_format($deB, 0, ',', '.') : null,
                'show_url'      => route('accounts.show', ['account' => $accountB, 'view' => 'defense']),
            ],
            'mineral_diff' => [
                'ge'     => $geDiff,
                'ge_fmt' => $geDiff === null
                    ? 'Belum lengkap'
                    : ($geDiff === 0
                        ? 'Sama (0)'
                        : ($geDiff > 0 ? '+' . number_format($geDiff, 0, ',', '.') : number_format($geDiff, 0, ',', '.'))),
                'de'     => $deDiff,
                'de_fmt' => $deDiff === null
                    ? null
                    : ($deDiff === 0
                        ? '0'
                        : ($deDiff > 0 ? '+' . number_format($deDiff, 0, ',', '.') : number_format($deDiff, 0, ',', '.'))),
            ],
            'category_stats' => array_values($categoryStats),
            'total_items'    => count($rows),
            'diff_items'     => count(array_filter($rows, fn ($r) => $r['is_diff'])),
            'conclusion'     => $conclusion,
            'rows'           => $rows,
        ]);
    }

    private function buildDetailedCompareMap(CocAccount $account, $definitionsByCode): array
    {
        $map = [];

        foreach ($account->items as $item) {
            $code = (int) $item->item_code;
            $def = $definitionsByCode->get($code);
            $subCat = $def?->subCategory;

            $name = $item->item_name ?: ($def?->item_name ?? $this->resolveName($code));
            $category = $this->resolveCategory($code, (string) $item->category);

            $cleanLevels = [];
            $score = 0;
            $totalUnits = 0;

            foreach ($item->levels_detail ?? [] as $lv) {
                $lvl = isset($lv['lvl']) ? (int) $lv['lvl'] : 0;
                $cnt = max(1, (int) ($lv['count'] ?? 1));
                $gearUp = !empty($lv['gear_up']);

                $cleanLevels[] = [
                    'lvl'     => $lvl,
                    'count'   => $cnt,
                    'gear_up' => $gearUp,
                ];

                $score += ($lvl * $cnt);
                $totalUnits += $cnt;
            }

            if ($totalUnits === 0 && (int) $item->total_count > 0) {
                $totalUnits = (int) $item->total_count;
            }

            usort($cleanLevels, function (array $a, array $b) {
                $lvlCmp = $b['lvl'] <=> $a['lvl'];
                if ($lvlCmp !== 0) {
                    return $lvlCmp;
                }
                return ($b['gear_up'] ? 1 : 0) <=> ($a['gear_up'] ? 1 : 0);
            });

            $parts = [];
            foreach ($cleanLevels as $lv) {
                $label = $lv['lvl'] > 0 ? "Lv {$lv['lvl']}" : 'Terpasang';
                if ($lv['gear_up']) {
                    $label .= ' (Gear Up)';
                }
                if ($lv['count'] > 1) {
                    $label .= " (x{$lv['count']})";
                }
                $parts[] = $label;
            }

            $summary = !empty($parts)
                ? implode(', ', $parts)
                : ($totalUnits > 0 ? "{$totalUnits} unit" : 'Tidak ada');

            $map[$code] = [
                'name'           => $name,
                'category'       => $category,
                'sub_group_name' => $subCat?->name ?? $category,
                'sub_group_slug' => $subCat?->slug ?? 'default',
                'sort_order'     => $subCat?->sort_order ?? 9999,
                'total_count'    => $totalUnits,
                'score'          => $score,
                'summary'        => $summary,
                'signature'      => json_encode($cleanLevels) . "|{$totalUnits}",
            ];
        }

        return $map;
    }

    private function buildPairConclusion(
        CocAccount $a,
        CocAccount $b,
        bool $hasJsonA,
        bool $hasJsonB,
        ?int $geDiff,
        array $diffByCategory
    ): string {
        if ($a->id === $b->id) {
            return 'Anda sedang memilih akun yang sama pada kedua sisi. Pilih dua akun berbeda untuk melihat perbandingan.';
        }
        if (!$hasJsonA || !$hasJsonB) {
            $missing = [];
            if (!$hasJsonA) $missing[] = $a->name;
            if (!$hasJsonB) $missing[] = $b->name;
            return 'Data JSON bangunan belum lengkap untuk: ' . implode(' & ', $missing) . '. Upload JSON agar rincian bangunan dapat dibandingkan.';
        }

        $defDiff = count($diffByCategory['Pertahanan']);
        $heroDiff = count($diffByCategory['Hero']);
        $armyDiff = count($diffByCategory['Pasukan']);
        $resDiff = count($diffByCategory['Sumber Daya']);
        $wallDiff = count($diffByCategory['Tembok & Jebakan']);

        if ($defDiff === 0 && $heroDiff === 0 && $armyDiff === 0 && $resDiff === 0 && $wallDiff === 0) {
            if ($geDiff !== null && $geDiff !== 0) {
                return "Semua bangunan & hero antara {$a->name} dan {$b->name} 100% IDENTIK, namun nominal mineral berselisih " . number_format(abs($geDiff), 0, ',', '.') . '. Kemungkinan angka mineral salah satu akun belum diperbarui.';
            }
            return "Susunan bangunan & hero {$a->name} vs {$b->name} 100% IDENTIK dan nominal mineral sudah sama.";
        }

        $weightDiffs = [];
        if ($defDiff > 0) $weightDiffs[] = "{$defDiff} item Pertahanan";
        if ($heroDiff > 0) $weightDiffs[] = "{$heroDiff} Hero";
        if ($armyDiff > 0) $weightDiffs[] = "{$armyDiff} bangunan Pasukan/Utilitas";

        if (!empty($weightDiffs)) {
            $msg = 'Perbedaan utama penentu bobot war terletak pada: ' . implode(', ', $weightDiffs) . '.';
            if ($resDiff > 0 || $wallDiff > 0) {
                $msg .= ' Terdapat juga perbedaan pada Sumber Daya/Tembok.';
            }
            return $msg;
        }

        return "Pertahanan, Hero, dan Bangunan Pasukan kedua akun SAMA. Perbedaan hanya pada Sumber Daya ({$resDiff} item) / Tembok & Jebakan ({$wallDiff} item), sehingga bobot war/mineral seharusnya sama atau sangat berdekatan.";
    }

    /**
     * Endpoint AJAX JSON: rincian bangunan per akun dikelompokkan berdasarkan CocSubCategory
     */
    public function accountDefenses($accountId)
    {
        $account = CocAccount::findOrFail($accountId);

        $subCategories = CocSubCategory::orderBy('sort_order')->get();

        $definitionsByCode = CocItemDefinition::with('subCategory')
            ->where('category', 'buildings')
            ->get()
            ->keyBy(fn (CocItemDefinition $def) => (int) $def->item_code);

        $accountItems = $account->items()
            ->where('category', 'buildings')
            ->orderBy('item_name')
            ->orderBy('item_code')
            ->get();

        $countsBySlug = [];
        foreach ($subCategories as $sub) {
            $countsBySlug[$sub->slug] = 0;
        }

        $allDefenseCount = 0;
        $items = [];

        foreach ($accountItems as $item) {
            $code = (int) $item->item_code;
            $def = $definitionsByCode->get($code);
            $subCat = $def?->subCategory;

            $slug = $subCat?->slug ?? 'uncategorized';
            $groupName = $subCat?->name ?? 'Belum Dikelompokkan';
            $isDefense = (bool) ($subCat?->is_defense ?? false);
            $sortOrder = $subCat?->sort_order ?? 9999;

            if (isset($countsBySlug[$slug])) {
                $countsBySlug[$slug]++;
            }
            if ($isDefense) {
                $allDefenseCount++;
            }

            $cleanLevels = [];
            foreach ($item->levels_detail ?? [] as $lv) {
                $cleanLevels[] = [
                    'lvl'     => isset($lv['lvl']) ? (int) $lv['lvl'] : null,
                    'count'   => isset($lv['count']) ? (int) $lv['count'] : 1,
                    'gear_up' => !empty($lv['gear_up']),
                ];
            }

            usort($cleanLevels, function (array $a, array $b) {
                $lvlCmp = ($b['lvl'] ?? -1) <=> ($a['lvl'] ?? -1);
                if ($lvlCmp !== 0) {
                    return $lvlCmp;
                }
                return ($b['gear_up'] ? 1 : 0) <=> ($a['gear_up'] ? 1 : 0);
            });

            $levelParts = [];
            foreach ($cleanLevels as $lv) {
                $label = $lv['lvl'] !== null ? "Lv {$lv['lvl']}" : 'Terpasang';
                if ($lv['gear_up']) {
                    $label .= ' (Gear Up)';
                }
                if ($lv['count'] > 1) {
                    $label .= " (x{$lv['count']})";
                }
                $levelParts[] = $label;
            }

            $levelsText = !empty($levelParts)
                ? implode(', ', $levelParts)
                : ((int) $item->total_count > 0 ? "{$item->total_count} unit" : '-');

            $items[] = [
                'item_code'         => $code,
                'name'              => $item->item_name ?: ($def?->item_name ?? "Item #{$code}"),
                'sub_category_slug' => $slug,
                'group'             => $groupName,
                'is_defense'        => $isDefense,
                'sort_order'        => $sortOrder,
                'count'             => (int) $item->total_count,
                'levels_text'       => $levelsText,
                'levels_detail'     => $cleanLevels,
            ];
        }

        usort($items, function (array $a, array $b) {
            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }
            return strcmp($a['name'], $b['name']);
        });

        $groupsMeta = [
            [
                'slug'  => 'all_defense',
                'label' => 'Semua Pertahanan Desa Asal',
                'count' => $allDefenseCount,
            ],
        ];

        foreach ($subCategories as $sub) {
            $groupsMeta[] = [
                'slug'  => $sub->slug,
                'label' => "Kelompok: {$sub->name}",
                'count' => $countsBySlug[$sub->slug] ?? 0,
            ];
        }

        $groupsMeta[] = [
            'slug'  => 'all_buildings',
            'label' => 'Semua Bangunan (Termasuk Non-Pertahanan)',
            'count' => count($items),
        ];

        return response()->json([
            'ok'      => true,
            'account' => [
                'id'         => $account->id,
                'name'       => $account->name,
                'tag'        => $account->tag,
                'th'         => $account->town_hall_level,
                'synced'     => $account->last_synced_at !== null,
                'mineral_ge' => $account->formatted_mineral_ge ?? ($account->war_mineral_ge !== null ? number_format($account->war_mineral_ge, 0, ',', '.') : '-'),
                'mineral_de' => $account->war_mineral_de !== null ? number_format($account->war_mineral_de, 0, ',', '.') : null,
                'show_url'   => route('accounts.show', ['account' => $account, 'view' => 'defense']),
            ],
            'groups' => $groupsMeta,
            'items'  => $items,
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

        $minor = [];
        if ($hasResDiff) $minor[] = 'Sumber Daya';
        if ($hasWallDiff) $minor[] = 'Tembok/Jebakan';

        return 'Pertahanan & Hero SAMA dengan #1 (perbedaan hanya pada ' . implode(' & ', $minor) . '). Nilai mineral seharusnya sama atau hampir identik.';
    }

    private function buildItemMap(CocAccount $account): array
    {
        $result = [];

        foreach ($account->items as $item) {
            $code = (int) $item->item_code;
            $name = $item->item_name ?: $this->resolveName($code);
            $levels = [];
            $score = 0;

            foreach ($item->levels_detail ?? [] as $lv) {
                $lvl = (int) ($lv['lvl'] ?? 0);
                $cnt = max(1, (int) ($lv['count'] ?? 1));
                $levels[$lvl] = ($levels[$lvl] ?? 0) + $cnt;
                $score += ($lvl * $cnt);
            }

            krsort($levels);
            $parts = [];
            foreach ($levels as $lvl => $cnt) {
                $parts[] = "{$cnt}x Lv.{$lvl}";
            }

            if (empty($parts) && (int) $item->total_count > 0) {
                $parts[] = "{$item->total_count}x";
            }

            $result[$code] = [
                'name'    => $name,
                'summary' => !empty($parts) ? implode(', ', $parts) : 'Tidak ada',
                'score'   => $score,
            ];
        }

        return $result;
    }

    private function resolveName(int $itemCode): string
    {
        return self::ITEM_CATALOG[$itemCode]['name'] ?? "Item #{$itemCode}";
    }

    private function resolveCategory(int $itemCode, string $dbCategory = ''): string
    {
        if (isset(self::ITEM_CATALOG[$itemCode]['cat'])) {
            return self::ITEM_CATALOG[$itemCode]['cat'];
        }
        if ($dbCategory === 'heroes' || ($itemCode >= 28000000 && $itemCode < 29000000)) {
            return 'Hero';
        }
        if ($dbCategory === 'traps' || ($itemCode >= 12000000 && $itemCode < 13000000)) {
            return 'Tembok & Jebakan';
        }
        return 'Pasukan';
    }
}