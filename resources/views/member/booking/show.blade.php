@extends('layouts.app')

@section('title', 'Detail Booking ' . $booking->booking_code . ' - PUSATKOS')

@push('styles')
<style>
    .pk-booking-card { background: #fff; border: 0; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
    .pk-booking-card .card-header { background: #f8f9fa; border-bottom: 1px solid #e9ecef; padding: 20px 24px; }
    .pk-booking-card .card-body { padding: 24px; }
    .pk-kos-summary { display: flex; align-items: center; padding: 18px; border-bottom: 1px solid #e9ecef; }
    .pk-kos-summary img { width: 84px; height: 68px; object-fit: cover; border-radius: 6px; margin-right: 16px; }
    .pk-kos-summary h4 { margin: 0 0 5px; font-size: 18px; }
    .pk-detail-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 14px; }
    .pk-total { background: #f4f9ff; border-top: 3px solid #007bff; padding: 18px; border-radius: 0 0 8px 8px; }
    .pk-total strong { color: #007bff; font-size: 20px; }
    .badge-status-pending { background-color: #ffeeba; color: #856404; font-size: 13px; padding: 6px 12px; border-radius: 20px; font-weight: 600; }
    .badge-status-confirmed { background-color: #d4edda; color: #155724; font-size: 13px; padding: 6px 12px; border-radius: 20px; font-weight: 600; }
    .badge-status-active { background-color: #cce5ff; color: #004085; font-size: 13px; padding: 6px 12px; border-radius: 20px; font-weight: 600; }
    .badge-status-cancelled, .badge-status-rejected { background-color: #f8d7da; color: #721c24; font-size: 13px; padding: 6px 12px; border-radius: 20px; font-weight: 600; }
    .pk-success-banner { background: #e8f5e9; border: 1px solid #c8e6c9; border-radius: 8px; padding: 20px; margin-bottom: 24px; }
</style>
@endpush

@section('content')
<div class="ts-page-wrapper ts-has-bokeh-bg" id="page-top">
    @include('partials.navbar')
    @include('partials.alert')

    <main id="ts-main">
        <section id="breadcrumb">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('member.home') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('member.kos.index') }}">Daftar Kos</a></li>
                        @if($booking->kos)
                            <li class="breadcrumb-item"><a href="{{ route('member.kos.show', $booking->kos->slug) }}">{{ $booking->kos->title }}</a></li>
                        @endif
                        <li class="breadcrumb-item active">Detail Booking</li>
                    </ol>
                </nav>
            </div>
        </section>

        <section id="page-title">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                    <div class="ts-title mb-0">
                        <h1>Detail Booking</h1>
                        <h5 class="ts-opacity__90">
                            <i class="fa fa-receipt text-primary mr-2"></i>Kode Booking: <strong>{{ $booking->booking_code }}</strong>
                        </h5>
                    </div>
                    <div>
                        <span class="badge-status-{{ $booking->status }} text-uppercase">
                            <i class="fa fa-info-circle mr-1"></i>{{ $booking->status }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section id="content">
            <div class="container">
                <div class="pk-success-banner d-flex align-items-center">
                    <i class="fa fa-check-circle text-success fa-2x mr-3"></i>
                    <div>
                        <h5 class="mb-1 text-success font-weight-bold">Booking Berhasil Didaftarkan!</h5>
                        <p class="mb-0 text-muted small">
                            Pesanan Anda dengan kode <strong>{{ $booking->booking_code }}</strong> telah tercatat di sistem kami dengan status <strong>{{ ucfirst($booking->status) }}</strong>.
                        </p>
                    </div>
                </div>

                <div class="row">
                    <!-- Data Penyewa & Periode -->
                    <div class="col-lg-7 mb-4 mb-lg-0">
                        <div class="pk-booking-card mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h4 class="mb-0">Data Penyewa</h4>
                                <span class="text-muted small">ID Customer: #{{ $booking->customer_id }}</span>
                            </div>
                            <div class="card-body">
                                <div class="pk-detail-row">
                                    <span class="text-muted">Nama Lengkap</span>
                                    <strong>{{ $booking->tenant_name }}</strong>
                                </div>
                                <div class="pk-detail-row">
                                    <span class="text-muted">Nomor WhatsApp</span>
                                    <strong>{{ $booking->tenant_phone }}</strong>
                                </div>
                                <div class="pk-detail-row">
                                    <span class="text-muted">Email</span>
                                    <strong>{{ $booking->tenant_email }}</strong>
                                </div>
                                <div class="pk-detail-row">
                                    <span class="text-muted">Tanggal Mulai Sewa</span>
                                    <strong>{{ $booking->start_date ? $booking->start_date->format('d M Y') : '-' }}</strong>
                                </div>
                                <div class="pk-detail-row">
                                    <span class="text-muted">Tanggal Selesai Sewa</span>
                                    <strong>{{ $booking->end_date ? $booking->end_date->format('d M Y') : '-' }}</strong>
                                </div>
                                <div class="pk-detail-row">
                                    <span class="text-muted">Durasi</span>
                                    <strong>{{ $booking->duration_months }} Bulan</strong>
                                </div>
                                @if($booking->notes)
                                    <hr>
                                    <div class="pk-detail-row flex-column">
                                        <span class="text-muted mb-1">Catatan Tambahan:</span>
                                        <p class="mb-0 p-2 bg-light rounded text-dark font-italic">{{ $booking->notes }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Layanan & Fitur Penghuni (Review, Komplain, Perpanjangan Sewa) -->
                        <div class="pk-booking-card mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h4 class="mb-0">Fitur & Layanan Penghuni</h4>
                                <span class="badge badge-primary px-2 py-1">Layanan Kamar</span>
                            </div>
                            <div class="card-body">
                                @php
                                    $isEligibleReview = in_array($booking->status, ['active', 'completed']) || ($booking->invoice && $booking->invoice->status === 'paid');
                                    $isActiveRental = in_array($booking->status, ['active', 'confirmed']);
                                    $hasPendingExt = $booking->leaseExtensions->where('status', 'pending')->first();
                                @endphp

                                <div class="row text-center mb-3">
                                    {{-- Tombol Review --}}
                                    <div class="col-sm-4 mb-2">
                                        @if($booking->review)
                                            <div class="p-2 border rounded bg-light">
                                                <small class="text-muted d-block font-weight-bold">Ulasan Anda</small>
                                                <span class="text-warning font-weight-bold"><i class="fa fa-star"></i> {{ $booking->review->rating }} / 5</span>
                                            </div>
                                        @elseif($isEligibleReview)
                                            <button type="button" class="btn btn-warning btn-block btn-sm py-2 font-weight-bold text-dark" data-toggle="modal" data-target="#modalReview">
                                                <i class="fa fa-star mr-1"></i> Beri Ulasan
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-light btn-block btn-sm py-2 text-muted" disabled title="Tersedia setelah pembayaran sewa lunas">
                                                <i class="fa fa-star mr-1"></i> Beri Ulasan
                                            </button>
                                        @endif
                                    </div>

                                    {{-- Tombol Komplain --}}
                                    <div class="col-sm-4 mb-2">
                                        @if($isActiveRental)
                                            <button type="button" class="btn btn-outline-danger btn-block btn-sm py-2 font-weight-bold" data-toggle="modal" data-target="#modalComplaint">
                                                <i class="fa fa-exclamation-triangle mr-1"></i> Lapor Kerusakan
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-light btn-block btn-sm py-2 text-muted" disabled title="Hanya untuk sewa aktif">
                                                <i class="fa fa-exclamation-triangle mr-1"></i> Lapor Kerusakan
                                            </button>
                                        @endif
                                    </div>

                                    {{-- Tombol Perpanjangan --}}
                                    <div class="col-sm-4 mb-2">
                                        @if($hasPendingExt)
                                            <div class="p-2 border rounded bg-warning text-dark small font-weight-bold">
                                                <i class="fa fa-clock mr-1"></i> Perpanjangan Diproses
                                            </div>
                                        @elseif($isActiveRental)
                                            <button type="button" class="btn btn-outline-primary btn-block btn-sm py-2 font-weight-bold" data-toggle="modal" data-target="#modalExtension">
                                                <i class="fa fa-calendar-plus mr-1"></i> Perpanjang Sewa
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-light btn-block btn-sm py-2 text-muted" disabled title="Hanya untuk sewa aktif">
                                                <i class="fa fa-calendar-plus mr-1"></i> Perpanjang Sewa
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                {{-- Ulasan yang sudah diberikan --}}
                                @if($booking->review)
                                    <div class="p-3 bg-light rounded mb-3 border">
                                        <div class="d-flex justify-content-between mb-1">
                                            <strong>Ulasan Anda:</strong>
                                            <span class="text-warning">
                                                @for($i = 1; $i <= 5; $i++)
                                                    <i class="fa fa-star{{ $i <= $booking->review->rating ? '' : '-o' }}"></i>
                                                @endfor
                                            </span>
                                        </div>
                                        <p class="mb-0 text-muted small font-italic">"{{ $booking->review->comment }}"</p>
                                    </div>
                                @endif

                                {{-- Riwayat Laporan Kerusakan --}}
                                @if($booking->complaints->isNotEmpty())
                                    <hr>
                                    <h6 class="font-weight-bold small text-uppercase text-muted mb-2"><i class="fa fa-history mr-1"></i> Riwayat Laporan Komplain</h6>
                                    <ul class="list-group list-group-flush small mb-3">
                                        @foreach($booking->complaints as $c)
                                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                                <div>
                                                    <strong class="d-block">{{ $c->title }}</strong>
                                                    <span class="text-muted">{{ $c->created_at->format('d M Y H:i') }}</span>
                                                    @if($c->owner_notes)
                                                        <div class="text-info mt-1"><i class="fa fa-reply mr-1"></i> Catatan Pemilik: {{ $c->owner_notes }}</div>
                                                    @endif
                                                </div>
                                                <span class="badge badge-{{ $c->status === 'resolved' ? 'success' : ($c->status === 'in_progress' ? 'info' : 'warning') }}">
                                                    {{ $c->status_label }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                {{-- Riwayat Perpanjangan Sewa --}}
                                @if($booking->leaseExtensions->isNotEmpty())
                                    <hr>
                                    <h6 class="font-weight-bold small text-uppercase text-muted mb-2"><i class="fa fa-sync mr-1"></i> Riwayat Pengajuan Perpanjangan</h6>
                                    <ul class="list-group list-group-flush small mb-0">
                                        @foreach($booking->leaseExtensions as $ext)
                                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                                <div>
                                                    <strong>Perpanjangan {{ $ext->duration_months }} Bulan</strong>
                                                    <div class="text-muted">Sampai: {{ $ext->end_date->format('d M Y') }} &bull; Rp {{ number_format($ext->total_amount, 0, ',', '.') }}</div>
                                                </div>
                                                <span class="badge badge-{{ $ext->status === 'approved' ? 'success' : ($ext->status === 'rejected' ? 'danger' : 'warning') }}">
                                                    {{ $ext->status_label }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <a href="{{ route('member.kos.index') }}" class="btn btn-outline-secondary mb-2">
                                <i class="fa fa-arrow-left mr-2"></i>Cari Kos Lain
                            </a>
                            @if($booking->kos)
                                <a href="{{ route('member.kos.show', $booking->kos->slug) }}" class="btn btn-outline-primary mb-2">
                                    <i class="fa fa-building mr-2"></i>Lihat Kos
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Ringkasan Properti & Finansial -->
                    <div class="col-lg-5">
                        <div class="pk-booking-card">
                            <div class="card-header">
                                <h4 class="mb-0">Properti & Biaya</h4>
                            </div>
                            @if($booking->kos)
                                <div class="pk-kos-summary">
                                    <img src="{{ asset($booking->kos->thumbnail) }}" alt="{{ $booking->kos->title }}">
                                    <div>
                                        <h4>{{ $booking->kos->title }}</h4>
                                        <div class="text-muted small">
                                            <i class="fa fa-map-marker-alt mr-1"></i>{{ $booking->kos->city }}
                                        </div>
                                        <div class="text-muted small">
                                            {{ $booking->kos->address }}
                                        </div>
                                    </div>
                                </div>
                            @endif
                            <div class="card-body">
                                <h5 class="mb-3">Rincian Pembayaran</h5>
                                <div class="pk-detail-row">
                                    <span class="text-muted">Harga Kos / Bulan</span>
                                    <span>Rp {{ number_format($booking->kos_price, 0, ',', '.') }}</span>
                                </div>
                                <div class="pk-detail-row">
                                    <span class="text-muted">Durasi Sewa</span>
                                    <span>{{ $booking->duration_months }} Bulan</span>
                                </div>
                                <div class="pk-detail-row">
                                    <span class="text-muted">Subtotal Sewa</span>
                                    <strong>Rp {{ number_format($booking->subtotal, 0, ',', '.') }}</strong>
                                </div>
                                <div class="pk-detail-row">
                                    <span class="text-muted">Biaya Administrasi</span>
                                    <span>Rp {{ number_format($booking->admin_fee, 0, ',', '.') }}</span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>Total Tagihan:</span>
                                    <strong class="text-primary font-size-lg" style="font-size: 20px;">
                                        Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                                    </strong>
                                </div>
                            </div>
                            <div class="pk-total">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted small">Status Tagihan</span>
                                    @if($booking->invoice && $booking->invoice->status === 'paid')
                                        <span class="badge badge-success">Lunas</span>
                                    @elseif($booking->isExpired())
                                        <span class="badge badge-danger">Kedaluwarsa</span>
                                    @elseif($booking->isRejected())
                                        <span class="badge badge-danger">Ditolak Owner</span>
                                    @elseif($booking->isConfirmed())
                                        <span class="badge badge-primary">Disetujui Owner</span>
                                    @else
                                        <span class="badge badge-warning">Menunggu Persetujuan</span>
                                    @endif
                                </div>
                                @if($booking->invoice)
                                    <a href="{{ route('member.invoice.show', $booking->invoice->invoice_number) }}" class="btn btn-primary btn-block btn-sm mt-3">
                                        <i class="fa fa-file-invoice mr-1"></i> Lihat & Bayar Invoice
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.footer')
</div>

<!-- Modal Beri Ulasan -->
<div class="modal fade" id="modalReview" tabindex="-1" role="dialog" aria-labelledby="modalReviewLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('member.review.store', $booking->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalReviewLabel"><i class="fa fa-star text-warning mr-2"></i>Beri Ulasan & Rating</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Bagikan pengalaman nyata Anda selama tinggal di <strong>{{ $booking->kos->title }}</strong> untuk membantu calon penyewa lainnya.</p>
                <div class="form-group">
                    <label class="font-weight-bold small">Rating Kepuasan <span class="text-danger">*</span></label>
                    <select name="rating" class="form-control" required>
                        <option value="5" selected>⭐⭐⭐⭐⭐ (5 - Sangat Puas / Istimewa)</option>
                        <option value="4">⭐⭐⭐⭐ (4 - Puas / Nyaman)</option>
                        <option value="3">⭐⭐⭐ (3 - Cukup / Standar)</option>
                        <option value="2">⭐⭐ (2 - Kurang Puas)</option>
                        <option value="1">⭐ (1 - Tidak Puas)</option>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold small">Komentar Ulasan <span class="text-danger">*</span></label>
                    <textarea name="comment" class="form-control" rows="4" minlength="5" maxlength="1000" required placeholder="Ceritakan kondisi kamar, kebersihan, keramahan pemilik, dan fasilitas..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning font-weight-bold">Kirim Ulasan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ajukan Komplain -->
<div class="modal fade" id="modalComplaint" tabindex="-1" role="dialog" aria-labelledby="modalComplaintLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('member.complaint.store', $booking->kos->slug) }}" method="POST" class="modal-content">
            @csrf
            @if($booking->room_id)
                <input type="hidden" name="room_id" value="{{ $booking->room_id }}">
            @endif
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalComplaintLabel"><i class="fa fa-exclamation-triangle text-danger mr-2"></i>Lapor Kerusakan Fasilitas</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Laporkan gangguan atau kerusakan fasilitas agar pemilik kos dapat segera melakukan perbaikan.</p>
                <div class="form-group">
                    <label class="font-weight-bold small">Judul Gangguan <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" maxlength="150" required placeholder="Contoh: AC kamar bocor / Lampu kamar mandi mati">
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold small">Rincian Deskripsi Kerusakan <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="4" maxlength="1000" required placeholder="Jelaskan secara detail kendala yang dialami..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger font-weight-bold">Kirim Laporan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ajukan Perpanjangan Sewa -->
<div class="modal fade" id="modalExtension" tabindex="-1" role="dialog" aria-labelledby="modalExtensionLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('member.extension.store', $booking->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalExtensionLabel"><i class="fa fa-calendar-plus text-primary mr-2"></i>Ajukan Perpanjangan Sewa</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Perpanjang masa tinggal Anda di kos ini sebelum masa sewa aktif berakhir.</p>
                <div class="form-group">
                    <label class="font-weight-bold small">Pilih Durasi Tambahan <span class="text-danger">*</span></label>
                    <select name="duration_months" id="extensionDuration" class="form-control" onchange="calculateExtensionPrice()" required>
                        <option value="1">1 Bulan</option>
                        <option value="2">2 Bulan</option>
                        <option value="3">3 Bulan</option>
                        <option value="6">6 Bulan</option>
                        <option value="12">12 Bulan (1 Tahun)</option>
                    </select>
                </div>
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between mb-1 small text-muted">
                        <span>Harga Sewa / Bulan:</span>
                        <span>Rp {{ number_format($booking->kos_price, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center font-weight-bold">
                        <span>Estimasi Total Biaya:</span>
                        <span class="text-primary h6 mb-0" id="extensionTotalPrice">Rp {{ number_format($booking->kos_price, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary font-weight-bold">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<script>
function calculateExtensionPrice() {
    const unitPrice = {{ (float) $booking->kos_price }};
    const select = document.getElementById('extensionDuration');
    const months = parseInt(select.value, 10) || 1;
    const total = unitPrice * months;
    document.getElementById('extensionTotalPrice').innerText = 'Rp ' + total.toLocaleString('id-ID');
}
</script>
@endsection
