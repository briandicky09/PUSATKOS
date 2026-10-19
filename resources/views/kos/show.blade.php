@extends('layouts.app')

@section('title', $kos['title'] . ' - PUSATKOS')

@section('content')
@php
    $isMember = auth()->check() && (auth()->user()->isCustomer() || auth()->user()->role === 'customer');
    $isMemberArea = request()->is('member*') || $isMember;
@endphp
<div class="ts-page-wrapper ts-has-bokeh-bg" id="page-top">

    @include('partials.navbar')

    @include('partials.alert')

    @if($isAdminPreview ?? false)
        <div class="alert alert-warning border-0 rounded-0 mb-0 py-3 text-center" style="background-color: #fff3cd; color: #856404; z-index: 100;">
            <div class="container d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <i class="fa fa-shield-alt mr-2 text-warning"></i>
                    <strong>Pratinjau Moderasi Admin</strong> &mdash; Status Listing: 
                    <span class="badge badge-{{ ($kos['status'] ?? '') === 'active' ? 'success' : 'secondary' }} text-uppercase">{{ $kos['status'] ?? 'inactive' }}</span>
                    (Verifikasi: <span class="badge badge-{{ ($kos['verification_status'] ?? '') === 'verified' ? 'success' : (($kos['verification_status'] ?? '') === 'pending' ? 'warning' : 'danger') }} text-uppercase">{{ $kos['verification_status'] ?? 'pending' }}</span>)
                </div>
                <div class="mt-2 mt-md-0">
                    <a href="{{ route('admin.moderasi') }}" class="btn btn-sm btn-outline-dark">
                        <i class="fa fa-arrow-left mr-1"></i> Kembali ke Antrean Moderasi
                    </a>
                </div>
            </div>
        </div>
    @endif

    <main id="ts-main">

        <!--BREADCRUMB
        =========================================================================================================-->
        <section id="breadcrumb" class="pb-2">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        @if($isAdminPreview ?? false)
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.moderasi') }}">Moderasi</a></li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ $isMemberArea ? route('member.home') : route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ $isMemberArea ? route('member.kos.index') : route('kos.index') }}">Cari Kos</a></li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">{{ $kos['title'] }}</li>
                    </ol>
                </nav>
            </div>
        </section>

        <!--GALLERY CAROUSEL (Pertahankan layout gambar)
        =========================================================================================================-->
        <section id="gallery-carousel">

            <div class="owl-carousel ts-gallery-carousel ts-gallery-carousel__multi" data-owl-dots="1"
                data-owl-items="3" data-owl-center="1" data-owl-loop="1">

                @php
                    $galleryImages = [];
                    if (isset($kos->photos) && $kos->photos->isNotEmpty()) {
                        foreach ($kos->photos as $photo) {
                            $galleryImages[] = $photo->url;
                        }
                    } elseif (!empty($kos['gallery'])) {
                        foreach ($kos['gallery'] as $img) {
                            $galleryImages[] = asset($img);
                        }
                    } else {
                        $galleryImages = [
                            asset($kos['thumbnail'] ?? 'assets/img/img-detail-01.jpg'),
                            asset('assets/img/img-detail-02.jpg'),
                            asset('assets/img/img-detail-05.jpg'),
                            asset('assets/img/img-detail-04.jpg'),
                            asset('assets/img/img-detail-03.jpg'),
                        ];
                    }
                @endphp

                @foreach($galleryImages as $image)
                <!--Slide-->
                <div class="slide">
                    <div class="ts-image" data-bg-image="{{ $image }}">
                        <a href="{{ $image }}" class="ts-zoom popup-image"><i class="fa fa-search-plus"></i>Zoom</a>
                    </div>
                </div>
                @endforeach

            </div>

        </section>

        <!--CONTENT (Nama kos berada di bawah gambar album - Layout referensi)
        =========================================================================================================-->
        <section id="content" class="pt-4">
            <div class="container">
                <div class="row">

                    <!--LEFT SIDE: MAIN CONTENT (Title, Badges, Quick Info, Description, Amenities, Map, Reviews)
                    =============================================================================================-->
                    <div class="col-md-7 col-lg-8">

                        <!--NAMA KOS & BADGES (Di bawah gambar album sesuai referensi)-->
                        <div id="page-title" class="mb-4">
                            <div class="mb-2">
                                <span class="badge badge-primary px-3 py-1 font-weight-normal" style="border-radius: 4px;">
                                    <i class="fa fa-check-circle mr-1"></i>PUSATKOS Verified
                                </span>
                            </div>

                            <h1 class="font-weight-bold text-dark mb-2" style="font-size: 2rem; line-height: 1.3;">
                                {{ $kos['title'] }}
                            </h1>

                            <div class="d-flex flex-wrap align-items-center text-muted" style="gap: 10px; font-size: 0.95rem;">
                                <span class="badge badge-light border text-dark px-2 py-1 font-weight-normal" style="border-radius: 4px;">
                                    Kos {{ $kos['type'] ?? 'Campur' }}
                                </span>
                                <span>&bull;</span>
                                <span>
                                    <i class="fa fa-map-marker-alt text-primary mr-1"></i>
                                    {{ $kos['address'] ?? $kos['city'] }}
                                </span>
                                @if(!empty($kos['rating']))
                                    <span>&bull;</span>
                                    <span>
                                        <i class="fa fa-star text-warning mr-1"></i>
                                        <strong>{{ number_format($kos['rating'], 1) }}</strong> ({{ $kos['review_count'] ?? 0 }} ulasan)
                                    </span>
                                @endif
                                <span class="badge badge-{{ ($kos['status'] ?? 'active') === 'active' ? 'success' : 'secondary' }} ml-auto py-1 px-2" style="border-radius: 4px;">
                                    {{ ($kos['status'] ?? 'active') === 'active' ? 'Tersedia' : 'Penuh' }}
                                </span>
                            </div>
                        </div>

                        <hr class="mb-4">

                        <!--QUICK INFO
                        =========================================================================================-->
                        <section id="quick-info">
                            <h3>Info Singkat</h3>

                            <!--Quick Info-->
                            <div class="ts-quick-info ts-box">

                                <!--Row-->
                                <div class="row no-gutters">

                                    <!--Bathrooms-->
                                    <div class="col-sm-3">
                                        <div class="ts-quick-info__item"
                                            data-bg-image="{{ asset('assets/img/icon-quick-info-shower.png') }}">
                                            <h6>K. Mandi</h6>
                                            <figure>{{ $kos['bathrooms'] ?? '1' }}</figure>
                                        </div>
                                    </div>

                                    <!--Bedrooms-->
                                    <div class="col-sm-3">
                                        <div class="ts-quick-info__item"
                                            data-bg-image="{{ asset('assets/img/icon-quick-info-bed.png') }}">
                                            <h6>Kamar Tidur</h6>
                                            <figure>{{ $kos['bedrooms'] ?? '1' }}</figure>
                                        </div>
                                    </div>

                                    <!--Area-->
                                    <div class="col-sm-3">
                                        <div class="ts-quick-info__item"
                                            data-bg-image="{{ asset('assets/img/icon-quick-info-area.png') }}">
                                            <h6>Luas</h6>
                                            <figure>{{ $kos['area'] ?? '-' }}m<sup>2</sup></figure>
                                        </div>
                                    </div>

                                    <!--Garages-->
                                    <div class="col-sm-3">
                                        <div class="ts-quick-info__item"
                                            data-bg-image="{{ asset('assets/img/icon-quick-info-garages.png') }}">
                                            <h6>Parkir</h6>
                                            <figure>{{ $kos['garages'] ?? '-' }}</figure>
                                        </div>
                                    </div>

                                </div>
                                <!--end row-->

                            </div>
                            <!--end ts-quick-info-->

                        </section>

                        <!--DESCRIPTION
                        =========================================================================================-->
                        <section id="description">

                            <h3>Deskripsi</h3>

                            <p>{{ $kos['description'] ?? 'Deskripsi belum tersedia.' }}</p>

                        </section>

                        @if(!empty($kos['features']))
                        <!--FEATURES
                        =========================================================================================-->
                        <section id="features">

                            <h3>Fasilitas Utama</h3>

                            <ul class="list-unstyled ts-list-icons ts-column-count-4 ts-column-count-sm-2 ts-column-count-md-2">
                                @foreach($kos['features'] as $feature)
                                <li>
                                    <i class="fa {{ $feature['icon'] }}"></i>
                                    {{ $feature['name'] }}
                                </li>
                                @endforeach
                            </ul>

                        </section>
                        @endif

                        <!--AMENITIES
                        =========================================================================================-->
                        <section id="amenities">

                            <h3>Fasilitas Kos</h3>

                            @if(isset($kos->facilities) && $kos->facilities->isNotEmpty())
                                <div class="d-flex flex-wrap mb-4">
                                    @foreach($kos->facilities as $facility)
                                        <span class="badge badge-light border text-dark mr-2 mb-2 p-2" style="font-size: 0.9rem; font-weight: 500;">
                                            <i class="fa fa-check-circle text-primary mr-1"></i>{{ $facility->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @elseif(!empty($kos['facilities']))
                                <ul class="ts-list-colored-bullets ts-text-color-light ts-column-count-3 ts-column-count-md-2">
                                    @foreach($kos['facilities'] as $facility)
                                        <li>{{ is_object($facility) ? $facility->name : $facility }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-muted">Belum ada fasilitas yang ditambahkan.</p>
                            @endif

                        </section>

                        <!--MAP PLACEHOLDER
                        =========================================================================================-->
                        <section id="map-location">

                            <h3>Peta Lokasi</h3>

                            <div class="ts-box text-center py-5" style="background-color: #f5f7f9;">
                                <i class="fa fa-map-marked-alt fa-3x text-muted mb-3"></i>
                                <p class="text-muted mb-0">Peta lokasi akan segera tersedia.</p>
                                <p class="text-muted mb-0"><small>{{ $kos['address'] ?? $kos['city'] }}</small></p>
                            </div>

                        </section>

                        <!--REVIEWS
                        =============================================================================================-->
                        <section id="reviews" class="pk-reviews mt-4">
                            <hr class="mb-4">

                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                                <div>
                                    <h3 class="mb-1">Ulasan Penghuni</h3>
                                    <p class="text-muted mb-0">Pengalaman penghuni di {{ $kos['title'] }}</p>
                                </div>
                                <div class="pk-reviews__summary">
                                    <i class="fa fa-star"></i>
                                    <strong>{{ number_format($kos['rating'] ?? 0, 1) }}</strong>
                                    <span>({{ $kos['review_count'] ?? 0 }} ulasan)</span>
                                </div>
                            </div>

                            <div class="ts-box pk-reviews__breakdown mb-4">
                                <div class="row">
                                    @foreach($kos['rating_breakdown'] ?? [] as $rating)
                                    <div class="col-md-6 mb-3 mb-md-2">
                                        <div class="pk-review-score">
                                            <span>{{ $rating['label'] }}</span>
                                            <span class="pk-review-score__stars" aria-label="Rating {{ $rating['score'] }} dari 5">
                                                @for($star = 1; $star <= 5; $star++)
                                                    <i class="fa fa-star{{ $star <= round($rating['score']) ? '' : '-o' }}"></i>
                                                @endfor
                                            </span>
                                            <strong>{{ number_format($rating['score'], 1) }}</strong>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>

                            @php
                                $reviewItems = $kos->reviews ?? $kos['reviews'] ?? collect();
                            @endphp
                            @forelse($reviewItems as $review)
                            <article class="pk-review-item mb-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="d-flex align-items-center">
                                        <div class="pk-review-item__avatar"><i class="fa fa-user"></i></div>
                                        <div>
                                            <h5 class="mb-1">{{ is_object($review) ? ($review->user->name ?? 'Penyewa Terverifikasi') : ($review['name'] ?? 'Penyewa Terverifikasi') }}</h5>
                                            <small class="text-muted">{{ is_object($review) ? ($review->created_at ? $review->created_at->format('d M Y') : '') : ($review['date'] ?? '') }}</small>
                                        </div>
                                    </div>
                                    <span class="pk-review-item__score">
                                        <i class="fa fa-star text-warning"></i> {{ number_format(is_object($review) ? ($review->rating ?? 0) : ($review['score'] ?? 0), 1) }}
                                    </span>
                                </div>
                                <p class="mb-0 mt-3">{{ is_object($review) ? $review->comment : ($review['comment'] ?? '') }}</p>

                                @if(!empty(is_object($review) ? $review->reply : ($review['reply'] ?? null)))
                                <div class="pk-review-item__reply mt-2">
                                    <strong>Balasan dari Pemilik Kos</strong>
                                    <p class="mb-0 mt-1">{{ is_object($review) ? $review->reply : $review['reply'] }}</p>
                                </div>
                                @endif
                            </article>
                            @empty
                            <div class="text-center py-4 bg-light rounded text-muted">
                                <i class="fa fa-comment-slash fa-2x mb-2 text-muted"></i>
                                <p class="mb-0 font-weight-bold">Belum ada ulasan untuk kos ini.</p>
                                <small>Ulasan terverifikasi akan muncul setelah penyewa menyelesaikan masa sewa.</small>
                            </div>
                            @endforelse
                        </section>

                    </div>
                    <!--end col-md-7 col-lg-8-->

                    <!--RIGHT SIDE: SIDEBAR (Card Sewa/Booking, Details, Hubungi Pemilik, Lokasi, Actions)
                    =============================================================================================-->
                    <div class="col-md-5 col-lg-4">

                        <!--STICKY BOOKING CARD (Sesuai Referensi Gambar 2)-->
                        <div class="ts-box ts-shadow__sm mb-4" style="position: sticky; top: 100px; z-index: 10; border-radius: 8px;">
                            <div class="p-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-danger small font-weight-bold">
                                        <i class="fa fa-bolt mr-1"></i>Harga Sewa
                                    </span>
                                    <span class="badge badge-light border text-muted small">Per Bulan</span>
                                </div>

                                <div class="d-flex align-items-baseline mb-3">
                                    <h2 class="text-primary font-weight-bold mb-0">
                                        Rp {{ number_format($kos['price'], 0, ',', '.') }}
                                    </h2>
                                    <span class="text-muted ml-2">/bln</span>
                                </div>

                                <hr class="my-3">

                                <div class="d-flex flex-column" style="gap: 10px;">
                                    @if($isAdminPreview ?? false)
                                        <button class="btn btn-secondary btn-block btn-lg font-weight-bold py-3 shadow-sm" disabled title="Pemesanan dinonaktifkan dalam mode pratinjau moderasi admin">
                                            <i class="fa fa-eye mr-2"></i>Mode Pratinjau Moderasi
                                        </button>
                                    @else
                                        <a href="{{ route('member.booking.create', $kos['slug']) }}"
                                            class="btn btn-primary btn-block btn-lg font-weight-bold py-3 shadow-sm">
                                            <i class="fa fa-calendar-check mr-2"></i>Ajukan Sewa
                                        </a>
                                    @endif

                                    <a href="{{ auth()->check() ? route('member.chat.start', $kos['slug']) : route('login') }}"
                                        class="btn btn-outline-primary btn-block py-2 font-weight-bold">
                                        <i class="fa fa-comments mr-2"></i>Chat Pemilik
                                    </a>

                                    <button type="button" class="btn btn-outline-info btn-block py-2 font-weight-bold" data-toggle="modal" data-target="#surveyModal">
                                        <i class="fa fa-calendar-alt mr-2"></i>Ajukan Survey Kos
                                    </button>

                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $kos['owner_phone'] ?? '6280286216730') }}?text=Halo, saya tertarik dengan {{ urlencode($kos['title']) }}"
                                        target="_blank" class="btn btn-outline-success btn-block py-2 font-weight-bold">
                                        <i class="fab fa-whatsapp mr-2"></i>WhatsApp Pemilik
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!--DETAILS
                        =========================================================================================-->
                        <section>
                            <h3>Details</h3>
                            <div class="ts-box">

                                <dl class="ts-description-list__line mb-0">

                                    <dt>Kategori:</dt>
                                    <dd>Kos {{ $kos['type'] ?? '-' }}</dd>

                                    <dt>Status:</dt>
                                    <dd>{{ $kos['status'] ?? 'Tersedia' }}</dd>

                                    <dt>Luas:</dt>
                                    <dd>{{ $kos['area'] ?? '-' }} m<sup>2</sup></dd>

                                    <dt>Kamar:</dt>
                                    <dd>{{ $kos['rooms'] ?? '-' }}</dd>

                                    <dt>K. Mandi:</dt>
                                    <dd>{{ $kos['bathrooms'] ?? '-' }}</dd>

                                    <dt>Tempat Tidur:</dt>
                                    <dd>{{ $kos['bedrooms'] ?? '-' }}</dd>

                                    <dt>Parkir:</dt>
                                    <dd>{{ $kos['garages'] ?? '-' }}</dd>

                                </dl>

                            </div>
                        </section>

                        <!--CONTACT THE AGENT
                        =========================================================================================-->
                        <section class="contact-the-agent">
                            <h3>Hubungi Pemilik</h3>

                            <div class="ts-box">

                                <!--Agent Image & Phone-->
                                <div class="ts-center__vertical mb-4">

                                    <!--Image-->
                                    <a href="#" class="ts-circle p-5 mr-4 ts-shadow__sm"
                                        data-bg-image="{{ asset($kos['owner_photo'] ?? 'assets/img/img-person-05.jpg') }}"></a>

                                    <!--Phone contact-->
                                    <figure class="mb-0">
                                        <h5 class="mb-0">{{ $kos['owner_name'] ?? 'Pemilik Kos' }}</h5>
                                        <p class="mb-0">
                                            <i class="fa fa-phone-square ts-opacity__50 mr-2"></i>
                                            {{ $kos['owner_phone'] ?? '-' }}
                                        </p>
                                    </figure>
                                </div>

                                <!--Agent contact form-->
                                <form id="form-agent" class="ts-form">

                                    <!--Name-->
                                    <div class="form-group">
                                        <input type="text" class="form-control" id="name" name="name"
                                            placeholder="Nama Anda">
                                    </div>

                                    <!--Email-->
                                    <div class="form-group">
                                        <input type="email" class="form-control" id="email" name="email"
                                            placeholder="Email Anda">
                                    </div>

                                    <!--Message-->
                                    <div class="form-group">
                                        <textarea class="form-control" id="form-contact-message" rows="3" name="message"
                                            placeholder="Halo, saya ingin bertanya tentang {{ $kos['title'] }}"></textarea>
                                    </div>

                                    <!--Submit button-->
                                    <div class="form-group clearfix mb-0">
                                        <button type="button" class="btn btn-primary float-right"
                                            id="form-contact-submit" onclick="alert('Fitur hubungi pemilik akan segera tersedia.')">
                                            <i class="fa fa-envelope mr-2"></i>Kirim Pesan
                                        </button>
                                    </div>

                                </form>

                            </div>
                        </section>

                        <!--LOCATION
                        =============================================================================================-->
                        <section id="location">
                            <h3>Lokasi</h3>

                            <div class="ts-box">

                                <dl class="ts-description-list__line mb-0">

                                    <dt><i class="fa fa-map-marker ts-opacity__30 mr-2"></i>Alamat:</dt>
                                    <dd class="border-bottom pb-2">{{ $kos['address'] ?? $kos['city'] }}</dd>

                                    <dt><i class="fa fa-phone-square ts-opacity__30 mr-2"></i>Telepon:</dt>
                                    <dd class="border-bottom pb-2">{{ $kos['owner_phone'] ?? '-' }}</dd>

                                    <dt><i class="fa fa-envelope ts-opacity__30 mr-2"></i>Email:</dt>
                                    <dd class="border-bottom pb-2"><a href="mailto:{{ $kos['owner_email'] ?? 'hello@pusatkos.id' }}">{{ $kos['owner_email'] ?? 'hello@pusatkos.id' }}</a></dd>

                                    <dt><i class="fa fa-globe ts-opacity__30 mr-2"></i>Website:</dt>
                                    <dd><a href="{{ $isMemberArea ? route('member.home') : route('home') }}">pusatkos.id</a></dd>

                                </dl>

                            </div>

                        </section>

                        <!--ACTIONS
                        =============================================================================================-->
                        <section id="actions">

                            <div class="d-flex justify-content-between">

                                @php
                                    $isFavorited = auth()->check() && auth()->user()->hasFavorited($kos);
                                @endphp
                                <button type="button" class="btn btn-light mr-2 w-100" id="btnFavoriteKos" data-toggle="tooltip"
                                    data-placement="top" title="{{ $isFavorited ? 'Hapus dari favorit' : 'Tambah ke favorit' }}" onclick="toggleFavorite()">
                                    <i class="{{ $isFavorited ? 'fas fa-heart text-danger' : 'far fa-heart' }}" id="favHeartIcon"></i>
                                </button>

                                <button type="button" class="btn btn-light mr-2 w-100" data-toggle="tooltip"
                                    data-placement="top" title="Cetak Brosur Kos" onclick="window.print()">
                                    <i class="fa fa-print"></i>
                                </button>

                                <button type="button" class="btn btn-light mr-2 w-100" data-toggle="tooltip"
                                    data-placement="top" title="Bandingkan Kos Serupa" onclick="compareKos()">
                                    <i class="fa fa-exchange-alt"></i>
                                </button>

                                <button type="button" class="btn btn-light w-100" data-toggle="tooltip" data-placement="top"
                                    title="Bagikan Kos" onclick="shareKos()">
                                    <i class="fa fa-share-alt"></i>
                                </button>

                            </div>

                            <div id="favoriteAlertBox" class="mt-2" style="display: none;"></div>

                        </section>

                    </div>
                    <!--end col-md-5 col-lg-4-->

                </div>
                <!--end row-->
            </div>
            <!--end container-->
        </section>

        <!--SIMILAR PROPERTIES
        =============================================================================================================-->
        @if(!empty($similarKos) && count($similarKos) > 0)
        <section id="similar-properties" class="py-5 bg-white border-top">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="mb-0">Kos Serupa</h3>
                    <span class="text-muted pk-similar-count">{{ count($similarKos) }} pilihan</span>
                </div>

                <div class="row">
                    @foreach($similarKos as $similar)
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card ts-item ts-card pk-similar-card h-100">
                            @if($loop->first)
                            <div class="ts-ribbon"><i class="fa fa-thumbs-up"></i></div>
                            @endif

                            <!--Card Image-->
                            <a href="{{ $isMemberArea ? route('member.kos.show', $similar['slug']) : route('kos.show', $similar['slug']) }}" class="card-img ts-item__image"
                                data-bg-image="{{ asset($similar['thumbnail']) }}" style="height: 180px; background-size: cover; background-position: center;"></a>

                            <!--Card Body-->
                            <div class="card-body ts-item__body p-3">
                                <figure class="ts-item__info mb-2">
                                    <h5 class="mb-1"><a href="{{ $isMemberArea ? route('member.kos.show', $similar['slug']) : route('kos.show', $similar['slug']) }}">{{ $similar['title'] }}</a></h5>
                                    <aside class="text-muted small">
                                        <i class="fa fa-map-marker-alt mr-1 text-primary"></i>
                                        {{ $similar['city'] }}
                                    </aside>
                                </figure>

                                <div class="text-primary font-weight-bold mb-2">Rp {{ number_format($similar['price'], 0, ',', '.') }} <small class="text-muted">/bln</small></div>

                                <div class="d-flex justify-content-between text-muted small border-top pt-2">
                                    <span><i class="fa fa-ruler-combined mr-1"></i>{{ $similar['area'] ?? '12' }}m²</span>
                                    <span><i class="fa fa-bed mr-1"></i>{{ $similar['bedrooms'] ?? '1' }} Kamar</span>
                                    <span><i class="fa fa-bath mr-1"></i>{{ $similar['bathrooms'] ?? '1' }} KM</span>
                                </div>
                            </div>

                            <!--Card Footer-->
                            <a href="{{ $isMemberArea ? route('member.kos.show', $similar['slug']) : route('kos.show', $similar['slug']) }}" class="card-footer ts-item__footer text-center py-2 bg-light">
                                <span class="ts-btn-arrow font-weight-bold">Lihat Detail</span>
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>
        @endif

    </main>
    <!--end #ts-main-->

    @include('partials.footer')

