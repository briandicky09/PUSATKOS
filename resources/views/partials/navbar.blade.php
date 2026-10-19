{{-- Header / Navbar PUSATKOS --}}
<header id="ts-header" class="fixed-top">

    <!-- SECONDARY NAVIGATION
    =============================================================================================================-->
    <nav id="ts-secondary-navigation" class="navbar p-0">
        <div class="container justify-content-end justify-content-sm-between">

            <!--Left Side-->
            <div class="navbar-nav d-none d-sm-block">
                <span class="mr-4">
                    <i class="fa fa-phone-square mr-1"></i>
                    0800-1-PUSATKOS
                </span>
                <a href="mailto:hello@pusatkos.id">
                    <i class="fa fa-envelope mr-1"></i>
                    hello@pusatkos.id
                </a>
            </div>

            <!--Right Side-->
            <div class="navbar-nav flex-row">
                @guest
                <a href="#modalLoginRole" data-toggle="modal" class="nav-link px-3">Masuk</a>
                @endguest
            </div>
            <!--end navbar-nav-->
        </div>
        <!--end container-->
    </nav>

    <!--PRIMARY NAVIGATION
    =============================================================================================================-->
    <nav id="ts-primary-navigation" class="navbar navbar-expand-md navbar-light">
        <div class="container">

            <!--Brand Logo-->
            @php
                $isMember = auth()->check() && (auth()->user()->isCustomer() || auth()->user()->role === 'customer');
                $isMemberArea = request()->is('member*') || $isMember;
            @endphp
            <a class="navbar-brand" href="{{ $isMemberArea ? route('member.home') : route('home') }}">
                <span class="pk-logo"><i class="fa fa-home mr-2"></i>PUSATKOS</span>
            </a>

            <!--Responsive Collapse Button-->
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarPrimary" aria-controls="navbarPrimary" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!--Collapsing Navigation-->
            <div class="collapse navbar-collapse" id="navbarPrimary">

                <ul class="navbar-nav">
                    <li class="nav-item {{ (request()->routeIs('home') || request()->routeIs('member.home') || request()->is('member')) ? 'active' : '' }}">
                        <a class="nav-link {{ (request()->routeIs('home') || request()->routeIs('member.home') || request()->is('member')) ? 'active' : '' }}" href="{{ $isMemberArea ? route('member.home') : route('home') }}">Home @if(request()->routeIs('home') || request()->routeIs('member.home'))<span class="sr-only">(current)</span>@endif</a>
                    </li>
                    <li class="nav-item {{ (request()->routeIs('kos.index') || request()->routeIs('member.kos.index') || request()->routeIs('search.kos') || request()->routeIs('member.search.kos') || request()->is('kos') || request()->is('member/kos') || request()->is('member/search')) ? 'active' : '' }}">
                        <a class="nav-link {{ (request()->routeIs('kos.index') || request()->routeIs('member.kos.index') || request()->routeIs('search.kos') || request()->routeIs('member.search.kos') || request()->is('kos') || request()->is('member/kos') || request()->is('member/search')) ? 'active' : '' }}" href="{{ $isMemberArea ? route('member.kos.index') : route('kos.index') }}">Cari Kos</a>
                    </li>
                    <li class="nav-item {{ (request()->routeIs('promo') || request()->routeIs('member.promo') || request()->is('member/promo')) ? 'active' : '' }}">
                        <a class="nav-link {{ (request()->routeIs('promo') || request()->routeIs('member.promo') || request()->is('member/promo')) ? 'active' : '' }}" href="{{ $isMemberArea ? route('member.promo') : route('promo') }}">Promo @if(request()->routeIs('promo') || request()->routeIs('member.promo'))<span class="sr-only">(current)</span>@endif</a>
                    </li>
                    @php
                        $isMoreActive = request()->routeIs('artikel', 'member.artikel', 'about', 'member.about', 'contact', 'member.contact') || request()->is('member/artikel', 'member/tentang', 'member/kontak', 'artikel', 'tentang', 'kontak');
                    @endphp
                    <li class="nav-item dropdown {{ $isMoreActive ? 'active' : '' }}">
                        <a class="nav-link dropdown-toggle {{ $isMoreActive ? 'active' : '' }}" href="#" id="moreDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            Lainnya
                        </a>
                        <div class="dropdown-menu" aria-labelledby="moreDropdown">
                            <a class="dropdown-item" href="{{ $isMemberArea ? route('member.artikel') : route('artikel') }}">Artikel</a>
                            <a class="dropdown-item" href="{{ $isMemberArea ? route('member.about') : route('about') }}">Tentang</a>
                            <a class="dropdown-item" href="{{ $isMemberArea ? route('member.contact') : route('contact') }}">Kontak</a>
                        </div>
                    </li>
                </ul>

                @if(!$isMemberArea)
                    @guest
                    <ul class="navbar-nav ml-auto d-none d-md-flex">
                        <li class="nav-item">
                            <button type="button" class="btn btn-primary btn-sm font-weight-bold px-3" data-toggle="modal" data-target="#modalLoginRole" style="border-radius: 6px;">
                                Masuk
                            </button>
                        </li>
                    </ul>
                    @endguest
                @else
                <ul class="navbar-nav ml-auto d-flex flex-row align-items-center">
                    @php
                        $memberUnreadCount = Auth::check() ? Auth::user()->unreadNotifications()->count() : 0;
                        $memberRecentNotifs = Auth::check() ? Auth::user()->notifications()->latest()->take(5)->get() : collect();
                    @endphp
                    <!-- Notification Dropdown -->
                    <li class="nav-item dropdown mr-3">
                        <a class="nav-link position-relative" href="#" id="notificationDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-bell fa-lg text-dark"></i>
                            @if($memberUnreadCount > 0)
                                <span class="badge badge-danger badge-pill position-absolute" style="top: 2px; right: -4px; font-size: 0.65rem; padding: 2px 5px;">{{ $memberUnreadCount > 99 ? '99+' : $memberUnreadCount }}</span>
                            @endif
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow-sm border-0" aria-labelledby="notificationDropdown" style="width: 320px; padding: 0; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                                <h6 class="mb-0 font-weight-bold">Notifikasi @if($memberUnreadCount > 0)<span class="badge badge-danger ml-1">{{ $memberUnreadCount }} baru</span>@endif</h6>
                                <a href="{{ route('member.notifikasi') }}" class="small text-primary font-weight-bold">Lihat Semua</a>
                            </div>
                            <div class="notification-dropdown-list" style="max-height: 280px; overflow-y: auto;">
                                @forelse($memberRecentNotifs as $mn)
                                    <div class="p-3 border-bottom {{ $mn->read_at ? 'bg-white' : 'bg-light' }}">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <strong class="small text-dark">{{ $mn->data['title'] ?? 'Pemberitahuan' }}</strong>
                                            <span class="small text-muted" style="font-size: 0.7rem;">{{ $mn->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="small text-muted mb-0">{{ Str::limit($mn->data['message'] ?? '', 70) }}</p>
                                    </div>
                                @empty
                                    <div class="text-center py-4">
                                        <i class="fa fa-envelope-open-text fa-3x mb-2 text-muted" style="opacity: 0.5;"></i>
                                        <p class="text-muted small mb-0">Belum ada notifikasi.</p>
                                    </div>
                                @endforelse
                            </div>
                            @if($memberUnreadCount > 0)
                            <div class="p-2 border-top bg-light text-center">
                                <form action="{{ route('member.notifikasi.markAllRead') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-link text-primary font-weight-bold p-0">
                                        <i class="fa fa-check-circle mr-1"></i>Tandai semua dibaca
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                    </li>
                    
                    <!-- Profile Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link member-profile-toggle dropdown-toggle p-0" href="#" id="memberProfileDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Menu profil">
                            <img src="{{ asset('assets/svg/logo-profil.png') }}" alt="Profil" class="member-profile__logo" style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%;">
                        </a>
                        <div class="dropdown-menu dropdown-menu-right member-profile-menu shadow-sm border-0 mt-2" aria-labelledby="memberProfileDropdown" style="border-radius: 8px;">
                            <a class="dropdown-item py-2" href="{{ route('member.profile') }}">Profil saya</a>
                            @if(auth()->check() && (auth()->user()->isCustomer() || auth()->user()->role === 'customer'))
                            <a class="dropdown-item py-2" href="{{ route('member.favorites.index') }}">Favorit</a>
                            @endif
                            <a class="dropdown-item py-2" href="{{ route('member.invoice.index') }}">Riwayat Transaksi</a>
                            <a class="dropdown-item py-2" href="{{ route('member.contact') }}">Pusat bantuan</a>
                            <div class="dropdown-divider"></div>
                            <form id="form-logout" action="{{ route('member.logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger py-2">Logout</button>
                            </form>
                        </div>
                    </li>
                </ul>
                @endif

            </div>
            <!--end navbarPrimary-->

        </div>
        <!--end container-->
    </nav>
    <!--end #ts-primary-navigation-->

    @if($isMemberArea)
    <a href="{{ route('member.pesan') }}" class="member-floating-chat" aria-label="Pesan">
        <img src="{{ asset('assets/svg/logo-pesan.png') }}" alt="Logo pesan" class="member-floating-chat__logo">
    </a>
    @endif

</header>

@guest
<!-- MODAL PILIHAN PERAN MASUK (Pencari Kos vs Pemilik Kos) -->
<div class="modal fade" id="modalLoginRole" tabindex="-1" role="dialog" aria-labelledby="modalLoginRoleTitle" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden; background: #ffffff;">
            <div class="modal-header border-0 pb-0 pt-4 px-4 px-md-5 d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="modal-title font-weight-bold text-dark mb-1" id="modalLoginRoleTitle" style="letter-spacing: -0.5px;">
                        Masuk ke PUSATKOS
                    </h4>
                    <p class="text-muted mb-0 small">Pilih peran akun Anda untuk melanjutkan ke formulir masuk</p>
                </div>
                <button type="button" class="close text-muted" data-dismiss="modal" aria-label="Close" style="font-size: 28px; line-height: 1; opacity: 0.6;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 p-md-5 pt-3">
                <div class="row">
                    <!-- Opsi 1: Pencari Kos -->
                    <div class="col-md-6 mb-3 mb-md-0">
                        <a href="{{ route('login', ['role' => 'pencari']) }}" class="card pk-role-choice-card text-decoration-none h-100 p-4 border text-center d-flex flex-column align-items-center justify-content-between">
                            <div class="my-2">
                                <img src="{{ asset('assets/svg/pencari-kos.svg') }}" alt="Pencari Kos" class="pk-role-logo" style="width: 88px; height: 88px; transition: transform 0.25s ease;">
                            </div>
                            <div class="my-2">
                                <h5 class="font-weight-bold text-dark mb-2" style="font-size: 18px;">Pencari Kos</h5>
                                <p class="text-muted small mb-0 px-2" style="line-height: 1.6;">
                                    Cari, survei lokasi, dan sewa kamar kos impian Anda dengan mudah dan aman.
                                </p>
                            </div>
                            <div class="pt-3 w-100 text-center">
                                <span class="font-weight-bold text-dark pk-role-action" style="font-size: 14px;">
                                    Masuk sebagai Pencari <i class="fas fa-arrow-right ml-1"></i>
                                </span>
                            </div>
                        </a>
                    </div>

                    <!-- Opsi 2: Pemilik Kos -->
                    <div class="col-md-6">
                        <a href="{{ route('login', ['role' => 'pemilik']) }}" class="card pk-role-choice-card text-decoration-none h-100 p-4 border text-center d-flex flex-column align-items-center justify-content-between">
                            <div class="my-2">
                                <img src="{{ asset('assets/svg/pemilik-kos.svg') }}" alt="Pemilik Kos" class="pk-role-logo" style="width: 88px; height: 88px; transition: transform 0.25s ease;">
                            </div>
                            <div class="my-2">
                                <h5 class="font-weight-bold text-dark mb-2" style="font-size: 18px;">Pemilik Kos</h5>
                                <p class="text-muted small mb-0 px-2" style="line-height: 1.6;">
                                    Kelola kamar kos, pantau calon penghuni, setujui pesanan, dan kelola tagihan sewa.
                                </p>
                            </div>
                            <div class="pt-3 w-100 text-center">
                                <span class="font-weight-bold text-dark pk-role-action" style="font-size: 14px;">
                                    Masuk sebagai Pemilik <i class="fas fa-arrow-right ml-1"></i>
                                </span>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="text-center mt-4 pt-3 border-top">
                    <p class="mb-0 text-muted small">
                        Belum punya akun? 
                        <a href="{{ route('register', ['role' => 'member']) }}" class="font-weight-bold text-dark mr-2">Daftar Pencari Kos</a>
                        &bull;
                        <a href="{{ route('register', ['role' => 'owner']) }}" class="font-weight-bold text-dark ml-2">Daftar Pemilik Kos</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.pk-role-choice-card {
    border-radius: 14px;
    border: 1.5px solid #e2e8f0 !important;
    background: #ffffff;
    transition: all 0.25s ease;
}
.pk-role-choice-card:hover {
    border-color: #38b6ff !important;
    box-shadow: 0 10px 25px -5px rgba(56, 182, 255, 0.18), 0 6px 12px -4px rgba(56, 182, 255, 0.1) !important;
    transform: translateY(-4px);
}
.pk-role-choice-card:hover .pk-role-action {
    color: #111827 !important;
    text-decoration: underline;
}
.pk-role-choice-card:hover .pk-role-logo {
    transform: scale(1.08);
}
</style>
@endguest
