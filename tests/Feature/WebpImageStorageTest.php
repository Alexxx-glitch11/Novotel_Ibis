<?php

namespace Tests\Feature;

use App\Services\WebpImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class WebpImageStorageTest extends TestCase
{
    public function test_valid_uploaded_image_is_stored_as_webp(): void
    {
        Storage::fake('public');

        foreach (['jpg', 'png', 'webp'] as $extension) {
            $source = imagecreatetruecolor(40, 30);
            ob_start();
            match ($extension) {
                'jpg' => imagejpeg($source),
                'png' => imagepng($source),
                'webp' => imagewebp($source),
            };
            $contents = ob_get_clean();
            imagedestroy($source);

            $path = app(WebpImageStorage::class)->store(
                UploadedFile::fake()->createWithContent("outlet-photo.{$extension}", (string) $contents),
                'outlet-photos',
            );

            $this->assertStringEndsWith('.webp', $path);
            $this->assertSame(IMAGETYPE_WEBP, getimagesizefromstring(Storage::disk('public')->get($path))[2]);
        }
    }

    public function test_invalid_image_bytes_are_rejected_without_creating_a_file(): void
    {
        Storage::fake('public');

        try {
            app(WebpImageStorage::class)->store(
                UploadedFile::fake()->createWithContent('broken.png', 'not an image'),
                'outlet-photos',
            );
            $this->fail('An invalid image should be rejected.');
        } catch (InvalidArgumentException) {
            Storage::disk('public')->assertDirectoryEmpty('outlet-photos');
        }
    }
}
