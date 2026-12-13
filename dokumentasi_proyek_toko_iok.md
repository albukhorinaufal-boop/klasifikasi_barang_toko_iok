# Dokumentasi Proyek Sistem Stok Toko IOK

Muhammad Naufal Al Bukhori · Versi 1.1 · 8 Desember 2026

## 1. Ringkasan

Sistem informasi manajemen stok berbasis web untuk Toko Kelontong IOK (Sapuro, Kota Pekalongan), dengan pengelompokan barang Fast, Medium, dan Slow Moving memakai K-Means.

- **Masalah:** restock masih berdasarkan perkiraan dan hafalan pemilik, sehingga berisiko stok habis atau menumpuk.
- **Tujuan:** mencatat barang dan transaksi, memantau stok, serta memberi dasar prioritas restock dari data penjualan.
- **Metode:** Rapid Application Development (RAD) yang memuat tahapan KDD.

## 2. Ruang Lingkup

**Termasuk:** login, dashboard, data barang, barang masuk, penjualan, pemantauan stok, impor CSV, pengelompokan K-Means, validasi pemilik, dan laporan.

**Tidak termasuk:** pembayaran digital, aplikasi mobile native, peran kasir atau admin, registrasi publik, prediksi penjualan, dan hitungan jumlah restock otomatis.

**Pengguna:** satu peran, yaitu pemilik toko.

## 3. Teknologi dan Struktur Folder

- Backend: PHP dan Laravel
- Basis data: MySQL
- Tampilan: Blade dan Tailwind CSS
- Format kode: Pint
- Eksperimen: Google Colab (Python, scikit-learn)
- Agent: Antigravity CLI dengan Laravel Boost dan Impeccable

```
app/Enums/             StockMovementType, ClusterLabel
app/Http/Controllers/
app/Http/Requests/
app/Models/
app/Services/          StockService, KMeansService, CsvImportService
database/migrations/   skema 8 tabel sistem
database/seeders/      OwnerSeeder
resources/views/
desain.md              diagram UML, ERD, prototipe
k-means/               referensi: dataset, algoritma, hasil
```

## 4. Ketentuan Penulisan Kode

### Komentar

- Komentar dipakai sesedikit mungkin, hanya untuk hal penting: alasan sebuah keputusan, aturan bisnis yang tidak terlihat dari kode, atau rumus K-Means.
- Tidak menulis komentar yang hanya mengulang isi kode, komentar pemisah hiasan, atau kode lama yang dinonaktifkan.
- Aturan ini berlaku untuk semua bentuk komentar (`//`, `/* */`, PHPDoc, dan komentar Blade) pada kode yang dibuat.
- Nama variabel dan fungsi dibuat jelas agar kode bisa dipahami tanpa komentar.

### Bahasa

- **Bahasa Inggris:** variabel, fungsi, class, file, route, tabel, kolom, dan komentar.
- **Bahasa Indonesia:** semua teks yang tampil di antarmuka, termasuk label, tombol, menu, pesan validasi, dan notifikasi.

| Bagian kode | Teks di layar |
|---|---|
| `products` | Data Barang |
| `stock_entries` | Barang Masuk |
| `sales` | Penjualan |
| `$minimumStock` | Stok Minimum |

## 5. Kebutuhan Fungsional

| Kode | Fitur | Perilaku utama | Selesai jika |
|---|---|---|---|
| F01 | Login | Masuk dan keluar; akun dibuat lewat seeder | Halaman lain tertutup tanpa login |
| F02 | Data barang | Tambah, ubah, nonaktifkan, cari | Kode barang unik; barang yang punya riwayat tidak terhapus |
| F03 | Barang masuk | Catat tanggal, barang, jumlah | Stok bertambah dan tercatat di mutasi |
| F04 | Penjualan | Input manual; satu nota berisi satu atau banyak barang | Stok berkurang; ditolak jika stok kurang |
| F05 | Pembatalan nota | Nota salah dibatalkan, bukan dihapus | Stok kembali; nota batal tidak dihitung |
| F06 | Pemantauan stok | Sisa stok, kartu stok, stok menipis | Peringatan muncul saat stok 5 pcs atau kurang |
| F07 | Impor CSV | Unggah, periksa, pratinjau, simpan | Baris salah dilaporkan; data tidak tersimpan setengah |
| F08 | Pengelompokan | Pilih periode, jalankan K-Means | Hasil tersimpan beserta centroid |
| F09 | Validasi pemilik | Tandai tiap barang sesuai atau tidak | Persentase kesesuaian tampil |
| F10 | Dashboard | Ringkasan penjualan, kategori, prioritas restock | Angka sama dengan data sumber |
| F11 | Laporan | Penjualan, stok, hasil klaster per periode | Bisa disaring tanggal dan diunduh CSV |

## 6. Kebutuhan Nonfungsional

