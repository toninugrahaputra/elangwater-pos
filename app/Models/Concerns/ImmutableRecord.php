<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Catatan keuangan dan stok yang tidak boleh diubah atau dihapus setelah dibuat.
 *
 * Alasan: pembayaran dan retur membentuk angka hutang dan stok yang sudah dipakai
 * pihak lain (supplier, laporan, stok gudang). Mengubah atau menghapusnya diam-diam
 * membuat saldo tidak bisa ditelusuri. Koreksi dilakukan dengan catatan baru:
 * retur pembelian untuk barang, atau retur dengan nilai pengganti untuk selisih harga.
 */
trait ImmutableRecord
{
    public static function bootImmutableRecord(): void
    {
        static::updating(function () {
            throw new LogicException(static::immutableMessage('diubah'));
        });

        static::deleting(function () {
            throw new LogicException(static::immutableMessage('dihapus'));
        });
    }

    protected static function immutableMessage(string $action): string
    {
        return class_basename(static::class)." tidak boleh {$action}. Buat catatan koreksi baru (retur pembelian).";
    }
}
