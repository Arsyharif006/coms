<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;

/**
 * Guard khusus panel pelanggan: melempar ke halaman login pelanggan
 * (bukan login petugas) ketika pengunjung belum masuk.
 */
class EnsureCustomerAuthenticated extends Authenticate
{
    /**
     * @param  array<int, string>  $guards
     * @return mixed
     */
    public function handle($request, Closure $next, ...$guards)
    {
        $this->authenticate($request, $guards ?: ['customer']);

        return $next($request);
    }

    protected function redirectTo(Request $request)
    {
        if ($request->expectsJson()) {
            return null;
        }

        return route('user.login');
    }
}
