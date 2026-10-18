<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class AuthController extends Controller
{
    /**
     * Tampilkan form login.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Redirect pengguna setelah login/otentikasi berhasil berdasarkan peran (role).
     */
    protected function authenticatedRedirect(User $user): RedirectResponse
    {
        if ($user->role === 'owner') {
            return redirect()->intended(route('owner.dashboard'));
        }

        $intended = redirect()->getIntendedUrl();
        if ($intended) {
            $path = parse_url($intended, PHP_URL_PATH) ?? '/';
            if ($path === '/' || $path === '') {
                return redirect()->route('member.home');
            }
            if (!str_starts_with($path, '/member') && !str_starts_with($path, '/owner') && !str_starts_with($path, '/admin')) {
                $query = parse_url($intended, PHP_URL_QUERY);
                $target = '/member' . (str_starts_with($path, '/') ? $path : '/' . $path);
                return redirect()->to(url($target) . ($query ? '?' . $query : ''));
            }
        }

        return redirect()->intended(route('member.home'));
    }

    /**
     * Proses login pengguna.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            $user = Auth::user();

            return $this->authenticatedRedirect($user);
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    /**
     * Redirect ke halaman autentikasi Google OAuth.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        // Google OAuth hanya diperuntukkan bagi Pencari Kos (Member/Customer)
        if ($request->has('role')) {
            $role = $request->query('role');
            if ($role === 'owner' || $role === 'pemilik') {
                return redirect()->route('register', ['role' => 'owner'])
                    ->with('error', 'Pendaftaran akun Pemilik Kos harus dilakukan melalui formulir pendaftaran.');
            }
            if (in_array($role, ['customer', 'member'], true)) {
                $request->session()->put('oauth_registration_role', 'customer');
            }
        }

        try {
            return Socialite::driver('google')->redirect();
        } catch (\Throwable $e) {
            Log::error('Gagal mengarahkan ke Google OAuth: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'Gagal terhubung dengan layanan Google. Silakan coba kembali.');
        }
    }

    /**
     * Handle callback dari Google OAuth.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        // Tangani jika pengguna membatalkan izin di Google
        if ($request->has('error')) {
            return redirect()->route('login')->with('error', 'Autentikasi Google dibatalkan atau ditolak.');
        }

        try {
            /** @var \Laravel\Socialite\Two\User $googleUser */
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            Log::warning('Google OAuth Invalid State: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'Sesi autentikasi telah kedaluwarsa. Silakan coba login kembali.');
        } catch (\Throwable $e) {
            Log::error('Google OAuth callback error: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'Terjadi kesalahan saat memproses login Google. Silakan coba beberapa saat lagi.');
        }

        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();

        // Validasi email harus tersedia dari akun Google
        if (empty($email)) {
            return redirect()->route('login')->with('error', 'Akun Google Anda tidak menyediakan alamat email yang valid.');
        }

        // Validasi status verifikasi email dari Google
        $rawUser = $googleUser->user ?? [];
        $isVerified = true;
        if (isset($rawUser['email_verified'])) {
            $isVerified = filter_var($rawUser['email_verified'], FILTER_VALIDATE_BOOLEAN);
        } elseif (isset($rawUser['verified_email'])) {
            $isVerified = filter_var($rawUser['verified_email'], FILTER_VALIDATE_BOOLEAN);
        }

        if (!$isVerified) {
            return redirect()->route('login')->with('error', 'Email Google Anda belum diverifikasi oleh Google.');
        }

        try {
            $user = DB::transaction(function () use ($googleUser, $email, $googleId, $request) {
                // 1. Cari user berdasarkan google_id
                $existingUser = User::where('google_id', $googleId)->first();
                if ($existingUser) {
                    if ($googleUser->getAvatar() && empty($existingUser->avatar)) {
                        $existingUser->avatar = $googleUser->getAvatar();
                    }
                    if (empty($existingUser->email_verified_at)) {
                        $existingUser->email_verified_at = now();
                    }
                    $existingUser->save();

                    return $existingUser;
                }

                // 2. Cari user berdasarkan email (account linking akun email/password yang sudah ada)
                $existingByEmail = User::where('email', $email)->first();
                if ($existingByEmail) {
                    // Tautkan google_id ke akun yang sudah ada TANPA menimpa password, phone, atau role
                    $existingByEmail->google_id = $googleId;
                    if ($googleUser->getAvatar() && empty($existingByEmail->avatar)) {
                        $existingByEmail->avatar = $googleUser->getAvatar();
                    }
                    if (empty($existingByEmail->email_verified_at)) {
                        $existingByEmail->email_verified_at = now();
                    }
                    $existingByEmail->save();

                    return $existingByEmail;
                }

                // 3. Buat akun baru jika belum terdaftar (khusus pencari kos / customer)
                $selectedRole = $request->session()->pull('oauth_registration_role', 'customer');
                if ($selectedRole === 'owner' || $selectedRole === 'pemilik') {
                    throw new \DomainException('Pendaftaran Pemilik Kos tidak dapat menggunakan Google. Silakan mendaftar melalui formulir pendaftaran Pemilik Kos.');
                }
                $role = 'customer';

                return User::create([
                    'name' => $googleUser->getName() ?: 'Pengguna Google',
                    'email' => $email,
                    'google_id' => $googleId,
                    'avatar' => $googleUser->getAvatar(),
                    'phone' => null,
                    'password' => null,
                    'role' => $role,
                    'email_verified_at' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            return redirect()->route('register', ['role' => 'owner'])->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan pengguna Google OAuth: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'Gagal memproses data akun pengguna. Silakan coba lagi.');
        }

        // Login menggunakan guard default aplikasi
        Auth::login($user, true);

        // Regenerasi session ID untuk mencegah session fixation
        $request->session()->regenerate();

        return $this->authenticatedRedirect($user);
    }

    /**
     * Tampilkan form register.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Proses registrasi pengguna baru.
     * Mendukung pilihan role: 'owner' (Owner) atau 'member' (dipetakan ke 'customer' di database).
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $role = ($request->role === 'owner') ? 'owner' : 'customer';

        $user = User::create([
            'name' => $request->nama,
            'phone' => $request->handphone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $role,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->role === 'owner') {
            return redirect()->route('owner.dashboard')->with('success', 'Selamat datang di PUSATKOS! Akun Owner Anda berhasil didaftarkan.');
        }

        return redirect()->route('member.home')->with('success', 'Selamat datang di PUSATKOS! Akun Anda berhasil didaftarkan.');
    }

    /**
     * Proses logout pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }

    /**
     * Tampilkan form lupa password.
     */
    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }
}
