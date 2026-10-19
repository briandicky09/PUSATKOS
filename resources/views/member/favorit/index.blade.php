@extends('layouts.app')

@section('title', 'Kos Favorit Saya - PUSATKOS')

@push('styles')
<style>
    .pk-fav-card {
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        background: #ffffff;
    }
    .pk-fav-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.12);
        border-color: #cbd5e1;
    }
    .pk-fav-img-wrapper {
        position: relative;
        height: 200px;
        background-color: #f1f5f9;
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }
    .pk-fav-remove-btn {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 36px;
        height: 36px;
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(4px);
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        z-index: 5;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    }
    .pk-fav-remove-btn:hover {
        background: #ffffff;
        transform: scale(1.1);
        box-shadow: 0 4px 10px rgba(220, 53, 69, 0.25);
    }
    .pk-type-badge {
        position: absolute;
        bottom: 12px;
        left: 12px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 4px 10px;
        border-radius: 6px;
    }
    .pk-type-badge--putra {
        background-color: #0d6efd;
        color: #ffffff;
    }
    .pk-type-badge--putri {
        background-color: #e83e8c;
        color: #ffffff;
    }
    .pk-type-badge--campur {
        background-color: #6f42c1;
        color: #ffffff;
    }
    .pk-fav-empty-state {
        background: #ffffff;
        border: 2px dashed #cbd5e1;
        border-radius: 16px;
        padding: 60px 24px;
        text-align: center;
    }
    .pk-empty-icon-circle {
        width: 88px;
        height: 88px;
        background: #fee2e2;
        color: #dc3545;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
    }
</style>
@endpush

