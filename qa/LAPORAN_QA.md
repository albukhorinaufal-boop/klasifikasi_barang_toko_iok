# Laporan QA — Sistem Stok Toko Kelontong IOK

- **Tanggal Uji:** 8 Desember 2026
- **Acuan:** `dokumentasi_proyek_toko_iok.md` (F01–F11, Bagian 4–12)
- **Lingkungan Uji:**
  - Server QA terisolasi: `http://127.0.0.1:8099` (`DB_DATABASE=toko_iok_qa`)
  - Browser nyata: **Google Chrome 158.0.8127.36** (headless via Chrome DevTools Protocol / CDP) pada viewport desktop (`1440×900`) dan ponsel (`360×800`)
  - Isolasi data: database utama (`db_sistem_manajemen_toko_iok`) terverifikasi tidak tersentuh (`products=0`, `sales=0`); folder `k-means/` tidak tersentuh; seluruh data uji memakai awalan `QA-`.
  - Kode aplikasi: **tidak ada perubahan kode** selama QA.
- **Ringkasan Hasil:**
  - **Lulus:** 45 kasus
  - **Gagal:** 3 kasus (`QA-IMP-02`, `QA-UI-02`, `QA-AUTH-08`)
  - **Belum Diuji:** 5 area (tercatat rinci di Bagian 4)
  - **Log Laravel (`storage/logs/laravel.log`):** 0 baris error baru.
  - **Uncaught JS Exception / HTTP 500:** 0 kejadian (1 pesan console browser berasal dari status HTTP `429` yang memang disengaja pada uji rate limiting `QA-AUTH-08`).

---

## 1. Inventarisasi Halaman, Tautan, Form, Tombol, Filter, dan Unduhan

