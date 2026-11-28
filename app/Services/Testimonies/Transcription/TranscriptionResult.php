<?php

namespace App\Services\Testimonies\Transcription;

final class TranscriptionResult
{
    public function __construct(
        public string $text,
        public ?string $language,
        public ?float $duration,
        public string $model,
    ) {}
}
