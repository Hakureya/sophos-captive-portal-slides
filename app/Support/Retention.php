<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Pemangkasan data yang terus bertambah. Hanya data perangkat unik; jumlah tayangan harian tetap disimpan selamanya. */
class Retention
{
    const DEVICE_DAYS = 90;

    public static function pruneDevices(int $days = self::DEVICE_DAYS): int
    {
        return DB::table('slide_devices')->where('view_date', '<', now()->subDays($days)->toDateString())->delete();
    }

    /** Dipanggil dari API tayangan; berjalan paling banyak sekali per hari, tanpa perlu cron/penjadwal. */
    public static function pruneOncePerDay(): void
    {
        try {
            if (Cache::add('slides.pruned.' . now()->toDateString(), 1, 90000)) {
                self::pruneDevices();
            }
        } catch (\Throwable $e) {
            // pemangkasan tidak boleh mengganggu pencatatan tayangan
        }
    }
}