</div>
<!--end page-->

<!-- Modal Ajukan Survey -->
<div class="modal fade" id="surveyModal" tabindex="-1" role="dialog" aria-labelledby="surveyModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        @auth
            <form action="{{ route('member.survey.store', $kos['slug']) }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="surveyModalLabel">Ajukan Jadwal Survey Kos</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">Pilih tanggal dan waktu kunjungan untuk melihat langsung kamar kos sebelum memutuskan menyewa.</p>
                    <div class="form-group">
                        <label class="font-weight-bold small">Tanggal Kunjungan <span class="text-danger">*</span></label>
                        <input type="date" name="survey_date" class="form-control" min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Waktu Kunjungan <span class="text-danger">*</span></label>
                        <select name="survey_time" class="form-control" required>
                            <option value="09:00 - 11:00">Pagi (09:00 - 11:00 WIB)</option>
                            <option value="13:00 - 15:00" selected>Siang (13:00 - 15:00 WIB)</option>
                            <option value="16:00 - 18:00">Sore (16:00 - 18:00 WIB)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Tipe Survey <span class="text-danger">*</span></label>
                        <select name="survey_type" class="form-control" required>
                            <option value="offline" selected>Survey Langsung (Datang ke Lokasi)</option>
                            <option value="online">Survey Virtual (Video Call WhatsApp)</option>
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Catatan Tambahan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Contoh: Datang bersama orang tua"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Kirim Pengajuan Survey</button>
                </div>
            </form>
        @else
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Masuk untuk Mengajukan Survey</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center py-4">
                    <i class="fa fa-user-lock fa-3x mb-3 text-primary"></i>
                    <p class="mb-3">Silakan login atau daftar akun terlebih dahulu untuk menjadwalkan survey kos bersama pemilik.</p>
                    <a href="{{ route('login') }}" class="btn btn-primary px-4 font-weight-bold">Login Sekarang</a>
                </div>
            </div>
        @endauth
    </div>
