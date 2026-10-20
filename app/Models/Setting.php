<?php

namespace App\Models;

use App\Models\Concerns\HasStandardColumns;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    use HasStandardColumns;

    protected $table = 'config.settings';

    private const CACHE_KEY = 'settings.all';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * All settings, with stored values layered over the defaults in config/inventory.php.
     *
     * @return array<string, mixed>
     */
    public static function allWithDefaults(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => self::query()->pluck('value', 'key')->all());

        return array_merge(config('inventory.settings'), $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::allWithDefaults()[$key] ?? $default;
    }

    /**
     * Persist the given settings and record what changed in the audit trail.
     *
     * @param  array<string, mixed>  $values
     */
    public static function updateMany(array $values): void
    {
        $current = self::allWithDefaults();
        $changed = array_filter($values, fn ($value, $key) => ($current[$key] ?? null) !== $value, ARRAY_FILTER_USE_BOTH);

        if ($changed === []) {
            return;
        }

        foreach ($changed as $key => $value) {
            self::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        AuditLog::record(
            event: 'settings.updated',
            description: 'Updated settings: '.implode(', ', array_keys($changed)),
            oldValues: array_intersect_key($current, $changed),
            newValues: $changed,
        );
    }
}
