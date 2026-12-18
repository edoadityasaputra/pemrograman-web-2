# LAPORAN PERANCANGAN SISTEM INFORMASI PERPUSTAKAAN DIGITAL (E-LIBRARY MIKHB)

**Disusun oleh:** [Nama Kamu]
**Institusi:** [Nama Sekolah/Universitas]
**Tahun:** 2026

---

## DAFTAR ISI

1. Pendahuluan
2. Analisis Kebutuhan
3. Perancangan Database
4. Struktur Folder Proyek
5. Modul & Fitur Aplikasi
6. Alur Kerja Sistem
7. Keamanan Sistem
8. Teknologi yang Digunakan
9. Cara Instalasi
10. Penutup

---

## BAB 1 — PENDAHULUAN

### 1.1 Latar Belakang

Perpustakaan sekolah MIKHB memerlukan sistem informasi yang modern untuk mengelola koleksi buku, anggota, peminjaman, pengembalian, serta koleksi digital (e-book). Sistem manual dinilai kurang efisien, terutama dalam hal:

- Pencatatan peminjaman & pengembalian
- Pencarian buku di rak
- Perhitungan denda keterlambatan
- Pembuatan laporan bulanan
- Akses koleksi digital

Oleh karena itu, dikembangkan **Sistem Informasi Perpustakaan Digital (E-Library MIKHB)** berbasis web yang dapat diakses oleh **admin/petugas/pimpinan** dan **anggota** (siswa/siswi).

### 1.2 Tujuan

1. Menyediakan sistem pengelolaan perpustakaan yang **terkomputerisasi**.
2. Memudahkan **admin & petugas** dalam mengelola data buku, anggota, dan transaksi.
3. Memudahkan **anggota** dalam mencari buku, reservasi, membaca e-book, dan melihat riwayat.
4. Menyediakan **laporan otomatis** yang akurat dan real-time.
5. Menyediakan **hak akses** berbeda sesuai role (admin, petugas, pimpinan, anggota).

### 1.3 Manfaat

**Bagi Admin/Petugas:**

- Proses input data lebih cepat
- Pencarian data mudah
- Laporan otomatis

**Bagi Anggota:**

- Bisa cari buku dari mana saja
- Reservasi online
- Baca e-book tanpa datang ke perpustakaan

**Bagi Pimpinan:**

- Laporan statistik real-time
- Monitoring koleksi

---

## BAB 2 — ANALISIS KEBUTUHAN

### 2.1 Kebutuhan Fungsional

| **No** | **Kebutuhan**                                     | **User**                |
| :----- | :------------------------------------------------ | :---------------------- |
| 1      | Login multi-role                                  | Semua                   |
| 2      | Kelola data buku (CRUD + cover)                   | Admin, Petugas          |
| 3      | Kelola kategori, penulis, penerbit                | Admin, Petugas          |
| 4      | Kelola data anggota                               | Admin, Petugas          |
| 5      | Transaksi peminjaman                              | Admin, Petugas          |
| 6      | Transaksi pengembalian + denda                    | Admin, Petugas          |
| 7      | Reservasi buku                                    | Admin, Petugas, Anggota |
| 8      | Upload e-book (PDF/EPUB/MOBI)                     | Admin                   |
| 9      | Atur akses e-book                                 | Admin                   |
| 10     | Laporan (Buku, Anggota, Peminjaman, Pengembalian) | Admin, Pimpinan         |
| 11     | Kelola user & hak akses                           | Admin                   |
| 12     | Profil perpustakaan                               | Admin                   |
| 13     | Pengaturan sistem                                 | Admin                   |
| 14     | Katalog buku (publik)                             | Semua                   |
| 15     | Riwayat pinjam & reservasi                        | Anggota                 |
| 16     | Ganti password                                    | Semua                   |

### 2.2 Kebutuhan Non-Fungsional