</div>

<style>
@media print {
    #ts-header, #ts-secondary-navigation, #actions, .pk-no-print, #surveyModal, #ts-footer, .breadcrumb {
        display: none !important;
    }
    body, #ts-main {
        background: #fff !important;
    }
}
</style>

<script>
function shareKos() {
    const title = "{{ addslashes($kos['title'] ?? '') }}";
    const text = "Lihat rekomendasi kos " + title + " di PUSATKOS:";
    const url = window.location.href;

    if (navigator.share) {
        navigator.share({
            title: title,
            text: text,
            url: url
        }).catch((err) => console.log('Share dibatalkan', err));
    } else if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            alert('Tautan kos berhasil disalin ke clipboard!');
        }).catch(() => {
            prompt('Salin tautan kos berikut:', url);
        });
    } else {
        prompt('Salin tautan kos berikut:', url);
    }
}

let favoriteLoading = false;

function toggleFavorite() {
    @guest
        window.location.href = "{{ route('login') }}";
        return;
    @endguest

    @auth
        @if(!auth()->user()->isCustomer() && auth()->user()->role !== 'customer')
            showFavoriteFeedback('Fitur simpan favorit hanya tersedia untuk akun pencari kos.', 'warning');
            return;
        @endif

        if (favoriteLoading) return;
        favoriteLoading = true;

        const btn = document.getElementById('btnFavoriteKos');
        const icon = document.getElementById('favHeartIcon');
        const originalIconClass = icon ? icon.className : '';
        if (btn) btn.disabled = true;

        fetch("{{ route('member.favorites.toggle', $kos->id) }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            }
        })
        .then(response => {
            if (response.status === 401) {
                window.location.href = "{{ route('login') }}";
                return null;
            }
            if (!response.ok) {
                return response.json().then(err => { throw new Error(err.message || 'Gagal mengubah status favorit.'); });
            }
            return response.json();
        })
        .then(data => {
            if (!data) return;
            if (icon) {
                if (data.is_favorited) {
                    icon.className = 'fas fa-heart text-danger';
                    if (btn) {
                        btn.setAttribute('data-original-title', 'Hapus dari favorit');
                        btn.setAttribute('title', 'Hapus dari favorit');
                    }
                } else {
                    icon.className = 'far fa-heart';
                    if (btn) {
                        btn.setAttribute('data-original-title', 'Tambah ke favorit');
                        btn.setAttribute('title', 'Tambah ke favorit');
                    }
                }
                if (window.$ && $(btn).tooltip) {
                    $(btn).tooltip('hide');
                }
            }
            showFavoriteFeedback(data.message, 'success');
        })
        .catch(error => {
            console.error('Favorite error:', error);
            if (icon) {
                icon.className = originalIconClass;
            }
            showFavoriteFeedback(error.message || 'Terjadi kesalahan saat memproses favorit.', 'danger');
        })
        .finally(() => {
            favoriteLoading = false;
            if (btn) btn.disabled = false;
        });
    @endauth
}

function showFavoriteFeedback(message, type) {
    const alertBox = document.getElementById('favoriteAlertBox');
    if (!alertBox) {
        return;
    }
    const iconClass = type === 'success' ? 'fa-check-circle text-success' : (type === 'warning' ? 'fa-exclamation-triangle text-warning' : 'fa-exclamation-circle text-danger');
    const alertClass = type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger');
    
    alertBox.innerHTML = `
        <div class="alert ${alertClass} alert-dismissible fade show small py-2 px-3 mb-0" role="alert" style="border-radius: 6px;">
            <i class="fa ${iconClass} mr-2"></i>${message}
            <button type="button" class="close py-2 px-3" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    `;
    alertBox.style.display = 'block';

    setTimeout(() => {
        if (alertBox && window.$) {
            $(alertBox).find('.alert').alert('close');
        }
    }, 4500);
}

function compareKos() {
    const similarSection = document.getElementById('similar-properties');
    if (similarSection) {
        similarSection.scrollIntoView({ behavior: 'smooth' });
    } else {
        alert('Fitur perbandingan properti: Silakan bandingkan fasilitas kos ini dengan opsi kos serupa di bagian bawah halaman.');
    }
}
</script>
@endsection
