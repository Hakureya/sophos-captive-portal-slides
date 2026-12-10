<?php
namespace App\Http\Controllers;

use App\Models\Slide;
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

    public function stats(Request $r)
    {
        [$days, $from] = $this->range($r);

        $slides = Slide::withTrashed()->select('slides.*')->orderBy('sort_order')
            ->withSum(['views as range_views' => fn ($q) => $q->where('view_date', '>=', $from)], 'views')
            ->withSum('views as total_views', 'views')
            ->addSelect([
                'range_unique' => DB::table('slide_devices')->selectRaw('count(distinct device)')
                    ->whereColumn('slide_id', 'slides.id')->where('view_date', '>=', $from),
            ])->get();

        $hourRows = DB::table('view_hours')->where('view_date', '>=', $from)->selectRaw('hour, SUM(views) as v')->groupBy('hour')->pluck('v', 'hour');
        $hourly = [];
        for ($h = 0; $h < 24; $h++) $hourly[$h] = (int) ($hourRows[$h] ?? 0);

        return view('stats', [
            'days' => $days, 'daily' => $this->daily($days), 'hourly' => $hourly, 'slides' => $slides,
            'uniqRange' => (int) DB::table('slide_devices')->where('view_date', '>=', $from)->distinct()->count('device'),
        ]);
    }

    public function export(Request $r)
    {
        [$days, $from] = $this->range($r);
        $rows = DB::table('slide_views as v')->join('slides as s', 's.id', '=', 'v.slide_id')
            ->where('v.view_date', '>=', $from)->orderBy('v.view_date')->orderBy('s.title')
            ->select('v.view_date', 's.title', 'v.views')
            ->selectSub(DB::table('slide_devices as d')->selectRaw('count(*)')->whereColumn('d.slide_id', 'v.slide_id')->whereColumn('d.view_date', 'v.view_date'), 'uniq')
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar terbuka rapi di Excel
            fputcsv($out, ['Tanggal', 'Slide', 'Tayangan', 'Perangkat unik']);
            foreach ($rows as $x) fputcsv($out, [$x->view_date, $x->title, $x->views, $x->uniq]);
            fclose($out);
        }, 'statistik-slide-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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
