<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class TwoFactorController extends Controller
{
    /* ---------- Tantangan saat login ---------- */
    public function challenge(Request $r)
    {
        return $this->pending($r) ? view('auth.two-factor') : redirect()->route('login');
    }

    public function verify(Request $r)
    {
        $p = $this->pending($r);
        if (!$p) return redirect()->route('login')->withErrors(['email' => 'Sesi verifikasi berakhir, silakan login ulang.']);

        $key = '2fa|' . $p['id'] . '|' . $r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.']);
        }

        $user = User::find($p['id']);
        $code = trim((string) $r->input('code'));
        if (!$user || !$this->codeValid($user, $code)) {
            RateLimiter::hit($key, 300);
            Audit::log('2fa_gagal', $user?->email);
            return back()->withErrors(['code' => 'Kode tidak valid.']);
        }
        RateLimiter::clear($key);

        $r->session()->forget('2fa');
        Auth::login($user, $p['remember']);
        $r->session()->regenerate();
        Audit::log('login', null, 'dengan 2FA');
        return redirect()->intended(route('dashboard'));
    }

    private function pending(Request $r): ?array
    {
        $p = $r->session()->get('2fa');
        return ($p && time() - $p['at'] < 600) ? $p : null; // berlaku 10 menit
    }

    private function codeValid(User $user, string $code): bool
    {
        $secret = Crypt::decryptString($user->two_factor_secret);
        if (Totp::verify($secret, $code)) return true;

        // kode pemulihan (sekali pakai)
        $hashes = json_decode((string) $user->two_factor_recovery, true) ?: [];
        $norm = Str::lower(str_replace(' ', '', $code));
        foreach ($hashes as $i => $h) {
            if (Hash::check($norm, $h)) {
                unset($hashes[$i]);
                $user->two_factor_recovery = json_encode(array_values($hashes));
                $user->save();
                return true;
            }
        }
        return false;
    }

    /* ---------- Pengaturan di Akun Saya ---------- */
    public function start(Request $r)
    {
        $r->session()->put('2fa_pending_secret', Totp::secret());
        return redirect()->route('account.edit');
    }

    public function confirm(Request $r)
    {
        $secret = $r->session()->get('2fa_pending_secret');
        $r->validate(['code' => 'required']);
        if (!$secret || !Totp::verify($secret, (string) $r->input('code'))) {
            return back()->withErrors(['code' => 'Kode tidak cocok. Periksa jam perangkat Anda lalu coba lagi.']);
        }

        $plain = collect(range(1, 8))->map(fn () => Str::lower(Str::random(4) . '-' . Str::random(4)))->all();
        $u = $r->user();
        $u->two_factor_secret = Crypt::encryptString($secret);
        $u->two_factor_recovery = json_encode(array_map(fn ($c) => Hash::make($c), $plain));
        $u->two_factor_enabled = true;
        $u->save();

        $r->session()->forget('2fa_pending_secret');
        Audit::log('2fa_aktif');
        return redirect()->route('account.edit')->with('ok', '2FA berhasil diaktifkan.')->with('recovery', $plain);
    }

    public function disable(Request $r)
    {
        $r->validate(['current_password' => ['required', 'current_password']]);
        $u = $r->user();
        $u->two_factor_enabled = false;
        $u->two_factor_secret = null;
        $u->two_factor_recovery = null;
        $u->save();
        Audit::log('2fa_nonaktif');
        return redirect()->route('account.edit')->with('ok', '2FA dinonaktifkan.');
    }

    public function cancel(Request $r)
    {
        $r->session()->forget('2fa_pending_secret');
        return redirect()->route('account.edit');
    }
}
