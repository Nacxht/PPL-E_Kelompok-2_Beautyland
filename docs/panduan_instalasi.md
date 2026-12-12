# Panduan Instalasi BeautyLand (Untuk Pemula)

Panduan ini dibuat agar siapa pun bisa memasang dan menjalankan aplikasi **BeautyLand** di laptop/PC masing-masing (baik **Windows** maupun **Linux**) dari nol sampai siap dipakai.

---

## 1. Aplikasi yang Harus Terpasang Dulu

Sebelum mulai, pastikan di komputer Anda sudah ada aplikasi berikut:

1. **XAMPP** atau **Laragon** (untuk menjalankan server web Apache, PHP `8.1+`, dan database MariaDB/MySQL).
   - *Pengguna Windows disarankan memakai XAMPP atau Laragon karena paling praktis.*
   - *Pengguna Linux bisa memakai Apache/Nginx + PHP `8.1+` + MariaDB/MySQL.*
2. **Composer** — alat untuk mengunduh library tambahan PHP (seperti library pembayaran Midtrans).
3. **Git** — alat untuk mengunduh (*clone*) kode proyek dari GitHub.
4. **Ngrok** *(opsional)* — hanya dibutuhkan jika Anda ingin mengetes pembayaran otomatis Midtrans di laptop lokal.

### Cek Pengaturan PHP (Khusus Pengguna XAMPP Windows)
Agar aplikasi tidak error saat terhubung ke database dan internet, pastikan fitur `mysqli` dan `curl` di PHP sudah aktif:
1. Buka aplikasi **XAMPP Control Panel**.
2. Di baris **Apache**, klik tombol **Config** > pilih **PHP (php.ini)**.
3. Cari tulisan `;extension=mysqli` dan `;extension=curl`.
4. Jika masih ada tanda titik koma (`;`) di depannya, **hapus tanda `;` tersebut** sehingga menjadi `extension=mysqli` dan `extension=curl`.
5. Simpan file (`Ctrl + S`), lalu **Stop** dan **Start** ulang Apache di XAMPP.

---

## 2. Unduh Kode Proyek & Pasang Library PHP

1. Buka terminal:
   - **Windows**: Bisa pakai **PowerShell**, **CMD**, atau **Git Bash**.
   - **Linux**: Buka **Terminal**.
2. Pindah ke folder tempat menyimpan proyek web:
   - **XAMPP Windows**: `cd C:\xampp\htdocs`
   - **Laragon Windows**: `cd C:\laragon\www`
   - **Linux**: `cd /var/www/html`
3. Unduh (*clone*) proyek ini lalu masuk ke foldernya:
   ```bash
   git clone <URL_REPOSITORY_ANDA> Beautyland
   cd Beautyland
   ```
4. Pasang library PHP yang dibutuhkan dengan perintah:
   ```bash
   composer install
   ```
   > **Kenapa ini wajib?** Folder `vendor` (tempat library Midtrans disimpan) tidak ikut di-upload ke GitHub. Kalau langkah ini dilewati, halaman pembayaran akan error bertuliskan `Composer autoload tidak ditemukan`.

---

## 3. Membuat dan Mengisi File `.env`

File `.env` berisi "pengaturan rahasia" aplikasi, seperti alamat database dan kunci API pembayaran. File ini tidak ikut di-upload ke GitHub demi keamanan, jadi kita harus membuatnya sendiri dari contoh yang sudah ada (`.env.example`).

### Langkah 1: Salin `.env.example` menjadi `.env`
Jalankan salah satu perintah berikut di dalam folder `Beautyland`:
- **Windows (PowerShell)**:
  ```powershell
  Copy-Item .env.example .env
  ```
- **Windows (CMD)**:
  ```cmd
  copy .env.example .env
  ```
- **Linux**:
  ```bash
  cp .env.example .env
  ```

