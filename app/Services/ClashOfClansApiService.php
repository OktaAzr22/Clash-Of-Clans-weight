<?php

namespace App\Services;

use App\Models\CocAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClashOfClansApiService
{
    private string $baseUrl;
    private ?string $token;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.clash_of_clans.base_url', 'https://api.clashofclans.com/v1'), '/');
        $this->token = config('services.clash_of_clans.token');
    }

    /**
     * Mengambil detail Clan lengkap beserta daftar anggotanya (memberList) berdasarkan Tag Clan.
     */
    public function getClanByTag(string $rawClanTag): array
    {
        $normalizedTag = CocAccount::normalizeTag($rawClanTag);
        if ($normalizedTag === '' || $normalizedTag === '#') {
            throw new RuntimeException('Tag Clan tidak boleh kosong.');
        }

        $encodedTag = rawurlencode($normalizedTag);
        return $this->sendGetRequest("/clans/{$encodedTag}", "Clan {$normalizedTag}");
    }

    /**
     * Mengambil profil pemain (nama, TH, BH, clan saat ini, role, dll.) berdasarkan Tag Pemain.
     */
    public function getPlayerByTag(string $rawPlayerTag): array
    {
        $normalizedTag = CocAccount::normalizeTag($rawPlayerTag);
        if ($normalizedTag === '' || $normalizedTag === '#') {
            throw new RuntimeException('Tag Pemain tidak boleh kosong.');
        }

        $encodedTag = rawurlencode($normalizedTag);
        return $this->sendGetRequest("/players/{$encodedTag}", "Pemain {$normalizedTag}");
    }

    /**
     * Eksekusi HTTP GET ke API resmi Clash of Clans dengan Bearer Token.
     */
    private function sendGetRequest(string $endpoint, string $entityLabel): array
    {
        if (empty($this->token)) {
            throw new RuntimeException(
                'COC_API_TOKEN belum diisi di file .env. Silakan buat API Key di developer.clashofclans.com lalu masukkan ke .env.'
            );
        }

        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->timeout(15)
                ->get($this->baseUrl . $endpoint);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Gagal terhubung ke server API Supercell (periksa koneksi internet Anda): ' . $e->getMessage());
        }

        if ($response->successful()) {
            $data = $response->json();
            if (!is_array($data)) {
                throw new RuntimeException('Respons dari API Supercell tidak valid.');
            }
            return $data;
        }

        $status = $response->status();
        $errorBody = $response->json() ?? [];
        $reason = $errorBody['reason'] ?? '';
        $apiMessage = $errorBody['message'] ?? '';

        if ($status === 404) {
            throw new RuntimeException("{$entityLabel} tidak ditemukan di server Clash of Clans. Pastikan penulisan #TAG sudah benar.");
        }

        if ($status === 403) {
            if (str_contains($reason, 'invalidIp') || str_contains(strtolower($apiMessage), 'ip')) {
                throw new RuntimeException(
                    "Akses ditolak (403 Invalid IP): {$apiMessage}. Perbarui IP Whitelist pada key Anda di developer.clashofclans.com sesuai IP publik laptop saat ini."
                );
            }
            throw new RuntimeException("Akses API ditolak (403): Token tidak valid atau kedaluwarsa. ({$apiMessage})");
        }

        if ($status === 429) {
            throw new RuntimeException('Terlalu banyak permintaan ke API Supercell (429 Rate Limit). Tunggu beberapa detik lalu coba lagi.');
        }

        if ($status === 503) {
            throw new RuntimeException('Server Clash of Clans sedang dalam pemeliharaan (Maintenance 503). Silakan coba beberapa saat lagi.');
        }

        throw new RuntimeException("Error API Supercell (HTTP {$status}): " . ($apiMessage ?: 'Terjadi kesalahan tidak dikenal.'));
    }

    public function getCurrentWarByTag(string $clanTag): array
    {
        $encodedTag = rawurlencode($clanTag);
        $response = \Illuminate\Support\Facades\Http::withToken((string) config('services.clash_of_clans.token'))
            ->acceptJson()
            ->timeout(15)
            ->get("https://api.clashofclans.com/v1/clans/{$encodedTag}/currentwar");

        if ($response->status() === 403) {
            throw new \RuntimeException("War Log clan {$clanTag} bersifat Private di pengaturan CoC.");
        }

        if (!$response->successful()) {
            throw new \RuntimeException("Gagal mengambil data war {$clanTag} (HTTP {$response->status()}).");
        }

        return $response->json() ?? [];
    }

    public function getWarLogByTag(string $clanTag, int $limit = 5): array
    {
        $encodedTag = rawurlencode($clanTag);
        $response = \Illuminate\Support\Facades\Http::withToken((string) config('services.clash_of_clans.token'))
            ->acceptJson()
            ->timeout(15)
            ->get("https://api.clashofclans.com/v1/clans/{$encodedTag}/warlog", [
                'limit' => $limit,
            ]);

        if (!$response->successful()) {
            return [];
        }

        return $response->json('items') ?? [];
    }
}