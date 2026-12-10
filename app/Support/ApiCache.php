<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;

/** Cache respons API slide. Dibatalkan otomatis (bump) setiap slide/pengaturan berubah. */
class ApiCache
{
    public static function version(): int
    {
        try { return (int) Cache::get('api.slides.ver', 1); } catch (\Throwable $e) { return 1; }
    }

    public static function bump(): void
    {
        try { Cache::forever('api.slides.ver', self::version() + 1); } catch (\Throwable $e) {}
    }

    public static function key(): string
    {
        return 'api.slides.' . self::version() . '.' . now()->toDateString();
    }
}
