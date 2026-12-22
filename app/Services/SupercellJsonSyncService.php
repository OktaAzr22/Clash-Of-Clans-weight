<?php

namespace App\Services;

use App\Models\CocAccount;
use App\Models\CocAccountItem;
use App\Models\CocItemDefinition;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SupercellJsonSyncService
{
    public const ALLOWED_CATEGORIES = [
        'buildings',
        'units',
        'siege_machines',
        'heroes',
        'spells',
        'pets',
        'equipment',
        'building_variants',
        'buildings2',
        'traps2',
        'decos2',
        'obstacles2',
        'units2',
        'heroes2',
        'skins2',
        'building_variants2',
        'sceneries2',
    ];

    public const IGNORED_ITEM_CODES = [
        1000093, // Helper Hut (sebelumnya salah terbaca "Super Wizard Tower" di JSON)
    ];

    // Item kategori 'buildings' yang hanya disimpan mulai Town Hall tertentu
    public const MIN_TH_ITEM_CODES = [
        1000015 => 14, // Builder's Hut (baru bisa di-upgrade mulai TH 14)
    ];

    public function syncFromJsonString(string $rawJson): array
    {
        $decoded = json_decode($rawJson, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new InvalidArgumentException('File JSON tidak valid: ' . json_last_error_msg());
        }

        $accountsList = [];
        if (isset($decoded['accounts']) && is_array($decoded['accounts'])) {
            $accountsList = $decoded['accounts'];
        } elseif (isset($decoded['tag'])) {
            $accountsList = [$decoded];
        } elseif (array_is_list($decoded)) {
            $accountsList = $decoded;
        }

        if (count($accountsList) === 0) {
            throw new InvalidArgumentException('Tidak ditemukan daftar akun ("accounts" atau "tag") di dalam file JSON.');
        }

        $summary = [
            'total_in_file' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'not_registered' => 0,
        ];
        $results = [];

        foreach ($accountsList as $accPayload) {
            if (!is_array($accPayload) || empty($accPayload['tag'])) {
                continue;
            }

            $summary['total_in_file']++;
            $tag = CocAccount::normalizeTag((string) $accPayload['tag']);
            $timestamp = isset($accPayload['timestamp']) ? (int) $accPayload['timestamp'] : null;

            $existingAccount = CocAccount::where('tag', $tag)->first();

            if (!$existingAccount) {
                $summary['not_registered']++;
                $results[] = [
                    'tag' => $tag,
                    'account_name' => '-',
                    'status' => 'NOT_REGISTERED',
                    'message' => "Data akun dengan tag {$tag} belum ada di database lokal. Silakan daftarkan akun ini terlebih dahulu, lalu upload ulang file JSON.",
                ];
                continue;
            }

            $normalizedItems = $this->normalizeAccountItems($accPayload);
            $thLevel = $this->extractTownHallLevel($accPayload, $normalizedItems);
            $bhLevel = $this->extractBuilderHallLevel($accPayload, $normalizedItems);

            // Hapus bangunan yang belum memenuhi syarat TH minimum (mis. Builder's Hut di bawah TH 14)
            if ($thLevel !== null) {
                $normalizedItems = array_values(array_filter($normalizedItems, function ($item) use ($thLevel) {
                    $minTh = self::MIN_TH_ITEM_CODES[$item['item_code']] ?? null;
                    if ($minTh !== null && $item['category'] === 'buildings' && $thLevel < $minTh) {
                        return false;
                    }
                    return true;
                }));
            }

            $fingerprintPayload = [
                'th' => $thLevel,
                'bh' => $bhLevel,
                'items' => $normalizedItems,
            ];
            $newHash = hash('sha256', json_encode($fingerprintPayload));

            if ($existingAccount->data_hash !== null && hash_equals($existingAccount->data_hash, $newHash)) {
                $summary['unchanged']++;
                $results[] = [
                    'tag' => $tag,
                    'account_id' => $existingAccount->id,
                    'account_name' => $existingAccount->name,
                    'status' => 'UNCHANGED',
                    'message' => "Data akun {$existingAccount->name} ({$tag}) sudah sesuai dengan data terbaru di database (tidak ada perubahan nilai).",
                ];
                continue;
            }

            DB::transaction(function () use ($existingAccount, $normalizedItems, $thLevel, $bhLevel, $timestamp, $newHash) {
                CocAccountItem::where('coc_account_id', $existingAccount->id)->delete();

                $now = now();
                $rowsToInsert = [];

                foreach ($normalizedItems as $item) {
                    if ($item['category'] === 'buildings' && $item['item_code'] > 0) {
                        CocItemDefinition::firstOrCreate(
                            ['item_code' => $item['item_code']],
                            [
                                'item_name' => $item['item_name'],
                                'category' => 'buildings',
                                'coc_sub_category_id' => null,
                            ]
                        );
                    }

                    $rowsToInsert[] = [
                        'coc_account_id' => $existingAccount->id,
                        'category' => $item['category'],
                        'item_code' => $item['item_code'],
                        'item_name' => $item['item_name'],
                        'total_count' => $item['total_count'],
                        'max_level' => $item['max_level'],
                        'levels_detail' => json_encode($item['levels_detail']),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach (array_chunk($rowsToInsert, 200) as $chunk) {
                    CocAccountItem::insert($chunk);
                }

                $existingAccount->update([
                    'town_hall_level' => $thLevel,
                    'builder_hall_level' => $bhLevel,
                    'source_timestamp' => $timestamp,
                    'data_hash' => $newHash,
                    'last_synced_at' => $now,
                ]);
            });

            app(AccountTierEvaluatorService::class)->evaluateAccount($existingAccount);

            $summary['updated']++;
            $results[] = [
                'tag' => $tag,
                'account_id' => $existingAccount->id,
                'account_name' => $existingAccount->name,
                'status' => 'UPDATED',
                'message' => "Data akun {$existingAccount->name} ({$tag}) berhasil diperbarui & disinkronkan (" . count($normalizedItems) . " jenis item).",
            ];
        }

        return [
            'summary' => $summary,
            'results' => $results,
        ];
    }

    private function normalizeAccountItems(array $accPayload): array
    {
        $normalized = [];
        $knownNames = CocItemDefinition::pluck('item_name', 'item_code')->toArray();

        foreach (self::ALLOWED_CATEGORIES as $category) {
            if (!isset($accPayload[$category]) || !is_array($accPayload[$category])) {
                continue;
            }

            $entries = $accPayload[$category];
            if (count($entries) === 0) {
                continue;
            }

            $first = $entries[0];
            $isNamedFormat = is_array($first) && array_key_exists('name', $first) && array_key_exists('levels', $first);

            if ($isNamedFormat) {
                foreach ($entries as $entry) {
                    $code = (int) ($entry['id'] ?? 0);

                    if (in_array($code, self::IGNORED_ITEM_CODES, true)) {
                        continue;
                    }

                    $levels = is_array($entry['levels'] ?? null) ? $entry['levels'] : [];
                    usort($levels, fn($a, $b) => ($a['lvl'] ?? 0) <=> ($b['lvl'] ?? 0));

                    $maxLvl = null;
                    foreach ($levels as $lv) {
                        if (isset($lv['lvl']) && is_numeric($lv['lvl'])) {
                            $maxLvl = max($maxLvl ?? 0, (int) $lv['lvl']);
                        }
                    }

                    // Untuk 'buildings', jangan ambil label 'name' dari JSON jika ID belum ada di DB
                    // supaya mapping Apps Script yang salah tidak tersimpan permanen ke CocItemDefinition.
                    $itemName = $category === 'buildings'
                        ? ($knownNames[$code] ?? "Item #{$code}")
                        : ($knownNames[$code] ?? $entry['name'] ?? "Item #{$code}");

                    $normalized[] = [
                        'category' => $category,
                        'item_code' => $code,
                        'item_name' => (string) $itemName,
                        'total_count' => (int) ($entry['total_count'] ?? 1),
                        'max_level' => $maxLvl,
                        'levels_detail' => $levels,
                    ];
                }
            } else {
                $grouped = [];
                foreach ($entries as $rawEntry) {
                    if (is_numeric($rawEntry)) {
                        $code = (int) $rawEntry;
                        if (in_array($code, self::IGNORED_ITEM_CODES, true)) {
                            continue;
                        }
                        $grouped[$code]['item_code'] = $code;
                        $grouped[$code]['item_name'] = $knownNames[$code] ?? "Item #{$code}";
                        $grouped[$code]['total_count'] = ($grouped[$code]['total_count'] ?? 0) + 1;
                        $grouped[$code]['levels_detail'][] = ['lvl' => null, 'count' => 1];
                        continue;
                    }

                    if (is_array($rawEntry) && isset($rawEntry['data'])) {
                        $code = (int) $rawEntry['data'];
                        if (in_array($code, self::IGNORED_ITEM_CODES, true)) {
                            continue;
                        }
                        $cnt = isset($rawEntry['cnt']) && $rawEntry['cnt'] > 0 ? (int) $rawEntry['cnt'] : 1;
                        $lvl = isset($rawEntry['lvl']) ? (int) $rawEntry['lvl'] : null;

                        $grouped[$code]['item_code'] = $code;
                        $grouped[$code]['item_name'] = $knownNames[$code] ?? "Item #{$code}";
                        $grouped[$code]['total_count'] = ($grouped[$code]['total_count'] ?? 0) + $cnt;

                        $lvlRow = ['lvl' => $lvl, 'count' => $cnt];
                        if (!empty($rawEntry['timer'])) {
                            $lvlRow['upgrading_timer'] = (int) $rawEntry['timer'];
                        }
                        if (!empty($rawEntry['gear_up'])) {
                            $lvlRow['gear_up'] = true;
                        }
                        $grouped[$code]['levels_detail'][] = $lvlRow;
                    }
                }

                foreach ($grouped as $grp) {
                    $levels = $grp['levels_detail'] ?? [];
                    usort($levels, fn($a, $b) => ($a['lvl'] ?? 0) <=> ($b['lvl'] ?? 0));

                    $maxLvl = null;
                    foreach ($levels as $lv) {
                        if (isset($lv['lvl']) && is_numeric($lv['lvl'])) {
                            $maxLvl = max($maxLvl ?? 0, (int) $lv['lvl']);
                        }
                    }

                    $normalized[] = [
                        'category' => $category,
                        'item_code' => $grp['item_code'],
                        'item_name' => $grp['item_name'],
                        'total_count' => $grp['total_count'],
                        'max_level' => $maxLvl,
                        'levels_detail' => $levels,
                    ];
                }
            }
        }

        usort($normalized, function ($a, $b) {
            return [$a['category'], $a['item_name'], $a['item_code']]
                <=> [$b['category'], $b['item_name'], $b['item_code']];
        });

        return $normalized;
    }

    private function extractTownHallLevel(array $accPayload, array $normalizedItems): ?int
    {
        if (isset($accPayload['town_hall_level']) && is_numeric($accPayload['town_hall_level'])) {
            return (int) $accPayload['town_hall_level'];
        }
        foreach ($normalizedItems as $item) {
            if ($item['category'] === 'buildings' && $item['item_code'] === 1000001) {
                return $item['max_level'];
            }
        }
        return null;
    }

    private function extractBuilderHallLevel(array $accPayload, array $normalizedItems): ?int
    {
        if (isset($accPayload['builder_hall_level']) && is_numeric($accPayload['builder_hall_level'])) {
            return (int) $accPayload['builder_hall_level'];
        }
        foreach ($normalizedItems as $item) {
            if ($item['category'] === 'buildings2' && $item['item_code'] === 1000034) {
                return $item['max_level'];
            }
        }
        return null;
    }
}