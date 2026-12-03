<?php

namespace App\Services;

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

class StoreSettings
{
    public function __construct(private ImageUpload $images, private AccountAudit $audit) {}

    public function update(User $actor, int $shippingFee, ?UploadedFile $image, ?string $ipAddress): void
    {
        Gate::forUser($actor)->authorize('update', StoreSetting::class);
        if ($shippingFee < 0 || $shippingFee > StoreSetting::MAX_SHIPPING_FEE) {
            throw ValidationException::withMessages(['shipping_fee' => 'Ongkir harus berupa rupiah bulat antara Rp0 dan Rp1.000.000.']);
        }
        $newPath = $image ? $this->images->store($image, 'qris_image', enforceDimensionLimit: true) : null;
        $commitPending = false;
        try {
            DB::transaction(function () use ($actor, $shippingFee, $newPath, $ipAddress, &$commitPending): void {
                $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);
                Gate::forUser($currentActor)->authorize('update', StoreSetting::class);
                $settings = StoreSetting::query()->lockForUpdate()->findOrFail(1);
                $previousFee = $settings->shipping_fee;
                $settings->shipping_fee = $shippingFee;
                if ($newPath !== null) {
                    $settings->qris_image_path = $newPath;
                }
                $settings->save();
                $this->audit->settingsUpdated($currentActor, $previousFee, $shippingFee, $newPath !== null, $ipAddress);
                $commitPending = true;
            });
        } catch (Throwable $exception) {
            if ($newPath !== null && ! $commitPending) {
                $this->images->discard($newPath);
            } elseif ($newPath !== null) {
                // An uncertain commit may already have published the file to a checkout.
                Log::warning('Status commit pengaturan belum dapat dipastikan; file dipertahankan.');
            }
            throw $exception;
        }
    }

    /** @return array{shipping_fee: int, qris_image_path: string} */
    public function snapshotForCheckout(): array
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Snapshot pengaturan harus dibaca dalam transaksi checkout.');
        }
        $settings = StoreSetting::query()->sharedLock()->findOrFail(1);
        if ($settings->shipping_fee < 0 || $settings->shipping_fee > StoreSetting::MAX_SHIPPING_FEE) {
            throw ValidationException::withMessages(['checkout' => 'Pengaturan ongkir tidak valid. Hubungi owner sebelum melanjutkan pesanan.']);
        }
        if (! $this->images->exists($settings->qris_image_path)) {
            throw ValidationException::withMessages(['checkout' => 'QRIS belum tersedia. Hubungi warung sebelum melanjutkan pesanan.']);
        }

        return ['shipping_fee' => $settings->shipping_fee, 'qris_image_path' => $settings->qris_image_path];
    }
}
