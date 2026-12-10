<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PortalController extends Controller
{
    private function template(string $base): string
    {
        return str_replace('__BASE__', $base, file_get_contents(resource_path('portal/sophos-portal.html')));
    }

    /** Halaman kode + pratinjau. */
    public function show()
    {
        return view('portal.show', ['code' => $this->template(rtrim(config('app.url'), '/'))]);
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
