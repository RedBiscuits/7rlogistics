<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrSetting extends Model
{
    protected $fillable = ['key', 'value', 'description'];

    protected static array $cache = [];

    public static function getFloat(string $key, float $default): float
    {
        if (! array_key_exists($key, self::$cache)) {
            $val = static::where('key', $key)->value('value');
            self::$cache[$key] = $val !== null ? (float) $val : $default;
        }

        return (float) self::$cache[$key];
    }

    public static function clearRuntimeCache(): void
    {
        self::$cache = [];
    }
}
