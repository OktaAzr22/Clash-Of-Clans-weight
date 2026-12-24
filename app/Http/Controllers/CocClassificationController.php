<?php

namespace App\Http\Controllers;

use App\Models\CocItemDefinition;
use App\Models\CocSubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CocClassificationController extends Controller
{
    public function index()
    {
        $subCategories = CocSubCategory::withCount('definitions')
            ->orderBy('sort_order')
            ->get();

        $definitions = CocItemDefinition::with('subCategory')
            ->where('category', 'buildings')
            ->orderBy('item_name')
            ->get();

        return view('classifications.index', compact('subCategories', 'definitions'));
    }

    public function storeSubCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_defense' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($validated['name'], '_');
        if (CocSubCategory::where('slug', $slug)->exists()) {
            $slug .= '_' . rand(10, 99);
        }

        CocSubCategory::create([
            'slug' => $slug,
            'name' => $validated['name'],
            'parent_category' => 'buildings',
            'is_defense' => $request->boolean('is_defense'),
            'sort_order' => (CocSubCategory::max('sort_order') ?? 10) + 1,
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', "Kelompok bangunan khusus \"{$validated['name']}\" berhasil dibuat.");
    }

    public function assignDefinitions(Request $request)
    {
        $assignments = $request->input('assignments', []);

        foreach ($assignments as $defId => $subCatId) {
            $normalizedSubCatId = is_numeric($subCatId) && (int) $subCatId > 0
                ? (int) $subCatId
                : null;

            CocItemDefinition::where('id', (int) $defId)->update([
                'coc_sub_category_id' => $normalizedSubCatId,
            ]);
        }

        return back()->with('success', 'Pemetaan klasifikasi bangunan berhasil disimpan.');
    }
}