# Desain Sistem — Sistem Manajemen Stok & Klasifikasi Barang Toko Kelontong IOK

Dokumen ini memuat rancangan sistem **Toko Kelontong IOK** berbasis **Laravel (MVC + Service Layer)** dengan **2 role pengguna** (**Pemilik Toko / Owner** dan **Admin**), mencakup:

1. Use Case Diagram
2. Activity Diagram
3. Sequence Diagram
4. Class Diagram
5. Entity Relationship Diagram (ERD)

---

## 1. Use Case Diagram

Sistem memiliki **2 aktor**:
- **Admin** (operasional harian): Login/Logout, Dashboard operasional, Kelola Data Barang, Catat Barang Masuk, Catat Penjualan, Batalkan Nota Penjualan, Pantau Stok & Kartu Stok, serta Impor CSV.
- **Pemilik Toko (Owner)** (akses penuh): Seluruh hak akses Admin ditambah fitur analitik dan pelaporan — Jalankan Pengelompokan K-Means, Validasi Penilaian Pemilik, dan Lihat/Unduh Laporan CSV.

```mermaid
flowchart LR
    Admin(["Admin"])
    Owner(["Pemilik Toko (Owner)"])

    subgraph Sistem["Sistem Manajemen Stok & Klasifikasi Barang Toko Kelontong IOK"]
        subgraph Auth["Autentikasi"]
            UC01["UC-01: Login dan Logout"]
        end

        subgraph Operasional["Operasional Harian (Owner & Admin)"]
            UC02["UC-02: Lihat Dashboard & Prioritas Restock"]
            UC03["UC-03: Kelola Data Barang (Tambah, Ubah, Aktif/Nonaktif)"]
            UC04["UC-04: Catat Barang Masuk"]
            UC05["UC-05: Catat Penjualan"]
            UC06["UC-06: Batalkan Nota Penjualan"]
            UC07["UC-07: Pantau Stok & Kartu Stok"]
            UC08["UC-08: Impor CSV (Barang & Transaksi)"]
        end

        subgraph Analitik["Klasifikasi & Pelaporan (Khusus Owner)"]
            UC09["UC-09: Jalankan Pengelompokan K-Means"]
            UC10["UC-10: Validasi Hasil Pengelompokan (Penilaian Pemilik)"]
            UC11["UC-11: Lihat & Ekspor Laporan CSV"]
        end
    end

    Admin --> UC01
    Admin --> UC02
    Admin --> UC03
    Admin --> UC04
    Admin --> UC05
    Admin --> UC06
    Admin --> UC07
    Admin --> UC08

    Owner --> UC01
    Owner --> UC02
    Owner --> UC03
    Owner --> UC04
    Owner --> UC05
    Owner --> UC06
    Owner --> UC07
    Owner --> UC08
    Owner --> UC09
    Owner --> UC10
    Owner --> UC11

    UC04 -.->|"menambah stok"| UC07
    UC05 -.->|"mengurangi stok"| UC07
    UC06 -.->|"mengembalikan stok"| UC07
    UC10 -.->|"memvalidasi hasil"| UC09
    UC11 -.->|"merangkum hasil"| UC09
```

### Matriks Hak Akses Role

| Fitur / Modul | Route Utama | Admin | Owner |
|---|---|:---:|:---:|
| Login & Logout | `/login`, `/logout` | Ya | Ya |
| Dashboard & Prioritas Restock | `/dashboard` | Ya *(tanpa ringkasan clustering)* | Ya *(lengkap)* |
| Data Barang | `/products*` | Ya | Ya |
| Barang Masuk | `/stock-entries` | Ya | Ya |
| Penjualan & Pembatalan Nota | `/sales*` | Ya | Ya |
| Pemantauan Stok & Kartu Stok | `/stocks*` | Ya | Ya |
| Impor CSV (Pratinjau & Simpan) | `/imports*` | Ya | Ya |
| Kelompok Barang (K-Means & Validasi) | `/clustering*` | Ditolak (`403`) | Ya |
| Laporan & Ekspor CSV | `/reports*` | Ditolak (`403`) | Ya |

---

## 2. Activity Diagram

### 2.1 Autentikasi & Otorisasi Role

