# Kumpulan Diagram Sistem — Smart Savings

Dokumen ini berisi diagram-diagram sistem **Smart Savings (Tabungan Sekolah)** dalam format **Mermaid**, sehingga dapat langsung dirender di GitHub, GitLab, VS Code (dengan ekstensi Markdown/Mermaid), Obsidian, atau Notion.

Daftar diagram:
1. [Use Case Diagram](#1-use-case-diagram)
2. [Flowchart](#2-flowchart)
   - [2.1 Flowchart Alur Utama Akses Sistem](#21-flowchart-alur-utama-akses-sistem)
   - [2.2 Flowchart Setoran Tabungan IoT](#22-flowchart-setoran-tabungan-iot)
3. [Sequence Diagram](#3-sequence-diagram)
   - [3.1 Sequence Diagram Login](#31-sequence-diagram-login)
   - [3.2 Sequence Diagram Setoran Tabungan IoT](#32-sequence-diagram-setoran-tabungan-iot)
   - [3.3 Sequence Diagram Ekspor Riwayat ke Excel](#33-sequence-diagram-ekspor-riwayat-ke-excel)
   - [3.4 Sequence Diagram Kelola Pengguna (Superadmin)](#34-sequence-diagram-kelola-pengguna-superadmin)
   - [3.5 Sequence Diagram Dashboard dan Riwayat Transaksi](#35-sequence-diagram-dashboard-dan-riwayat-transaksi)
4. [Activity Diagram Setoran Tabungan IoT](#4-activity-diagram-setoran-tabungan-iot)
5. [Class Diagram](#5-class-diagram)
6. [ERD (Entity Relationship Diagram)](#6-erd-entity-relationship-diagram)

> Spesifikasi detail tiap use case (aktor, pra-kondisi, alur, pasca-kondisi) ada di [`use-case.md`](use-case.md).

---

## 1. Use Case Diagram

```mermaid
flowchart LR
    Tamu(["Tamu"])
    Siswa(["Siswa"])
    Admin(["Wali Kelas (Admin)"])
    Super(["Superadmin"])
    IoT(["Perangkat IoT / Mesin Setor"])

    subgraph Sistem["Sistem Smart Savings (Tabungan Sekolah)"]
        direction TB
        UC01(["Registrasi Akun"])
        UC02(["Login"])
        UC03(["Logout"])
        UC04(["Melihat Dashboard Ringkasan Tabungan"])
        UC05(["Melihat Riwayat Transaksi"])
        UC06(["Mencari & Memfilter Transaksi"])
        UC07(["Mengekspor Riwayat ke Excel"])
        UC08(["Memantau Setoran Siswa di Kelas yang Diampu"])
        UC09(["Mengelola Akun Pengguna"])
        UC10(["Memfilter Data per Kelas"])
        UC11(["Mencatat Setoran Otomatis"])
        UC06 -. "«extend»" .-> UC05
    end

    Tamu --> UC01
    Tamu --> UC02
    Siswa --> UC03
    Siswa --> UC04
    Siswa --> UC05
    Siswa --> UC06
    Siswa --> UC07
    Admin --> UC03
    Admin --> UC04
    Admin --> UC05
    Admin --> UC06
    Admin --> UC07
    Admin --> UC08
    Super --> UC03
    Super --> UC04
    Super --> UC05
    Super --> UC06
    Super --> UC07
    Super --> UC09
    Super --> UC10
    IoT --> UC11
```

**Penjelasan singkat:**
- **Tamu** hanya dapat melakukan Registrasi Akun dan Login.
- **Siswa, Wali Kelas (Admin), dan Superadmin** dapat melakukan Logout, melihat dashboard, melihat riwayat transaksi, mencari/memfilter transaksi, dan mengekspor riwayat ke Excel.
- **Wali Kelas (Admin)** memiliki use case tambahan untuk memantau setoran siswa di kelas yang diampu.
- **Superadmin** memiliki use case tambahan untuk mengelola akun pengguna dan memfilter data per kelas.
- **Perangkat IoT** mencatat setoran otomatis (`UC-11`) sebagai transaksi tabungan siswa.

---

## 2. Flowchart

### 2.1 Flowchart Alur Utama Akses Sistem

```mermaid
flowchart TD
    A([Mulai]) --> B[Buka aplikasi Smart Savings]
    B --> C{Sudah login?}
    C -- Belum --> D[Halaman Login / Registrasi]
    D --> E{Sudah punya akun?}
    E -- Belum --> F[Registrasi Akun] --> G[Login otomatis] --> H[Dashboard]
    E -- Sudah --> I[Login]
    I --> J{Username & password valid?}
    J -- Tidak --> D
    J -- Ya --> H
    C -- Sudah --> H
    H --> K{Role pengguna?}
    K -- Siswa --> L[Lihat dashboard & riwayat data pribadi]
    K -- Admin --> M[Lihat dashboard & riwayat kelas yang diampu]
    K -- Superadmin --> N[Lihat semua kelas / kelola pengguna / filter kelas]
    L --> O{Selesai?}
    M --> O
    N --> O
    O -- Belum --> H
    O -- Ya --> P[Logout] --> Q([Selesai])
```

### 2.2 Flowchart Setoran Tabungan IoT

```mermaid
flowchart TD
    A([Mulai]) --> B[Perangkat IoT mengirim NISN dan nominal setoran]
    B --> C{Validasi input valid?}
    C -- Tidak --> D[Kembalikan error validasi 422] --> Z([Selesai])
    C -- Ya --> E[Cari siswa berdasarkan NISN]
    E --> F{Siswa ditemukan?}
    F -- Tidak --> G[Kembalikan error 404] --> Z
    F -- Ya --> H[Simpan transaksi deposit tanggal hari ini]
    H --> I[Hitung total tabungan siswa dari seluruh deposit]
    I --> J[Kembalikan respons JSON sukses] --> Z
```

---

## 3. Sequence Diagram

### 3.1 Sequence Diagram Login

```mermaid
sequenceDiagram
    actor Tamu
    participant View as Halaman Login
    participant Auth as AuthController
    participant DB as Database users
    participant Sess as Session

    Tamu->>View: Isi username dan password, klik Login
    View->>Auth: POST /login
    Auth->>Auth: Validasi input
    Auth->>DB: Cari user berdasarkan username
    alt Password masih plain text dan cocok
        Auth->>Auth: Hash password
        Auth->>DB: Simpan password ter-hash
        Auth->>Sess: Login dan regenerate session
        Auth-->>Tamu: Redirect /dashboard
    else Password ter-hash dan cocok
        Auth->>Sess: Login dan regenerate session
        Auth-->>Tamu: Redirect /dashboard
    else Kredensial salah
        Auth-->>Tamu: Pesan gagal login
    end
```

### 3.2 Sequence Diagram Setoran Tabungan IoT

```mermaid
sequenceDiagram
    participant IoT as Perangkat IoT
    participant API as Route /api/iot/deposit
    participant Ctrl as IoTController
    participant User as User
    participant Trx as Transaction

    IoT->>API: POST nisn, amount
    API->>Ctrl: deposit(request)
    Ctrl->>Ctrl: Validasi nisn dan amount (1000/2000/5000/10000)
    alt Validasi gagal
        Ctrl-->>IoT: 422 error validasi
    else Valid
        Ctrl->>User: Cari user dengan nisn
        alt Siswa tidak ditemukan
            Ctrl-->>IoT: 404 JSON error
        else Siswa ditemukan
            Ctrl->>Trx: create deposit (user_id, amount, hari ini)
            Ctrl->>Trx: sum nominal deposit milik user
            Trx-->>Ctrl: Total tabungan siswa
            Ctrl-->>IoT: 200 JSON sukses
        end
    end
```

### 3.3 Sequence Diagram Ekspor Riwayat ke Excel

```mermaid
sequenceDiagram
    actor Pengguna
    participant View as Halaman Riwayat
    participant Ctrl as TransactionController
    participant DB as Database
    participant XLSX as SimpleXlsxExporter

    Pengguna->>View: Buka modal Export XLSX
    Pengguna->>View: Pilih mode (semua / hari ini / tanggal / rentang) dan kelas (superadmin)
    View->>Ctrl: GET /transactions/export dengan parameter filter
    Ctrl->>Ctrl: Bangun query sesuai role dan filter
    Ctrl->>DB: Ambil transaksi deposit beserta total kumulatif siswa
    DB-->>Ctrl: Kumpulan transaksi
    Ctrl->>XLSX: create(judul, header, rows, total)
    XLSX->>XLSX: Susun XML worksheet, workbook, dan styles
    XLSX->>XLSX: Kemas menjadi arsip ZIP (XLSX)
    XLSX-->>Ctrl: Konten biner .xlsx
    Ctrl-->>Pengguna: Download file .xlsx
```

### 3.4 Sequence Diagram Kelola Pengguna (Superadmin)

```mermaid
sequenceDiagram
    actor Super as Superadmin
    participant View as Halaman Hak Akses
    participant Ctrl as AdminUserController
    participant DB as Database users

    Super->>View: Buka /users dengan filter opsional
    View->>Ctrl: index(filter)
    Ctrl->>DB: Ambil user selain akun sendiri
    DB-->>Ctrl: Daftar user
    Ctrl-->>Super: Tampilan daftar user dan jumlah per filter
    alt Tambah user
        Super->>Ctrl: POST /users
        Ctrl->>Ctrl: Validasi input dan hash password
        Ctrl->>DB: Simpan user baru
    else Ubah user
        Super->>Ctrl: PUT /users/{id}
        Ctrl->>Ctrl: Cek bukan akun sendiri dan validasi input
        Ctrl->>DB: Update data user
    else Hapus user
        Super->>Ctrl: DELETE /users/{id}
        Ctrl->>DB: Hapus user
    end
    Ctrl-->>Super: Redirect dengan pesan sukses
```

### 3.5 Sequence Diagram Dashboard dan Riwayat Transaksi

```mermaid
sequenceDiagram
    actor Pengguna
    participant Browser
    participant Dash as DashboardController
    participant Ctrl as TransactionController
    participant DB as Database

    Pengguna->>Browser: Buka /dashboard
    Browser->>Dash: GET /dashboard
    Dash->>Dash: Tentukan scope berdasarkan role (siswa / admin / superadmin)
    Dash->>DB: Query transaksi deposit sesuai scope
    DB-->>Dash: Data transaksi
    Dash->>Dash: Hitung pemasukan hari ini, 7 hari terakhir, total per kelas, dan transaksi terbaru
    Dash-->>Browser: View dashboard
    Browser-->>Pengguna: Tampilkan dashboard
    Pengguna->>Browser: Buka /transactions dengan filter opsional
    Browser->>Ctrl: GET /transactions
    Ctrl->>DB: Query transaksi deposit sesuai scope + filter
    DB-->>Ctrl: Data transaksi
    Ctrl->>Ctrl: Hitung total tabungan kumulatif tiap siswa
    Ctrl-->>Browser: View riwayat transaksi
    Browser-->>Pengguna: Tampilkan riwayat transaksi
```

---

## 4. Activity Diagram Setoran Tabungan IoT

Activity diagram ini menggunakan partition (swimlane) sederhana: **Perangkat IoT** dan **Sistem Smart Savings**.

```mermaid
flowchart TB
    subgraph P["Perangkat IoT (Mesin Setor)"]
        A([Mulai]) --> B[Kirim NISN dan nominal setoran]
    end
    subgraph S["Sistem Smart Savings"]
        B --> C{Input valid?}
        C -- Tidak --> D[Tolak dengan error 422]
        C -- Ya --> E{Siswa ditemukan berdasarkan NISN?}
        E -- Tidak --> F[Tolak dengan error 404]
        E -- Ya --> G[Catat transaksi deposit tanggal hari ini]
        G --> H[Hitung total tabungan siswa dari seluruh deposit]
        H --> I[Kirim respons JSON sukses]
    end
    D --> J([Selesai])
    F --> J
    I --> J
```

---

## 5. Class Diagram

Class diagram berikut menggambarkan dua model Eloquent yang tersisa di aplikasi setelah fitur savings goals dihapus: `User` dan `Transaction`.

```mermaid
classDiagram
    class User {
        +int id
        +string name
        +string username
        +string class
        +string nisn
        +string nip
        +date birth_date
        +enum role
        +string password
        +string remember_token
        +timestamp created_at
        +timestamp updated_at
        +transactions()
        +getAssignedClassGrade()
        +getAssignedClassLabel()
    }
    class Transaction {
        +int id
        +int user_id
        +enum type
        +decimal amount
        +date transaction_date
        +timestamp created_at
        +timestamp updated_at
        +user()
    }
    User "1" --> "0..*" Transaction : melakukan
```

**Keterangan:**
- `User.transactions()` adalah relasi `hasMany(Transaction::class)`.
- `Transaction.user()` adalah relasi `belongsTo(User::class)`.
- `role` bertipe enum dengan nilai `superadmin`, `admin`, atau `siswa`.
- `type` bertipe enum dengan nilai `income`, `expense`, `deposit`, atau `withdrawal` (aplikasi saat ini hanya mencatat transaksi `deposit`).
- `transactions.user_id` bersifat nullable dengan foreign key `ON DELETE CASCADE`.
- Model `SavingsGoal` dan seluruh relasinya sudah dihapus.

---

## 6. ERD (Entity Relationship Diagram)

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar username UK
        varchar class
        varchar nisn UK "nullable"
        varchar nip UK "nullable"
        date birth_date
        enum role "superadmin, admin, siswa"
        varchar password
        varchar remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }
    TRANSACTIONS {
        bigint id PK
        bigint user_id FK "nullable, on delete cascade"
        enum type "income, expense, deposit, withdrawal"
        decimal amount "15,2"
        date transaction_date
        timestamp created_at
        timestamp updated_at
    }
    USERS |o--o{ TRANSACTIONS : melakukan
```

**Keterangan relasi:**
- `USERS` ke `TRANSACTIONS`: satu user dapat memiliki nol atau banyak transaksi; setiap transaksi merujuk ke nol atau satu user karena `user_id` nullable.
- Foreign key `transactions_user_id_foreign`: `ON DELETE CASCADE` (jika user dihapus, transaksinya ikut terhapus).
- Tabel `savings_goals` dan kolom `transactions.savings_goal_id` sudah dihapus melalui migrasi `2026_12_15_000000_drop_savings_goals_table.php`.
- Kolom `category` dan `description` pada tabel `transactions` sudah dihapus melalui migrasi `2026_12_11_000001_drop_category_and_description_from_transactions_table.php`.
- Tabel bawaan framework Laravel (`migrations`, `sessions`, `cache`, `cache_locks`, `jobs`, `failed_jobs`) tidak ditampilkan karena bukan entitas bisnis aplikasi.
