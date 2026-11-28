<?php

namespace App\Jobs;

use App\Models\TestimonyAudio;
use App\Models\TestimonySetting;
use App\Services\Testimonies\Transcription\Transcriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class TranscribeTestimonyAudio implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $audioId)
    {
        $this->timeout = (int) config('testimonies.whisper.timeout') + 60;
    }

    public function handle(Transcriber $transcriber): void
    {
        $audio = TestimonyAudio::with('testimony.department')->find($this->audioId);
        if ($audio === null || $audio->testimony === null) {
            return;
        }

        $settings = TestimonySetting::for($audio->testimony->department)->values();
        $audio->update(['transcription_status' => 'processing', 'transcription_error' => null]);

        try {
            $result = $transcriber->transcribe(
                Storage::disk(config('testimonies.disk'))->path($audio->path),
                $settings['whisper_model'],
                $settings['whisper_language'] ?: null,
            );

            $audio->update([
                'transcription_status' => 'done',
                'transcription_raw' => $result->text,
                'transcription_model' => $result->model,
                'transcription_language' => $result->language,
                'duration_seconds' => $result->duration !== null ? (int) round($result->duration) : $audio->duration_seconds,
                'transcribed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $audio->update(['transcription_status' => 'failed', 'transcription_error' => mb_substr($e->getMessage(), 0, 2000)]);
        }
    }
}
