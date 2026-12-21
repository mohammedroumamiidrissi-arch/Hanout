<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public $timestamps = true;

    /** Keys that are safe to expose to the public storefront. */
    public const PUBLIC_KEYS = ['whatsapp_number', 'facebook_url', 'instagram_url'];

    private const CACHE_KEY = 'public_settings';

    /** All public settings as an associative array (cached). */
    public static function publicBag(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $stored = static::whereIn('key', self::PUBLIC_KEYS)->pluck('value', 'key')->all();
            $bag = [];
            foreach (self::PUBLIC_KEYS as $key) {
                $bag[$key] = $stored[$key] ?? null;
            }
            // Until the admin sets one, fall back to the legacy .env number
            // so checkout keeps working with no extra configuration.
            if (empty($bag['whatsapp_number'])) {
                $bag['whatsapp_number'] = env('WHATSAPP_NUMBER') ?: null;
            }
            return $bag;
        });
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }
}
