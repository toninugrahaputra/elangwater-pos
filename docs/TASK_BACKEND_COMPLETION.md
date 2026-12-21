# Tugas: menyelesaikan backend Elang Water POS

Status: aktif sejak 21 Desember 2026. Cara memulai di Claude Code (dari folder repo, setelah `git pull`):

> Kerjakan `docs/TASK_BACKEND_COMPLETION.md`. Mulai dari langkah 0 (audit), jangan lompat ke kode.

Keputusan desain di file ini sudah tercermin di `prd.md` (bagian 4.9, 4.18, 4.19, 4.20) dan `desain_database.md` (bagian "Rencana perubahan Desember 2026"). Bila audit menunjukkan keputusan itu tidak bisa dijalankan, perbarui kedua dokumen itu bersama kodenya.

---

Kamu bekerja di repo Elang Water POS & ERP (Laravel 13, Sanctum, spatie/laravel-permission 8, pola Repository-Service, tampilan Blade + `resources/js/app.js` yang memanggil API). Tugasmu menyelesaikan backend untuk delapan item berikut, lalu satu item yang masih perlu desain:

1. Kategori
2. Brand
3. Satuan
4. Gudang
5. Retur
6. Ekspor
7. Hak akses
8. Log out
9. Hutang ke supplier (perlu desain, lihat bagian khusus)

Baca dulu `CLAUDE.md`, `prd.md`, `desain_database.md`, dan `REPORT.md`. `REPORT.md` adalah audit lama, jadi anggap isinya klaim yang harus dicek ulang, bukan fakta.

## Aturan kerja

- Kerjakan di branch baru `feat/backend-completion`. Jangan push ke `main`, jangan deploy, jangan menyentuh server produksi.
- Migrasi: hanya tambah migrasi baru. Jangan mengedit migrasi yang sudah ada, karena database produksi mungkin sudah menjalankannya.
- Tes memakai SQLite in-memory. Tulis tes fitur (Pest atau PHPUnit, ikuti yang sudah terpasang) untuk setiap item. Jalankan `php artisan test` sampai hijau sebelum melapor.
- Jangan menambah paket Composer atau npm baru tanpa bertanya dulu. Untuk ekspor, pakai CSV yang di-stream dengan PHP biasa.
- Ikuti pola yang ada: Controller tipis, logika di Service, akses data di Repository, validasi di FormRequest, respons JSON `{success, data, message}`.
- Teks tampilan untuk pengguna dalam Bahasa Indonesia, nama kode dalam Bahasa Inggris, seperti yang sudah ada. Tanpa emoji dan tanpa em dash.
- Jangan membuat data atau seeder yang berisi kata sandi sungguhan. Pakai nilai dummy yang jelas.
- Setiap klaim di laporan akhir harus berdasar sesuatu yang kamu jalankan (tes, `route:list`, `migrate:fresh --seed`). Yang tidak bisa kamu jalankan, tulis sebagai "belum diuji".

## Langkah 0: audit kondisi nyata (wajib, sebelum menulis kode)

Jalankan `composer install`, siapkan `.env` dengan SQLite, lalu `php artisan migrate:fresh --seed` dan `php artisan route:list`. Catat apa yang rusak. Hal yang saya curigai dari membaca kode di GitHub (belum pernah dijalankan, jadi buktikan dulu):

- `routes/api.php` memakai `CustomerController`, `SupplierController`, dan `CashTransactionController`, tetapi `app/Models` tidak punya model `Customer`, `Supplier`, atau `CashTransaction`, dan tidak ada migrasi untuk tabel `customers`, `suppliers`, atau `cash_transactions`. Cek apakah endpoint itu berjalan sama sekali. Ada juga `app/Http/Controllers/Cash/Http/Controllers/CashTransactionController.php` yang tampak salah tempat dan duplikat.
- `purchases.supplier_id` mengacu ke tabel `users` (`constrained('users')`), padahal supplier seharusnya entitas sendiri. Dan `purchases` hanya punya `supplier_id`, `purchase_date`, `total_amount`, `status`, padahal `desain_database.md` meminta `invoice_number`, `warehouse_id`, `subtotal`, `discount`, `tax`, `total`, `created_by`.
- Pastikan semua Service dan Repository yang dirujuk `AppServiceProvider` benar-benar ada (daftar file yang saya lihat terpotong).
- `agency_price` dipakai di front-end; cek apakah kolomnya ada di migrasi produk.
- `test_write.php` di root repo kelihatan seperti sisa uji coba; laporkan, jangan hapus tanpa bertanya.

Tulis temuan audit ke `docs/AUDIT.md` (ringkas, satu baris per temuan: file, masalah, terbukti atau dugaan). Perbaiki dulu apa pun yang memblokir delapan item di bawah, dan sebutkan di laporan apa saja yang kamu perbaiki di luar daftar.

## Item 1 sampai 4: kategori, brand, satuan, gudang

