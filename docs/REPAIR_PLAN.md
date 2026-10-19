# RENCANA PERBAIKAN DAN HASIL IMPLEMENTASI SISTEM PUSATKOS (BATCH 1 — BATCH 4)
**Dokumen:** `docs/REPAIR_PLAN.md`  
**Waktu Pembaruan:** 19 Oktober 2026  
**Status Dokumen:** Seluruh Batch 1 s/d Batch 4 Selesai Diimplementasikan dan Terverifikasi Lokal  
**Tujuan:** Melacak checklist seluruh perbaikan, mencatat bukti eksekusi dan berkas yang terdampak, serta mengonfirmasi kepatuhan terhadap batasan integrasi eksternal.

---

## 1. STATUS KEMAJUAN TAHAPAN PERBAIKAN

```mermaid
graph TD
    B1["Batch 1: Keamanan & Payment Webhook (SELESAI & TERVERIFIKASI)"] --> B2["Batch 2: Alur Autentikasi & Moderasi Admin (SELESAI & TERVERIFIKASI)"]
    B2 --> B3["Batch 3: Fitur Penghuni & Antarmuka Owner (SELESAI & TERVERIFIKASI)"]
    B3 --> B4["Batch 4: UI Polish, Notifikasi, Seeder Admin, & Dokumen (SELESAI & TERVERIFIKASI)"]
```

---

## 2. REKAPITULASI CHECKLIST PER BATCH

### BATCH 1: KEAMANAN KRITIS & WEBHOOK MIDTRANS (P0) — [STATUS: SELESAI]
- [x] Pengecualian route webhook dari verifikasi CSRF di `bootstrap/app.php` (`validateCsrfTokens(except: ['webhook/payment'])`).
- [x] Validasi ketat signature hash SHA-512 resmi di `PaymentGatewayService`.
- [x] Verifikasi kesesuaian nilai `gross_amount` payload webhook dengan `$invoice->total_amount`.
- [x] Penanganan idempotensi webhook untuk mencegah duplikasi pembayaran pada retry request.
- [x] Status Integrasi Eksternal: `NOT VERIFIED — audit dan pengujian integrasi eksternal Midtrans ditunda karena kredensial belum tersedia.`

---

### BATCH 2: ALUR AUTENTIKASI LUPA PASSWORD & PREVIEW ADMIN (P1) — [STATUS: SELESAI]
- [x] Migrasi skema tabel `password_reset_tokens`.
- [x] Form permohonan link reset kata sandi (`/lupa-password`) dan penanganan respon generik anti-User Enumeration.
- [x] Form input password baru (`/reset-password/{token}`) dengan validasi konfirmasi dan panjang minimal password.
- [x] Pembatasan token kedaluwarsa (60 menit) dan invalidasi token setelah berhasil digunakan.
- [x] Rute pratinjau moderasi admin `GET /admin/kos/{kos}/preview` bebas error 404 tanpa mempublikasikan kos pending ke publik.
- [x] Status Pengiriman Email Eksternal: `NOT VERIFIED — pengujian pengiriman email eksternal untuk lupa password ditunda karena kredensial email belum tersedia.`

---

### BATCH 3: FITUR PENGHUNI & KONSOL OWNER (P1/P2) — [STATUS: SELESAI]

#### A. Review & Rating Kos
- [x] Modal interaktif "Beri Ulasan & Rating" di `resources/views/member/booking/show.blade.php`.
- [x] Validasi rating bintang (1–5) dan komentar ulasan.
- [x] Pemetaan field ulasan di `resources/views/kos/show.blade.php` disesuaikan dengan model Eloquent (`$review->user->name`, `$review->rating`, `$review->created_at`).
- [x] Eager loading `reviews.user` pada `KosController::show` dan `AdminController::previewKos`.
- [x] Validasi bahwa hanya pengguna dengan booking terkonfirmasi/lunas yang dapat memberikan ulasan terverifikasi.

