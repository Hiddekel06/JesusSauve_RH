<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Site;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // On crée un site par défaut si aucun n'existe
        $site = Site::firstOrCreate([
            'name' => 'Siège National',
            'country' => 'Congo',
            'is_headquarters' => true,
        ]);

        User::updateOrCreate(
            ['email' => 'admin@jesussauve.org'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'password' => Hash::make('password'), // Changez ce mot de passe dès la première connexion
                'role' => 'super_admin',
                'site_id' => $site->id,
                'email_verified_at' => now(),
            ]
        );
    }
}
