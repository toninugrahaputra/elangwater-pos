<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\SaleItem;
use App\Models\StockOpnameItem;
use App\Repositories\ProductRepositoryInterface;
use App\Services\ProductStockService;

class ProductService
{
    protected $productRepository;
    protected $productStockService;
    protected $productImageService;

    public function __construct(ProductRepositoryInterface $productRepository, ProductStockService $productStockService, ProductImageService $productImageService)
    {
        $this->productImageService = $productImageService;
        $this->productRepository = $productRepository;
        $this->productStockService = $productStockService;
    }

    public function all()
    {
        return $this->productRepository->all();
    }

    public function find($id)
    {
        return $this->productRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->productRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->productRepository->update($id, $data);
    }

    public function delete($id)
    {
        $product = $this->productRepository->find($id);
        if (SaleItem::where('product_id', $id)->exists()) {
            throw new BusinessRuleException('Produk tidak dapat dihapus karena sudah pernah terjual. Ubah statusnya menjadi nonaktif.');
        }
        if (StockOpnameItem::where('product_id', $id)->exists()) {
            throw new BusinessRuleException('Produk tidak dapat dihapus karena tercatat di stock opname. Ubah statusnya menjadi nonaktif.');
        }
        $deleted = $this->productRepository->delete($id);
        if ($deleted && $product) {
            $this->productImageService->deleteFile($product->id, $product->image_path);
        }

        return $deleted;
    }

    public function findBySku($sku)
    {
        return $this->productRepository->findBySku($sku);
    }

    public function findByBarcode($barcode)
    {
        return $this->productRepository->findByBarcode($barcode);
    }

    public function getProductStock($productId, $warehouseId)
    {
        return $this->productStockService->getStock($productId, $warehouseId);
    }

    public function updateStock($productId, $warehouseId, $quantity)
    {
        return $this->productStockService->updateStock($productId, $warehouseId, $quantity);
    }

    public function getQuery()
    {
        return $this->productRepository->getQuery();
    }
}