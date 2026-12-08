<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the parent categories.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Smartphones',
                'slug' => 'smartphones',
                'description' => 'Réparations de téléphones mobiles et tablettes.',
            ],
            [
                'name' => 'Ordinateurs',
                'slug' => 'ordinateurs',
                'description' => 'Réparations de portables et d\'ordinateurs de bureau.',
            ],
            [
                'name' => 'Consoles',
                'slug' => 'consoles',
                'description' => 'Réparations de consoles de jeux.',
            ],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
