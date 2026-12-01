<div align="center">

<img src="public/assets/svg/pencari-kos.svg" alt="PUSATKOS Illustration" width="96" />

<h3>PUSATKOS — Platform Marketplace &amp; Manajemen Kos Terintegrasi</h3>

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-4-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![MySQL](https://img.shields.io/badge/MySQL-SQLite-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![PHPUnit](https://img.shields.io/badge/PHPUnit-11-366488?style=for-the-badge)](https://phpunit.de)

<p>
  <a href="#fitur-utama">Fitur Utama</a> •
  <a href="#alur-pengguna">Alur Pengguna</a> •
  <a href="#tech-stack--arsitektur">Tech Stack</a> •
  <a href="#cara-menjalankan">Cara Menjalankan</a> •
  <a href="#pengujian-otomatis">Pengujian</a> •
  <a href="#dokumentasi--keamanan">Keamanan &amp; Dokumentasi</a>
</p>

</div>

---

## Tentang PUSATKOS

**PUSATKOS** adalah aplikasi web marketplace dan manajemen kos berbasis **Laravel 12** yang menghubungkan **pencari kos (Member)**, **pemilik properti (Owner)**, dan **administrator moderasi (Superadmin)**.  
Aplikasi ini mencakup eksplorasi listing dengan filter lengkap, booking kamar individual anti double-booking, pembayaran manual di private disk &amp; integrasi Midtrans, survei lokasi, laporan komplain fasilitas, perpanjangan sewa, Google OAuth 2.0, hingga konsol moderasi properti.

---

## Fitur Utama

<table>
  <tr>
    <td width="50%" valign="top">
      <h3>Publik &amp; Penghuni Kos (Member)</h3>
      <ul>
        <li><b>Eksplorasi &amp; Detail Properti</b>: Pencarian kos (lokasi, tipe Putra/Putri/Campur, harga), galeri foto, ketersediaan kamar individual, cetak brosur ramah print, bagikan tautan, dan simpan favorit persisten.</li>
        <li><b>Autentikasi &amp; OAuth</b>: Registrasi/login terpisah Member &amp; Owner, login Google OAuth 2.0, serta reset password token 60 menit dengan proteksi enumerasi.</li>
        <li><b>Booking &amp; Pembayaran Aman</b>: Booking kamar spesifik bebas bentrok jadwal, upload bukti transfer manual ke private disk (<code>storage/app/payments</code>), atau integrasi Midtrans Snap.</li>
        <li><b>Layanan Penghuni</b>: Ulasan/rating terverifikasi riwayat booking, laporan komplain fasilitas, ajukan survei fisik/virtual, perpanjangan sewa anti-duplikat, invoice, chat &amp; notifikasi.</li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <h3>Pemilik Kos (Owner) &amp; Superadmin</h3>
      <ul>
        <li><b>Dashboard &amp; Manajemen Properti</b>: Ringkasan pendapatan, okupansi kamar, total booking aktif, serta CRUD listing kos &amp; inventaris kamar individual.</li>
        <li><b>Verifikasi Pembayaran Manual</b>: Tinjau bukti transfer melalui route terotorisasi lalu setujui (mengaktifkan sewa, status kamar &amp; lunas invoice) atau tolak dengan aman dalam <code>DB::transaction</code>.</li>
        <li><b>Operasional Penghuni</b>: Setujui/tolak jadwal survei, tindak lanjuti komplain fasilitas, setujui perpanjangan sewa (auto-update tanggal &amp; subtotal), dan pantau ulasan/notifikasi.</li>
        <li><b>Konsol Moderasi Superadmin</b>: Pratinjau dan verifikasi listing kos baru sebelum tayang ke publik.</li>
      </ul>
    </td>
  </tr>
</table>

---

## Alur Pengguna

```mermaid
flowchart LR
    A["Pengunjung Publik\nCari Kos & Detail Kamar"] --> B["Auth Member / Owner\nEmail atau Google OAuth"]
    B --> C["Member Booking Kamar\nTransfer Privat atau Midtrans"]
    C --> D["Owner Verifikasi\nAktifkan Sewa & Kelola Survei"]
    D --> E["Penghuni Aktif\nKomplain · Perpanjangan · Ulasan"]
    B --> F["Superadmin Moderasi\nVerifikasi Listing Baru"]
```

---

## Tech Stack &amp; Arsitektur

| Lapisan | Teknologi |
| :--- | :--- |
| **Framework &amp; Bahasa** | Laravel `12.x` • PHP `^8.2` (direkomendasikan `8.2` / `8.3+`) |
| **Frontend &amp; Templating** | Blade Templating • Bootstrap 4 • FontAwesome • JavaScript (ES6+) |
| **Database** | MySQL `8.0+` / MariaDB / PostgreSQL / SQLite |
| **Integrasi Opsional** | Midtrans Payment Gateway • Google OAuth 2.0 • SMTP Mail |
| **Testing &amp; Tooling** | PHPUnit `^11.0` (`php artisan test`) • Laravel Pint • Composer `2.x` |

<details>
<summary><b>Struktur Direktori Project &amp; Route Utama</b></summary>

```text
PUSATKOS/
├── app/Http/Controllers/        # Auth, Admin, Favorite, Kos, Member, OwnerKos Controllers
├── app/Http/Middleware/         # Role middleware & EnsureMemberPrefix
├── app/Models/ & Policies/      # Kos, Kamar, Booking, Invoice, Favorite, Survey, Complaint
├── app/Services/                # PaymentGatewayService
├── database/                    # Migrations (OAuth, reset tokens, favorites) & Idempotent Seeder
├── public/assets/               # CSS, Bootstrap, FontAwesome, SVG & gambar properti
├── resources/views/             # admin/, artikel/, auth/, chat/, home/, kos/, member/, owner/
├── routes/web.php               # Routing publik, /member/*, /owner/* & /admin/*
├── docs/                        # AUDIT_REPORT.md & REPAIR_PLAN.md
└── tests/Feature/               # AdminModeration, BookingLifecycle, Favorite, GoogleAuth, PasswordReset
```

</details>

---

## Cara Menjalankan

```powershell
git clone https://github.com/briandicky09/PUSATKOS.git
cd PUSATKOS
composer install
cp .env.example .env
php artisan key:generate
```
1. Sesuaikan koneksi database di `.env` (`DB_CONNECTION=mysql`, `DB_DATABASE=pusatkos`, dst. atau SQLite untuk lokal).
2. Jalankan migrasi, seeder idempoten (`firstOrCreate`), dan server lokal:
```powershell
php artisan migrate
php artisan db:seed
php artisan serve
```
Akses aplikasi di `http://localhost:8000`.

> **Akun Bawaan Seeder (khusus development lokal):**
> - **Superadmin:** `admin@pusatkos.id` | Password: `password123`
> - **Owner Kos:** `owner@pusatkos.id` | Password: `password123`
> - **Member / Penyewa:** `dewi@email.com` | Password: `password123`
>
> *(Konfigurasi opsional Midtrans, SMTP, dan Google OAuth tersedia pada `.env.example`.)*

---

## Pengujian Otomatis

```powershell
php artisan test
# atau
vendor/bin/phpunit
```
Suite uji meliputi autentikasi &amp; Google OAuth, token reset password, middleware role/prefix, idempotensi webhook &amp; signature Midtrans, alur booking anti double-booking, private disk bukti pembayaran, favorit, komplain, perpanjangan sewa, survei, dan moderasi admin.

---

## Dokumentasi &amp; Keamanan

- **Bukti Transfer Privat:** Disimpan di `storage/app/payments` (bukan folder `public/`) dan disajikan lewat controller terotorisasi untuk penyewa/owner terkait.
- **Integritas Transaksi &amp; RBAC:** Aksi finansial &amp; pembaruan masa sewa dibungkus dalam `DB::transaction` dengan middleware role &amp; verifikasi kepemilikan.
- [docs/AUDIT_REPORT.md](docs/AUDIT_REPORT.md) &amp; [docs/REPAIR_PLAN.md](docs/REPAIR_PLAN.md) — Laporan audit teknis &amp; rencana perbaikan.

<div align="center">
  <br />
  <img src="public/assets/svg/pemilik-kos.svg" alt="PUSATKOS Icon" width="48" />
  <br />
  <sub>Built with Laravel 12 &amp; Bootstrap — PUSATKOS Marketplace &amp; Manajemen Kos</sub>
</div>
