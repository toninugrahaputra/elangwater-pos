# Role dan permission

Sumber kebenaran: `database/seeders/PermissionSeeder.php`. Tabel di bawah dibuat dari database hasil `migrate:fresh --seed`.

## Prinsip

- Pembatasan API dan halaman memakai permission (middleware `permission:...`), bukan role. Role hanyalah kumpulan permission.
- Setiap request lewat middleware `active`: user dengan `is_active = false` ditolak (API 403, halaman diarahkan ke login), walau masih punya sesi atau token lama.
- Atribut `data-permission` di Blade memakai `window.userPermissions` yang diisi server dari `$user->getAllPermissions()`. Itu hanya pengaturan tampilan. Pengaman sebenarnya ada di rute.
- Perilaku API sebelum perubahan ini dipertahankan sebagai default: semua role operasional membaca data master, `admin-toko` boleh memperbarui stok dan membuat mutasi stok, sisanya hanya `superadmin`.

## Pemetaan role

| Role | Keterangan |
|---|---|
| `superadmin` | Semua permission, termasuk manajemen user. |
| `admin-toko` | Baca data master, perbarui stok, buat mutasi stok, POS, hutang dan retur pembelian, ekspor laporan. Tidak boleh menambah, mengubah, atau menghapus data master dan pembelian (sama seperti sebelumnya). |
| `kasir` | POS dan dashboard. Produk, kategori, dan stok hanya dibaca lewat API untuk halaman Kasir, tanpa harga beli; halaman Master Data dan kartu stok tertutup. |
| `gudang` | Role baru untuk petugas gudang: baca produk, kategori, brand, satuan, gudang, stok, dan pembelian; memperbarui stok; membuat mutasi stok; transfer gudang; melihat retur pembelian. |

Catatan keputusan:

- `kasir` tidak membaca supplier maupun kartu stok. `app.js` tetap memuat endpoint itu di setiap halaman, dan halaman sudah tahan terhadap 403.
- Seeder lama memberi `admin-toko` permission `*.create`, `*.edit`, `*.delete` untuk data master, padahal API menolaknya (hanya `superadmin`). Seeder baru menyamakan dengan perilaku API sehingga tombol tidak tampil lalu gagal 403. Bila pemilik ingin `admin-toko` mengelola produk atau pembelian, tambahkan permission-nya di `roleMap()`.
- Seeder memakai `syncPermissions`, jadi menjalankannya ulang mengembalikan role ke default ini. Jangan dijalankan ulang di server yang permission role-nya sudah diubah manual.

## Permission baru

`users.index`, `users.create`, `users.edit`, `users.deactivate`, `reports.export`, `payables.index`, `payables.pay`, `purchase-returns.index`, `purchase-returns.create`, `purchases.edit`, `stock-mutations.edit`, `cash-transactions.edit`, `cash-transactions.delete`.

## Dashboard per role

`GET /api/dashboard` (`reports.view`) mengirim kartu sesuai role, disaring lagi dengan permission tiap kartu. Susunannya ada di `app/Services/DashboardService.php`.

| Role | Isi |
|---|---|
| `superadmin` | Penjualan hari ini dan bulan ini, laba kotor bulan ini, saldo tunai dan bank, hutang supplier, opname menunggu persetujuan, stok menipis |
| `admin-toko` | Penjualan hari ini, saldo tunai dan bank, hutang supplier, pengiriman, PO belum diterima, opname menunggu persetujuan, stok menipis |
| `kasir` | Penjualan sendiri hari ini (total, tunai, nontunai), transaksi terakhirnya, stok menipis |
| `gudang` | Stok menipis, stok habis, PO belum diterima, opname berjalan |

## Tabel permission per role