```mermaid
flowchart TD
    Start(["Mulai"]) --> OpenPage["Pengguna mengakses halaman aplikasi"]
    OpenPage --> IsAuth{"Sudah login?"}
    IsAuth -- Tidak --> SaveIntended["Simpan URL tujuan (url.intended) & arahkan ke /login"]
    SaveIntended --> InputCred["Pengguna memasukkan email dan kata sandi"]
    InputCred --> CheckThrottle{"Melebihi batas 5x/menit?"}
    CheckThrottle -- Ya --> ErrThrottle["Tampilkan pesan terlalu banyak percobaan"] --> InputCred
    CheckThrottle -- Tidak --> CheckCred{"Kredensial valid?"}
    CheckCred -- Tidak --> ErrCred["Tampilkan pesan email atau kata sandi salah"] --> InputCred
    CheckCred -- Ya --> RegenSession["Regenerasi sesi"]
    RegenSession --> CheckIntended{"Admin & url.intended ke /clustering atau /reports?"}
    CheckIntended -- Ya --> ClearIntended["Hapus url.intended agar tidak langsung kena 403"] --> RedirectDash["Arahkan ke Dashboard"]
    CheckIntended -- Tidak --> RedirectIntended["Arahkan ke url.intended atau Dashboard"]
    RedirectDash --> AccessRoute
    RedirectIntended --> AccessRoute

    IsAuth -- Ya --> AccessRoute["Pengguna mengakses route tujuan"]
    AccessRoute --> NeedOwner{"Route khusus Owner (/clustering*, /reports*)?"}
    NeedOwner -- Tidak --> RenderOk["Proses permintaan & tampilkan halaman"] --> End(["Selesai"])
    NeedOwner -- Ya --> IsOwner{"Role pengguna == owner?"}
    IsOwner -- Ya --> RenderOk
    IsOwner -- Tidak --> Abort403["Kembalikan 403 Forbidden (halaman Akses Ditolak / JSON)"] --> End
```

### 2.2 Pencatatan Penjualan & Pembatalan Nota

```mermaid
flowchart TD
    StartSale(["Mulai Catat Penjualan"]) --> InputSale["Owner/Admin memilih tanggal dan daftar barang (pcs)"]
    InputSale --> MergeDup["Gabungkan barang duplikat menjadi satu baris item"]
    MergeDup --> ValidSale{"Validasi masukan lolos?"}
    ValidSale -- Tidak --> ErrInput["Tampilkan pesan error validasi"] --> InputSale
    ValidSale -- Ya --> BeginTx["Mulai DB Transaction & lockForUpdate baris products"]
    BeginTx --> CheckStock{"Barang aktif & stok cukup?"}
    CheckStock -- Tidak --> RollbackSale["Rollback transaksi"] --> ErrStock["Tampilkan pesan stok tidak mencukupi"] --> InputSale
    CheckStock -- Ya --> SaveSale["Simpan nota di sales & snapshot harga di sale_items"]
    SaveSale --> DeductStock["Kurangi stock di products"]
    DeductStock --> LogSaleMove["Catat mutasi tipe sale di stock_movements"]
    LogSaleMove --> CommitSale["Commit transaksi"] --> OkSale["Tampilkan notifikasi nota tersimpan"] --> EndSale(["Selesai"])

    StartCancel(["Mulai Pembatalan Nota"]) --> PickSale["Owner/Admin memilih nota aktif & konfirmasi batal"]
    PickSale --> AlreadyCancel{"Nota sudah dibatalkan?"}
    AlreadyCancel -- Ya --> ErrAlready["Tolak dengan pesan nota sudah dibatalkan"] --> EndCancel(["Selesai"])
    AlreadyCancel -- Tidak --> BeginCancelTx["Mulai DB Transaction & lockForUpdate baris products"]
    BeginCancelTx --> SetCancel["Isi cancelled_at pada sales"]
    SetCancel --> RestoreStock["Tambahkan kembali stock di products"]
    RestoreStock --> LogCancelMove["Catat mutasi tipe cancellation di stock_movements"]
    LogCancelMove --> CommitCancel["Commit transaksi"] --> OkCancel["Tampilkan notifikasi pembatalan berhasil"] --> EndCancel
```

### 2.3 Impor Data CSV (Barang & Transaksi)

