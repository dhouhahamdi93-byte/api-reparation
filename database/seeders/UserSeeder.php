<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the two test accounts.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Compte Un',
            'email' => 'compte1@reparation.test',
        ]);

        User::factory()->create([
            'name' => 'Compte Deux',
            'email' => 'compte2@reparation.test',
        ]);
    }
}
