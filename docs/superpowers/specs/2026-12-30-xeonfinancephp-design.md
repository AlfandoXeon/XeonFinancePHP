# XeonFinancePHP — Design Document

**Tanggal:** 2026-12-30  
**Status:** Siap Disetujui (lolos Builder Check)  
**Target Lingkungan:** XAMPP lokal (`D:\Xampp\htdocs\XeonFinancePHP`), PHP 8.2.12, MariaDB 10.4.32, Apache (`mod_rewrite`)

---

## 1. Tujuan & Alasan (Intent & Why)

**XeonFinancePHP** adalah aplikasi web pencatatan keuangan pribadi multi-pengguna berbasis **PHP (MVC & OOP)**, **JavaScript**, dan **CSS**.

Aplikasi ini dibangun agar setiap individu memiliki ruang keuangan pribadinya sendiri untuk:
1. Menyatukan seluruh rekening bank, e-wallet, uang tunai, dan akun simpanan/investasi secara manual dalam satu tampilan.
2. Mencatat pemasukan, pengeluaran harian, serta transfer antar rekening dengan pembaruan saldo otomatis dan konsisten.
3. Mengelola anggaran bulanan, target tabungan, catatan utang-piutang, serta melihat laporan arus kas dan mengekspornya.
4. Menyajikan fondasi arsitektur PHP MVC + OOP yang bersih, aman, dan mudah dipelihara tanpa ketergantungan framework berat, dipadukan dengan antarmuka responsif bernuansa kuning ala Neobank yang rapi dan bebas dari pola *AI slop*.

---

## 2. Goals, Non-Goals, dan Anti-Goals

### Goals
- **Isolasi Multi-User:** Setiap pengguna mendaftar dan masuk dengan akunnya sendiri; seluruh data rekening, kategori, transaksi, anggaran, target, dan utang-piutang terisolasi ketat berdasarkan `user_id`.
- **Multi-Rekening Manual:** Pengguna dapat menambahkan rekening (nama rekening, jenis: Bank / E-Wallet / Tunai / Investasi, nama institusi opsional, 4 digit terakhir opsional, saldo awal, warna kartu), mengedit metadata, mengarsipkan rekening, dan melakukan penyesuaian saldo tercatat.
- **Transaksi Atomik:** Mencatat pemasukan (`income`), pengeluaran (`expense`), dan transfer antar rekening (`transfer`) yang secara atomik memperbarui saldo rekening terkait di database. Edit dan hapus transaksi otomatis menghitung ulang saldo secara konsisten.
- **Anggaran Bulanan:** Menetapkan batas pengeluaran bulanan per kategori, menghitung realisasi dari transaksi aktual bulan berjalan, dan menampilkan status aman (<80%), mendekati batas (80–100%), serta terlampaui (>100%).
- **Target Tabungan (Savings Goals):** Membuat target nominal tabungan (opsional tenggat waktu), menyetor dana dari rekening tertentu ke target (otomatis memotong saldo rekening sumber dan mencatat riwayat transaksi), serta melacak progresnya.
- **Utang & Piutang:** Mencatat utang (`payable`) dan piutang (`receivable`) beserta nama pihak, nominal, jatuh tempo, dan mencatat pembayaran parsial/penuh yang terhubung ke rekening serta otomatis membentuk transaksi terkait.
- **Dashboard, Laporan & Ekspor:** Menampilkan total kekayaan lintas rekening, ringkasan arus kas bulanan (dengan pembanding periode sebelumnya jika ada data), tren arus kas 6 bulan, komposisi pengeluaran per kategori, ekspor transaksi ke CSV, dan tampilan laporan siap cetak (Print-to-PDF).
- **UI Responsif & Anti-AI-Slop:** Nyaman dipakai di layar ponsel (untuk catat belanja harian) maupun desktop (untuk analisis & laporan), dengan tipografi rapi, angka tabular, kontras WCAG AA, navigasi keyboard penuh, dan state kosong/memuat/error yang jelas.

### Non-Goals
- Integrasi otomatis ke API perbankan / Open Banking / scraping mutasi bank.
- Multi-mata uang dengan konversi kurs real-time (aplikasi berfokus pada Rupiah / IDR).
- Akuntansi bisnis double-entry penuh (neraca perusahaan, faktur, pajak, payroll).
- Aplikasi mobile native (Android/iOS).