| No | Halaman & Rute | Tautan & Navigasi | Form & Masukan | Tombol Aksi | Filter & Pencarian | Unduhan |
|---|---|---|---|---|---|---|
| 1 | **Login** (`GET /login`, `POST /login`) | — (tanpa registrasi publik) | `email`, `password`, `remember` | `Tampilkan`/`Sembunyikan`, `Masuk` | — | — |
| 2 | **Layout Utama** (`layouts/app`) | Sidebar 4 kelompok (`Dashboard`, `Data Barang`; **Transaksi**: `Penjualan`, `Barang Masuk`; **Stok**: `Pemantauan Stok`, `Impor CSV`; **Analisis**: `Pengelompokan K-Means`, `Laporan`); navigasi bawah ponsel (`Dashboard`, `Penjualan`, `Stok`, `Menu`); drawer ponsel | Form logout (`POST /logout`) | `Keluar`, tombol buka/tutup drawer, tombol tutup flash alert | — | — |
| 3 | **Dashboard** (`GET /dashboard`) | `Catat Penjualan`, `Lihat semua` (stok menipis), `Isi Stok`, `Buka Pengelompokan`, `Lihat Laporan`, CTA keadaan kosong (`Tambah Barang`, `Impor CSV`, `Lihat Pemantauan Stok`) | — | — | — | — |
| 4 | **Data Barang** (`GET /products`, `GET /products/create`, `POST /products`, `GET /products/{product}/edit`, `PUT /products/{product}`, `PATCH /products/{product}/toggle-active`) | `Tambah Barang`, `Ubah`, `Kembali`, `Reset`, tautan pagination | Tambah: `code`, `name`, `selling_price`, `initial_stock`, `minimum_stock`; Ubah: `code`, `name`, `selling_price`, `minimum_stock` (`current_stock` terkunci); Toggle aktif/nonaktif | `Cari`, `Simpan Barang`, `Simpan Perubahan`, `Nonaktifkan`/`Aktifkan`, `Batal` | `search` (kode/nama), `status` (`active`/`inactive`/`all`) | — |
| 5 | **Barang Masuk** (`GET /stock-entries`, `POST /stock-entries`) | `Tambah Barang` (keadaan kosong), `Reset`, tautan pagination | `entry_date` (`dd/mm/yyyy`), `product_id`, `quantity`, `note` | `Simpan Barang Masuk`, `Filter`, tombol kalender | `start_date`, `end_date` (`dd/mm/yyyy`) | — |
| 6 | **Penjualan & Detail Nota** (`GET /sales`, `GET /sales/create`, `POST /sales`, `GET /sales/{sale}`, `POST /sales/{sale}/cancel`) | `Catat Penjualan`, `Detail`, `Kembali`, `Reset`, tautan pagination | Buat nota: `sale_date` (`dd/mm/yyyy`), baris dinamis `items[][product_id]`, `items[][quantity]`; Pembatalan nota (`POST /sales/{sale}/cancel`) | `Tambah Baris Barang`, hapus baris (`×`), `Simpan Nota`, `Batalkan` / `Batalkan Nota`, `Filter` | `search` (nomor nota), `start_date`, `end_date` (`dd/mm/yyyy`), `status` (`all`/`active`/`cancelled`) | — |
| 7 | **Pemantauan Stok & Kartu Stok** (`GET /stocks`, `GET /stocks/{product}/card`) | Tab `Semua Barang`, `Stok Menipis`, `Kartu Stok`, `Isi Stok`, `Catat Barang Masuk`, `Kembali ke Stok`, `Tambah Stok Masuk`, `Reset`, pagination | — | `Cari`, `Filter` | `/stocks`: `filter` (`all`/`low`), `search`; `/stocks/{product}/card`: `start_date`, `end_date` (`dd/mm/yyyy`) | — |
| 8 | **Impor CSV** (`GET /imports`, `POST /imports/preview`, `POST /imports/commit`, `POST /imports/cancel`, `GET /imports/template/{type}`) | `Template Barang (.csv)`, `Template Transaksi (.csv)` | Pratinjau: `type` (`products` bawaan / `transactions`), `mode` (`historical`/`live`, tampil hanya untuk `transactions`), `file` (`.csv`); Commit & Cancel | `Pilih Berkas`, `Periksa & Pratinjau`, `Bersihkan Pratinjau`, `Simpan Semua Data` (aktif hanya bila 0 error) | — | `template_barang.csv`, `template_transaksi.csv` |
| 9 | **Pengelompokan K-Means & Validasi** (`GET /clustering`, `GET /clustering/check-period`, `POST /clustering/run`, `PATCH /clustering/results/{clusteringResult}/validate`) | CTA keadaan kosong (`Catat Penjualan`, `Impor CSV`), `Reset Filter`, pagination | Jalankan K-Means: `start_date`, `end_date` (`dd/mm/yyyy`); Validasi per barang: `is_valid` (`1`/`0`) | `Jalankan K-Means` (nonaktif bila `< 3` titik unik), `Sesuai`, `Tidak Sesuai`, `Filter` | `run` (riwayat proses), `label` (`all`/Fast/Medium/Slow), `validation` (`all`/`pending`/`valid`/`invalid`), `search` | — |
| 10 | **Laporan** (`GET /reports`, `GET /reports/export`) | Tab `Laporan Penjualan`, `Laporan Stok`, `Laporan Hasil Klaster`, nomor nota ke `/sales/{sale}`, CTA keadaan kosong, pagination | — | `Terapkan`, `Unduh CSV` (nonaktif bila data kosong) | Penjualan: `start_date`, `end_date` (`dd/mm/yyyy`); Stok: `stock_filter` (`all`/`low`), `search`; Klaster: `run`, `label` | `laporan_penjualan_*.csv`, `laporan_stok_*.csv`, `laporan_klaster_*.csv` |

---

## 2. Hasil Eksekusi Kasus Uji (Equivalence Partitioning & Batas Nilai)