```mermaid
flowchart TD
    Start(["Mulai Impor CSV"]) --> PickType["Owner/Admin memilih jenis CSV: Barang atau Transaksi"]
    PickType --> IsTx{"Jenis Transaksi?"}
    IsTx -- Ya --> PickMode["Pilih mode: Riwayat Lama atau Transaksi Berjalan"] --> Upload
    IsTx -- Tidak --> Upload["Unggah berkas CSV"]
    Upload --> Parse["Validasi file, header kolom, dan seluruh baris"]
    Parse --> HasErr{"Ada baris bermasalah?"}
    HasErr -- Ya --> ShowErr["Tampilkan pratinjau & daftar baris error; nonaktifkan tombol Simpan"] --> End(["Selesai"])
    HasErr -- Tidak --> StoreTemp["Simpan payload sementara bertoken & tampilkan pratinjau"]
    StoreTemp --> Confirm{"Konfirmasi simpan impor?"}
    Confirm -- Batal --> Discard["Hapus file pratinjau sementara"] --> End
    Confirm -- Simpan --> BeginTx["Mulai DB Transaction (all-or-nothing)"]
    BeginTx --> Persist["Simpan produk baru / nota penjualan; kurangi stok hanya jika mode Transaksi Berjalan"]
    Persist --> TxOk{"Semua baris berhasil?"}
    TxOk -- Tidak --> Rollback["Rollback seluruh transaksi & tampilkan penyebab gagal"] --> End
    TxOk -- Ya --> Commit["Commit transaksi, hapus file sementara & tampilkan ringkasan"] --> End
```

### 2.4 Pengelompokan K-Means & Validasi Penilaian Pemilik (Khusus Owner)

```mermaid
flowchart TD
    Start(["Mulai Pengelompokan"]) --> PickPeriod["Owner memilih rentang tanggal periode"]
    PickPeriod --> CheckAjax["Cek kelayakan periode via /clustering/check-period"]
    CheckAjax --> RunSubmit["Owner klik Jalankan Pengelompokan"]
    RunSubmit --> ValidReq{"Validasi tanggal & otorisasi Owner lolos?"}
    ValidReq -- Tidak --> ErrReq["Tampilkan pesan validasi / 403"] --> PickPeriod
    ValidReq -- Ya --> Aggregate["Agregasi nota aktif per barang: total_quantity, frequency, revenue"]
    Aggregate --> EnoughItems{"Jumlah barang terjual >= 3?"}
    EnoughItems -- Tidak --> ErrMin["Tolak: minimal 3 barang terjual pada periode terpilih"] --> PickPeriod
    EnoughItems -- Ya --> Transform["Transformasi log1p(x) & normalisasi Min-Max [0, 1]"]
    Transform --> InitCentroid["Inisialisasi 3 centroid deterministik (k = 3)"]
    InitCentroid --> Iterate["Iterasi K-Means: hitung jarak Euclidean & perbarui centroid"]
    Iterate --> Converged{"Centroid konvergen atau batas iterasi tercapai?"}
    Converged -- Tidak --> Iterate
    Converged -- Ya --> LabelCluster["Urutkan skor rata-rata centroid: Slow, Medium, Fast Moving"]
    LabelCluster --> SaveRun["Simpan clustering_runs & clustering_results dalam DB Transaction"]
    SaveRun --> ShowResult["Tampilkan hasil kelompok, grafik sebaran & daftar barang"]
    ShowResult --> DoValidate{"Owner memberi penilaian sesuai/tidak?"}
    DoValidate -- Tidak --> End(["Selesai"])
    DoValidate -- Ya --> SaveValid["Perbarui is_valid pada clustering_results & hitung persentase kesesuaian"] --> End
```

---

## 3. Sequence Diagram

### 3.1 Login & Otorisasi Akses Halaman Khusus Owner

```mermaid
sequenceDiagram
    actor User as Pengguna (Owner / Admin)
    participant AuthCtrl as AuthenticatedSessionController
    participant RoleMW as EnsureUserHasRole
    participant ClusterCtrl as ClusteringController
    participant DB as Database (users)

    User->>AuthCtrl: POST /login (email, password)
    AuthCtrl->>DB: Auth::attempt(credentials)
    DB-->>AuthCtrl: User (dengan role: owner / admin)
    AuthCtrl->>AuthCtrl: session()->regenerate()
    alt Role Admin & url.intended mengarah ke /clustering* atau /reports*
        AuthCtrl->>AuthCtrl: session()->forget("url.intended")
        AuthCtrl-->>User: Redirect 302 ke /dashboard
    else Role Owner atau url.intended operasional
        AuthCtrl-->>User: Redirect 302 ke intended URL / dashboard
    end

    User->>RoleMW: GET /clustering (middleware role:owner)
    RoleMW->>RoleMW: user()->hasRole(UserRole::Owner)
    alt Role == Owner
        RoleMW->>ClusterCtrl: index(request, kmeansService)
        ClusterCtrl-->>User: 200 OK (view clustering.index)
    else Role == Admin
        RoleMW-->>User: 403 Forbidden (view errors.403 / JSON)
    end
```

