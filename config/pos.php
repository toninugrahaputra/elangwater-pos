<?php

return [
    // Kode gudang yang stoknya dipotong saat kasir menjual.
    'warehouse_code' => env('POS_WAREHOUSE_CODE', 'TOKO'),

    // Tanggal penjualan dan nomor struk mengikuti jam toko (WIB), bukan UTC milik server.
    'timezone' => env('POS_TIMEZONE', 'Asia/Jakarta'),

    // Lebar kertas printer struk dalam milimeter: 58 atau 80.
    'receipt_width_mm' => (int) env('POS_RECEIPT_WIDTH_MM', 80),

    'store_name' => env('POS_STORE_NAME', 'Elang Water'),

    // Tampil di bawah logo struk. Kosongkan untuk menyembunyikannya.
    'store_address' => env('POS_STORE_ADDRESS', 'Jl. Tumenggung Suryo No.76A'),
];
