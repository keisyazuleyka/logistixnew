# LogisTix

**LogisTix** adalah aplikasi manajemen logistik dan inventaris berbasis web untuk membantu pengelolaan stok barang, transaksi barang masuk dan keluar, proses pengiriman, data supplier, serta pelaporan persediaan.

Project ini dibangun dengan Laravel dan menggunakan SQLite sebagai database bawaan untuk pengembangan lokal.

## Project Overview

LogisTix menyediakan dua lingkungan operasional berdasarkan peran pengguna:

- **Admin** mengelola master data, pengguna, persetujuan penyesuaian stok, pengiriman, laporan, pengaturan sistem, dan log aktivitas.
- **Staff Logistik** menjalankan kegiatan gudang sehari-hari seperti pencatatan barang masuk dan keluar, picking, packing, pembaruan pengiriman, pemeriksaan stok, dan laporan harian.

Setiap transaksi mutasi menghasilkan kode transaksi harian, riwayat transaksi otomatis, pembaruan stok, serta notifikasi sesuai kondisi yang ditentukan sistem.

## Main Features

### Fitur Admin

- Dashboard admin beserta ringkasan aktivitas dan kondisi stok.
- Manajemen pengguna, role, jabatan, persetujuan akun, dan status akses.
- Manajemen barang beserta kategori, supplier, harga, dan ambang stok.
- Manajemen kategori barang.
- Manajemen supplier beserta kelas atau klasifikasi supplier.
- Pemantauan stok barang dan riwayat transaksi.
- Persetujuan atau penolakan permintaan penyesuaian stok dari Staff Logistik.
- Pemantauan dan pembaruan status pengiriman.
- Laporan persediaan dengan filter tanggal, jenis transaksi, status, supplier, dan barang.
- Ekspor laporan.
- Pusat notifikasi dan daftar riwayat aktivitas.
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
| **Admin** | Mengelola pengguna dan role, master barang/kategori/supplier, stok, persetujuan penyesuaian stok, pengiriman, laporan, pengaturan, notifikasi, dan log aktivitas. |
| **Staff Logistik** | Melihat barang, mencatat barang masuk dan keluar, melakukan picking/packing, memperbarui pengiriman, melihat riwayat, membuat laporan harian, dan mengajukan penyesuaian stok. |

Pemisahan akses diterapkan pada level route middleware. Pengguna Staff Logistik tidak dapat mengakses route dan aksi milik Admin, begitu pula sebaliknya.

Akun yang dibuat melalui registrasi dapat memerlukan persetujuan Admin sebelum dapat digunakan. Autentikasi Google juga tersedia melalui Laravel Socialite.

## System Workflow

1. Pengguna masuk melalui autentikasi email/password atau Google.
2. Sistem mengarahkan pengguna ke dashboard sesuai role:
   - `admin` menuju dashboard Admin.
   - `staff_logistic` menuju dashboard Staff Logistik.
3. Staff mencatat barang masuk atau keluar pada modul operasional.
4. Sistem menghasilkan kode transaksi unik harian:
   - Barang masuk: `IN-YYYYMMDD-XXX`
   - Barang keluar: `OUT-YYYYMMDD-XXX`
