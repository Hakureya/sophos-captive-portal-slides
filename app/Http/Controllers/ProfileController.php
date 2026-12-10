<?php
namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $r)
    {
        $pending = $r->session()->get('2fa_pending_secret');
        return view('account.edit', [
            'user'    => $r->user(),
            'pending' => $pending,
            'uri'     => $pending ? Totp::uri($pending, $r->user()->email) : null,
        ]);
    }

    public function update(Request $r)
    {
        $u = $r->user();
        $data = $r->validate([
            'name'  => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($u->id)],
        ]);
        $u->update($data);
        Audit::log('profil_ubah');
        return back()->with('ok', 'Profil diperbarui.');
    }

    public function password(Request $r)
    {
        $data = $r->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);
        $u = $r->user();
        $u->password = Hash::make($data['password']);
        $u->must_change_password = false;
        $u->save();
        Audit::log('password_ganti');
        return redirect()->route('dashboard')->with('ok', 'Password berhasil diganti.');
    }
}
