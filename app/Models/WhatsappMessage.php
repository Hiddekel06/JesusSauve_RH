<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappMessage extends Model
{
    protected $fillable = [
        'department_id', 'whatsapp_import_id', 'sent_at', 'sender', 'body', 'type', 'media_filename',
        'media_path', 'media_hash', 'media_missing', 'fingerprint', 'is_candidate', 'candidate_reason',
        'suggested_group', 'suggested_witness', 'triage_status', 'testimony_id',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'media_missing' => 'boolean',
            'is_candidate' => 'boolean',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(WhatsappImport::class, 'whatsapp_import_id');
    }

    public function testimony(): BelongsTo
    {
        return $this->belongsTo(Testimony::class);
    }

    public function isAudio(): bool
    {
        return $this->type === 'audio';
    }

    public function reasonLabel(): ?string
    {
        return [
            'announcement' => 'Annonce',
            'announced' => "Suite d'annonce",
            'audio' => 'Vocal',
            'long_text' => 'Texte long',
            'keyword' => 'Mot-clé',
        ][$this->candidate_reason] ?? null;
    }
}
