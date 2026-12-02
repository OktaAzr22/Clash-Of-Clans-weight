<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessSupercellJsonSyncJob;
use App\Models\CocAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CocSyncController extends Controller
{
    public function process(Request $request)
    {
        $request->validate([
            'json_file' => ['required', 'file', 'mimes:json,txt', 'max:20480'],
        ], [
            'json_file.required' => 'Pilih file JSON hasil export terlebih dahulu.',
        ]);

        $file = $request->file('json_file');
        $rawContent = file_get_contents($file->getRealPath());

        // Validasi cepat format JSON sebelum masuk antrean
        if (json_decode($rawContent, true) === null && json_last_error() !== JSON_ERROR_NONE) {
            return response()->json([
                'ok'      => false,
                'message' => 'File tidak valid atau bukan format JSON yang benar.',
            ], 422);
        }

        $jobId = (string) Str::uuid();
        $storagePath = $file->storeAs('sync-jobs', "{$jobId}.json", 'local');

        Cache::put("sync_job_{$jobId}", [
            'status'   => 'queued',
            'progress' => 5,
            'step'     => 'Menyiapkan antrean pemrosesan di belakang layar...',
        ], now()->addHours(2));

        ProcessSupercellJsonSyncJob::dispatch($jobId, $storagePath, $file->getClientOriginalName());

        // Nyalakan queue worker di belakang layar secara otomatis jika belum berjalan
        $this->bootBackgroundWorkerIfNeeded();

        return response()->json([
            'ok'         => true,
            'queued'     => true,
            'job_id'     => $jobId,
            'status_url' => route('sync.status', ['jobId' => $jobId]),
            'message'    => 'File JSON diterima dan sedang diproses di belakang layar...',
        ]);
    }

    public function status(string $jobId)
    {
        $state = Cache::get("sync_job_{$jobId}");

        if (!$state) {
            return response()->json([
                'ok'      => false,
                'status'  => 'missing',
                'message' => 'Sesi pemrosesan tidak ditemukan atau sudah kedaluwarsa.',
            ], 404);
        }

        // Jika masih queued lebih dari beberapa detik, pastikan worker jalan
        if (($state['status'] ?? '') === 'queued') {
            $this->bootBackgroundWorkerIfNeeded();
        }

        return response()->json(array_merge(['ok' => true], $state));
    }

    public function quickRegisterFromApi(Request $request)
    {
        $request->validate([
            'tag' => ['required', 'string', 'max:30'],
        ]);

        $tag = $this->normalizeTag($request->input('tag'));
        $existing = CocAccount::where('tag', $tag)->first();

        if ($existing) {
            return response()->json([
                'ok'      => true,
                'message' => "Akun {$existing->name} ({$tag}) sudah terdaftar.",
                'account' => $existing,
            ]);
        }

        $token = config('services.clash_of_clans.token') ?: env('COC_API_TOKEN');
        if (empty($token)) {
            return response()->json(['ok' => false, 'message' => 'Token CoC API belum diisi di .env.'], 422);
        }

        $response = Http::withToken($token)
            ->timeout(10)
            ->get('https://api.clashofclans.com/v1/players/' . rawurlencode($tag));

        if (!$response->successful()) {
            return response()->json([
                'ok'      => false,
                'message' => "Gagal mengambil data {$tag} dari API (HTTP {$response->status()}).",
            ], 422);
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

        return response()->json([
            'ok'      => true,
            'message' => "Akun {$account->name} ({$tag}) berhasil diambil dari API!",
            'account' => $account,
        ]);
    }

    /**
     * Menjalankan worker antrean di background (Windows/Linux) agar tidak perlu manual di terminal
     */
    private function bootBackgroundWorkerIfNeeded(): void
    {
        if (config('queue.default') !== 'database') {
            return;
        }

        // Hindari spawn worker berulang dalam 6 detik
        if (!Cache::add('coc_sync_worker_lock', true, 6)) {
            return;
        }

        $phpBinary = PHP_BINARY ?: 'php';
        if (PHP_OS_FAMILY === 'Windows' && str_ends_with(strtolower($phpBinary), 'httpd.exe')) {
            $phpBinary = 'php';
        }

        $artisan = base_path('artisan');

        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = sprintf(
                'start /B "" "%s" "%s" queue:work --queue=default --stop-when-empty --tries=1 --timeout=600 > NUL 2>&1',
                $phpBinary,
                $artisan
            );
            @pclose(@popen($cmd, 'r'));
        } else {
            $cmd = sprintf(
                'nohup "%s" "%s" queue:work --queue=default --stop-when-empty --tries=1 --timeout=600 > /dev/null 2>&1 &',
                $phpBinary,
                $artisan
            );
            @exec($cmd);
        }
    }

    private function normalizeTag(string $tag): string
    {
        $clean = strtoupper(trim($tag));
        return str_starts_with($clean, '#') ? $clean : '#' . $clean;
    }
}