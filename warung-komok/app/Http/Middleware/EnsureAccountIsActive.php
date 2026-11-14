<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $current = User::query()->find($user->getAuthIdentifier());
        if ($current === null || $current->isLocked() || $request->session()->get('auth.session_version', 0) !== $current->session_version) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan masuk kembali.'], 401);
            }

            return redirect()->route('login')->withErrors(['username' => 'Silakan masuk kembali.']);
        }

        Auth::setUser($current);

        return $next($request);
    }
}
