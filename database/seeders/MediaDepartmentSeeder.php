<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\DepartmentType;
use App\Models\Site;
use App\Models\TestimonySetting;
use Illuminate\Database\Seeder;

/**
 * Département "Médias" unique pour toute l'église (au siège), porteur du
 * module Témoignages. Idempotent : peut être relancé sans créer de doublon.
 */
class MediaDepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $type = DepartmentType::where('slug', 'media-tech')->first();
        $site = Site::where('name', 'Maison Mére')->first()
            ?? Site::where('is_headquarters', true)->orderBy('id')->first();

        if ($type === null || $site === null) {
            $this->command?->warn('Type "media-tech" ou site siège introuvable : lancez d\'abord DepartmentTypeSeeder et AdminUserSeeder.');

            return;
        }

        $department = Department::firstOrCreate(
            ['name' => 'Médias', 'site_id' => $site->id],
            [
                'description' => 'Département Médias : collecte, transcription et archivage des témoignages.',
                'department_type_id' => $type->id,
            ]
        );

        if ($department->department_type_id !== $type->id) {
            $department->update(['department_type_id' => $type->id]);
        }

        TestimonySetting::for($department);

        if (! $department->testimonyCategories()->exists()) {
            foreach (config('testimonies.default_categories') as $position => $category) {
                $department->testimonyCategories()->create($category + ['position' => $position]);
            }
        }
    }
}