### Anti-Goals
- Saldo rekening yang tidak sinkron dengan riwayat transaksi.
- Kebocoran data lintas pengguna (IDOR) pada endpoint mana pun.
- Tampilan *AI slop*: gradien biru-ungu generik, glassmorphism berlebihan, angka statistik fiktif, tombol/tautan mati, teks kuning di atas putih yang gagal kontras, emoji dekoratif di antarmuka, atau karakter em-dash pada teks UI.

---

## 3. Batasan Teknis & Keamanan (Constraints)

- **Runtime:** PHP 8.2.12 + MariaDB 10.4.32 via XAMPP. Tanpa Composer di PATH dan tanpa Node.js build step agar langsung jalan di `http://localhost/XeonFinancePHP/public` (atau via Apache `.htaccess` di root proyek) dan dapat diuji via `php -S`.
- **Zero-Dependency Backend & Offline-Ready Frontend:** Tidak bergantung pada CDN wajib agar aplikasi tetap berfungsi penuh secara offline di lingkungan lokal XAMPP (font Google Fonts boleh dimuat sebagai peningkatan progresif dengan fallback font sistem yang rapi; grafik dirender via SVG murni tanpa library eksternal wajib).
- **Integritas Moneter:** Seluruh nominal Rupiah disimpan sebagai `BIGINT` (bilangan bulat dalam satuan Rupiah) untuk menghindari galat presisi floating-point.
- **Keamanan Aplikasi:**
  - Semua query SQL memakai **PDO Prepared Statements** (`ATTR_EMULATE_PREPARES => false`).
  - Password di-hash dengan `password_hash(..., PASSWORD_DEFAULT)` dan diverifikasi dengan `password_verify`.
  - Session menggunakan cookie `HttpOnly`, `SameSite=Lax`, serta `session_regenerate_id(true)` saat login dan registrasi.
  - Seluruh request mutasi (`POST`) wajib melewati validasi **CSRF token**.
  - Seluruh output dinamis di View wajib di-escape lewat helper `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
  - Setiap operasi baca/ubah/hapus entitas memverifikasi kepemilikan `user_id` di level Repository/Service.

---

## 4. Pendekatan yang Dipertimbangkan (Approaches)

| Pendekatan | Ringkasan | Trade-Off | Keputusan |
|---|---|---|---|
| **A. Native PHP 8.2 MVC + OOP (Zero-Dependency) + Modular CSS/JS** | Front Controller, Router sendiri, autoloader PSR-4, pemisahan Controller -> Service -> Repository/Model -> View PHP, CSS token kustom, Vanilla JS modular. | Router, validator, dan helper ditulis sendiri secara ringkas, tetapi langsung jalan di XAMPP tanpa Composer/Node.js dan arsitektur MVC/OOP sangat transparan. | **Dipilih** |
| **B. PHP JSON API + Vanilla JS SPA** | Backend hanya mengembalikan JSON, seluruh tampilan & routing dirender di browser. | State management 7 modul di Vanilla JS cepat rumit, validasi & routing ganda, dan sisi View PHP MVC tidak terpakai. | Ditolak |
| **C. Framework PHP (Laravel / CI4) via Composer** | Framework penuh dengan ORM & scaffolding bawaan. | Composer tidak terpasang di environment dan menyembunyikan implementasi MVC/OOP murni. | Ditolak |

---

## 5. Arsitektur & Model Data (Keputusan Inti)

### 5.1 Struktur Direktori
```text
XeonFinancePHP/
├── .htaccess                  # Rewrite root ke public/ (opsional agar URL bersih di XAMPP)
├── DESIGN.md                  # Panduan visual & token warna/tipografi (source of truth UI)
├── config/
│   ├── app.php                # Base URL, timezone (Asia/Jakarta), session config
│   └── database.php           # Kredensial koneksi MariaDB (default XAMPP: root / kosong, db xeon_finance)
├── database/
│   ├── schema.sql             # DDL tabel + indeks + foreign keys
│   └── setup.php              # Skrip CLI PHP untuk membuat DB & menjalankan schema.sql
├── public/
│   ├── .htaccess              # Front controller rewrite ke index.php
│   ├── index.php              # Entry point + PSR-4 autoloader + dispatch Router
│   └── assets/
│       ├── css/               # tokens.css, base.css, layout.css, components.css, print.css
│       └── js/                # app.js, currency-input.js, modals.js, charts.js
├── app/
│   ├── Core/                  # App, Router, Request, Response, Database, Session, Csrf, Auth, View, Validator
│   ├── Controllers/           # AuthController, DashboardController, AccountController, TransactionController,
│   │                          # CategoryController, BudgetController, GoalController, DebtController, ReportController, ProfileController
│   ├── Services/              # AuthService, AccountService, TransactionService, BudgetService,
│   │                          # GoalService, DebtService, ReportService, CategoryService
│   ├── Repositories/          # UserRepository, AccountRepository, CategoryRepository, TransactionRepository,
│   │                          # BudgetRepository, GoalRepository, DebtRepository
│   └── Views/
│       ├── layouts/           # app.php (authenticated shell), auth.php (login/register shell)
│       ├── partials/          # sidebar.php, bottom-nav.php, flash.php, pagination.php
│       └── <module>/          # dashboard, accounts, transactions, budgets, goals, debts, reports, profile, auth
└── tests/
    └── run.php                # Suite pengujian PHP CLI (Service & integritas saldo di database test)
