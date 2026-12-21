<?php

namespace App\Repositories;

use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Collection;

interface SupplierPaymentRepositoryInterface
{
    public function create(array $data): SupplierPayment;

    /** Riwayat pembayaran satu pembelian, dari yang paling awal. */
    public function forPurchase(int $purchaseId): Collection;
}
