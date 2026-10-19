# PUSATKOS — Platform Marketplace & Manajemen Kos Terintegrasi

PUSATKOS adalah aplikasi web marketplace dan manajemen kos berbasis **Laravel 12**. Platform ini menghubungkan pencari kos (calon penyewa/penghuni) dengan pemilik properti kos (owner), serta dilengkapi konsol moderasi untuk administrator (superadmin).

---

## 🚀 Fitur Utama Berdasarkan Peran

### 1. Pengunjung Publik (Guest)
- **Eksplorasi Kos**: Pencarian kos berdasarkan lokasi, tipe (Putra, Putri, Campur), dan rentang harga.
- **Detail Properti**: Galeri foto, daftar fasilitas, ketersediaan kamar individu, ulasan & rating penghuni nyata.
- **Aksi Cepat**: Tombol cetak brosur ramah print (`window.print()`), bagikan tautan via Web Share API & clipboard fallback, toggle simpan favorit, dan navigasi pembanding kos.
- **Autentikasi Multi-Peran**: Registrasi dan login terpisah untuk Member (Penyewa) dan Owner Kos, serta opsi login via Google OAuth 2.0.
- **Lupa Password**: Alur reset password terstandarisasi Laravel dengan token kedaluwarsa 60 menit dan perlindungan enumerasi akun.

### 2. Penghuni / Member (Customer)
- **Booking Kamar**: Pemesanan kamar kos spesifik dengan pemilihan durasi sewa, tanggal mulai, dan pencegahan double-booking.
- **Pembayaran Fleksibel**:
  - Konfirmasi transfer manual dengan upload bukti transfer yang **disimpan secara aman di private disk** (terlindungi dari akses publik langsung).
  - Integrasi Midtrans Payment Gateway (driver didukung via konfigurasi).
- **Layanan Penghuni Aktif**:
  - **Ulasan & Rating**: Pemberian rating (1–5) dan ulasan yang diverifikasi (hanya dapat diberikan oleh penyewa yang memiliki riwayat booking di kos tersebut).
  - **Laporan Komplain Fasilitas**: Pengajuan komplain kerusakan kamar/fasilitas dengan validasi booking aktif di sisi server.
  - **Perpanjangan Sewa**: Pengajuan perpanjangan masa sewa dengan pencegahan pengajuan ganda (*pending request debounce*).
  - **Pengajuan Survei**: Jadwal survei fisik atau virtual tour langsung ke pemilik kos.
- **Kos Favorit Saya**: Penyimpanan daftar kos impian secara persisten di database, dapat dikelola dari dropdown profil dan tombol hati interaktif pada halaman detail kos.
- **Pusat Notifikasi**: Badge notifikasi real-time dari database, daftar notifikasi, serta fitur tandai sudah dibaca per-item maupun tandai semua dibaca.
- **Riwayat Invoice & Chat**: Manajemen transaksi, detail invoice, dan perpesanan interaktif dengan pemilik kos.

### 3. Pemilik Kos (Owner Console)
- **Dashboard & Analitik**: Ringkasan pendapatan, okupansi kamar, dan total booking aktif.
- **Manajemen Properti**: Tambah, edit, dan kelola listing kos serta inventaris kamar individual (nomor kamar, lantai, tipe, harga khusus).
- **Kelola Booking & Pembayaran Manual**:
  - Tinjau bukti transfer manual secara aman melalui route terproteksi.
  - Konfirmasi pelunasan manual (mengaktifkan status booking, kamar menjadi terisi/occupied, dan invoice lunas) atau tolak bukti transfer.
- **Kelola Survei**: Konfirmasi atau tolak permohonan kunjungan survei dari calon penyewa beserta alasan penolakan.
- **Penanganan Komplain**: Pantau status kendala teknis (menunggu respon, sedang diproses, selesai, ditutup) dan kirim catatan tindak lanjut kepada penghuni.
- **Persetujuan Perpanjangan Sewa**: Setujui perpanjangan sewa (memperbarui durasi, tanggal akhir sewa, dan subtotal booking secara otomatis) atau tolak pengajuan.
- **Penilaian & Ulasan**: Monitoring skor rating dan feedback penghuni nyata.
- **Pusat Notifikasi Owner**: Notifikasi langsung ketika ada pesanan baru, bukti pembayaran masuk, komplain, atau survei baru.

### 4. Administrator (Superadmin)
- **Konsol Moderasi Properti**: Verifikasi dan persetujuan listing kos baru sebelum tayang ke publik untuk mencegah penipuan.
- **Preview Moderasi**: Tinjau detail lengkap calon kos, kamar, fasilitas, ulasan, dan identitas pemilik kos.

---

## 🛠️ Tech Stack & Prasyarat

- **Framework**: Laravel 12.x
- **Bahasa**: PHP ^8.2 (Direkomendasikan PHP 8.2 atau 8.3+)
- **Database**: MySQL 8.0+ / MariaDB / PostgreSQL / SQLite
- **Frontend**: Blade Templating, Bootstrap 4, FontAwesome, JavaScript modern (ES6+)
- **Dependency Manager**: Composer 2.x

