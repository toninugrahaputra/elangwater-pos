# Deploy Elang Water POS

Dokumen ini hanya berisi perintah untuk dijalankan di server. Jangan menjalankannya dari laptop pengembangan terhadap database produksi.

## Prasyarat

- PHP 8.3 atau lebih baru, Composer, Node.js dan npm (untuk build aset).
- Database MySQL, atau SQLite bila memang dipakai (file `database.sqlite` harus ada, dan file serta foldernya bisa ditulis oleh user web server).
- Web server mengarah ke folder `public/`.
- HTTPS aktif. Cookie sesi dikirim dengan flag `secure`.

## Variabel `.env` wajib

Salin `.env.example` ke `.env`, lalu isi. Yang tanpa nilai bawaan aman ditandai WAJIB.

| Variabel | Keterangan |
|---|---|
| `APP_ENV` | WAJIB `production`. Dengan nilai ini `db:seed` hanya membuat permission dan superadmin awal, tanpa akun demo dan data contoh. |
| `APP_DEBUG` | WAJIB `false`. |
| `APP_KEY` | Dibuat dengan `php artisan key:generate` saat deploy pertama. Jangan diganti setelah ada data terenkripsi atau sesi aktif. |
| `APP_URL` | WAJIB. Alamat yang dipakai pengguna, dengan `https://`, tanpa garis miring di akhir. |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | WAJIB. Untuk SQLite cukup `DB_CONNECTION=sqlite` dan `DB_DATABASE` berisi jalur absolut file. |
| `SANCTUM_STATEFUL_DOMAINS` | WAJIB. Host (dan port bila bukan 80 atau 443) tempat halaman dibuka, tanpa `https://`, dipisah koma. Bila tidak cocok, semua panggilan API dari halaman dibalas 401 (terbukti saat uji lokal walau `APP_URL` sudah diisi). Isi semua varian host yang dipakai, misalnya `pos.contoh.co.id` dan `www.pos.contoh.co.id`. |
| `SESSION_DOMAIN` | WAJIB diperhatikan. `null` bila hanya satu host. Isi `.contoh.co.id` bila dipakai di beberapa subdomain. |
| `SESSION_SECURE_COOKIE` | `true` di HTTPS. |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database`. Tabelnya dibuat oleh migrasi. |
| `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_EMAIL`, `INITIAL_ADMIN_PASSWORD` | WAJIB saat deploy pertama. Kata sandi minimal 10 karakter dan bukan kata sandi yang mudah ditebak. Hapus `INITIAL_ADMIN_PASSWORD` setelah akun dibuat. |

## Deploy pertama

Urutan perintah, dari folder aplikasi di server:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci
npm run build

cp .env.example .env          # lalu isi seluruh variabel wajib di atas
php artisan key:generate

php artisan migrate --force
php artisan db:seed --force   # production: PermissionSeeder lalu InitialAdminSeeder

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Setelah `db:seed` berhasil:

1. Hapus baris `INITIAL_ADMIN_PASSWORD` dari `.env`.
2. Jalankan ulang `php artisan config:cache` agar nilai itu hilang dari cache konfigurasi.
3. Login di `APP_URL/login` dengan email dan kata sandi tadi, lalu buat user lain lewat `POST /api/users`.

Bila `db:seed` berhenti dengan pesan `InitialAdminSeeder berhenti`, isi variabel yang disebut di pesan itu, jalankan `php artisan config:clear`, lalu ulangi `php artisan db:seed --force`. Tidak ada data yang setengah jadi: seeder memeriksa semua nilai sebelum membuat apa pun.

## Deploy berikutnya

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jangan menjalankan `db:seed` pada deploy rutin. Jangan pernah menjalankan `migrate:fresh` atau `migrate:refresh` di produksi: keduanya menghapus semua tabel.

`php artisan db:seed --class=PermissionSeeder --force` hanya dijalankan bila daftar permission di kode bertambah. Seeder itu mengembalikan permission setiap role ke default (lihat `docs/PERMISSIONS.md`), jadi perubahan role yang dilakukan manual di database ikut tertimpa.

## Migrasi tabel pembelian (item 9)

Migrasi `2026_12_21_100300_upgrade_purchases_for_payables` mengubah tabel `purchases` dan `purchase_items` (nama kolom `total_amount` menjadi `total`, `quantity` menjadi `qty`, dan `supplier_id` pindah dari `users` ke `suppliers`). Migrasi ini sengaja berhenti dengan galat yang jelas bila `purchases` sudah berisi data, karena data lama tidak bisa dipindahkan otomatis tanpa memetakan supplier dari `users`. Pada database kosong (kondisi produksi saat ini) migrasi berjalan normal. Jangan menghapus pengaman itu tanpa rencana pemindahan data.

## Pemeriksaan setelah deploy

- `GET /up` membalas 200.
- `/login` tampil, dan login superadmin berhasil.
- Setelah login, halaman Kategori terisi (artinya panggilan `/api/*` tidak 401).
- Tombol Keluar mengembalikan ke `/login`.

## Masalah umum

| Gejala | Penyebab | Perbaikan |
|---|---|---|
| Halaman tampil tetapi data kosong, konsol browser menunjukkan 401 pada `/api/...` | `SANCTUM_STATEFUL_DOMAINS` tidak memuat host yang dipakai di browser | Perbaiki variabel itu, lalu `php artisan config:cache` |
| Login mengembalikan 419 | Cookie sesi tidak terkirim: `SESSION_DOMAIN` salah, atau `SESSION_SECURE_COOKIE=true` tetapi akses lewat HTTP | Samakan dengan alamat akses, `config:cache` |
| Perubahan `.env` tidak berpengaruh | Konfigurasi masih ter-cache | `php artisan config:clear` lalu `config:cache` |
| `vite manifest not found` | Aset belum dibangun | `npm ci && npm run build` |
| `SQLSTATE ... readonly database` (SQLite) | File atau foldernya tidak bisa ditulis web server | Beri hak tulis pada file dan foldernya |

## Rollback

Rollback kode: `git checkout <commit-sebelumnya>` lalu jalankan `composer install` dan `npm run build`. Rollback migrasi: `php artisan migrate:rollback --step=N --force`, hanya setelah mencadangkan database, karena beberapa `down()` menghapus kolom atau tabel beserta isinya.

## Yang sudah dan belum diuji

Sudah dijalankan: `migrate --force` dan `db:seed --force` dengan `APP_ENV=production` pada SQLite sementara (berhenti dengan kode keluar 1 saat `INITIAL_ADMIN_*` kosong atau lemah, membuat satu superadmin tanpa akun demo saat benar, `DemoUserSeeder` menolak jalan, kata sandi tidak berubah saat seeder diulang). Dicakup juga oleh tes otomatis `tests/Feature/SeederTest.php`.

Belum diuji: `config:cache`, `route:cache`, dan `view:cache`; MySQL; HTTPS dan cookie `secure`; `SESSION_DOMAIN` selain `null`; Composer dengan `--no-dev`.
