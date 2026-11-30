<?php

namespace Tests\Feature;

use App\Services\ImageUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public static function formats(): array
    {
        return [['png', IMAGETYPE_PNG], ['jpg', IMAGETYPE_JPEG]];
    }

    #[DataProvider('formats')]
    public function test_real_images_are_reencoded_under_random_private_names(string $extension, int $type): void
    {
        config(['filesystems.default' => 'public']);
        $source = UploadedFile::fake()->image('source.'.$extension, 60, 80)->get();
        $payload = $source.'<?php echo "untrusted-image-trailer"; ?>';
        $upload = UploadedFile::fake()->createWithContent('../../qris.php', $payload);
        $service = app(ImageUpload::class);
        $first = $service->store($upload);
        $second = $service->store($upload);
        $this->assertNotSame($first, $second);
        $this->assertMatchesRegularExpression('/\Aimages\/[a-f0-9]{32}\.(png|jpg)\z/', $first);
        $bytes = Storage::disk('local')->get($first);
        $size = getimagesizefromstring($bytes);
        $this->assertSame([60, 80, $type], array_slice($size, 0, 3));
        $this->assertStringNotContainsString('untrusted-image-trailer', $bytes);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public static function badImages(): array
    {
        return [
            ['script', '<?php echo "not an image"; ?>'],
            ['svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
            ['empty', ''],
            ['gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==')],
            ['pdf', '%PDF-1.4'],
        ];
    }

    #[DataProvider('badImages')]
    public function test_claimed_png_mime_does_not_allow_other_contents(string $label, string $contents): void
    {
        $upload = UploadedFile::fake()->createWithContent($label.'.png', $contents)->mimeType('image/png');
        try {
            app(ImageUpload::class)->store($upload, 'qris_image');
            $this->fail('An invalid image was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('qris_image', $exception->errors());
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_png_header_without_decodable_pixels_is_rejected(): void
    {
        $header = substr(UploadedFile::fake()->image('valid.png')->get(), 0, 33);
        $this->assertNotFalse(getimagesizefromstring($header));
        try {
            app(ImageUpload::class)->store(UploadedFile::fake()->createWithContent('broken.png', $header));
            $this->fail('A corrupt PNG was accepted.');
        } catch (ValidationException) {
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_size_limit_accepts_exactly_two_mebibytes_and_rejects_one_more_byte(): void
    {
        $source = UploadedFile::fake()->image('qris.png', 10, 10)->get();
        $bytes = str_pad($source, 2097152, ' ');
        app(ImageUpload::class)->store(UploadedFile::fake()->createWithContent('qris.png', $bytes));
        $this->assertCount(1, Storage::disk('local')->allFiles());
        try {
            app(ImageUpload::class)->store(UploadedFile::fake()->createWithContent('qris.png', $bytes.' '));
            $this->fail('An oversized image was accepted.');
        } catch (ValidationException) {
            $this->assertCount(1, Storage::disk('local')->allFiles());
        }
    }

    public function test_dimensions_are_checked_before_decoding_and_include_both_sides(): void
    {
        $service = app(ImageUpload::class);
        $service->store(UploadedFile::fake()->image('boundary.png', 2048, 2048));
        foreach ([[2049, 10], [10, 2049]] as [$width, $height]) {
            try {
                $service->store(UploadedFile::fake()->image('too-wide.png', $width, $height));
                $this->fail('An oversized dimension was accepted.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('2048', $exception->getMessage());
            }
        }
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_dimension_limit_can_be_disabled_without_changing_image_dimensions(): void
    {
        $service = app(ImageUpload::class);

        foreach ([[2049, 10], [10, 2049]] as [$width, $height]) {
            $path = $service->store(
                UploadedFile::fake()->image('payment-proof.png', $width, $height),
                'payment_proof',
                enforceDimensionLimit: false,
            );
            $size = getimagesizefromstring(Storage::disk('local')->get($path));

            $this->assertSame([$width, $height], array_slice($size, 0, 2));
        }

        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_png_transparency_survives_normalization(): void
    {
        $image = imagecreatetruecolor(8, 8);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 255, 255, 255, 127));
        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        $path = app(ImageUpload::class)->store(UploadedFile::fake()->createWithContent('transparent.png', $bytes));
        $decoded = imagecreatefromstring(Storage::disk('local')->get($path));
        $this->assertSame(127, imagecolorsforindex($decoded, imagecolorat($decoded, 0, 0))['alpha']);
    }

    public function test_invalid_upload_and_arbitrary_private_paths_are_rejected(): void
    {
        $service = app(ImageUpload::class);
        Storage::disk('local')->put('secret.txt', 'private-secret');
        foreach (['secret.txt', '../secret.txt', '/etc/passwd', 'images/../../secret.txt', 'images/'.str_repeat('a', 32).'.svg'] as $path) {
            $this->assertFalse($service->exists($path));
        }
        $this->assertFalse($service->exists(null));
        $upload = new UploadedFile('/tmp/does-not-exist', 'qris.png', 'image/png', UPLOAD_ERR_INI_SIZE, true);
        $this->expectException(ValidationException::class);
        $service->store($upload);
    }

    public function test_interrupted_storage_write_removes_partial_file(): void
    {
        $disk = Storage::disk('local');
        $proxy = Mockery::mock($disk);
        $proxy->shouldReceive('put')->once()->andReturnUsing(function (string $path) use ($disk): never {
            $disk->put($path, 'partial-image');
            throw new RuntimeException('Interrupted write');
        });
        Storage::shouldReceive('disk')->with('local')->andReturn($proxy);
        try {
            app(ImageUpload::class)->store(UploadedFile::fake()->image('qris.png'));
            $this->fail('An interrupted write was accepted.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Coba lagi', $exception->getMessage());
            $this->assertSame([], $disk->allFiles());
        }
    }
}