| **No** | **Kebutuhan**                                      |
| :----- | :------------------------------------------------- |
| 1      | Aplikasi berbasis web (responsif desktop & mobile) |
| 2      | Waktu respons < 2 detik                            |
| 3      | Password di-hash bcrypt                            |
| 4      | Session timeout 30 menit                           |
| 5      | Soft delete untuk data penting                     |
| 6      | Audit log semua aktivitas                          |
| 7      | Backup database berkala                            |

---

## BAB 3 — PERANCANGAN DATABASE

### 3.1 Nama Database

text

```
datm7517_perpus_mikhb
```

svgsvg

**Engine:** InnoDB
**Charset:** utf8mb4
**Collation:** utf8mb4_unicode_ci

### 3.2 Daftar Tabel (17 Tabel)

| **No** | **Nama Tabel**    | **Fungsi**                   |
| :----- | :---------------- | :--------------------------- |
| 1      | `categories`      | Kategori buku                |
| 2      | `authors`         | Data penulis                 |
| 3      | `publishers`      | Data penerbit                |
| 4      | `books`           | Koleksi buku                 |
| 5      | `members`         | Data anggota + login anggota |
| 6      | `users`           | Admin, Petugas, Pimpinan     |
| 7      | `loans`           | Transaksi peminjaman         |
| 8      | `loan_items`      | Detail buku per transaksi    |
| 9      | `returns`         | Pengembalian + denda         |
| 10     | `reservations`    | Reservasi buku               |
| 11     | `ebook_files`     | File e-book                  |
| 12     | `ebook_access`    | Aturan akses e-book          |
| 13     | `permissions`     | Hak akses per role           |
| 14     | `library_profile` | Profil perpustakaan          |
| 15     | `system_settings` | Pengaturan sistem            |
| 16     | `notifications`   | Notifikasi user              |
| 17     | `activity_logs`   | Audit trail                  |

### 3.3 Struktur Tabel Utama

#### 3.3.1 Tabel `books`

| **Kolom**      | **Tipe**     | **Keterangan**                   |
| :------------- | :----------- | :------------------------------- |
| id             | BIGINT       | Primary key                      |
| isbn           | VARCHAR(30)  | ISBN unik                        |
| judul          | VARCHAR(255) | Judul buku                       |
| kategori_id    | BIGINT       | FK ke categories                 |
| penulis_id     | BIGINT       | FK ke authors                    |
| penerbit_id    | BIGINT       | FK ke publishers                 |
| tahun_terbit   | YEAR         | Tahun                            |
| bahasa         | VARCHAR(50)  | Bahasa                           |
| jumlah_halaman | INT          | Jumlah halaman                   |
| deskripsi      | TEXT         | Deskripsi                        |
| cover_url      | VARCHAR(255) | Path cover                       |
| stok           | INT          | Total stok                       |
| stok_tersedia  | INT          | Stok tersedia                    |
| status         | ENUM         | tersedia/dipinjam/tidak_tersedia |
| created_at     | TIMESTAMP    | Waktu dibuat                     |
| updated_at     | TIMESTAMP    | Waktu diupdate                   |
| deleted_at     | TIMESTAMP    | Soft delete                      |

#### 3.3.2 Tabel `members`

| **Kolom**      | **Tipe**     | **Keterangan**      |
| :------------- | :----------- | :------------------ |
| id             | BIGINT       | Primary key         |
| nomor_anggota  | VARCHAR(30)  | Auto-generate       |
| nama           | VARCHAR(150) | Nama lengkap        |
| email          | VARCHAR(150) | UNIQUE, untuk login |
| password       | VARCHAR(255) | Hash bcrypt         |
| telepon        | VARCHAR(30)  | No HP               |
| alamat         | TEXT         | Alamat              |
| tanggal_lahir  | DATE         | Untuk password awal |
| tanggal_daftar | DATE         | Tanggal daftar      |
| foto_url       | VARCHAR(255) | Path foto           |
| status         | ENUM         | aktif/nonaktif      |

#### 3.3.3 Tabel `loans`

