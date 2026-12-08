<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!auth()->check()) return redirect()->route('login');
        if (!auth()->user()->is_active) {
            auth()->logout();
            return redirect()->route('login')->with('error', 'Akun nonaktif.');
        }
        if (!auth()->user()->hasRole($roles) && !auth()->user()->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }
        return $next($request);
    }
}
