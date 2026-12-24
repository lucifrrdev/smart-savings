# Use Case Diagram & Spesifikasi Use Case — Smart Savings

Dokumen ini berisi use case diagram, daftar aktor, daftar use case, relasi antar use case, dan skenario use case untuk sistem **Smart Savings (Tabungan Sekolah)**.

- Diagram pada dokumen ini ditulis dengan **Mermaid** sehingga langsung tampil di Markdown (GitHub, VS Code, GitLab, Obsidian).
- Kumpulan diagram lain (flowchart, sequence, activity, class diagram, ERD): [`diagrams.md`](diagrams.md)
- Versi gambar use case: [`use-case-diagram.png`](use-case-diagram.png) · [`use-case-diagram.svg`](use-case-diagram.svg)

---

## 1. Deskripsi Sistem

Smart Savings adalah aplikasi web tabungan sekolah berbasis Laravel yang terintegrasi dengan perangkat IoT (mesin setor). Siswa terdaftar dapat menyetor uang melalui mesin setor menggunakan NISN, lalu setoran tersebut tercatat otomatis sebagai transaksi dan menambah saldo tabungan siswa. Sistem menyediakan dashboard ringkasan tabungan, riwayat transaksi, pencarian/filter, ekspor Excel, serta pengelolaan akun pengguna berdasarkan peran.

---

## 2. Use Case Diagram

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

Seluruh aktor yang berinteraksi dengan sistem ditampilkan secara langsung: **Tamu**, **Siswa**, **Wali Kelas (Admin)**, **Superadmin**, dan **Perangkat IoT (Mesin Setor)**. Use case umum (logout, dashboard, riwayat transaksi, pencarian/filter, dan ekspor Excel) terhubung ke ketiga aktor pengguna yang sudah login (Siswa, Admin, Superadmin), sedangkan use case khusus hanya terhubung ke aktor yang berhak.

---

## 3. Aktor

| No | Aktor | Deskripsi | Hak Akses Utama |
|----|-------|-----------|-----------------|
| 1 | **Tamu** | Pengguna yang belum login | Registrasi akun (Siswa atau Wali Kelas) dan Login |
| 2 | **Siswa** | Siswa terdaftar (role `siswa`) | Logout, melihat dashboard, melihat riwayat transaksi, mencari & memfilter transaksi, mengekspor riwayat ke Excel; data yang tampil hanya data tabungan pribadi |
| 3 | **Wali Kelas (Admin)** | Guru/wali kelas terdaftar (role `admin`) | Logout, melihat dashboard, melihat riwayat transaksi, mencari & memfilter transaksi, mengekspor riwayat ke Excel; memantau setoran siswa di kelas yang diampu |
| 4 | **Superadmin** | Administrator sistem (role `superadmin`) | Logout, melihat dashboard, melihat riwayat transaksi, mencari & memfilter transaksi, mengekspor riwayat ke Excel; mengelola akun pengguna dan memfilter data per kelas |
| 5 | **Perangkat IoT (Mesin Setor)** | Perangkat setor otomatis yang memanggil endpoint `POST /api/iot/deposit` | Mencatat setoran otomatis sebagai transaksi tabungan siswa |

---

## 4. Daftar Use Case

| ID | Use Case | Aktor Utama | Relasi | Deskripsi |
|----|----------|-------------|--------|-----------|
| UC-01 | Registrasi Akun | Tamu | — | Mendaftar sebagai Siswa atau Wali Kelas, lalu otomatis login |
| UC-02 | Login | Tamu | — | Masuk menggunakan username dan password |
| UC-03 | Logout | Siswa, Wali Kelas (Admin), Superadmin | — | Mengakhiri sesi login |
| UC-04 | Melihat Dashboard Ringkasan Tabungan | Siswa, Wali Kelas (Admin), Superadmin | — | Melihat pemasukan hari ini, pemasukan 7 hari terakhir, total tabungan per kelas, dan transaksi terbaru sesuai cakupan peran |
| UC-05 | Melihat Riwayat Transaksi | Siswa, Wali Kelas (Admin), Superadmin | — | Melihat daftar setoran beserta total tabungan kumulatif tiap siswa |
| UC-06 | Mencari & Memfilter Transaksi | Siswa, Wali Kelas (Admin), Superadmin | `<<extend>>` UC-05 | Mencari transaksi berdasarkan nama/kelas dan memfilter berdasarkan tanggal/kelas |
| UC-07 | Mengekspor Riwayat ke Excel | Siswa, Wali Kelas (Admin), Superadmin | — | Mengunduh riwayat transaksi dalam format `.xlsx` sesuai filter |
| UC-08 | Memantau Setoran Siswa di Kelas yang Diampu | Wali Kelas (Admin) | — | Melihat dashboard dan riwayat khusus siswa pada kelas yang diampu |
| UC-09 | Mengelola Akun Pengguna | Superadmin | — | Melihat, menambah, mengubah, dan menghapus akun pengguna |
| UC-10 | Memfilter Data per Kelas | Superadmin | — | Membatasi riwayat transaksi/ekspor pada kelas tertentu (atau semua kelas) |
| UC-11 | Mencatat Setoran Otomatis | Perangkat IoT | — | Menerima data setoran dari mesin setor dan mencatat transaksi deposit |

