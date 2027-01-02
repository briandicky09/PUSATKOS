<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KosController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OwnerKosController;
use App\Http\Controllers\PaymentWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - PUSATKOS
|--------------------------------------------------------------------------
*/

// Homepage & Informasi Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tentang', [HomeController::class, 'about'])->name('about');
Route::view('/kontak', 'contact.index')->name('contact');
Route::view('/artikel', 'artikel.index')->name('artikel');
Route::view('/promo', 'promo.index')->name('promo');

// Pencarian Kos Umum
Route::get('/search', function (Request $request) {
    $target = (auth()->check() && (auth()->user()->isCustomer() || auth()->user()->role === 'customer')) ? '/member/kos' : '/kos';
    $query = $request->getQueryString();

    return redirect()->to(url($target).($query ? '?'.$query : ''));
})->name('search.kos');
Route::get('/kos', [KosController::class, 'index'])->name('kos.index');
Route::prefix('kos')->name('kos.')->group(function () {
    Route::get('/{slug}', [KosController::class, 'show'])->name('show');
});

// Autentikasi (Hanya untuk Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');

    // Google OAuth
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

// Logout Global
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Webhook Payment Gateway (Tanpa CSRF / Signature terverifikasi)
Route::post('/webhook/payment', [PaymentWebhookController::class, 'handle'])->name('payment.webhook');

// Area Owner (Membutuhkan Autentikasi dan Role Owner)
Route::prefix('owner')->name('owner.')->middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/', [OwnerKosController::class, 'dashboard'])->name('dashboard');
    Route::get('/notifikasi', [OwnerKosController::class, 'notifikasi'])->name('notifikasi');
    Route::get('/statistik', [OwnerKosController::class, 'statistik'])->name('statistik');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Manajemen Pesanan Masuk (Booking)
    Route::prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/', [OwnerKosController::class, 'bookings'])->name('index');
        Route::get('/{booking}', [OwnerKosController::class, 'bookingShow'])->name('show');
        Route::post('/{booking}/approve', [OwnerKosController::class, 'approveBooking'])->name('approve');
        Route::post('/{booking}/reject', [OwnerKosController::class, 'rejectBooking'])->name('reject');
    });

    // Chat Owner
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [ChatController::class, 'index'])->name('index');
        Route::get('/{conversation}', [ChatController::class, 'show'])->name('show');
        Route::post('/{conversation}/send', [ChatController::class, 'send'])->name('send');
        Route::get('/{conversation}/poll', [ChatController::class, 'poll'])->name('poll');
    });

    Route::prefix('kos')->name('kos.')->group(function () {
        Route::get('/', [OwnerKosController::class, 'index'])->name('index');
        Route::get('/my', [OwnerKosController::class, 'myKos'])->name('my');
        Route::get('/manage', [OwnerKosController::class, 'manage'])->name('manage');
        Route::get('/penilaian', [OwnerKosController::class, 'penilaian'])->name('penilaian');
        Route::get('/create', [OwnerKosController::class, 'create'])->name('create');
        Route::post('/store', [OwnerKosController::class, 'store'])->name('store');
        Route::get('/{kos:slug}/edit', [OwnerKosController::class, 'edit'])->name('edit');
        Route::put('/{kos:slug}/update', [OwnerKosController::class, 'update'])->name('update');
        Route::delete('/{kos:slug}', [OwnerKosController::class, 'destroy'])->name('destroy');
        Route::get('/{kos:slug}', [OwnerKosController::class, 'show'])->name('show');

        // Manajemen Kamar Individual
        Route::get('/{kos:slug}/rooms', [OwnerKosController::class, 'rooms'])->name('rooms.index');
        Route::post('/{kos:slug}/rooms', [OwnerKosController::class, 'storeRoom'])->name('rooms.store');
        Route::put('/rooms/{room}', [OwnerKosController::class, 'updateRoom'])->name('rooms.update');
        Route::delete('/rooms/{room}', [OwnerKosController::class, 'destroyRoom'])->name('rooms.destroy');
    });

    // Pembayaran Manual & Bukti Transfer
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/{payment}/proof', [OwnerKosController::class, 'paymentProof'])->name('proof');
        Route::post('/{payment}/confirm', [OwnerKosController::class, 'confirmManualPayment'])->name('confirm');
        Route::post('/{payment}/reject', [OwnerKosController::class, 'rejectManualPayment'])->name('reject');
    });

    // Survei Kos Masuk
    Route::prefix('survei')->name('surveys.')->group(function () {
        Route::get('/', [OwnerKosController::class, 'surveys'])->name('index');
        Route::post('/{survey}/approve', [OwnerKosController::class, 'approveSurvey'])->name('approve');
        Route::post('/{survey}/reject', [OwnerKosController::class, 'rejectSurvey'])->name('reject');
    });

    // Komplain Penghuni Masuk
    Route::prefix('komplain')->name('complaints.')->group(function () {
        Route::get('/', [OwnerKosController::class, 'complaints'])->name('index');
        Route::post('/{complaint}/status', [OwnerKosController::class, 'updateComplaintStatus'])->name('updateStatus');
    });

    // Perpanjangan Sewa Masuk
    Route::prefix('perpanjangan')->name('extensions.')->group(function () {
        Route::get('/', [OwnerKosController::class, 'extensions'])->name('index');
        Route::post('/{extension}/approve', [OwnerKosController::class, 'approveExtension'])->name('approve');
        Route::post('/{extension}/reject', [OwnerKosController::class, 'rejectExtension'])->name('reject');
    });

    // Notifikasi Owner
    Route::post('/notifikasi/mark-all-read', [OwnerKosController::class, 'markAllNotificationsAsRead'])->name('notifikasi.markAllRead');
    Route::post('/notifikasi/{id}/read', [OwnerKosController::class, 'markNotificationAsRead'])->name('notifikasi.markRead');
});

