# _ITShelf_

Sistem manajemen perpustakaan digital ITS berbasis web yang menangani alur operasional perpustakaan secara menyeluruh—mulai dari eksplorasi katalog buku, pencarian otomatis metadata buku melalui External API pada form tambah/edit buku, pengajuan dan persetujuan peminjaman dengan pembaruan stok otomatis, moderasi ulasan pengguna, hingga *seeding* data ulasan dari External API.

©️2026. Final Project Pemrograman Web Kelompok 3.

### Contributors

| Nama | NRP |
|-----|-----|
| **Darwisy** Ahmad Alfayyadl | 5025251036 |
| Aziz Al**faris**i | 5025251130 |
| Gede Mahendra **Nanda** Udrayana | 5025251224 |

---

## Main Features

### 1. Autentikasi & Manajemen Pengguna (`auth/`)
* Registrasi akun baru, login, dan logout (`auth/register.php`, `auth/login.php`, `auth/logout.php`).
* Manajemen pengguna khusus **Admin** (`auth/users.php`) untuk mengelola data serta role akun (`customer`, `staff`, `admin`).
* Pembatasan akses halaman dan aksi berbasis role (`cekRole()`) serta validasi kepemilikan data (`cekOwner()`).

### 2. Katalog & Manajemen Buku (`books/` & `api/external_book_lookup.php`)
* Daftar katalog buku publik dengan informasi penulis, genre, dan ketersediaan stok (`books/index.php`).
* Halaman detail buku lengkap dengan komponen ulasan pembaca (`books/detail.php`).
* Operasi CRUD buku (`books/form.php`, `books/delete.php`) khusus **Staff** dan **Admin**, dilengkapi fitur pencarian metadata buku eksternal melalui endpoint API untuk membantu pengisian informasi buku secara cepat.

### 3. Sirkulasi Peminjaman Buku (`interactions/borrow.php` & `api/borrows.php`)
* **Mode Customer:** Mengajukan peminjaman buku baru, melihat riwayat peminjaman pribadi, memfilter status, serta mengubah tanggal atau membatalkan pengajuan selama status masih `pending`.
* **Mode Staff & Admin:** Melihat seluruh daftar peminjaman lintas pengguna, menyetujui, menolak mengedit, maupun menghapus data peminjaman.

### 4. Ulasan & Rating Buku (`interactions/review.php` & `api/reviews.php`)
* Perhitungan rata-rata rating bintang (`1–5`) secara otomatis dan filter ulasan berdasarkan jumlah bintang.
* **Customer** dapat menambah, mengedit, dan menghapus ulasannya sendiri, sementara **Staff** dan **Admin** memiliki hak moderasi untuk menghapus ulasan.

### 5. Integrasi External API & Secure JSON Endpoints (`api/`)
* **External Book Lookup (`api/external_book_lookup.php`):** Mengambil metadata buku dari layanan External API untuk mengisi detail buku.
* **JSON Reviews API (`api/external_reviews.php`):** Menyediakan data ulasan dan mengambil komentar dari `https://dummyjson.com/comments`.

---

## Tech Stack
| Section | Specification |
| --- | --- |
| **Backend** | PHP 8.x (Native) + PDO |
| **Database** | MySQL |
| **Frontend** | HTML5, Bootstrap 5.3.3, Custom CSS, Google Fonts |
| **HTTP Client & External Services** | PHP `cURL`, External Book Lookup API, & DummyJSON REST API |
| **Web Server** | Apache (XAMPP) |

---

## Directory Structure

```text
itshelf/
├── api/
│   ├── borrows.php                # Backend CRUD peminjaman & approval stok
│   ├── external_book_lookup.php   # Endpoint lookup metadata buku dari External API
│   ├── external_reviews.php       # Secure JSON API (GET) & DummyJSON seeder (POST)
│   └── reviews.php                # Backend CRUD ulasan buku
├── assets/
│   └── css/
│       └── app.css                # Styling kustom navbar, sidebar admin, & komponen UI
├── auth/
│   ├── login.php                  # Halaman & proses login
│   ├── logout.php                 # Penghancuran session & logout
│   ├── register.php               # Halaman & proses registrasi customer
│   └── users.php                  # Manajemen data & role pengguna (Admin)
├── books/
│   ├── book_helper.php            # Fungsi bantu query & validasi buku
│   ├── delete.php                 # Proses hapus buku
│   ├── detail.php                 # Halaman detail buku & integrasi renderReviewSection()
│   ├── form.php                   # Form tambah/edit buku + integrasi external book lookup
│   └── index.php                  # Halaman utama katalog buku
├── interactions/
│   ├── borrow.php                 # Antarmuka peminjaman (Customer) & panel Acc/Reject (Staff/Admin)
│   └── review.php                 # Komponen UI daftar review, filter rating, & modal form
├── config.php                     # Koneksi database PDO, session, BASE_URL, cekRole(), & cekOwner()
├── database.sql                   # Skema tabel relasional & data awal (seed)
├── index.php                      # Entry point (redirect ke katalog buku)
├── layout.php                     # Template header/footer adaptif (Top Navbar & Admin Sidebar)
└── README.md                      # Dokumentasi proyek
```
---

