@extends('layouts.owner')

@section('title', 'Detail Booking #' . $booking->booking_code . ' - PUSATKOS Owner')

@section('owner-content')
<main id="ts-main">
    <section class="py-5">
        <div class="container">
            <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <a href="{{ route('owner.bookings.index') }}" class="text-muted small mb-2 d-inline-block">
                        <i class="fa fa-arrow-left mr-1"></i> Kembali ke Daftar Booking
                    </a>
                    <h2 class="mb-1">Booking #{{ $booking->booking_code }}</h2>
                    <p class="text-muted mb-0">Rincian pesanan dan persetujuan sewa kos.</p>
                </div>
                <div>
                    @if($booking->status === 'pending')
                        <span class="badge badge-warning px-3 py-2" style="font-size: 14px;">Menunggu Persetujuan Anda</span>
                    @elseif($booking->status === 'confirmed')
                        <span class="badge badge-primary px-3 py-2" style="font-size: 14px;">Telah Disetujui (Menunggu Pembayaran)</span>
                    @elseif($booking->status === 'active')
                        <span class="badge badge-success px-3 py-2" style="font-size: 14px;">Lunas / Sewa Aktif</span>
                    @elseif($booking->status === 'rejected')
                        <span class="badge badge-danger px-3 py-2" style="font-size: 14px;">Ditolak</span>
                    @else
                        <span class="badge badge-secondary px-3 py-2" style="font-size: 14px;">{{ ucfirst($booking->status) }}</span>
                    @endif
                </div>
            </div>

            @include('partials.alert')

            <div class="row">
                <div class="col-lg-8 mb-4">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="mb-0 font-weight-bold">Informasi Penyewa</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <div class="text-muted small">Nama Calon Penyewa</div>
                                    <div class="font-weight-bold" style="font-size: 16px;">{{ $booking->tenant_name }}</div>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <div class="text-muted small">Nomor Telepon / WhatsApp</div>
                                    <div class="font-weight-bold">
                                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $booking->tenant_phone) }}" target="_blank" class="text-success">
                                            <i class="fa fa-whatsapp mr-1"></i>{{ $booking->tenant_phone }}
                                        </a>
                                    </div>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <div class="text-muted small">Email</div>
                                    <div class="font-weight-bold">{{ $booking->tenant_email }}</div>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <div class="text-muted small">Catatan Penyewa</div>
                                    <div>{{ $booking->notes ?: '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="mb-0 font-weight-bold">Rincian Sewa & Kamar</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <div class="text-muted small">Properti Kos</div>
                                    <div class="font-weight-bold">{{ $booking->kos->title }}</div>
                                    <div class="small text-muted">{{ $booking->kos->address }}</div>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <div class="text-muted small">Kamar Dialokasikan</div>
                                    <div>
                                        @if($booking->room)
                                            <span class="badge badge-info px-2 py-1">Kamar {{ $booking->room->room_number }}</span>
                                            <span class="small text-muted ml-1">({{ $booking->room->type ?? 'Standard' }})</span>
                                        @else
                                            <span class="text-muted">Kamar Standard (Belum pilih nomor)</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <div class="text-muted small">Mulai Sewa (Check-in)</div>
                                    <div class="font-weight-bold">{{ \Carbon\Carbon::parse($booking->start_date)->format('d F Y') }}</div>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <div class="text-muted small">Selesai Sewa</div>
                                    <div class="font-weight-bold">{{ \Carbon\Carbon::parse($booking->end_date)->format('d F Y') }} ({{ $booking->duration_months }} Bulan)</div>
                                </div>
                            </div>

                            @if($booking->rejection_reason)
                                <div class="alert alert-danger mt-3 mb-0">
                                    <strong>Alasan Penolakan:</strong> {{ $booking->rejection_reason }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="mb-0 font-weight-bold">Rincian Finansial</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Harga Sewa / Bln</span>
                                <span>Rp {{ number_format($booking->kos_price, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Durasi</span>
                                <span>{{ $booking->duration_months }} Bulan</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Subtotal</span>
                                <span>Rp {{ number_format($booking->subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Biaya Layanan</span>
                                <span>Rp {{ number_format($booking->admin_fee, 0, ',', '.') }}</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <strong class="h6 mb-0">Total Tagihan</strong>
                                <strong class="h5 mb-0 text-primary">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
                            </div>

                            @if($booking->invoice)
                                <div class="bg-light p-3 rounded mb-3 text-center">
                                    <small class="text-muted d-block">Nomor Invoice</small>
                                    <strong>{{ $booking->invoice->invoice_number }}</strong>
                                    <div class="mt-1">
                                        <span class="badge badge-{{ $booking->invoice->status === 'paid' ? 'success' : 'warning' }}">
                                            Status: {{ $booking->invoice->status_label }}
                                        </span>
                                    </div>
                                </div>
                            @endif

                            {{-- Bukti Pembayaran Manual --}}
                            @if($booking->invoice && $booking->invoice->payments->isNotEmpty())
                                @php
                                    $payment = $booking->invoice->payments->first();
                                @endphp
                                <div class="card border mb-3">
                                    <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0 font-weight-bold" style="font-size: 13px;">
                                            <i class="fa fa-receipt mr-1 text-primary"></i> Bukti Transfer Manual
                                        </h6>
                                        <span class="badge badge-{{ $payment->status === 'success' ? 'success' : ($payment->status === 'pending' ? 'warning' : 'danger') }}">
                                            {{ ucfirst($payment->status) }}
                                        </span>
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="small text-muted mb-1">Metode: <strong>{{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}</strong></div>
                                        <div class="small text-muted mb-2">Nominal: <strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong></div>
                                        
                                        @if($payment->payment_proof)
                                            <div class="mb-3 text-center bg-light p-2 rounded border">
                                                <a href="{{ route('owner.payments.proof', $payment->id) }}" target="_blank" class="d-block mb-1">
                                                    <img src="{{ route('owner.payments.proof', $payment->id) }}" alt="Bukti Transfer" class="img-fluid rounded" style="max-height: 180px; object-fit: contain;">
                                                </a>
                                                <a href="{{ route('owner.payments.proof', $payment->id) }}" target="_blank" class="btn btn-outline-primary btn-sm btn-block">
                                                    <i class="fa fa-external-link-alt mr-1"></i> Buka Struk Asli
                                                </a>
                                            </div>
                                        @endif

                                        @if($payment->status === 'pending')
                                            <form action="{{ route('owner.payments.confirm', $payment->id) }}" method="POST" class="mb-2">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-block btn-sm font-weight-bold" onclick="return confirm('Konfirmasi bahwa dana transfer telah masuk ke rekening Anda? Status sewa akan otomatis diaktifkan.')">
                                                    <i class="fa fa-check-circle mr-1"></i> Konfirmasi Pelunasan Manual
                                                </button>
                                            </form>

                                            <button type="button" class="btn btn-outline-danger btn-block btn-sm" data-toggle="modal" data-target="#rejectPaymentModal">
                                                <i class="fa fa-times-circle mr-1"></i> Tolak Bukti Transfer
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if($booking->canBeApproved())
                                <form action="{{ route('owner.bookings.approve', $booking->id) }}" method="POST" class="mb-2">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-block" onclick="return confirm('Apakah Anda yakin menyetujui booking ini?')">
                                        <i class="fa fa-check mr-2"></i> Setujui Booking
                                    </button>
                                </form>

                                <button type="button" class="btn btn-outline-danger btn-block" data-toggle="modal" data-target="#rejectModal">
                                    <i class="fa fa-times mr-2"></i> Tolak Booking
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Modal Tolak Booking -->
@if($booking->canBeRejected())
<div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('owner.bookings.reject', $booking->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="rejectModalLabel">Tolak Permohonan Booking</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Berikan alasan penolakan agar calon penyewa mendapatkan informasi yang jelas.</p>
                <div class="form-group mb-0">
                    <label for="rejection_reason" class="font-weight-bold">Alasan Penolakan <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="4" required placeholder="Contoh: Kamar sedang dalam masa renovasi / sudah dipesan secara langsung."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
            </div>
        </form>
    </div>
</div>
<!-- Modal Tolak Pembayaran Manual -->
@if(isset($payment) && $payment && $payment->status === 'pending')
<div class="modal fade" id="rejectPaymentModal" tabindex="-1" role="dialog" aria-labelledby="rejectPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('owner.payments.reject', $payment->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="rejectPaymentModalLabel">Tolak Bukti Transfer</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Berikan catatan penolakan bukti transfer jika dana belum masuk atau bukti buram.</p>
                <div class="form-group mb-0">
                    <label for="payment_rejection_reason" class="font-weight-bold small">Alasan Penolakan</label>
                    <textarea class="form-control" id="payment_rejection_reason" name="rejection_reason" rows="3" placeholder="Contoh: Mutasi rekening belum masuk / nominal transfer tidak sesuai"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Tolak Bukti</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
