<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocClan;
use App\Services\ClashOfClansApiService;
use App\Models\CocWarRotation;
use Illuminate\Http\Request;
use RuntimeException;

class CocClanController extends Controller
{
    public function index(Request $request, ClashOfClansApiService $cocApi)
    {
        $rawTag = trim((string) $request->input('tag', ''));
        $normalizedTag = $rawTag !== '' ? CocAccount::normalizeTag($rawTag) : '';
        $clan = null;
        $apiError = null;
        $registeredMap = [];

        $savedClans = CocClan::withCount('accounts')
            ->orderByDesc('war_win_streak')
            ->orderBy('name')
            ->get();

        $savedClan = $normalizedTag !== ''
            ? $savedClans->firstWhere('tag', $normalizedTag)
            : null;

        if ($normalizedTag !== '') {
            try {
                $clan = $cocApi->getClanByTag($normalizedTag);
                $memberTags = collect($clan['memberList'] ?? [])
                    ->pluck('tag')
                    ->map(fn($t) => CocAccount::normalizeTag((string) $t))
                    ->all();

                if (count($memberTags) > 0) {
                    $registeredMap = CocAccount::whereIn('tag', $memberTags)
                        ->get()
                        ->keyBy('tag')
                        ->all();
                }
            } catch (RuntimeException $e) {
                $apiError = $e->getMessage();
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            $html = view('clans.partials.search-modal-body', [
                'searchTag' => $normalizedTag,
                'clan' => $clan,
                'apiError' => $apiError,
                'registeredMap' => $registeredMap,
                'savedClan' => $savedClan,
            ])->render();

            return response()->json([
                'ok' => $apiError === null,
                'searchTag' => $normalizedTag,
                'message' => $apiError,
                'html' => $html,
            ]);
        }

        return view('clans.index', [
            'searchTag' => $normalizedTag,
            'clan' => $clan,
            'apiError' => $apiError,
            'registeredMap' => $registeredMap,
            'savedClans' => $savedClans,
            'savedClan' => $savedClan,
        ]);
    }

    /**
     * Simpan atau perbarui data clan ke database lokal (coc_clans).
     */
    public function store(Request $request, ClashOfClansApiService $cocApi)
    {
        $validated = $request->validate([
            'clan_tag' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $clanTag = CocAccount::normalizeTag($validated['clan_tag']);

        try {
            $data = $cocApi->getClanByTag($clanTag);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $existingNotes = CocClan::where('tag', $clanTag)->value('notes');

        $clan = CocClan::updateOrCreate(
            ['tag' => $clanTag],
            [
                'name' => (string) ($data['name'] ?? $clanTag),
                'badge_url' => $data['badgeUrls']['medium'] ?? ($data['badgeUrls']['small'] ?? null),
                'clan_level' => (int) ($data['clanLevel'] ?? 1),
                'type' => $data['type'] ?? null,
                'location_name' => $data['location']['name'] ?? null,
                'war_league_name' => $data['warLeague']['name'] ?? null,
                'war_frequency' => $data['warFrequency'] ?? null,
                'required_townhall_level' => $data['requiredTownhallLevel'] ?? null,
                'clan_points' => (int) ($data['clanPoints'] ?? 0),
                'war_win_streak' => (int) ($data['warWinStreak'] ?? 0),
                'war_wins' => (int) ($data['warWins'] ?? 0),
                'war_losses' => (int) ($data['warLosses'] ?? 0),
                'war_ties' => (int) ($data['warTies'] ?? 0),
                'members_count' => (int) ($data['members'] ?? count($data['memberList'] ?? [])),
                'is_war_log_public' => (bool) ($data['isWarLogPublic'] ?? true),
                'notes' => array_key_exists('notes', $validated) ? $validated['notes'] : $existingNotes,
                'last_synced_at' => now(),
            ]
        );

        $message = "Clan {$clan->name} ({$clan->tag}) berhasil disimpan ke daftar manajemen.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'savedClan' => [
                    'id' => $clan->id,
                    'tag' => $clan->tag,
                    'name' => $clan->name,
                    'show_url' => route('clans.show', $clan),
                ],
            ]);
        }

        return back()->with('success', $message);
    }


