<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocSubCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public const OTHER_CATEGORY_LABELS = [
        'building_variants' => ['label' => 'Varian Bangunan Home Village', 'group' => 'HOME_OTHER'],
        'heroes' => ['label' => 'Heroes (Home Village)', 'group' => 'HEROES'],
        'pets' => ['label' => 'Hero Pets', 'group' => 'HEROES'],
        'equipment' => ['label' => 'Hero Equipment', 'group' => 'HEROES'],
        'units' => ['label' => 'Pasukan (Troops)', 'group' => 'ARMY'],
        'siege_machines' => ['label' => 'Siege Machines', 'group' => 'ARMY'],
        'spells' => ['label' => 'Spells', 'group' => 'ARMY'],
        'buildings2' => ['label' => 'Bangunan Builder Base', 'group' => 'BUILDER'],
        'building_variants2' => ['label' => 'Varian Bangunan Builder Base', 'group' => 'BUILDER'],
        'traps2' => ['label' => 'Jebakan Builder Base (Traps)', 'group' => 'BUILDER'],
        'heroes2' => ['label' => 'Heroes Builder Base', 'group' => 'BUILDER'],
        'units2' => ['label' => 'Pasukan Builder Base', 'group' => 'BUILDER'],
        'decos2' => ['label' => 'Dekorasi Builder Base', 'group' => 'BUILDER'],
        'obstacles2' => ['label' => 'Rintangan Builder Base', 'group' => 'BUILDER'],
        'skins2' => ['label' => 'Skins Builder Base', 'group' => 'BUILDER'],
        'sceneries2' => ['label' => 'Sceneries Builder Base', 'group' => 'BUILDER'],
    ];

    public function index(Request $request): View
    {
        $query = CocAccount::query()->withCount('items');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('tag', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($th = $request->input('th')) {
            $query->where('town_hall_level', (int) $th);
        }

        if ($syncStatus = $request->input('sync_status')) {
            if ($syncStatus === 'synced') {
                $query->whereNotNull('last_synced_at');
            } elseif ($syncStatus === 'pending') {
                $query->whereNull('last_synced_at');
            }
        }

        $accounts = $query->orderByDesc('updated_at')->paginate(15)->withQueryString();

        $stats = [
            'total' => CocAccount::count(),
            'synced' => CocAccount::whereNotNull('last_synced_at')->count(),
            'pending' => CocAccount::whereNull('last_synced_at')->count(),
        ];

        $availableThLevels = CocAccount::whereNotNull('town_hall_level')
            ->distinct()
            ->orderByDesc('town_hall_level')
            ->pluck('town_hall_level');

        return view('accounts.index', compact('accounts', 'stats', 'availableThLevels'));
    }

    public function create(Request $request): View
    {
        $prefillTag = $request->query('tag')
            ? CocAccount::normalizeTag((string) $request->query('tag'))
            : '';

        return view('accounts.create', compact('prefillTag'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'tag' => CocAccount::normalizeTag((string) $request->input('tag')),
        ]);

        $validated = $request->validate([
            'tag' => [
                'required',
                'string',
                'max:20',
                'regex:/^#[A-Z0-9]{3,16}$/',
                Rule::unique('coc_accounts', 'tag'),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'tag.required' => 'Tag akun wajib diisi.',
            'tag.regex' => 'Format tag harus diawali # dan hanya berisi huruf kapital/angka (contoh: #90J8RQPY2).',
            'tag.unique' => 'Tag akun ini sudah terdaftar di database lokal.',
            'name.required' => 'Nama akun wajib diisi.',
        ]);

        $account = CocAccount::create($validated);

        return redirect()
            ->route('accounts.index')
            ->with('success', "Akun {$account->name} ({$account->tag}) berhasil ditambahkan! Sekarang Anda dapat mengunggah file JSON untuk menyinkronkan data desa akun ini.");
    }

    public function show(Request $request, CocAccount $account): View
    {
        $allItems = $account->items()
            ->with('definition.subCategory')
            ->orderBy('item_name')
            ->get();

        $subCategories = CocSubCategory::orderBy('sort_order')->get();

        // Pisahkan bangunan Home Village berdasarkan sub-kategori dari database
        $buildingItems = $allItems->where('category', 'buildings');
        $buildingsBySubCategory = [];

        foreach ($subCategories as $subCat) {
            $matched = $buildingItems->filter(function ($item) use ($subCat) {
                return $item->definition && $item->definition->coc_sub_category_id === $subCat->id;
            })->values();

            if ($matched->isNotEmpty()) {
                $buildingsBySubCategory[] = [
                    'sub_category' => $subCat,
                    'items' => $matched,
                    'total_units' => $matched->sum('total_count'),
                ];
            }
        }

        // Bangunan baru yang belum dimasukkan ke sub-kategori mana pun di DB
        $unclassifiedBuildings = $buildingItems->filter(function ($item) {
            return !$item->definition || $item->definition->coc_sub_category_id === null;
        })->values();

        if ($unclassifiedBuildings->isNotEmpty()) {
            $buildingsBySubCategory[] = [
                'sub_category' => (object) [
                    'slug' => 'unclassified',
                    'name' => 'Bangunan Lainnya (Belum Dikelompokkan di DB)',
                    'is_defense' => false,
                ],
                'items' => $unclassifiedBuildings,
                'total_units' => $unclassifiedBuildings->sum('total_count'),
            ];
        }

        // Kategori non-buildings (heroes, spells, units, equipment, builder base, dll.)
        $otherItemsByCategory = $allItems
            ->where('category', '!=', 'buildings')
            ->groupBy('category');

        $otherCategoryLabels = self::OTHER_CATEGORY_LABELS;
        $initialFilter = (string) $request->query('filter', 'ALL');

        return view('accounts.show', compact(
            'account',
            'allItems',
            'buildingsBySubCategory',
            'otherItemsByCategory',
            'otherCategoryLabels',
            'initialFilter'
        ));
    }

    public function edit(CocAccount $account): View
    {
        return view('accounts.edit', compact('account'));
    }

    public function update(Request $request, CocAccount $account): RedirectResponse
    {
        $request->merge([
            'tag' => CocAccount::normalizeTag((string) $request->input('tag')),
        ]);

        $validated = $request->validate([
            'tag' => [
                'required',
                'string',
                'max:20',
                'regex:/^#[A-Z0-9]{3,16}$/',
                Rule::unique('coc_accounts', 'tag')->ignore($account->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'tag.required' => 'Tag akun wajib diisi.',
            'tag.regex' => 'Format tag harus diawali # dan hanya berisi huruf kapital/angka.',
            'tag.unique' => 'Tag akun ini sudah digunakan oleh akun lain.',
            'name.required' => 'Nama akun wajib diisi.',
        ]);

        if ($account->tag !== $validated['tag']) {
            $validated['data_hash'] = null;
        }

        $account->update($validated);

        return redirect()
            ->route('accounts.show', $account)
            ->with('success', 'Profil & keterangan akun berhasil diperbarui.');
    }

    public function destroy(CocAccount $account): RedirectResponse
    {
        $label = "{$account->name} ({$account->tag})";
        $account->delete();

        return redirect()
            ->route('accounts.index')
            ->with('success', "Akun {$label} beserta seluruh rincian itemnya berhasil dihapus.");
    }
}