### Relasi Antar Use Case

| Relasi | Use Case Asal | Use Case Tujuan | Keterangan |
|--------|---------------|-----------------|------------|
| `<<extend>>` | UC-06 Mencari & Memfilter Transaksi | UC-05 Melihat Riwayat Transaksi | Pencarian/filter merupakan perilaku opsional yang memperluas tampilan riwayat |

---

## 5. Skenario Use Case

### UC-01 — Registrasi Akun

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Tamu |
| **Pra-kondisi** | Tamu belum login dan berada di halaman registrasi |
| **Pasca-kondisi** | Akun baru tersimpan dan pengguna langsung login diarahkan ke dashboard |

**Alur utama:**
1. Tamu memilih jenis pendaftaran: **Siswa** atau **Wali Kelas**.
2. Sistem menampilkan formulir sesuai jenis pendaftaran.
3. Tamu mengisi nama lengkap, kelas, tanggal lahir, username, password, dan konfirmasi password.
4. Untuk **Siswa**, tamu mengisi NISN; untuk **Wali Kelas**, tamu mengisi NIP dan kelas yang diampu.
5. Sistem memvalidasi keunikan username, NISN/NIP, serta kekuatan password (minimal 8 karakter, mengandung huruf besar, huruf kecil, angka, dan karakter khusus).
6. Sistem menyimpan akun baru: pendaftar siswa mendapat role `siswa`, pendaftar wali kelas mendapat role `admin`; password di-hash menggunakan bcrypt.
7. Sistem melakukan login otomatis dan mengarahkan pengguna ke `/dashboard`.

**Alur alternatif:**
- Jika validasi gagal, sistem menampilkan pesan kesalahan dan mengembalikan isian formulir.

---

### UC-02 — Login

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Tamu |
| **Pra-kondisi** | Tamu memiliki akun terdaftar dan belum login |
| **Pasca-kondisi** | Sesi login aktif dan pengguna diarahkan ke dashboard |

**Alur utama:**
1. Tamu memasukkan username dan password (opsional centang "ingat saya").
2. Sistem mencari pengguna berdasarkan username.
3. Sistem memverifikasi password:
   - Jika password di database sudah ter-hash, verifikasi dilakukan dengan pencocokan hash.
   - Jika password masih tersimpan sebagai teks biasa dan cocok, sistem otomatis melakukan hash ulang lalu memproses login.
4. Sistem meregenerasi sesi dan mengarahkan pengguna ke `/dashboard`.

**Alur alternatif:**
- Jika username/password salah, sistem menampilkan pesan gagal login.

---

### UC-03 — Logout

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Siswa, Wali Kelas (Admin), Superadmin |
| **Pra-kondisi** | Pengguna sedang login |
| **Pasca-kondisi** | Sesi berakhir dan pengguna diarahkan ke halaman login |

**Alur utama:**
1. Pengguna menekan tombol logout pada sidebar.
2. Sistem mengakhiri sesi autentikasi, membatalkan sesi, dan meregenerasi token CSRF.
3. Sistem mengarahkan pengguna ke halaman login dengan pesan berhasil keluar.

---

### UC-04 — Melihat Dashboard Ringkasan Tabungan

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Siswa, Wali Kelas (Admin), Superadmin |
| **Pra-kondisi** | Pengguna sudah login |
| **Pasca-kondisi** | Dashboard ringkasan tabungan ditampilkan sesuai cakupan peran |

**Alur utama:**
1. Pengguna membuka halaman `/dashboard`.
2. Sistem menentukan cakupan data berdasarkan role:
   - **Siswa:** hanya transaksi milik sendiri; kartu total tabungan menampilkan tabungan pribadi.
   - **Wali Kelas:** hanya siswa pada kelas yang diampu.
   - **Superadmin:** seluruh kelas (Kelas 4, 5, dan 6).
