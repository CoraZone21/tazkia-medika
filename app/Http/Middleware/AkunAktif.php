<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun yang dinonaktifkan langsung dikeluarkan, walau sesinya masih berjalan. */
class AkunAktif
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->aktif) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['username' => 'Akun ini sudah dinonaktifkan.']);
        }

        return $next($request);
    }
}
