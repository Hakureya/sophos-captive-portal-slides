<?php
namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Slide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortalController extends Controller
{
    private function template(string $base): string
    {
        return str_replace('__BASE__', $base, file_get_contents(resource_path('portal/sophos-portal.html')));
    }

    /** Halaman kode + pratinjau. */
    public function show(Request $r)
    {
        return view('portal.show', [
            'code'   => $this->template(rtrim(config('app.url'), '/')),
            'checks' => $this->diagnostics($r),
        ]);
    }

    /** Pemeriksaan penyebab umum "slide tidak tampil di portal". */
    private function diagnostics(Request $r): array
    {
        $rows = [];
        $add = function (string $label, bool $ok, string $detail = '') use (&$rows) { $rows[] = compact('label', 'ok', 'detail'); };

        $app = rtrim(config('app.url'), '/');
        $host = $r->getSchemeAndHttpHost();
        $add('APP_URL sama dengan alamat yang sedang dibuka', $app === $host, "APP_URL: {$app} · dibuka dari: {$host}");
        $add('Folder storage tertaut (php artisan storage:link)', is_link(public_path('storage')) || is_dir(public_path('storage')), public_path('storage'));

        $all = Slide::all();
        $live = $all->filter->isLiveNow();
        $summary = $all->groupBy('status')->map->count()->map(fn ($n, $k) => "$k $n")->implode(', ');
        $add('Ada slide yang sedang tayang', $live->count() > 0, $live->count() . ' tayang dari ' . $all->count() . ' slide' . ($summary ? " ({$summary})" : ''));

        $disk = Storage::disk('public');
        foreach ($live as $s) {
            $ok = $disk->exists($s->image) && $disk->size($s->image) > 0;
            $add('Berkas gambar: ' . $s->title, $ok, $s->image . ($ok ? ' (' . round($disk->size($s->image) / 1024) . ' KB)' : ' — tidak ditemukan atau kosong'));
        }

        $logo = Setting::values()['logo'];
        if ($logo) $add('Berkas logo', $disk->exists($logo), $logo);

        $add('Ekstensi PHP gd (olah gambar)', extension_loaded('gd'));
        $add('Dukungan WebP pada GD', function_exists('imagewebp'), function_exists('imagewebp') ? '' : 'tidak ada — gambar akan disimpan sebagai JPEG');
        $add('Ekstensi PHP zip (ekspor Excel)', class_exists(\ZipArchive::class));
        $add('Zona waktu aplikasi', true, config('app.timezone') . ' · sekarang ' . now()->format('Y-m-d H:i') . ' (jadwal tayang mengikuti jam ini)');

        return $rows;
    }

    /** Isi iframe pratinjau (memakai host yang sedang dibuka agar selalu terhubung ke server ini). */
    public function frame(Request $r)
    {
        $html = str_replace('{url}', '#', $this->template($r->getSchemeAndHttpHost()));

        // Simulasi form login Sophos agar langkah 2 bisa dilihat
        $demo = <<<'JS'
<script>
(function(){var b=document.getElementById('__loginbox');
b.innerHTML='<form onsubmit="return false"><label>Username</label><input type="text"><label>Password</label><input type="password"><input type="submit" value="Login"><a href="#">Bantuan</a></form>';
})();
</script>
JS;
        if ($r->query('step') === '2') {
            $demo .= "<script>window.addEventListener('load',function(){setTimeout(function(){var a=document.getElementById('ack');a.checked=true;a.dispatchEvent(new Event('change'));document.getElementById('go').click();},300);});</script>";
        }
        $html = str_replace('</body>', $demo . '</body>', $html);

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function download()
    {
        return response($this->template(rtrim(config('app.url'), '/')))
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="sophos-portal.html"');
    }
}
