<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Gambar produk: dikecilkan dan disimpan sebagai WebP di disk public.
 * Menulis ulang gambar lewat GD juga membuang metadata foto (mis. lokasi GPS).
 */
class ProductImageService
{
    private const MAX_SIDE = 600;

    private const QUALITY = 82;

    public function replace(Product $product, UploadedFile $file): Product
    {
        $path = "products/{$product->id}-".Str::lower(Str::random(12)).'.webp';
        Storage::disk('public')->put($path, $this->toWebp($file));

        $old = $product->image_path;
        $product->update(['image_path' => '/storage/'.$path]);
        $this->deleteFile($product->id, $old);

        return $product;
    }

    public function remove(Product $product): Product
    {
        $old = $product->image_path;
        $product->update(['image_path' => null]);
        $this->deleteFile($product->id, $old);

        return $product;
    }

    /** Hanya berkas unggahan milik produk itu sendiri yang dihapus; URL luar dibiarkan. */
    public function deleteFile(int $productId, ?string $imagePath): void
    {
        if ($imagePath && preg_match("#^/storage/(products/{$productId}-[a-z0-9]+\.webp)$#", $imagePath, $m)) {
            Storage::disk('public')->delete($m[1]);
        }
    }

    private function toWebp(UploadedFile $file): string
    {
        $source = @imagecreatefromstring($file->getContent());
        if (! $source) {
            throw ValidationException::withMessages(['image' => 'Gambar tidak bisa dibaca. Coba simpan ulang sebagai JPG atau PNG.']);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagewebp($target, null, self::QUALITY);

        return ob_get_clean();
    }
}