// Area Customer (Legacy - dialihkan ke area member)
Route::prefix('customer')->name('customer.')->middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/', fn () => redirect()->route('member.home'));
    Route::get('/kos', fn () => redirect()->route('member.kos.index'))->name('kos.index');
    Route::get('/invoice', fn () => redirect()->route('member.invoice.index'))->name('invoice.index');
    Route::get('/favorit', fn () => redirect()->route('member.favorites.index'))->name('favorites.index');
});

// Area Member (Membutuhkan Autentikasi dan Role Customer)
Route::prefix('member')->name('member.')->middleware(['auth', 'role:customer'])->group(function () {
    // Member area - mirror public pages under /member
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/tentang', [HomeController::class, 'about'])->name('about');
    Route::view('/kontak', 'contact.index')->name('contact');
    Route::view('/artikel', 'artikel.index')->name('artikel');
    Route::view('/promo', 'promo.index')->name('promo');

    // Pencarian Kos Umum untuk member area
    Route::get('/search', function (Request $request) {
        $query = $request->getQueryString();

        return redirect()->to(url('/member/kos').($query ? '?'.$query : ''));
    })->name('search.kos');
    Route::get('/kos', [KosController::class, 'index'])->name('kos.index');
    Route::prefix('kos')->name('kos.')->group(function () {
        Route::get('/{slug}', [KosController::class, 'show'])->name('show');
    });

    // Chat Member
    Route::get('/pesan', [ChatController::class, 'index'])->name('pesan');
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [ChatController::class, 'index'])->name('index');
        Route::get('/start/{kos:slug}', [ChatController::class, 'start'])->name('start');
        Route::get('/{conversation}', [ChatController::class, 'show'])->name('show');
        Route::post('/{conversation}/send', [ChatController::class, 'send'])->name('send');
        Route::get('/{conversation}/poll', [ChatController::class, 'poll'])->name('poll');
    });

    // Booking & Invoicing
    Route::get('/booking/{slug}', [MemberController::class, 'booking'])->name('booking.create');
    Route::post('/booking/{slug}', [MemberController::class, 'store'])->name('booking.store');
    Route::get('/booking/detail/{booking_code}', [MemberController::class, 'show'])->name('booking.show');
    Route::post('/booking/{slug}/payment', [MemberController::class, 'payment'])->name('booking.payment');
    Route::post('/payment/confirm', [MemberController::class, 'confirmPayment'])->name('payment.confirm');

    // Fitur Penghuni: Review, Survey, Komplain, Perpanjangan Sewa
    Route::post('/booking/{booking}/review', [MemberController::class, 'storeReview'])->name('review.store');
    Route::post('/kos/{kos:slug}/survey', [MemberController::class, 'storeSurvey'])->name('survey.store');
    Route::post('/kos/{kos:slug}/complaint', [MemberController::class, 'storeComplaint'])->name('complaint.store');
    Route::post('/booking/{booking}/extension', [MemberController::class, 'storeExtension'])->name('extension.store');

    // Favorit Kos Member
    Route::get('/favorit', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorit/{kos}/toggle', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::delete('/favorit/{kos}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');

    Route::get('/profil', [MemberController::class, 'profile'])->name('profile');
    Route::get('/notifikasi', [MemberController::class, 'notifikasi'])->name('notifikasi');
    Route::post('/notifikasi/mark-all-read', [MemberController::class, 'markAllNotificationsAsRead'])->name('notifikasi.markAllRead');
    Route::post('/notifikasi/{id}/read', [MemberController::class, 'markNotificationAsRead'])->name('notifikasi.markRead');
    Route::get('/payments/{payment}/proof', [MemberController::class, 'paymentProof'])->name('payment.proof');
    Route::prefix('invoice')->name('invoice.')->group(function () {
        Route::get('/', [MemberController::class, 'invoice'])->name('index');
        Route::get('/{nomor_invoice}', [MemberController::class, 'invoiceDetail'])->name('show');
    });
    // Logout for member area
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Area Superadmin (Membutuhkan Autentikasi dan Role Superadmin)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:superadmin'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/moderasi', [AdminController::class, 'moderasi'])->name('moderasi');
    Route::get('/kos/{kos}/preview', [AdminController::class, 'previewKos'])->name('kos.preview');
    Route::post('/kos/{kos}/verify', [AdminController::class, 'verifyKos'])->name('kos.verify');
    Route::post('/kos/{kos}/reject', [AdminController::class, 'rejectKos'])->name('kos.reject');
});
