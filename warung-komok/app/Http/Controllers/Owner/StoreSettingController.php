<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateStoreSettingRequest;
use App\Models\StoreSetting;
use App\Services\ImageUpload;
use App\Services\StoreSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StoreSettingController extends Controller
{
    public function edit(ImageUpload $images): Response
    {
        Gate::authorize('view', StoreSetting::class);
        $settings = StoreSetting::query()->findOrFail(1);

        return response()->view('owner.settings', ['settings' => $settings, 'hasQris' => $images->exists($settings->qris_image_path)])
            ->header('Cache-Control', 'no-store, private');
    }

    public function update(UpdateStoreSettingRequest $request, StoreSettings $settings): RedirectResponse
    {
        $settings->update($request->user(), (int) $request->validated('shipping_fee'), $request->file('qris_image'), $request->ip());

        return redirect()->route('owner.settings.edit')->with('status', 'Pengaturan warung berhasil disimpan.');
    }

    public function qris(ImageUpload $images): Response
    {
        Gate::authorize('view', StoreSetting::class);
        $path = StoreSetting::query()->findOrFail(1)->qris_image_path;
        abort_unless($images->exists($path), 404);

        return response($images->contents($path), 200, [
            'Content-Type' => str_ends_with($path, '.png') ? 'image/png' : 'image/jpeg',
            'Content-Disposition' => 'inline; filename="qris.'.(str_ends_with($path, '.png') ? 'png' : 'jpg').'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
