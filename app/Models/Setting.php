<?php
namespace App\Models;

use App\Support\ApiCache;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['key', 'value'];

    const DEFAULTS = [
        'default_duration' => '5',     // detik
        'transition'       => 'fade',  // fade | slide | zoom | none
        'transition_speed' => '700',   // ms
        'bg_color'         => '#000000',
        'company_name'     => '',
        'logo'             => '',      // path di storage/public
    ];

    protected static function booted(): void
    {
        static::saved(fn () => ApiCache::bump());
    }

    public static function values(): array
    {
        return array_merge(self::DEFAULTS, self::query()->pluck('value', 'key')->all());
    }
}
