<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocItemDefinition;
use Illuminate\Http\Request;

class MineralEstimationController extends Controller
{
    /**
     * Katalog item CoC beserta kategorinya
     */
    private const ITEM_CATALOG = [
        // Pertahanan (Penentu Bobot Utama)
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

        // Sumber Daya (Bobot War = 0)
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

    /**
     * Bobot pengaruh kategori terhadap War Weight / Mineral CoC
     */
    private const CATEGORY_WEIGHTS = [
        'Pertahanan'       => 1.00,
        'Hero'             => 0.35,
        'Pasukan'          => 0.25,
        'Tembok & Jebakan' => 0.05,
        'Sumber Daya'      => 0.00,
    ];

    public function index(Request $request)
    {
        // Jika dibuka langsung lewat browser (bukan AJAX), arahkan ke Perbandingan Mineral & buka modalnya
        if (!$request->ajax() && !$request->wantsJson()) {
            $params = ['open_estimation' => 1];
            if ($request->filled('th')) {
                $params['th'] = (int) $request->input('th');
            }
            return redirect()->route('mineral-comparison.index', $params);
        }

        $selectedTh = $request->filled('th') ? (int) $request->input('th') : null;
        $statusFilter = $request->input('status', 'all');
        $search = trim((string) $request->input('q', ''));

        $allAccounts = CocAccount::with(['items' => function ($q) {
            $q->whereIn('category', ['buildings', 'traps', 'heroes']);
        }])
            ->orderByDesc('town_hall_level')
            ->orderBy('name')
            ->get();

        $availableThs = $allAccounts->pluck('town_hall_level')
            ->filter(fn ($th) => $th !== null)
            ->unique()
            ->sortDesc()
            ->values();

        // Bangun profil vektor bangunan tiap akun
        $profiles = [];
        foreach ($allAccounts as $acc) {
            $profiles[$acc->id] = $this->buildAccountProfile($acc);
        }

        // Pisahkan akun referensi (sudah punya mineral) vs akun target (belum punya mineral)
        $referenceByTh = $allAccounts
            ->filter(fn (CocAccount $a) => $a->war_mineral_ge !== null && $a->town_hall_level !== null)
            ->groupBy('town_hall_level');

        $allMissingAccounts = $allAccounts
            ->filter(fn (CocAccount $a) => $a->war_mineral_ge === null)
            ->values();

        // Hitung estimasi untuk setiap akun yang belum ada mineralnya
        $allEstimations = $allMissingAccounts->map(function (CocAccount $target) use ($profiles, $referenceByTh) {
            $targetProfile = $profiles[$target->id];
            $th = $target->town_hall_level;
            $thReferences = $th !== null ? ($referenceByTh->get($th) ?? collect()) : collect();

            return $this->estimateForAccount($target, $targetProfile, $thReferences, $profiles);
        });

        // Statistik Global (sebelum filter TH)
        $stats = [
            'total_missing'    => $allEstimations->count(),
            'ready_estimated'  => $allEstimations->where('can_estimate', true)->count(),
            'identical_count'  => $allEstimations->where('is_identical_match', true)->count(),
            'total_references' => $allAccounts->whereNotNull('war_mineral_ge')->count(),
        ];

        // Terapkan filter TH & pencarian
        $filteredEstimations = $allEstimations->filter(function (array $item) use ($selectedTh, $statusFilter, $search) {
            /** @var CocAccount $acc */
            $acc = $item['account'];

            if ($selectedTh !== null && (int) $acc->town_hall_level !== $selectedTh) {
                return false;
            }

            if ($statusFilter === 'ready' && !$item['can_estimate']) {
                return false;
            }
            if ($statusFilter === 'high_match' && (!$item['can_estimate'] || $item['best_similarity'] < 95.0)) {
                return false;
            }
            if ($statusFilter === 'no_json' && $item['has_json']) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower($acc->name . ' ' . $acc->tag);
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        $counts = [
            'all'       => $filteredEstimations->count(),
            'ready'     => $filteredEstimations->where('can_estimate', true)->count(),
            'identical' => $filteredEstimations->where('is_identical_match', true)->count(),
            'no_json'   => $filteredEstimations->where('has_json', false)->count(),
        ];

        $rows = $filteredEstimations->map(function (array $est) {
            /** @var CocAccount $acc */
            $acc = $est['account'];

            $rangeText = null;
            if ($est['range_min_ge'] !== null && $est['range_max_ge'] !== null) {
                $rangeText = $est['range_min_ge'] === $est['range_max_ge']
                    ? 'Ref tepat: ' . number_format($est['range_min_ge'], 0, ',', '.')
                    : number_format($est['range_min_ge'], 0, ',', '.') . ' – ' . number_format($est['range_max_ge'], 0, ',', '.');
            }

            $refs = $est['references']->map(function (array $refItem) {
                /** @var CocAccount $refAcc */
                $refAcc = $refItem['account'];
                return [
                    'id'                  => $refAcc->id,
                    'name'                => $refAcc->name,
                    'mineral_ge_fmt'      => number_format($refAcc->war_mineral_ge, 0, ',', '.'),
                    'similarity'          => $refItem['similarity'],
                    'is_weight_identical' => (bool) $refItem['is_weight_identical'],
                    'diff_highlights'     => $refItem['diff_highlights'] ?? [],
                ];
            })->values()->all();

            return [
                'account' => [
                    'id'            => $acc->id,
                    'name'          => $acc->name,
                    'tag'           => $acc->tag,
                    'th'            => $acc->town_hall_level,
                    'is_war_roster' => (bool) $acc->is_war_roster,
                ],
                'has_json'           => (bool) $est['has_json'],
                'can_estimate'       => (bool) $est['can_estimate'],
                'is_identical_match' => (bool) $est['is_identical_match'],
                'confidence_label'   => $est['confidence_label'],
                'confidence_tone'    => $est['confidence_tone'],
                'direction_note'     => $est['direction_note'],
                'def_score'          => $est['def_score'],
                'hero_score'         => $est['hero_score'],
                'estimated_ge'       => $est['estimated_ge'],
                'estimated_ge_fmt'   => $est['estimated_ge'] !== null ? number_format($est['estimated_ge'], 0, ',', '.') : null,
                'estimated_de'       => $est['estimated_de'],
                'estimated_de_fmt'   => $est['estimated_de'] !== null ? number_format($est['estimated_de'], 0, ',', '.') : null,
                'range_text'         => $rangeText,
                'references'         => $refs,
            ];
        })->values()->all();

        return response()->json([
            'ok'            => true,
            'available_ths' => $availableThs->values()->all(),
            'selected_th'   => $selectedTh,
            'stats'         => $stats,
            'counts'        => $counts,
            'estimations'   => $rows,
        ]);
    }

    /**
     * Endpoint AJAX JSON: rincian perbandingan bangunan antara Akun Target vs Akun Referensi
     */
    public function compareWithReference(Request $request)
    {
        $validated = $request->validate([
            'target_id' => ['required', 'integer', 'exists:coc_accounts,id'],
            'ref_id'    => ['required', 'integer', 'exists:coc_accounts,id'],
        ]);

        $target = CocAccount::with(['items' => function ($q) {
            $q->whereIn('category', ['buildings', 'traps', 'heroes']);
        }])->findOrFail((int) $validated['target_id']);

        $ref = CocAccount::with(['items' => function ($q) {
            $q->whereIn('category', ['buildings', 'traps', 'heroes']);
        }])->findOrFail((int) $validated['ref_id']);

        $definitionsByCode = CocItemDefinition::with('subCategory')
            ->where('category', 'buildings')
            ->get()
            ->keyBy(fn (CocItemDefinition $def) => (int) $def->item_code);

        $profTarget = $this->buildAccountProfile($target);
        $profRef = $this->buildAccountProfile($ref);

        $allCodes = collect(array_merge(array_keys($profTarget['items']), array_keys($profRef['items'])))
            ->unique()
            ->values();

        $catOrder = [
            'Pertahanan'       => 1,
            'Hero'             => 2,
            'Pasukan'          => 3,
            'Tembok & Jebakan' => 4,
            'Sumber Daya'      => 5,
        ];

        $rows = [];
        foreach ($allCodes as $code) {
            $code = (int) $code;
            $tItem = $profTarget['items'][$code] ?? null;
            $rItem = $profRef['items'][$code] ?? null;
            $sample = $tItem ?? $rItem;
            $def = $definitionsByCode->get($code);

            $cat = $sample['category'];
            $tScore = $tItem['score'] ?? 0;
            $rScore = $rItem['score'] ?? 0;
            $tText = $tItem['summary'] ?? 'Tidak ada';
            $rText = $rItem['summary'] ?? 'Tidak ada';
            $isDiff = ($tItem['signature'] ?? 'none') !== ($rItem['signature'] ?? 'none');

            if (!$isDiff) {
                $status = 'same';
                $diffText = 'Identik';
            } elseif ($tScore > $rScore) {
                $status = 'target_higher';
                $diffText = 'Target +' . ($tScore - $rScore) . ' Lv';
            } elseif ($rScore > $tScore) {
                $status = 'ref_higher';
                $diffText = 'Ref +' . ($rScore - $tScore) . ' Lv';
            } else {
                $status = 'different';
                $diffText = 'Sebaran Beda';
            }

            $rows[] = [
                'name'       => $sample['name'],
                'category'   => $cat,
                'sub_group'  => $def?->subCategory?->name ?? $cat,
                'cat_order'  => $catOrder[$cat] ?? 99,
                'is_diff'    => $isDiff,
                'status'     => $status,
                'diff_text'  => $diffText,
                'target_txt' => $tText,
                'ref_txt'    => $rText,
            ];
        }

        usort($rows, function (array $a, array $b) {
            if ($a['is_diff'] !== $b['is_diff']) {
                return $b['is_diff'] <=> $a['is_diff'];
            }
            if ($a['cat_order'] !== $b['cat_order']) {
                return $a['cat_order'] <=> $b['cat_order'];
            }
            return strcmp($a['name'], $b['name']);
        });

        return response()->json([
            'ok'     => true,
            'target' => [
                'id'        => $target->id,
                'name'      => $target->name,
                'tag'       => $target->tag,
                'th'        => $target->town_hall_level,
                'def_score' => $profTarget['cat_scores']['Pertahanan'],
            ],
            'reference' => [
                'id'         => $ref->id,
                'name'       => $ref->name,
                'tag'        => $ref->tag,
                'th'         => $ref->town_hall_level,
                'def_score'  => $profRef['cat_scores']['Pertahanan'],
                'mineral_ge' => $ref->war_mineral_ge !== null ? number_format($ref->war_mineral_ge, 0, ',', '.') : '-',
                'mineral_de' => $ref->war_mineral_de !== null ? number_format($ref->war_mineral_de, 0, ',', '.') : null,
            ],
            'rows' => $rows,
        ]);
    }

    private function buildAccountProfile(CocAccount $account): array
    {
        $items = [];
        $catScores = [
            'Pertahanan'       => 0,
            'Hero'             => 0,
            'Pasukan'          => 0,
            'Tembok & Jebakan' => 0,
            'Sumber Daya'      => 0,
        ];

        foreach ($account->items as $item) {
            $code = (int) $item->item_code;
            $cat = $this->resolveCategory($code, (string) $item->category);
            $name = $item->item_name ?: $this->resolveName($code);

            $cleanLevels = [];
            $score = 0;
            $totalCount = 0;

            foreach ($item->levels_detail ?? [] as $lv) {
                $lvl = (int) ($lv['lvl'] ?? 0);
                $cnt = max(1, (int) ($lv['count'] ?? 1));
                $gearUp = !empty($lv['gear_up']);

                $cleanLevels[] = [
                    'lvl'     => $lvl,
                    'count'   => $cnt,
                    'gear_up' => $gearUp,
                ];

                $score += ($lvl * $cnt);
                $totalCount += $cnt;
            }

            if ($totalCount === 0 && (int) $item->total_count > 0) {
                $totalCount = (int) $item->total_count;
            }

            usort($cleanLevels, fn ($a, $b) => [$b['lvl'], $b['gear_up']] <=> [$a['lvl'], $a['gear_up']]);

            $parts = [];
            foreach ($cleanLevels as $lv) {
                $lbl = $lv['lvl'] > 0 ? "Lv {$lv['lvl']}" : 'Terpasang';
                if ($lv['gear_up']) $lbl .= ' (Gear Up)';
                if ($lv['count'] > 1) $lbl .= " (x{$lv['count']})";
                $parts[] = $lbl;
            }

            $catScores[$cat] = ($catScores[$cat] ?? 0) + $score;

            $items[$code] = [
                'code'        => $code,
                'name'        => $name,
                'category'    => $cat,
                'score'       => $score,
                'total_count' => $totalCount,
                'summary'     => !empty($parts) ? implode(', ', $parts) : ($totalCount > 0 ? "{$totalCount}x" : '-'),
                'signature'   => json_encode($cleanLevels) . "|{$totalCount}",
            ];
        }

        return [
            'has_json'   => $account->items->isNotEmpty(),
            'cat_scores' => $catScores,
            'items'      => $items,
        ];
    }

    private function estimateForAccount(CocAccount $target, array $targetProfile, $thReferences, array $allProfiles): array
    {
        $hasJson = $targetProfile['has_json'];

        // Referensi di TH yang sama yang sudah sinkron JSON dan sudah diisi mineral
        $validRefs = $thReferences->filter(fn (CocAccount $r) => ($allProfiles[$r->id]['has_json'] ?? false))->values();

        if (!$hasJson) {
            return [
                'account'            => $target,
                'has_json'           => false,
                'can_estimate'       => false,
                'is_identical_match' => false,
                'confidence_label'   => 'Belum Upload JSON',
                'confidence_tone'    => 'slate',
                'best_similarity'    => 0.0,
                'estimated_ge'       => null,
                'estimated_de'       => null,
                'range_min_ge'       => null,
                'range_max_ge'       => null,
                'direction_note'     => 'Upload file JSON desa akun ini terlebih dahulu agar sistem bisa mencocokkan level bangunannya.',
                'references'         => collect(),
                'def_score'          => 0,
                'hero_score'         => 0,
            ];
        }

        if ($validRefs->isEmpty()) {
            return [
                'account'            => $target,
                'has_json'           => true,
                'can_estimate'       => false,
                'is_identical_match' => false,
                'confidence_label'   => 'Belum Ada Referensi TH ' . ($target->town_hall_level ?? '-'),
                'confidence_tone'    => 'amber',
                'best_similarity'    => 0.0,
                'estimated_ge'       => null,
                'estimated_de'       => null,
                'range_min_ge'       => null,
                'range_max_ge'       => null,
                'direction_note'     => 'Belum ada akun lain di TH ' . ($target->town_hall_level ?? '-') . ' yang sudah diisi mineralnya sebagai pembanding.',
                'references'         => collect(),
                'def_score'          => $targetProfile['cat_scores']['Pertahanan'],
                'hero_score'         => $targetProfile['cat_scores']['Hero'],
            ];
        }

        // Hitung kemiripan terhadap setiap akun referensi pada TH yang sama
        $scoredRefs = $validRefs->map(function (CocAccount $ref) use ($targetProfile, $allProfiles) {
            $refProfile = $allProfiles[$ref->id];
            $sim = $this->calculateSimilarity($targetProfile, $refProfile);

            $defDiff = $targetProfile['cat_scores']['Pertahanan'] - $refProfile['cat_scores']['Pertahanan'];
            $heroDiff = $targetProfile['cat_scores']['Hero'] - $refProfile['cat_scores']['Hero'];

            return [
                'account'            => $ref,
                'similarity'         => $sim['similarity'],
                'is_weight_identical'=> $sim['is_weight_identical'],
                'diff_items_count'   => $sim['diff_items_count'],
                'diff_highlights'    => $sim['diff_highlights'],
                'def_score'          => $refProfile['cat_scores']['Pertahanan'],
                'hero_score'         => $refProfile['cat_scores']['Hero'],
                'def_diff'           => $defDiff,
                'hero_diff'          => $heroDiff,
            ];
        })->sort(function (array $a, array $b) {
            if ($a['is_weight_identical'] !== $b['is_weight_identical']) {
                return $b['is_weight_identical'] <=> $a['is_weight_identical'];
            }
            if (abs($a['similarity'] - $b['similarity']) > 0.001) {
                return $b['similarity'] <=> $a['similarity'];
            }
            return abs($a['def_diff']) <=> abs($b['def_diff']);
        })->values();

        // Cek apakah ada referensi yang bobot utamanya 100% identik
        $identicalRefs = $scoredRefs->filter(fn (array $r) => $r['is_weight_identical'])->values();

        if ($identicalRefs->isNotEmpty()) {
            $geValues = $identicalRefs->pluck('account.war_mineral_ge')->filter(fn ($v) => $v !== null);
            $deValues = $identicalRefs->pluck('account.war_mineral_de')->filter(fn ($v) => $v !== null);

            $estGe = (int) round($geValues->avg());
            $estDe = $deValues->isNotEmpty() ? (int) round($deValues->avg()) : null;
            $topRef = $identicalRefs->first();

            return [
                'account'            => $target,
                'has_json'           => true,
                'can_estimate'       => true,
                'is_identical_match' => true,
                'confidence_label'   => 'Akurat 100% (Bangunan Identik)',
                'confidence_tone'    => 'emerald',
                'best_similarity'    => 100.0,
                'estimated_ge'       => $estGe,
                'estimated_de'       => $estDe,
                'range_min_ge'       => (int) $geValues->min(),
                'range_max_ge'       => (int) $geValues->max(),
                'direction_note'     => "Pertahanan, Hero & Pasukan 100% identik dengan {$topRef['account']->name}" . ($identicalRefs->count() > 1 ? " (+{$identicalRefs->count()} akun identik lainnya)." : '.'),
                'references'         => $scoredRefs->take(3),
                'def_score'          => $targetProfile['cat_scores']['Pertahanan'],
                'hero_score'         => $targetProfile['cat_scores']['Hero'],
            ];
        }

        // Ambil Top-3 referensi terdekat untuk menghitung estimasi berbobot
        $topRefs = $scoredRefs->take(3);
        $bestRef = $topRefs->first();
        $bestSim = $bestRef['similarity'];

        $weightedSumGe = 0.0;
        $weightTotalGe = 0.0;
        $weightedSumDe = 0.0;
        $weightTotalDe = 0.0;

        foreach ($topRefs as $idx => $r) {
            // Bobot berdasarkan pangkat kemiripan + prioritas peringkat #1
            $w = pow(max(1.0, $r['similarity']) / 100.0, 4) * ($idx === 0 ? 1.5 : 1.0);
            $ge = $r['account']->war_mineral_ge;
            $de = $r['account']->war_mineral_de;

            if ($ge !== null) {
                $weightedSumGe += ($ge * $w);
                $weightTotalGe += $w;
            }
            if ($de !== null) {
                $weightedSumDe += ($de * $w);
                $weightTotalDe += $w;
            }
        }

        $estGe = $weightTotalGe > 0 ? (int) round($weightedSumGe / $weightTotalGe) : null;
        $estDe = $weightTotalDe > 0 ? (int) round($weightedSumDe / $weightTotalDe) : null;

        $geList = $topRefs->pluck('account.war_mineral_ge')->filter(fn ($v) => $v !== null);
        $minGe = $geList->isNotEmpty() ? (int) $geList->min() : null;
        $maxGe = $geList->isNotEmpty() ? (int) $geList->max() : null;

        // Penjelasan arah selisih dibanding referensi #1 terdekat
        $refName = $bestRef['account']->name;
        $defDelta = $bestRef['def_diff'];
        if ($defDelta > 0) {
            $dirText = "Pertahanan lebih unggul +{$defDelta} Lv dibanding {$refName} (kemiripan {$bestSim}%). Nominal asli berpotensi sedikit di atas referensi tersebut.";
        } elseif ($defDelta < 0) {
            $absDelta = abs($defDelta);
            $dirText = "Pertahanan lebih rendah -{$absDelta} Lv dibanding {$refName} (kemiripan {$bestSim}%). Nominal asli berpotensi sedikit di bawah referensi tersebut.";
        } else {
            $dirText = "Total level pertahanan setara dengan {$refName} (kemiripan {$bestSim}%), hanya berbeda pada Hero/Utilitas.";
        }

        if ($bestSim >= 96.5) {
            $confLabel = "Sangat Mendekati ({$bestSim}%)";
            $confTone = 'emerald';
        } elseif ($bestSim >= 90.0) {
            $confLabel = "Cukup Mendekati ({$bestSim}%)";
            $confTone = 'indigo';
        } else {
            $confLabel = "Perkiraan Kasar ({$bestSim}%)";
            $confTone = 'amber';
        }

        return [
            'account'            => $target,
            'has_json'           => true,
            'can_estimate'       => $estGe !== null,
            'is_identical_match' => false,
            'confidence_label'   => $confLabel,
            'confidence_tone'    => $confTone,
            'best_similarity'    => $bestSim,
            'estimated_ge'       => $estGe,
            'estimated_de'       => $estDe,
            'range_min_ge'       => $minGe,
            'range_max_ge'       => $maxGe,
            'direction_note'     => $dirText,
            'references'         => $topRefs,
            'def_score'          => $targetProfile['cat_scores']['Pertahanan'],
            'hero_score'         => $targetProfile['cat_scores']['Hero'],
        ];
    }

    private function calculateSimilarity(array $targetProfile, array $refProfile): array
    {
        $allCodes = array_unique(array_merge(
            array_keys($targetProfile['items']),
            array_keys($refProfile['items'])
        ));

        $weightedDiff = 0.0;
        $weightedMax = 0.0;
        $isWeightIdentical = true;
        $diffItemsCount = 0;
        $diffHighlights = [];

        foreach ($allCodes as $code) {
            $tItem = $targetProfile['items'][$code] ?? null;
            $rItem = $refProfile['items'][$code] ?? null;
            $sample = $tItem ?? $rItem;

            $cat = $sample['category'];
            $w = self::CATEGORY_WEIGHTS[$cat] ?? 0.1;

            $tScore = $tItem['score'] ?? 0;
            $rScore = $rItem['score'] ?? 0;
            $tSig = $tItem['signature'] ?? 'none';
            $rSig = $rItem['signature'] ?? 'none';

            if ($tSig !== $rSig) {
                $diffItemsCount++;
                if (in_array($cat, ['Pertahanan', 'Hero', 'Pasukan'], true)) {
                    $isWeightIdentical = false;
                }

                if ($w > 0 && count($diffHighlights) < 4) {
                    $delta = $tScore - $rScore;
                    $deltaStr = $delta > 0 ? "+{$delta} Lv" : ($delta < 0 ? "{$delta} Lv" : 'sebaran beda');
                    $diffHighlights[] = "{$sample['name']} ({$deltaStr})";
                }
            }

            if ($w > 0) {
                $weightedDiff += $w * abs($tScore - $rScore);
                $weightedMax += $w * max($tScore, $rScore);
            }
        }

        $similarity = $weightedMax > 0
            ? max(0.0, round((1.0 - ($weightedDiff / $weightedMax)) * 100, 1))
            : 100.0;

        return [
            'similarity'          => $similarity,
            'is_weight_identical' => $isWeightIdentical,
            'diff_items_count'    => $diffItemsCount,
            'diff_highlights'     => $diffHighlights,
        ];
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