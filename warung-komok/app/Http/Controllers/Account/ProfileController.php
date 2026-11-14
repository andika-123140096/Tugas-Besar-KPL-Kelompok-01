<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Services\AccountSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        Gate::authorize('view', $request->user());

        return response()->view('account.profile', ['user' => $request->user()])
            ->header('Cache-Control', 'no-store, private');
    }

    public function update(UpdateProfileRequest $request, AccountSettings $settings): RedirectResponse
    {
        $settings->updateProfile($request->user(), $request->validated());

        return redirect()->route('account.profile.edit')->with('status', 'Profil berhasil disimpan.');
    }
}
