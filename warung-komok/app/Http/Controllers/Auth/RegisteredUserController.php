<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return response()->view('auth.register')->header('Cache-Control', 'no-store, private');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        try {
            $user = new User($request->safe()->only(['full_name', 'username', 'phone', 'password']));
            $user->role = UserRole::Pembeli;
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }

        return redirect()->route('login')->with('status', 'Akun berhasil dibuat. Silakan masuk.');
    }
}
