# XeonFinancePHP

Aplikasi web manajemen keuangan pribadi multi-pengguna berbasis **PHP 8.2 (MVC & OOP)**, **MariaDB/MySQL**, **JavaScript**, dan **CSS** dengan arah visual kuning hangat ala Neobank yang responsif di desktop maupun ponsel.

---

## Fitur Utama

- **Multi-Pengguna & Isolasi Data:** Registrasi, masuk, keluar, ubah profil/kata sandi, serta pemisahan data ketat per pengguna (`user_id`). Pengguna baru otomatis mendapatkan 15 kategori bawaan (5 pemasukan, 10 pengeluaran) dan dapat menambah kategori kustom sendiri.
- **Multi-Rekening / Dompet Manual:** Tambah dan kelola berbagai rekening bank, e-wallet, uang tunai, atau simpanan secara manual beserta saldo awal, 4 digit terakhir opsional, warna kartu, fitur penyesuaian saldo tercatat (`adjustment`), dan pengarsipan rekening (diizinkan saat saldo `Rp0`).
- **Transaksi Atomik:** Catat pemasukan (`income`), pengeluaran harian (`expense`), dan transfer antar rekening (`transfer`) dengan pembaruan saldo otomatis di dalam transaksi database (`PDO::beginTransaction()` + `SELECT ... FOR UPDATE`). Dilengkapi filter multi-kriteria, pencarian catatan, paginasi, serta edit/hapus transaksi manual dengan rollback saldo otomatis.
- **Anggaran Bulanan:** Tetapkan batas pengeluaran bulanan per kategori dengan perhitungan realisasi aktual dan status *Aman*, *Mendekati Batas* (>= 80%), serta *Melebihi Batas* (> 100%).
- **Target Tabungan (Savings Goals):** Buat target tabungan, setor dana dari rekening aktif, dan cairkan kembali ke rekening jika diperlukan. Total Kekayaan di Ringkasan menggabungkan saldo rekening aktif dan dana target tabungan secara transparan.
- **Utang & Piutang:** Catat utang (`payable`) dan piutang (`receivable`), catat pembayaran parsial atau lunas yang terhubung ke rekening, serta batalkan riwayat cicilan secara atomik.
- **Laporan, Grafik Interaktif & Ekspor:**
  - Ringkasan arus kas bulanan dengan pembanding bulan sebelumnya (tanpa angka fiktif).
  - Grafik batang + garis tren arus kas 6 bulan serta doughnut komposisi pengeluaran per kategori menggunakan **Chart.js 4** (dengan fallback SVG otomatis jika offline).
  - Ekspor riwayat transaksi ke **CSV** (UTF-8 BOM untuk Excel + sanitasi formula injection) dan tampilan **Cetak / Simpan PDF**.
- **Antarmuka Modern & Responsif:** Sidebar terstruktur di desktop, navigasi bawah di ponsel (target sentuh >= 44px), animasi halus **GSAP 3**, aksen 3D ringan **Three.js** (menghormati `prefers-reduced-motion`), serta aksesibilitas keyboard (`Tab`, `Enter`, `Escape`).

---

## Arsitektur & Struktur Proyek

Proyek ini dibangun dengan arsitektur **Native PHP 8.2 MVC + OOP (Zero-Dependency)** tanpa membutuhkan Composer atau Node.js build step.

```text
XeonFinancePHP/
├── .env                        # Konfigurasi lokal (tidak di-commit)
├── .env.example                # Contoh konfigurasi environment
├── .htaccess                   # Proteksi direktori privat & rewrite ke public/
├── DESIGN.md                   # Panduan sistem desain, warna, dan tipografi
├── config/
│   ├── app.php                 # Konfigurasi aplikasi (nama, timezone, debug, sesi)
│   └── database.php            # Konfigurasi koneksi MariaDB/MySQL dari .env
├── database/
│   ├── schema.sql              # Skema 8 tabel (InnoDB, utf8mb4, BIGINT IDR)
│   └── setup.php               # Skrip inisialisasi database (CLI only)
├── docs/
│   ├── DEPLOY-INFINITYFREE.md  # Panduan deploy ke InfinityFree
│   └── superpowers/            # Dokumen desain & rencana implementasi
├── public/
│   ├── .htaccess               # Front controller rewrite
│   ├── index.php               # Entry point, autoloader PSR-4, dan daftar route
│   └── assets/
│       ├── css/                # tokens.css, base.css, layout.css, components.css, print.css
│       ├── js/                 # app.js, currency-input.js, modals.js, motion.js, charts.js, scene3d.js
│       └── images/             # logo-xeon.png, auth-visual.png, wallet-empty.png
├── app/
│   ├── Core/                   # Autoloader, Env, Database, Router, Request, Response, Session, Csrf,
│   │                           # Auth, RateLimiter, SecurityHeaders, Validator, View, Format
│   ├── Controllers/            # Penangan HTTP per modul
│   ├── Services/               # Logika bisnis & transaksi database atomik
│   ├── Repositories/           # Akses data PDO Prepared Statements
│   └── Views/                  # Template HTML/PHP (layouts, partials, modul)
└── tests/
    └── run.php                 # Suite pengujian PHP CLI (unit & integrasi DB)
```

