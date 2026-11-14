<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\PasswordRecovery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ResetPasswordController extends Controller
{
    public function edit(string $token, PasswordRecovery $recovery): Response
    {
        return $recovery->usableToken($token) === null
            ? response()->view('auth.reset-invalid', [], 410)
            : response()->view('auth.reset-password', ['token' => $token]);
    }

    public function update(ResetPasswordRequest $request, string $token, PasswordRecovery $recovery): Response|RedirectResponse
    {
        try {
            $target = $recovery->consume($token, $request->validated('password'), $request->ip());
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return response()->view('auth.reset-invalid', [], 422);
        }
        if ($request->user() === null || $request->user()->is($target)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Password berhasil ditetapkan. Silakan masuk dengan password baru.');
        }

        return redirect()->route('account.profile.edit')->with('status', 'Password akun '.$target->username.' berhasil ditetapkan.');
    }
}
