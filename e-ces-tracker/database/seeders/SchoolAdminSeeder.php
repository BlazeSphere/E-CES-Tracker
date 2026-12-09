<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data: one Admin per school (SIT already has one from DatabaseSeeder).
 * Login: <code>.admin@dwcc.edu.ph, same demo password as the other seeded accounts.
 */
class SchoolAdminSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'SE' => 'Ramon Villanueva',
            'SOE' => 'Liza Mercado',
            'SOA' => 'Carlo Dimaculangan',
            'SAS' => 'Andrea Bautista',
            'SCJE' => 'Joel Macaraeg',
            'SAFA' => 'Patricia Lim',
            'SBHTM' => 'Kristine Ramos',
        ];

        $password = Hash::make('ADMIN123');

        foreach (School::where('code', '!=', 'SIT')->pluck('code') as $code) {
            User::updateOrCreate(
                ['email' => strtolower($code).'.admin@dwcc.edu.ph'],
                [
                    'name' => $names[$code] ?? "{$code} Coordinator",
                    'password' => $password,
                    'role' => User::ROLE_ADMIN,
                    'status' => 'active',
                    'id_number' => "{$code}-001",
                    'department' => $code,
                ]
            );
        }
    }
}
