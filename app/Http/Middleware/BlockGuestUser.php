<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class BlockGuestUser
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Cek apakah user login DAN memiliki role 'guest'
        if (Auth::check() && Auth::user()->hasRole('guest')) {
            // Jika ya, lempar ke halaman home
            return redirect()->route('home');
        }

        return $next($request);
    }
}
