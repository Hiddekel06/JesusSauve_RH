<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Paramètre saisi dans l'application. La valeur est chiffrée (elle peut contenir des mots de passe). */
class AppSetting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'encrypted'];
    }

    /** @var array<string, string|null>|null */
    private static ?array $cache = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        self::$cache ??= static::all()->pluck('value', 'key')->all();

        $value = self::$cache[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    /** @param array<string, mixed> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }
        self::$cache = null;
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }
}
