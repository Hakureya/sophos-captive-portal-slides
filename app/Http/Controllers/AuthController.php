<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function show() { return view('auth.login'); }

    public function login(Request $r)
    {
        $r->validate(['email' => 'required|email', 'password' => 'required']);

        // Batas percobaan per kombinasi email + IP (bukan hanya IP)
        $key = 'login|' . Str::lower($r->input('email')) . '|' . $r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);
            return back()->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$s} detik."])->onlyInput('email');
        }

        $user = User::where('email', $r->input('email'))->first();
        if (!$user || !Hash::check($r->input('password'), $user->password)) {
            RateLimiter::hit($key, 300);
            Audit::log('login_gagal', $r->input('email'));
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }
        RateLimiter::clear($key);

        if ($user->two_factor_enabled) {
            $r->session()->put('2fa', ['id' => $user->id, 'remember' => $r->boolean('remember'), 'at' => time()]);
            return redirect()->route('2fa.challenge');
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
