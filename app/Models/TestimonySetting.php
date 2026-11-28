<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Réglages du module pour un département. Toute clé absente prend la valeur
 * de config('testimonies.defaults').
 */
class TestimonySetting extends Model
{
    protected $fillable = ['department_id', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public static function for(Department $department): self
    {
        return static::firstOrCreate(['department_id' => $department->id], ['settings' => []]);
    }

    /** @return array<string, mixed> */
    public function values(): array
    {
        return array_replace(config('testimonies.defaults'), $this->settings ?? []);
    }

    public function value(string $key, mixed $default = null): mixed
    {
        return $this->values()[$key] ?? $default;
    }
}
