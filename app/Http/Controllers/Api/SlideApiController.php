<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Slide;
use App\Support\ApiCache;
use App\Support\Retention;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SlideApiController extends Controller
{
    public function index(Request $r)
    {
        try {
            $payload = Cache::remember(ApiCache::key(), 60, fn () => $this->build());
        } catch (\Throwable $e) {
            $payload = $this->build(); // cache bermasalah: tetap layani dari database
        }

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $etag = '"' . md5($json) . '"';
        $headers = ['Cache-Control' => 'public, max-age=60', 'ETag' => $etag];

        if ($r->header('If-None-Match') === $etag) {
            return response('', 304, $headers);
        }
        return response($json, 200, $headers + ['Content-Type' => 'application/json']);
    }

    private function build(): array
    {
        $s = Setting::values();
        $base = rtrim(config('app.url'), '/');

        $slides = Slide::live()->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn ($x) => $x->isLiveNow())->values()
            ->map(fn ($x) => [
                'id'       => $x->id,
                'title'    => $x->title,
                'image'    => $x->url,
                'duration' => $x->duration ?: (int) $s['default_duration'],
            ])->all();

        return [
            'version'  => 1,
            'brand'    => ['name' => $s['company_name'], 'logo' => $s['logo'] ? $base . '/storage/' . $s['logo'] : null],
            'settings' => [
                'transition'       => $s['transition'],
                'transition_speed' => (int) $s['transition_speed'],
                'image_fit'        => 'contain',
                'bg_color'         => $s['bg_color'],
            ],
            'slides' => $slides,
        ];
    }

    /** Catat tayangan: hanya untuk slide yang memang sedang tayang. */
    public function view(Request $r, Slide $slide)
    {
        if (!$slide->isLiveNow()) return response()->noContent();

        $today = now()->toDateString();
        $row = ['slide_id' => $slide->id, 'view_date' => $today];

        DB::table('slide_views')->insertOrIgnore($row + ['views' => 0]);
        DB::table('slide_views')->where($row)->increment('views');

        $hour = ['view_date' => $today, 'hour' => (int) now()->format('G')];
        DB::table('view_hours')->insertOrIgnore($hour + ['views' => 0]);
        DB::table('view_hours')->where($hour)->increment('views');

        $d = $r->input('d');
        if (is_string($d) && preg_match('/^[A-Za-z0-9]{16,64}$/', $d)) { // id perangkat acak, disimpan sebagai hash
            DB::table('slide_devices')->insertOrIgnore($row + ['device' => sha1($d . config('app.key'))]);
        }
        Retention::pruneOncePerDay();
        return response()->noContent();
    }
}
