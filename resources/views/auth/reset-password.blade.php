@extends('layouts.app')

@section('title', 'Atur Ulang Kata Sandi - PUSATKOS')

@section('content')
<div class="ts-page-wrapper ts-auth-page" id="page-top">

    <!--*********************************************************************************************************-->
    <!--HEADER **************************************************************************************************-->
    <!--*********************************************************************************************************-->
    @include('partials.navbar')

    @include('partials.alert')
    <!--end Header-->

    <!--*********************************************************************************************************-->
    <!-- MAIN CONTENT (Reset Password Page) ********************************************************************-->
    <!--*********************************************************************************************************-->
    <main id="ts-main" style="background-image: url('{{ asset('assets/img/gambar-koss.jpeg') }}'); background-size: cover; background-position: center center; background-repeat: no-repeat; min-height: calc(100vh + 160px); margin-top: 0 !important; padding: 0 !important; background-color: transparent;">

        <section id="ts-auth" class="py-5" style="position: relative; min-height: calc(100vh + 160px); display: flex; align-items: center; justify-content: center; margin-bottom: 0 !important; background: transparent;">
            <div style="position: absolute; inset: 0; background: rgba(0,0,0,0.28); z-index: 1;"></div>
            <div class="container py-5" style="position: relative; z-index: 2;">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-5">
                        <div class="card ts-card p-4 p-md-5 border-0 shadow-lg" style="border-radius: 8px; background: rgba(255,255,255,0.96); backdrop-filter: blur(10px);">

                            <!-- Judul Card -->
                            <div class="mb-4">
                                <h4 class="mb-1 font-weight-bold">Atur Ulang Kata Sandi</h4>
                                <p class="text-muted ts-text-small mb-0">Masukkan kata sandi baru untuk mengamankan akun Anda.</p>
                            </div>

                            <form id="form-reset-password" class="ts-form" method="POST" action="{{ route('password.update') }}">
                                @csrf

                                <input type="hidden" name="token" value="{{ $token }}">

                                <!--Email-->
                                <div class="form-group mb-3">
                                    <label for="reset-email" class="ts-text-small font-weight-bold text-muted mb-1">Alamat Email</label>
                                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="reset-email" name="email" value="{{ $email ?? old('email') }}" placeholder="Email (nama@email.com)" required autofocus>
                                    @error('email')
                                        <span class="invalid-feedback d-block" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>

                                <!--Kata Sandi Baru-->
                                <div class="form-group mb-3">
                                    <label for="reset-password" class="ts-text-small font-weight-bold text-muted mb-1">Kata Sandi Baru</label>
                                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="reset-password" name="password" placeholder="Kata Sandi Baru (min. 8 karakter)" required autocomplete="new-password">
                                    @error('password')
                                        <span class="invalid-feedback d-block" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>

                                <!--Konfirmasi Kata Sandi Baru-->
                                <div class="form-group mb-4">
                                    <label for="reset-password-confirm" class="ts-text-small font-weight-bold text-muted mb-1">Konfirmasi Kata Sandi Baru</label>
                                    <input type="password" class="form-control" id="reset-password-confirm" name="password_confirmation" placeholder="Ulangi Kata Sandi Baru" required autocomplete="new-password">
                                </div>

                                <!-- TOMBOL SIMPAN -->
                                <button type="submit" class="btn text-white w-100 mb-3 font-weight-bold" style="background-color: #38b6ff; border-color: #38b6ff;">
                                    SIMPAN KATA SANDI BARU
                                </button>

                                <!-- Link Kembali -->
                                <div class="text-center mt-4 ts-text-small">
                                    <p class="mb-0 text-muted">
                                        Kembali ke <a href="{{ route('login') }}" class="font-weight-bold" style="color: #007bff; text-decoration: underline;">Halaman Masuk</a>
                                    </p>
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

    @include('partials.footer')

</div>
<!--end .ts-page-wrapper-->
@endsection
