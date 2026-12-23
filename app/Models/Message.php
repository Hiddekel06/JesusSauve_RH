<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Message envoyé à un groupe de personnes (notification push, et SMS / email si demandés). */
class Message extends Model
{
    /** Lien interne uniquement (« /pta » ou une adresse de l'application) : jamais vers un autre site. */
    public static function isInternalUrl(?string $url): bool
    {
        if ($url === null || $url === '') {
            return true;
        }
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//') && ! str_contains($url, '\\');
        }
        $host = parse_url($url, PHP_URL_HOST);
        $allowed = array_filter([parse_url((string) config('app.url'), PHP_URL_HOST), request()?->getHost()]);

        return in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) && $host && in_array(strtolower($host), array_map('strtolower', $allowed), true);
    }

    public const SOURCES = [
        'manual' => 'Message',
        'pta_new' => 'Nouvelle activité',
        'pta_reminder' => 'Rappel d\'activité',
    ];

    protected $fillable = [
        'sender_id', 'title', 'body', 'url', 'audience', 'channels', 'source', 'source_key',
        'recipients_count', 'stats', 'status', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'channels' => 'array',
            'stats' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }

    public function usesChannel(string $channel): bool
    {
        return in_array($channel, $this->channels ?? [], true);
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function audienceLabel(): string
    {
        return $this->audience['label'] ?? '—';
    }
}
