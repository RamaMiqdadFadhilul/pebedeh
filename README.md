# Pebedeh

Aplikasi web manajemen persediaan dan penjualan (barang, vendor, pengadaan, penerimaan, penjualan, retur, dan kartu stok). Dibuat untuk tugas praktikum **Pemrograman Basis Data**.

Seluruh akses data memakai **raw SQL** (`DB::select/insert/update/delete/statement`) tanpa Query Builder maupun Eloquent. Logika bisnis utama berada di database: view, stored procedure, function, dan trigger.

## Tech stack

- Laravel 13, PHP 8.3+
- Svelte 5, Inertia.js, Tailwind CSS 4
- **MySQL / MariaDB** (wajib; SQLite dan PostgreSQL tidak didukung karena trigger, SP, dan function memakai sintaks MySQL)
- Pest, Laravel Pint, PHPStan

## Struktur database (`db/`)

| File | Isi |
|---|---|
| `ddl.sql` | 14 tabel (master, transaksi, detail, `kartu_stok`) beserta PK, FK, dan index |
| `fn.sql` | `fn_hitung_ppn`, `fn_hitung_harga_jual` |
| `trigger.sql` | `trg_stok_penerimaan`, `trg_stok_penjualan`, `trg_stok_retur` (mencatat `kartu_stok`; penjualan dan retur ditolak jika stok tidak cukup) |
| `sp.sql` | 8 stored procedure `sp_tambah_*` untuk header dan detail setiap transaksi |
| `view.sql` | 15 view `v_*` yang dibaca oleh controller |
| `dml.sql` | Data awal (5 data per tabel master) |

## Instalasi

Prasyarat: PHP 8.3+, Composer, Node.js + npm, MySQL/MariaDB.

**1. Buat database kosong**

```sql
CREATE DATABASE pebedeh CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**2. Clone dan setup aplikasi**

```bash
git clone https://github.com/RamaMiqdadFadhilul/pebedeh.git
cd pebedeh
cp .env.example .env     # lalu sesuaikan DB_USERNAME / DB_PASSWORD
composer setup
```

`composer setup` menginstal dependensi, membuat `APP_KEY`, menjalankan `php artisan migrate`, dan build frontend. Migrasi Laravel hanya membuat tabel infrastruktur (`sessions`, `cache`, `jobs`, dst.). **Skema aplikasi ada di folder `db/`**, jadi langkah berikutnya wajib dilakukan.

**3. Import skema aplikasi (urutan penting)**

Function harus ada sebelum stored procedure yang memanggilnya, dan semua tabel harus ada sebelum trigger dan view.

```bash
for f in ddl fn trigger sp view dml; do
  mysql -u root -p pebedeh < db/$f.sql
done
```

Atau import satu per satu lewat MySQL Workbench / phpMyAdmin dengan urutan yang sama: `ddl.sql` → `fn.sql` → `trigger.sql` → `sp.sql` → `view.sql` → `dml.sql`.

## Menjalankan

```bash
composer run dev
```

Atau jalankan terpisah: `php artisan serve` dan `npm run dev`.

## Alur demo yang disarankan

1. **Pengadaan**: buat pesanan ke vendor (`sp_tambah_pengadaan`, `sp_tambah_detail_pengadaan`, dengan `fn_hitung_ppn`).
2. **Penerimaan**: terima barang (`sp_tambah_penerimaan`, `sp_tambah_detail_penerimaan`). Trigger `trg_stok_penerimaan` menambah `kartu_stok`.
3. **Penjualan**: jual barang (`sp_tambah_penjualan`, `sp_tambah_detail_penjualan`, dengan `fn_hitung_harga_jual`). Trigger `trg_stok_penjualan` mengurangi `kartu_stok`. Jika stok kurang, transaksi ditolak.
4. **Retur**: kembalikan barang ke vendor. Trigger `trg_stok_retur` mengurangi `kartu_stok`.
5. Buka **Persediaan > Kartu Stok** dan **Laporan** untuk melihat hasilnya.

## Pengecekan kualitas

```bash
composer ci:check        # seluruh pengecekan
npm run check
npm run types:check
composer lint:check
composer types:check
php artisan test
```

## License

Didistribusikan di bawah MIT License. Lihat [composer.json](composer.json).