| ID | Fitur | Langkah | Hasil Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| QA-AUTH-01 | Akses Tanpa Login (F01) | Buka 11 rute internal (`/`, `/dashboard`, `/products`, `/products/create`, `/stock-entries`, `/sales`, `/sales/create`, `/stocks`, `/imports`, `/clustering`, `/reports`) tanpa sesi login | Seluruh rute mengarah ke `/login` | Seluruh 11 rute redirect ke `/login` | **Lulus** |
| QA-AUTH-02 | Login Kosong (F01) | Buka `/login`, kosongkan email & kata sandi, klik `Masuk` | Muncul pesan validasi bahasa Indonesia | Tampil pesan `"Email wajib diisi."` | **Lulus** |
| QA-AUTH-03 | Login Format Email Salah (F01) | Isi email `bukan-email`, kata sandi `123456`, klik `Masuk` | Muncul pesan `"Format email tidak valid."` | Tampil pesan `"Format email tidak valid."` | **Lulus** |
| QA-AUTH-04 | Login Password Salah & Toggle Sandi (F01) | Klik `Tampilkan` pada kolom kata sandi, isi email benar & sandi salah, klik `Masuk` | Tipe input berubah menjadi `text`, login ditolak dengan pesan bahasa Indonesia | `input.type="text"`, tampil `"Email atau kata sandi tidak sesuai."` | **Lulus** |
| QA-AUTH-05 | Login Valid & Intended Redirect (F01) | Login valid setelah sesi tamu terakhir mengakses `/reports` | Diarahkan ke URL tujuan (`/reports`) dengan notifikasi selamat datang | Redirect ke `/reports`, tampil `"Selamat datang, Naufal Al Bukhori."` | **Lulus** |
| QA-AUTH-06 | Akses `/login` Saat Sudah Login (F01) | Buka `/login` dalam kondisi sudah masuk | Diarahkan ke `/dashboard` | Redirect ke `/dashboard` | **Lulus** |
| QA-AUTH-07 | Logout & Proteksi Pasca Logout (F01) | Klik `Keluar` di sidebar lalu buka `/dashboard` | Redirect ke `/login` dengan notifikasi keluar; `/dashboard` kembali tertutup | Redirect `/login`, tampil `"Anda telah keluar dari sistem."`, `/dashboard` redirect ke `/login` | **Lulus** |
| QA-AUTH-05B | Login Valid Langsung ke Dashboard (F01) | Buka `/login` langsung setelah logout lalu login valid | Diarahkan ke `/dashboard` | Redirect ke `/dashboard` | **Lulus** |
| QA-PROD-01 | Keadaan Kosong Data Barang (F02) | Buka `/products` saat belum ada data barang | Tampil keadaan kosong kontekstual dengan tombol `Tambah Barang Pertama` dan `Impor CSV` | Tampil sesuai harapan | **Lulus** |
| QA-PROD-02 | Validasi Barang Kosong/0/Negatif (F02) | Submit `/products/create` dengan kode kosong, nama kosong, harga `0`, stok awal `-1`, stok minimum `-2` | Semua ditolak dengan pesan validasi bahasa Indonesia | Seluruh pesan validasi tampil sesuai aturan | **Lulus** |
| QA-PROD-03 | Validasi Teks Panjang, Desimal & Sangat Besar (F02) | Submit kode 55 karakter, nama 160 karakter, harga `999999999999`, stok awal `2.5` | Ditolak rapi tanpa HTTP 500 dengan pesan bahasa Indonesia | Ditolak dengan pesan batas karakter, batas maksimum, dan bilangan bulat pcs | **Lulus** |
| QA-PROD-04 | Tambah Barang Karakter Khusus/XSS & Stok Awal (F02) | Tambah `QA-001` bernama `QA-Teh 'Asli' & <script>window.__xss=1</script>`, harga `5000`, stok awal `10` | Tersimpan aman, skrip tidak tereksekusi (`window.__xss` false), mutasi `INIT-QA-001` tercatat | `xss=false`, `stock=10`, 1 baris `stock_movements` (`INIT-QA-001`) | **Lulus** |
| QA-PROD-05 | Kode Barang Ganda (F02) | Tambah barang baru dengan kode `QA-001` yang sudah ada | Ditolak dengan pesan `"Kode barang sudah digunakan."` | Ditolak dengan pesan `"Kode barang sudah digunakan."` | **Lulus** |
| QA-PROD-06 | Batas Nilai Stok 5, 6, 0 & Karakter Formula (F02) | Tambah `QA-002` (stok 5), `QA-003` (stok 6), `QA-004` (stok 0), `QA-005` (nama `=SUM(1+1) QA-Formula`) | Keempat barang tersimpan dengan stok masing-masing | Total 5 barang `QA-*` tersimpan sesuai nilai | **Lulus** |
| QA-PROD-07 | Ubah Barang & Kunci Edit Stok (F02) | Buka ubah `QA-001`, periksa input stok terkunci, ubah harga menjadi `5500` | Input `current_stock` `disabled`, harga berubah menjadi `5500`, stok tetap `10` | `stockDisabled=true`, `selling_price=5500`, `stock=10` | **Lulus** |
| QA-PROD-08 | Refresh & Tombol Back Pasca Submit (F02) | Setelah redirect simpan ubah barang, lakukan reload lalu tekan `history.back()` | Tidak terjadi duplikasi data (pola PRG) dan navigasi kembali normal | Reload tetap di `/products` (jumlah barang tetap 5), `back` kembali ke `/products/1/edit` tanpa error | **Lulus** |
| QA-PROD-09 | Cari Wildcard `%` & Nonaktifkan/Aktifkan (F02) | Cari `%` di `/products`; nonaktifkan `QA-001` (nama mengandung `'` & `<script>`), lalu aktifkan kembali dari filter `Nonaktif` | `%` tidak memunculkan seluruh barang; dialog konfirmasi berjalan aman; status `is_active` berubah tanpa menghapus data | `wildcardEscaped=true`, dialog konfirmasi muncul aman, `is_active` berubah `false` lalu `true` | **Lulus** |
| QA-PROD-10 | Klik Ganda Simpan Barang (F02) | Klik ganda tombol `Simpan Barang` untuk `QA-DBL-01` | Hanya 1 baris tersimpan tanpa HTTP 500 | `count=1`, `http500=0` | **Lulus** |
| QA-ENT-01 | Validasi Barang Masuk Tanggal & Jumlah Salah (F03) | Submit `/stock-entries` dengan tanggal `31/02/2026` dan jumlah `0` | Ditolak dengan pesan format `dd/mm/yyyy` dan minimal 1 pcs | Tampil pesan format `dd/mm/yyyy` dan minimal 1 pcs | **Lulus** |
| QA-ENT-02 | Barang Masuk Valid & Mutasi Stok (F03) | Catat masuk `QA-004` `+10 pcs` tanggal `01/12/2026`, catatan `QA-Restock awal` | Stok `QA-004` naik `0 -> 10` dan tercatat di `stock_movements` (`entry`, `+10`, saldo `10`) | `stock=10`, mutasi `{type:"entry", quantity:10, balance:10}` | **Lulus** |
| QA-ENT-03 | Klik Ganda Simpan Barang Masuk (F03) | Klik ganda tombol `Simpan Barang Masuk` (+5 pcs pada `QA-004`) | Hanya 1 catatan masuk tersimpan | Penambahan baris `stock_entries`: `1` (sebelum `1`, sesudah `2`) | **Lulus** |
| QA-SALE-01 | Penjualan Melebihi Stok (F04) | Jual `6 pcs` `QA-002` saat stok tersedia `5 pcs` | Ditolak dengan pesan stok tidak mencukupi dan stok tetap `5` | Pesan stok tidak mencukupi tampil, `stock=5` | **Lulus** |
| QA-SALE-02 | Validasi Penjualan Tanggal Salah & Desimal (F04) | Submit `/sales/create` dengan tanggal `99/99/2026` dan jumlah `1.5` | Ditolak dengan pesan validasi bahasa Indonesia | Pesan format `dd/mm/yyyy` dan peringatan daftar barang tampil | **Lulus** |
| QA-SALE-03 | Penjualan Batas Stok 6 → 5 (F04) | Jual `1 pcs` `QA-003` (stok awal `6 pcs`) | Nota tersimpan dan stok `QA-003` turun tepat menjadi `5 pcs` | `stock=5` | **Lulus** |
| QA-SALE-04 | Penjualan Multi-Item, Penggabungan Kembar & Snapshot Harga (F04) | Jual `QA-001` (baris 1: 2 pcs, baris 2: 3 pcs) dan `QA-002` (1 pcs); ubah harga `QA-001` ke `7000`; buka detail nota | Hitung JS `Rp 30.500`; `QA-001` digabung menjadi 1 baris (total 2 baris); stok berkurang (`QA-001=5`, `QA-002=4`); harga di detail nota tetap `Rp 5.500` | `liveTotal="Rp 30.500"`, `items=2`, `total=30500`, `QA-001=5`, `QA-002=4`, detail nota menampilkan `Rp 5.500` | **Lulus** |
| QA-SALE-05 | Klik Ganda Simpan Nota Penjualan (F04) | Klik ganda tombol `Simpan Nota` pada penjualan 1 pcs `QA-002` | Hanya 1 nota tersimpan | Penambahan nota: `1` (sebelum `2`, sesudah `3`) | **Lulus** |
| QA-CANCEL-01 | Pembatalan Nota & Tolak Pembatalan Kedua Kali (F05) | Batalkan nota multi-item lalu kirim POST pembatalan kedua untuk nota yang sama | Batal pertama mengembalikan stok `QA-001` menjadi `10`; batal kedua ditolak dan stok tetap `10` | `cancelled=true`, stok `10` setelah batal ke-1 dan tetap `10` setelah percobaan ke-2 (pesan `"sudah dibatalkan sebelumnya"`) | **Lulus** |
| QA-STK-01 | Pemantauan Stok Menipis & Kartu Stok (F06) | Buka `/stocks?filter=low` lalu buka Kartu Stok `QA-001` | Filter menipis hanya memuat barang `<= 5 pcs` (`QA-002`, `QA-003`), tidak memuat `QA-001` (`10 pcs`); Kartu Stok memuat mutasi Stok Awal, Penjualan, dan Pembatalan | Filter menipis akurat dan Kartu Stok memuat seluruh mutasi | **Lulus** |
| QA-IMP-01 | UX Default & Toggle Mode Impor CSV (F07) | Buka `/imports`, cek radio bawaan, klik `Data Transaksi`, lalu kembali ke `Data Barang` | `Data Barang` terpilih pertama & bawaan; opsi pengaruh stok tersembunyi untuk Barang dan muncul untuk Transaksi; tombol file berbahasa Indonesia | `default=products`, `hiddenInit=true`, `visTx=true`, `hiddenAgain=true`, teks panduan & `Pilih Berkas` tampil | **Lulus** |
| QA-IMP-02 | Impor CSV Kosong (F07) | Unggah berkas CSV 0 byte (`empty.csv`) pada `/imports` | Ditolak dengan pesan jelas bahwa berkas CSV kosong (bukan dianggap format salah) dan pratinjau lama tidak membingungkan | Validasi form menolak dengan `"Berkas harus berupa format CSV."` (`pesanKosong=false`), bukan pesan berkas kosong (**lihat BUG-01**) | **Gagal** |
| QA-IMP-03 | Impor CSV Kolom Salah (F07) | Unggah CSV barang dengan header `kode,nama,harga` | Dilaporkan header tidak sesuai dan tidak tersimpan | Tampil `"Header kolom CSV tidak sesuai..."` | **Lulus** |
| QA-IMP-04 | Impor CSV Barang Campur Valid/Salah (F07) | Unggah CSV berisi 1 baris valid (`QA-PARTIAL-OK`) + baris kode ganda, angka bertitik (`5.000`), dan stok `-1` | Semua kesalahan dilaporkan, tombol simpan nonaktif, `QA-PARTIAL-OK` tidak tersimpan | `partialExists=false`, `Impor ditahan` tampil | **Lulus** |
| QA-IMP-05 | Impor CSV Barang Valid (F07) | Unggah `valid_products.csv` (6 barang `QA-CSV-01`–`06`), periksa nama berkas tampil, pratinjau, lalu klik `Simpan Semua Data` | Nama berkas tampil; 6 barang tersimpan penuh | `shownFile="valid_products.csv"`, 6 barang tersimpan di DB | **Lulus** |
| QA-IMP-06 | Impor CSV Transaksi Salah (No Partial Save) (F07) | Unggah CSV transaksi campur baris valid (`QA-TRX-PARTIAL`) + tanggal `2026-02-30` + nomor nota dobel + kode tak terdaftar + qty `0` | Semua kesalahan dilaporkan dan `QA-TRX-PARTIAL` tidak tersimpan | `partialSaved=false`, semua jenis error tampil | **Lulus** |
| QA-IMP-07 | Impor Riwayat Lama & Batal Tanpa Inflasi Stok (F07/F05) | Impor `hist_tx.csv` mode **Riwayat Lama**, lalu batalkan nota `QA-HIST-CANCEL` (50 pcs `QA-CSV-05`) | Stok `QA-CSV-01` tetap `4`; pembatalan nota riwayat tidak menambah stok `QA-CSV-05` (tetap `25`) | `QA-CSV-01` tetap `4`, `QA-CSV-05` tetap `25` | **Lulus** |
| QA-IMP-08 | Impor Transaksi Berjalan (F07) | Impor mode **Transaksi Berjalan** `10 pcs` `QA-CSV-01` (stok `4`), lalu impor valid `2 pcs` `QA-CSV-01` | `10 pcs` ditolak (stok kurang); `2 pcs` berhasil dan stok `QA-CSV-01` turun `4 -> 2` | `overRejected=true`, `stockAfterLive=2` | **Lulus** |
| QA-KM-01 | K-Means Data Kurang, Periode Terbalik & Nilai Kembar (F08) | Uji periode kosong (`01/01/2020–10/01/2020`), terbalik (`08/12/2026–01/11/2026`), dan nilai kembar (`01/09/2026–05/09/2026`: 3 barang bernilai identik = 1 titik unik) | Tombol `Jalankan K-Means` nonaktif pada ketiganya dengan keterangan jelas | Ketiganya menonaktifkan tombol; periode kembar menampilkan `"3 barang memiliki penjualan pada periode terpilih (1 titik fitur berbeda). Minimal 3 titik fitur berbeda diperlukan..."` | **Lulus** |
| QA-KM-02 | K-Means Valid, Nota Batal, Tidak Terjual & Deterministik (F08) | Jalankan K-Means dua kali berurutan pada `01/10/2026–08/12/2026` | Nota batal (`QA-HIST-CANCEL`) tidak dihitung (`QA-CSV-05` qty=`1`); `QA-CSV-06` masuk **Barang Tidak Terjual**; hasil run 1 & run 2 identik | `csv05Qty=1`, `QA-CSV-06` di Tidak Terjual, label & centroid run 1 dan run 2 identik 100% | **Lulus** |
| QA-VAL-01 | Validasi Pemilik & Persentase Kesesuaian (F09) | Tandai 3 barang `Sesuai` dan 1 barang `Tidak Sesuai` pada hasil K-Means | Persentase kesesuaian tampil `75,0%` (`3 sesuai`, `1 tidak`) | Tampil `75,0%` (`3 sesuai · 1 tidak`) | **Lulus** |
| QA-DASH-01 | Akurasi Dashboard & Prioritas Restock (F10) | Bandingkan angka Dashboard & urutan Prioritas Restock terhadap query DB `toko_iok_qa` | Seluruh angka sama dengan DB; `QA-CSV-01` (Fast Moving, stok 2) berada di urutan teratas Prioritas Restock | `active=12`, `low=4`, `monthSales=3`, `rev=Rp 11.000`, `75,0%`, baris pertama restock `QA-CSV-01` | **Lulus** |
| QA-REP-01 | Laporan Penjualan Kosong & Nonaktifkan Unduh CSV (F11) | Buka `/reports?tab=sales&start_date=01/01/2020&end_date=10/01/2020` | Tombol `Unduh CSV` nonaktif dengan keterangan jelas | Tombol `disabled`, tampil `"Tidak ada data penjualan pada periode ini untuk diunduh."` | **Lulus** |
| QA-REP-02 | Laporan Penjualan & Isi Unduhan CSV (F11) | Saring `01/10/2026–08/12/2026`, cocokkan total dengan DB, unduh CSV | Jumlah nota & omzet cocok DB (`50` nota aktif), nota batal tidak masuk CSV | `dbCount=50`, `csvRows=50`, `QA-HIST-CANCEL` tidak ada di CSV | **Lulus** |
| QA-REP-03 | Laporan Stok & Proteksi CSV Formula (F11) | Unduh CSV Laporan Stok dan periksa baris `QA-005` (`=SUM(1+1) QA-Formula`) | Jumlah baris cocok DB (`12`) dan awalan `=` di-escape petik tunggal | `12/12` baris cocok, sel ter-escape menjadi `'=SUM(1+1) QA-Formula` | **Lulus** |
| QA-REP-04 | Laporan Hasil Klaster & Isi CSV (F11) | Unduh CSV Laporan Hasil Klaster untuk run terakhir | Header & 7 baris cocok DB, memuat status validasi (`Sesuai`, `"Tidak Sesuai"`, `"Belum Dinilai"`) sesuai format RFC 4180 | HTTP 200, `7/7` baris cocok, header sesuai, status `Sesuai` dan `"Tidak Sesuai"` (dikutip standar `fputcsv`) hadir | **Lulus** |
| QA-UI-01 | Responsif 360px & Desktop 1440px | Buka 12 halaman pada viewport `360×800` dan `1440×900`, ukur `scrollWidth` vs `innerWidth` | Tidak ada overflow horizontal (`scrollWidth <= innerWidth`) | `mobileOverflow=0`, `desktopOverflow=0` pada seluruh 12 halaman | **Lulus** |
| QA-UI-02 | Konsistensi Bahasa Indonesia di Antarmuka | Pindai teks pada seluruh 12 halaman termasuk kontrol pagination | Seluruh teks antarmuka berbahasa Indonesia | Ditemukan teks Inggris pada pagination `/sales`: `Showing 1 to 15 of 51 results` (**lihat BUG-02**) | **Gagal** |
| QA-A11Y-01 | Navigasi Keyboard (Drawer Escape & Tab ke File Input) | Di `360×800` buka drawer lalu tekan `Escape`; di `/imports` tekan `Tab` hingga fokus ke `#file` | Drawer tertutup oleh `Escape`; `#file` dapat dicapai keyboard | `drawerOpen=true`, `escClose=true`, `tabToFile=true` | **Lulus** |
| QA-AUTH-08 | Rate Limiting Login (6x Gagal) (F01) | Logout lalu kirim 6 percobaan login gagal berturut-turut dalam 1 menit | Percobaan ke-6 ditolak HTTP `429` dengan pesan bahasa Indonesia yang jelas | Status `429`, tetapi body merender halaman error bawaan Laravel berbahasa Inggris `<title>Too Many Requests</title>` (**lihat BUG-03**) | **Gagal** |
| QA-SYS-01 | Console Browser, JS Exception & Log Laravel | Pantau console browser, uncaught exception, HTTP 500, dan `storage/logs/laravel.log` selama seluruh sesi | 0 uncaught JS exception, 0 HTTP 500, 0 error di `laravel.log` | `jsExceptions=0`, `http500=0`, `laravel.log=0 baris` (1 entri log resource browser murni akibat respon 429 yang disengaja di `QA-AUTH-08`) | **Lulus** |
| QA-CONC-01 | Klik Ganda Konkurensi Multi-Worker | Kirim dua POST paralel pada server multi-worker (Nginx + PHP-FPM) | Hanya 1 transaksi tersimpan (tidak dobel) | Tidak dapat disimulasikan penuh pada `php artisan serve` single-threaded | **Belum Diuji** |
| QA-MOB-01 | Interaksi Sentuh & Date Picker Perangkat Fisik | Uji scroll sentuh & popup kalender native pada ponsel Android/iOS fisik | Gestur sentuh dan kalender bekerja mulus | Hanya tersedia emulasi Chrome headless | **Belum Diuji** |
| QA-SR-01 | Pembaca Layar (Screen Reader) | Uji alur dengan NVDA/VoiceOver | Semua label, error, dan status terbaca jelas | Tidak tersedia perangkat screen reader di lingkungan CLI | **Belum Diuji** |
| QA-ERR-01 | Bahasa Halaman Error 404 / 419 | Akses URL tak dikenal (`/tidak-ada`) dan submit form dengan CSRF kedaluwarsa | Halaman error tampil dalam bahasa Indonesia | Belum dijalankan dalam skenario ini | **Belum Diuji** |
| QA-SCALE-01 | Skala Data Besar (> 200 Barang / Ribuan Transaksi) | Impor ribuan baris transaksi dan jalankan K-Means + Laporan | Waktu muat wajar tanpa timeout/kehabisan memori | Data uji dibatasi ~12 barang & ~50 nota `QA-*` (tidak menyentuh `k-means/`) | **Belum Diuji** |

