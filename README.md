# BeautyLand: Sistem Penjualan Produk Kecantikan

## Deskripsi Aplikasi

**Sistem Penjualan Produk BeautyLand** merupakan aplikasi e-commerce berbasis web yang dibangun menggunakan PHP native dan MySQL/MariaDB untuk membantu proses penjualan produk kecantikan secara lebih terstruktur. Aplikasi ini mendukung manajemen katalog produk, keranjang belanja, perhitungan ongkos kirim otomatis, pembayaran online terintegrasi Midtrans Snap dengan mekanisme reservasi stok, serta pengelolaan pesanan dan laporan penjualan untuk admin.

---

## Fitur Utama

### Pelanggan
- **Registrasi & Autentikasi**: Pendaftaran akun baru (`register.php`), login (`login.php`), dan manajemen profil pelanggan (`pelanggan/profil.php`).
- **Katalog & Keranjang Belanja**: Penjelajahan daftar produk kecantikan (`pelanggan/produk_user.php`) dan pengelolaan keranjang (`pelanggan/keranjang.php`).
- **Checkout & Cek Ongkos Kirim Otomatis**: Pencarian lokasi tujuan dan perhitungan tarif ongkir secara dinamis melalui API RajaOngkir / Komerce (`pelanggan/check_out.php`).
- **Pembayaran Online (Midtrans Snap)**: Pembuatan transaksi dengan *checkout idempotency* dan reservasi stok atomik (`pelanggan/create_snap_token.php`), serta pembaruan status pembayaran otomatis melalui webhook (`midtrans_notification.php`).
- **Riwayat & Status Pesanan**: Pemantauan status pembayaran dan pengiriman pesanan (`pelanggan/pesanan_user.php`).

### Admin
- **Dashboard Admin**: Ringkasan aktivitas penjualan dan statistik produk terlaris (`admin/dashboard_admin.php`).
- **Manajemen Produk**: Tambah, ubah, dan hapus data produk beserta gambar (`admin/produk.php`).
- **Manajemen Pesanan & Pengiriman**: Pemantauan pesanan masuk, status pembayaran, serta pengelolaan status pengiriman dan nomor resi (`admin/pesanan.php`, `admin/pengiriman.php`).
- **Laporan Penjualan**: Rekapitulasi data penjualan (`admin/laporan.php`).

---

## Teknologi yang Digunakan

- **Backend**: PHP `8.1+` (`mysqli`, `ext-curl`, `ext-json`)
- **Database**: MySQL `8.0` / MariaDB (XAMPP / Laragon / LAMP)
- **Dependency Manager**: Composer (`midtrans/midtrans-php` `^2.6`)
- **Payment Gateway**: Midtrans Snap API & Webhook Notification
- **Shipping API**: RajaOngkir / Komerce Shipping Cost API

---

## Struktur Proyek

```text
Beautyland/
├── admin/                  # Halaman panel admin (dashboard, produk, pesanan, pengiriman, laporan)
├── pelanggan/              # Halaman pelanggan (dashboard, katalog, keranjang, checkout, pembayaran, pesanan)
├── includes/               # Konfigurasi .env, koneksi DB, service ongkir, Midtrans, & reservasi stok
├── database/
│   ├── migrations/         # File migrasi SQL berurutan
│   ├── migrate.ps1         # Script migrasi otomatis (Windows PowerShell)
│   └── migrate.sh          # Script migrasi otomatis (Linux / macOS)
├── docs/                   # Dokumentasi instalasi & panduan tunneling webhook Midtrans
├── tests/                  # Skrip pengujian otomatis (unit/mock & simulasi webhook)
├── assets/                 # Aset statis dan gambar produk
├── index.php               # Halaman utama / etalase
├── login.php               # Halaman login
├── register.php            # Halaman registrasi pelanggan
├── logout.php              # Proses logout
├── midtrans_notification.php   # Endpoint webhook notifikasi pembayaran Midtrans
├── cron_expire_reservations.php # Pembersihan reservasi stok yang kedaluwarsa
├── composer.json           # Daftar dependensi PHP
└── .env.example            # Template konfigurasi environment
```

---

## Instalasi & Konfigurasi Cepat

> Untuk panduan langkah demi langkah yang ramah pemula (termasuk pengaturan XAMPP, pembuatan akun Sandbox Midtrans, RajaOngkir, dan Ngrok), silakan baca **[`docs/panduan_instalasi.md`](docs/panduan_instalasi.md)**.

### 1. Prasyarat
- Web server dengan **PHP 8.1+** (ekstensi `mysqli` dan `curl` aktif) serta **MariaDB / MySQL**.
- **Composer** dan **Git**.

### 2. Clone & Pasang Dependensi
```bash
git clone <URL_REPOSITORY_ANDA> Beautyland
cd Beautyland
composer install
```

