# LogisTix

**LogisTix** adalah aplikasi manajemen logistik dan inventaris berbasis web untuk mengelola stok barang, transaksi barang masuk dan keluar, pengiriman, supplier, penyesuaian stok, serta laporan persediaan.

Project dibangun dengan Laravel dan menggunakan SQLite sebagai database bawaan untuk pengembangan lokal.

## Project Overview

LogisTix menyediakan dua area kerja berdasarkan peran pengguna:

- **Admin** mengelola pengguna, barang, kategori, supplier, penyesuaian stok, pengiriman, laporan, pengaturan, notifikasi, dan aktivitas.
- **Staff Logistik** mencatat barang masuk dan keluar, melakukan picking dan packing, memperbarui pengiriman, memeriksa stok fisik, serta membuat laporan harian.

Setiap transaksi mutasi menghasilkan kode transaksi harian, pembaruan stok, riwayat transaksi, dan notifikasi sesuai kondisi yang ditentukan sistem.

### Tampilan Aplikasi

| Login | Dashboard Admin |
|---|---|
| ![Halaman Login LogisTix](docs/screenshots/login.png) | ![Dashboard Admin LogisTix](docs/screenshots/admin-dashboard.png) |

| Dashboard Staff | Barang Masuk |
|---|---|
| ![Dashboard Staff Logistik](docs/screenshots/staff-dashboard.png) | ![Form Barang Masuk](docs/screenshots/staff-incoming.png) |

## Main Features

### Fitur Admin

- Dashboard beserta ringkasan stok dan aktivitas gudang.
- Manajemen pengguna, role, jabatan, persetujuan akun, dan status akses.
- Manajemen barang beserta kategori, supplier, harga, dan ambang stok.
- Manajemen kategori barang.
- Manajemen supplier beserta kelas atau klasifikasi supplier.
- Pemantauan stok dan riwayat transaksi.
- Persetujuan atau penolakan penyesuaian stok dari Staff Logistik.
- Pemantauan dan pembaruan status pengiriman.
- Laporan persediaan dengan filter tanggal, jenis transaksi, status, supplier, dan barang.
- Ekspor laporan.
- Pusat notifikasi dan daftar log aktivitas.
- Pengaturan nama gudang serta ambang stok minimum dan maksimum default.

### Fitur Staff Logistik

- Dashboard operasional khusus Staff Logistik.
- Melihat katalog barang dalam mode baca saja.
- Mencatat barang masuk beserta supplier dan kondisi barang.
- Mencatat barang keluar beserta informasi kurir, tujuan, referensi pengiriman, dan tanggal pengiriman.
- Menjalankan proses picking dan packing.
- Memperbarui status pengiriman dan mengunggah bukti pengiriman.
- Melihat riwayat transaksi pribadi.
- Membuat laporan stok harian dan mengekspornya.
- Mengajukan penyesuaian stok berdasarkan hasil pemeriksaan fisik.

## User Roles

| Peran | Hak Akses Utama |
|---|---|
| **Admin** | Mengelola pengguna dan role, master barang/kategori/supplier, stok, penyesuaian, pengiriman, laporan, pengaturan, notifikasi, dan log aktivitas. |
| **Staff Logistik** | Melihat barang, mencatat mutasi stok, melakukan picking/packing, memperbarui pengiriman, melihat riwayat, membuat laporan harian, dan mengajukan penyesuaian stok. |

Pemisahan akses diterapkan pada route middleware. Pengguna Staff Logistik tidak dapat mengakses route dan aksi milik Admin, begitu pula sebaliknya.

Akun registrasi dapat memerlukan persetujuan Admin sebelum digunakan. Autentikasi Google juga tersedia melalui Laravel Socialite.

## System Workflow

1. Pengguna masuk melalui autentikasi email/password atau Google.
2. Sistem mengarahkan pengguna ke dashboard sesuai role.
3. Staff mencatat barang masuk atau keluar.
4. Sistem menghasilkan kode transaksi harian:
   - Barang masuk: `IN-YYYYMMDD-XXX`
   - Barang keluar: `OUT-YYYYMMDD-XXX`
5. Sistem memperbarui stok dan membuat riwayat transaksi otomatis.
6. Staff melanjutkan proses picking, packing, dan pembaruan pengiriman untuk barang keluar.
7. Setiap perubahan status pengiriman dicatat pada riwayat pengiriman.
8. Staff dapat mengajukan penyesuaian stok berdasarkan hasil hitung fisik.
9. Admin menyetujui atau menolak permintaan tersebut.
10. Jika disetujui, stok barang diperbarui sesuai jumlah fisik.

## Technology Stack

| Komponen | Teknologi |
|---|---|
| Bahasa backend | PHP 8.3 |
| Framework backend | Laravel 13 |
| ORM | Eloquent |
| Database pengembangan lokal | SQLite |
| Template | Blade |
| Frontend utility | Tailwind CSS, Alpine.js |
| Build tool | Vite |
| Grafik dashboard | Chart.js |
| Autentikasi Google | Laravel Socialite |
| Pengujian | PHPUnit |
| Package PHP | Composer |
| Package frontend | npm |

## Project Structure