### 3.2 Pencatatan Penjualan

```mermaid
sequenceDiagram
    actor Actor as Owner / Admin
    participant SaleCtrl as SaleController
    participant Req as StoreSaleRequest
    participant StockSvc as StockService
    participant DB as Database (MySQL)

    Actor->>SaleCtrl: POST /sales (sale_date, items[])
    SaleCtrl->>Req: validasi tanggal, item, dan jumlah pcs
    Req-->>SaleCtrl: validated payload
    SaleCtrl->>StockSvc: recordSale(saleDate, items)
    StockSvc->>DB: BEGIN TRANSACTION
    StockSvc->>DB: SELECT products WHERE id IN (...) FOR UPDATE
    DB-->>StockSvc: baris produk terkunci
    alt Stok tidak cukup atau produk nonaktif
        StockSvc->>DB: ROLLBACK
        StockSvc-->>SaleCtrl: throw StockOperationException
        SaleCtrl-->>Actor: Redirect back + pesan error stok
    else Semua stok mencukupi
        StockSvc->>DB: INSERT sales (transaction_number, sale_date, total)
        StockSvc->>DB: INSERT sale_items (snapshot unit_price & subtotal)
        StockSvc->>DB: UPDATE products SET stock = stock - quantity
        StockSvc->>DB: INSERT stock_movements (type = sale, balance)
        StockSvc->>DB: COMMIT
        StockSvc-->>SaleCtrl: Sale model
        SaleCtrl-->>Actor: Redirect ke sales.show + flash sukses
    end
```

### 3.3 Pengelompokan K-Means & Validasi Penilaian Pemilik

```mermaid
sequenceDiagram
    actor Owner as Pemilik Toko (Owner)
    participant RoleMW as EnsureUserHasRole
    participant Ctrl as ClusteringController
    participant Req as RunClusteringRequest / ValidateClusteringResultRequest
    participant KMeans as KMeansService
    participant DB as Database (MySQL)

    Owner->>RoleMW: POST /clustering/run (start_date, end_date)
    RoleMW->>Ctrl: lolos role:owner
    Ctrl->>Req: authorize() & rules()
    Req-->>Ctrl: valid (format Y-m-d)
    Ctrl->>KMeans: run(startDate, endDate)
    KMeans->>DB: Agregasi sales aktif + sale_items pada rentang tanggal
    DB-->>KMeans: dataset per product_id
    KMeans->>KMeans: clusterDataset() (log1p, Min-Max, K-Means k=3, pelabelan)
    KMeans->>DB: BEGIN TRANSACTION
    KMeans->>DB: INSERT clustering_runs (scaling_params, centroids)
    KMeans->>DB: INSERT clustering_results (label, normalized_values)
    KMeans->>DB: COMMIT
    KMeans-->>Ctrl: ClusteringRun
    Ctrl-->>Owner: Redirect ke clustering.index?run=id

    Owner->>RoleMW: PATCH /clustering/results/{id}/validate (is_valid)
    RoleMW->>Ctrl: lolos role:owner
    Ctrl->>Req: authorize() & validasi boolean is_valid
    Ctrl->>DB: UPDATE clustering_results SET is_valid = ?
    DB-->>Ctrl: updated
    Ctrl-->>Owner: Redirect back + flash status penilaian
```

### 3.4 Impor Data CSV (Pratinjau & Commit)

```mermaid
sequenceDiagram
    actor Actor as Owner / Admin
    participant Ctrl as CsvImportController
    participant Req as PreviewCsvImportRequest
    participant ImportSvc as CsvImportService
    participant StockSvc as StockService
    participant Storage as Storage Sementara
    participant DB as Database (MySQL)

    Actor->>Ctrl: POST /imports/preview (file, type, mode)
    Ctrl->>Req: validasi ekstensi CSV, ukuran, jenis & mode
    Ctrl->>ImportSvc: preview(file, type, mode)
    ImportSvc->>ImportSvc: parsing & validasi seluruh baris
    alt Tidak ada error
        ImportSvc->>Storage: simpan payload JSON sementara bertoken
    end
    ImportSvc-->>Ctrl: hasil pratinjau (token, rows, errors)
    Ctrl-->>Actor: Redirect ke imports.index + session pratinjau

    Actor->>Ctrl: POST /imports/commit (token)
    Ctrl->>ImportSvc: commit(token)
    ImportSvc->>Storage: muat payload JSON berdasarkan token
    ImportSvc->>DB: BEGIN TRANSACTION
    alt Jenis Barang
        ImportSvc->>StockSvc: createProduct() untuk tiap baris
    else Jenis Transaksi
        ImportSvc->>StockSvc: recordSale() (deductStock sesuai mode)
    end
    ImportSvc->>DB: COMMIT
    ImportSvc->>Storage: hapus file sementara
    ImportSvc-->>Ctrl: ringkasan jumlah data tersimpan
    Ctrl-->>Actor: Redirect ke imports.index + flash sukses
```

