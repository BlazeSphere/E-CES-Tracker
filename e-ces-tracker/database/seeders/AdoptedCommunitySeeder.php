<?php

namespace Database\Seeders;

use App\Models\AdoptedCommunity;
use Illuminate\Database\Seeder;

class AdoptedCommunitySeeder extends Seeder
{
    public function run(): void
    {
        $communities = [
            ['code' => 'PCH', 'name' => 'Barangay Pachoca', 'address' => 'Pachoca, Calapan City, Oriental Mindoro'],
            ['code' => 'LAL', 'name' => 'Barangay Lalud', 'address' => 'Lalud, Calapan City, Oriental Mindoro'],
            ['code' => 'CAM', 'name' => 'Barangay Camilmil', 'address' => 'Camilmil, Calapan City, Oriental Mindoro'],
            ['code' => 'GUI', 'name' => 'Barangay Guinobatan', 'address' => 'Guinobatan, Calapan City, Oriental Mindoro'],
            ['code' => 'STN', 'name' => 'Barangay Sto. Niño', 'address' => 'Sto. Niño, Calapan City, Oriental Mindoro'],
            ['code' => 'BAL', 'name' => 'Barangay Balite', 'address' => 'Balite, Calapan City, Oriental Mindoro'],
        ];

        foreach ($communities as $community) {
            AdoptedCommunity::updateOrCreate(['code' => $community['code']], $community);
        }
    }
}
