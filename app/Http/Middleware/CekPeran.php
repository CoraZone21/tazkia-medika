<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CekPeran
{
    public function handle(Request $request, Closure $next, string ...$peran)
    {
        abort_unless(in_array($request->user()?->peran, $peran, true), 403);

        return $next($request);
    }
}
