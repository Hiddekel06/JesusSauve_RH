<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsappImport extends Model
{
    protected $fillable = [
        'department_id', 'user_id', 'original_name', 'archive_path', 'file_hash', 'status',
        'platform', 'stats', 'period_start', 'period_end', 'error', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'stats' => 'array',
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    public function stat(string $key): int
    {
        return (int) ($this->stats[$key] ?? 0);
    }

    public function statusLabel(): string
    {
        return [
            'pending' => 'En attente',
            'processing' => 'En cours',
            'completed' => 'Terminé',
            'failed' => 'Échec',
        ][$this->status] ?? $this->status;
    }
}
