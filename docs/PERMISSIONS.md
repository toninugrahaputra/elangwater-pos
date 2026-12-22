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
| `kasir` | Baca data master (sama seperti sebelumnya, karena rute lama mengizinkannya), POS, laporan ringkas. |
| `gudang` | Role baru untuk petugas gudang: baca produk, kategori, brand, satuan, gudang, stok, dan pembelian; memperbarui stok; membuat mutasi stok; transfer gudang; melihat retur pembelian. |

Catatan keputusan:

- `kasir` tetap boleh membaca pembelian, supplier, dan kas lewat API karena rute lama (`role:superadmin|admin-toko|kasir`) mengizinkannya, dan `app.js` memuat endpoint itu di setiap halaman. Disarankan ditinjau: cukup hapus permission `suppliers.index`, `purchases.index`, `cash-transactions.index`, dan `stock-mutations.index` dari role `kasir` di seeder, karena halaman sudah tahan terhadap 403.
- Seeder lama memberi `admin-toko` permission `*.create`, `*.edit`, `*.delete` untuk data master, padahal API menolaknya (hanya `superadmin`). Seeder baru menyamakan dengan perilaku API sehingga tombol tidak tampil lalu gagal 403. Bila pemilik ingin `admin-toko` mengelola produk atau pembelian, tambahkan permission-nya di `roleMap()`.
- Seeder memakai `syncPermissions`, jadi menjalankannya ulang mengembalikan role ke default ini. Jangan dijalankan ulang di server yang permission role-nya sudah diubah manual.

## Permission baru

`users.index`, `users.create`, `users.edit`, `users.deactivate`, `reports.export`, `payables.index`, `payables.pay`, `purchase-returns.index`, `purchase-returns.create`, `purchases.edit`, `stock-mutations.edit`, `cash-transactions.edit`, `cash-transactions.delete`.

## Tabel permission per role

| Permission | superadmin | admin-toko | kasir | gudang |
|---|---|---|---|---|
| `brands.create` | ya | - | - | - |
| `brands.delete` | ya | - | - | - |
| `brands.edit` | ya | - | - | - |
| `brands.index` | ya | ya | ya | ya |
| `cash-transactions.create` | ya | - | - | - |
| `cash-transactions.delete` | ya | - | - | - |
| `cash-transactions.edit` | ya | - | - | - |
| `cash-transactions.index` | ya | ya | ya | - |
| `categories.create` | ya | - | - | - |
| `categories.delete` | ya | - | - | - |
| `categories.edit` | ya | - | - | - |
| `categories.index` | ya | ya | ya | ya |
| `customers.create` | ya | - | - | - |
| `customers.delete` | ya | - | - | - |
| `customers.edit` | ya | - | - | - |
| `customers.index` | ya | ya | ya | - |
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
| `products.view-stock` | ya | ya | ya | ya |
| `purchase-returns.create` | ya | ya | - | - |
| `purchase-returns.index` | ya | ya | - | ya |
| `purchases.create` | ya | - | - | - |
| `purchases.delete` | ya | - | - | - |
| `purchases.edit` | ya | - | - | - |
| `purchases.index` | ya | ya | ya | ya |
| `purchases.receive` | ya | ya | - | - |
| `reports.export` | ya | ya | - | - |
| `reports.view` | ya | ya | ya | ya |
| `sales.create` | ya | ya | - | - |
| `sales.delete` | ya | ya | - | - |
| `sales.index` | ya | ya | - | - |
| `settings.view` | ya | ya | - | - |
| `stock-mutations.approve` | ya | ya | - | - |
| `stock-mutations.create` | ya | ya | - | ya |
| `stock-mutations.delete` | ya | - | - | - |
| `stock-mutations.edit` | ya | - | - | - |
| `stock-mutations.index` | ya | ya | ya | ya |
| `suppliers.create` | ya | - | - | - |
| `suppliers.delete` | ya | - | - | - |
| `suppliers.edit` | ya | - | - | - |
| `suppliers.index` | ya | ya | ya | - |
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
| `/` (dashboard), `/laporan` | `reports.view` |
| `/master/produk`, `/master/harga` | `products.index` |
| `/master/kategori` | `categories.index` |
| `/master/brand` | `brands.index` |
| `/master/satuan` | `units.index` |
| `/inventori/gudang` | `warehouses.index` |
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

