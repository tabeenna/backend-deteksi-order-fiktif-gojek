<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecuritySetting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group', 'label', 'description'];

    /**
     * Return all settings as a flat key=>castValue array.
     */
    public static function allAsArray(): array
    {
        return self::all()->mapWithKeys(function ($s) {
            return [$s->key => self::castValue($s->value, $s->type)];
        })->toArray();
    }

    /**
     * Get a single setting value (cast to its type).
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = self::where('key', $key)->first();
        if (!$setting) return $default;
        return self::castValue($setting->value, $setting->type);
    }

    /**
     * Set a single setting value.
     */
    public static function set(string $key, mixed $value): void
    {
        self::where('key', $key)->update(['value' => (string) $value]);
    }

    private static function castValue(string $value, string $type): mixed
    {
        return match ($type) {
            'integer' => (int) $value,
            'float'   => (float) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default   => $value,
        };
    }
}
