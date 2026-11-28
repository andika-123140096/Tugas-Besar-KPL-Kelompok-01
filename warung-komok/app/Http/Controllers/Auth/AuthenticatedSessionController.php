<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\LoginAudit;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return response()->view('auth.login')->header('Cache-Control', 'no-store, private');
    }

    public function store(LoginRequest $request, LoginAudit $audit): RedirectResponse
    {
        $accepted = Auth::attemptWhen($request->safe()->only(['username', 'password']),
            fn (User $user): bool => ! $user->isLocked());

        if (! $accepted) {
            $audit->record($request);
            throw ValidationException::withMessages(['username' => 'Username atau password tidak sesuai.']);
        }

        $request->session()->regenerate();
        $request->session()->put('auth.session_version', Auth::user()->session_version);
        $request->session()->forget('url.intended');
        $request->session()->put('password_hash_'.Auth::getDefaultDriver(), Auth::guard()->hashPasswordForCookie(Auth::user()->getAuthPassword()));

        $destination = match (Auth::user()->role) {
            UserRole::Pembeli => 'home',
            UserRole::Staf => 'staff.orders.index',
            UserRole::Owner => 'owner.audit.index',
        };

        return redirect()->route($destination);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
