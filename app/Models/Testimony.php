<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Testimony extends Model
{
    use SoftDeletes;

    public const STATUS_TO_REVIEW = 'to_review';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'department_id', 'reference', 'received_at', 'posted_by', 'witness_name', 'content',
        'testimony_category_id', 'status', 'source', 'notes', 'created_by', 'validated_by',
        'validated_at', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'validated_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TestimonyCategory::class, 'testimony_category_id');
    }

    public function audios(): HasMany
    {
        return $this->hasMany(TestimonyAudio::class)->orderBy('position');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class)->orderBy('sent_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function statusLabel(): string
    {
        return config('testimonies.statuses.'.$this->status, $this->status);
    }

    /** Texte complet : contenu écrit puis transcriptions (version corrigée en priorité). */
    public function fullText(): string
    {
        $parts = array_filter([$this->content]);
        foreach ($this->audios as $audio) {
            if ($text = $audio->bestTranscription()) {
                $parts[] = $text;
            }
        }

        return trim(implode("\n\n", $parts));
    }

    /**
     * Filtres communs à la liste, à l'export Excel et au téléchargement des audios.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('testimony_category_id', $v))
            ->when($filters['posted_by'] ?? null, fn ($q, $v) => $q->where('posted_by', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('received_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('received_at', '<=', $v))
            ->when($filters['month'] ?? null, function ($q, $v) {
                [$year, $month] = array_map('intval', explode('-', $v.'-1'));
                $q->whereYear('received_at', $year)->whereMonth('received_at', $month);
            })
            ->when(($filters['type'] ?? null) === 'audio', fn ($q) => $q->has('audios'))
            ->when(($filters['type'] ?? null) === 'written', fn ($q) => $q->doesntHave('audios'))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.$term.'%';
                $q->where(function ($q) use ($like) {
                    $q->where('content', 'like', $like)
                        ->orWhere('witness_name', 'like', $like)
                        ->orWhere('posted_by', 'like', $like)
                        ->orWhere('reference', 'like', $like)
                        ->orWhere('notes', 'like', $like)
                        ->orWhereHas('audios', fn ($a) => $a->where(fn ($a) => $a
                            ->where('transcription', 'like', $like)
                            ->orWhere('transcription_raw', 'like', $like)));
                });
            });
    }
}
