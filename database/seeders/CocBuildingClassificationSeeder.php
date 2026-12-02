<?php

namespace Database\Seeders;

use App\Models\CocItemDefinition;
use App\Models\CocSubCategory;
use Illuminate\Database\Seeder;

class CocBuildingClassificationSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            [
                'slug' => 'home_defense',
                'name' => 'Pertahanan Desa Asal',
                'parent_category' => 'buildings',
                'is_defense' => true,
                'sort_order' => 1,
                'description' => 'Seluruh menara dan bangunan pertahanan utama di Home Village.',
                'items' => [
                    1000008 => 'Cannon',
                    1000009 => 'Archer Tower',
                    1000011 => 'Wizard Tower',
                    1000012 => 'Air Defense',
                    1000013 => 'Mortar',
                    1000019 => 'Hidden Tesla',
                    1000021 => 'X-Bow',
                    1000027 => 'Inferno Tower',
                    1000028 => 'Air Sweeper',
                    1000031 => 'Eagle Artillery',
                    1000032 => 'Bomb Tower',
                    1000067 => 'Scattershot',
                    1000072 => 'Spell Tower',
                    1000077 => 'Monolith',
                    1000079 => 'Multi-Archer Tower',
                    1000084 => 'Ricochet Cannon',
                    1000085 => 'Multi-Gear Tower',
                    1000086 => 'Firespitter',
                    1000093 => 'Super Wizard Tower',
                    1000097 => 'Crafted Defense',
                    1000106 => 'Guardian Post',
                ],
            ],
            [
                'slug' => 'home_wall',
                'name' => 'Tembok Desa Asal (Wall)',
                'parent_category' => 'buildings',
                'is_defense' => false,
                'sort_order' => 2,
                'description' => 'Tembok pelindung perimeter Home Village.',
                'items' => [
                    1000010 => 'Wall',
                ],
            ],
            [
                'slug' => 'home_army',
                'name' => 'Bangunan Pasukan & Spell',
                'parent_category' => 'buildings',
                'is_defense' => false,
                'sort_order' => 3,
                'description' => 'Army Camp, Barracks, Spell Factory, dan Workshop.',
                'items' => [
                    1000000 => 'Army Camp',
                    1000006 => 'Barracks',
                    1000020 => 'Spell Factory',
                    1000026 => 'Dark Barracks',
                    1000029 => 'Dark Spell Factory',
                    1000059 => 'Workshop',
                ],
            ],
            [
                'slug' => 'home_resource',
                'name' => 'Bangunan Sumber Daya',
                'parent_category' => 'buildings',
                'is_defense' => false,
                'sort_order' => 4,
                'description' => 'Tambang dan penyimpanan Gold, Elixir, serta Dark Elixir.',
                'items' => [
                    1000002 => 'Elixir Collector',
                    1000003 => 'Elixir Storage',
                    1000004 => 'Gold Mine',
                    1000005 => 'Gold Storage',
                    1000023 => 'Dark Elixir Drill',
                    1000024 => 'Dark Elixir Storage',
                ],
            ],
            [
                'slug' => 'home_utility',
                'name' => 'Bangunan Utama & Utilitas',
                'parent_category' => 'buildings',
                'is_defense' => false,
                'sort_order' => 5,
                'description' => 'Town Hall, Clan Castle, Laboratory, Hero Hall, Pet House, dan Pondok Tukang.',
                'items' => [
                    1000001 => 'Town Hall',
                    1000007 => 'Laboratory',
                    1000014 => 'Clan Castle',
                    1000015 => "Builder's Hut",
                    1000064 => 'B.O.B Control',
                    1000068 => 'Pet House',
                    1000070 => 'Blacksmith',
                    1000071 => 'Hero Hall',
                    1000089 => 'Helper Hut',
                ],
            ],
        ];

        foreach ($groups as $groupData) {
            $subCategory = CocSubCategory::updateOrCreate(
                ['slug' => $groupData['slug']],
                [
                    'name' => $groupData['name'],
                    'parent_category' => $groupData['parent_category'],
                    'is_defense' => $groupData['is_defense'],
                    'sort_order' => $groupData['sort_order'],
                    'description' => $groupData['description'],
                ]
            );

            foreach ($groupData['items'] as $code => $name) {
                CocItemDefinition::updateOrCreate(
                    ['item_code' => $code],
                    [
                        'item_name' => $name,
                        'category' => 'buildings',
                        'coc_sub_category_id' => $subCategory->id,
                    ]
                );
            }
        }
    }
}