<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Kecilkan foto unggahan dan ubah ke WebP. Menulis ulang lewat GD juga membuang metadata (mis. lokasi GPS). */
final class WebpImage
{
    public static function fromUpload(UploadedFile $file, int $maxSide, int $quality, string $field = 'image'): string
    {
        $source = @imagecreatefromstring($file->getContent());
        if (! $source) {
            throw ValidationException::withMessages([$field => 'Gambar tidak bisa dibaca. Coba simpan ulang sebagai JPG atau PNG.']);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagewebp($target, null, $quality);

        return ob_get_clean();
    }
}