    public function show(CocClan $clan)
    {
        $accounts = CocAccount::where('clan_tag', $clan->tag)
            ->orderByDesc('town_hall_level')
            ->orderBy('name')
            ->get();

        $activeCycleNumber = (int) (CocWarRotation::max('cycle_number') ?? 0);

        // Ambil seluruh riwayat & jadwal war yang melibatkan clan ini (baik sebagai Utama maupun Tumbal)
        $warHistory = CocWarRotation::with(['mainClan', 'plannedFodderClan', 'fodderClan'])
            ->whereNotNull('round_number')
            ->where(function ($query) use ($clan) {
                $query->where('main_clan_id', $clan->id)
                    ->orWhere('fodder_clan_id', $clan->id)
                    ->orWhere(function ($sub) use ($clan) {
                        $sub->whereNull('fodder_clan_id')
                            ->where('planned_fodder_clan_id', $clan->id);
                    });
            })
            ->orderByDesc('cycle_number')
            ->orderBy('round_number')
            ->get();

        $warCycles = $warHistory->groupBy('cycle_number');

        return view('clans.show', [
            'clan' => $clan,
            'accounts' => $accounts,
            'activeCycleNumber' => $activeCycleNumber,
            'warHistory' => $warHistory,
            'warCycles' => $warCycles,
        ]);
    }