- Bahasa Indonesia sederhana dan nyaman di layar ponsel.
- Password di-hash, form memakai CSRF, input divalidasi di server.
- Perubahan stok berjalan dalam transaksi basis data dengan penguncian baris.
- Hasil K-Means sama untuk data dan parameter yang sama.
- Basis data dicadangkan berkala.

## 7. Aturan Bisnis

1. Semua jumlah dalam **pcs**. Penjualan satu renceng diinput sebagai jumlah pcs di dalamnya.
2. Stok tidak boleh negatif.
3. Stok minimum **5 pcs**. Stok 5 atau kurang dianggap menipis.
4. Stok hanya berubah lewat barang masuk, penjualan, pembatalan, atau stok awal. Semuanya tercatat di mutasi.
5. Satu pembelian oleh satu pembeli dicatat sebagai satu nota.
6. Harga satuan disimpan di detail nota, sehingga perubahan harga tidak mengubah riwayat.
7. Prioritas restock: Fast Moving yang menipis di urutan teratas, lalu barang menipis lainnya.

## 8. Rancangan Basis Data

| Tabel | Kolom utama |
|---|---|
| `users` | name, email, password |
| `products` | code (unik), name, selling_price, stock, minimum_stock (default 5), is_active |
| `stock_entries` | product_id, entry_date, quantity, note |
| `sales` | transaction_number (unik), sale_date, total, cancelled_at |
| `sale_items` | sale_id, product_id, quantity, unit_price, subtotal |
| `stock_movements` | product_id, type, quantity, balance, reference, created_at |
| `clustering_runs` | start_date, end_date, k, iterations, scaling_params, centroids |
| `clustering_results` | clustering_run_id, product_id, total_quantity, frequency, revenue, normalized_values, cluster, label, is_valid |

Barang yang sama dalam satu nota digabung menjadi satu baris. Nilai uang disimpan sebagai bilangan bulat rupiah.

## 9. Alur Utama

**Penjualan:** isi nota → validasi stok → simpan nota dan detail → kurangi stok → catat mutasi. Jika satu langkah gagal, semua dibatalkan.

**Pengelompokan:** pilih periode → agregasi → K-Means → label → simpan → tampilkan → validasi pemilik.

## 10. Spesifikasi K-Means

**Periode:** dipilih pemilik, isian awal 3 bulan terakhir.

**Agregasi per barang** (nota batal tidak dihitung):

- Total kuantitas: jumlah pcs terjual
- Frekuensi: banyaknya nota berbeda yang memuat barang
- Omzet: jumlah subtotal

Barang tanpa penjualan tidak ikut K-Means dan ditampilkan sebagai **Tidak Terjual**.

**Praproses:** `log1p` pada ketiga fitur, lalu Min-Max ke 0 sampai 1. Jika maksimum sama dengan minimum, hasilnya 0.

**Centroid awal (deterministik):** urutkan barang menurut rata-rata tiga nilai ternormalisasi, lalu kode barang. Ambil urutan pertama, tengah, dan terakhir. Jika ada titik kembar, ambil titik berbeda terdekat dalam urutan.

**Iterasi:** k=3, jarak Euclidean, maksimum 300 iterasi. Berhenti saat keanggotaan tidak berubah. Jarak seri masuk ke centroid berindeks lebih kecil. Klaster kosong diisi titik yang paling jauh dari centroidnya.

**Syarat:** minimal 3 titik fitur yang berbeda. Jika kurang, proses ditolak dengan pesan yang jelas.

**Label:** rata-rata centroid tertinggi = Fast, tengah = Medium, terendah = Slow. Label bersifat relatif terhadap periode yang dipilih.

**Evaluasi:** Silhouette Score dan DBI dihitung di Colab untuk k=2 sampai 5, beserta WCSS. Perhitungan di dalam web bersifat opsional.

**Kecocokan dengan Python:** untuk data dan centroid awal yang sama (`init` berupa array, `n_init=1`), label tiap barang harus sama dan selisih centroid akhir maksimal 0,0001.

## 11. Format Impor CSV

- **Transaksi:** `date,transaction_number,product_code,quantity,unit_price`
- **Barang:** `code,name,selling_price,initial_stock`

Ketentuan:

- Tanggal berformat YYYY-MM-DD; angka tanpa titik ribuan.
- Kode barang harus sudah terdaftar; jumlah berupa bilangan bulat lebih dari 0.
- Nomor transaksi yang sudah ada ditolak agar tidak dobel.
- Impor riwayat lama tidak mengurangi stok sekarang; impor transaksi berjalan mengurangi stok. Pemilik memilih jenisnya sebelum mengunggah.

CSV rekap per barang hanya dipakai untuk memeriksa K-Means, bukan diimpor sebagai transaksi.

## 12. Halaman

