<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class Role
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, $role): Response
    {
        // Cek apakah user sudah login
        if (!Auth::check()) {
            return redirect('/login');
        }

        // Cek apakah role user sesuai dengan yang diminta (admin/user)
        // Pastikan kolom di database table 'users' bernama 'role'
        if (Auth::user()->role !== $role) {
            // Jika role tidak cocok, lempar error 403 (Forbidden) atau redirect dashboard
            return redirect('/dashboard'); 
        }

        return $next($request);
    }
}