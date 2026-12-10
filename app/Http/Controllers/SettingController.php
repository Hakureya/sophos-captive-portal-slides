<?php
namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Audit;
use App\Support\ImageProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function edit() { return view('settings', ['s' => Setting::values()]); }

    public function update(Request $r)
    {
        $data = $r->validate([
            'default_duration' => 'required|integer|min:1|max:120',
            'transition'       => 'required|in:fade,slide,zoom,none',
            'transition_speed' => 'required|integer|min:100|max:3000',
            'bg_color'         => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'company_name'     => 'nullable|string|max:80',
            'logo'             => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $current = Setting::values()['logo'];
        $logo = $current;
        if ($r->hasFile('logo')) {
            if ($current) Storage::disk('public')->delete($current);
            $logo = $r->file('logo')->store('brand', 'public');
        } elseif ($r->boolean('remove_logo') && $current) {
            Storage::disk('public')->delete($current);
            $logo = '';
        }

        $save = collect($data)->except('logo')->all();
        $save['company_name'] = (string) ($data['company_name'] ?? '');
        $save['logo'] = (string) $logo;
        foreach ($save as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => (string) $v]);
        }
        Audit::log('pengaturan_ubah');
        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
