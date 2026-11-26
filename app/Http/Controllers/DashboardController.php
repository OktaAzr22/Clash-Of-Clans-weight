<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocClan;
use App\Models\CocWarRotation;
use App\Services\DefenseGapAnalyzerService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index(Request $request, DefenseGapAnalyzerService $gapAnalyzer)
    {
        // 1. Data Seluruh Clan (Utama & Tumbal)
        $allClans = CocClan::orderByRaw('LENGTH(short_label), short_label')
            ->orderBy('id')
            ->get();

        $clansById = $allClans->keyBy('id');
        $mainClans = $allClans->where('clan_role', 'main')->values();
        $fodderCount = $allClans->where('clan_role', 'fodder')->count();
        $highestStreak = (int) ($mainClans->max('war_win_streak') ?? 0);

        // Waktu sinkronisasi War API terakhir
        $cachedSync = Cache::get('coc_last_war_sync_at');
        $latestClanUpdate = $allClans->max('updated_at');
        $lastWarSyncAt = $cachedSync
            ? Carbon::parse($cachedSync)
            : ($latestClanUpdate ? Carbon::parse($latestClanUpdate) : null);

        // 2. Data Akun & Kesiapan JSON
        $totalAccounts = CocAccount::count();
        $accountsWithJson = CocAccount::whereHas('items')->count();
        $missingJsonAccounts = CocAccount::whereDoesntHave('items')
            ->orderByDesc('town_hall_level')
            ->orderBy('name')
            ->get();

        $thBreakdown = CocAccount::whereNotNull('town_hall_level')
            ->where('town_hall_level', '>', 0)
            ->selectRaw('town_hall_level, COUNT(*) as total')
            ->groupBy('town_hall_level')
            ->orderByDesc('town_hall_level')
            ->get();

        $recentSyncedAccounts = CocAccount::whereNotNull('last_synced_at')
            ->orderByDesc('last_synced_at')
            ->take(5)
            ->get();

        // 3. Progres Siklus Rotasi War Aktif
        $activeCycleNumber = (int) (CocWarRotation::max('cycle_number') ?? 0);
        $activeCycleRows = $activeCycleNumber > 0
            ? CocWarRotation::where('cycle_number', $activeCycleNumber)
                ->whereNotNull('round_number')
                ->orderBy('round_number')
                ->get()
            : collect();

        $cycleTotalSlots = $activeCycleRows->count();
        $cycleDoneSlots = $activeCycleRows->where('is_verified', true)->count();
        $cycleProgressPct = $cycleTotalSlots > 0
            ? (int) round(($cycleDoneSlots / $cycleTotalSlots) * 100)
            : 0;

        // Target putaran berikutnya untuk tiap Clan Utama
        $rotationsByMain = $activeCycleRows->groupBy('main_clan_id');
        $copyAllLines = [];

        $mainClanTargets = $mainClans->map(function (CocClan $main) use ($rotationsByMain, $clansById, &$copyAllLines) {
            $slots = $rotationsByMain->get($main->id, collect());
            $nextSlot = $slots->first(fn($s) => !$s->is_verified);
            $doneCount = $slots->where('is_verified', true)->count();
            $teamSize = $slots->first()?->team_size ?? 5;

            $fodderLabel = '-';
            $copyText = null;

            if ($nextSlot) {
                $fodderId = $nextSlot->planned_fodder_clan_id ?? $nextSlot->fodder_clan_id ?? null;
                $fodder = $fodderId ? $clansById->get($fodderId) : null;

                if ($fodder) {
                    $fodderLabel = $fodder->short_label
                        ? "{$fodder->short_label} ({$fodder->name})"
                        : $fodder->name;
                }

                $dateStr = $nextSlot->war_date ? Carbon::parse($nextSlot->war_date)->format('d M Y') : '-';
                $copyText = "Putaran #{$nextSlot->round_number} ({$dateStr}) • {$teamSize}v{$teamSize}\n"
                    . "Utama: {$main->name} ({$main->tag}) [Streak {$main->war_win_streak}]\n"
                    . "Lawan: {$fodderLabel}" . ($fodder?->tag ? " ({$fodder->tag})" : '');

                $copyAllLines[] = "• {$main->name} vs {$fodderLabel} (Putaran #{$nextSlot->round_number} • {$teamSize}v{$teamSize})";
            }

            return [
                'clan' => $main,
                'next_slot' => $nextSlot,
                'fodder_label' => $fodderLabel,
                'copy_text' => $copyText,
                'done_count' => $doneCount,
                'total_count' => $slots->count(),
                'team_size' => $teamSize,
            ];
        });

        $copyAllScheduleText = !empty($copyAllLines)
            ? "Jadwal War Berikutnya (Siklus #{$activeCycleNumber}):\n" . implode("\n", $copyAllLines)
            : '';

        // 4. Ringkasan Status Level Pertahanan per Town Hall
        $selectedGapTh = $request->filled('gap_th') ? (int) $request->input('gap_th') : null;
        $gapMatrix = $gapAnalyzer->buildTownHallMatrix($selectedGapTh);

        return view('dashboard', [
            'mainClans' => $mainClans,
            'fodderCount' => $fodderCount,
            'totalClans' => $allClans->count(),
            'highestStreak' => $highestStreak,
            'lastWarSyncAt' => $lastWarSyncAt,
            'totalAccounts' => $totalAccounts,
            'accountsWithJson' => $accountsWithJson,
            'missingJsonAccounts' => $missingJsonAccounts,
            'thBreakdown' => $thBreakdown,
            'recentSyncedAccounts' => $recentSyncedAccounts,
            'activeCycleNumber' => $activeCycleNumber,
            'cycleTotalSlots' => $cycleTotalSlots,
            'cycleDoneSlots' => $cycleDoneSlots,
            'cycleProgressPct' => $cycleProgressPct,
            'mainClanTargets' => $mainClanTargets,
            'copyAllScheduleText' => $copyAllScheduleText,
            'gapMatrix' => $gapMatrix,
        ]);
    }
}