3. Sistem menghitung:
   - Pemasukan hari ini (total setoran bertipe `deposit` hari ini).
   - Pemasukan 7 hari terakhir.
   - Total siswa yang menabung (jumlah `user_id` unik yang melakukan deposit; tidak ditampilkan untuk siswa).
   - Ringkasan per kelas: total tabungan, jumlah siswa menabung, dan pemasukan hari ini.
   - 5 transaksi deposit terbaru.
4. Sistem menampilkan seluruh ringkasan tersebut pada halaman dashboard.

---

### UC-05 — Melihat Riwayat Transaksi

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Siswa, Wali Kelas (Admin), Superadmin |
| **Pra-kondisi** | Pengguna sudah login |
| **Pasca-kondisi** | Daftar riwayat transaksi deposit ditampilkan |

**Alur utama:**
1. Pengguna membuka menu **Riwayat Transaksi** (`/transactions`).
2. Sistem mengambil data transaksi bertipe `deposit` sesuai cakupan role:
   - **Siswa:** transaksi milik sendiri.
   - **Wali Kelas:** transaksi siswa pada kelas yang diampu.
   - **Superadmin:** transaksi seluruh kelas (dapat difilter per kelas).
3. Sistem menghitung **total tabungan kumulatif** setiap siswa sampai transaksi tersebut (penjumlahan seluruh setoran sebelumnya ditambah setoran pada baris tersebut).
4. Sistem mengurutkan data dari tanggal transaksi terbaru dan menampilkan 50 data per halaman.

**Alur alternatif:**
- Jika belum ada transaksi, sistem menampilkan pesan data kosong.

---

### UC-06 — Mencari & Memfilter Transaksi

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Siswa, Wali Kelas (Admin), Superadmin |
| **Pra-kondisi** | Pengguna sudah login dan berada di halaman riwayat transaksi |
| **Pasca-kondisi** | Hasil riwayat transaksi sesuai kata kunci dan filter ditampilkan |

**Alur utama:**
1. Pengguna mengisi kata kunci pencarian (nama siswa atau kelas) dan/atau memilih tanggal transaksi.
2. Pengguna menekan tombol filter/cari.
3. Sistem menambahkan kondisi pencarian `LIKE` pada nama/kelas serta filter tanggal pada query transaksi.
4. Sistem menampilkan ulang daftar riwayat beserta total tabungan kumulatif sesuai hasil filter.

**Alur alternatif:**
- Jika tidak ada transaksi yang cocok, sistem menampilkan pesan data kosong.

---

### UC-07 — Mengekspor Riwayat ke Excel

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Siswa, Wali Kelas (Admin), Superadmin |
| **Pra-kondisi** | Pengguna sudah login dan berada di halaman riwayat transaksi |
| **Pasca-kondisi** | File Excel (`.xlsx`) berisi riwayat transaksi berhasil diunduh |

**Alur utama:**
1. Pengguna membuka modal **Export XLSX**.
2. Pengguna memilih cakupan data:
   - Semua data, hari ini, tanggal tertentu, atau rentang tanggal.
   - Khusus Superadmin: dapat memilih semua kelas atau satu kelas tertentu.
3. Sistem mengambil data transaksi deposit menggunakan cakupan role dan filter yang sama dengan halaman riwayat.
4. Sistem menyusun file `.xlsx` dengan kolom: No, Tanggal Masuk, NISN, Nama Siswa, Kelas, Jumlah Masuk (Rp), dan Total Tabungan (Rp), serta baris total keseluruhan di bagian bawah.
5. Sistem mengirimkan file unduhan dengan nama file yang disesuaikan berdasarkan role/kelas dan periode tanggal.

---

### UC-08 — Memantau Setoran Siswa di Kelas yang Diampu

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Wali Kelas (Admin) |
| **Pra-kondisi** | Pengguna login dengan role `admin` dan memiliki data kelas yang diampu |
| **Pasca-kondisi** | Data setoran siswa pada kelas yang diampu ditampilkan |

**Alur utama:**
1. Admin membuka dashboard atau riwayat transaksi.
2. Sistem mengekstrak angka kelas dari data kelas admin (contoh: "Wali Kelas 4" menghasilkan kelas 4).
3. Sistem membatasi query transaksi ke siswa yang kelasnya sesuai dengan kelas yang diampu.
4. Sistem menampilkan total tabungan kelas, jumlah siswa yang menabung, pemasukan hari ini, dan transaksi terbaru siswa kelas tersebut.

**Alur alternatif:**
- Jika data kelas tidak memuat angka, sistem menggunakan pencocokan string kelas admin; jika tetap tidak ada data yang cocok, daftar ditampilkan kosong.

---

