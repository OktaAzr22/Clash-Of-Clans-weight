<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocAccountItem;
use App\Models\CocAccountPriority;
use App\Models\CocThMaxStandard;
use App\Models\CocThTierRequirement;
use App\Services\AccountTierEvaluatorService;
use App\Services\SupercellJsonSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountTierController extends Controller
{
    public function __construct(
        private readonly AccountTierEvaluatorService $evaluator
    ) {
    }

    public function index(Request $request): View
    {
        $defenseDefinitions = $this->evaluator->getDefenseDefinitions();
        $defenseDefsByCode = $defenseDefinitions->keyBy('item_code');

        $accounts = CocAccount::query()
            ->orderByDesc('town_hall_level')
            ->orderBy('name')
            ->get(['id', 'name', 'tag', 'town_hall_level', 'account_tier', 'is_pursuing_roster']);

        $allRequirements = CocThTierRequirement::query()
            ->orderBy('town_hall_level')
            ->orderBy('tier')
            ->get();

        $allBuildingItems = CocAccountItem::query()
            ->where('category', 'buildings')
            ->whereIn('coc_account_id', $accounts->pluck('id'))
            ->get(['coc_account_id', 'item_code', 'item_name', 'total_count', 'max_level', 'levels_detail'])
            ->groupBy('coc_account_id');

        // Inspeksi setiap akun sekaligus memastikan kolom account_tier sinkron
        $inspections = [];
        foreach ($accounts as $acc) {
            $itemsByCode = ($allBuildingItems->get($acc->id) ?? collect())->keyBy('item_code');
            $info = $this->evaluator->inspectAccount($acc, $allRequirements, $defenseDefsByCode, $itemsByCode);

            if ($acc->account_tier !== $info['tier']) {
                $pursuing = (bool) $acc->is_pursuing_roster;
                if ($info['tier'] === 'roster' && $pursuing) {
                    $pursuing = false;
                }
                DB::table('coc_accounts')
                    ->where('id', $acc->id)
                    ->update([
                        'account_tier' => $info['tier'],
                        'is_pursuing_roster' => $pursuing,
                        'tier_evaluated_at' => now(),
                    ]);
                $acc->account_tier = $info['tier'];
                $acc->is_pursuing_roster = $pursuing;
            }

            $inspections[$acc->id] = $info;
        }

        // Daftar TH yang tersedia dari akun maupun aturan
        $thLevels = $accounts
            ->pluck('town_hall_level')
            ->merge($allRequirements->pluck('town_hall_level'))
            ->filter(fn ($th) => $th !== null && (int) $th > 0)
            ->map(fn ($th) => (int) $th)
            ->unique()
            ->sortDesc()
            ->values();

        $selectedTh = $request->integer('th') ?: ($thLevels->first() ?? 15);
        $selectedTierTab = in_array($request->query('rule_tier'), ['roster', 'standar'], true)
            ? (string) $request->query('rule_tier')
            : 'roster';

        // Syarat untuk TH & Tier yang sedang diedit
        $currentRules = $allRequirements
            ->where('town_hall_level', $selectedTh)
            ->where('tier', $selectedTierTab)
            ->map(function ($req) use ($defenseDefsByCode) {
                $def = $defenseDefsByCode->get((int) $req->item_code);
                $req->item_name = $def ? $def->item_name : ('Item #' . $req->item_code);
                return $req;
            })
            ->sortBy('item_name')
            ->values();

        // Bangunan pertahanan yang belum masuk syarat pada TH & Tier ini
        $minThMap = SupercellJsonSyncService::MIN_TH_ITEM_CODES;
        $usedCodes = $currentRules->pluck('item_code')->map(fn ($c) => (int) $c)->all();
        $availableDefenses = $defenseDefinitions->filter(function ($def) use ($selectedTh, $usedCodes, $minThMap) {
            $code = (int) $def->item_code;
            if (in_array($code, $usedCodes, true)) {
                return false;
            }
            if (isset($minThMap[$code]) && $selectedTh < (int) $minThMap[$code]) {
                return false;
            }
            return true;
        })->values();

        // Rekap pecahan akun per TH
        $thBreakdown = $thLevels->map(function ($th) use ($accounts) {
            $inTh = $accounts->where('town_hall_level', $th);
            return [
                'th' => $th,
                'total' => $inTh->count(),
                'roster' => $inTh->where('account_tier', 'roster')->count(),
                'standar' => $inTh->where('account_tier', 'standar')->count(),
                'prematur' => $inTh->where('account_tier', 'prematur')->count(),
                'pursuing' => $inTh->where('is_pursuing_roster', true)->count(),
                'unset' => $inTh->whereNull('account_tier')->count(),
            ];
        });

        $summary = [
            'total' => $accounts->count(),
            'roster' => $accounts->where('account_tier', 'roster')->count(),
            'standar' => $accounts->where('account_tier', 'standar')->count(),
            'prematur' => $accounts->where('account_tier', 'prematur')->count(),
            'pursuing' => $accounts->where('is_pursuing_roster', true)->count(),
            'unset' => $accounts->whereNull('account_tier')->count(),
        ];

        return view('account-tiers.index', [
            'defenseDefinitionsCount' => $defenseDefinitions->count(),
            'accounts' => $accounts,
            'inspections' => $inspections,
            'thLevels' => $thLevels,
            'selectedTh' => $selectedTh,
            'selectedTierTab' => $selectedTierTab,
            'currentRules' => $currentRules,
            'availableDefenses' => $availableDefenses,
            'thBreakdown' => $thBreakdown,
            'summary' => $summary,
        ]);
    }

    public function storeRequirement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'town_hall_level' => ['required', 'integer', 'min:1', 'max:30'],
            'tier' => ['required', Rule::in(['roster', 'standar'])],
            'item_code' => ['required', 'integer'],
            'min_level' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'item_code.required' => 'Pilih bangunan pertahanan terlebih dahulu.',
            'min_level.required' => 'Minimal level wajib diisi.',
        ]);

        $th = (int) $validated['town_hall_level'];
        $tier = (string) $validated['tier'];
        $itemCode = (int) $validated['item_code'];
        $minLevel = (int) $validated['min_level'];

        $defenseCodes = $this->evaluator->getDefenseDefinitions()->pluck('item_code')->map(fn ($c) => (int) $c)->all();
        if (!in_array($itemCode, $defenseCodes, true)) {
            return redirect()
                ->route('account-tiers.index', ['th' => $th, 'rule_tier' => $tier])
                ->with('error', 'Hanya bangunan kategori Pertahanan desa asal yang dapat dimasukkan ke syarat.');
        }

        CocThTierRequirement::updateOrCreate(
            [
                'town_hall_level' => $th,
                'tier' => $tier,
                'item_code' => $itemCode,
            ],
            [
                'min_level' => $minLevel,
            ]
        );

        $affected = $this->evaluator->evaluateTownHall($th);
        $tierLabel = $tier === 'roster' ? 'Roster' : 'Standar';

        return redirect()
            ->route('account-tiers.index', ['th' => $th, 'rule_tier' => $tier])
            ->with('success', "Syarat {$tierLabel} TH {$th} disimpan dan {$affected} akun TH {$th} langsung dievaluasi ulang.");
    }

    public function updateRequirement(Request $request, CocThTierRequirement $requirement): RedirectResponse
    {
        $validated = $request->validate([
            'min_level' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $requirement->update([
            'min_level' => (int) $validated['min_level'],
        ]);

        $th = (int) $requirement->town_hall_level;
        $affected = $this->evaluator->evaluateTownHall($th);

        return redirect()
            ->route('account-tiers.index', ['th' => $th, 'rule_tier' => $requirement->tier])
            ->with('success', "Minimal level diperbarui menjadi Lv {$requirement->min_level} ({$affected} akun TH {$th} dievaluasi ulang).");
    }

    public function destroyRequirement(CocThTierRequirement $requirement): RedirectResponse
    {
        $th = (int) $requirement->town_hall_level;
        $tier = (string) $requirement->tier;

        $requirement->delete();
        $affected = $this->evaluator->evaluateTownHall($th);

        return redirect()
            ->route('account-tiers.index', ['th' => $th, 'rule_tier' => $tier])
            ->with('success', "Syarat bangunan dihapus ({$affected} akun TH {$th} dievaluasi ulang).");
    }

    public function copyFromMaxStandard(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'town_hall_level' => ['required', 'integer', 'min:1', 'max:30'],
            'tier' => ['required', Rule::in(['roster', 'standar'])],
        ]);

        $th = (int) $validated['town_hall_level'];
        $tier = (string) $validated['tier'];
        $defenseCodes = $this->evaluator->getDefenseDefinitions()->pluck('item_code')->map(fn ($c) => (int) $c)->all();

        $maxStandards = CocThMaxStandard::query()
            ->where('town_hall_level', $th)
            ->whereIn('item_code', $defenseCodes)
            ->get(['item_code', 'max_level']);

        if ($maxStandards->isEmpty()) {
            return redirect()
                ->route('account-tiers.index', ['th' => $th, 'rule_tier' => $tier])
                ->with('error', "Belum ada data Standar Max bangunan pertahanan untuk TH {$th} di /th-standards.");
        }

        $copied = 0;
        DB::transaction(function () use ($th, $tier, $maxStandards, &$copied) {
            foreach ($maxStandards as $std) {
                $lvl = max(1, (int) $std->max_level);
                CocThTierRequirement::updateOrCreate(
                    [
                        'town_hall_level' => $th,
                        'tier' => $tier,
                        'item_code' => (int) $std->item_code,
                    ],
                    [
                        'min_level' => $lvl,
                    ]
                );
                $copied++;
            }
        });

        $affected = $this->evaluator->evaluateTownHall($th);
        $tierLabel = $tier === 'roster' ? 'Roster' : 'Standar';

        return redirect()
            ->route('account-tiers.index', ['th' => $th, 'rule_tier' => $tier])
            ->with('success', "Berhasil menyalin {$copied} bangunan pertahanan dari Standar Max TH {$th} ke syarat {$tierLabel} ({$affected} akun dievaluasi ulang).");
    }

    public function togglePursuing(Request $request, CocAccount $account): RedirectResponse
    {
        $this->evaluator->evaluateAccount($account);
        $account->refresh();

        if ($account->account_tier === 'roster') {
            return back()->with('error', "Akun {$account->name} sudah memenuhi semua syarat Roster.");
        }

        $nextState = !$account->is_pursuing_roster;
        $account->update([
            'is_pursuing_roster' => $nextState,
        ]);

        $msg = $nextState
            ? "Akun {$account->name} ditandai SEDANG MENGEJAR ROSTER."
            : "Penanda mengejar Roster dilepas dari akun {$account->name}.";

        return back()->with('success', $msg);
    }

    public function pushPriorities(Request $request, CocAccount $account): RedirectResponse
    {
        $inspection = $this->evaluator->inspectAccount($account);
        $deficits = $inspection['roster_deficits'];

        if (count($deficits) === 0) {
            return back()->with('error', "Tidak ada kekurangan bangunan Roster pada akun {$account->name}.");
        }

        $synced = $this->syncDeficitsToPriorities($account->id, $deficits);

        return back()->with('success', "{$synced} bangunan pertahanan yang kurang pada akun {$account->name} berhasil dikirim ke Catatan Prioritas.");
    }

    public function pushAllPursuingPriorities(): RedirectResponse
    {
        $pursuingAccounts = CocAccount::query()
            ->where('is_pursuing_roster', true)
            ->get();

        if ($pursuingAccounts->isEmpty()) {
            return back()->with('error', 'Belum ada akun yang ditandai Sedang Mengejar Roster.');
        }

        $totalItems = 0;
        $totalAccounts = 0;

        foreach ($pursuingAccounts as $acc) {
            $inspection = $this->evaluator->inspectAccount($acc);
            $deficits = $inspection['roster_deficits'];
            if (count($deficits) > 0) {
                $totalItems += $this->syncDeficitsToPriorities($acc->id, $deficits);
                $totalAccounts++;
            }
        }

        return back()->with('success', "Berhasil mengirim {$totalItems} item kekurangan dari {$totalAccounts} akun yang sedang mengejar Roster ke Catatan Prioritas.");
    }

    public function recalculateAll(): RedirectResponse
    {
        $total = $this->evaluator->evaluateAll();

        return back()->with('success', "Selesai mengevaluasi ulang seluruh ({$total}) akun berdasarkan syarat pertahanan terbaru.");
    }

    private function syncDeficitsToPriorities(int $accountId, array $deficits): int
    {
        $count = 0;

        DB::transaction(function () use ($accountId, $deficits, &$count) {
            foreach ($deficits as $def) {
                $itemCode = (int) $def['item_code'];
                $rosterTarget = (int) $def['target_level'];

                $existing = CocAccountPriority::query()
                    ->where('coc_account_id', $accountId)
                    ->where('item_code', $itemCode)
                    ->first();

                // Jika sudah ada target prioritas yang lebih tinggi (misal full max TH), pertahankan yang lebih tinggi
                $finalTarget = $existing
                    ? max((int) $existing->target_level, $rosterTarget)
                    : $rosterTarget;

                CocAccountPriority::updateOrCreate(
                    [
                        'coc_account_id' => $accountId,
                        'item_code' => $itemCode,
                    ],
                    [
                        'target_level' => $finalTarget,
                    ]
                );
                $count++;
            }
        });

        return $count;
    }
}