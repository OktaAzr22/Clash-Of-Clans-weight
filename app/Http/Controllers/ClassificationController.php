<?php

namespace App\Http\Controllers;

use App\Models\CocItemDefinition;
use App\Models\CocSubCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassificationController extends Controller
{
    public function index(): View
    {
        $subCategories = CocSubCategory::with(['definitions' => function ($q) {
            $q->orderBy('item_name');
        }])->orderBy('sort_order')->get();

        $unassignedDefinitions = CocItemDefinition::whereNull('coc_sub_category_id')
            ->orderBy('item_name')
            ->get();

        $allDefinitions = CocItemDefinition::with('subCategory')
            ->orderBy('item_name')
            ->get();

        return view('classifications.index', compact(
            'subCategories',
            'unassignedDefinitions',
            'allDefinitions'
        ));
    }

    public function storeSubCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_defense' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:999'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama kelompok bangunan wajib diisi.',
        ]);

        $baseSlug = Str::slug($validated['name'], '_');
        $slug = $baseSlug;
        $counter = 2;
        while (CocSubCategory::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '_' . $counter++;
        }

        CocSubCategory::create([
            'slug' => $slug,
            'name' => $validated['name'],
            'parent_category' => 'buildings',
            'is_defense' => $request->boolean('is_defense'),
            'sort_order' => $validated['sort_order'] ?? 50,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('classifications.index')
            ->with('success', "Kelompok bangunan khusus \"{$validated['name']}\" berhasil dibuat di database.");
    }

    public function assignItem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'definition_id' => ['required', Rule::exists('coc_item_definitions', 'id')],
            'coc_sub_category_id' => ['nullable', Rule::exists('coc_sub_categories', 'id')],
        ]);

        $def = CocItemDefinition::findOrFail($validated['definition_id']);
        $def->update([
            'coc_sub_category_id' => $validated['coc_sub_category_id'] ?: null,
        ]);

        $groupName = $def->fresh('subCategory')->subCategory?->name ?? 'Belum Dikelompokkan';

        return redirect()
            ->route('classifications.index')
            ->with('success', "Bangunan {$def->item_name} berhasil dipindahkan ke kelompok \"{$groupName}\".");
    }
}