<?php

namespace App\Services\Testimonies\Transcription;

use Illuminate\Support\Facades\Process;

/**
 * Appelle scripts/whisper/transcribe.py (faster-whisper). Rien ne sort du serveur.
 */
class WhisperLocalTranscriber implements Transcriber
{
    public function transcribe(string $absolutePath, string $model, ?string $language): TranscriptionResult
    {
        $config = config('testimonies.whisper');

        $command = [
            $config['python'], $config['script'],
            '--input', $absolutePath,
            '--model', $model,
            '--device', $config['device'],
            '--compute-type', $config['compute_type'],
        ];
        if ($language) {
            array_push($command, '--language', $language);
        }

        try {
            $result = Process::timeout($config['timeout'])
                // HF_HUB_DISABLE_XET : le téléchargement "Xet" des modèles se bloque sur certains
                // postes Windows (contrôle d'applications) ; le mode HTTP classique fonctionne.
                ->env(['PYTHONIOENCODING' => 'utf-8', 'PYTHONUTF8' => '1', 'HF_HUB_DISABLE_XET' => '1'])
                ->run($command);
        } catch (\Throwable $e) {
            throw new TranscriptionException(
                "Impossible de lancer Python ({$config['python']}). Vérifiez l'installation (scripts/whisper/README.md). ".$e->getMessage()
            );
        }

        if (! $result->successful()) {
            $error = trim($result->errorOutput()) ?: trim($result->output());
            throw new TranscriptionException('Whisper a échoué : '.mb_substr($error, -1500));
        }

        // La dernière ligne de la sortie standard est le JSON du résultat.
        $lines = array_filter(explode("\n", trim($result->output())));
        $data = json_decode((string) end($lines), true);
        if (! is_array($data) || ! isset($data['text'])) {
            throw new TranscriptionException('Réponse de Whisper illisible : '.mb_substr($result->output(), 0, 500));
        }

        return new TranscriptionResult(
            text: trim($data['text']),
            language: $data['language'] ?? $language,
            duration: isset($data['duration']) ? (float) $data['duration'] : null,
            model: $model,
        );
    }
}
