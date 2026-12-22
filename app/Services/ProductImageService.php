<?php

namespace App\Services;

use App\Models\Product;
use App\Support\WebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Gambar produk: dikecilkan dan disimpan sebagai WebP di disk public.
 */
class ProductImageService
{
    private const MAX_SIDE = 600;

    private const QUALITY = 82;

    public function replace(Product $product, UploadedFile $file): Product
    {
        $path = "products/{$product->id}-".Str::lower(Str::random(12)).'.webp';
        Storage::disk('public')->put($path, WebpImage::fromUpload($file, self::MAX_SIDE, self::QUALITY));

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
}
