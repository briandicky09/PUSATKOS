@extends('layouts.app')

@section('title', 'Daftar - PUSATKOS')

@section('content')
<div class="ts-page-wrapper ts-auth-page" id="page-top">

    <!--*********************************************************************************************************-->
    <!--HEADER **************************************************************************************************-->
    <!--*********************************************************************************************************-->
    @include('partials.navbar')

    @include('partials.alert')
    <!--end Header-->

    <!--*********************************************************************************************************-->
    <!-- MAIN CONTENT (Register Page) ****************************************************************************-->
    <!--*********************************************************************************************************-->
    <main id="ts-main" style="background-image: url('{{ asset('assets/img/gambar-koss.jpeg') }}'); background-size: cover; background-position: center center; background-repeat: no-repeat; min-height: calc(100vh + 160px); margin-top: 0 !important; padding: 0 !important; background-color: transparent;">

        <section id="ts-auth" class="py-5" style="position: relative; min-height: calc(100vh + 160px); display: flex; align-items: center; justify-content: center; margin-bottom: 0 !important; background: transparent;">
            <div style="position: absolute; inset: 0; background: rgba(0,0,0,0.28); z-index: 1;"></div>
            <div class="container py-5" style="position: relative; z-index: 2;">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-5">
                        <div class="card ts-card p-4 p-md-5 border-0 shadow-lg" style="border-radius: 8px; background: rgba(255,255,255,0.96); backdrop-filter: blur(10px);">

                            @php
                                $role = (old('role', request('role')) === 'owner' || old('role', request('role')) === 'pemilik') ? 'owner' : 'member';
                                $isOwner = $role === 'owner';
                            @endphp

                            <!-- Judul Card & Peran Akun -->
                            <div class="mb-4">
                                @if($isOwner)
                                    <span class="badge badge-pill px-3 py-1 mb-2 font-weight-bold text-white" style="background-color: #0284c7; font-size: 11px;">
                                        <i class="fas fa-building mr-1"></i> PEMILIK KOS
                                    </span>
                                    <h4 class="mb-1 font-weight-bold">Daftar Akun Pemilik Kos</h4>
                                    <p class="text-muted small mb-0">Daftarkan kos Anda dan jangkau ribuan calon penyewa</p>
                                @else
                                    <span class="badge badge-pill px-3 py-1 mb-2 font-weight-bold text-white" style="background-color: #38b6ff; font-size: 11px;">
                                        <i class="fas fa-user mr-1"></i> PENCARI KOS
                                    </span>
                                    <h4 class="mb-1 font-weight-bold">Daftar Akun Pencari Kos</h4>
                                    <p class="text-muted small mb-0">Temukan kos terbaik dengan fasilitas lengkap dan harga terjangkau</p>
                                @endif
                            </div>

                            <form id="form-register" class="ts-form" method="POST" action="{{ route('register') }}">
                                @csrf

                                <!-- Role tersembunyi sesuai pilihan peran yang dipilih -->
                                <input type="hidden" name="role" value="{{ $role }}">

                                <div class="row">
                                    <!--Nama Lengkap-->
                                    <div class="col-md-12 form-group mb-3">
                                        <input type="text" class="form-control @error('nama') is-invalid @enderror" id="reg-nama" name="nama" value="{{ old('nama') }}" placeholder="Nama Lengkap" required autofocus>
                                        @error('nama')
                                            <span class="invalid-feedback d-block" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>

                                    <!--No HP-->
                                    <div class="col-md-12 form-group mb-3">
                                        <input type="tel" class="form-control @error('handphone') is-invalid @enderror" id="reg-hp" name="handphone" value="{{ old('handphone') }}" placeholder="No. Handphone (08xxxxxxxx)" required>
                                        @error('handphone')
                                            <span class="invalid-feedback d-block" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>

                                    <!--Email-->
                                    <div class="col-md-12 form-group mb-3">
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="reg-email" name="email" value="{{ old('email') }}" placeholder="Email" required>
                                        @error('email')
                                            <span class="invalid-feedback d-block" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>

                                    <!--Password-->
                                    <div class="col-md-6 form-group mb-3">
                                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="reg-password" name="password" placeholder="Kata Sandi" required>
                                        @error('password')
                                            <span class="invalid-feedback d-block" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>

                                    <!--Konfirmasi Password-->
                                    <div class="col-md-6 form-group mb-3">
                                        <input type="password" class="form-control" id="reg-password-confirm" name="password_confirmation" placeholder="Ulangi Sandi" required>
                                    </div>
                                </div>
                                <!--end row-->

                                <!-- Checkbox S&K -->
                                <div class="custom-control custom-checkbox mb-4 mt-2">
                                    <input type="checkbox" class="custom-control-input @error('agree') is-invalid @enderror" id="agree-terms" name="agree" {{ old('agree') ? 'checked' : '' }} required>
                                    <label class="custom-control-label text-muted" for="agree-terms" style="font-size: 13px;">
                                        Saya menyetujui <a href="#" class="text-dark font-weight-bold">Syarat &amp; Ketentuan</a> dan <a href="#" class="text-dark font-weight-bold">Kebijakan Privasi</a>
                                    </label>
                                    @error('agree')
                                        <span class="invalid-feedback d-block" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>

                                <!-- TOMBOL DAFTAR -->
                                <button type="submit" class="btn text-white w-100 mb-3 font-weight-bold" style="background-color: #38b6ff; border-color: #38b6ff;">
                                    DAFTAR
                                </button>

                                @if(!$isOwner)
                                    <!-- Divider -->
                                    <div class="d-flex align-items-center mb-3">
                                        <hr class="flex-grow-1">
                                        <span class="mx-2 text-muted ts-text-small">ATAU</span>
                                        <hr class="flex-grow-1">
                                    </div>

                                    <!-- Tombol Google OAuth (Hanya untuk Pencari Kos) -->
                                    <a id="btn-google-register" href="{{ route('auth.google', ['role' => 'member']) }}" class="btn btn-outline-dark w-100 mb-2 d-flex align-items-center justify-content-center py-2" style="border-radius: 6px; font-weight: 600;">
                                        <svg class="mr-2" width="18" height="18" viewBox="0 0 48 48">
                                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                                            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                                        </svg>
                                        Daftar dengan Google
                                    </a>
                                @endif

                                <!-- Link Masuk -->
                                <div class="text-center mt-4 ts-text-small">
                                    <p class="mb-1 text-muted">
                                        Sudah punya akun? 
                                        <a href="{{ route('login', ['role' => $isOwner ? 'pemilik' : 'pencari']) }}" class="font-weight-bold" style="color: #007bff; text-decoration: underline;">
                                            Masuk di sini
                                        </a>
                                    </p>
                                    @if($isOwner)
                                        <a href="{{ route('register', ['role' => 'member']) }}" class="small text-muted d-block mt-2">
                                            <i class="fas fa-user mr-1"></i>Ingin mencari kos? Daftar sebagai Pencari Kos
                                        </a>
                                    @else
                                        <a href="{{ route('register', ['role' => 'owner']) }}" class="small text-muted d-block mt-2">
                                            <i class="fas fa-building mr-1"></i>Pemilik kos? Daftar sebagai Pemilik Kos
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
