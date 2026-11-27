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

        // Cek apakah ada tag yang belum terdaftar -> otomatis ambil dari CoC API & daftarkan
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

        // Jika ada akun baru yang berhasil diambil dari API, langsung sync ulang JSON-nya
        if (!empty($autoRegisteredTags)) {
            $syncReport = $syncService->syncFromJsonString($rawContent);
        }

        $updated = $syncReport['summary']['updated'] ?? 0;
        $unchanged = $syncReport['summary']['unchanged'] ?? 0;
        $newCount = count($autoRegisteredTags);

        $message = "Sinkronisasi selesai ({$updated} diperbarui, {$unchanged} sudah terbaru"
            . ($newCount > 0 ? ", {$newCount} akun baru otomatis diambil dari API" : '')
            . ').';

        if ($request->expectsJson() || $request->ajax()) {
            $html = view('sync.partials.report', [
                'syncReport'         => $syncReport,
                'fileName'           => $file->getClientOriginalName(),
                'autoRegisteredTags' => $autoRegisteredTags,
                'apiErrors'          => $apiErrors,
            ])->render();

            return response()->json([
                'ok'      => true,
                'message' => $message,
                'html'    => $html,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Endpoint 1-klik (tanpa form nama/deskripsi) jika ingin retry ambil tag dari CoC API
     */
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
            return [
                'ok'      => false,
                'message' => 'Token CoC API belum diisi di .env.',
            ];
        }

        $response = Http::withToken($token)
            ->timeout(10)
            ->get('https://api.clashofclans.com/v1/players/' . rawurlencode($tag));

        if ($response->status() === 404) {
            return [
                'ok'      => false,
                'message' => "Tag {$tag} tidak ditemukan di server CoC.",
            ];
        }

        if (!$response->successful()) {
            return [
                'ok'      => false,
                'message' => "Gagal mengambil data {$tag} dari API (HTTP {$response->status()}).",
            ];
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
        if (Schema::hasColumn('coc_accounts', 'clan_name') && isset($player['clan']['name'])) {
            $payload['clan_name'] = $player['clan']['name'];
        }
        if (Schema::hasColumn('coc_accounts', 'exp_level') && isset($player['expLevel'])) {
            $payload['exp_level'] = (int) $player['expLevel'];
        }
        if (Schema::hasColumn('coc_accounts', 'trophies') && isset($player['trophies'])) {
            $payload['trophies'] = (int) $player['trophies'];
        }

        $account = CocAccount::firstOrCreate(['tag' => $tag], $payload);

        return [
            'ok'      => true,
            'account' => $account,
        ];
    }

    private function normalizeTag(string $tag): string
    {
        $clean = strtoupper(trim($tag));
        return str_starts_with($clean, '#') ? $clean : '#' . $clean;
    }
}