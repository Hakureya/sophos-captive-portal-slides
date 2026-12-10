<?php
namespace App\Models;

use App\Support\ApiCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Slide extends Model
{
    use SoftDeletes;

    const BADGES = ['Tayang' => 'b-green', 'Terjadwal' => 'b-blue', 'Di luar jam' => 'b-blue', 'Kedaluwarsa' => 'b-amber', 'Nonaktif' => 'b-gray'];
    const DAYS = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 0 => 'Min'];

    protected $fillable = ['title', 'image', 'thumb', 'sort_order', 'start_date', 'end_date', 'start_time', 'end_time', 'days', 'duration', 'is_active'];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => ApiCache::bump());
        static::deleted(fn () => ApiCache::bump());
        static::restored(fn () => ApiCache::bump());
    }

    public function views() { return $this->hasMany(SlideView::class); }

    /** Filter tanggal + aktif (jam & hari dicek terpisah lewat isLiveNow()). */
    public function scopeLive($q)
    {
        $today = now()->toDateString();
        $q->where('is_active', true)
          ->where(fn ($w) => $w->whereNull('start_date')->orWhere('start_date', '<=', $today))
          ->where(fn ($w) => $w->whereNull('end_date')->orWhere('end_date', '>=', $today));
        return $q;
    }

    /** Cek jam & hari tayang (dihitung di PHP agar akurat terhadap zona waktu aplikasi). */
    public function inWindow($now = null): bool
    {
        $now = $now ?: now();
        if ($this->days !== null && $this->days !== '') {
            if (!in_array($now->dayOfWeek, array_map('intval', explode(',', $this->days)), true)) return false;
        }
        if ($this->start_time && $this->end_time) {
            $c = $now->format('H:i:s'); $s = $this->start_time; $e = $this->end_time;
            return $s <= $e ? ($c >= $s && $c <= $e) : ($c >= $s || $c <= $e); // mendukung lewat tengah malam
        }
        return true;
    }

    public function isLiveNow(): bool
    {
        if (!$this->is_active) return false;
        $t = now()->toDateString();
        if ($this->start_date && $this->start_date->toDateString() > $t) return false;
        if ($this->end_date && $this->end_date->toDateString() < $t) return false;
        return $this->inWindow();
    }

    public function getStatusAttribute(): string
    {
        if (!$this->is_active) return 'Nonaktif';
        $t = now()->toDateString();
        if ($this->start_date && $this->start_date->toDateString() > $t) return 'Terjadwal';
        if ($this->end_date && $this->end_date->toDateString() < $t) return 'Kedaluwarsa';
        return $this->inWindow() ? 'Tayang' : 'Di luar jam';
    }

    public function getBadgeAttribute(): string { return self::BADGES[$this->status] ?? 'b-gray'; }

    /** URL absolut (untuk API) — berdasarkan APP_URL agar konsisten di balik proxy. */
    public function getUrlAttribute(): string { return rtrim(config('app.url'), '/') . '/storage/' . $this->image; }
    /** URL relatif (untuk dashboard). */
    public function getRelUrlAttribute(): string { return '/storage/' . $this->image; }
    public function getThumbUrlAttribute(): string { return '/storage/' . ($this->thumb ?: $this->image); }

    public function getDayListAttribute(): array
    {
        return ($this->days === null || $this->days === '') ? [] : array_map('intval', explode(',', $this->days));
    }
}
