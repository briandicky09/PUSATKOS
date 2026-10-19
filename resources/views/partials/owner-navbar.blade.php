{{-- Navbar khusus area owner --}}
<header id="ts-header" class="fixed-top">

    <nav id="ts-secondary-navigation" class="navbar p-0">
        <div class="container justify-content-end justify-content-sm-between">
            <div class="navbar-nav d-none d-sm-block">
                <span class="mr-4">
                    <i class="fa fa-briefcase mr-1"></i>
                    Owner Center
                </span>
                <a href="mailto:owner@pusatkos.id">
                    <i class="fa fa-envelope mr-1"></i>
                    owner@pusatkos.id
                </a>
            </div>

            <div class="navbar-nav flex-row align-items-center">
                <span class="nav-link px-3 d-none d-md-inline text-muted">Mode Owner</span>
                <a href="{{ route('home') }}" class="nav-link px-3 border-left">Lihat Halaman Publik</a>
            </div>
        </div>
    </nav>

    <nav id="ts-primary-navigation" class="navbar navbar-expand-md navbar-light">
        <div class="container">
            <a class="navbar-brand" href="{{ route('owner.dashboard') }}">
                <span class="pk-logo"><i class="fa fa-building mr-2"></i>PUSATKOS Owner</span>
            </a>

            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarOwner" aria-controls="navbarOwner" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarOwner">
                <ul class="navbar-nav">
                    <li class="nav-item {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}">
                        <a class="nav-link {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}" href="{{ route('owner.dashboard') }}">Dashboard</a>
                    </li>
                    <li class="nav-item {{ request()->routeIs('owner.bookings.*') ? 'active' : '' }}">
                        <a class="nav-link {{ request()->routeIs('owner.bookings.*') ? 'active' : '' }}" href="{{ route('owner.bookings.index') }}">Pesanan Masuk</a>
                    </li>
                    <li class="nav-item {{ request()->routeIs('owner.surveys.*') ? 'active' : '' }}">
                        <a class="nav-link {{ request()->routeIs('owner.surveys.*') ? 'active' : '' }}" href="{{ route('owner.surveys.index') }}">Survei</a>
                    </li>
                    <li class="nav-item dropdown {{ request()->routeIs('owner.complaints.*', 'owner.extensions.*') ? 'active' : '' }}">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('owner.complaints.*', 'owner.extensions.*') ? 'active' : '' }}" href="#" id="ownerLayananDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            Penghuni
                        </a>
                        <div class="dropdown-menu shadow-sm border-0" aria-labelledby="ownerLayananDropdown">
                            <a class="dropdown-item {{ request()->routeIs('owner.complaints.*') ? 'active' : '' }}" href="{{ route('owner.complaints.index') }}"><i class="fa fa-bullhorn fa-fw mr-2"></i>Komplain Fasilitas</a>
                            <a class="dropdown-item {{ request()->routeIs('owner.extensions.*') ? 'active' : '' }}" href="{{ route('owner.extensions.index') }}"><i class="fa fa-calendar-plus-o fa-fw mr-2"></i>Perpanjangan Sewa</a>
                        </div>
                    </li>
                    <li class="nav-item dropdown {{ request()->routeIs('owner.kos.*') ? 'active' : '' }}">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('owner.kos.*') ? 'active' : '' }}" href="#" id="ownerKosDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            Manajemen Kos
                        </a>
                        <div class="dropdown-menu shadow-sm border-0" aria-labelledby="ownerKosDropdown">
                            <a class="dropdown-item {{ request()->routeIs('owner.kos.my') ? 'active' : '' }}" href="{{ route('owner.kos.my') }}"><i class="fa fa-home fa-fw mr-2"></i>Kos Saya</a>
                            <a class="dropdown-item {{ request()->routeIs('owner.kos.create') ? 'active' : '' }}" href="{{ route('owner.kos.create') }}"><i class="fa fa-plus fa-fw mr-2"></i>Tambah Kos</a>
                            <a class="dropdown-item {{ request()->routeIs('owner.kos.penilaian') ? 'active' : '' }}" href="{{ route('owner.kos.penilaian') }}"><i class="fa fa-star fa-fw mr-2"></i>Penilaian Kos</a>
                        </div>
                    </li>
                    <li class="nav-item {{ request()->routeIs('owner.chat.*') ? 'active' : '' }}">
                        <a class="nav-link {{ request()->routeIs('owner.chat.*') ? 'active' : '' }}" href="{{ route('owner.chat.index') }}">Pesan</a>
                    </li>
                </ul>

                <ul class="navbar-nav ml-auto d-flex flex-row align-items-center">
                    @php
                        $ownerUnreadCount = Auth::check() ? Auth::user()->unreadNotifications()->count() : 0;
                        $ownerRecentNotifs = Auth::check() ? Auth::user()->notifications()->latest()->take(5)->get() : collect();
                    @endphp
                    <!-- Notification Dropdown -->
                    <li class="nav-item dropdown mr-3">
                        <a class="nav-link position-relative" href="#" id="notificationOwnerDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-bell fa-lg text-dark"></i>
                            @if($ownerUnreadCount > 0)
                                <span class="badge badge-danger badge-pill position-absolute" style="top: 2px; right: -4px; font-size: 0.65rem; padding: 2px 5px;">{{ $ownerUnreadCount > 99 ? '99+' : $ownerUnreadCount }}</span>
                            @endif
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow-sm border-0" aria-labelledby="notificationOwnerDropdown" style="width: 320px; padding: 0; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                                <h6 class="mb-0 font-weight-bold">Notifikasi @if($ownerUnreadCount > 0)<span class="badge badge-danger ml-1">{{ $ownerUnreadCount }} baru</span>@endif</h6>
                                <a href="{{ route('owner.notifikasi') }}" class="small text-primary font-weight-bold">Lihat Semua</a>
                            </div>
                            <div class="notification-dropdown-list" style="max-height: 280px; overflow-y: auto;">
                                @forelse($ownerRecentNotifs as $rn)
                                    <div class="p-3 border-bottom {{ $rn->read_at ? 'bg-white' : 'bg-light' }}">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <strong class="small text-dark">{{ $rn->data['title'] ?? 'Pemberitahuan' }}</strong>
                                            <span class="small text-muted" style="font-size: 0.7rem;">{{ $rn->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="small text-muted mb-0">{{ Str::limit($rn->data['message'] ?? '', 70) }}</p>
                                    </div>
                                @empty
                                    <div class="text-center py-4">
                                        <i class="fa fa-envelope-open-text fa-3x mb-2 text-muted" style="opacity: 0.5;"></i>
                                        <p class="text-muted small mb-0">Belum ada notifikasi.</p>
                                    </div>
                                @endforelse
                            </div>
                            @if($ownerUnreadCount > 0)
                            <div class="p-2 border-top bg-light text-center">
                                <form action="{{ route('owner.notifikasi.markAllRead') }}" method="POST">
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
                        <a class="nav-link member-profile-toggle dropdown-toggle p-0" href="#" id="ownerProfileDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Menu profil">
                            <img src="{{ asset('assets/svg/logo-profil.png') }}" alt="Profil" class="member-profile__logo" style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%;">
                        </a>
                        <div class="dropdown-menu dropdown-menu-right member-profile-menu shadow-sm border-0 mt-2" aria-labelledby="ownerProfileDropdown" style="border-radius: 8px;">
                            <a class="dropdown-item py-2" href="{{ route('owner.dashboard') }}">Profil saya</a>
                            <a class="dropdown-item py-2" href="{{ route('owner.statistik') }}">Laporan Statistik</a>
                            <a class="dropdown-item py-2" href="{{ route('contact') }}">Pusat bantuan</a>
                            <div class="dropdown-divider"></div>
                            <form id="owner-form-logout" action="{{ route('owner.logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger py-2">Logout</button>
                            </form>
                        </div>
                    </li>
                </ul>

            </div>
        </div>
    </nav>
</header>