| Permission | superadmin | admin-toko | kasir | gudang |
|---|---|---|---|---|
| `brands.create` | ya | - | - | - |
| `brands.delete` | ya | - | - | - |
| `brands.edit` | ya | - | - | - |
| `brands.index` | ya | ya | ya | ya |
| `cash-transactions.create` | ya | ya | - | - |
| `cash-transactions.delete` (batalkan) | ya | ya | - | - |
| `cash-transactions.edit` | ya | - | - | - |
| `cash-transactions.index` | ya | ya | - | - |
| `categories.create` | ya | - | - | - |
| `categories.delete` | ya | - | - | - |
| `categories.edit` | ya | - | - | - |
| `categories.index` | ya | ya | ya | ya |
| `customers.create` | ya | - | - | - |
| `customers.delete` | ya | - | - | - |
| `customers.edit` | ya | - | - | - |
| `customers.index` | ya | ya | ya | - |
| `master-data.view` (buka halaman Master Data dan Multi Gudang) | ya | ya | - | ya |
| `payables.index` | ya | ya | - | - |
| `payables.pay` | ya | ya | - | - |
| `pos.access` | ya | ya | ya | - |
| `pos.checkout` | ya | ya | ya | - |
| `product-stocks.create` | ya | - | - | - |
| `product-stocks.delete` | ya | - | - | - |
| `product-stocks.edit` | ya | ya | - | ya |
| `product-stocks.index` | ya | ya | ya | ya |
| `products.create` | ya | - | - | - |
| `products.delete` | ya | - | - | - |
| `products.edit` | ya | - | - | - |
| `products.index` | ya | ya | ya | ya |
| `products.view-cost` (lihat harga beli) | ya | ya | - | ya |
| `products.view-stock` | ya | ya | ya | ya |
| `purchase-returns.create` | ya | ya | - | - |
| `purchase-returns.index` | ya | ya | - | ya |
| `purchases.create` | ya | - | - | - |
| `purchases.delete` | ya | - | - | - |
| `purchases.edit` | ya | - | - | - |
| `purchases.index` | ya | ya | - | ya |
| `purchases.receive` | ya | ya | - | - |
| `reports.analytics` (buka Laporan Analitis) | ya | ya | - | ya |
| `reports.export` | ya | ya | - | - |
| `reports.view` (dashboard) | ya | ya | ya | ya |
| `sales.create` | ya | ya | - | - |
| `sales.delete` | ya | ya | - | - |
| `sales.index` | ya | ya | - | - |
| `settings.view` | ya | ya | - | - |
| `stock-mutations.approve` | ya | ya | - | - |
| `stock-mutations.create` | ya | ya | - | ya |
| `stock-mutations.delete` | ya | - | - | - |
| `stock-mutations.edit` | ya | - | - | - |
| `stock-mutations.index` | ya | ya | - | ya |
| `suppliers.create` | ya | - | - | - |
| `suppliers.delete` | ya | - | - | - |
| `suppliers.edit` | ya | - | - | - |
| `suppliers.index` | ya | ya | - | - |
| `transfers.approve` | ya | ya | - | - |
| `transfers.create` | ya | ya | - | ya |
| `transfers.index` | ya | ya | - | ya |
| `units.create` | ya | - | - | - |
| `units.delete` | ya | - | - | - |
| `units.edit` | ya | - | - | - |
| `units.index` | ya | ya | ya | ya |
| `users.create` | ya | - | - | - |
| `users.deactivate` | ya | - | - | - |
| `users.edit` | ya | - | - | - |
| `users.index` | ya | - | - | - |
| `warehouses.create` | ya | - | - | - |
| `warehouses.delete` | ya | - | - | - |
| `warehouses.edit` | ya | - | - | - |
| `warehouses.index` | ya | ya | ya | ya |

## Halaman web dan permission

| Halaman | Permission |
|---|---|
| `/` (dashboard) | `reports.view` |
| `/laporan` | `reports.analytics` |
| `/master/produk`, `/master/harga` | `master-data.view` |
| `/master/kategori` | `master-data.view` |
| `/master/brand` | `master-data.view` |
| `/master/satuan` | `master-data.view` |
| `/inventori/gudang` | `master-data.view` |
| `/inventori/stok` | `product-stocks.index` |
| `/inventori/masuk`, `/keluar`, `/kartu-stok` | `stock-mutations.index` |
| `/inventori/opname` | `stock-mutations.create` (setujui: `stock-mutations.approve`) |
| `/inventori/transfer` | `transfers.index` |
| `/pelanggan` | `customers.index` |
| `/supplier` | `suppliers.index` |
| `/pembelian/po` | `purchases.index` |
| `/pembelian/retur` | `purchase-returns.index` |
| `/pos` | `pos.access` |
| `/distribusi/do` | `sales.index` |
| `/keuangan/kas`, `/keuangan/tagihan` | `cash-transactions.index` |
| `/keuangan/hutang` | `payables.index` |
| `/sistem` | `settings.view` |

## Manajemen user (API, hanya `superadmin` secara default)

| Metode dan jalur | Permission | Keterangan |
|---|---|---|
| `GET /api/users` | `users.index` | Filter `search`, `role`, `is_active`, paginasi `per_page`. |
| `POST /api/users` | `users.create` | `name`, `email`, `password` (minimal 8), `role`. |
| `GET /api/users/{id}` | `users.index` | |
| `PUT/PATCH /api/users/{id}` | `users.edit` | Nama, email, kata sandi. Role dan status tidak bisa diubah di sini. |
| `PUT /api/users/{id}/role` | `users.edit` | Ganti role. |
| `POST /api/users/{id}/deactivate` | `users.deactivate` | Menandai nonaktif dan mencabut semua token Sanctum. |
| `POST /api/users/{id}/activate` | `users.deactivate` | |

Superadmin aktif terakhir tidak boleh dinonaktifkan atau diturunkan rolenya (422). User tidak dihapus lewat API, hanya dinonaktifkan.

## Ganti kata sandi sendiri (semua akun, tanpa permission)

Setiap user yang login dan aktif boleh mengganti kata sandinya sendiri, apa pun rolenya. Karena itu tidak ada permission khusus; yang menjaga hanya `auth` dan `active`.

- Halaman: `GET /akun/password` (menu profil di navbar, "Ubah Kata Sandi").
- API: `PUT /api/user/password` dengan `current_password`, `password`, `password_confirmation`. Selalu bekerja pada akun yang sedang login; id atau email di body diabaikan. Mengganti kata sandi akun lain tetap lewat `PUT /api/users/{id}` (permission `users.edit`, hanya superadmin).
- Aturan kata sandi baru: 8 sampai 72 karakter, berbeda dari yang sekarang, dan bukan kata sandi umum (`App\Support\PasswordPolicy`).
- Tebakan salah untuk kata sandi saat ini dibatasi 5 per menit per user (balasan 429). Kesalahan validasi bentuk tidak dihitung.
- Setelah berhasil: token API lain dicabut (token yang dipakai tetap hidup), `remember_token` diganti, dan sesi browser lain keluar pada permintaan berikutnya karena rute web memakai `auth.session`. Dicatat di `activity_logs` dengan aksi `password_changed`.

