<?php

namespace App\Services\Testimonies\Transcription;

/**
 * Transforme un fichier audio en texte. L'implémentation par défaut est
 * Whisper en local ; une API externe pourrait la remplacer sans toucher au reste.
 */
interface Transcriber
{
    /**
     * @throws TranscriptionException
     */
    public function transcribe(string $absolutePath, string $model, ?string $language): TranscriptionResult;
}
