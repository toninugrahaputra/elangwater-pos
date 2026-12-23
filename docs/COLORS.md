# Color system

Sumber: `resources/css/colors.css`. Dua tingkat: primitif (`sand-*`, `neutral-*`) dan semantik (peran).
Komponen, Blade, dan JS hanya memakai token semantik. Notasi hex; ramp dibuat di OKLCH dengan hue tetap
(sand 83, neutral 84).

## Token semantik

| Peran | Token | Nilai | Dipakai untuk |
| --- | --- | --- | --- |
| Aksen | `accent` / `accent-hover` | sand-400 / sand-500 | Isian tombol utama, halaman aktif. Teks di atasnya `fg` |
| | `accent-soft` / `accent-tint` | sand-200 / sand-50 | Menu aktif, avatar, latar halus |
| | `accent-text` | sand-700 | Teks beraksen di atas terang (6.0:1 putih) |
| | `accent-ring` | sand-600 | Cincin dan garis fokus (3.4:1 putih) |
| Permukaan | `surface`, `canvas`, `sunken`, `sunken-hover` | #fff, neutral-50/100/200 | Kartu, latar halaman dan hover baris, chip, hover tombol |
| | `inverse` | neutral-900 | Tooltip, chip aktif |
| Garis | `line` / `line-strong` | neutral-100 / neutral-500 | Pemisah dekoratif / batas kontrol form (5.2:1) |
| Teks | `fg`, `fg-secondary`, `fg-muted`, `fg-subtle` | neutral-900/700/600/500 | Isi, label, deskripsi, petunjuk (>= 4.5:1 sampai di sunken) |
| | `fg-faint` | neutral-400 | Ikon dekoratif saja. Bukan teks |
| | `fg-inverse` | #fff | Teks di atas `inverse` dan `danger` |
| Status | `danger`, `success`, `warning`, `info` | solid | Ikon, isian |
| | `*-soft`, `*-line`, `*-text` | | Latar, garis, teks (>= 4.5:1 di soft) |

## Aturan
- Tambah peran baru sebagai token semantik, jangan meminjam token peran lain.
- Hue status harus > 15 derajat dari aksen (83). Kuning dan amber tidak dipakai; warning memakai jingga (hue 55).
- Utilitas Tailwind: `bg-accent`, `text-fg-muted`, `border-line`, `bg-danger-soft`, dst. Jangan `bg-sand-400` atau `text-neutral-600` di komponen.
- Warna status di `dark:` pada halaman login masih memakai primitif Tailwind (belum ada mode gelap sistem).
