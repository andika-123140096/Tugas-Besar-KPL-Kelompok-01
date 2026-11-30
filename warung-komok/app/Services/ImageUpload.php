<?php

namespace App\Services;

use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ImageUpload
{
    public const MAX_BYTES = 2097152;

    public const MAX_DIMENSION = 2048;

    public function store(
        UploadedFile $file,
        string $field = 'image',
        bool $enforceDimensionLimit = false,
    ): string {
        if (! $file->isValid() || $file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([$field => 'Pilih JPEG/PNG maksimal 2 MiB (2.097.152 byte).']);
        }
        $contents = $file->get();
        $size = @getimagesizefromstring($contents);
        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw ValidationException::withMessages([$field => 'Gambar harus berupa JPEG atau PNG yang valid.']);
        }
        if ($size[0] < 1 || $size[1] < 1) {
            throw ValidationException::withMessages([$field => 'Dimensi gambar tidak valid.']);
        }
        if ($enforceDimensionLimit && ($size[0] > self::MAX_DIMENSION || $size[1] > self::MAX_DIMENSION)) {
            throw ValidationException::withMessages([$field => 'Dimensi gambar maksimal 2048 × 2048 piksel.']);
        }
        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            throw ValidationException::withMessages([$field => 'Gambar rusak atau tidak dapat dibaca. Pilih file lain.']);
        }
        ob_start();
        try {
            if ($size[2] === IMAGETYPE_PNG) {
                imagealphablending($image, false);
                imagesavealpha($image, true);
                $encoded = imagepng($image, null, 6);
            } else {
                $encoded = imagejpeg($image, null, 90);
            }
            $normalized = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $encoded || ! is_string($normalized) || $normalized === '') {
            throw new RuntimeException('Gambar belum dapat diproses.');
        }
        $path = 'images/'.bin2hex(random_bytes(16)).($size[2] === IMAGETYPE_PNG ? '.png' : '.jpg');
        try {
            if (! Storage::disk('local')->put($path, $normalized, 'private')) {
                throw new RuntimeException('Gambar belum dapat disimpan.');
            }
        } catch (Throwable $exception) {
            try {
                $this->discard($path);
            } catch (Throwable) {
                Log::error('File unggahan gagal belum dapat dibersihkan.');
            }
            throw new RuntimeException('Gambar belum dapat disimpan. Coba lagi nanti.', previous: $exception);
        }

        return $path;
    }

    public function exists(?string $path): bool
    {
        return $path !== null && $this->isImagePath($path) && Storage::disk('local')->exists($path);
    }

    public function contents(string $path): string
    {
        abort_unless($this->exists($path), 404);
        $contents = Storage::disk('local')->get($path);
        abort_unless(is_string($contents), 404);

        return $contents;
    }

    /** Serve a private stored image inline with fixed safe headers. */
    public function inlineResponse(?string $path, string $baseName, string $cacheControl = 'no-store, private'): Response
    {
        abort_unless($this->exists($path), 404);
        assert($path !== null);
        $ext = str_ends_with($path, '.png') ? 'png' : 'jpg';

        return response($this->contents($path), 200, [
            'Content-Type' => $ext === 'png' ? 'image/png' : 'image/jpeg',
            'Content-Disposition' => 'inline; filename="'.$baseName.'.'.$ext.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $cacheControl,
        ]);
    }

    public function discard(string $path): void
    {
        if ($this->isImagePath($path) && ! Storage::disk('local')->delete($path)) {
            throw new RuntimeException('Gambar sementara belum dapat dibersihkan.');
        }
    }

    private function isImagePath(string $path): bool
    {
        return preg_match('/\Aimages\/[a-f0-9]{32}\.(?:jpg|png)\z/', $path) === 1;
    }
}