---

## 📦 Panduan Instalasi Lokal

### 1. Clone Repository
```bash
git clone https://github.com/briandicky09/PUSATKOS.git
cd PUSATKOS
```

### 2. Install Dependensi PHP
```bash
composer install
```

### 3. Siapkan File Konfigurasi Environment
```bash
cp .env.example .env
```

### 4. Generate Application Encryption Key
```bash
php artisan key:generate
```

### 5. Konfigurasi Database
Buka file `.env` dan sesuaikan koneksi database Anda:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pusatkos
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Jalankan Migrasi Database
```bash
php artisan migrate
```

### 7. Jalankan Seeder Pengembangan
Seeder PUSATKOS bersifat **idempoten** (`firstOrCreate`) sehingga aman dijalankan tanpa menghapus atau menduplikasi data yang sudah ada:
```bash
php artisan db:seed
```

> **Akun Bawaan Seeder untuk Pengembangan Lokal:**
> - **Superadmin**: `admin@pusatkos.id` | Password: `password123`
> - **Owner Kos**: `owner@pusatkos.id` | Password: `password123`
> - **Customer / Penyewa**: `dewi@email.com` | Password: `password123`
> *(Catatan: Kredensial di atas khusus digunakan untuk lingkungan development/pengujian lokal. Ganti password sebelum digunakan pada lingkungan produksi).*

### 8. Jalankan Development Server
```bash
php artisan serve
```
Buka browser dan akses aplikasi di: `http://localhost:8000`

---

## 🧪 Pengujian Otomatis (Testing)

Proyek ini dilengkapi dengan suite pengujian otomatis komprehensif menggunakan PHPUnit / Pest:

```bash
# Menjalankan seluruh test suite
php artisan test

# Atau menggunakan binary PHPUnit langsung
vendor/bin/phpunit
```

Pengujian mencakup:
- Autentikasi, registrasi, role middleware, dan Google OAuth.
- Proteksi signature dan idempotensi webhook Midtrans.
- Keamanan token lupa password dan penanganan throttling.
- Alur booking, validasi kamar, dan pencegahan double-booking.
- Akses dan otorisasi review & rating (mencegah ulasan tanpa riwayat booking).
- Validasi booking aktif pada laporan komplain penghuni.
- Pencegahan pengajuan perpanjangan sewa ganda (pending duplicate debounce).
- Keamanan penyimpanan bukti pembayaran manual (private disk stream) dan verifikasi oleh owner.
- Otorisasi persetujuan survei kos oleh pemilik.
- Penghitung notifikasi dinamis dan fungsi tandai telah dibaca.

---

## ⚙️ Panduan Konfigurasi Integrasi Eksternal

### A. Midtrans Payment Gateway
Aplikasi mendukung Midtrans Snap dan webhook callback.
Konfigurasi pada `.env`:
```env
PAYMENT_GATEWAY=midtrans
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxxxx
MIDTRANS_IS_PRODUCTION=false
```
> **Status:** `NOT VERIFIED — audit dan pengujian integrasi eksternal Midtrans ditunda karena kredensial belum tersedia.`
> *(Logika internal verifikasi signature, nominal tagihan, dan idempotensi database telah diverifikasi dan dilindungi secara lokal).*

### B. Layanan Email / SMTP (Reset Password)
Untuk mengaktifkan pengiriman email sungguhan saat pengguna meminta reset password, atur kredensial SMTP pada `.env`:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="no-reply@pusatkos.id"
MAIL_FROM_NAME="${APP_NAME}"
```
Untuk pengujian lokal tanpa pengiriman email nyata, gunakan `MAIL_MAILER=log`.
> **Status:** `NOT VERIFIED — pengujian pengiriman email eksternal untuk lupa password ditunda karena kredensial email belum tersedia.`
> *(Logika internal form, broker token Laravel, enkripsi token, pembatasan rate limit, dan invalidasi setelah dipakai telah diverifikasi secara lokal).*

### C. Google OAuth 2.0
Dapatkan kredensial melalui [Google Cloud Console](https://console.cloud.google.com/) (APIs & Services > Credentials):
```env
GOOGLE_CLIENT_ID=xxxxxxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxxxxxx
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

---

## 🔒 Catatan Keamanan

1. **Penyimpanan Bukti Transfer Manual**: Bukti transfer tidak disimpan pada folder publik web (`public/storage` / `public_html`), melainkan pada disk lokal privat (`storage/app/payments`). Akses ke berkas dikontrol secara ketat melalui controller yang memvalidasi bahwa hanya penyewa bersangkutan atau pemilik kos tujuan yang dapat melihat berkas.
2. **Otorisasi Server-Side**: Seluruh aksi sensitif (konfirmasi pembayaran, persetujuan perpanjangan sewa, penanganan komplain, verifikasi survei) dilindungi oleh role middleware dan verifikasi kepemilikan relasi database.
3. **Pencegahan Race Condition**: Transisi status pembayaran manual dan perpanjangan sewa dibungkus dalam `DB::transaction` untuk menjamin konsistensi data.

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah lisensi **MIT**.
