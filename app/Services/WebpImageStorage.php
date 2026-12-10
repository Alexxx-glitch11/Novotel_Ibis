<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class WebpImageStorage
{
    public function store(UploadedFile $file, string $directory): string
    {
        $contents = file_get_contents($file->getRealPath());
        $image = is_string($contents) ? @imagecreatefromstring($contents) : false;

        if (! $image instanceof \GdImage) {
            throw new InvalidArgumentException('File unggahan bukan gambar yang dapat dibaca.');
        }

        try {
            imagealphablending($image, false);
            imagesavealpha($image, true);

            ob_start();
            $encoded = imagewebp($image, null, 82);
            $webp = ob_get_clean();

            if (! $encoded || ! is_string($webp) || $webp === '') {
                throw new RuntimeException('Gambar gagal dikonversi ke WebP.');
            }

            $path = trim($directory, '/') . '/' . Str::uuid() . '.webp';
            if (! Storage::disk('public')->put($path, $webp)) {
                throw new RuntimeException('Gambar WebP gagal disimpan.');
            }

            return $path;
        } finally {
            imagedestroy($image);
        }
    }
}