@section('content')
<div class="ts-page-wrapper ts-has-bokeh-bg" id="page-top">

    @include('partials.navbar')

    @include('partials.alert')

    <main id="ts-main">

        <!--BREADCRUMB
        =========================================================================================================-->
        <section id="breadcrumb">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('member.home') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Kos Favorit Saya</li>
                    </ol>
                </nav>
            </div>
        </section>

        <!--PAGE TITLE
        =========================================================================================================-->
        <section id="page-title">
            <div class="container">
                <div class="d-block d-sm-flex justify-content-between align-items-center">
                    <div class="ts-title mb-0">
                        <h1>Kos Favorit Saya</h1>
                        <h5 class="ts-opacity__90">
                            <i class="fa fa-heart text-danger mr-2"></i>
                            Daftar kos impian yang telah Anda simpan
                        </h5>
                    </div>
                    @if($totalFavorites > 0)
                    <div class="mt-3 mt-sm-0">
                        <span class="badge badge-light border shadow-sm px-3 py-2 font-weight-bold" style="font-size: 14px; border-radius: 20px;">
                            <i class="fa fa-heart text-danger mr-1"></i> {{ $totalFavorites }} Kos Tersimpan
                        </span>
                    </div>
                    @endif
                </div>
            </div>
        </section>

        <!--CONTENT
        =========================================================================================================-->
        <section id="content" class="pb-5">
            <div class="container">

                @if($favoriteKos->isNotEmpty())
                    <div class="row">
                        @foreach($favoriteKos as $kos)
                            @php
                                $typeLower = strtolower($kos->type ?? 'campur');
                                $typeClass = 'pk-type-badge--campur';
                                if (str_contains($typeLower, 'putra')) {
                                    $typeClass = 'pk-type-badge--putra';
                                } elseif (str_contains($typeLower, 'putri')) {
                                    $typeClass = 'pk-type-badge--putri';
                                }
                                $kosUrl = route('member.kos.show', $kos->slug);
                            @endphp
                            <div class="col-sm-6 col-lg-4 mb-4">
                                <div class="card pk-fav-card h-100">
                                    <!-- Image Thumbnail & Badges -->
                                    <div class="pk-fav-img-wrapper" style="background-image: url('{{ asset($kos->thumbnail) }}');">
                                        <!-- Remove Favorite Button -->
                                        <form action="{{ route('member.favorites.destroy', $kos->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kos ini dari daftar favorit Anda?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="pk-fav-remove-btn text-danger p-0 border-0" data-toggle="tooltip" data-placement="left" title="Hapus dari favorit" aria-label="Hapus dari favorit">
                                                <i class="fas fa-heart text-danger"></i>
                                            </button>
                                        </form>

                                        <!-- Type Badge -->
                                        <span class="pk-type-badge {{ $typeClass }}">
                                            {{ $kos->type ?? 'Kos' }}
                                        </span>
                                    </div>

                                    <!-- Card Body -->
                                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="text-primary font-weight-bold" style="font-size: 16px;">
                                                    Rp {{ number_format($kos->price, 0, ',', '.') }}<span class="text-muted small font-weight-normal">/bulan</span>
                                                </span>
                                                @if($kos->rating > 0)
                                                <span class="small font-weight-bold text-dark">
                                                    <i class="fa fa-star text-warning mr-1"></i>{{ number_format($kos->rating, 1) }}
                                                </span>
                                                @endif
                                            </div>

                                            <h5 class="card-title font-weight-bold mb-1 text-truncate" title="{{ $kos->title }}">
                                                <a href="{{ $kosUrl }}" class="text-dark text-decoration-none">
                                                    {{ $kos->title }}
                                                </a>
                                            </h5>

                                            <p class="text-muted small mb-2 text-truncate">
                                                <i class="fa fa-map-marker-alt text-muted mr-1"></i>
                                                {{ $kos->city }}
                                                @if($kos->address)
                                                    &bull; {{ Str::limit($kos->address, 30) }}
                                                @endif
                                            </p>

                                            <div class="ts-description-lists py-2 border-top border-bottom small mb-3">
                                                <dl class="mb-0 mr-3">
                                                    <dt class="text-muted">Kamar</dt>
                                                    <dd class="font-weight-bold mb-0">Sisa {{ $kos->available_rooms }}</dd>
                                                </dl>
                                                <dl class="mb-0 mr-3">
                                                    <dt class="text-muted">Tipe</dt>
                                                    <dd class="font-weight-bold mb-0">{{ $kos->type }}</dd>
                                                </dl>
                                                <dl class="mb-0">
                                                    <dt class="text-muted">Status</dt>
                                                    <dd class="text-success font-weight-bold mb-0">Tersedia</dd>
                                                </dl>
                                            </div>
                                        </div>

                                        <!-- Card Action -->
                                        <div>
                                            <a href="{{ $kosUrl }}" class="btn btn-outline-primary btn-block btn-sm font-weight-bold py-2" style="border-radius: 6px;">
                                                Lihat Detail Kos <i class="fas fa-arrow-right ml-1"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    @if($favoriteKos->hasPages())
                    <div class="d-flex justify-content-center mt-4">
                        {{ $favoriteKos->links() }}
                    </div>
                    @endif

                @else
                    <!-- EMPTY STATE -->
                    <div class="pk-fav-empty-state my-4">
                        <div class="pk-empty-icon-circle shadow-sm">
                            <i class="fas fa-heart fa-3x"></i>
                        </div>
                        <h3 class="font-weight-bold text-dark mb-2">Belum Ada Kos Favorit</h3>
                        <p class="text-muted mb-4 mx-auto" style="max-width: 520px; line-height: 1.6;">
                            Anda belum menandai kos mana pun sebagai favorit. Jelajahi pilihan kos terbaik di PUSATKOS dan klik ikon hati pada kos yang Anda sukai untuk menyimpannya di sini.
                        </p>
                        <a href="{{ route('member.kos.index') }}" class="btn btn-primary font-weight-bold px-4 py-2 shadow-sm" style="border-radius: 8px;">
                            <i class="fa fa-search mr-2"></i>Jelajahi Kos Sekarang
                        </a>
                    </div>
                @endif

            </div>
        </section>

    </main>

    @include('partials.footer')

</div>
@endsection
