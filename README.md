<p align="center">
  <img src="public/images/logo-iok.webp" alt="Logo Toko IOK" width="150">
</p>

<h1 align="center">Sistem Manajemen Stok Toko IOK</h1>

<p align="center">
  Aplikasi berbasis web untuk mengelola barang, transaksi, dan persediaan,
  serta mengelompokkan barang berdasarkan pola penjualannya.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3 atau lebih baru">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
  <img src="https://img.shields.io/badge/Database-MySQL-4479A1?logo=mysql&logoColor=white" alt="MySQL">
</p>

<p align="center">
  <strong>Pembuat:</strong> Naufal Al Bukhori
  &nbsp;·&nbsp;
  <strong>NIM:</strong> 102230014
</p>

---

## Tentang Proyek

Sistem Manajemen Stok Toko IOK adalah aplikasi untuk membantu pencatatan barang dan penjualan di Toko Kelontong IOK, Sapuro, Kota Pekalongan. Selain memantau persediaan, aplikasi mengolah data penjualan dengan metode **K-Means** untuk mengelompokkan barang menjadi *Fast Moving*, *Medium Moving*, dan *Slow Moving*.

Pengelompokan tersebut membantu pemilik memahami pola penjualan dan menentukan prioritas pemeriksaan stok. Hasilnya merupakan analisis historis, bukan prediksi penjualan atau perhitungan otomatis jumlah pemesanan.

## Fitur

- **Dashboard** — ringkasan penjualan, kondisi stok, dan prioritas restock.
- **Data barang** — pencarian, pengelolaan harga, dan pengaktifan atau penonaktifan barang.
- **Barang masuk** — pencatatan penambahan persediaan dan riwayat stok.
- **Transaksi penjualan** — nota dengan beberapa barang, riwayat penjualan, dan pembatalan nota.
- **Pemantauan stok** — daftar stok menipis dan kartu stok per barang.
- **Impor CSV** — pratinjau dan validasi data barang maupun transaksi sebelum disimpan.
- **Analisis K-Means** — pengelompokan barang dari data penjualan pada periode pilihan.
- **Laporan** — laporan penjualan, stok, dan hasil clustering yang dapat diunduh.
- **Autentikasi** — halaman aplikasi dilindungi login dan akses fitur mengikuti peran pengguna.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Antarmuka | Blade, Tailwind CSS 4, Vite |
| Basis data | MySQL |
| Pengujian | PHPUnit |

## Persyaratan

- PHP 8.3 atau lebih baru beserta ekstensi yang dibutuhkan Laravel.
- Composer.
- Node.js dan npm.
- MySQL.

## Menjalankan Secara Lokal

### 1. Ambil kode dan pasang dependensi

```bash
git clone https://github.com/albukhorinaufal-boop/klasifikasi_barang_toko_iok.git
cd klasifikasi_barang_toko_iok
composer install
npm ci
```

### 2. Siapkan konfigurasi aplikasi

Salin `.env.example` menjadi `.env`.

PowerShell:

```powershell
Copy-Item .env.example .env
```

macOS atau Linux:

```bash
cp .env.example .env
```

Buat basis data MySQL, lalu sesuaikan pengaturan koneksi dan akun pemilik di `.env`:

```dotenv
APP_NAME="Sistem Manajemen Stok Toko IOK"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=nama_pengguna
DB_PASSWORD=password_database

OWNER_NAME="Nama Pemilik"
OWNER_EMAIL="pemilik@example.com"
OWNER_PASSWORD="gunakan-password-kuat"
```

Ganti nilai contoh dengan konfigurasi lokal Anda. `OWNER_NAME`, `OWNER_EMAIL`, dan `OWNER_PASSWORD` diperlukan untuk membuat akun pemilik saat menjalankan seeder. Jangan membagikan atau mengunggah file `.env`.

### 3. Siapkan aplikasi dan basis data

```bash
php artisan key:generate
php artisan migrate --seed
npm run build
```

Seeder membuat akun pemilik berdasarkan nilai `OWNER_*` di `.env`. Akun admin bersifat opsional; jika ingin membuatnya, isi pasangan `ADMIN_1_NAME`, `ADMIN_1_EMAIL`, dan `ADMIN_1_PASSWORD` sebelum seeding.

### 4. Jalankan aplikasi

Jalankan server Laravel:

```bash
php artisan serve
```

Untuk pengembangan antarmuka dengan hot reload, jalankan perintah berikut di terminal terpisah:

```bash
npm run dev
```

Buka `http://127.0.0.1:8000`, lalu masuk menggunakan akun pemilik yang telah dikonfigurasi.

## Mengimpor Data CSV

Setelah masuk, buka menu **Impor**. Pilih jenis data, unggah CSV, periksa pratinjau dan pesan validasi, lalu simpan jika semua baris valid. Template juga dapat diunduh dari halaman tersebut.

### Data barang

Urutan kolom:

```csv
code,name,selling_price,initial_stock
BRG-001,Contoh Barang,5000,20
```

### Data transaksi

Urutan kolom:

```csv
date,transaction_number,product_code,quantity,unit_price
2026-11-01,TRX-20261101-0001,BRG-001,2,5000
```

Tanggal menggunakan format `YYYY-MM-DD`; nilai harga dan jumlah berupa angka tanpa pemisah ribuan. Kode barang pada transaksi harus sudah terdaftar. Pilih mode impor yang sesuai: **Riwayat Lama** untuk memasukkan transaksi historis tanpa mengubah stok saat ini, atau **Transaksi Berjalan** untuk mencatat transaksi yang memengaruhi stok.

Contoh berkas CSV tersedia di [data barang](data_barang_toko_iok.csv) dan [data transaksi](data_transaksi_toko_iok.csv).

## Pengelompokan Barang

Analisis menggunakan tiga ukuran penjualan per barang: total jumlah terjual, frekuensi nota, dan omzet selama periode yang dipilih. Nilai fitur ditransformasikan dan dinormalisasi sebelum diproses dengan K-Means (`k = 3`). Barang yang tidak memiliki penjualan pada periode tersebut ditampilkan sebagai **Tidak Terjual**.

Label *Fast*, *Medium*, dan *Slow Moving* bersifat relatif terhadap barang dan periode yang dianalisis. Karena itu, hasil beberapa periode tidak selalu dapat dibandingkan tanpa mempertimbangkan rentang waktunya.

## Pengujian

Jalankan rangkaian pengujian dengan:

```bash
php artisan test
```

## Struktur Proyek

```text
app/
  Http/Controllers/   Pengendali halaman dan alur aplikasi
  Models/             Model Eloquent
  Services/           Layanan stok, impor CSV, dan K-Means
database/
  migrations/         Skema basis data
  seeders/            Seeder akun dan data
resources/views/      Tampilan Blade
routes/web.php        Rute aplikasi
public/images/        Logo dan aset publik
```

## Dokumentasi Lain

- [Dokumentasi proyek](dokumentasi_proyek_toko_iok.md)
- [Dokumen desain](desain.md)
"# sistem_manajemen_toko_iok" 
"# sistem_manajemen_toko_iok" 
