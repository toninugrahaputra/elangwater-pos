<?php

return [
    // Kode gudang yang stoknya dipotong saat kasir menjual.
    'warehouse_code' => env('POS_WAREHOUSE_CODE', 'TOKO'),

    // Tanggal penjualan dan nomor struk mengikuti jam toko (WIB), bukan UTC milik server.
    'timezone' => env('POS_TIMEZONE', 'Asia/Jakarta'),

    'store_name' => env('POS_STORE_NAME', 'Elang Water'),
];