### 3. Konfigurasi `.env`
Salin `.env.example` menjadi `.env`:
```bash
# Linux / macOS
cp .env.example .env

# Windows PowerShell
Copy-Item .env.example .env
```
Sesuaikan nilai di dalam `.env`, terutama:
- **Aplikasi & Database**: `BASE_URL`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
- **Midtrans**: `MIDTRANS_CLIENT_KEY`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_IS_PRODUCTION`, `MIDTRANS_EXPIRY_DURATION`
- **RajaOngkir / Komerce**: `RAJAONGKIR_SHIPPING_COST_API_KEY`, `RAJAONGKIR_ORIGIN_ID` (`> 0`), `RAJAONGKIR_WEIGHT_GRAM`, `RAJAONGKIR_COURIER`

### 4. Migrasi Database
Pastikan service MySQL/MariaDB sudah berjalan, lalu jalankan script migrasi otomatis:
- **Windows (PowerShell)**:
  ```powershell
  powershell -ExecutionPolicy Bypass -File .\database\migrate.ps1
  ```
- **Linux / macOS**:
  ```bash
  chmod +x database/migrate.sh
  ./database/migrate.sh
  ```
*(Catatan: Migrasi `20261202_update_pengiriman_and_drop_bukti.sql` menggunakan sintaks MariaDB `ADD COLUMN IF NOT EXISTS` / `DROP COLUMN IF EXISTS`. Jika menggunakan MySQL 8.0 dan terjadi error pada file tersebut, jalankan query `ALTER TABLE` di dalamnya secara manual sesuai kolom yang belum ada.)*

### 5. Pengujian Webhook Midtrans di Lokal (Opsional)
Agar server Midtrans Sandbox dapat mengirimkan notifikasi pembayaran ke `http://localhost/Beautyland/midtrans_notification.php`, gunakan *reverse proxy tunnel* seperti **Cloudflare Tunnel (`cloudflared`)** atau **Ngrok**. Panduan lengkap konfigurasi URL webhook dan simulasi pembayaran tersedia di **[`docs/panduan_tunneling_webhook_midtrans.md`](docs/panduan_tunneling_webhook_midtrans.md)**.

---

## Pengujian (Testing)

Jalankan skrip pengujian berikut dari root folder proyek:

- **Tes terisolasi logika reservasi stok** *(tanpa database & jaringan)*:
  ```bash
  php tests/test_midtrans_stock_reservation.php
  ```
- **Tes terisolasi produk terlaris** *(tanpa database & jaringan)*:
  ```bash
  php tests/test_produk_terlaris.php
  ```
- **Tes simulasi webhook Midtrans** *(membutuhkan database `beautyland` yang sudah dimigrasi, `.env` terisi, dan web server aktif di `BASE_URL`)*:
  ```bash
  php tests/test_midtrans_webhook_simulation.php
  ```

---

## Dokumentasi Tambahan

- [Panduan Instalasi Lengkap (Windows & Linux)](docs/panduan_instalasi.md)
- [Panduan Tunneling Webhook Midtrans Sandbox (Cloudflared & Ngrok)](docs/panduan_tunneling_webhook_midtrans.md)

---

## Artefak & Tautan Proyek

| No | Artefak | Keterangan | Tautan |
|---|---|---|---|
| 1 | Repositori kode | GitHub/GitLab berisi README dan riwayat commit/PR | [https://github.com/Nacxht/PPL-E_Kelompok-2_Beautyland](https://github.com/Nacxht/PPL-E_Kelompok-2_Beautyland) |
| 2 | Board Agile | Trello/monday.com/Jira (dosen sebagai member/observer) | [https://github.com/users/Nacxht/projects/5](https://github.com/users/Nacxht/projects/5) |
| 3 | Workspace komunikasi | Slack/Discord/Teams (undangan dosen) | [https://discord.gg/tjpPqJVv2a](https://discord.gg/tjpPqJVv2a) |
| 4 | Catatan sprint | Catatan planning, review, dan retrospektif (Wiki GitHub/Google Drive) | [https://s.id/Ws36a](https://s.id/Ws36a) |
| 5 | Aplikasi | URL aplikasi (jika di-deploy) atau video demo singkat | [https://beautyland.zexn.my.id](https://beautyland.zexn.my.id) |
| 6 | Video iklan/branding | Tautan YouTube (Public/Unlisted) | [https://youtu.be/1uUvP7furcA](https://youtu.be/1uUvP7furcA) |

---

## Daftar Anggota Beserta Perannya

| Peran | Penanggung Jawab | Dibantu Oleh |
|---|---|---|
| Product Owner | Afni | Dhila |
| Scrum Master | Wildan | Ilham |
| UI/UX | Shella | Lathif &  Ma'wa |
| Backend | Ilham | Hisyam & Wildan |
| Frontend | Dhila | Afni |
| QA/Tester | Ma'wa | Hisyam |
| Dokumentasi + Branding | Lathif | Shella |

## Definition of Done (DoD)

Sebuah _User Story_ dinyatakan _Done_ apabila:

1. Semua _Acceptance Criteria_ telah terpenuhi
2. Kode sudah di-_merge_ ke _branch_ main melalui _Pull Request_ dan telah direview minimal 1 anggota
3. Fitur telah diuji olah QA/_Tester_
4. Tidak terdapat error yang mengganggu penggunaan fitur
5. _Card_/_Task_ pada GitHub Projects telah diperbarui menjadi _Done_