    public function update(Request $request, CocClan $clan)
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $clan->update([
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Catatan manajemen untuk Clan {$clan->name} berhasil diperbarui.");
    }

    public function sync(CocClan $clan, ClashOfClansApiService $cocApi)
    {
        try {
            $data = $cocApi->getClanByTag($clan->tag);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $clan->update([
            'name' => (string) ($data['name'] ?? $clan->name),
            'badge_url' => $data['badgeUrls']['medium'] ?? ($data['badgeUrls']['small'] ?? $clan->badge_url),
            'clan_level' => (int) ($data['clanLevel'] ?? $clan->clan_level),
            'type' => $data['type'] ?? $clan->type,
            'location_name' => $data['location']['name'] ?? $clan->location_name,
            'war_league_name' => $data['warLeague']['name'] ?? $clan->war_league_name,
            'war_frequency' => $data['warFrequency'] ?? $clan->war_frequency,
            'required_townhall_level' => $data['requiredTownhallLevel'] ?? $clan->required_townhall_level,
            'clan_points' => (int) ($data['clanPoints'] ?? $clan->clan_points),
            'war_win_streak' => (int) ($data['warWinStreak'] ?? 0),
            'war_wins' => (int) ($data['warWins'] ?? 0),
            'war_losses' => (int) ($data['warLosses'] ?? 0),
            'war_ties' => (int) ($data['warTies'] ?? 0),
            'members_count' => (int) ($data['members'] ?? $clan->members_count),
            'is_war_log_public' => (bool) ($data['isWarLogPublic'] ?? $clan->is_war_log_public),
            'last_synced_at' => now(),
        ]);

        return back()->with('success', "Statistik Clan {$clan->name} berhasil disinkronkan dari API.");
    }

    public function destroy(CocClan $clan)
    {
        $name = $clan->name;
        $clan->delete();

        return redirect()->route('clans.index')
            ->with('success', "Clan {$name} dihapus dari daftar tersimpan.");
    }

    /**
     * Daftarkan 1 anggota clan ke database lokal (coc_accounts).
     */
    public function importMember(Request $request)
    {
        $validated = $request->validate([
            'tag' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:120'],
            'town_hall_level' => ['nullable', 'integer', 'min:1', 'max:25'],
            'clan_tag' => ['nullable', 'string', 'max:20'],
            'clan_name' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:40'],
        ]);

        $tag = CocAccount::normalizeTag($validated['tag']);
        $clanTag = !empty($validated['clan_tag']) ? CocAccount::normalizeTag($validated['clan_tag']) : null;

        $account = CocAccount::where('tag', $tag)->first();

        if ($account) {
            $account->update([
                'name' => $validated['name'],
                'town_hall_level' => $validated['town_hall_level'] ?? $account->town_hall_level,
                'clan_tag' => $clanTag,
                'clan_name' => $validated['clan_name'] ?? $account->clan_name,
            ]);

            $message = "Profil akun {$account->name} ({$tag}) berhasil diperbarui dari data Clan.";
        } else {
            $roleLabel = $this->formatClanRole($validated['role'] ?? '');
            $desc = $validated['clan_name']
                ? "Anggota Clan {$validated['clan_name']}" . ($roleLabel ? " ({$roleLabel})" : '')
                : null;

            $account = CocAccount::create([
                'tag' => $tag,
                'name' => $validated['name'],
                'town_hall_level' => $validated['town_hall_level'] ?? null,
                'clan_tag' => $clanTag,
                'clan_name' => $validated['clan_name'] ?? null,
                'description' => $desc,
            ]);

            $message = "Akun {$validated['name']} ({$tag}) berhasil didaftarkan ke DB lokal!";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'tag' => $account->tag,
                'show_url' => route('accounts.show', $account),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Daftarkan seluruh anggota clan yang belum terdaftar di DB lokal sekaligus.
     */
    public function importBulkMembers(Request $request, ClashOfClansApiService $cocApi)
    {
        $validated = $request->validate([
            'clan_tag' => ['required', 'string', 'max:20'],
        ]);

        $clanTag = CocAccount::normalizeTag($validated['clan_tag']);

        try {
            $clan = $cocApi->getClanByTag($clanTag);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $members = $clan['memberList'] ?? [];
        $createdCount = 0;
        $updatedCount = 0;
        $memberTags = [];

        foreach ($members as $m) {
            if (empty($m['tag']) || empty($m['name'])) {
                continue;
            }

            $tag = CocAccount::normalizeTag((string) $m['tag']);
            $memberTags[] = $tag;
            $existing = CocAccount::where('tag', $tag)->first();

            if ($existing) {
                $existing->update([
                    'name' => (string) $m['name'],
                    'town_hall_level' => $m['townHallLevel'] ?? $existing->town_hall_level,
                    'clan_tag' => $clanTag,
                    'clan_name' => (string) ($clan['name'] ?? ''),
                ]);
                $updatedCount++;
            } else {
                $roleLabel = $this->formatClanRole((string) ($m['role'] ?? ''));
                CocAccount::create([
                    'tag' => $tag,
                    'name' => (string) $m['name'],
                    'town_hall_level' => $m['townHallLevel'] ?? null,
                    'clan_tag' => $clanTag,
                    'clan_name' => (string) ($clan['name'] ?? ''),
                    'description' => 'Anggota Clan ' . ($clan['name'] ?? $clanTag) . ($roleLabel ? " ({$roleLabel})" : ''),
                ]);
                $createdCount++;
            }
        }

        $message = "Sinkronisasi massal Clan {$clan['name']} selesai: {$createdCount} akun baru didaftarkan, {$updatedCount} akun diperbarui.";

        if ($request->expectsJson()) {
            $registeredMap = CocAccount::whereIn('tag', $memberTags)
                ->get()
                ->mapWithKeys(fn($acc) => [
                    $acc->tag => [
                        'id' => $acc->id,
                        'name' => $acc->name,
                        'show_url' => route('accounts.show', $acc),
                    ],
                ])
                ->all();

            return response()->json([
                'ok' => true,
                'message' => $message,
                'registeredMap' => $registeredMap,
            ]);
        }

        return back()->with('success', $message);
    }

    private function formatClanRole(string $role): string
    {
        return match ($role) {
            'leader' => 'Leader',
            'coLeader' => 'Co-Leader',
            'admin' => 'Elder',
            'member' => 'Member',
            default => $role,
        };
    }
}