### Langkah 2: Buka dan Isi File `.env`
Buka file `.env` menggunakan VS Code atau Notepad, lalu isi setiap bagian di bawah ini:

#### A. Pengaturan Aplikasi & Database

```env
# Aplikasi
BASE_URL=http://localhost/Beautyland

# Database
DB_HOST=localhost
DB_NAME=beautyland
DB_USER=root
DB_PASS=
```

Cara mengisinya:
- **`BASE_URL`**: Alamat untuk membuka website di browser.
  - Jika folder proyek Anda bernama `Beautyland` di dalam `htdocs`, biarkan `http://localhost/Beautyland`.
  - Pastikan **tidak ada garis miring (`/`) di paling belakang**.
- **`DB_HOST`**: Alamat server database. Untuk laptop lokal, biarkan `localhost`.
- **`DB_NAME`**: Nama database yang akan dipakai. Biarkan `beautyland`.
- **`DB_USER`**: Username database. Jika pakai XAMPP/Laragon bawaan, biarkan `root`.
- **`DB_PASS`**: Password database. Jika pakai XAMPP/Laragon bawaan, **kosongkan saja** (biarkan tanpa isi setelah tanda `=`).

#### B. Pengaturan Midtrans (Pembayaran Online)

```env
# Kredensial Midtrans
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxxxx
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxx
MIDTRANS_SIGNATURE_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_EXPIRY_DURATION=86400
```

