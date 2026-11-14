<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\SessionController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:registration')->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::patch('/akun/profil', [ProfileController::class, 'update'])->name('account.profile.update');
    Route::get('/akun/alamat', [AddressController::class, 'edit'])->middleware('role:pembeli')->name('account.address.edit');
    Route::patch('/akun/alamat', [AddressController::class, 'update'])->middleware('role:pembeli')->name('account.address.update');
    Route::get('/akun/password', [PasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/akun/password', [PasswordController::class, 'update'])->name('account.password.update');
    Route::get('/akun/sesi', [SessionController::class, 'index'])->name('account.sessions.index');
    Route::delete('/akun/sesi/lainnya', [SessionController::class, 'destroyOthers'])->name('account.sessions.destroy-others');
    Route::delete('/akun/sesi/{handle}', [SessionController::class, 'destroy'])->where('handle', '[a-f0-9]{64}')->name('account.sessions.destroy');
    Route::get('/akun/profil', [ProfileController::class, 'show'])->name('account.profile.edit');
});
