<?php

namespace App\Jobs;

use App\Models\WhatsappImport;
use App\Services\Testimonies\WhatsApp\ChatImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessWhatsAppImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(public int $importId) {}

    public function handle(ChatImporter $importer): void
    {
        $import = WhatsappImport::find($this->importId);
        if ($import === null || $import->status === 'completed') {
            return;
        }

        // Les erreurs sont enregistrées sur l'import (affichées dans l'application).
        try {
            $importer->run($import);
        } catch (\Throwable) {
            // déjà consigné par ChatImporter
        }
    }
}