5. Sistem memperbarui stok barang dan membuat riwayat transaksi otomatis.
6. Untuk barang keluar, Staff dapat melanjutkan proses picking, packing, dan pembaruan status pengiriman.
7. Riwayat pengiriman dicatat pada setiap perubahan status.
8. Jika hasil hitung fisik berbeda dengan stok sistem, Staff mengirim permintaan penyesuaian.
9. Admin menyetujui atau menolak permintaan tersebut.
10. Jika disetujui, stok barang diperbarui sesuai jumlah fisik.
11. Sistem membuat notifikasi stok dan aktivitas, sedangkan Admin dapat memantau semuanya melalui laporan dan log.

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
│   │   ├── Controllers/       # Controller autentikasi, admin, staff, laporan, dan operasi
│   │   ├── Middleware/        # Middleware otorisasi role
│   │   └── Requests/          # Validasi request
│   ├── Models/                # Model Eloquent dan relasi database
│   ├── Services/              # Layanan transaksi stok, notifikasi, dan kode transaksi
│   └── Support/               # Utilitas filter rentang tanggal
├── database/
│   ├── migrations/            # Skema dan perubahan database
│   ├── seeders/               # Seeder database
│   ├── factories/             # Factory data pengujian
│   └── database.sqlite        # Database SQLite project
├── documentation/             # Laporan pengujian dan revisi kompleksitas
├── public/
│   ├── build/                 # Asset hasil build Vite
│   └── images/                # Logo dan ikon aplikasi
├── resources/
│   ├── css/                   # Sumber CSS
│   ├── js/                    # Sumber JavaScript
│   └── views/                 # Blade template Admin, Staff, autentikasi, dan profil
├── routes/
│   ├── web.php                # Route aplikasi dan pembatasan role
│   ├── auth.php               # Route autentikasi bawaan Laravel
│   └── console.php
├── tests/
│   ├── Feature/               # Pengujian alur, role, filter, dan fitur
│   └── Unit/                  # Pengujian unit
├── composer.json
├── package.json
├── phpunit.xml
└── artisan
```

## Database Structure

Database didasarkan pada migrasi Laravel dan mencakup tabel utama berikut:

| Tabel | Fungsi |
|---|---|
| `users` | Akun pengguna, role, jabatan, status persetujuan, dan identitas Google |
| `items` | Data barang, kategori, supplier, harga, stok, serta ambang minimum/maksimum |
| `categories` | Kategori barang |
| `suppliers` | Data supplier dan klasifikasinya |
| `supplier_classes` | Master kelas supplier |
| `transactions` | Transaksi barang masuk/keluar dan data pengiriman |
| `transaction_sequences` | Pengunci urutan kode transaksi harian |
| `transaction_histories` | Rekam mutasi stok beserta stok sebelum dan sesudah |
| `delivery_histories` | Riwayat perubahan status pengiriman |
| `stock_adjustments` | Permintaan penyesuaian stok oleh Staff dan keputusan Admin |
| `activity_logs` | Catatan aktivitas pengguna |
| `notifications` | Notifikasi per penerima |
| `system_settings` | Pengaturan nama gudang dan ambang stok default |

Relasi utama yang digunakan aplikasi antara lain:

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
- Ekstensi PHP yang diperlukan oleh Laravel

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

```bash
copy .env.example .env
```

Pada PowerShell, gunakan:

```powershell
Copy-Item .env.example .env
```

4. Hasilkan application key.

```bash
php artisan key:generate
```

5. Pastikan konfigurasi SQLite memiliki database yang tersedia.

```text
DB_CONNECTION=sqlite
```

Repository sudah menyertakan `database/database.sqlite`. Jika ingin membuat file baru secara manual pada Windows:

```powershell
New-Item database/database.sqlite -ItemType File
```

6. Jalankan migrasi database.

```bash
php artisan migrate
```

7. Instal dependency frontend.

```bash
npm install
```

Untuk penggunaan autentikasi Google, tambahkan konfigurasi berikut pada `.env`:

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

## How to Run

### Menjalankan mode pengembangan lengkap

Perintah berikut dari `composer.json` menjalankan server Laravel, queue listener, log viewer, dan Vite secara bersamaan:

```bash
composer run dev
```

### Menjalankan secara terpisah

Terminal 1:

```bash
php artisan serve
```

Terminal 2:

```bash
npm run dev
```

Buka aplikasi melalui URL yang ditampilkan oleh `php artisan serve`, secara bawaan `http://127.0.0.1:8000`.

Untuk membuat asset production:

```bash
npm run build
```

## Screenshots

Bagian screenshot dapat dilengkapi dengan tangkapan layar nyata dari tampilan aplikasi:

```text
![Dashboard Admin](docs/screenshots/admin-dashboard.png)
![Dashboard Staff Logistik](docs/screenshots/staff-dashboard.png)
![Manajemen Stok](docs/screenshots/manajemen-stok.png)
![Monitoring Pengiriman](docs/screenshots/monitoring-pengiriman.png)
```

Saat ini repository menyediakan logo dan ikon aplikasi pada `public/images/`, tetapi belum menyediakan folder tangkapan layar antarmuka. Tambahkan gambar ke folder `docs/screenshots/` sebelum menggunakan contoh Markdown di atas.

## Testing

Pengujian menggunakan PHPUnit. Jalankan seluruh pengujian dengan:

```bash
php artisan test
```

atau:

```bash
composer test
```

Repository menyediakan pengujian fitur untuk alur transaksi, filter laporan, role dan keamanan, manajemen barang/supplier, serta operasi Staff Logistik. Laporan pengujian yang tersedia di repository antara lain:

- [TESTING_REPORT.md](TESTING_REPORT.md)
- [Laporan Black Box LogisTix](documentation/Laporan_Black_Box_LogisTix_Hasil_Pengujian.pdf)
- [Revisi Kompleksitas Backend dan Frontend](documentation/Revisi_Cyclomatic_Complexity_Backend_Frontend.pdf)
- [Revisi Kompleksitas Frontend](documentation/Revisi_Cyclomatic_Complexity_Frontend_LogisTix.pdf)

Konfigurasi PHPUnit menggunakan SQLite in-memory untuk pengujian lokal.

## Development Team

Informasi nama atau daftar anggota pengembang tidak tersedia secara eksplisit pada source code dan berkas dokumentasi project.

## License

Repository tidak menyediakan berkas lisensi khusus untuk aplikasi LogisTix dan tidak mencantumkan lisensi project secara eksplisit.

Package project menggunakan skeleton Laravel yang tercantum dengan lisensi MIT pada `composer.json`. Lisensi MIT tersebut hanya berlaku sesuai ketentuan package/framework yang dicakupnya, bukan sebagai pernyataan lisensi eksplisit untuk source code aplikasi LogisTix.
