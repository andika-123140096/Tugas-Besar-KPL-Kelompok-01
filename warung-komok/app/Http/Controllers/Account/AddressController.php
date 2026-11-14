<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateAddressRequest;
use App\Services\AccountSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AddressController extends Controller
{
    public function edit(Request $request): Response
    {
        Gate::authorize('manageAddress', $request->user());

        return response()->view('account.address', ['user' => $request->user(), 'areas' => config('service_areas.villages')])->header('Cache-Control', 'no-store, private');
    }

    public function update(UpdateAddressRequest $request, AccountSettings $settings): RedirectResponse
    {
        $settings->updateAddress($request->user(), $request->validated());

        return redirect()->route('account.address.edit')->with('status', 'Alamat pengiriman berhasil disimpan.');
    }
}
