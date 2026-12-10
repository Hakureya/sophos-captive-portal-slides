<?php
namespace App\Models;

use App\Support\ApiCache;
use Illuminate\Database\Eloquent\Model;

class Site extends Model
{
    protected $fillable = ['name', 'slug'];

    protected static function booted(): void
    {
        static::saved(fn () => ApiCache::bump());
        static::deleted(fn () => ApiCache::bump());
    }

    public function slides() { return $this->hasMany(Slide::class); }
}