```text
logistix/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Services/
│   └── Support/
├── database/
│   ├── migrations/
│   ├── seeders/
│   ├── factories/
│   └── database.sqlite
├── docs/screenshots/         # Tangkapan layar dokumentasi
├── documentation/            # Laporan pengujian dan revisi
├── public/
│   ├── build/
│   └── images/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
│   ├── web.php
│   ├── auth.php
│   └── console.php
├── tests/
│   ├── Feature/
│   └── Unit/
├── composer.json
├── package.json
├── phpunit.xml
└── artisan
```

## Database Structure

| Tabel | Fungsi |
|---|---|
| `users` | Akun pengguna, role, jabatan, persetujuan, dan identitas Google |
| `items` | Data barang, kategori, supplier, harga, stok, dan ambang stok |
| `categories` | Kategori barang |
| `suppliers` | Data supplier dan klasifikasinya |
| `supplier_classes` | Master kelas supplier |
| `transactions` | Transaksi dan data pengiriman |
| `transaction_sequences` | Urutan kode transaksi harian |
| `transaction_histories` | Riwayat mutasi beserta stok sebelum dan sesudah |
| `delivery_histories` | Riwayat perubahan status pengiriman |
| `stock_adjustments` | Permintaan dan keputusan penyesuaian stok |
| `activity_logs` | Catatan aktivitas pengguna |
| `notifications` | Notifikasi per penerima |
| `system_settings` | Pengaturan gudang dan ambang stok |

Relasi utama:

- `items.category_id` -> `categories.id`
- `items.supplier_id` -> `suppliers.id`
- `suppliers.supplier_class_id` -> `supplier_classes.id`
- `transactions.item_id` -> `items.id`
- `transactions.supplier_id` -> `suppliers.id`
- `transactions.user_id` / `staff_logistic_id` -> `users.id`
- `transaction_histories.transaction_id` -> `transactions.id`
- `delivery_histories.transaction_id` -> `transactions.id`
- `stock_adjustments.item_id` -> `items.id`
- `stock_adjustments.requested_by` / `approved_by` -> `users.id`
- `notifications.recipient_id` -> `users.id`
- `activity_logs.user_id` -> `users.id`

## Installation Guide

### Prasyarat

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm
- Ekstensi PHP yang diperlukan Laravel

### Langkah Instalasi

1. Clone repository dan masuk ke folder project.

```bash
git clone <URL-REPOSITORY-LOGISTIX>
cd logistix
```

2. Instal dependency PHP.

```bash
composer install
```

3. Buat berkas environment.

```powershell
Copy-Item .env.example .env
```

4. Hasilkan application key.

```bash
php artisan key:generate
```

5. Gunakan SQLite pada `.env`.

```dotenv
DB_CONNECTION=sqlite
```

Jika file database belum tersedia:

```powershell
New-Item database/database.sqlite -ItemType File
```

6. Jalankan migrasi.

```bash
php artisan migrate
```

7. Instal dependency frontend.

```bash
npm install
```

Untuk autentikasi Google, tambahkan konfigurasi pada `.env`:

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

## How to Run

Menjalankan server, queue listener, log viewer, dan Vite secara bersamaan:

```bash
composer run dev
```

atau jalankan secara terpisah:

```bash
php artisan serve
```

```bash
npm run dev
```

Buka `http://127.0.0.1:8000`.

Untuk asset production:

```bash
npm run build
```

## Screenshots

### Halaman Login

![Halaman Login LogisTix](docs/screenshots/login.png)

### Dashboard Admin

![Dashboard Admin LogisTix](docs/screenshots/admin-dashboard.png)

### Manajemen Inventaris

![Manajemen Inventaris LogisTix](docs/screenshots/admin-inventory.png)

### Laporan Persediaan

![Laporan Persediaan LogisTix](docs/screenshots/admin-report.png)

### Dashboard Staff Logistik

![Dashboard Staff Logistik](docs/screenshots/staff-dashboard.png)

### Pencatatan Barang Masuk

![Pencatatan Barang Masuk LogisTix](docs/screenshots/staff-incoming.png)

## Testing

Pengujian menggunakan PHPUnit:

```bash
php artisan test
```

atau:

```bash
composer test
```

Repository menyediakan pengujian fitur untuk alur transaksi, filter, role dan keamanan, manajemen barang/supplier, serta operasi Staff Logistik.

- [TESTING_REPORT.md](TESTING_REPORT.md)
- [Laporan Black Box LogisTix](documentation/Laporan_Black_Box_LogisTix_Hasil_Pengujian.pdf)
- [Revisi Kompleksitas Backend dan Frontend](documentation/Revisi_Cyclomatic_Complexity_Backend_Frontend.pdf)
- [Revisi Kompleksitas Frontend](documentation/Revisi_Cyclomatic_Complexity_Frontend_LogisTix.pdf)

Konfigurasi PHPUnit menggunakan SQLite in-memory.

## Development Team

Informasi nama atau daftar anggota pengembang tidak tersedia secara eksplisit pada source code dan berkas dokumentasi project.

## License

Repository tidak menyediakan berkas lisensi khusus untuk aplikasi LogisTix dan tidak mencantumkan lisensi project secara eksplisit.

Package project menggunakan skeleton Laravel yang tercantum dengan lisensi MIT pada `composer.json`. Lisensi MIT tersebut hanya berlaku sesuai ketentuan package/framework yang dicakupnya, bukan sebagai pernyataan lisensi eksplisit untuk source code aplikasi LogisTix.
