<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerKosController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KosController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OwnerKosController;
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
Route::get('/search', function (\Illuminate\Http\Request $request) {
    $target = (auth()->check() && (auth()->user()->isCustomer() || auth()->user()->role === 'customer')) ? '/member/kos' : '/kos';
    $query = $request->getQueryString();
    return redirect()->to(url($target) . ($query ? '?' . $query : ''));
})->name('search.kos');
Route::get('/kos', [KosController::class, 'index'])->name('kos.index');
Route::prefix('kos')->name('kos.')->group(function () {
    Route::get('/{slug}', [KosController::class, 'show'])->name('show');
});

// Autentikasi (Hanya untuk Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.request');

    // Google OAuth
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

// Logout Global
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Webhook Payment Gateway (Tanpa CSRF / Signature terverifikasi)
Route::post('/webhook/payment', [\App\Http\Controllers\PaymentWebhookController::class, 'handle'])->name('payment.webhook');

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
        Route::get('/', [\App\Http\Controllers\ChatController::class, 'index'])->name('index');
        Route::get('/{conversation}', [\App\Http\Controllers\ChatController::class, 'show'])->name('show');
        Route::post('/{conversation}/send', [\App\Http\Controllers\ChatController::class, 'send'])->name('send');
        Route::get('/{conversation}/poll', [\App\Http\Controllers\ChatController::class, 'poll'])->name('poll');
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
});

// Area Customer (Legacy - dialihkan ke area member)
Route::prefix('customer')->name('customer.')->middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/', fn () => redirect()->route('member.home'));
    Route::get('/kos', fn () => redirect()->route('member.kos.index'))->name('kos.index');
    Route::get('/invoice', fn () => redirect()->route('member.invoice.index'))->name('invoice.index');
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
    Route::get('/search', function (\Illuminate\Http\Request $request) {
        $query = $request->getQueryString();
        return redirect()->to(url('/member/kos') . ($query ? '?' . $query : ''));
    })->name('search.kos');
    Route::get('/kos', [KosController::class, 'index'])->name('kos.index');
    Route::prefix('kos')->name('kos.')->group(function () {
        Route::get('/{slug}', [KosController::class, 'show'])->name('show');
    });

    // Chat Member
    Route::get('/pesan', [\App\Http\Controllers\ChatController::class, 'index'])->name('pesan');
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ChatController::class, 'index'])->name('index');
        Route::get('/start/{kos:slug}', [\App\Http\Controllers\ChatController::class, 'start'])->name('start');
        Route::get('/{conversation}', [\App\Http\Controllers\ChatController::class, 'show'])->name('show');
        Route::post('/{conversation}/send', [\App\Http\Controllers\ChatController::class, 'send'])->name('send');
        Route::get('/{conversation}/poll', [\App\Http\Controllers\ChatController::class, 'poll'])->name('poll');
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

    Route::get('/profil', [MemberController::class, 'profile'])->name('profile');
    Route::get('/notifikasi', [MemberController::class, 'notifikasi'])->name('notifikasi');
    Route::prefix('invoice')->name('invoice.')->group(function () {
        Route::get('/', [MemberController::class, 'invoice'])->name('index');
        Route::get('/{nomor_invoice}', [MemberController::class, 'invoiceDetail'])->name('show');
    });
    // Logout for member area
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Area Superadmin (Membutuhkan Autentikasi dan Role Superadmin)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:superadmin'])->group(function () {
    Route::get('/', [\App\Http\Controllers\AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/moderasi', [\App\Http\Controllers\AdminController::class, 'moderasi'])->name('moderasi');
    Route::post('/kos/{kos}/verify', [\App\Http\Controllers\AdminController::class, 'verifyKos'])->name('kos.verify');
    Route::post('/kos/{kos}/reject', [\App\Http\Controllers\AdminController::class, 'rejectKos'])->name('kos.reject');
});