API tambah, ubah, hapus sudah ada di `routes/api.php` (hanya `superadmin` yang boleh menulis). Yang saya tidak tahu: apakah halaman `resources/views/pages/master/kategori|brand|satuan.blade.php` dan `pages/inventori/gudang.blade.php` (masing-masing sekitar 30 sampai 40 baris) punya tampilan tambah, ubah, hapus yang tersambung ke API, atau hanya daftar.

- Buktikan lewat tes bahwa CRUD API bekerja, termasuk aturan yang masuk akal: nama unik, tidak boleh menghapus kategori, brand, satuan, atau gudang yang masih dipakai produk atau stok (kembalikan 422 dengan pesan jelas, bukan error 500), dan `search` serta paginasi.
- Lengkapi tampilan di Blade dan `app.js` agar keempatnya punya daftar, tombol tambah, ubah, hapus, dan pesan galat dari API. Gunakan komponen dan gaya yang sudah dipakai halaman lain.
- Gudang: pastikan `code` unik dan ada penanggung jawab (`pic`) bila kolomnya ada; kalau belum ada, tambahkan lewat migrasi baru.

## Item 5: retur

Halaman `pages/pembelian/retur.blade.php` hanya memakai array contoh di browser. Belum ada tabel atau API.

Lingkup yang saya putuskan: **retur pembelian saja** (ke supplier). Retur penjualan tidak dikerjakan karena belum ada tabel penjualan (`sales`). Catat itu di laporan sebagai pekerjaan berikutnya.

- Tabel baru sesuai `desain_database.md`: `purchase_returns` (`purchase_id`, `return_date`, `notes`, `created_by`) dan `purchase_return_items` (`purchase_return_id`, `product_id`, `qty`, `amount`).
- Aturan: hanya pembelian berstatus `completed` yang bisa diretur. Jumlah retur per produk tidak boleh melebihi jumlah yang dibeli dikurangi retur sebelumnya. Satu transaksi database untuk seluruh proses.
- Efek stok: retur mengurangi stok gudang yang menerima pembelian lewat `stock_mutations` (tipe keluar, referensi ke retur). Tolak bila stok tidak cukup.
- Efek hutang: retur mengurangi hutang ke supplier (lihat item 9).
- Endpoint: daftar, detail, buat. Ubah dan hapus retur sengaja tidak ada (koreksi dilakukan dengan retur baru); tulis alasannya di kode.
- Hubungkan halaman retur ke API.

## Item 6: ekspor

Tombol "Ekspor Excel" di `resources/views/pages/laporan.blade.php` (dan versi di `components/sections/laporan.blade.php`) hanya menampilkan notifikasi "berhasil" tanpa membuat file. PRD juga meminta "Export Produk".

- Buat endpoint ekspor CSV yang di-stream (UTF-8 dengan BOM supaya Excel membaca benar, pemisah koma) untuk: produk, stok per gudang, pembelian, hutang supplier, retur pembelian. Terima filter yang sama dengan daftar (tanggal, gudang, kategori, supplier) dan jangan memuat semua baris ke memori (pakai `cursor()` atau `lazy()`).
- Hormati hak akses: endpoint ekspor butuh permission khusus (mis. `reports.export`), bukan sekadar login.
- Ganti notifikasi palsu di tombol dengan unduhan nyata. Laporan penjualan dan laba rugi belum punya sumber data (tidak ada tabel penjualan), jadi tombolnya harus jujur: nonaktifkan atau beri keterangan "belum tersedia", jangan menampilkan data contoh.
- Tes: isi file, jumlah baris, header, karakter Indonesia, dan penolakan untuk role tanpa izin.

## Item 7: hak akses

Sudah ada spatie permission dengan tiga role (`superadmin`, `admin-toko`, `kasir`) dan middleware role di API. PRD menyebut role Super Admin, Admin Toko, Gudang, dan manajemen user (tambah, ubah, nonaktifkan). `UserController` saat ini hanya punya `me`.

- Putuskan dan dokumentasikan pemetaan role: pertahankan `kasir` dan tambahkan `gudang` (petugas gudang) sesuai PRD, jangan menghapus role yang sudah ada.
- Ganti pembatasan berbasis role di route dengan pembatasan berbasis permission (`can:` atau middleware permission) agar bisa diatur per aksi. Pertahankan perilaku sekarang sebagai default seeder: tulis tabel role dan permission di `docs/PERMISSIONS.md`.
- Manajemen user via API (hanya `superadmin`): daftar, tambah, ubah, ubah role, nonaktifkan dan aktifkan (kolom `is_active` lewat migrasi baru). User nonaktif tidak boleh login dan token Sanctum-nya dicabut. Superadmin terakhir tidak boleh dinonaktifkan atau diturunkan rolenya.
- Rute web (halaman) juga harus dijaga permission, bukan hanya `auth`. Pastikan atribut `data-permission` di Blade memakai daftar permission milik user dari server, dan perlakukan itu hanya sebagai pengaturan tampilan, bukan keamanan.
- Tes: matriks role terhadap endpoint penting (200 atau 403), user nonaktif, dan superadmin terakhir.