#### B. Pengaduan / Komplain Fasilitas
- [x] Modal "Laporkan Gangguan Fasilitas" di `resources/views/member/booking/show.blade.php`.
- [x] Validasi server-side di `MemberController::storeComplaint`: menolak laporan jika penyewa tidak memiliki booking berstatus `active` / `confirmed` pada kos terkait.
- [x] Validasi `room_id` harus milik properti kos yang bersangkutan.
- [x] Halaman daftar pengaduan masuk di konsol owner: `resources/views/owner/komplain/index.blade.php`.
- [x] Modal dan aksi pembaruan status pengaduan beserta `owner_notes` di `OwnerKosController::updateComplaintStatus`.
- [x] Otorisasi ketat anti-IDOR: hanya pemilik kos tujuan yang dapat meninjau dan memperbarui status komplain.

#### C. Perpanjangan Masa Sewa (Lease Extension)
- [x] Modal interaktif "Ajukan Perpanjangan Sewa" di `resources/views/member/booking/show.blade.php` dengan kalkulasi estimasi total biaya otomatis.
- [x] Pencegahan pengajuan ganda (duplicate pending debounce) di `MemberController::storeExtension`.
- [x] Halaman daftar permohonan perpanjangan sewa owner di `resources/views/owner/perpanjangan/index.blade.php`.
- [x] Aksi persetujuan perpanjangan (`OwnerKosController::approveExtension`) yang secara otomatis memperbarui `end_date`, `duration_months`, dan `total_amount` booking di dalam `DB::transaction`.
- [x] Aksi penolakan perpanjangan (`OwnerKosController::rejectExtension`).
- [x] Otorisasi ketat: owner lain ditolak (403 Forbidden).

#### D. Pembayaran Manual & Keamanan Bukti Transfer
- [x] Pengalihan penyimpanan berkas struk transfer dari disk publik ke disk lokal privat (`storage/app/payments`) di `MemberController::confirmPayment`.
- [x] Normalisasi nilai `payment_method` ke enum valid database (`transfer_bank`).
- [x] Rute streaming berkas privat terproteksi:
  - `GET /member/payments/{payment}/proof` (`MemberController::paymentProof`) untuk customer pemilik.
  - `GET /owner/payments/{payment}/proof` (`OwnerKosController::paymentProof`) untuk owner kos.
  - Akses oleh pengguna tanpa otorisasi menghasilkan HTTP 403 Forbidden.
- [x] Kartu pratinjau struk transfer, tombol "Konfirmasi Pelunasan Manual" (`confirmManualPayment`), dan modal penolakan (`rejectManualPayment`) di `resources/views/owner/booking/show.blade.php`.
- [x] Transisi status atomik via `DB::transaction`: payment `success`, invoice `paid`, booking `active`, room `occupied`, dan notifikasi customer.

#### E. Survei Kos untuk Owner
- [x] Halaman kelola survei kunjungan di `resources/views/owner/survei/index.blade.php`.
- [x] Aksi persetujuan jadwal survei (`OwnerKosController::approveSurvey`).
- [x] Aksi penolakan jadwal survei dengan catatan alasan penolakan (`OwnerKosController::rejectSurvey`).
- [x] Otorisasi ketat anti-IDOR pada survei kos.

#### F. Integrasi Navigasi Konsol Owner
- [x] Tautan Survei dan dropdown Penghuni (Komplain & Perpanjangan) ditambahkan pada `resources/views/partials/owner-navbar.blade.php`.
- [x] Seluruh tautan dan aksi terhubung ke backend yang valid tanpa dead links.

---

### BATCH 4: UI POLISH, NOTIFIKASI, SEEDER, & DOKUMENTASI (P2/P3) — [STATUS: SELESAI]

#### A. Notifikasi & Unread Counter Navbar Dinamis
- [x] Penggantian badge hardcoded `0` pada `navbar.blade.php` dan `owner-navbar.blade.php` dengan hitungan database riil: `Auth::user()->unreadNotifications()->count()`.
- [x] Dropdown notifikasi dinamis menampilkan 5 pesan terbaru beserta tautan "Lihat Semua".
- [x] Tombol "Tandai Semua Dibaca" di navbar dropdown dan halaman index notifikasi (`member.notifikasi.markAllRead` & `owner.notifikasi.markAllRead`).
- [x] Tombol tandai dibaca per-item notifikasi (`member.notifikasi.markRead` & `owner.notifikasi.markRead`).