---

## 3. Daftar Bug Ditemukan

### BUG-01 — Pesan Kesalahan Unggah CSV Kosong (0 Byte) Menyesatkan & Pratinjau Lama Tetap Tampil
- **Tingkat:** **Sedang**
- **Terkait Kasus:** `QA-IMP-02` (F07 Impor CSV)
- **Cara Mengulang:**
  1. Login lalu buka `/imports`.
  2. (Opsional) Unggah dan periksa satu berkas CSV sehingga kotak *Hasil Pemeriksaan* muncul.
  3. Buat berkas kosong 0 byte bernama `empty.csv`.
  4. Pilih `empty.csv` pada formulir unggah lalu klik **Periksa & Pratinjau**.
- **Bukti:**
  - Aplikasi menampilkan pesan validasi `"Berkas harus berupa format CSV."` di bawah input file (bukan `"Berkas CSV kosong."`), karena aturan `mimes:csv,txt` di `PreviewCsvImportRequest` mendeteksi berkas 0 byte sebagai MIME `application/x-empty` sebelum masuk ke `CsvImportService`.
  - Apabila sebelumnya sudah ada pratinjau di sesi, panel *Hasil Pemeriksaan* dari berkas lama tetap tampil di bawah form meskipun unggahan baru gagal validasi.

