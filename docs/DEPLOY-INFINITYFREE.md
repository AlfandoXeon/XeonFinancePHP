# Panduan Deploy XeonFinancePHP ke InfinityFree

Panduan ini menyiapkan **XeonFinancePHP** agar berjalan aman, bebas kendala CORS/aset, dan database MySQL/MariaDB berjalan mulus di **InfinityFree**.

---

## 1. Buat Database & Impor Skema di VistaPanel

1. Masuk ke **InfinityFree Client Area -> Control Panel (VistaPanel)**.
2. Buka menu **MySQL Databases**, lalu buat database baru (contoh hasil: `if0_12345678_xeonfinance`).
3. Catat 4 informasi dari halaman **MySQL Databases**:
   - **MySQL Host Name** (contoh: `sql213.infinityfree.com`)
   - **MySQL User Name** (contoh: `if0_12345678`)
   - **MySQL Password** (password akun hosting di Client Area)
   - **MySQL DB Name** (contoh: `if0_12345678_xeonfinance`)
4. Klik **phpMyAdmin** pada database tersebut -> tab **Import** -> pilih file lokal `database/schema.sql` -> klik **Go**.
   - `schema.sql` sudah bebas dari perintah `CREATE DATABASE` / `USE`, menggunakan `InnoDB` & `utf8mb4_unicode_ci`, dan mencakup tabel `login_attempts` untuk proteksi brute-force.

---

## 2. Upload File ke Folder `htdocs/`

Upload seluruh folder proyek ke dalam direktori `htdocs/` di InfinityFree (via FileZilla/FTP atau File Manager), **kecuali** folder/file yang tidak diperlukan di server produksi:
- **Wajib di-upload:**
  - `.htaccess` (root)
  - `.env` (diedit sesuai kredensial produksi di Langkah 3)
  - `app/`
  - `config/`
  - `public/` (termasuk `public/.htaccess`, `public/index.php`, `public/assets/`)
- **Tidak perlu di-upload ke produksi:**
  - `tests/`, `docs/`, `PlanKasar.txt`, `DESIGN.md`, `database/setup.php`
  - *(Meskipun tidak sengaja ter-upload, `.htaccess` root sudah memblokir akses web ke `app/`, `config/`, `database/`, `docs/`, `tests/`, `.env`, dan file `.sql`/`.md`/`.txt`, serta `setup.php` dan `tests/run.php` menolak akses non-CLI).*

---

## 3. Konfigurasi `.env` Produksi di InfinityFree

Ubah isi file `.env` di `htdocs/.env` menjadi seperti berikut (sesuaikan dengan data MySQL Anda):

```env
APP_NAME="XeonFinancePHP"
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Asia/Jakarta
APP_SESSION_NAME=xeon_finance_sid

DB_HOST=sqlXXX.infinityfree.com
DB_PORT=3306
DB_NAME=if0_12345678_xeonfinance
DB_TEST_NAME=if0_12345678_xeonfinance
DB_USER=if0_12345678
DB_PASS=MASUKKAN_PASSWORD_MYSQL_ANDA
DB_CHARSET=utf8mb4
```

> **Penting:** Pastikan `APP_DEBUG=false` agar pesan error/stack trace tidak pernah bocor ke browser pengunjung.

---

## 4. Aktifkan Free SSL (HTTPS)

1. Di InfinityFree Client Area, buka menu **Free SSL Certificates** dan aktifkan SSL untuk domain Anda.
2. Setelah sertifikat aktif, aplikasi otomatis mendeteksi HTTPS (termasuk di balik proxy `X-Forwarded-Proto: https`) dan mengaktifkan flag cookie `Secure` serta header `Strict-Transport-Security`.

---

## 5. Checklist Verifikasi Setelah Online

1. Buka `https://domain-anda.rf.gd/.env` dan `https://domain-anda.rf.gd/config/database.php` -> harus menghasilkan **403 Forbidden**.
2. Buka `https://domain-anda.rf.gd/login` -> pastikan `logo-xeon.png`, `auth-visual.png`, animasi Three.js, dan GSAP termuat tanpa error di Console browser (tidak ada blokir CSP/CORS).
3. Daftar akun baru -> tambah rekening -> catat pemasukan & pengeluaran -> buka **Laporan & Grafik** -> pastikan Chart.js dan tombol **Unduh CSV** bekerja normal.