---

## 4. Class Diagram

Diagram berikut memetakan seluruh **Model**, **Enum**, **Middleware Otorisasi**, dan **Service Layer** beserta atribut, metode, dan relasinya.

```mermaid
classDiagram
    class UserRole {
        <<enumeration>>
        Owner = "owner"
        Admin = "admin"
        +label() string
    }

    class StockMovementType {
        <<enumeration>>
        Initial = "initial"
        Entry = "entry"
        Sale = "sale"
        Cancellation = "cancellation"
        +label() string
    }

    class ClusterLabel {
        <<enumeration>>
        Fast = "Fast Moving"
        Medium = "Medium Moving"
        Slow = "Slow Moving"
        +displayName() string
        +advice() string
        +badgeClasses() string
    }

    class User {
        +int id
        +string name
        +string email
        +UserRole role
        +Carbon email_verified_at
        +string password
        +isOwner() bool
        +isAdmin() bool
        +hasRole(UserRole roles) bool
    }

    class Product {
        +int id
        +string code
        +string name
        +int selling_price
        +int stock
        +int minimum_stock
        +bool is_active
        +stockEntries() HasMany
        +saleItems() HasMany
        +stockMovements() HasMany
        +clusteringResults() HasMany
        +isLowStock() bool
        +hasHistory() bool
    }

    class StockEntry {
        +int id
        +int product_id
        +Carbon entry_date
        +int quantity
        +string note
        +product() BelongsTo
    }

    class Sale {
        +int id
        +string transaction_number
        +Carbon sale_date
        +int total
        +Carbon cancelled_at
        +items() HasMany
        +isCancelled() bool
    }

    class SaleItem {
        +int id
        +int sale_id
        +int product_id
        +int quantity
        +int unit_price
        +int subtotal
        +sale() BelongsTo
        +product() BelongsTo
    }

    class StockMovement {
        +int id
        +int product_id
        +StockMovementType type
        +int quantity
        +int balance
        +string reference
        +Carbon created_at
        +product() BelongsTo
    }

    class ClusteringRun {
        +int id
        +Carbon start_date
        +Carbon end_date
        +int k
        +int iterations
        +array scaling_params
        +array centroids
        +results() HasMany
    }

    class ClusteringResult {
        +int id
        +int clustering_run_id
        +int product_id
        +int total_quantity
        +int frequency
        +int revenue
        +array normalized_values
        +int cluster
        +ClusterLabel label
        +bool is_valid
        +run() BelongsTo
        +product() BelongsTo
    }

    class EnsureUserHasRole {
        <<middleware>>
        +handle(Request request, Closure next, string roles) Response
    }

    class StockService {
        <<service>>
        +createProduct(array data) Product
        +recordStockEntry(int productId, string entryDate, int quantity, string note) StockEntry
        +recordSale(string saleDate, array items, bool deductStock) Sale
        +cancelSale(Sale sale) array
    }

    class KMeansService {
        <<service>>
        +inspectPeriod(string startDate, string endDate) array
        +run(string startDate, string endDate) ClusteringRun
        +clusterDataset(array rows) array
    }

    class CsvImportService {
        <<service>>
        -StockService stockService
        +preview(UploadedFile file, string type, string mode) array
        +commit(string token) array
        +discard(string token) void
        +sampleCsv(string type) string
    }

    User --> UserRole : uses
    StockMovement --> StockMovementType : uses
    ClusteringResult --> ClusterLabel : uses

    Product "1" --> "0..*" StockEntry : memiliki
    Product "1" --> "0..*" SaleItem : tercatat di
    Product "1" --> "0..*" StockMovement : memiliki mutasi
    Product "1" --> "0..*" ClusteringResult : dikelompokkan di
    Sale "1" *-- "1..*" SaleItem : terdiri dari
    ClusteringRun "1" *-- "1..*" ClusteringResult : menghasilkan

    EnsureUserHasRole ..> User : memeriksa role
    EnsureUserHasRole ..> UserRole : parses
    CsvImportService --> StockService : mendelegasikan
    StockService ..> Product : mengelola stok
    StockService ..> Sale : mencatat/membatalkan
    StockService ..> StockEntry : mencatat masuk
    StockService ..> StockMovement : mencatat mutasi
    KMeansService ..> Sale : mengagregasi
    KMeansService ..> ClusteringRun : menyimpan run
    KMeansService ..> ClusteringResult : menyimpan hasil
```