```

### 5.2 Skema Database (`xeon_finance`)
1. **`users`**
   - `id` BIGINT UNSIGNED PK AI
   - `name` VARCHAR(100) NOT NULL
   - `email` VARCHAR(150) NOT NULL UNIQUE
   - `password_hash` VARCHAR(255) NOT NULL
   - `created_at`, `updated_at` TIMESTAMP
2. **`accounts`**
   - `id` BIGINT UNSIGNED PK AI
   - `user_id` BIGINT UNSIGNED FK -> `users(id)` ON DELETE CASCADE
   - `name` VARCHAR(80) NOT NULL (misal: "BRI Utama", "GoPay", "Dompet Harian")
   - `type` ENUM('bank','ewallet','cash','investment') NOT NULL
   - `institution` VARCHAR(80) NULL (misal: "Bank BRI", "BCA", "DANA")
   - `account_number_last4` CHAR(4) NULL
   - `initial_balance` BIGINT NOT NULL DEFAULT 0
   - `current_balance` BIGINT NOT NULL DEFAULT 0
   - `accent_color` VARCHAR(20) NOT NULL DEFAULT 'yellow' (pilihan terkurasi: `yellow`, `charcoal`, `emerald`, `cobalt`, `terracotta`)
   - `is_archived` TINYINT(1) NOT NULL DEFAULT 0
   - `created_at`, `updated_at` TIMESTAMP
3. **`categories`**
   - `id` BIGINT UNSIGNED PK AI
   - `user_id` BIGINT UNSIGNED FK -> `users(id)` ON DELETE CASCADE
   - `name` VARCHAR(60) NOT NULL
   - `type` ENUM('income','expense') NOT NULL
   - `is_default` TINYINT(1) NOT NULL DEFAULT 0
   - `created_at` TIMESTAMP
   - UNIQUE `(user_id, name, type)`
4. **`transactions`**
   - `id` BIGINT UNSIGNED PK AI
   - `user_id` BIGINT UNSIGNED FK -> `users(id)` ON DELETE CASCADE
   - `account_id` BIGINT UNSIGNED FK -> `accounts(id)` ON DELETE RESTRICT
   - `target_account_id` BIGINT UNSIGNED NULL FK -> `accounts(id)` ON DELETE RESTRICT (hanya untuk `transfer`)
   - `category_id` BIGINT UNSIGNED NULL FK -> `categories(id)` ON DELETE SET NULL
   - `type` ENUM('income','expense','transfer','adjustment') NOT NULL
   - `amount` BIGINT NOT NULL (positif untuk `income`/`expense`/`transfer`; bisa positif atau negatif untuk `adjustment`)
   - `transaction_date` DATE NOT NULL
   - `note` VARCHAR(255) NULL
   - `reference_type` ENUM('manual','goal','debt') NOT NULL DEFAULT 'manual'
   - `reference_id` BIGINT UNSIGNED NULL
   - `created_at`, `updated_at` TIMESTAMP
   - INDEX `(user_id, transaction_date)`, `(user_id, account_id)`, `(user_id, category_id)`
5. **`budgets`**
   - `id` BIGINT UNSIGNED PK AI
   - `user_id` BIGINT UNSIGNED FK -> `users(id)` ON DELETE CASCADE
   - `category_id` BIGINT UNSIGNED FK -> `categories(id)` ON DELETE CASCADE
   - `month` CHAR(7) NOT NULL (format `YYYY-MM`)
   - `limit_amount` BIGINT UNSIGNED NOT NULL
   - `created_at`, `updated_at` TIMESTAMP
   - UNIQUE `(user_id, category_id, month)`
6. **`savings_goals`**
   - `id` BIGINT UNSIGNED PK AI
   - `user_id` BIGINT UNSIGNED FK -> `users(id)` ON DELETE CASCADE
   - `name` VARCHAR(100) NOT NULL
   - `target_amount` BIGINT UNSIGNED NOT NULL
   - `current_amount` BIGINT UNSIGNED NOT NULL DEFAULT 0
   - `target_date` DATE NULL
   - `status` ENUM('active','completed','paused') NOT NULL DEFAULT 'active'
   - `created_at`, `updated_at` TIMESTAMP
7. **`debts`**
   - `id` BIGINT UNSIGNED PK AI
   - `user_id` BIGINT UNSIGNED FK -> `users(id)` ON DELETE CASCADE
   - `person_name` VARCHAR(100) NOT NULL
   - `type` ENUM('payable','receivable') NOT NULL (`payable` = utang saya, `receivable` = piutang orang ke saya)
   - `principal_amount` BIGINT UNSIGNED NOT NULL
   - `paid_amount` BIGINT UNSIGNED NOT NULL DEFAULT 0
   - `due_date` DATE NULL
   - `note` VARCHAR(255) NULL
   - `status` ENUM('open','partial','settled') NOT NULL DEFAULT 'open'
   - `created_at`, `updated_at` TIMESTAMP

### 5.3 Aturan Bisnis & Integritas Saldo
- **Registrasi User Baru:** Otomatis membuat kategori bawaan dalam satu transaksi DB:
  - *Pemasukan:* Gaji, Bonus, Usaha & Freelance, Investasi, Lainnya.
  - *Pengeluaran:* Makanan & Minuman, Belanja Harian, Transportasi, Tagihan & Utilitas, Kesehatan, Hiburan, Pendidikan, Tabungan, Cicilan & Utang, Lainnya.
- **Pembuatan Rekening:** `current_balance` diinisialisasi sama dengan `initial_balance` (>= 0). Rekening yang sudah memiliki transaksi tidak bisa dihapus permanen (hanya bisa diarsipkan) agar integritas riwayat terjaga.
- **Mutasi Transaksi (Atomic DB Transaction + Row Lock `FOR UPDATE`):**
  - `income`: `account.current_balance += amount` (`amount > 0`).
  - `expense`: validasi `account.current_balance >= amount`, lalu `account.current_balance -= amount` (`amount > 0`).
  - `transfer`: validasi `account_id !== target_account_id`, keduanya milik user & tidak diarsipkan, `source.current_balance >= amount`, lalu `source -= amount` dan `target += amount`.
  - `adjustment`: pengguna memasukkan saldo baru yang diinginkan; sistem menghitung selisih (`delta = new_balance - current_balance`), memperbarui `current_balance`, dan mencatat transaksi `adjustment` dengan catatan alasan.
  - **Edit / Hapus Transaksi:** Hanya transaksi `reference_type = 'manual'` yang boleh diedit/dihapus langsung dari halaman Transaksi (transaksi hasil kontribusi target atau pelunasan utang dikelola dari modulnya agar tidak merusak status target/utang). Saat edit/hapus, sistem membalik efek saldo lama lalu menerapkan efek saldo baru dalam satu transaksi DB, sambil memastikan saldo tidak jatuh di bawah 0.
- **Kontribusi Target Tabungan:** Mengurangi saldo rekening sumber (`current_balance >= amount`), menambah `savings_goals.current_amount`, otomatis mengubah status menjadi `completed` jika `current_amount >= target_amount`, dan mencatat transaksi `expense` dengan `reference_type = 'goal'`, `reference_id = goal.id`.
- **Pembayaran Utang / Penerimaan Piutang:** Validasi `amount > 0` dan `paid_amount + amount <= principal_amount`. Jika `payable` (bayar utang), cek saldo rekening sumber cukup lalu buat transaksi `expense`; jika `receivable` (terima piutang), buat transaksi `income`. Status otomatis diperbarui (`partial` atau `settled`).

### 5.4 Ketentuan Agregasi & Siklus Hidup Modul *(Keputusan Teknis)*
1. **Rumus Total Kekayaan & Aturan Arsip Rekening:**
   - **Total Saldo Rekening Aktif** = `SUM(accounts.current_balance WHERE is_archived = 0)`.
   - **Total Dana Target Tabungan** = `SUM(savings_goals.current_amount)`.
   - **Total Kekayaan di Dashboard** = `Total Saldo Rekening Aktif + Total Dana Target Tabungan`, ditampilkan dengan rincian transparan (saldo rekening vs dana di target) agar menabung tidak membuat total kekayaan terlihat turun. Posisi Utang & Piutang ditampilkan terpisah pada kartu/panelnya sendiri.
   - Rekening hanya boleh diarsipkan jika `current_balance = 0` (jika masih bersaldo, pengguna memindahkannya via Transfer atau melakukan Penyesuaian Saldo terlebih dahulu).
2. **Kaitan Transaksi Otomatis dengan Kategori, Arus Kas, & Anggaran:**
   - Kategori bawaan (`is_default = 1`) tidak dapat dihapus agar referensi sistem selalu aman; pengguna bebas menambah, mengubah, dan menghapus kategori kustom.
   - Setoran Target (`reference_type = 'goal'`, `expense`) otomatis diikat ke kategori bawaan `Tabungan`; pembayaran Utang (`payable`, `expense`) diikat ke `Cicilan & Utang`; penerimaan Piutang (`receivable`, `income`) diikat ke `Lainnya` (pemasukan).
   - **Ringkasan Arus Kas & Grafik 6 Bulan** menghitung seluruh transaksi `income` dan `expense` (mengecualikan `transfer` dan `adjustment` agar pemindahan antar rekening & koreksi saldo tidak mendistorsi arus kas).
   - **Anggaran Bulanan** menghitung total `expense` aktual pada `category_id` dan bulan (`YYYY-MM`) yang bersangkutan.
3. **Penarikan Dana Target & Pembatalan Cicilan Utang/Piutang:**
   - **Target Tabungan:** Mendukung aksi **Setor Dana** (rekening -> target) dan **Tarik / Cairkan Dana** (target -> rekening, mencatat transaksi `income` `reference_type = 'goal'`, dan menurunkan status dari `completed` ke `active` bila saldo target turun di bawah target). Target hanya bisa dihapus jika `current_amount = 0`.
   - **Utang & Piutang:** Mendukung aksi **Catat Pembayaran** serta **Batalkan Pembayaran** pada riwayat cicilan item terkait (secara atomik mengembalikan saldo rekening, menghapus transaksi cicilan, dan memperbarui `paid_amount` serta status `open`/`partial`/`settled`). Item utang/piutang hanya bisa dihapus jika `paid_amount = 0`.

---

## 6. Arah Desain Visual & UX (Neobank-Inspired, Anti-AI-Slop)

Akan dituangkan secara formal ke file `DESIGN.md` pada awal implementasi sebagai acuan tunggal UI.

- **Design Read:** Aplikasi web manajemen keuangan pribadi untuk individu Indonesia, gaya *fintech editorial hangat* terinspirasi Neobank, dial **ENERGY 2 / RHYTHM 2 / MOTION 1**.
- **Alasan Tema Terang (Light-First):** Karakter visual Neobank bertumpu pada kuning hangat yang cerah dan latar bersih seperti buku kas modern untuk keterbacaan angka di berbagai kondisi cahaya saat mencatat belanja harian. Tidak memaksakan dark mode default tanpa alasan merek.
- **Palet Warna (Terkurasi, 2 Warna Inti + 1 Aksen + Semantik Data):**
  - Kanvas & Permukaan: `#FAF9F5` (warm alabaster), `#FFFFFF` (permukaan kartu), `#F3F1E8` (surface sekunder), border `#E6E2D6`.
  - Tinta / Teks: `#141413` (charcoal ink, kontras > 15:1 di atas putih & kuning), `#57534E` (teks sekunder, kontras > 6.5:1 di atas putih).
  - Aksen Merek (Neobank Yellow): `#FFCC00` (hover `#E5B600`, tint lembut `#FEF7CC`). **Aturan kontras keras:** latar kuning selalu memakai teks `#141413`; warna kuning tidak pernah dipakai sebagai warna teks di atas latar putih.
  - Semantik Keuangan (khusus angka & status): Pemasukan `#15803D`, Pengeluaran `#B91C1C`, Transfer `#1D4ED8`, Peringatan Anggaran `#B45309`.
