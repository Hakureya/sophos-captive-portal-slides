<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function show() { return view('auth.login'); }

    public function login(Request $r)
    {
        $r->validate(['email' => 'required|email', 'password' => 'required']);

        $user = User::where('email', $r->input('email'))->first();
        if (!$user || !Hash::check($r->input('password'), $user->password)) {
            Audit::log('login_gagal', $r->input('email'));
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }
        Auth::login($user, $r->boolean('remember'));
        $r->session()->regenerate();
        Audit::log('login');
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $r)
    {
        Audit::log('logout');
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
