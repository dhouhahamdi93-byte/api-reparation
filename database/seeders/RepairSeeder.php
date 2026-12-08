<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Repair;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class RepairSeeder extends Seeder
{
    /**
     * Seed the main repairs and attach tags.
     */
    public function run(): void
    {
        $users = User::all();
        $categories = Category::all();
        $tags = Tag::pluck('id');

        Repair::factory()
            ->count(20)
            ->create([
                'user_id' => fn () => $users->random()->id,
                'category_id' => fn () => $categories->random()->id,
            ])
            ->each(function (Repair $repair) use ($tags): void {
                $repair->tags()->sync($tags->random(2)->all());
            });
    }
}
