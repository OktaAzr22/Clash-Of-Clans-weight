<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocClan;
use App\Models\CocWarRotation;
use App\Services\ClashOfClansApiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use RuntimeException;

class CocWarRotationController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        $allClans = CocClan::orderByRaw("FIELD(clan_role, 'main', 'fodder', 'general')")
            ->orderByRaw('LENGTH(short_label), short_label')
            ->orderBy('name')
            ->get();

        $mainClans = $allClans->where('clan_role', 'main')->values();
        $fodderClans = $allClans->where('clan_role', 'fodder')->values();

        // Siklus aktif = cycle_number paling besar
        $activeCycleNumber = (int) (CocWarRotation::max('cycle_number') ?? 0);

        $activeCycleRows = $activeCycleNumber > 0
            ? CocWarRotation::with(['plannedFodderClan', 'fodderClan'])
                ->where('cycle_number', $activeCycleNumber)
                ->whereNotNull('round_number')
                ->orderBy('round_number')
                ->get()
            : collect();

        $rotationsByMain = $activeCycleRows->groupBy('main_clan_id');

        // Hitung progres selesai vs belum selesai pada siklus aktif
        $activeCycleTotal = $activeCycleRows->count();
        $activeCycleDone = $activeCycleRows->where('is_verified', true)->count();
        $activeCycleUnfinished = max(0, $activeCycleTotal - $activeCycleDone);

        $defaultTeamSizes = $mainClans->mapWithKeys(function (CocClan $main) use ($rotationsByMain) {
            $firstSlot = $rotationsByMain->get($main->id)?->first();
            return [$main->id => $firstSlot?->team_size ?? 5];
        })->all();

        // Semua siklus sebelumnya (< activeCycleNumber) masuk ke Arsip
        $archivedCycles = $activeCycleNumber > 1
            ? CocWarRotation::with(['mainClan', 'plannedFodderClan', 'fodderClan'])
                ->where('cycle_number', '<', $activeCycleNumber)
                ->whereNotNull('round_number')
                ->orderByDesc('cycle_number')
                ->orderBy('round_number')
                ->get()
                ->groupBy('cycle_number')
            : collect();

        return view('clans.rotation', [
            'today' => $today,
            'allClans' => $allClans,
            'mainClans' => $mainClans,
            'fodderClans' => $fodderClans,
            'activeCycleNumber' => $activeCycleNumber,
            'activeCycleTotal' => $activeCycleTotal,
            'activeCycleDone' => $activeCycleDone,
            'activeCycleUnfinished' => $activeCycleUnfinished,
            'rotationsByMain' => $rotationsByMain,
            'defaultTeamSizes' => $defaultTeamSizes,
            'archivedCycles' => $archivedCycles,
        ]);
    }

    public function updateRoles(Request $request)
    {
        $roles = $request->input('roles', []);
        $labels = $request->input('labels', []);

        foreach ($roles as $clanId => $role) {
            if (!in_array($role, ['main', 'fodder', 'general'], true)) {
                continue;
            }

            $label = trim((string) ($labels[$clanId] ?? ''));

            CocClan::where('id', (int) $clanId)->update([
                'clan_role' => $role,
                'short_label' => $label !== '' ? mb_substr($label, 0, 50) : null,
            ]);
        }

        return back()->with('success', 'Peran Clan Utama & Clan Tumbal berhasil diperbarui.');
    }

    /**
     * Generate siklus 10 putaran dengan jarak 1 clan tumbal antar Clan Utama
     * (Utama #1 -> Tumbal 1, Utama #2 -> Tumbal 3, Utama #3 -> Tumbal 5)
     * serta penanganan siklus aktif yang belum selesai (Arsipkan vs Hapus).
     */
    public function generateRounds(Request $request)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'interval_days' => ['required', 'integer', 'in:1,2'],
            'team_sizes' => ['required', 'array'],
            'team_sizes.*' => ['required', 'integer', 'in:5,10,15,20'],
            'unfinished_action' => ['nullable', 'string', 'in:archive,delete'],
        ]);

        $mainClans = CocClan::where('clan_role', 'main')
            ->orderByRaw('LENGTH(short_label), short_label')
            ->orderBy('id')
            ->get()
            ->values();

        $fodderClans = CocClan::where('clan_role', 'fodder')
            ->orderByRaw('LENGTH(short_label), short_label')
            ->orderBy('id')
            ->get()
            ->values();

        if ($mainClans->isEmpty() || $fodderClans->isEmpty()) {
            return back()->with('error', 'Atur terlebih dahulu Clan Utama dan Clan Tumbal sebelum generate.');
        }

        if ($fodderClans->count() < $mainClans->count()) {
            return back()->with('error', 'Jumlah Clan Tumbal minimal harus sama dengan jumlah Clan Utama agar rotasi tidak bentrok.');
        }

        $previousCycle = (int) (CocWarRotation::max('cycle_number') ?? 0);
        $unfinishedCount = $previousCycle > 0
            ? CocWarRotation::where('cycle_number', $previousCycle)
                ->whereNotNull('round_number')
                ->where('is_verified', false)
                ->count()
            : 0;

        // Jika siklus sebelumnya belum selesai, pastikan user sudah memilih Arsipkan atau Hapus
        if ($previousCycle > 0 && $unfinishedCount > 0 && empty($validated['unfinished_action'])) {
            return back()->with('error', "Siklus #{$previousCycle} masih memiliki {$unfinishedCount} putaran yang belum selesai. Pilih opsi Arsipkan atau Hapus siklus lama terlebih dahulu.");
        }

        if ($previousCycle > 0 && $unfinishedCount > 0 && ($validated['unfinished_action'] ?? '') === 'delete') {
            CocWarRotation::where('cycle_number', $previousCycle)->delete();
            $targetCycle = $previousCycle;
            $statusNote = "Siklus #{$previousCycle} yang belum selesai telah dihapus dan diganti jadwal baru.";
        } else {
            $targetCycle = $previousCycle + 1;
            $statusNote = $previousCycle > 0
                ? "Siklus #{$previousCycle} dianggap selesai dan dipindahkan ke Arsip."
                : "Jadwal dikunci untuk {$mainClans->count()} Clan Utama.";
        }

        $totalRounds = max(10, $fodderClans->count());
        $fodderCount = $fodderClans->count();
        $startDate = Carbon::parse($validated['start_date']);
        $intervalDays = (int) $validated['interval_days'];

        // Jarak 1 clan tumbal antar Clan Utama (step = 2: Tumbal 1, Tumbal 3, Tumbal 5)
        $mainStep = $fodderCount >= ($mainClans->count() * 2 - 1) ? 2 : 1;

        for ($round = 1; $round <= $totalRounds; $round++) {
            $warDate = $startDate->copy()->addDays(($round - 1) * $intervalDays)->toDateString();

            foreach ($mainClans as $mIdx => $mainClan) {
                $fodderIndex = (($round - 1) + ($mIdx * $mainStep)) % $fodderCount;
                $plannedFodder = $fodderClans[$fodderIndex];
                $teamSize = (int) ($validated['team_sizes'][$mainClan->id] ?? 5);

                CocWarRotation::create([
                    'cycle_number' => $targetCycle,
                    'round_number' => $round,
                    'main_clan_id' => $mainClan->id,
                    'planned_fodder_clan_id' => $plannedFodder->id,
                    'fodder_clan_id' => null,
                    'war_date' => $warDate,
                    'status' => 'planned',
                    'match_status' => 'pending',
                    'is_verified' => false,
                    'team_size' => $teamSize,
                    'source' => 'generated',
                ]);
            }
        }

        return back()->with('success', "Siklus #{$targetCycle} ({$totalRounds} putaran) berhasil dibuat! {$statusNote}");
    }

    public function toggleVerify(CocWarRotation $rotation)
    {
        if ($rotation->is_verified) {
            $rotation->update([
                'is_verified' => false,
                'fodder_clan_id' => null,
                'opponent_tag' => null,
                'opponent_name' => null,
                'match_status' => 'pending',
                'status' => 'planned',
                'preparation_start_time' => null,
                'start_time' => null,
                'end_time' => null,
                'main_stars' => null,
                'opponent_stars' => null,
                'main_destruction' => null,
                'opponent_destruction' => null,
                'result' => null,
            ]);

            return back()->with('success', "Status Putaran #{$rotation->round_number} direset ke Menunggu.");
        }

        $fodder = $rotation->plannedFodderClan;
        $rotation->update([
            'is_verified' => true,
            'fodder_clan_id' => $fodder?->id,
            'opponent_tag' => $fodder?->tag,
            'opponent_name' => $fodder?->name,
            'match_status' => 'matched',
            'status' => 'warEnded',
            'source' => 'manual',
        ]);

        return back()->with('success', "Putaran #{$rotation->round_number} dicentang cocok (✓).");
    }

    public function syncActiveWars(ClashOfClansApiService $cocApi)
    {
        $activeCycleNumber = (int) (CocWarRotation::max('cycle_number') ?? 0);

        if ($activeCycleNumber === 0) {
            return back()->with('error', 'Generate jadwal siklus terlebih dahulu sebelum melakukan Sync API.');
        }

        $mainClansByTag = CocClan::where('clan_role', 'main')->get()->keyBy('tag');
        $fodderClans = CocClan::where('clan_role', 'fodder')
            ->orderByRaw('LENGTH(short_label), short_label')
            ->get();

        if ($mainClansByTag->isEmpty() || $fodderClans->isEmpty()) {
            return back()->with('error', 'Pastikan 3 Clan Utama dan 10 Clan Tumbal sudah diatur.');
        }

        $minScheduleDateStr = CocWarRotation::where('cycle_number', $activeCycleNumber)
            ->whereNotNull('round_number')
            ->min('war_date');

        $scheduleCutoff = $minScheduleDateStr
            ? Carbon::parse($minScheduleDateStr)->startOfDay()
            : Carbon::today()->startOfDay();

        $events = [];
        $errors = [];

        foreach ($fodderClans as $fodderClan) {
            try {
                $war = $cocApi->getCurrentWarByTag($fodderClan->tag);
                $state = (string) ($war['state'] ?? 'notInWar');

                if ($state !== 'notInWar') {
                    $oppRawTag = (string) ($war['opponent']['tag'] ?? '');
                    $oppTag = $oppRawTag !== '' ? CocAccount::normalizeTag($oppRawTag) : null;
                    $matchedMain = $oppTag ? $mainClansByTag->get($oppTag) : null;

                    if ($matchedMain) {
                        $prepTime = $this->parseCocTimestamp($war['preparationStartTime'] ?? null);
                        $startTime = $this->parseCocTimestamp($war['startTime'] ?? null);
                        $endTime = $this->parseCocTimestamp($war['endTime'] ?? null);

                        $isBeforeSchedule = ($state === 'warEnded' && $endTime && $endTime->lt($scheduleCutoff));

                        if (!$isBeforeSchedule) {
                            $mainStars = (int) ($war['opponent']['stars'] ?? 0);
                            $fodderStars = (int) ($war['clan']['stars'] ?? 0);
                            $mainDest = (float) ($war['opponent']['destructionPercentage'] ?? 0);
                            $fodderDest = (float) ($war['clan']['destructionPercentage'] ?? 0);

                            $events[] = [
                                'main_clan' => $matchedMain,
                                'fodder_clan' => $fodderClan,
                                'state' => $state,
                                'team_size' => (int) ($war['teamSize'] ?? 5),
                                'prep_time' => $prepTime,
                                'start_time' => $startTime,
                                'end_time' => $endTime,
                                'sort_ts' => ($endTime ?? $startTime ?? $prepTime ?? now())->timestamp,
                                'main_stars' => $mainStars,
                                'opponent_stars' => $fodderStars,
                                'main_destruction' => $mainDest,
                                'opponent_destruction' => $fodderDest,
                                'result' => $this->determineResult($state, $mainStars, $fodderStars, $mainDest, $fodderDest),
                                'source' => 'api_currentwar',
                            ];
                        }
                    }
                }
            } catch (RuntimeException $e) {
                $errors[] = "{$fodderClan->display_label}: {$e->getMessage()}";
            }

            $warLogs = $cocApi->getWarLogByTag($fodderClan->tag, 5);
            foreach ($warLogs as $log) {
                $logOppTag = !empty($log['opponent']['tag'])
                    ? CocAccount::normalizeTag((string) $log['opponent']['tag'])
                    : null;
                $matchedMain = $logOppTag ? $mainClansByTag->get($logOppTag) : null;

                if (!$matchedMain) {
                    continue;
                }

                $endTime = $this->parseCocTimestamp($log['endTime'] ?? null);
                if (!$endTime || $endTime->lt($scheduleCutoff)) {
                    continue;
                }

                $alreadyInEvents = collect($events)->contains(function ($ev) use ($matchedMain, $fodderClan, $endTime) {
                    return $ev['main_clan']->id === $matchedMain->id
                        && $ev['fodder_clan']->id === $fodderClan->id
                        && $ev['end_time']
                        && abs($ev['end_time']->diffInMinutes($endTime, false)) <= 15;
                });

                if ($alreadyInEvents) {
                    continue;
                }

                $fodderResult = (string) ($log['result'] ?? '');
                $mainResult = match ($fodderResult) {
                    'lose' => 'win',
                    'win' => 'lose',
                    'tie' => 'tie',
                    default => 'pending',
                };

                $events[] = [
                    'main_clan' => $matchedMain,
                    'fodder_clan' => $fodderClan,
                    'state' => 'warEnded',
                    'team_size' => (int) ($log['teamSize'] ?? 5),
                    'prep_time' => null,
                    'start_time' => $endTime->copy()->subHours(24),
                    'end_time' => $endTime,
                    'sort_ts' => $endTime->timestamp,
                    'main_stars' => (int) ($log['opponent']['stars'] ?? 0),
                    'opponent_stars' => (int) ($log['clan']['stars'] ?? 0),
                    'main_destruction' => (float) ($log['opponent']['destructionPercentage'] ?? 0),
                    'opponent_destruction' => (float) ($log['clan']['destructionPercentage'] ?? 0),
                    'result' => $mainResult,
                    'source' => 'api_warlog',
                ];
            }
        }

        usort($events, fn($a, $b) => $a['sort_ts'] <=> $b['sort_ts']);

        $matchedCount = 0;
        $mismatchedCount = 0;

        foreach ($events as $ev) {
            $mainClan = $ev['main_clan'];
            $fodderClan = $ev['fodder_clan'];

            $targetSlot = null;
            if ($ev['prep_time']) {
                $targetSlot = CocWarRotation::where('cycle_number', $activeCycleNumber)
                    ->where('main_clan_id', $mainClan->id)
                    ->where('preparation_start_time', $ev['prep_time'])
                    ->first();
            }

            if (!$targetSlot && $ev['end_time']) {
                $targetSlot = CocWarRotation::where('cycle_number', $activeCycleNumber)
                    ->where('main_clan_id', $mainClan->id)
                    ->where('fodder_clan_id', $fodderClan->id)
                    ->whereBetween('end_time', [
                        $ev['end_time']->copy()->subMinutes(15),
                        $ev['end_time']->copy()->addMinutes(15),
                    ])
                    ->first();
            }

            if (!$targetSlot) {
                $targetSlot = CocWarRotation::where('cycle_number', $activeCycleNumber)
                    ->where('main_clan_id', $mainClan->id)
                    ->where('is_verified', false)
                    ->orderBy('round_number')
                    ->first();
            }

            if (!$targetSlot) {
                continue;
            }

            $isExactMatch = ((int) $targetSlot->planned_fodder_clan_id === (int) $fodderClan->id);

            $targetSlot->update([
                'fodder_clan_id' => $fodderClan->id,
                'opponent_tag' => $fodderClan->tag,
                'opponent_name' => $fodderClan->name,
                'status' => $ev['state'],
                'match_status' => $isExactMatch ? 'matched' : 'mismatched',
                'is_verified' => true,
                'team_size' => $ev['team_size'] ?: $targetSlot->team_size,
                'preparation_start_time' => $ev['prep_time'] ?? $targetSlot->preparation_start_time,
                'start_time' => $ev['start_time'] ?? $targetSlot->start_time,
                'end_time' => $ev['end_time'] ?? $targetSlot->end_time,
                'main_stars' => $ev['main_stars'],
                'opponent_stars' => $ev['opponent_stars'],
                'main_destruction' => $ev['main_destruction'],
                'opponent_destruction' => $ev['opponent_destruction'],
                'result' => $ev['result'],
                'source' => $ev['source'],
            ]);

            if ($isExactMatch) {
                $matchedCount++;
            } else {
                $mismatchedCount++;
            }
        }

        $msg = "Sync Siklus #{$activeCycleNumber} selesai: {$matchedCount} sesuai jadwal (✓)";
        if ($mismatchedCount > 0) {
            $msg .= ", {$mismatchedCount} tidak match (!?)";
        }
        $msg .= '.';

        if (count($errors) > 0) {
            $msg .= ' Peringatan API: ' . implode(' | ', $errors);
        }

        return back()->with('success', $msg);
    }

    public function destroyCycle(int $cycle)
    {
        $activeCycleNumber = (int) (CocWarRotation::max('cycle_number') ?? 0);

        if ($cycle >= $activeCycleNumber) {
            return back()->with('error', 'Siklus aktif tidak dapat dihapus dari arsip.');
        }

        CocWarRotation::where('cycle_number', $cycle)->delete();

        return back()->with('success', "Arsip Siklus #{$cycle} berhasil dihapus.");
    }

    private function determineResult(string $state, int $mainStars, int $fodderStars, float $mainDest, float $fodderDest): string
    {
        if ($state !== 'warEnded') {
            return 'pending';
        }

        if ($mainStars > $fodderStars || ($mainStars === $fodderStars && $mainDest > $fodderDest)) {
            return 'win';
        }

        if ($mainStars < $fodderStars || ($mainStars === $fodderStars && $mainDest < $fodderDest)) {
            return 'lose';
        }

        return 'tie';
    }

    private function parseCocTimestamp(?string $raw): ?Carbon
    {
        if (!$raw) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Ymd\THis.v\Z', $raw, 'UTC')->setTimezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }
}