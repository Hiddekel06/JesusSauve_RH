<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Services\Testimonies\WhatsApp\ChatImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Import d'un export WhatsApp depuis le serveur, sans passer par le navigateur
 * (fichiers trop lourds pour l'upload, rattrapage de l'historique).
 *
 *   php artisan temoignages:import "C:\chemin\export.zip"
 *   php artisan temoignages:import export.zip --department=5
 */
class ImportWhatsAppExport extends Command
{
    protected $signature = 'temoignages:import
        {path : Chemin du .zip (ou .txt) exporté depuis WhatsApp}
        {--department= : ID du département (par défaut : le seul département Médias)}';

    protected $description = 'Importe un export de discussion WhatsApp dans le module Témoignages';

    public function handle(ChatImporter $importer): int
    {
        $path = $this->argument('path');
        if (! is_file($path)) {
            $this->error("Fichier introuvable : {$path}");

            return self::FAILURE;
        }

        $department = $this->resolveDepartment();
        if ($department === null) {
            return self::FAILURE;
        }

        $hash = hash_file('sha256', $path);
        if ($done = $department->whatsappImports()->where('file_hash', $hash)->where('status', 'completed')->first()) {
            $this->warn("Ce fichier exact a déjà été importé le {$done->created_at->format('d/m/Y H:i')} (import #{$done->id}).");

            return self::SUCCESS;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'txt' ? 'txt' : 'zip';
        $import = $department->whatsappImports()->create([
            'original_name' => basename($path),
            'archive_path' => 'pending',
            'file_hash' => $hash,
            'status' => 'pending',
        ]);

        $target = sprintf('%s/%d/imports/%d/export.%s', config('testimonies.root'), $department->id, $import->id, $extension);
        $stream = fopen($path, 'rb');
        Storage::disk(config('testimonies.disk'))->writeStream($target, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        $import->update(['archive_path' => $target]);

        $this->info("Analyse de {$import->original_name}…");

        try {
            $importer->run($import);
        } catch (\Throwable $e) {
            $this->error('Échec : '.$e->getMessage());

            return self::FAILURE;
        }

        $import->refresh();
        $this->table(['Indicateur', 'Valeur'], [
            ['Période', $import->period_start?->format('d/m/Y').' → '.$import->period_end?->format('d/m/Y')],
            ['Plateforme', $import->platform ?? '?'],
            ['Messages lus', $import->stat('messages_total')],
            ['Nouveaux', $import->stat('messages_new')],
            ['Doublons ignorés', $import->stat('duplicates')],
            ['Suggestions de témoignages', $import->stat('candidates')],
            ['Annonces repérées', $import->stat('announcements')],
            ['Médias récupérés / manquants', $import->stat('media_found').' / '.$import->stat('media_missing')],
        ]);
        $this->info('Terminé. Rendez-vous dans Témoignages > Tri.');

        return self::SUCCESS;
    }

    private function resolveDepartment(): ?Department
    {
        if ($id = $this->option('department')) {
            $department = Department::with('type')->find($id);
            if (! $department?->hasFeature(config('testimonies.feature'))) {
                $this->error("Le département #{$id} n'existe pas ou n'a pas le module Témoignages.");

                return null;
            }

            return $department;
        }

        $candidates = Department::with('type')->get()->filter->hasFeature(config('testimonies.feature'));
        if ($candidates->count() !== 1) {
            $this->error($candidates->isEmpty()
                ? 'Aucun département avec le module Témoignages. Lancez : php artisan db:seed --class=MediaDepartmentSeeder'
                : 'Plusieurs départements possibles, précisez --department='.$candidates->pluck('id')->implode('|'));

            return null;
        }

        return $candidates->first();
    }
}