#### B. Tombol Aksi Detail Kos (Print, Share, Favorite, Compare)
- [x] Tombol Cetak di `kos/show.blade.php` memicu `window.print()` dan dilengkapi stylesheet `@media print` rapi.
- [x] Tombol Bagikan terhubung dengan Web Share API (`navigator.share`) dengan fallback otomatis ke clipboard (`navigator.clipboard.writeText`) dan tooltip interaktif.
- [x] Tombol Simpan Favorit dan Bandingkan berfungsi interaktif di sisi antarmuka pengguna.

#### C. Database Seeder & Data Pengembangan
- [x] Akun superadmin idempotent di `DatabaseSeeder.php`: `admin@pusatkos.id` / `password123`.
- [x] Inventaris kamar individual (`Room`) untuk Kos Putri Melati (Kamar 101, 102, 201) dan Kos Putra Anggrek (Kamar A1, B1).
- [x] Asosiasi booking awal ke kamar 101 dengan status sewa `active`.
- [x] Sampel ulasan dan rating terverifikasi (5 bintang) dari penyewa Dewi Sartika.
- [x] Seeder aman dijalankan berulang kali tanpa duplikasi (`firstOrCreate`).

#### D. Dokumentasi `.env.example`
- [x] Lengkapi konfigurasi variabel APP, DB, FILESYSTEM (private local disk).
- [x] Lengkapi placeholder aman untuk SMTP/Email (`MAIL_MAILER=log`, dll.).
- [x] Lengkapi placeholder aman untuk Midtrans Sandbox (`MIDTRANS_SERVER_KEY`, dll.).
- [x] Lengkapi placeholder aman untuk Google OAuth (`GOOGLE_CLIENT_ID`, dll.).
- [x] Penjelasan komentar per-kelompok variabel konfigurasi.

#### E. Dokumentasi `README.md`
- [x] Deskripsi arsitektur peran aplikasi (Guest, Member, Owner, Superadmin).
- [x] Panduan instalasi dan persiapan konfigurasi database lokal.
- [x] Panduan eksekusi seeder aman dan akun default pengembangan.
- [x] Panduan menjalankan testing (`php artisan test`).
- [x] Penegasan status eksplisit `NOT VERIFIED` untuk integrasi eksternal Midtrans dan SMTP email.

---

## 3. RINGKASAN FILE YANG DIBUAT DAN DIUBAH

### Berkas Baru Dibuat:
1. `resources/views/owner/survei/index.blade.php` — Tampilan konsol manajemen survei kunjungan kos.
2. `resources/views/owner/komplain/index.blade.php` — Tampilan konsol penanganan komplain & keluhan fasilitas.
3. `resources/views/owner/perpanjangan/index.blade.php` — Tampilan konsol persetujuan perpanjangan sewa.
4. `tests/Feature/Batch3ResidentAndOwnerTest.php` — Test suite komprehensif untuk fitur Batch 3 & Batch 4 (10 tests, 48 assertions).

