<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestimonyAudio extends Model
{
    protected $table = 'testimony_audios';

    protected $fillable = [
        'testimony_id', 'whatsapp_message_id', 'path', 'original_name', 'mime', 'size', 'hash',
        'duration_seconds', 'position', 'transcription_status', 'transcription_raw', 'transcription',
        'transcription_model', 'transcription_language', 'transcription_error', 'transcribed_at',
    ];

    protected function casts(): array
    {
        return ['transcribed_at' => 'datetime'];
    }

    public function testimony(): BelongsTo
    {
        return $this->belongsTo(Testimony::class);
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(WhatsappMessage::class, 'whatsapp_message_id');
    }

    public function bestTranscription(): ?string
    {
        return $this->transcription ?: $this->transcription_raw;
    }

    public function isEdited(): bool
    {
        return $this->transcription !== null && $this->transcription !== $this->transcription_raw;
    }

    public function durationLabel(): ?string
    {
        if ($this->duration_seconds === null) {
            return null;
        }

        return sprintf('%d:%02d', intdiv($this->duration_seconds, 60), $this->duration_seconds % 60);
    }

    public function statusLabel(): string
    {
        return [
            'pending' => 'En attente',
            'processing' => 'Transcription…',
            'done' => 'Transcrit',
            'failed' => 'Échec',
            'disabled' => 'Désactivée',
        ][$this->transcription_status] ?? $this->transcription_status;
    }
}
