<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Services\SupercellJsonSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class CocSyncController extends Controller
{
    public function process(Request $request, SupercellJsonSyncService $syncService)
    {
        $request->validate([
            'json_file' => ['required', 'file', 'mimes:json,txt', 'max:10240'],
        ], [
            'json_file.required' => 'Pilih file JSON hasil export terlebih dahulu.',
        ]);

        $file = $request->file('json_file');
        $rawContent = file_get_contents($file->getRealPath());

        try {
            $syncReport = $syncService->syncFromJsonString($rawContent);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok'      => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        // 1. Auto-register via CoC API jika ada tag yang belum terdaftar
        $autoRegisteredTags = [];
        $apiErrors = [];

        foreach ($syncReport['results'] ?? [] as $row) {
            if (($row['status'] ?? '') === 'NOT_REGISTERED' && !empty($row['tag'])) {
                $tag = $this->normalizeTag($row['tag']);
                $apiResult = $this->registerAccountFromApi($tag);

                if ($apiResult['ok']) {
                    $autoRegisteredTags[$tag] = $apiResult['account']->name;
                } else {
                    $apiErrors[$tag] = $apiResult['message'];
                }
            }
        }

        if (!empty($autoRegisteredTags)) {
            $syncReport = $syncService->syncFromJsonString($rawContent);
        }

        // 2. TRIGGER OTOMATIS: Jika status UPDATED & akun masuk list Ikut War (is_war_roster = true),
        // tandai needs_mineral_update = true dan simpan catatan bangunan yang naik level
        $mineralTriggers = [];
        $accountsByTag = [];

        $tagsInReport = collect($syncReport['results'] ?? [])
            ->pluck('tag')
            ->filter()
            ->map(fn ($t) => $this->normalizeTag($t))
            ->unique()
            ->values();

        if ($tagsInReport->isNotEmpty()) {
            $accountsByTag = CocAccount::whereIn('tag', $tagsInReport)->get()->keyBy('tag');
        }

        foreach ($syncReport['results'] ?? [] as $row) {
            $tag = $this->normalizeTag($row['tag'] ?? '');
            $account = $accountsByTag->get($tag);

            if ($account && ($row['status'] ?? '') === 'UPDATED' && $account->is_war_roster) {
                $upgradeDetail = !empty($row['changes']) && is_array($row['changes'])
                    ? implode(', ', $row['changes'])
                    : ($row['message'] ?? 'Kenaikan level terdeteksi dari JSON');

                $account->needs_mineral_update = true;
                if (Schema::hasColumn('coc_accounts', 'last_upgrade_summary')) {
                    $account->last_upgrade_summary = $upgradeDetail;
                }
                $account->save();

                $mineralTriggers[$tag] = $account;
            }
        }

        $updated = $syncReport['summary']['updated'] ?? 0;
        $unchanged = $syncReport['summary']['unchanged'] ?? 0;
        $triggerCount = count($mineralTriggers);

        $message = "Sinkronisasi selesai ({$updated} diperbarui, {$unchanged} sudah terbaru"
            . ($triggerCount > 0 ? ", {$triggerCount} akun war perlu update mineral" : '')
            . ').';

        if ($request->expectsJson() || $request->ajax()) {
            $html = view('sync.partials.report', [
                'syncReport'         => $syncReport,
                'fileName'           => $file->getClientOriginalName(),
                'autoRegisteredTags' => $autoRegisteredTags,
                'apiErrors'          => $apiErrors,
                'mineralTriggers'    => $mineralTriggers,
                'accountsByTag'      => $accountsByTag,
            ])->render();

            return response()->json([
                'ok'      => true,
                'message' => $message,
                'html'    => $html,
            ]);
        }

        return back()->with('success', $message);
    }

    public function quickRegisterFromApi(Request $request)
    {
        $request->validate([
            'tag' => ['required', 'string', 'max:30'],
        ]);

        $tag = $this->normalizeTag($request->input('tag'));
        $result = $this->registerAccountFromApi($tag);

        if (!$result['ok']) {
            return response()->json([
                'ok'      => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'ok'      => true,
            'message' => "Akun {$result['account']->name} ({$tag}) berhasil diambil dari API!",
            'account' => $result['account'],
        ]);
    }

    private function registerAccountFromApi(string $tag): array
    {
        $existing = CocAccount::where('tag', $tag)->first();
        if ($existing) {
            return ['ok' => true, 'account' => $existing];
        }

        $token = config('services.clash_of_clans.token') ?: env('COC_API_TOKEN');
        if (empty($token)) {
            return ['ok' => false, 'message' => 'Token CoC API belum diisi di .env.'];
        }

        $response = Http::withToken($token)
            ->timeout(10)
            ->get('https://api.clashofclans.com/v1/players/' . rawurlencode($tag));

        if ($response->status() === 404) {
            return ['ok' => false, 'message' => "Tag {$tag} tidak ditemukan di server CoC."];
        }

        if (!$response->successful()) {
            return ['ok' => false, 'message' => "Gagal mengambil data {$tag} dari API (HTTP {$response->status()})."];
        }

        $player = $response->json();

        $payload = [
            'tag'  => $tag,
            'name' => $player['name'] ?? $tag,
        ];

        if (Schema::hasColumn('coc_accounts', 'town_hall_level') && isset($player['townHallLevel'])) {
            $payload['town_hall_level'] = (int) $player['townHallLevel'];
        }
        if (Schema::hasColumn('coc_accounts', 'clan_tag') && isset($player['clan']['tag'])) {
            $payload['clan_tag'] = $player['clan']['tag'];
        }

        $account = CocAccount::firstOrCreate(['tag' => $tag], $payload);

        return ['ok' => true, 'account' => $account];
    }

    private function normalizeTag(string $tag): string
    {
        $clean = strtoupper(trim($tag));
        return str_starts_with($clean, '#') ? $clean : '#' . $clean;
    }
}