| Halaman | Isi utama |
|---|---|
| Login | Email dan password |
| Dashboard | Prioritas restock paling atas, lalu ringkasan |
| Barang | Tabel, pencarian, form |
| Barang Masuk | Form dan riwayat |
| Penjualan | Input cepat banyak barang, riwayat, pembatalan |
| Stok | Sisa stok, filter menipis, kartu stok |
| Impor | Unggah, pratinjau, daftar kesalahan |
| Pengelompokan | Periode, hasil, grafik, validasi |
| Laporan | Filter dan unduh |

Setiap halaman punya keadaan kosong, pesan berhasil, dan pesan gagal. Kategori ditandai dengan teks, tidak hanya warna.

## 13. Tahapan Pengerjaan

| Tahap | Pekerjaan | Pelaksana | Status |
|---|---|---|---|
| 0. Persiapan | Proyek Laravel dan skill | Pemilik proyek | **Sudah dilakukan** |
| 1. Kebutuhan | Observasi, wawancara, daftar kebutuhan | Pemilik proyek | **Sudah dilakukan dan disetujui** |
| 2. Desain | Diagram UML, ERD, prototipe (`desain.md`) | Pemilik proyek dan agent | **Sudah dikerjakan** (disimpan di `desain.md`) |
| 3. Fondasi | Migration, model, seeder, login, layout | Agent | **Sudah dikerjakan** |
| 4. Inventori | F02 sampai F06 | Agent | **Sudah dikerjakan** |
| 5. Data | F07 | Agent | **Sudah dikerjakan** |
| 6. K-Means | F08 | Agent | **Sudah dikerjakan** |
| 7. Pelengkap | F09 sampai F11 | Agent | **Sudah dikerjakan** |
| 8. Pengujian black box | Menjalankan kasus uji | **Pemilik proyek** | Belum |
| 9. Implementasi di toko | Pemasangan, pelatihan, validasi klaster | **Pemilik proyek** | Belum |

Agent mengerjakan tahap secara berurutan. Agent tidak melakukan pengujian maupun implementasi di toko.

### Catatan Progres

- **Tahap 2 (Desain):** Diagram UML (Use Case, Activity, Sequence, Class), ERD beserta kamus data, dan prototipe wireframe 9 halaman telah disusun di `desain.md`.
- **Tahap 3 (Fondasi):**
  - **Migration & Enum:** 7 tabel proyek (`products`, `stock_entries`, `sales`, `sale_items`, `stock_movements`, `clustering_runs`, `clustering_results`) selesai dibuat dan dimigrasi ke MySQL (`db_sistem_manajemen_toko_iok`), dilengkapi enum `StockMovementType` dan `ClusterLabel`.
  - **Model & Factory:** 7 model Eloquent (`Product`, `StockEntry`, `Sale`, `SaleItem`, `StockMovement`, `ClusteringRun`, `ClusteringResult`) beserta relasi, cast, scope, dan factory selesai dibuat.
  - **Seeder:** `OwnerSeeder` dibuat dan dijalankan untuk akun pemilik toko (`Naufal Al Bukhori` / `albukhorinaufal@gmail.com`) dengan password ter-hash, tanpa registrasi publik.
  - **Login & Proteksi (F01):** `AuthenticatedSessionController`, `LoginRequest`, rate limiter login, proteksi route `auth`/`guest`, serta redirect halaman utama ke login/dashboard selesai dibuat.
  - **Layout Responsif:** Layout tamu (`layouts/guest`), halaman login (`auth/login`), layout utama (`layouts/app` dengan sidebar desktop, drawer & bilah navigasi bawah ponsel), komponen `flash-message` & `empty-state`, serta kerangka awal `dashboard` selesai dibuat dengan Tailwind CSS v4, telah dibuild via Vite, dan lolos Laravel Pint.
- **Tahap 4 (Inventori: F02–F06):**
  - **Layanan Stok (`StockService`):** Seluruh perubahan stok (stok awal, barang masuk, penjualan multi-item dengan penggabungan barang kembar, dan pembatalan nota) berjalan dalam transaksi basis data dengan penguncian baris (`lockForUpdate`), snapshot harga satuan, penolakan stok kurang, dan pencatatan mutasi `stock_movements`.
  - **F02 Data Barang:** Daftar barang dengan pencarian & filter status, tambah barang (termasuk stok awal opsional), ubah barang (tanpa edit stok langsung), serta nonaktifkan/aktifkan kembali tanpa menghapus riwayat.
  - **F03 Barang Masuk:** Form pencatatan barang masuk (mendukung pre-pilih barang dari tautan Isi Stok) dan riwayat barang masuk dengan filter tanggal.
  - **F04 & F05 Penjualan dan Pembatalan Nota:** Input cepat multi-barang dengan hitung subtotal/total otomatis, riwayat nota dengan filter tanggal & status, halaman detail nota, dan pembatalan nota yang mengembalikan stok serta mencatat mutasi pembatalan.
  - **F06 Pemantauan Stok & Kartu Stok:** Daftar sisa stok dengan filter Stok Menipis (`<= 5 pcs`), Kartu Stok kronologis per barang, serta sinkronisasi daftar Prioritas Restock di Dashboard.
