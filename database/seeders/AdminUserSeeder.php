<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Site;
use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. On récupère les pays nécessaires
        $senegal = Country::where('name', 'Sénégal')->first();
        $canada = Country::where('name', 'Canada')->first();

        // 2. Création de la Maison Mère au Sénégal (Siège)
        $maisonMere = Site::updateOrCreate(
            ['name' => 'Maison Mére'],
            [
                'country_id' => $senegal->id ?? null,
                'is_headquarters' => true,
            ]
        );

        // 3. Création du site Canada
        Site::updateOrCreate(
            ['name' => 'Jesus Sauve Canada'],
            [
                'country_id' => $canada->id ?? null,
                'is_headquarters' => false,
            ]
        );

        // 4. Création/Mise à jour du Super Admin lié à la Maison Mère
        User::updateOrCreate(
            ['email' => 'admin@jesussauve.org'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'site_id' => $maisonMere->id,
                'email_verified_at' => now(),
            ]
        );
    }
}