| **Kolom**           | **Tipe**    | **Keterangan**                      |
| :------------------ | :---------- | :---------------------------------- |
| id                  | BIGINT      | Primary key                         |
| kode_transaksi      | VARCHAR(30) | Auto: PJM-YYYYMMDD-XXXX             |
| member_id           | BIGINT      | FK ke members                       |
| petugas_id          | BIGINT      | FK ke users                         |
| tanggal_pinjam      | DATE        |                                     |
| tanggal_jatuh_tempo | DATE        |                                     |
| tanggal_kembali     | DATE        |                                     |
| status              | ENUM        | menunggu/dipinjam/selesai/terlambat |
| catatan             | TEXT        |                                     |

#### 3.3.4 Tabel `ebook_files`

| **Kolom**   | **Tipe**     | **Keterangan** |
| :---------- | :----------- | :------------- |
| id          | BIGINT       | Primary key    |
| book_id     | BIGINT       | FK ke books    |
| file_url    | VARCHAR(255) | Path file      |
| format      | ENUM         | pdf/epub/mobi  |
| ukuran_file | INT          | Dalam KB       |
| status      | ENUM         | aktif/nonaktif |

#### 3.3.5 Tabel `ebook_access`

| **Kolom**        | **Tipe** | **Keterangan**                |
| :--------------- | :------- | :---------------------------- |
| id               | BIGINT   | Primary key                   |
| ebook_id         | BIGINT   | FK ke ebook_files             |
| jenis_akses      | ENUM     | publik/anggota/admin/terbatas |
| can_read_online  | TINYINT  | 0/1                           |
| can_download     | TINYINT  | 0/1                           |
| tanggal_mulai    | DATE     |                               |
| tanggal_berakhir | DATE     |                               |
| status           | ENUM     | aktif/nonaktif                |

### 3.4 Relasi Antar Tabel (ERD)

text

```
books        N---1 categories
books        N---1 authors
books        N---1 publishers
books        1---N ebook_files
ebook_files  1---1 ebook_access

members      1---N loans
loans        1---N loan_items
loans        1---1 returns
members      1---N reservations
books        1---N reservations

users        1---N loans (sebagai petugas)
users        1---N activity_logs
```

svgsvg

---

## BAB 4 — STRUKTUR FOLDER PROYEK

### 4.1 Struktur Utama

text

```
elibrary-mikhb/
│
├── public/                     ← Document root
│   ├── index.php
│   ├── login.php               ← Login admin
│   ├── logout.php
│   │
│   ├── assets/
│   │   ├── css/                ← Style (main, login, sidebar, table, dll.)
│   │   ├── js/                 ← Script (auth, sidebar, books, users, dll.)
│   │   ├── img/                ← Logo, icon, favicon
│   │   └── vendor/             ← Lucide, Chart.js
│   │
│   ├── uploads/                ← File upload user
│   │   ├── covers/             ← Cover buku
│   │   ├── ebooks/             ← File PDF/EPUB
│   │   ├── authors/            ← Foto penulis
│   │   ├── members/            ← Foto anggota
│   │   ├── users/              ← Foto admin
│   │   └── logo/               ← Logo perpustakaan
│   │
│   ├── pages/                  ← 18 halaman admin
│   │   ├── dashboard.php
│   │   ├── data-master/
│   │   ├── transaksi/
│   │   ├── koleksi-digital/
│   │   ├── laporan/
│   │   ├── pengguna-sistem/
│   │   └── components/         ← Sidebar, topbar, footer
│   │
│   └── member/                 ← Area anggota
│       ├── login.php
│       ├── index.php           ← Dashboard anggota
│       ├── katalog.php
│       ├── buku-detail.php
│       ├── e-book.php
│       ├── e-book-baca.php
│       ├── riwayat.php
│       ├── profil.php
│       └── assets/
│           └── css/
│               ├── member.css
│               └── member-app.css
│
├── app/                        ← Logic backend
│   ├── config/
│   │   └── database.php
│   ├── core/
│   │   └── Session.php
│   ├── middleware/
│   │   ├── AuthMiddleware.php
│   │   └── MemberMiddleware.php
│   └── helpers/
│       └── response.php
│
├── api/                        ← Endpoint AJAX
│   ├── auth/                   ← Login/logout admin & member
│   ├── books/                  ← CRUD buku + upload cover
│   ├── categories/
│   ├── authors/
│   ├── publishers/
│   ├── members/
│   ├── loans/
│   ├── returns/
│   ├── reservations/
│   ├── ebooks/
│   ├── users/
│   ├── permissions/
│   ├── settings/
│   ├── reports/
│   └── member/                 ← API khusus anggota
│
├── database/                   ← SQL & backup
│   ├── schema.sql
│   ├── seed.sql
│   └── backups/
│
├── storage/                    ← Log & cache
│   ├── logs/
│   ├── cache/
│   └── temp/
│
├── docs/                       ← Dokumentasi
│   └── erd.png
│
├── .env                        ← Konfigurasi
├── .gitignore
├── composer.json
└── README.md
```