### BUG-02 — Teks Pagination Masih Berbahasa Inggris
- **Tingkat:** **Sedang**
- **Terkait Kasus:** `QA-UI-02` (Bagian 4 Dokumentasi: Bahasa Antarmuka)
- **Cara Mengulang:**
  1. Masukkan lebih dari 15 nota penjualan (misal melalui impor CSV transaksi).
  2. Buka `/sales` (atau halaman lain yang memakai `paginate()` ketika datanya melewati batas per halaman: `/products`, `/stock-entries`, `/stocks`, `/clustering`, `/reports`).
  3. Lihat bagian bawah tabel pada kontrol pagination.
- **Bukti:**
  - Terdeteksi teks bawaan Laravel berbahasa Inggris di `/sales`: `Showing 1 to 15 of 51 results` (beserta label aksesibilitas `Previous` / `Next`), karena `APP_LOCALE=en` dan view pagination Tailwind belum diterjemahkan ke bahasa Indonesia.

### BUG-03 — Halaman Rate Limit Login (HTTP 429) Berbahasa Inggris & Tidak Kembali ke Form Login
- **Tingkat:** **Sedang**
- **Terkait Kasus:** `QA-AUTH-08` (F01 Login & Bagian 4 Bahasa Antarmuka)
- **Cara Mengulang:**
  1. Buka `/login` dalam keadaan belum login.
  2. Lakukan 6 kali percobaan login dengan password salah dalam 1 menit.