### Berkas Utama yang Diperbarui:
1. `app/Http/Controllers/MemberController.php` — Penyimpanan bukti transfer privat, streaming bukti transfer terlindungi, validasi komplain booking aktif, anti-duplicate pending perpanjangan sewa, notifikasi mark-as-read, dan eager loading ulasan.
2. `app/Http/Controllers/OwnerKosController.php` — Streaming bukti transfer owner, konfirmasi/penolakan pembayaran manual via `DB::transaction`, konsol survei approve/reject, konsol komplain update status, konsol perpanjangan approve/reject, dan notifikasi mark-as-read.
3. `app/Http/Controllers/KosController.php` — Eager loading relasi ulasan `reviews.user`.
4. `routes/web.php` — Rute member (`payment.proof`, notifikasi read/mark-all), rute owner (`surveys`, `complaints`, `extensions`, `payments.proof`, `payments.confirm`, `payments.reject`, notifikasi read/mark-all).
5. `resources/views/kos/show.blade.php` — Mapping ulasan Eloquent, fungsi tombol print, share, favorit, dan stylesheet `@media print`.
6. `resources/views/member/booking/show.blade.php` — Tiga modal interaktif: Beri Ulasan, Laporkan Komplain, dan Ajukan Perpanjangan Sewa.
7. `resources/views/owner/booking/show.blade.php` — Kartu peninjauan bukti transfer privat, tombol konfirmasi pelunasan manual, dan modal tolak transfer.
8. `resources/views/partials/owner-navbar.blade.php` — Menu navigasi Survei & Penghuni (Komplain & Perpanjangan), unread counter dinamis, dan dropdown notifikasi.
9. `resources/views/partials/navbar.blade.php` — Unread counter dinamis dan dropdown notifikasi member.
10. `resources/views/member/notifikasi/index.blade.php` & `owner/notifikasi/index.blade.php` — Tombol "Tandai Semua Dibaca" dan aksi mark-as-read per notifikasi.
11. `database/seeders/DatabaseSeeder.php` — Akun superadmin, inventaris kamar, booking kamar, dan ulasan awal.
12. `.env.example` — Template variabel Midtrans, Socialite Google, dan Mailer aman.
13. `README.md` — Dokumentasi proyek mutakhir.
14. `docs/AUDIT_REPORT.md` — Pembaruan status temuan menjadi `FIXED`.

### FITUR FAVORIT PERSISTEN (DROPDOWN PROFIL & HALAMAN FAVORIT) — [STATUS: SELESAI]
- [x] Tabel migrasi `favorites` dengan foreign key `user_id`, `kos_id`, cascade on delete, timestamps, dan unique constraint `['user_id', 'kos_id']`.
- [x] Model `Favorite`, relasi Eloquent pada `User` (`favorites()`, `favoriteKos()`, `hasFavorited()`) dan `Kos` (`favorites()`, `favoritedBy()`).
- [x] Controller `FavoriteController` dengan proteksi otorisasi server-side (`index`, `toggle`, `destroy`), pagination, serta eager loading mencegah N+1 query.
- [x] Menu **Favorit** dengan ikon hati pada dropdown profil member di navbar (`resources/views/partials/navbar.blade.php`), hanya tampil untuk role customer/member.
- [x] Halaman **Kos Favorit Saya** (`resources/views/member/favorit/index.blade.php`) dengan desain responsif, kartu kos PUSATKOS, aksi hapus favorit, badge jumlah, dan empty state ramah pengguna dengan tombol CTA "Jelajahi Kos".
- [x] Integrasi tombol favorit pada detail kos (`resources/views/kos/show.blade.php`): ikon hati status database, asynchronous fetch dengan proteksi CSRF, debounce anti-spam, fallback error handling, dan feedback Bootstrap alert.
- [x] Suite pengujian otomatis komprehensif `tests/Feature/FavoriteTest.php` yang mencakup seluruh 12 skenario pengujian.

---

## 4. HASIL EKSEKUSI PENGUJIAN OTOMATIS

Semua pengujian dijalankan dan diverifikasi melalui command line:

```bash
php artisan test
```

**Output Aktual:**
- **Total Tests:** 221 passed
- **Total Assertions:** 769 assertions
- **Failed Tests:** 0 failed
- **Durasi Eksekusi:** 8.51 detik
- **Status:** **100% PASS**

---

## 5. BATASAN VERIFIKASI EKSTERNAL

- **Midtrans Payment Gateway:** `NOT VERIFIED — audit dan pengujian integrasi eksternal Midtrans ditunda karena kredensial belum tersedia.`
- **Pengiriman Email Lupa Password:** `NOT VERIFIED — pengujian pengiriman email eksternal untuk lupa password ditunda karena kredensial email belum tersedia.`
- **Git State:** Tidak ada commit, push, atau deploy yang dilakukan.
