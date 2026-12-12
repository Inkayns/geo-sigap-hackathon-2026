<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson() || $request->is('admin/api/*')) {
                return response()->json(['ok' => false, 'message' => 'Sesi administrator tidak aktif. Silakan login terlebih dahulu.'], 401);
            }

            return redirect()->route('admin.login');
        }

        $user = Auth::user();
        if ($user && property_exists($user, 'is_active') && $user->is_active === false) {
            Auth::logout();

            return redirect()->route('admin.login')->withErrors(['email' => 'Akun administrator ini sedang dinonaktifkan.']);
        }

        return $next($request);
    }
}
