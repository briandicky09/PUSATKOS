@extends('layouts.app')

@section('title', 'Masuk - PUSATKOS')

@section('content')
<div class="ts-page-wrapper ts-auth-page" id="page-top">

    <!--*********************************************************************************************************-->
    <!-- TOP NAVBAR (Fixed Top agar PASTI selalu muncul saat di-scroll) *****************************************-->
    <!--*********************************************************************************************************-->
    <!--*********************************************************************************************************-->
    <!--HEADER **************************************************************************************************-->
    <!--*********************************************************************************************************-->
    @include('partials.navbar')

    @include('partials.alert')
    <!--end Header-->

    <!--*********************************************************************************************************-->
    <!-- MAIN CONTENT (Login Page) ****************************************************************************-->
    <!--*********************************************************************************************************-->
    
    <main id="ts-main" style="background-image: url('{{ asset('assets/img/gambar-koss.jpeg') }}'); background-size: cover; background-position: center center; background-repeat: no-repeat; min-height: calc(100vh + 160px); margin-top: 0 !important; padding: 0 !important; background-color: transparent;">

        <section id="ts-auth" class="py-5" style="position: relative; min-height: calc(100vh + 160px); display: flex; align-items: center; justify-content: center; margin-bottom: 0 !important; background: transparent;">
            <div style="position: absolute; inset: 0; background: rgba(0,0,0,0.28); z-index: 1;"></div>
            <div class="container py-5" style="position: relative; z-index: 2;">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-5">
                        <div class="card ts-card p-4 p-md-5 border-0 shadow-lg" style="border-radius: 8px; background: rgba(255,255,255,0.96); backdrop-filter: blur(10px);">

                            @php
                                $isOwner = request('role') === 'pemilik' || request('role') === 'owner';
                            @endphp

                            <!-- Judul Card & Peran -->
                            <div class="mb-4">
                                @if($isOwner)
                                    <span class="badge badge-pill px-3 py-1 mb-2 font-weight-bold text-white" style="background-color: #0284c7; font-size: 11px;">
                                        <i class="fas fa-building mr-1"></i> PEMILIK KOS
                                    </span>
                                    <h4 class="mb-1 font-weight-bold">Masuk sebagai Pemilik Kos</h4>
                                    <p class="text-muted small mb-0">Kelola kamar dan pantau bisnis kos Anda</p>
                                @else
                                    <span class="badge badge-pill px-3 py-1 mb-2 font-weight-bold text-white" style="background-color: #38b6ff; font-size: 11px;">
                                        <i class="fas fa-user mr-1"></i> PENCARI KOS
                                    </span>
                                    <h4 class="mb-1 font-weight-bold">Masuk sebagai Pencari Kos</h4>
                                    <p class="text-muted small mb-0">Temukan dan sewa kos impian Anda</p>
                                @endif
                            </div>

                            <form id="form-login" class="ts-form" method="POST" action="{{ route('login') }}">
                                @csrf

                                <!--Email-->
                                <div class="form-group mb-3">
                                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="login-email" name="email" value="{{ old('email') }}" placeholder="Email (nama@email.com)" required autofocus>
                                    @error('email')
                                        <span class="invalid-feedback d-block" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>

                                <!--Password-->
                                <div class="form-group mb-3">
                                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="login-password" name="password" placeholder="Kata Sandi" required>
                                    @error('password')
                                        <span class="invalid-feedback d-block" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>

                                <!--Remember + Forgot-->
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="remember-me" name="remember" {{ old('remember') ? 'checked' : '' }}>
                                        <label class="custom-control-label ts-text-small text-muted" for="remember-me">Ingat saya</label>
                                    </div>
                                    <a href="{{ route('password.request') }}" class="ts-text-small font-weight-bold" style="color: #007bff;">Lupa kata sandi?</a>
                                </div>

                                <!-- TOMBOL MASUK -->
                                <button type="submit" class="btn text-white w-100 mb-3 font-weight-bold" style="background-color: #38b6ff; border-color: #38b6ff;">
                                    MASUK
                                </button>

                                @if(!$isOwner)
                                    <!-- Divider -->
                                    <div class="d-flex align-items-center mb-3">
                                        <hr class="flex-grow-1">
                                        <span class="mx-2 text-muted ts-text-small">ATAU</span>
                                        <hr class="flex-grow-1">
                                    </div>

                                    <!-- Tombol Google OAuth (Hanya untuk Pencari Kos) -->
                                    <a href="{{ route('auth.google') }}" class="btn btn-outline-dark w-100 mb-2 d-flex align-items-center justify-content-center py-2" style="border-radius: 6px; font-weight: 600;">
                                        <svg class="mr-2" width="18" height="18" viewBox="0 0 48 48">
                                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                                            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                                        </svg>
                                        Masuk dengan Google
                                    </a>
                                @endif

                                <!-- Link Daftar -->
                                <div class="text-center mt-4 ts-text-small">
                                    <p class="mb-1 text-muted">
                                        Belum punya akun? 
                                        <a href="{{ route('register', ['role' => $isOwner ? 'owner' : 'member']) }}" class="font-weight-bold" style="color: #007bff; text-decoration: underline;">
                                            Daftar di sini
                                        </a>
                                    </p>
                                    @if($isOwner)
                                        <a href="{{ route('login', ['role' => 'pencari']) }}" class="small text-muted d-block mt-2">
                                            <i class="fas fa-user mr-1"></i>Bukan pemilik kos? Masuk sebagai Pencari Kos
                                        </a>
                                    @else
                                        <a href="{{ route('login', ['role' => 'pemilik']) }}" class="small text-muted d-block mt-2">
                                            <i class="fas fa-building mr-1"></i>Pemilik kos? Masuk di sini
                                        </a>
                                    @endif
                                </div>

                            </form>

                        </div>
                        <!--end card-->
                    </div>
                    <!--end col-->

                </div>
                <!--end row-->
            </div>
            <!--end container-->
        </section>
        <!--end ts-auth-->

    </main>
    <!--end #ts-main-->

    <!--*********************************************************************************************************-->
    <!--************ FOOTER *************************************************************************************-->
    <!--*********************************************************************************************************-->
    
    @include('partials.footer')

</div>
<!--end .ts-page-wrapper-->
@endsection
