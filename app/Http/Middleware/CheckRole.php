<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            return redirect('/');
        }

        if (! $request->user()->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort_if($request->is('api/*'), 403);

            return redirect('/login')->with('error', 'Akun Anda telah dinonaktifkan.');
        }

        if (! in_array($request->user()->role, $roles, true)) {
            abort_if($request->is('api/*') || $request->routeIs('dashboard'), 403);

            return redirect('/')->with('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        return $next($request);
    }
}
