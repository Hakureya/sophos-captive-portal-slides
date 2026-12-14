<?php
namespace App\Http\Controllers;

use App\Models\Slide;
use App\Support\StatsReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $data = [
            'total'       => Slide::count(),
            'live'        => Slide::live()->get()->filter->isLiveNow()->count(),
            'viewsToday'  => (int) DB::table('slide_views')->where('view_date', $today)->sum('views'),
            'uniqToday'   => (int) DB::table('slide_devices')->where('view_date', $today)->distinct()->count('device'),
            'views7'      => (int) DB::table('slide_views')->where('view_date', '>=', now()->subDays(6)->toDateString())->sum('views'),
            'daily'       => $this->daily(7),
            'top'         => Slide::withSum('views as total_views', 'views')->orderByDesc('total_views')->take(5)->get(),
        ];
        return view('dashboard', $data);
    }

    private function range(Request $r): array
    {
        $days = in_array((int) $r->query('days'), [7, 30, 90]) ? (int) $r->query('days') : 7;
        return [$days, now()->subDays($days - 1)->toDateString()];
    }

    private function slideRows(string $from)
    {
        return Slide::withTrashed()->select('slides.*')->orderBy('sort_order')
            ->withSum(['views as range_views' => fn ($q) => $q->where('view_date', '>=', $from)], 'views')
            ->withSum('views as total_views', 'views')
            ->addSelect([
                'range_unique' => DB::table('slide_devices')->selectRaw('count(distinct device)')
                    ->whereColumn('slide_id', 'slides.id')->where('view_date', '>=', $from),
            ])->get();
    }

    private function hourly(string $from): array
    {
        $rows = DB::table('view_hours')->where('view_date', '>=', $from)->selectRaw('hour, SUM(views) as v')->groupBy('hour')->pluck('v', 'hour');
        $out = [];
        for ($h = 0; $h < 24; $h++) $out[$h] = (int) ($rows[$h] ?? 0);
        return $out;
    }

    private function uniqueRange(string $from): int
    {
        return (int) DB::table('slide_devices')->where('view_date', '>=', $from)->distinct()->count('device');
    }

    public function stats(Request $r)
    {
        [$days, $from] = $this->range($r);
        return view('stats', [
            'days' => $days, 'daily' => $this->daily($days), 'hourly' => $this->hourly($from),
            'slides' => $this->slideRows($from), 'uniqRange' => $this->uniqueRange($from),
        ]);
    }

    /** Ekspor Excel (.xlsx) berformat tabel: sheet Ringkasan, Harian, dan Per Jam. */
    public function export(Request $r)
    {
        [$days, $from] = $this->range($r);

        if (!class_exists(\ZipArchive::class)) {
            return redirect()->route('stats', ['days' => $days])->with('err', 'Ekstensi PHP "zip" belum aktif, jadi berkas Excel tidak bisa dibuat. Aktifkan extension=zip di php.ini.');
        }

        $slides = $this->slideRows($from)->map(fn ($s) => [
            'title' => $s->title,
            'status' => $s->trashed() ? 'Diarsipkan' : $s->status,
            'views' => (int) ($s->range_views ?? 0),
            'unique' => (int) ($s->range_unique ?? 0),
            'total' => (int) ($s->total_views ?? 0),
        ])->all();

        $daily = DB::table('slide_views as v')->join('slides as s', 's.id', '=', 'v.slide_id')
            ->where('v.view_date', '>=', $from)->orderBy('v.view_date')->orderBy('s.title')
            ->select('v.view_date', 's.title', 'v.views')
            ->selectSub(DB::table('slide_devices as d')->selectRaw('count(*)')->whereColumn('d.slide_id', 'v.slide_id')->whereColumn('d.view_date', 'v.view_date'), 'uniq')
            ->get()->map(fn ($x) => ['date' => substr((string) $x->view_date, 0, 10), 'title' => $x->title, 'views' => (int) $x->views, 'unique' => (int) $x->uniq])->all();

        $path = tempnam(sys_get_temp_dir(), 'stat');
        StatsReport::build($path, [
            'from' => $from, 'to' => now()->toDateString(), 'days' => $days, 'generated' => now()->format('Y-m-d H:i'),
            'views' => array_sum(array_column($slides, 'views')), 'unique' => $this->uniqueRange($from),
        ], $slides, $daily, $this->hourly($from));

        return response()->download($path, 'statistik-slide-' . now()->format('Ymd') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function daily(int $days): array
    {
        $rows = DB::table('slide_views')
            ->where('view_date', '>=', now()->subDays($days - 1)->toDateString())
            ->selectRaw('view_date, SUM(views) as v')->groupBy('view_date')->pluck('v', 'view_date');
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $out[$d] = (int) ($rows[$d] ?? 0);
        }
        return $out;
    }
}
