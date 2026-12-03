<?php

namespace Database\Seeders;

use App\Models\Weapon;
use Illuminate\Database\Seeder;

class WeaponsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $weapons = ['Katana', 'Hammer', 'Desert Eagle', 'AK-47'];
        foreach ($weapons as $weapon) {
            Weapon::firstOrCreate(['name' => $weapon])
                ->forceFill(['is_official' => true])
                ->save();
        }
    }
}
