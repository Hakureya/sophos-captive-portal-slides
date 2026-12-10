<?php
namespace App\Http\Controllers;

use App\Models\Slide;
use App\Support\ApiCache;
use App\Support\Audit;
use App\Support\ImageProcessor;
use Illuminate\Http\Request;

class SlideController extends Controller
{
    private function rules(bool $creating): array
    {
        return [
            'title'      => 'required|string|max:100',
            'image'      => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'start_time' => 'nullable|date_format:H:i|required_with:end_time',
            'end_time'   => 'nullable|date_format:H:i|required_with:start_time',
            'days'       => 'nullable|array',
            'days.*'     => 'integer|between:0,6',
            'duration'   => 'nullable|integer|min:1|max:120',
        ];
    }

    private function payload(Request $r, bool $creating): array
    {
        $d = $r->validate($this->rules($creating));
        $d['is_active'] = $r->boolean('is_active');
        $days = array_values(array_unique(array_map('intval', $d['days'] ?? [])));
        $d['days'] = (count($days) > 0 && count($days) < 7) ? implode(',', $days) : null;
        foreach (['start_time', 'end_time'] as $k) $d[$k] = !empty($d[$k]) ? $d[$k] . ':00' : null;
        unset($d['image']);
        return $d;
    }

    public function index()
    {
        $slides = Slide::orderBy('sort_order')->orderBy('id')->withSum('views as total_views', 'views')->get();
        return view('slides.index', compact('slides'));
    }

    public function create() { return view('slides.form', ['slide' => new Slide(['is_active' => true])]); }

    public function store(Request $r)
    {
        $data = $this->payload($r, true);
        $img = ImageProcessor::store($r->file('image'));
        $slide = Slide::create($data + ['image' => $img['image'], 'thumb' => $img['thumb'], 'sort_order' => (int) Slide::withTrashed()->max('sort_order') + 1]);
        Audit::log('slide_tambah', $slide->title);
        return redirect()->route('slides.index')->with('ok', 'Slide ditambahkan.');
    }

    public function edit(Slide $slide) { return view('slides.form', ['slide' => $slide]); }

    public function update(Request $r, Slide $slide)
    {
        $data = $this->payload($r, false);
        if ($r->hasFile('image')) {
            ImageProcessor::delete($slide->image, $slide->thumb);
            $img = ImageProcessor::store($r->file('image'));
            $data += ['image' => $img['image'], 'thumb' => $img['thumb']];
        }
        $slide->update($data);
        Audit::log('slide_ubah', $slide->title);
        return redirect()->route('slides.index')->with('ok', 'Slide diperbarui.');
    }

    public function toggle(Slide $slide)
    {
        $slide->update(['is_active' => !$slide->is_active]);
        Audit::log($slide->is_active ? 'slide_aktif' : 'slide_nonaktif', $slide->title);
        return back();
    }

    /** Hapus = pindah ke arsip (statistik dan file tetap aman). */
    public function destroy(Slide $slide)
    {
        $slide->delete();
        Audit::log('slide_arsip', $slide->title);
        return back()->with('ok', 'Slide dipindahkan ke arsip.');
    }

    public function reorder(Request $r)
    {
        $ids = $r->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        foreach ($ids as $i => $id) Slide::whereKey($id)->update(['sort_order' => $i + 1]);
        ApiCache::bump();
        Audit::log('slide_urut');
        return response()->json(['ok' => true]);
    }

    /* ---------- Arsip ---------- */
    public function archive()
    {
        $slides = Slide::onlyTrashed()->withSum('views as total_views', 'views')->latest('deleted_at')->get();
        return view('slides.archive', compact('slides'));
    }

    public function restore(int $id)
    {
        $slide = Slide::onlyTrashed()->findOrFail($id);
        $slide->restore();
        Audit::log('slide_pulih', $slide->title);
        return back()->with('ok', 'Slide dipulihkan.');
    }

    public function force(int $id)
    {
        $slide = Slide::onlyTrashed()->findOrFail($id);
        ImageProcessor::delete($slide->image, $slide->thumb);
        $title = $slide->title;
        $slide->forceDelete();
        Audit::log('slide_hapus_permanen', $title);
        return back()->with('ok', 'Slide dihapus permanen beserta statistiknya.');
    }
}
