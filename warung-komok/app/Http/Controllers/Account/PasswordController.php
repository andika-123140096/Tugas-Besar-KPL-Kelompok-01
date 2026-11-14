<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Services\AccountSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class PasswordController extends Controller
{
    public function edit(): Response
    {
        return response()->view('account.password')->header('Cache-Control', 'no-store, private');
    }

    public function update(UpdatePasswordRequest $request, AccountSettings $settings): RedirectResponse
    {
        $settings->changePassword($request->user(), $request->validated('current_password'), $request->validated('password'), $request->ip());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Password berhasil diganti. Silakan masuk kembali.');
    }
}