svgsvg

### 4.2 Penjelasan Folder Utama

| **Folder**          | **Fungsi**                                   |
| :------------------ | :------------------------------------------- |
| **public/**         | File yang bisa diakses langsung dari browser |
| **app/**            | Logic backend (tidak bisa diakses langsung)  |
| **api/**            | Endpoint JSON untuk AJAX dari frontend       |
| **database/**       | File SQL & backup                            |
| **storage/**        | File log & cache (tidak publik)              |
| **docs/**           | Dokumentasi & diagram                        |
| **public/uploads/** | Tempat file yang di-upload user              |

---

## BAB 5 — MODUL & FITUR APLIKASI

### 5.1 Halaman Admin (18 Modul)

| **No** | **Modul**            | **Fitur**                          |
| :----- | :------------------- | :--------------------------------- |
| 1      | Dashboard            | Summary cards + aktivitas terbaru  |
| 2      | Data Buku            | CRUD + upload cover + filter       |
| 3      | Data Kategori        | CRUD + jumlah buku                 |
| 4      | Data Penulis         | CRUD + biografi                    |
| 5      | Data Penerbit        | CRUD + kontak                      |
| 6      | Data Anggota         | CRUD + auto nomor + akun login     |
| 7      | Peminjaman           | Multi-buku + auto stok             |
| 8      | Pengembalian         | Auto denda + kondisi buku          |
| 9      | Reservasi            | Setujui/tolak/batalkan             |
| 10     | File E-Book          | Upload PDF/EPUB + grid/table view  |
| 11     | Akses E-Book         | Atur publik/anggota/admin/terbatas |
| 12     | Laporan Buku         | Chart + export Excel               |
| 13     | Laporan Anggota      | Chart pertumbuhan                  |
| 14     | Laporan Peminjaman   | Tren + Top 10 buku                 |
| 15     | Laporan Pengembalian | Distribusi kondisi + denda         |
| 16     | Data User            | CRUD user + reset password         |
| 17     | Hak Akses            | Matriks permission 19 modul        |
| 18     | Profil Perpustakaan  | Edit identitas + logo              |

### 5.2 Halaman Anggota (7 Modul)

| **No** | **Modul**     | **Fitur**                       |
| :----- | :------------ | :------------------------------ |
| 1      | Login Anggota | Email + tanggal lahir           |
| 2      | Dashboard     | Statistik pinjam + buku terbaru |
| 3      | Katalog       | Cari + filter + pagination      |
| 4      | Detail Buku   | Info + tombol reservasi         |
| 5      | E-Book        | Baca online + download          |
| 6      | Riwayat       | Tab peminjaman + reservasi      |
| 7      | Profil        | Edit data + ganti password      |

### 5.3 Pengaturan Sistem (5 Tab)

| **Tab**    | **Setting**                          |
| :--------- | :----------------------------------- |
| Umum       | Nama aplikasi, zona waktu, bahasa    |
| Peminjaman | Max buku, lama pinjam, denda/hari    |
| Notifikasi | Notif pinjam, jatuh tempo, terlambat |
| Tampilan   | Tema, dark mode, sidebar compact     |
| Keamanan   | Session timeout, password min, 2FA   |

---

## BAB 6 — ALUR KERJA SISTEM

### 6.1 Alur Login Admin

text

```
1. Admin buka /login.php
2. Input username/email + password
3. Sistem verifikasi ke tabel users
4. Kalau sukses → set session user_id + role
5. Redirect ke dashboard
6. Setiap halaman cek AuthMiddleware::requireLogin()
```

svgsvg

### 6.2 Alur Login Anggota

text

```
1. Anggota buka /member/login.php
2. Input email + password (tanggal lahir DDMMYYYY)
3. Sistem verifikasi ke tabel members
4. Kalau sukses → set session member_id
5. Redirect ke member/index.php
6. Setiap halaman cek MemberMiddleware::requireLogin()
```

svgsvg

### 6.3 Alur Peminjaman Buku

text

```
1. Petugas buka Transaksi → Peminjaman
2. Klik "Transaksi Baru"
3. Pilih anggota (dari tabel members)
4. Pilih buku (multi, dari tabel books)
5. Set tanggal pinjam + jatuh tempo
6. Klik Simpan
7. Sistem:
   - Generate kode PJM-YYYYMMDD-XXXX
   - INSERT ke loans
   - INSERT ke loan_items (per buku)
   - UPDATE stok_tersedia (kurang)
   - Log ke activity_logs
```

svgsvg

### 6.4 Alur Pengembalian

text

```
1. Petugas buka Transaksi → Pengembalian
2. Klik "Proses Pengembalian"
3. Cari transaksi pinjam yang belum kembali
4. Pilih transaksi
5. Sistem hitung keterlambatan + denda
6. Pilih kondisi buku (baik/rusak/hilang)
7. Klik Proses
8. Sistem:
   - UPDATE loans (status=selesai)
   - INSERT ke returns
   - UPDATE stok_tersedia (tambah, kecuali hilang)
   - Log
```

svgsvg

### 6.5 Alur Reservasi Anggota

text

```
1. Anggota login
2. Buka katalog → klik buku
3. Klik "Reservasi"
4. Sistem:
   - Cek max reservasi (default 2)
   - Cek reservasi aktif untuk buku ini
   - Generate kode RSV-YYYYMMDD-XXXX
   - INSERT ke reservations (status=menunggu)
5. Admin/petugas setujui/tolak
6. Anggota ambil buku → jadi transaksi pinjam
```

svgsvg

### 6.6 Alur E-Book

text

```
1. Admin upload PDF/EPUB/MOBI
2. Admin atur akses (publik/anggota/admin/terbatas)
3. Anggota buka menu E-Book
4. Sistem filter e-book yang boleh diakses
5. Anggota klik "Baca" → viewer PDF
6. Atau "Unduh" (kalau diizinkan)
```

svgsvg

---

## BAB 7 — KEAMANAN SISTEM

### 7.1 Autentikasi

| **Aspek**        | **Implementasi**                   |
| :--------------- | :--------------------------------- |
| Password hash    | bcrypt (`password_hash()`)         |
| Session          | PHP native + regenerate            |
| Session timeout  | 30 menit (configurable)            |
| Cookie           | HttpOnly + SameSite=Lax            |
| Login protection | Optional (blokir setelah 5x gagal) |

### 7.2 Otorisasi

| **Role**     | **Akses**                           |
| :----------- | :---------------------------------- |
| **Admin**    | Full akses semua modul              |
| **Petugas**  | Data master + transaksi             |
| **Pimpinan** | Lihat + laporan                     |
| **Anggota**  | Katalog, reservasi, e-book, riwayat |

Middleware cek role + permission dari tabel `permissions`.

### 7.3 Validasi Input

- **Server-side:** cek semua input dengan `trim()`, `filter_var()`
- **SQL Injection:** semua query pakai `prepare()` + `bind_param()`
- **XSS:** semua output di-escape dengan `htmlspecialchars()`
- **File Upload:**
  - Validasi MIME type via `finfo_file()`
  - Validasi ekstensi
  - Validasi ukuran (max 2MB untuk cover, 50MB untuk e-book)
  - Nama file random
  - `.htaccess` blokir eksekusi PHP di folder upload

### 7.4 Audit Trail

Semua aktivitas user dicatat di tabel `activity_logs`:

- Login / logout
- CRUD data
- Transaksi
- Perubahan setting

---

## BAB 8 — TEKNOLOGI YANG DIGUNAKAN

| **Kategori**       | **Teknologi**                   |
| :----------------- | :------------------------------ |
| **Bahasa Backend** | PHP 7.4+                        |
| **Database**       | MySQL 8 / MariaDB               |
| **Frontend**       | HTML5, CSS3, Vanilla JavaScript |
| **CSS Framework**  | Custom (design system sendiri)  |
| **Icon**           | Lucide Icons (CDN)              |
| **Font**           | Inter (Google Fonts)            |
| **PDF Viewer**     | Browser native                  |
| **Server**         | Apache / LiteSpeed              |
| **Hosting**        | cPanel (shared hosting)         |

### 8.1 Design System

| **Elemen**    | **Nilai**    |
| :------------ | :----------- |
| Font          | Inter        |
| Primary       | `#2563EB`    |
| Primary Dark  | `#1D4ED8`    |
| Sidebar       | `#0F172A`    |
| Background    | `#F8FAFC`    |
| Success       | `#16A34A`    |
| Warning       | `#D97706`    |
| Danger        | `#DC2626`    |
| Border radius | 10–14px      |
| Shadow        | Soft shadows |

---

## BAB 9 — CARA INSTALASI

### 9.1 Kebutuhan Server

- PHP 7.4 atau lebih baru
- MySQL 5.7+ / MariaDB 10.3+
- Ekstensi: `mysqli`, `fileinfo`, `gd` (opsional)
- Ruang: minimal 500 MB

### 9.2 Langkah Instalasi

**1. Upload file**

- Upload seluruh folder `elibrary-mikhb/` ke `public_html/`

**2. Buat database**

- Buka cPanel → MySQL Databases
- Buat database: `datm7517_perpus_mikhb`
- Buat user + password
- Assign user ke database

**3. Import database**

- Buka phpMyAdmin
- Pilih database
- Tab Import → pilih file `schema.sql` → Go

**4. Konfigurasi** `.env`

env

```
APP_URL=https://domainmu.com/perpus_mikhb/public
DB_HOST=localhost
DB_NAME=datm7517_perpus_mikhb
DB_USER=datm7517_user_sekolah
DB_PASS=password_kamu
DB_CHARSET=utf8mb4
SESSION_LIFETIME=30
```

svgsvg

**5. Set permission folder upload**

text

```
public/uploads/covers/   → 755
public/uploads/ebooks/   → 755
public/uploads/logo/     → 755
storage/logs/            → 755
```

svgsvg

**6. Login default**

- URL: `https://datamikhb.my.id/public/perpus_mikhb/public/login.php`
- Username: `admin`
- Password: `password`

**7. Ganti password**

- Login → menu Data User → Edit admin → Ganti password

---

## BAB 10 — PENUTUP

### 10.1 Kesimpulan

Sistem Informasi Perpustakaan Digital (E-Library MIKHB) telah berhasil dirancang dan dibangun dengan fitur lengkap:

- **20 modul admin** untuk pengelolaan perpustakaan
- **7 modul anggota** untuk akses mandiri
- **17 tabel database** dengan relasi terstruktur
- **Keamanan** berlapis (bcrypt, prepared statement, XSS protection)
- **Laporan otomatis** dengan export Excel & PDF
- **Multi-role access** (admin, petugas, pimpinan, anggota)
- **Desain responsif** untuk desktop & mobile

### 10.2 Saran Pengembangan

1. **Notifikasi WA/Email** untuk reminder jatuh tempo
2. **Barcode/QR Scanner** untuk peminjaman cepat
3. **Aplikasi mobile** (Android/iOS)
4. **Backup otomatis** ke cloud
5. **Dark mode** untuk kenyamanan malam

---

**— SELESAI —**