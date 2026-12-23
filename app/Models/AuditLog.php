<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Une ligne du journal d'activité (écrite par App\Services\Audit\Audit). */
class AuditLog extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    protected $fillable = ['event', 'user_id', 'email', 'subject_type', 'subject_id', 'description', 'properties', 'ip', 'user_agent'];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** Purge automatique (php artisan model:prune) au-delà de la durée de conservation. */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(config('audit.retention_days')));
    }

    public static function eventsIn(string $category): array
    {
        return collect(config('audit.events'))->where('category', $category)->keys()->all();
    }

    public function label(): string
    {
        // Les noms d'événement contiennent un point : pas de notation pointée ici.
        return config('audit.events')[$this->event]['label'] ?? $this->event;
    }

    public function tone(): string
    {
        return config('audit.events')[$this->event]['tone'] ?? 'gray';
    }

    public function prop(string $key, $default = null)
    {
        return data_get($this->properties, $key, $default);
    }

    /** « Chrome · Windows », « Safari · iPhone »… à partir du navigateur. */
    public function device(): ?string
    {
        return self::describeAgent($this->user_agent);
    }

    public function isMobile(): bool
    {
        return (bool) preg_match('/Mobile|Android|iPhone|iPad/i', (string) $this->user_agent);
    }

    public static function describeAgent(?string $agent): ?string
    {
        if (! $agent) {
            return null;
        }

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') || str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') || str_contains($agent, 'CriOS') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            (bool) preg_match('/curl|python|wget|bot|spider|Postman|Guzzle|Symfony/i', $agent) => 'Programme automatique',
            default => 'Navigateur',
        };

        $system = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS X') || str_contains($agent, 'Macintosh') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return $system ? "{$browser} · {$system}" : $browser;
    }
}
