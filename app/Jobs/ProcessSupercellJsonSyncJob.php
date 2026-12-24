<?php

namespace App\Jobs;

use App\Models\CocAccount;
use App\Services\SupercellJsonSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\Pool;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessSupercellJsonSyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Batas waktu eksekusi di belakang layar (10 menit)
     */
    public int $timeout = 600;
    public int $tries = 1;

    public function __construct(
        public string $jobId,
        public string $storagePath,
        public string $originalFileName
    ) {}

    public function handle(SupercellJsonSyncService $syncService): void
    {
        $this->updateProgress('processing', 10, 'Membaca file JSON...');

        try {
            if (!Storage::disk('local')->exists($this->storagePath)) {
                throw new \RuntimeException('File sementara JSON tidak ditemukan.');
            }

            $rawContent = Storage::disk('local')->get($this->storagePath);
            $decoded = json_decode($rawContent, true);

            if (!is_array($decoded)) {
                throw new \InvalidArgumentException('Format file JSON tidak valid.');
            }

            // 1. Kumpulkan semua #TAG dari file JSON lebih dulu agar tidak perlu sync 2x
            $allTags = $this->extractTagsFromJson($decoded);
            $totalTags = count($allTags);

            $this->updateProgress(
                'processing',
                25,
                $totalTags > 0
                    ? "Mengecek {$totalTags} akun terhadap database lokal..."
                    : 'Mengecek daftar akun di dalam file JSON...'
            );

            $existingTags = $totalTags > 0
                ? CocAccount::whereIn('tag', $allTags)->pluck('tag')->map(fn ($t) => $this->normalizeTag($t))->all()
                : [];

            $missingTags = array_values(array_diff($allTags, $existingTags));

            // 2. Jika ada tag baru, tarik dari CoC API secara paralel (per 10 akun sekaligus)
            $autoRegisteredTags = [];
            $apiErrors = [];

            if (!empty($missingTags)) {
                $missingCount = count($missingTags);
                $this->updateProgress('processing', 40, "Menarik {$missingCount} akun baru dari CoC API secara paralel...");

                $apiRes = $this->registerMissingAccountsParallel($missingTags);
                $autoRegisteredTags = $apiRes['registered'];
                $apiErrors = $apiRes['errors'];
            }

            // 3. Jalankan sinkronisasi bangunan cukup 1 KALI
            $this->updateProgress('processing', 70, 'Menyinkronkan level bangunan & pertahanan ke database...');
            $syncReport = $syncService->syncFromJsonString($rawContent);

            // 4. Trigger pengingat update mineral untuk akun yang berstatus Ikut War
            $this->updateProgress('processing', 90, 'Memeriksa trigger mineral peserta war...');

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
            $newCount = count($autoRegisteredTags);
            $triggerCount = count($mineralTriggers);

            $message = "Sinkronisasi selesai ({$updated} diperbarui, {$unchanged} sudah terbaru"
                . ($newCount > 0 ? ", {$newCount} akun baru dari API" : '')
                . ($triggerCount > 0 ? ", {$triggerCount} akun war perlu update mineral" : '')
                . ').';

            $html = view('sync.partials.report', [
                'syncReport'         => $syncReport,
                'fileName'           => $this->originalFileName,
                'autoRegisteredTags' => $autoRegisteredTags,
                'apiErrors'          => $apiErrors,
                'mineralTriggers'    => $mineralTriggers,
                'accountsByTag'      => $accountsByTag,
            ])->render();

            Cache::put("sync_job_{$this->jobId}", [
                'status'   => 'completed',
                'progress' => 100,
                'step'     => 'Selesai!',
                'message'  => $message,
                'html'     => $html,
            ], now()->addHours(2));
        } finally {
            Storage::disk('local')->delete($this->storagePath);
        }
    }

    public function failed(Throwable $exception): void
    {
        Storage::disk('local')->delete($this->storagePath);

        Cache::put("sync_job_{$this->jobId}", [
            'status'   => 'failed',
            'progress' => 100,
            'step'     => 'Gagal',
            'message'  => $exception->getMessage() ?: 'Terjadi kesalahan saat memproses JSON di belakang layar.',
        ], now()->addHours(2));
    }

    private function registerMissingAccountsParallel(array $missingTags): array
    {
        $token = config('services.clash_of_clans.token') ?: env('COC_API_TOKEN');
        $registered = [];
        $errors = [];

        if (empty($token)) {
            foreach ($missingTags as $t) {
                $errors[$t] = 'Token CoC API belum diisi di .env.';
            }
            return ['registered' => $registered, 'errors' => $errors];
        }

        $hasThCol = Schema::hasColumn('coc_accounts', 'town_hall_level');
        $hasClanCol = Schema::hasColumn('coc_accounts', 'clan_tag');

        // Proses paralel per 10 tag agar cepat tanpa terkena rate-limit API
        foreach (array_chunk($missingTags, 10) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $token) {
                foreach ($chunk as $tag) {
                    $pool->as($tag)
                        ->withToken($token)
                        ->timeout(10)
                        ->get('https://api.clashofclans.com/v1/players/' . rawurlencode($tag));
                }
            });

            foreach ($chunk as $tag) {
                $res = $responses[$tag] ?? null;

                if (!$res || $res instanceof Throwable) {
                    $errors[$tag] = 'Koneksi ke CoC API terputus saat mengambil tag ini.';
                    continue;
                }

                if ($res->status() === 404) {
                    $errors[$tag] = "Tag {$tag} tidak ditemukan di server CoC.";
                    continue;
                }

                if (!$res->successful()) {
                    $errors[$tag] = "Gagal mengambil {$tag} dari API (HTTP {$res->status()}).";
                    continue;
                }

                $player = $res->json();
                $payload = [
                    'tag'  => $tag,
                    'name' => $player['name'] ?? $tag,
                ];

                if ($hasThCol && isset($player['townHallLevel'])) {
                    $payload['town_hall_level'] = (int) $player['townHallLevel'];
                }
                if ($hasClanCol && isset($player['clan']['tag'])) {
                    $payload['clan_tag'] = $player['clan']['tag'];
                }

                $account = CocAccount::firstOrCreate(['tag' => $tag], $payload);
                $registered[$tag] = $account->name;
            }
        }

        return ['registered' => $registered, 'errors' => $errors];
    }

    private function extractTagsFromJson(array $data): array
    {
        $tags = [];

        $walk = function ($node) use (&$walk, &$tags) {
            if (!is_array($node)) {
                return;
            }
            if (isset($node['tag']) && is_string($node['tag'])) {
                $clean = $this->normalizeTag($node['tag']);
                if (preg_match('/^#[0289PYLQGRJCUV]{3,}$/', $clean)) {
                    $tags[$clean] = true;
                }
            }
            foreach ($node as $val) {
                if (is_array($val)) {
                    $walk($val);
                }
            }
        };

        $walk($data);

        return array_keys($tags);
    }

    private function updateProgress(string $status, int $progress, string $step): void
    {
        Cache::put("sync_job_{$this->jobId}", [
            'status'   => $status,
            'progress' => $progress,
            'step'     => $step,
        ], now()->addHours(2));
    }

    private function normalizeTag(string $tag): string
    {
        $clean = strtoupper(trim($tag));
        return str_starts_with($clean, '#') ? $clean : '#' . $clean;
    }
}