- **Bukti:**
  - Percobaan ke-6 mengembalikan HTTP `429`, tetapi body yang dirender adalah halaman error generik bawaan Laravel `<html lang="en">...<title>Too Many Requests</title>...` tanpa pesan bahasa Indonesia `"Terlalu banyak percobaan masuk. Silakan coba lagi dalam 1 menit."` di form login.

### Observasi Tambahan (Non-Blocking / Rendah)
- **Proteksi klik ganda sisi klien (`disabled` saat submit):** Pada `QA-PROD-10`, `QA-ENT-03`, dan `QA-SALE-05` di `php artisan serve` tidak terjadi data ganda, tetapi tombol submit pada form **Barang Masuk** (`stock-entries/index.blade.php`) dan **Penjualan** (`sales/create.blade.php`) belum menonaktifkan tombol saat sedang mengirim request. Pada server multi-worker (Nginx + PHP-FPM) dengan jaringan lambat, klik ganda cepat berpotensi mengirim 2 transaksi identik (berbeda dengan `products` yang terlindungi constraint `UNIQUE code`).

---

## 4. Daftar yang Belum Diuji Beserta Alasannya

| ID | Area yang Belum Diuji | Alasan |
|---|---|---|
| QA-CONC-01 | Klik ganda & race condition paralel di server multi-worker | Server QA lokal memakai `php artisan serve` (single-threaded); pengujian konkurensi nyata memerlukan Nginx + PHP-FPM multi-worker. |
| QA-MOB-01 | Gestur sentuh & popup kalender native di ponsel fisik (Android/iOS) | Pengujian ponsel `360×800` dilakukan memakai emulasi viewport Chrome DevTools headless, bukan perangkat fisik. |
| QA-SR-01 | Pengujian pembaca layar (NVDA / VoiceOver / TalkBack) | Lingkungan CLI tidak memiliki perangkat lunak screen reader untuk verifikasi output suara aktual. |
| QA-ERR-01 | Halaman error 404 (Not Found) dan 419 (CSRF Expired) | Tidak termasuk dalam eksekusi skrip utama; perlu dicek apakah masih memakai template Inggris bawaan Laravel seperti 429. |
| QA-SCALE-01 | Pengujian beban skala data besar (> 200 barang & ribuan transaksi) | Data uji QA dibatasi ~12 barang dan ~50 nota berawalan `QA-` agar eksekusi cepat dan tidak menyentuh folder `k-means/`. |