### UC-09 — Mengelola Akun Pengguna

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Superadmin |
| **Pra-kondisi** | Pengguna login dengan role `superadmin` |
| **Pasca-kondisi** | Data pengguna ditambahkan, diubah, atau dihapus |

**Alur utama (melihat daftar):**
1. Superadmin membuka menu **Hak Akses** (`/users`).
2. Sistem menampilkan daftar pengguna selain akun superadmin yang sedang login, diurutkan berdasarkan role lalu nama (15 data per halaman).
3. Sistem menyediakan filter klasifikasi: Semua, Admin, Kelas 4, Kelas 5, dan Kelas 6 beserta jumlahnya.

**Alur utama (tambah pengguna):**
1. Superadmin membuka modal **Tambah User Baru** dan memilih role: Siswa, Admin (Wali Kelas), atau Superadmin.
2. Superadmin mengisi nama, username, kelas/penugasan, tanggal lahir, NISN (siswa) atau NIP (wajib untuk admin, opsional untuk superadmin), serta password dan konfirmasi.
3. Sistem memvalidasi keunikan username, NISN/NIP, dan kekuatan password, lalu menyimpan pengguna baru dengan password ter-hash.

**Alur utama (ubah pengguna):**
1. Superadmin memilih tombol **Edit** pada salah satu pengguna.
2. Superadmin mengubah data pada modal edit (password boleh dikosongkan jika tidak ingin diubah).
3. Sistem memvalidasi data dan menyimpan perubahan.

**Alur utama (hapus pengguna):**
1. Superadmin menekan tombol **Hapus** pada pengguna.
2. Sistem meminta konfirmasi, lalu menghapus akun pengguna dari database.

**Alur alternatif:**
- Superadmin tidak diizinkan mengubah atau menghapus akunnya sendiri; sistem menampilkan pesan kesalahan.

---

### UC-10 — Memfilter Data per Kelas

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Superadmin |
| **Pra-kondisi** | Pengguna login dengan role `superadmin` |
| **Pasca-kondisi** | Data transaksi/ekspor hanya menampilkan kelas yang dipilih |

**Alur utama:**
1. Superadmin membuka halaman riwayat transaksi atau modal export.
2. Superadmin memilih kelas pada filter kelas (atau memilih "Semua Kelas").
3. Sistem menambahkan kondisi filter kelas pada query transaksi bila kelas tertentu dipilih.
4. Sistem menampilkan data atau menghasilkan file ekspor sesuai kelas yang dipilih; nama file dan judul sheet menyesuaikan kelas tersebut.

---

### UC-11 — Mencatat Setoran Otomatis

| Komponen | Keterangan |
|----------|------------|
| **Aktor** | Perangkat IoT (Mesin Setor) |
| **Pra-kondisi** | Perangkat mengirim request `POST /api/iot/deposit` berisi `nisn` dan `amount` yang valid |
| **Pasca-kondisi** | Transaksi setoran tercatat dan total tabungan siswa bertambah |

**Alur utama:**
1. Perangkat IoT mengirim data `nisn` siswa dan nominal setoran.
2. Sistem memvalidasi bahwa `nisn` wajib diisi berupa string dan `amount` termasuk nominal yang diizinkan: 1.000, 2.000, 5.000, atau 10.000.
3. Sistem mencari data siswa berdasarkan NISN.
4. Sistem mencatat transaksi baru bertipe `deposit` dengan `user_id` siswa, nominal setoran, dan tanggal hari ini.
5. Sistem menghitung total tabungan siswa dari akumulasi seluruh transaksi `deposit` milik siswa tersebut.
6. Sistem mengembalikan respons JSON sukses berisi nama siswa, kelas, nominal ditabung, dan total tabungan siswa.

**Alur alternatif:**
- Jika NISN tidak ditemukan, sistem mengembalikan respons JSON error dengan status HTTP 404.
- Jika validasi input gagal, sistem mengembalikan respons kesalahan validasi.

---

## 6. Catatan Implementasi

- Endpoint IoT (`POST /api/iot/deposit`) bersifat publik dan hanya memvalidasi payload (`nisn` dan `amount`); belum ada autentikasi khusus perangkat.
- Semua transaksi yang ditampilkan dan diekspor adalah transaksi bertipe `deposit`.
- Fitur **savings goals** (target tabungan) sudah dihapus dari database dan aplikasi karena tidak terpakai; total tabungan siswa dihitung dari akumulasi transaksi `deposit`.
- Superadmin tidak dapat mengubah atau menghapus akunnya sendiri melalui menu Hak Akses.
- Hak akses halaman `/users` dibatasi oleh middleware `superadmin`; halaman lain yang membutuhkan login dilindungi middleware `auth`.
