# Audit kondisi nyata (langkah 0)

Tanggal: 21 Desember 2026. Branch: `feat/backend-completion` (dari `main`, commit 573310b).

Cara audit: `composer dump-autoload`, `php artisan migrate:fresh --seed` pada SQLite sementara (`DB_CONNECTION=sqlite`, `.env` tidak diubah), `php artisan route:list`, `php artisan test`, dan permintaan HTTP langsung ke kernel Laravel sebagai `superadmin` (guard `web`). Status: **terbukti** bila dijalankan, **dugaan** bila hanya dari membaca kode.

## Hasil menjalankan

- `migrate:fresh --seed`: berhasil (14 migrasi, 8 seeder). Total 104 rute terdaftar, 0 kelas yang dirujuk `use App\...` hilang (66 kelas dicek).
- `php artisan test`: 1 lulus, 1 gagal. `Tests\Feature\ExampleTest` mengharapkan 200 pada `/`, padahal halaman itu butuh login (302). Itu tes bawaan Laravel yang usang, bukan bug aplikasi.
- Role di seeder: `superadmin`, `admin-toko`, `kasir`. Tidak ada role `gudang`, `supplier`, atau `customer`.

## Temuan

| # | File | Masalah | Status |
|---|------|---------|--------|
| 1 | `app/Models/User.php` | Tidak memakai trait `HasApiTokens`. Token Sanctum tidak bisa diterbitkan atau dicabut (`withAccessToken()` tidak ada). Memblokir item 8 (cabut token) dan item 7 (cabut token user nonaktif). | terbukti |
| 2 | `app/Repositories/SupplierRepository.php` | Supplier adalah baris `users` dengan role `supplier`. Tidak ada tabel `suppliers` dan role `supplier` tidak ada di seeder. `GET /api/suppliers` mengembalikan 200 dengan daftar kosong. | terbukti |
| 3 | `app/Repositories/CustomerRepository.php` | Pelanggan adalah baris `users` dengan role `customer`. Tidak ada tabel `customers`. `POST /api/customers` mengembalikan 500 (`NOT NULL constraint failed: users.password`). | terbukti |
| 4 | `SupplierController`, `StoreSupplierRequest` | `POST /api/suppliers` mewajibkan `contact_person`, field yang tidak ada di `desain_database.md`. | terbukti |
| 5 | `routes/api.php`, `CashTransactionController` | Endpoint `cash-transactions` terdaftar dan membalas 200, tetapi `index` hanya mengembalikan array kosong (placeholder) dan tabel `cash_transactions` tidak ada. `POST` meminta field `date`, bukan `transaction_date` seperti di desain. Di luar lingkup tugas, hanya dilaporkan. | terbukti |
| 6 | `app/Http/Controllers/Cash/Http/Controllers/CashTransactionController.php` | Duplikat kelas `App\Http\Controllers\CashTransactionController` di folder yang salah. Autoload PSR-4 hanya memuat file di root, jadi file ini kode mati. | terbukti (kelas sama di dua file) |
| 7 | `database/migrations/2026_06_30_070456_create_purchases_table.php` | `purchases.supplier_id` mengacu ke `users` (`constrained('users')`, `onDelete cascade`). Menghapus user supplier menghapus seluruh pembelian dan itemnya. | terbukti |
| 8 | migrasi `purchases` dan `purchase_items` | `purchases` hanya punya `supplier_id`, `purchase_date`, `total_amount`, `status`. Tidak ada `invoice_number`, `warehouse_id`, `subtotal`, `discount`, `tax`, `total`, `due_date`, `payment_status`, `created_by`. `purchase_items` memakai `quantity` dan `unit_price`, sedangkan desain meminta `qty`, `cost_price`, `total`. | terbukti |
| 9 | `app/Services/PurchaseService.php` | `create` hanya meneruskan data ke repository. Tidak ada transaksi database, tidak ada efek ke stok saat `completed`, tidak ada aturan pembalikan status. | terbukti (dari kode) |
| 10 | `DELETE /api/categories/{id}`, migrasi `products` | Kategori yang masih dipakai produk berhasil dihapus (200), tanpa 422. Penyebabnya FK `products.category_id` memakai `onDelete('cascade')` (FK di SQLite aktif; koreksi dari klaim awal), sehingga produk, stok, dan mutasinya ikut terhapus diam-diam. Diperbaiki dengan aturan di service (422), bukan dengan mengubah migrasi lama. | terbukti |
| 11 | `DELETE /api/warehouses/{id}`, migrasi `product_stocks`, `stock_mutations` | Gudang yang masih punya stok berhasil dihapus (200). Penyebab sama dengan temuan 10: FK `onDelete('cascade')` menghapus stok dan riwayat mutasi. Diperbaiki dengan aturan di service (422). | terbukti |
| 12 | `BrandController`, `UnitController` | Aturan hapus brand dan satuan yang dipakai produk belum diuji. `units` kosong setelah seed dan `products` memakai kolom string `unit`, bukan `unit_id`, jadi satuan tidak terhubung ke produk. | dugaan untuk brand, terbukti untuk skema `unit` |
| 13 | `database/migrations` produk | `agency_price` ada di migrasi produk dan dipakai Model, Resource, Request, dan `app.js`. Tidak ada masalah. | terbukti |
| 14 | migrasi `products` | Kolom `purchase_price` (desain: `cost_price`) dan `unit` string (desain: `unit_id`), `image_path` (desain: `photo`). Selisih dengan `desain_database.md`, tidak diubah karena bukan bagian tugas. | terbukti |
| 15 | migrasi `warehouses` | Kolom `code` (unik) dan `pic` sudah ada, jadi tidak perlu migrasi untuk itu. Tidak ada `is_active`. | terbukti |
| 16 | migrasi `users` | Tidak ada `is_active`, `username`, `phone`. Nonaktifkan user butuh migrasi baru (item 7). | terbukti |
| 17 | `routes/web.php` | `POST /logout` ada di grup `guest`. User yang sedang login akan dialihkan oleh middleware `guest`, sehingga sesi tidak berakhir. | terbukti dari kode, belum diuji lewat HTTP |
| 18 | `resources/views` (sidebar, navbar, layout) | Tidak ada tombol atau form Keluar. Kata "Keluar" hanya muncul di `welcome.blade.php` sebagai istilah kas dan stok. | terbukti |
| 19 | `routes/web.php` | Semua halaman hanya dijaga `auth`, tanpa permission. `data-permission` memakai `window.userPermissions` dari server (`layouts/app.blade.php`), hanya pengaturan tampilan. | terbukti |
| 20 | `routes/api.php` | Pembatasan memakai `role:`, bukan permission, padahal seeder sudah membuat 53 permission. Karena rute memakai `role:superadmin|admin-toko|kasir`, role `kasir` dapat membaca pembelian, supplier, dan kas lewat API, padahal permission miliknya hanya `pos.access`, `pos.checkout`, `products.view-stock`, `customers.index`, `reports.view`. | terbukti |
| 21 | `PermissionSeeder` | Permission `reports.export`, `users.*`, dan permission hutang atau retur belum ada. | terbukti |
| 22 | `app/Http/Controllers/Api/UserController.php` | Hanya `me`. Tidak ada daftar, tambah, ubah, atau nonaktifkan user. | terbukti |
| 23 | `resources/js/app.js` baris 3 | `API_BASE_URL = 'http://elangwater-pos.test/api'||'http://localhost:8000/api'`. Operan kedua tidak pernah dipakai, dan host yang berbeda dari tempat halaman dibuka membuat cookie sesi Sanctum tidak terkirim. Sebaiknya jalur relatif `/api`. | dugaan (tidak diuji di browser) |
| 24 | `resources/views/pages/master/kategori.blade.php`, `brand`, `satuan`, `inventori/gudang.blade.php` | Tombol tambah memanggil modal (`add-category-modal` dan sejenisnya). `app.js` sudah punya fungsi simpan dan hapus kategori, brand, satuan (baris sekitar 900 sampai 1070) dengan `confirm()` dan `Swal`. Tombol ubah belum diperiksa, dan pesan galat dari API (422) belum ditampilkan, hanya teks generik "Gagal menyimpan". | terbukti sebagian (dari kode) |
| 25 | `resources/views/pages/pembelian/retur.blade.php` | Memakai array `returs` lokal di browser. Tidak ada tabel atau API retur. | terbukti |
| 26 | `resources/views/pages/keuangan/hutang.blade.php` | Memakai `payHutangSim`. Tidak ada pembayaran sungguhan. | terbukti |
| 27 | `resources/views/pages/laporan.blade.php`, `components/sections/laporan.blade.php` | Tombol "Ekspor Excel" memanggil `Swal.fire('Ekspor Berhasil', ...)` di 5 tempat per file tanpa membuat file. | terbukti |
| 28 | `test_write.php` (root) | Berisi `echo "Test successful";`, terlacak git. Sisa uji coba. Tidak dihapus, menunggu keputusan pemilik. | terbukti |
| 29 | `tests/Feature/ExampleTest.php` | Gagal (302). Perlu diganti dengan tes yang memakai login agar `php artisan test` hijau. | terbukti |
| 30 | `database/seeders/UserSeeder.php` | Tiga user dengan kata sandi `password`, ikut terbuat oleh `db:seed` di produksi. Diperbaiki: akun demo dipindah ke `DemoUserSeeder` yang menolak jalan saat `APP_ENV=production`, dan produksi memakai `InitialAdminSeeder` (variabel `INITIAL_ADMIN_*`). | terbukti |

## Pemblokir untuk delapan item

1. Temuan 1 (`HasApiTokens`): wajib diperbaiki sebelum item 7 dan 8.
2. Temuan 2, 3, 7, 8: supplier belum entitas sendiri dan `purchases` kurang kolom. Wajib diperbaiki sebelum item 9 dan 5 lewat migrasi baru dengan pemindahan data supplier dari `users`.
3. Temuan 10 dan 11: aturan hapus belum ada, dikerjakan pada item 1 sampai 4.
4. Temuan 29: tes bawaan gagal, diganti agar baseline hijau.

## Keputusan yang butuh jawaban pemilik

- Pelanggan (temuan 3) tidak termasuk daftar tugas, tetapi `POST /api/customers` error 500. Pilihan: biarkan dan laporkan, atau buat tabel `customers` sesuai desain (di luar lingkup). Rekomendasi: laporkan saja.
- Migrasi data supplier: apakah di produksi sudah ada baris `users` dengan role `supplier` dan pembelian yang merujuknya? Migrasi akan memindahkan datanya secara aman, tetapi angka ini menentukan seberapa hati-hati langkahnya.
