<?php
namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\Slide;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SiteController extends Controller
{
    public function index() { return view('sites.index', ['sites' => Site::withCount('slides')->orderBy('name')->get()]); }

    public function create() { return view('sites.form', ['site' => new Site()]); }

    public function store(Request $r)
    {
        $d = $this->data($r);
        $site = Site::create($d);
        Audit::log('lokasi_tambah', $site->name);
        return redirect()->route('sites.index')->with('ok', 'Lokasi ditambahkan.');
    }

    public function edit(Site $site) { return view('sites.form', compact('site')); }

    public function update(Request $r, Site $site)
    {
        $site->update($this->data($r, $site));
        Audit::log('lokasi_ubah', $site->name);
        return redirect()->route('sites.index')->with('ok', 'Lokasi diperbarui.');
    }

    public function destroy(Site $site)
    {
        Slide::withTrashed()->where('site_id', $site->id)->update(['site_id' => null]); // jadi "semua lokasi"
        $site->delete();
        Audit::log('lokasi_hapus', $site->name);
        return back()->with('ok', 'Lokasi dihapus. Slide-nya kini tampil di semua lokasi.');
    }

    private function data(Request $r, ?Site $site = null): array
    {
        $d = $r->validate([
            'name' => 'required|string|max:80',
            'slug' => ['nullable', 'regex:/^[a-z0-9-]{1,60}$/', Rule::unique('sites', 'slug')->ignore($site?->id)],
        ]);
        $d['slug'] = $d['slug'] ?? null ?: Str::slug($d['name']);
        if ($d['slug'] === '') $d['slug'] = 'lokasi-' . Str::lower(Str::random(4));
        return $d;
    }
}
