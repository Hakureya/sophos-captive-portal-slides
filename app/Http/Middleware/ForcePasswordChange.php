<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ForcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->must_change_password && !$request->routeIs('account.*', 'logout')) {
            return redirect()->route('account.edit')->with('err', 'Demi keamanan, ganti password Anda terlebih dahulu.');
        }
        return $next($request);
    }
}