- **Tahap 5 (Data: F07 Impor CSV):**
  - **Layanan Impor (`CsvImportService`):** Parsing CSV (dukungan UTF-8 BOM), validasi ketat header, format tanggal `YYYY-MM-DD`, angka bulat tanpa titik ribuan, cek duplikasi kode barang/nomor transaksi, cek stok lintas nota pada mode Transaksi Berjalan, pratinjau staging, serta penyimpanan utuh (*all-or-nothing*) dalam satu transaksi DB.
  - **Antarmuka (`/imports`):** Pilihan jenis impor Data Barang atau Data Transaksi, pilihan mode Riwayat Lama vs Transaksi Berjalan, unduh template CSV, daftar kesalahan per baris, pratinjau data, dan tombol simpan yang hanya aktif bila 0 kesalahan.
- **Tahap 6 (K-Means: F08 Pengelompokan):**
  - **Layanan K-Means (`KMeansService`):** Agregasi penjualan aktif per periode (mengecualikan nota batal), transformasi `log1p`, normalisasi Min-Max `[0, 1]`, pengecekan minimal 3 titik fitur unik, pemilihan centroid awal deterministik, iterasi Euclidean (`k=3`, maks 300 iterasi, penanganan jarak seri & klaster kosong), pelabelan `Fast Moving` / `Medium Moving` / `Slow Moving`, serta penyimpanan ke `clustering_runs` & `clustering_results`. Terverifikasi cocok 100% (0 selisih label, selisih centroid maks `0,00000045`) terhadap implementasi Python pada `raw_data_toko_iok.csv`.
  - **Antarmuka (`/clustering`):** Pemilihan periode (bawaan 3 bulan terakhir), pemilih riwayat eksekusi, ringkasan jumlah per kategori, grafik distribusi & sebaran klaster + centroid (SVG), tabel centroid akhir, tabel hasil berfilter kategori/pencarian, serta daftar barang **Tidak Terjual**.
- **Tahap 7 (Pelengkap: F09–F11):**
  - **F09 Validasi Pemilik:** Penandaan tiap barang *Sesuai* / *Tidak Sesuai* (`PATCH /clustering/results/{clusteringResult}/validate`), filter status validasi, serta tampilan ringkasan dan persentase kesesuaian pemilik di `/clustering`.
  - **F10 Dashboard:** Prioritas Restock paling atas (Fast Moving menipis di urutan pertama), ringkasan barang aktif, stok menipis, nota & pcs terjual serta omzet bulan ini (hanya nota aktif), dan ringkasan kategori klaster terakhir beserta persentase kesesuaian.
  - **F11 Laporan (`/reports`):** Tiga tab laporan (Penjualan per rentang tanggal, Stok barang aktif/menipis, dan Hasil Klaster per periode) lengkap dengan unduh CSV (`GET /reports/export`). Seluruh tahapan tugas agent (Tahap 2–7) selesai; siap masuk Tahap 8 (pengujian black box oleh pemilik proyek).

## 14. Penggunaan Skill

| Pekerjaan | Skill |
|---|---|
| Migration, model, controller, validasi, service | `laravel-best-practices` |
| Styling Blade dan responsif | `tailwindcss-development` |
| Konteks produk dan arah desain | `impeccable` (init) |
| Tinjauan tampilan | `impeccable` (critique, audit) |
| Perapian akhir tampilan | `impeccable` (polish) |
| Menyederhanakan halaman yang ramai | `impeccable` (distill) |
| Mencatat konvensi, setelah tahap 4 | `infer-conventions` |

## 15. Pengujian (Dilakukan Pemilik Proyek)

Metode: **black box testing** dengan Equivalence Partitioning. Bagian ini bukan tugas agent.

| Masukan | Valid | Tidak valid |
|---|---|---|
| Login | Email dan password benar | Kosong atau salah |
| Jumlah jual | 1 sampai stok tersedia | 0, negatif, desimal, melebihi stok |
| Periode | Awal tidak melewati akhir | Awal setelah akhir, periode tanpa data |
| File impor | CSV sesuai format | Kosong, format lain, kolom kurang |

## 16. Definisi Selesai (untuk Agent)

- Memenuhi kriteria pada bagian 5.
- Mengikuti ketentuan kode pada bagian 4.
- Pint sudah dijalankan.
- Tampilan menyesuaikan layar ponsel dan desktop.
- Tidak menambah fitur di luar cakupan.
- Data contoh diberi tanda dan dipisah dari data penelitian.