## Database Scheme

Database menggunakan 5 tabel relasional dengan *Foreign Key constraints*:
1. `users` — Menyimpan kredensial (`password_hash`) dan `role` (`customer`, `staff`, `admin`).
2. `genres` — Daftar kategori/genre buku.
3. `books` — Data buku beserta `genre_id` dan jumlah `stock`.
4. `reviews` — Relasi `book_id` dan `user_id` dengan nilai `rating` (1–5) dan `comment`.
5. `borrowings` — Relasi `book_id` dan `user_id` dengan `borrow_date`, `return_date`, dan `status` (`pending`, `approved`, `rejected`).

---

## How to Run (Installation & Setup)

1. **Clone atau Ekstrak Proyek**
   Letakkan folder proyek ke dalam direktori root web server Anda (misalnya `C:\xampp\htdocs\itshelf`).
2. **Buat & Impor Database**
   * Buka **phpMyAdmin** atau klien MySQL Anda.
   * Buat database baru sesuai konfigurasi pada `config.php`.
   * Impor file `database.sql` ke dalam database tersebut.
3. **Sesuaikan Konfigurasi (`config.php`)**
   Pastikan kredensial database dan konstanta `BASE_URL` sesuai dengan environment lokal Anda (misalnya `define('BASE_URL', '/itshelf');`).
4. **Jalankan Server**
   * Aktifkan modul **Apache** dan **MySQL** pada XAMPP/Laragon.
   * Pastikan ekstensi `pdo_mysql` dan `curl` aktif pada `php.ini`.
   * Buka browser dan akses `http://localhost/itshelf`.

---

## API Endpoint Documentation

Seluruh endpoint berada di dalam direktori `api/` dan dilindungi oleh autentikasi sesi (`cekRole()`).

### 1. External & Secure JSON Endpoints

| Endpoint | Method | Akses Role | Deskripsi |
|----------|--------|------------|-----------|
| `/api/external_book_lookup.php` | `GET` | `staff`, `admin` | Mengambil referensi metadata buku dari External API untuk pengisian otomatis pada `books/form.php`. |
| `/api/external_reviews.php?book_id={id}` | `GET` | `customer`, `staff`, `admin` | Mengembalikan daftar ulasan (`id`, `book_id`, `rating`, `comment`, `created_at`, `username`, `role`) dan rata-rata rating buku (`total_reviews`, `average_rating`) dalam format JSON. |
| `/api/external_reviews.php` | `POST` | `admin` | Mengambil komentar acak dari DummyJSON (`limit` default `3`, maks `10`) dan menyimpannya ke tabel `reviews`. |

### 2. Internal CRUD Endpoints
* **`POST /api/borrows.php`** — Memproses `action`: `create` (`customer`), `update` (pemilik saat `pending` / `staff` & `admin`), `set_status` (`staff` & `admin`), dan `delete` (pemilik saat `pending` / `staff` & `admin`).
* **`POST /api/reviews.php`** — Memproses `action`: `create` (user login), `update` (pemilik review), dan `delete` (pemilik review / `staff` & `admin`).

---

## Security Hardening Specification

Aplikasi menerapkan langkah-langkah pengamanan berikut pada seluruh lapisan backend dan frontend:

* **SQL Injection Prevention:** Seluruh kueri database yang menerima parameter dinamis menggunakan **PDO Prepared Statements** (`$pdo->prepare()` & `execute()`) dengan mode emulasi dinonaktifkan.
* **Cross-Site Scripting (XSS) Protection:** Seluruh output dinamis yang berasal dari input pengguna maupun External API di-escape menggunakan `htmlspecialchars()` sebelum dirender ke HTML.
* **Role-Based Access Control (RBAC) & IDOR Protection:**
  * Pembatasan akses endpoint dan halaman berdasarkan peran melalui `cekRole()`.
  * Pencegahan *Insecure Direct Object Reference (IDOR)* melalui `cekOwner()` agar `customer` hanya dapat mengubah atau menghapus ulasan dan pengajuan peminjaman miliknya sendiri.
* **Password Security:** Penyimpanan kata sandi menggunakan algoritma hashing satu arah `password_hash()` dan verifikasi via `password_verify()`, serta tidak pernah mengekspos kolom `password` pada kueri tampilan maupun respons JSON API.
* **HTTP Security Headers & Method Validation:**
  * Penambahan header `X-Content-Type-Options: nosniff` dan `X-Frame-Options: DENY` pada endpoint API untuk mencegah *MIME-sniffing* dan *clickjacking*.
  * Penolakan metode HTTP yang tidak diizinkan dengan kode status `405 Method Not Allowed`.
* **Database Integrity & External API Bounds:**
  * Penggunaan transaksi database (`beginTransaction()`, `commit()`, `rollBack()`) saat perubahan status peminjaman dan stok buku agar tidak terjadi inkonsistensi stok.
  * Pembatasan jumlah pengambilan data eksternal (`limit` dibatasi 1–10) serta pengaturan timeout koneksi `cURL` (`CURLOPT_TIMEOUT`) dan verifikasi SSL (`CURLOPT_SSL_VERIFYPEER`).