- **Tipografi:**
  - `Plus Jakarta Sans` (dengan fallback `system-ui, -apple-system, 'Segoe UI', sans-serif`) dipilih karena proporsi hurufnya bersih, ramah untuk bahasa Indonesia, dan modern tanpa terlihat seperti font default AI.
  - Semua angka nominal memakai `font-variant-numeric: tabular-nums` agar sejajar vertikal.
  - Tidak ada em-dash (`—`) pada teks UI, tidak ada huruf kapital renggang dekoratif, dan tidak ada emoji di tombol/judul/badge.
- **Hierarki Layar & Responsivitas:**
  - **Desktop (>= 1024px):** Sidebar kiri 240px dengan 6 tujuan navigasi nyata (`Ringkasan`, `Rekening`, `Transaksi`, `Anggaran`, `Target & Utang`, `Laporan`) + tombol utama `Catat Transaksi` + akses Profil & Keluar.
  - **Mobile (< 1024px):** Header ringkas + Bottom Navigation Bar dengan tap target >= 44x44px + tombol aksi cepat `Catat`. Tanpa horizontal overflow.
  - **Dashboard (Bukan 4 Kartu Stat Seragam):**
    1. *Area Fokus Utama:* Kartu Total Kekayaan Bersih (aksen Neobank yellow + charcoal) dengan tombol cepat `Catat Transaksi` dan `Transfer`, berdampingan dengan strip horizontal kartu-kartu rekening aktif pengguna.
    2. *Ringkasan Arus Kas Bulan Ini:* Pemasukan, Pengeluaran, dan Selisih Bersih bulan berjalan beserta perbandingan persentase terhadap bulan lalu (hanya ditampilkan jika bulan lalu memiliki data nyata).
    3. *Area 2-Kolom Asimetris:* Daftar Transaksi Terakhir (kolom lebar) + Ringkasan Anggaran Kritis & Target Aktif (kolom samping).
  - **State Lengkap:** Setiap modul memiliki *Empty state* (menjelaskan penyebab & tombol aksi pertama), *Error/Validation feedback* yang spesifik per field, dan *Filtered empty state* saat pencarian tidak menemukan hasil.
  - **Aksesibilitas:** Fokus keyboard terlihat jelas (`outline` kuning/charcoal), modal dapat ditutup dengan `Escape`, form memiliki `<label>` eksplisit, dan tombol hapus meminta konfirmasi.

---

## 7. Diserahkan ke Implementor (Left to the Builder)

- Detail implementasi internal kelas `Router`, `Validator`, dan `View` helper selama tetap ringan, teruji, dan mematuhi batas MVC + Service + Repository.
- Set ikon SVG inline kustom (stroke 1.75px konsisten, tanpa ketergantungan font ikon eksternal).
- Detail skrip JavaScript untuk pemformatan input angka Rupiah (titik ribuan otomatis saat mengetik, tetap mengirim integer bersih ke server), modal cepat, dan grafik SVG interaktif (bar chart 6 bulan & horizontal bar kategori).
- Detail format cetak (`print.css`) agar hasil Print-to-PDF dari halaman Laporan bersih tanpa sidebar/navigasi.