---

## Keamanan yang Diterapkan

- **SQL Injection Prevention:** Seluruh query memakai PDO Prepared Statements (`ATTR_EMULATE_PREPARES => false`).
- **Autentikasi & Sesi:** Hashing kata sandi dengan `password_hash` / `password_verify`, regenerasi ID sesi saat login/registrasi/ganti sandi, cookie `HttpOnly` + `SameSite=Lax` + `Secure` otomatis pada HTTPS (termasuk di balik proxy), `use_strict_mode`, serta idle timeout 2 jam.
- **Proteksi Brute-Force:** Pembatasan percobaan login gagal maksimal 5 kali dalam 15 menit per IP + email melalui tabel `login_attempts` (disimpan sebagai hash SHA-256).
- **CSRF & XSS:** Validasi token CSRF pada seluruh form `POST` dan escaping HTML (`Format::e()`) di semua tampilan.
- **HTTP Security Headers:** `Content-Security-Policy`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, dan `Strict-Transport-Security` (HTTPS).
- **Proteksi Berkas & Produksi:** Akses web ke `.env`, `app/`, `config/`, `database/`, `docs/`, dan `tests/` diblokir oleh `.htaccess`; skrip CLI (`setup.php`, `run.php`) menolak permintaan non-CLI; error handler menyembunyikan detail teknis saat `APP_DEBUG=false`.
- **Integritas Moneter:** Nominal Rupiah disimpan sebagai `BIGINT` (bilangan bulat) untuk menghindari galat floating-point, dan ekspor CSV melindungi sel dari *formula injection*.

---

## Prasyarat

- **PHP 8.2+** dengan ekstensi `pdo_mysql` dan `mbstring`
- **MariaDB 10.4+** atau **MySQL 5.7+ / 8.0+**
- **Apache** dengan `mod_rewrite` (misalnya XAMPP) atau PHP built-in server untuk pengembangan lokal

---

## Instalasi & Menjalankan Secara Lokal (XAMPP)

1. **Letakkan proyek** di direktori web server, misalnya `D:\Xampp\htdocs\XeonFinancePHP`.
2. **Salin konfigurasi environment:**
   Pastikan file `.env` tersedia (salin dari `.env.example` bila belum ada) dan sesuaikan kredensial database lokal Anda:
   ```env
   APP_NAME="XeonFinancePHP"
   APP_ENV=local
   APP_DEBUG=true
   APP_TIMEZONE=Asia/Jakarta
   APP_SESSION_NAME=xeon_finance_sid

   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=xeon_finance
   DB_TEST_NAME=xeon_finance_test
   DB_USER=root
   DB_PASS=
   DB_CHARSET=utf8mb4
   ```
3. **Nyalakan MySQL/MariaDB** (dan Apache jika mengakses via `localhost`) di XAMPP Control Panel.
4. **Inisialisasi database** lewat terminal:
   ```powershell
   & "D:\Xampp\php\php.exe" database/setup.php
   ```
   *(Atau impor `database/schema.sql` secara manual melalui phpMyAdmin ke database `xeon_finance`.)*
5. **Buka aplikasi:**
   - Via XAMPP Apache: `http://localhost/XeonFinancePHP/`
   - Atau via PHP built-in server:
     ```powershell
     & "D:\Xampp\php\php.exe" -S 127.0.0.1:8080 -t public
     ```
     lalu buka `http://127.0.0.1:8080`.

---

## Menjalankan Pengujian (Testing)

Pastikan layanan MariaDB/MySQL menyala dan database uji `xeon_finance_test` sudah diinisialisasi lewat `database/setup.php`, lalu jalankan:

```powershell
& "D:\Xampp\php\php.exe" tests/run.php
```

Suite pengujian mencakup format & parser Rupiah, sanitasi CSV, CSRF, Router, `.env` loader, registrasi & kategori bawaan, rate limiter login, manajemen rekening & arsip, transaksi atomik & proteksi IDOR lintas user, anggaran, target tabungan, utang-piutang, serta agregasi laporan.

---

## Deploy ke InfinityFree

Langkah lengkap untuk upload ke `htdocs/`, impor `database/schema.sql` melalui phpMyAdmin VistaPanel, pengaturan `.env` produksi (`APP_DEBUG=false`), dan aktivasi Free SSL tersedia di [docs/DEPLOY-INFINITYFREE.md](docs/DEPLOY-INFINITYFREE.md).
