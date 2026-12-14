<?php

namespace Database\Seeders;

use App\Models\DepartmentType;
use Illuminate\Database\Seeder;

class DepartmentTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'name' => 'Louange & Adoration',
                'slug' => 'praise-worship',
                'description' => 'Gestion des musiciens, chantres et répertoires.',
                'features' => ['attendance', 'song-list', 'planning'],
            ],
            [
                'name' => 'Accueil & Protocole',
                'slug' => 'ushering',
                'description' => 'Gestion de l\'accueil des fidèles et de l\'ordre.',
                'features' => ['attendance', 'zones-management'],
            ],
            [
                'name' => 'Technique & Média',
                'slug' => 'media-tech',
                'description' => 'Gestion du matériel audio/vidéo et de la diffusion.',
                'features' => ['attendance', 'inventory', 'planning', 'testimonies'],
            ],
            [
                'name' => 'Intercession',
                'slug' => 'intercession',
                'description' => 'Groupes de prière et requêtes.',
                'features' => ['attendance', 'prayer-requests'],
            ],
            [
                'name' => 'Jeunesse',
                'slug' => 'youth',
                'description' => 'Activités et suivi des jeunes.',
                'features' => ['attendance', 'events'],
            ],
            [
                'name' => 'Enfants (Ecodim)',
                'slug' => 'kids',
                'description' => 'École du dimanche et moniteurs.',
                'features' => ['attendance', 'parents-contact'],
            ],
        ];

        foreach ($types as $type) {
            DepartmentType::updateOrCreate(['slug' => $type['slug']], $type);
        }
    }
}