---

## 5. Entity Relationship Diagram (ERD)

ERD berikut merepresentasikan struktur tabel aktual pada basis data MySQL aplikasi (`users`, `products`, `stock_entries`, `sales`, `sale_items`, `stock_movements`, `clustering_runs`, dan `clustering_results`).

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar role "owner | admin (default: admin)"
        timestamp email_verified_at "nullable"
        varchar password
        varchar remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }

    products {
        bigint id PK
        varchar code UK "max 50"
        varchar name "max 150, indexed"
        int selling_price "unsigned"
        int stock "unsigned, default 0"
        int minimum_stock "unsigned, default 5"
        boolean is_active "default true"
        timestamp created_at
        timestamp updated_at
    }

    stock_entries {
        bigint id PK
        bigint product_id FK
        date entry_date "indexed"
        int quantity "unsigned"
        varchar note "max 255, nullable"
        timestamp created_at
        timestamp updated_at
    }

    sales {
        bigint id PK
        varchar transaction_number UK "max 60"
        date sale_date
        bigint total "unsigned"
        timestamp cancelled_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    sale_items {
        bigint id PK
        bigint sale_id FK
        bigint product_id FK
        int quantity "unsigned"
        int unit_price "unsigned"
        bigint subtotal "unsigned"
        timestamp created_at
        timestamp updated_at
    }

    stock_movements {
        bigint id PK
        bigint product_id FK
        varchar type "initial|entry|sale|cancellation"
        int quantity "signed (+ masuk, - keluar)"
        int balance "unsigned"
        varchar reference "max 80, nullable"
        timestamp created_at "append-only"
    }

    clustering_runs {
        bigint id PK
        date start_date
        date end_date
        tinyint k "default 3"
        smallint iterations "unsigned"
        json scaling_params
        json centroids
        timestamp created_at
        timestamp updated_at
    }

    clustering_results {
        bigint id PK
        bigint clustering_run_id FK
        bigint product_id FK
        int total_quantity "unsigned"
        int frequency "unsigned"
        bigint revenue "unsigned"
        json normalized_values
        tinyint cluster "0 | 1 | 2"
        varchar label "Fast|Medium|Slow Moving"
        boolean is_valid "nullable"
        timestamp created_at
        timestamp updated_at
    }

    products ||--o{ stock_entries : "memiliki"
    products ||--o{ sale_items : "terjual pada"
    sales ||--|{ sale_items : "memiliki rincian"
    products ||--o{ stock_movements : "memiliki riwayat"
    clustering_runs ||--|{ clustering_results : "menghasilkan"
    products ||--o{ clustering_results : "dikelompokkan dalam"
```

### Ringkasan Relasi, Constraint Unik & Aturan Integritas

| Relasi | Kardinalitas | Constraint & Aturan `ON DELETE` |
|---|---|---|
| `products` → `stock_entries` | `1 : N` | `product_id` → `RESTRICT` (produk berhistori tidak boleh dihapus) |
| `products` → `sale_items` | `1 : N` | `product_id` → `RESTRICT` |
| `sales` → `sale_items` | `1 : N` | `sale_id` → `CASCADE`; kombinasi `(sale_id, product_id)` **UNIQUE** |
| `products` → `stock_movements` | `1 : N` | `product_id` → `RESTRICT`; tabel bersifat *append-only* (tanpa `updated_at`) |
| `clustering_runs` → `clustering_results` | `1 : N` | `clustering_run_id` → `CASCADE`; kombinasi `(clustering_run_id, product_id)` **UNIQUE** |
| `products` → `clustering_results` | `1 : N` | `product_id` → `RESTRICT` |
| `users` | Independen | `email` **UNIQUE**; kolom `role` di-index dengan nilai `owner` / `admin` |
