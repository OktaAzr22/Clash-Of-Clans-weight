<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CocAccount;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class TempClanWarController extends Controller
{
    public function index(): View
    {
        return view('temp-clan-war.index');
    }

    /**
     * Cari daftar klan berdasarkan nama (atau langsung tag jika diawali #).
     */
    public function searchClans(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json([
                'ok' => false,
                'message' => 'Masukkan minimal 2 karakter nama klan atau #tag klan.',
            ], 422);
        }

        if (empty(config('services.clash_of_clans.token'))) {
            return response()->json([
                'ok' => false,
                'message' => 'COC_API_TOKEN belum diisi di file .env.',
            ], 500);
        }

        if (str_starts_with($query, '#')) {
            return response()->json([
                'ok' => true,
                'direct_tag' => $this->normalizeTag($query),
                'clans' => [],
            ]);
        }

        $response = $this->cocClient()->get('/clans', [
            'name' => $query,
            'limit' => 12,
        ]);

        if ($response->failed()) {
            return $this->handleApiError($response->status(), $response->json());
        }

        $clans = collect($response->json('items', []))->map(function (array $clan) {
            return [
                'tag' => $clan['tag'] ?? '',
                'name' => $clan['name'] ?? '-',
                'level' => $clan['clanLevel'] ?? 1,
                'members' => $clan['members'] ?? 0,
                'badge_url' => $clan['badgeUrls']['small'] ?? null,
                'location' => $clan['location']['name'] ?? null,
                'war_frequency' => $clan['warFrequency'] ?? 'unknown',
                'is_war_log_public' => (bool) ($clan['isWarLogPublic'] ?? false),
                'war_wins' => $clan['warWins'] ?? 0,
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'direct_tag' => null,
            'clans' => $clans,
        ]);
    }

    /**
     * Ambil detail war aktif klan (berapa vs berapa, TH apa saja, & cocokkan mineral akun di DB).
     */
    public function inspectWar(Request $request): JsonResponse
    {
        $rawTag = trim((string) $request->query('tag', ''));
        if ($rawTag === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Tag klan wajib diisi.',
            ], 422);
        }

        if (empty(config('services.clash_of_clans.token'))) {
            return response()->json([
                'ok' => false,
                'message' => 'COC_API_TOKEN belum diisi di file .env.',
            ], 500);
        }

        $clanTag = $this->normalizeTag($rawTag);
        $encodedTag = rawurlencode($clanTag);

        $response = $this->cocClient()->get("/clans/{$encodedTag}/currentwar");

        if ($response->failed()) {
            return $this->handleApiError($response->status(), $response->json(), true);
        }

        $data = $response->json();
        $state = $data['state'] ?? 'notInWar';

        if ($state === 'notInWar') {
            return response()->json([
                'ok' => true,
                'in_war' => false,
                'clan_tag' => $clanTag,
                'message' => "Klan {$clanTag} sedang tidak berada dalam war saat ini (state: notInWar).",
            ]);
        }

        $clanMembersRaw = collect($data['clan']['members'] ?? [])->sortBy('mapPosition')->values();
        $oppMembersRaw = collect($data['opponent']['members'] ?? [])->sortBy('mapPosition')->values();

        $allTags = $clanMembersRaw->pluck('tag')
            ->merge($oppMembersRaw->pluck('tag'))
            ->map(fn ($t) => $this->normalizeTag((string) $t))
            ->unique()
            ->values();

        // Antisipasi format tag di DB (dengan # atau tanpa #, huruf besar/kecil)
        $tagVariants = $allTags->flatMap(function (string $t) {
            $bare = ltrim($t, '#');
            return [$t, strtolower($t), $bare, strtolower($bare)];
        })->unique()->values();

        $dbAccountsByTag = CocAccount::query()
            ->whereIn('tag', $tagVariants)
            ->get()
            ->keyBy(fn (CocAccount $acc) => $this->normalizeTag((string) $acc->tag));

        $formatMember = function (array $m) use ($dbAccountsByTag): array {
            $tag = $this->normalizeTag((string) ($m['tag'] ?? ''));
            /** @var Account|null $localAcc */
            $localAcc = $dbAccountsByTag->get($tag);

            return [
                'map_position' => $m['mapPosition'] ?? 0,
                'tag' => $tag,
                'name' => $m['name'] ?? '-',
                'th' => (int) ($m['townhallLevel'] ?? 0),
                'in_db' => $localAcc !== null,
                'db_account' => $localAcc ? [
                    'id' => $localAcc->id,
                    'name' => $localAcc->name,
                    'db_th' => $localAcc->town_hall_level,
                    'mineral_ge' => $localAcc->war_mineral_ge,
                    'mineral_ge_fmt' => $localAcc->war_mineral_ge !== null
                        ? number_format($localAcc->war_mineral_ge, 0, ',', '.')
                        : 'Belum diisi',
                    'mineral_de' => $localAcc->war_mineral_de,
                    'mineral_de_fmt' => $localAcc->war_mineral_de !== null
                        ? number_format($localAcc->war_mineral_de, 0, ',', '.')
                        : null,
                    'has_json' => (bool) ($localAcc->has_json ?? false),
                    'def_score' => $localAcc->cat_scores['Pertahanan'] ?? null,
                    'show_url' => route('accounts.show', $localAcc->id),
                ] : null,
            ];
        };

        $clanMembers = $clanMembersRaw->map($formatMember)->values();
        $oppMembers = $oppMembersRaw->map($formatMember)->values();

        $allThLevels = $clanMembers->pluck('th')
            ->merge($oppMembers->pluck('th'))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $clanThCounts = $clanMembers->countBy('th');
        $oppThCounts = $oppMembers->countBy('th');

        $thBreakdown = $allThLevels->map(function (int $th) use ($clanThCounts, $oppThCounts) {
            $cCount = (int) ($clanThCounts[$th] ?? 0);
            $oCount = (int) ($oppThCounts[$th] ?? 0);

            return [
                'th' => $th,
                'clan_count' => $cCount,
                'opp_count' => $oCount,
                'diff' => $cCount - $oCount,
            ];
        })->values();

        $matchedClan = $clanMembers->where('in_db', true);
        $matchedOpp = $oppMembers->where('in_db', true);

        return response()->json([
            'ok' => true,
            'in_war' => true,
            'state' => $state,
            'state_label' => match ($state) {
                'preparation' => 'Preparation Day',
                'inWar' => 'Battle Day (Sedang Berlangsung)',
                'warEnded' => 'War Selesai',
                default => $state,
            },
            'team_size' => (int) ($data['teamSize'] ?? $clanMembers->count()),
            'attacks_per_member' => (int) ($data['attacksPerMember'] ?? 2),
            'clan' => [
                'tag' => $data['clan']['tag'] ?? $clanTag,
                'name' => $data['clan']['name'] ?? '-',
                'level' => $data['clan']['clanLevel'] ?? 1,
                'badge_url' => $data['clan']['badgeUrls']['small'] ?? null,
                'stars' => $data['clan']['stars'] ?? 0,
                'destruction' => round((float) ($data['clan']['destructionPercentage'] ?? 0), 2),
                'members' => $clanMembers,
                'db_matched_count' => $matchedClan->count(),
                'db_mineral_sum_fmt' => number_format(
                    $matchedClan->sum(fn ($m) => (int) ($m['db_account']['mineral_ge'] ?? 0)),
                    0,
                    ',',
                    '.'
                ),
            ],
            'opponent' => [
                'tag' => $data['opponent']['tag'] ?? '',
                'name' => $data['opponent']['name'] ?? '-',
                'level' => $data['opponent']['clanLevel'] ?? 1,
                'badge_url' => $data['opponent']['badgeUrls']['small'] ?? null,
                'stars' => $data['opponent']['stars'] ?? 0,
                'destruction' => round((float) ($data['opponent']['destructionPercentage'] ?? 0), 2),
                'members' => $oppMembers,
                'db_matched_count' => $matchedOpp->count(),
                'db_mineral_sum_fmt' => number_format(
                    $matchedOpp->sum(fn ($m) => (int) ($m['db_account']['mineral_ge'] ?? 0)),
                    0,
                    ',',
                    '.'
                ),
            ],
            'th_breakdown' => $thBreakdown,
        ]);
    }

    private function cocClient(): PendingRequest
    {
        $baseUrl = rtrim((string) config('services.clash_of_clans.base_url', 'https://api.clashofclans.com/v1'), '/');
        $token = (string) config('services.clash_of_clans.token');

        return Http::baseUrl($baseUrl)
            ->withToken($token)
            ->acceptJson()
            ->timeout(10);
    }

    private function normalizeTag(string $tag): string
    {
        return '#' . ltrim(strtoupper(trim($tag)), '#');
    }

    private function handleApiError(int $status, ?array $body, bool $isWarEndpoint = false): JsonResponse
    {
        $reason = $body['reason'] ?? '';

        if ($status === 403 && str_contains($reason, 'invalidIp')) {
            return response()->json([
                'ok' => false,
                'message' => 'Akses API ditolak (Invalid IP). Perbarui whitelist IP pada token di developer.clashofclans.com.',
            ], 403);
        }

        if ($status === 403 && $isWarEndpoint) {
            return response()->json([
                'ok' => false,
                'message' => 'War Log klan ini disetel Private oleh pemimpinnya, sehingga susunan war tidak bisa diakses via API.',
            ], 403);
        }

        if ($status === 404) {
            return response()->json([
                'ok' => false,
                'message' => 'Klan tidak ditemukan. Periksa kembali penulisan #tag klan.',
            ], 404);
        }

        return response()->json([
            'ok' => false,
            'message' => $body['message'] ?? "Gagal menghubungi API Clash of Clans (HTTP {$status}).",
        ], $status >= 400 ? $status : 500);
    }
}