## Item 8: log out

Di `routes/web.php`, `POST /logout` terdaftar di dalam grup `guest`, sehingga user yang sedang login kemungkinan diarahkan pergi oleh middleware `guest` dan sesi tidak pernah berakhir. Saya juga tidak menemukan tombol log out di sidebar atau layout.

- Pindahkan rute ke grup `auth`. Pastikan `LoginController::logout` membatalkan sesi, meregenerasi token CSRF, dan mencabut token Sanctum milik sesi itu bila ada.
- Tambahkan `POST /api/logout` (di bawah `auth:sanctum`) yang mencabut token yang dipakai saat ini.
- Tambahkan tombol Keluar di layout (form POST dengan CSRF, bukan tautan GET).
- Tes: logout berhasil saat login, halaman terproteksi menolak setelahnya, token API tidak berlaku lagi, dan logout tanpa login diarahkan ke halaman login. PRD juga meminta log aktivitas login dan logout; kalau belum ada tabel audit, buat tabel sederhana `activity_logs` (`user_id`, `action`, `subject_type`, `subject_id`, `ip`, `created_at`) dan catat login serta logout. Perluasan audit ke aksi lain tidak termasuk tugas ini.

## Item 9: hutang ke supplier (desain yang saya usulkan)

Kondisi sekarang: halaman `pages/keuangan/hutang.blade.php` hanya simulasi (`payHutangSim`) dan tabel `purchases` tidak punya kolom pembayaran. Pemilik proyek bingung soal ini, jadi pakai desain di bawah kecuali audit menunjukkan kendala; kalau menyimpang, jelaskan alasannya.

- Hutang adalah turunan dari pembelian, bukan angka yang disimpan terpisah: hutang pembelian = `total` dikurangi total pembayaran dikurangi total retur pembelian. Hindari kolom saldo yang bisa tidak sinkron.
- Migrasi baru: tabel `suppliers` yang proper bila audit membuktikan belum ada (kode, nama, telepon, email, alamat, catatan, sesuai `desain_database.md`) dan ubah relasi `purchases.supplier_id` lewat migrasi pindah data yang aman; kolom di `purchases`: `invoice_number` (unik), `warehouse_id`, `due_date` (nullable), `payment_status` (`unpaid`, `partial`, `paid`; diturunkan dan di-update oleh service, bukan diisi klien); tabel `supplier_payments` (`purchase_id`, `paid_at`, `amount`, `method`, `reference`, `notes`, `created_by`).
- Aturan pembayaran: jumlah harus lebih dari nol dan tidak boleh melebihi sisa hutang pembelian itu; satu transaksi database; pembayaran tidak boleh diubah atau dihapus (koreksi dengan catatan pembatalan atau retur), dengan alasan tertulis di kode.
- Endpoint: ringkasan hutang per supplier (total hutang, jatuh tempo, terlambat), daftar pembelian yang belum lunas dengan filter supplier dan status, buat pembayaran, riwayat pembayaran per pembelian.
- Pembelian `completed` menambah stok ke `warehouse_id` lewat `stock_mutations`; pembelian `cancelled` tidak berefek. Pastikan status tidak bisa dibalik secara diam-diam setelah ada pembayaran.
- Ganti simulasi di halaman hutang dengan pemanggilan API nyata, termasuk form pembayaran dengan validasi dan pesan galat.
- Tes: sisa hutang setelah pembayaran sebagian dan penuh, pembayaran melebihi sisa ditolak, retur mengurangi hutang, pembelian dibatalkan, dan perhitungan dengan angka desimal (mata uang rupiah, 2 desimal) tanpa pembulatan yang salah.

## Urutan kerja yang saya sarankan

1. Audit (langkah 0) dan perbaikan pemblokir.
2. Item 8 (log out), karena kecil dan menyentuh rute.
3. Item 7 (hak akses), karena item lain memakai permission baru.
4. Item 1 sampai 4.
5. Item 9 lalu item 5 (retur bergantung pada pembelian dan hutang), lalu item 6.

Commit kecil per item dengan pesan yang jelas.

## Laporan akhir

Tulis di balasan terakhir, ringkas:

- Tabel: item, status (selesai, sebagian, tidak dikerjakan), bukti (nama tes atau perintah).
- Daftar migrasi baru dan apakah aman dijalankan di database yang sudah berisi data (jelaskan langkah migrasi data supplier bila ada).
- Hal yang kamu putuskan sendiri dan alasannya, terutama bila menyimpang dari prompt ini.
- Hal yang belum diuji, dan pekerjaan berikutnya (retur penjualan, tabel penjualan, audit penuh).
- Perintah yang harus saya jalankan di server saat deploy nanti, tanpa menjalankannya.
