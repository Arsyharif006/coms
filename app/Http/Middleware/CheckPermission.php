<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    public function handle(Request $request, Closure $next, $permission)
    {
        if (!auth()->check()) return redirect()->route('login');
        if (auth()->user()->isAdmin()) return $next($request);
        if (!auth()->user()->hasPermission($permission)) {
            abort(403, 'Anda tidak memiliki permission: ' . $permission);
        }
        return $next($request);
    }
}
