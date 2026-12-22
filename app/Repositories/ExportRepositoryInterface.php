<?php

namespace App\Repositories;

use Illuminate\Support\LazyCollection;

/**
 * Sumber data ekspor. Semua metode mengembalikan LazyCollection (cursor) agar
 * jutaan baris pun tidak dimuat sekaligus ke memori.
 */
interface ExportRepositoryInterface
{
    public function products(array $filters): LazyCollection;

    public function stocks(array $filters): LazyCollection;

    /** Pembelian beserta total dibayar dan total retur. */
    public function purchases(array $filters): LazyCollection;

    /** Pembelian yang sudah diterima dan belum lunas. */
    public function payables(array $filters): LazyCollection;

    /** Satu baris per barang yang diretur. */
    public function purchaseReturns(array $filters): LazyCollection;

    /** Satu baris per barang yang terjual, termasuk transaksi yang dibatalkan. */
    public function sales(array $filters): LazyCollection;
}