Cara mendapatkan key Midtrans (gratis untuk testing/Sandbox):
1. Buka [Dashboard Midtrans Sandbox](https://dashboard.sandbox.midtrans.com), lalu daftar atau login.
2. Pastikan di pojok kiri atas tertulis **Sandbox** (mode uji coba, bukan uang asli).
3. Klik menu **Settings** > **Access Keys**.
4. Salin **Client Key** dan tempel ke `MIDTRANS_CLIENT_KEY`.
5. Salin **Server Key** dan tempel ke `MIDTRANS_SERVER_KEY`.
6. **`MIDTRANS_SIGNATURE_KEY`**: Boleh dikosongkan. Sistem akan otomatis memakai `MIDTRANS_SERVER_KEY`.
7. **`MIDTRANS_IS_PRODUCTION`**: Isi `false` selama masih tahap belajar/pengujian.
8. **`MIDTRANS_EXPIRY_DURATION`**: Batas waktu pembayaran dalam detik. `86400` artinya 24 jam.

#### C. Pengaturan RajaOngkir / Komerce (Cek Ongkos Kirim)

```env
RAJAONGKIR_SHIPPING_COST_API_KEY=isi_api_key_shipping_cost_anda
RAJAONGKIR_PAYMENT_API_KEY=
RAJAONGKIR_QRISLY_API_KEY=
RAJAONGKIR_ORIGIN_ID=152
RAJAONGKIR_WEIGHT_GRAM=1000
RAJAONGKIR_COURIER=jne
```

Cara mengisinya:
1. Login ke dashboard RajaOngkir / Komerce.
2. Di halaman **API Keys**, Anda akan melihat 3 jenis key. Ambil key yang bernama **Shipping Cost** dan masukkan ke `RAJAONGKIR_SHIPPING_COST_API_KEY`.
3. `RAJAONGKIR_PAYMENT_API_KEY` dan `RAJAONGKIR_QRISLY_API_KEY` **kosongkan saja** karena pembayaran kita sudah memakai Midtrans.
4. **`RAJAONGKIR_ORIGIN_ID`**: Wajib diisi **angka lebih dari 0** (ini adalah kode kota asal pengiriman toko).
   - *Bingung cari angkanya?* Setelah aplikasi jalan nanti, Anda bisa buka `http://localhost/Beautyland/pelanggan/cari_lokasi.php?keyword=jakarta` di browser, lalu lihat angka `id` kota yang muncul.
5. **`RAJAONGKIR_WEIGHT_GRAM`**: Berat default barang dalam gram (`1000` = 1 kg).
6. **`RAJAONGKIR_COURIER`**: Nama kurir yang dipakai, misalnya `jne` (bisa juga lebih dari satu dipisah titik dua, contoh `jne:sicepat:jnt`).

---

## 4. Membuat Database & Tabel Otomatis (Migrasi)

Pastikan **MySQL / MariaDB** di XAMPP/Laragon sudah dalam keadaan **Start (hijau)** sebelum menjalankan langkah ini.

Anda tidak perlu meng-import file `.sql` satu per satu lewat phpMyAdmin. Kami sudah menyediakan script otomatis yang membaca pengaturan dari `.env`, membuat database `beautyland` jika belum ada, dan memasukkan semua tabel secara berurutan.

### Untuk Pengguna Windows (PowerShell)
Buka PowerShell di dalam folder `Beautyland`, lalu jalankan:

```powershell
powershell -ExecutionPolicy Bypass -File .\database\migrate.ps1
```

> Script ini pintar: meskipun perintah `mysql` belum terdaftar di sistem Windows Anda, script akan otomatis mencarinya di folder default XAMPP (`C:\xampp\mysql\bin`), Laragon, atau MySQL.

### Untuk Pengguna Linux / macOS
Buka Terminal di dalam folder `Beautyland`, lalu jalankan:

```bash
chmod +x database/migrate.sh
./database/migrate.sh
```

### Catatan Khusus Jika Pakai MySQL 8.0
- Salah satu file migrasi (`20261202_update_pengiriman_and_drop_bukti.sql`) memakai perintah khusus **MariaDB** (`ADD COLUMN IF NOT EXISTS` / `DROP COLUMN IF EXISTS`).
- Jika Anda memakai **XAMPP/Laragon** (yang isinya MariaDB), script akan berjalan lancar.
- Namun jika Anda memakai **MySQL 8.0** dan muncul error pada file tersebut, jalankan isi query `ALTER TABLE` di file itu secara manual sesuai kolom yang belum ada di database Anda.

---

## 5. Menghubungkan Laptop ke Internet Pakai Ngrok (Untuk Tes Pembayaran Midtrans)

Saat Anda mencoba bayar di Midtrans Sandbox, server Midtrans perlu mengirim kabar balik ke aplikasi BeautyLand bahwa pembayaran sudah "Lunas". Masalahnya, server Midtrans tidak bisa memanggil alamat `localhost` di laptop Anda.

Solusinya, kita pakai **Ngrok** untuk membuat alamat internet sementara (`https://...`) yang langsung tersambung ke laptop Anda.

### Langkah 1: Pasang dan Hubungkan Akun Ngrok
1. Buat akun gratis di [ngrok.com](https://ngrok.com) dan login.
2. Unduh Ngrok:
   - **Windows**: Download file `.zip` dari dashboard Ngrok, ekstrak `ngrok.exe` (misalnya ke `C:\ngrok\ngrok.exe`). Atau lewat PowerShell dengan perintah:
     ```powershell
     winget install Ngrok.Ngrok
     ```
   - **Linux**: Ikuti cara install yang tertera di dashboard Ngrok.
3. Di dashboard Ngrok, buka menu **Your Authtoken**, salin perintahnya, lalu jalankan sekali di terminal:
   ```bash
   ngrok config add-authtoken <TOKEN_NGROK_ANDA>
   ```

### Langkah 2: Nyalakan Ngrok
Pastikan **Apache** di XAMPP/Laragon sudah menyala di port `80`, lalu jalankan di terminal:

```bash
ngrok http 80
```
*(Jika web server Anda berjalan di port lain, misalnya `8080`, ganti `80` menjadi `8080`.)*

Setelah jalan, cari baris **Forwarding** yang memiliki alamat `https://...`, contohnya:
```text
Forwarding   https://a1b2-123-45-67-89.ngrok-free.app -> http://localhost:80
```
Gabungkan alamat tersebut dengan `/Beautyland/midtrans_notification.php`, sehingga menjadi:
```text
https://a1b2-123-45-67-89.ngrok-free.app/Beautyland/midtrans_notification.php
```
*(Biarkan terminal Ngrok tetap terbuka selama Anda mengetes pembayaran.)*

> **Tips:** Anda bisa membuka `http://127.0.0.1:4040` di browser untuk mengintip apakah Midtrans sudah mengirim data ke laptop Anda.

### Langkah 3: Masukkan Alamat Ngrok ke Dashboard Midtrans
1. Buka [Dashboard Midtrans Sandbox](https://dashboard.sandbox.midtrans.com) (pastikan mode **Sandbox**).
2. Buka menu **Settings** > **Configuration**.
3. Di kolom **Payment Notification URL**, tempel alamat Ngrok tadi:
   ```text
   https://<subdomain-ngrok-anda>.ngrok-free.app/Beautyland/midtrans_notification.php
   ```
4. Pastikan **Notification Version** tertulis `v2`, lalu klik **Save Changes** / **Update**.

> **Penting:** Pada Ngrok versi gratis, alamat `https://...` akan **selalu berubah** setiap kali Anda mematikan dan menyalakan ulang Ngrok. Jadi kalau Ngrok di-restart, jangan lupa update lagi alamatnya di Dashboard Midtrans.
>
> Untuk panduan lengkap cara simulasi bayar Midtrans (dan opsi alternatif memakai Cloudflare Tunnel), baca [`docs/panduan_tunneling_webhook_midtrans.md`](panduan_tunneling_webhook_midtrans.md).

---

## 6. Menjalankan Aplikasi & Cek Hasilnya

1. Pastikan **Apache** dan **MySQL/MariaDB** sudah menyala.
2. Buka browser dan kunjungi:
   ```text
   http://localhost/Beautyland
   ```
3. **Cara Login**:
   - **Sebagai Pelanggan**: Bisa langsung daftar akun baru lewat menu **Register** (`register.php`).
   - **Sebagai Admin**: Gunakan akun admin bawaan dari database awal (`admin@gmail.com`).
4. **Menjalankan Test Otomatis (Opsional)**:
   - Tes logika stok (bisa jalan tanpa database dan tanpa internet):
     ```bash
     php tests/test_midtrans_stock_reservation.php
     ```
   - Tes simulasi notifikasi Midtrans (butuh database sudah dimigrasi, `.env` terisi, dan Apache menyala):
     ```bash
     php tests/test_midtrans_webhook_simulation.php
     ```

---

## 7. Masalah yang Sering Terjadi & Solusinya

| Pesan / Masalah | Penyebab | Cara Mengatasi |
|---|---|---|
| `File .env tidak ditemukan` | Belum membuat file `.env` | Salin file `.env.example` dan ubah namanya menjadi `.env`. |
| `Composer autoload tidak ditemukan` | Lupa install library PHP | Jalankan `composer install` di dalam folder proyek. |
| `mysql.exe tidak ditemukan` saat migrasi | Lokasi MySQL belum dikenali Windows | Jalankan pakai `.\database\migrate.ps1` (otomatis mencari di folder XAMPP/Laragon). |
| Error `RAJAONGKIR_ORIGIN_ID` saat checkout | Kode kota asal masih `0` atau API key salah | Isi `RAJAONGKIR_SHIPPING_COST_API_KEY` dengan key *Shipping Cost*, dan isi `RAJAONGKIR_ORIGIN_ID` dengan angka `> 0`. |
| Sudah bayar di simulator, tapi status pesanan belum "Lunas" | Ngrok mati atau link di Midtrans belum di-update | Pastikan `ngrok http 80` masih jalan dan **Payment Notification URL** di Midtrans sudah sesuai link Ngrok terbaru. |
