<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    /**
     * Seed the tags.
     */
    public function run(): void
    {
        $tags = [
            ['name' => 'Urgent', 'slug' => 'urgent'],
            ['name' => 'Garantie', 'slug' => 'garantie'],
            ['name' => 'Diagnostic', 'slug' => 'diagnostic'],
            ['name' => 'Écran', 'slug' => 'ecran'],
            ['name' => 'Batterie', 'slug' => 'batterie'],
        ];

        foreach ($tags as $tag) {
            Tag::firstOrCreate(['slug' => $tag['slug']], $tag);
        }
    }
}
