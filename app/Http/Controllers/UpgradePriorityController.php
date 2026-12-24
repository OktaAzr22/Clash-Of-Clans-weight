<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocAccountItem;
use App\Models\CocAccountPriority;
use App\Models\CocItemDefinition;
use App\Models\CocThMaxStandard;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class UpgradePriorityController extends Controller
{
    public function index(Request $request)
    {
        $selectedTh = $request->query('th');
        $selectedTh = ($selectedTh !== null && $selectedTh !== '' && $selectedTh !== 'all')
            ? (int) $selectedTh
            : null;

        $selectedAccountId = $request->query('account_id');
        $selectedAccountId = ($selectedAccountId !== null && $selectedAccountId !== '' && $selectedAccountId !== 'all')
            ? (int) $selectedAccountId
            : null;

        $selectedStatus = $request->query('status', 'all'); // all | pending | achieved

        $data = $this->buildPriorityReport($selectedTh, $selectedAccountId, $selectedStatus);

        return view('upgrade-priorities.index', $data);
    }

    /**
     * Menyimpan daftar centang prioritas & target level dari Modal Detail Akun.
     */
    public function syncAccount(Request $request, CocAccount $account)
    {
        $validated = $request->validate([
            'items'                => ['nullable', 'array'],
            'items.*.selected'     => ['nullable', 'boolean'],
            'items.*.target_level' => ['nullable', 'integer', 'min:1', 'max:150'],
        ]);

        $buildingCodes = CocItemDefinition::where('category', 'buildings')
            ->pluck('item_code')
            ->flip();

        $submitted = $validated['items'] ?? [];
        $keptCodes = [];

        foreach ($submitted as $itemCode => $row) {
            if (!$buildingCodes->has($itemCode)) {
                continue;
            }

            $isSelected = !empty($row['selected']);
            $targetLevel = isset($row['target_level']) ? (int) $row['target_level'] : 0;

            if ($isSelected && $targetLevel > 0) {
                CocAccountPriority::updateOrCreate(
                    [
                        'coc_account_id' => $account->id,
                        'item_code'      => $itemCode,
                    ],
                    [
                        'target_level' => $targetLevel,
                    ]
                );
                $keptCodes[] = $itemCode;
            }
        }

        // Hapus item milik akun ini yang tidak dicentang
        CocAccountPriority::where('coc_account_id', $account->id)
            ->when(!empty($keptCodes), fn ($q) => $q->whereNotIn('item_code', $keptCodes))
            ->delete();

        $count = count($keptCodes);

        return back()->with(
            'success',
            $count > 0
                ? "Berhasil menyimpan {$count} catatan prioritas untuk {$account->name}."
                : "Catatan prioritas untuk {$account->name} dikosongkan."
        );
    }

    public function update(Request $request, CocAccountPriority $priority)
    {
        $validated = $request->validate([
            'target_level' => ['required', 'integer', 'min:1', 'max:150'],
        ]);

        $priority->update([
            'target_level' => (int) $validated['target_level'],
        ]);

        return back()->with('success', 'Target level prioritas berhasil diperbarui.');
    }

    public function destroy(CocAccountPriority $priority)
    {
        $priority->delete();

        return back()->with('success', 'Catatan prioritas dihapus dari daftar.');
    }

    public function exportPdf(Request $request)
    {
        $selectedTh = $request->query('th');
        $selectedTh = ($selectedTh !== null && $selectedTh !== '' && $selectedTh !== 'all')
            ? (int) $selectedTh
            : null;

        $selectedAccountId = $request->query('account_id');
        $selectedAccountId = ($selectedAccountId !== null && $selectedAccountId !== '' && $selectedAccountId !== 'all')
            ? (int) $selectedAccountId
            : null;

        $selectedStatus = $request->query('status', 'all');

        $data = $this->buildPriorityReport($selectedTh, $selectedAccountId, $selectedStatus);
        $data['printedAt'] = now()->format('d/m/Y H:i');

        $pdf = Pdf::loadView('upgrade-priorities.pdf', $data)
            ->setPaper('a4', 'portrait');

        $filename = 'catatan-prioritas-upgrade-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->stream($filename);
    }

    private function buildPriorityReport(?int $selectedTh, ?int $selectedAccountId, string $selectedStatus): array
    {
        $allPriorities = CocAccountPriority::with(['account', 'definition'])->get();

        // Opsi dropdown filter berdasarkan akun yang memiliki catatan prioritas
        $accountsWithPriorities = $allPriorities
            ->pluck('account')
            ->filter()
            ->unique('id')
            ->sortBy([
                ['town_hall_level', 'asc'],
                ['name', 'asc'],
            ])
            ->values();

        $thLevels = $accountsWithPriorities
            ->pluck('town_hall_level')
            ->map(fn ($th) => (int) $th)
            ->unique()
            ->sort()
            ->values();

        $filteredPriorities = $allPriorities->filter(function (CocAccountPriority $p) use ($selectedTh, $selectedAccountId) {
            if (!$p->account) {
                return false;
            }
            if ($selectedTh !== null && (int) $p->account->town_hall_level !== $selectedTh) {
                return false;
            }
            if ($selectedAccountId !== null && (int) $p->coc_account_id !== $selectedAccountId) {
                return false;
            }
            return true;
        });

        $accountIds = $filteredPriorities->pluck('coc_account_id')->unique()->values();
        $thList = $filteredPriorities->pluck('account.town_hall_level')->unique()->values();

        $ownedItemsMap = CocAccountItem::whereIn('coc_account_id', $accountIds)
            ->where('category', 'buildings')
            ->get()
            ->groupBy('coc_account_id')
            ->map(fn (Collection $items) => $items->keyBy('item_code'));

        $standardsMap = CocThMaxStandard::whereIn('town_hall_level', $thList)
            ->get()
            ->groupBy('town_hall_level')
            ->map(fn (Collection $stds) => $stds->keyBy('item_code'));

        $rows = [];
        foreach ($filteredPriorities as $priority) {
            $acc = $priority->account;
            $th = (int) $acc->town_hall_level;
            $owned = $ownedItemsMap->get($acc->id)?->get($priority->item_code);
            $std = $standardsMap->get($th)?->get($priority->item_code);

            $itemName = $priority->definition?->item_name ?? $owned?->item_name ?? $priority->item_code;
            $targetLevel = (int) $priority->target_level;

            // Jumlah unit target mengikuti standar TH jika ada, jika tidak ikuti jumlah milik akun
            $ownedCount = $owned ? (int) $owned->total_count : 0;
            $targetCount = $std ? (int) $std->max_count : max(1, $ownedCount);

            $targetPoints = $targetCount * $targetLevel;
            $earnedPoints = $this->calculateEarnedPointsTowardTarget($owned, $targetLevel, $targetCount);

            $missingUnits = max(0, $targetCount - $ownedCount);
            $missingLevels = max(0, $targetPoints - $earnedPoints);
            $isAchieved = ($missingLevels === 0 && $missingUnits === 0);

            if ($selectedStatus === 'pending' && $isAchieved) {
                continue;
            }
            if ($selectedStatus === 'achieved' && !$isAchieved) {
                continue;
            }

            $rows[] = [
                'id'             => $priority->id,
                'account'        => $acc,
                'item_code'      => $priority->item_code,
                'item_name'      => $itemName,
                'current_text'   => $this->formatLevelsSummary($owned),
                'target_count'   => $targetCount,
                'target_level'   => $targetLevel,
                'th_max_level'   => $std?->max_level,
                'missing_units'  => $missingUnits,
                'missing_levels' => $missingLevels,
                'is_achieved'    => $isAchieved,
            ];
        }

        // Urutkan: TH kecil -> besar, Nama Bangunan (A-Z), lalu Nama Akun (natural sort)
        usort($rows, function ($a, $b) {
            $thCmp = $a['account']->town_hall_level <=> $b['account']->town_hall_level;
            if ($thCmp !== 0) {
                return $thCmp;
            }

            $itemCmp = strcasecmp($a['item_name'], $b['item_name']);
            if ($itemCmp !== 0) {
                return $itemCmp;
            }

            $nameA = $a['account']->name ?? $a['account']->tag;
            $nameB = $b['account']->name ?? $b['account']->tag;

            return strnatcasecmp($nameA, $nameB);
        });

        $rowsCollection = collect($rows);

        return [
            'rows'                   => $rows,
            'groupedByTh'            => $rowsCollection->groupBy(fn (array $row) => (int) $row['account']->town_hall_level),
            'thLevels'               => $thLevels,
            'accountsWithPriorities' => $accountsWithPriorities,
            'selectedTh'             => $selectedTh,
            'selectedAccountId'      => $selectedAccountId,
            'selectedStatus'         => $selectedStatus,
            'summary'                => [
                'total_items'    => $rowsCollection->count(),
                'pending_items'  => $rowsCollection->where('is_achieved', false)->count(),
                'achieved_items' => $rowsCollection->where('is_achieved', true)->count(),
                'missing_levels' => $rowsCollection->sum('missing_levels'),
            ],
        ];
    }

    private function calculateEarnedPointsTowardTarget(?CocAccountItem $owned, int $targetLevel, int $targetCount): int
    {
        if (!$owned) {
            return 0;
        }

        $details = is_string($owned->levels_detail)
            ? json_decode($owned->levels_detail, true)
            : $owned->levels_detail;

        if (is_array($details) && !empty($details)) {
            usort($details, fn ($a, $b) => ((int) ($b['lvl'] ?? 0)) <=> ((int) ($a['lvl'] ?? 0)));

            $points = 0;
            $countedUnits = 0;
            foreach ($details as $entry) {
                $cnt = (int) ($entry['count'] ?? 1);
                $usable = min($cnt, max(0, $targetCount - $countedUnits));
                $lvl = min((int) ($entry['lvl'] ?? 0), $targetLevel);

                $points += ($lvl * $usable);
                $countedUnits += $usable;
            }
            return $points;
        }

        $usableUnits = min((int) ($owned->total_count ?? 1), $targetCount);
        return min((int) ($owned->max_level ?? 0), $targetLevel) * $usableUnits;
    }

    private function formatLevelsSummary(?CocAccountItem $owned): string
    {
        if (!$owned) {
            return 'Belum dibangun';
        }

        $details = is_string($owned->levels_detail)
            ? json_decode($owned->levels_detail, true)
            : $owned->levels_detail;

        if (!is_array($details) || empty($details)) {
            return "{$owned->total_count}x Lvl {$owned->max_level}";
        }

        $grouped = [];
        foreach ($details as $entry) {
            $lvl = (int) ($entry['lvl'] ?? 0);
            $cnt = (int) ($entry['count'] ?? 1);
            $grouped[$lvl] = ($grouped[$lvl] ?? 0) + $cnt;
        }

        krsort($grouped);

        $parts = [];
        foreach ($grouped as $lvl => $cnt) {
            $parts[] = "{$cnt}x Lvl {$lvl}";
        }

        return implode(', ', $parts);
    }
    public function destroyAll(Request $request)
{
    $mode = $request->input('mode', 'all');

    if ($mode === 'filtered') {
        // Pakai 1 string CSV agar tidak terkena batas max_input_vars PHP saat data ratusan/ribuan baris
        $rawCsv = (string) $request->input('ids_csv', '');
        $ids = collect(explode(',', $rawCsv))
            ->map(fn ($id) => trim($id))
            ->filter(fn ($id) => ctype_digit($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (count($ids) === 0) {
            return back()->with('error', 'Tidak ada catatan prioritas yang cocok untuk dihapus.');
        }

        $deleted = CocAccountPriority::whereIn('id', $ids)->delete();

        return back()->with('success', "Berhasil menghapus {$deleted} catatan prioritas yang sedang tampil.");
    }

    $deleted = CocAccountPriority::query()->delete();

    if ($deleted === 0) {
        return back()->with('error', 'Tidak ada catatan prioritas untuk dihapus.');
    }

    return back()->with('success', "Berhasil menghapus semua ({$deleted}) catatan prioritas.");
}
}