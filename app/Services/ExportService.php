<?php

namespace App\Services;

use App\Repositories\ExportRepositoryInterface;
use App\Support\CsvExport;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor CSV. Setiap dataset: judul kolom, pemetaan baris, dan nama berkas.
 * Angka uang ditulis dengan titik desimal tanpa pemisah ribuan (mis. 1234567.50).
 */
class ExportService
{
    public const DATASETS = ['products', 'stocks', 'purchases', 'payables', 'purchase-returns', 'sales'];

    private const PURCHASE_STATUS = ['pending' => 'Menunggu', 'completed' => 'Diterima', 'cancelled' => 'Dibatalkan'];
    private const PAYMENT_STATUS = ['unpaid' => 'Belum dibayar', 'partial' => 'Dicicil', 'paid' => 'Lunas'];

    public function __construct(protected ExportRepositoryInterface $repository)
    {
    }

    public function stream(string $dataset, array $filters): StreamedResponse
    {
        [$name, $headers, $rows] = match ($dataset) {
            'products' => ['produk', $this->productHeaders(), $this->map($this->repository->products($filters), $this->productRow(...))],
            'stocks' => ['stok-per-gudang', $this->stockHeaders(), $this->map($this->repository->stocks($filters), $this->stockRow(...))],
            'purchases' => ['pembelian', $this->purchaseHeaders(false), $this->map($this->repository->purchases($filters), fn ($r) => $this->purchaseRow($r, false))],
            'payables' => ['hutang-supplier', $this->purchaseHeaders(true), $this->map($this->repository->payables($filters), fn ($r) => $this->purchaseRow($r, true))],
            'purchase-returns' => ['retur-pembelian', $this->returnHeaders(), $this->map($this->repository->purchaseReturns($filters), $this->returnRow(...))],
            'sales' => ['penjualan', $this->saleHeaders(), $this->map($this->repository->sales($filters), $this->saleRow(...))],
        };

        return CsvExport::stream($name.'-'.now()->format('Ymd-His').'.csv', $headers, $rows);
    }

    private function map(iterable $source, callable $mapper): \Generator
    {
        foreach ($source as $row) {
            yield $mapper($row);
        }
    }

    private function money(mixed $value): string
    {
        return Money::fromCents(Money::toCents($value));
    }

    private function date(mixed $value): string
    {
        return $value ? Carbon::parse($value)->format('Y-m-d') : '';
    }

    private function productHeaders(): array
    {
        return ['SKU', 'Barcode', 'Nama Produk', 'Kategori', 'Brand', 'Satuan', 'Volume', 'Harga Beli', 'Harga Eceran', 'Harga Grosir', 'Harga Agen', 'Stok Minimum', 'Total Stok', 'Status'];
    }

    private function productRow(object $r): array
    {
        return [
            CsvExport::text($r->sku), CsvExport::text($r->barcode), CsvExport::text($r->name), CsvExport::text($r->category), CsvExport::text($r->brand),
            CsvExport::text($r->unit), $r->volume === null ? '' : $this->money($r->volume),
            $this->money($r->purchase_price), $this->money($r->retail_price), $this->money($r->wholesale_price),
            $r->agency_price === null ? '' : $this->money($r->agency_price),
            (int) $r->minimum_stock, (int) $r->total_stock, $r->status === 'active' ? 'Aktif' : 'Nonaktif',
        ];
    }

    private function stockHeaders(): array
    {
        return ['Kode Gudang', 'Gudang', 'SKU', 'Nama Produk', 'Kategori', 'Satuan', 'Qty', 'Stok Minimum', 'Status Stok'];
    }

    private function stockRow(object $r): array
    {
        $qty = (int) $r->quantity;
        $status = $qty <= 0 ? 'Habis' : ($qty <= (int) $r->minimum_stock ? 'Menipis' : 'Aman');

        return [
            CsvExport::text($r->warehouse_code), CsvExport::text($r->warehouse), CsvExport::text($r->sku), CsvExport::text($r->name),
            CsvExport::text($r->category), CsvExport::text($r->unit), $qty, (int) $r->minimum_stock, $status,
        ];
    }

    private function purchaseHeaders(bool $payables): array
    {
        $base = ['No. Faktur', 'Tanggal Pembelian', 'Jatuh Tempo', 'Kode Supplier', 'Supplier', 'Gudang', 'Subtotal', 'Diskon', 'Pajak', 'Total', 'Dibayar', 'Retur', 'Sisa Hutang', 'Status', 'Status Pembayaran'];

        return $payables ? [...$base, 'Terlambat (hari)'] : $base;
    }

    private function purchaseRow(object $r, bool $payables): array
    {
        $total = Money::toCents($r->total);
        $paid = Money::toCents($r->paid_total);
        $returned = Money::toCents($r->returned_total);
        // Hutang hanya ada pada pembelian yang sudah diterima.
        $outstanding = $r->status === 'completed' ? $total - $paid - $returned : 0;

        $row = [
            CsvExport::text($r->invoice_number), $this->date($r->purchase_date), $this->date($r->due_date),
            CsvExport::text($r->supplier_code), CsvExport::text($r->supplier), CsvExport::text($r->warehouse),
            $this->money($r->subtotal), $this->money($r->discount), $this->money($r->tax), $this->money($r->total),
            Money::fromCents($paid), Money::fromCents($returned), Money::fromCents($outstanding),
            self::PURCHASE_STATUS[$r->status] ?? $r->status, self::PAYMENT_STATUS[$r->payment_status] ?? $r->payment_status,
        ];

        if ($payables) {
            $late = $r->due_date && $outstanding > 0 && Carbon::parse($r->due_date)->startOfDay()->lt(today())
                ? (int) Carbon::parse($r->due_date)->startOfDay()->diffInDays(today())
                : 0;
            $row[] = $late;
        }

        return $row;
    }

    private function saleHeaders(): array
    {
        return ['No. Struk', 'Tanggal', 'Kasir', 'Pelanggan', 'Metode Bayar', 'Status', 'SKU', 'Nama Produk', 'Satuan', 'Qty', 'Harga', 'Total Barang', 'Diskon Transaksi (%)', 'Alasan Batal'];
    }

    private function saleRow(object $r): array
    {
        return [
            CsvExport::text($r->invoice_number), $this->date($r->sale_date), CsvExport::text($r->cashier), CsvExport::text($r->customer ?? 'Pelanggan Umum'),
            ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'][$r->payment_method] ?? $r->payment_method,
            $r->status === 'cancelled' ? 'Dibatalkan' : 'Selesai',
            CsvExport::text($r->sku), CsvExport::text($r->product_name), CsvExport::text($r->unit), (int) $r->qty,
            $this->money($r->unit_price), $this->money($r->total), $this->money($r->discount_percent), CsvExport::text($r->cancel_reason),
        ];
    }

    private function returnHeaders(): array
    {
        return ['No. Retur', 'Tanggal Retur', 'No. Faktur', 'Supplier', 'SKU', 'Nama Produk', 'Qty', 'Nilai Retur', 'Keterangan', 'Dicatat Oleh'];
    }

    private function returnRow(object $r): array
    {
        return [
            CsvExport::text($r->return_number), $this->date($r->return_date), CsvExport::text($r->invoice_number), CsvExport::text($r->supplier),
            CsvExport::text($r->sku), CsvExport::text($r->product), (int) $r->qty, $this->money($r->amount),
            CsvExport::text($r->notes), CsvExport::text($r->created_by),
        ];
    }
}
