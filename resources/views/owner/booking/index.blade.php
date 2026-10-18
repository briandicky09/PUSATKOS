@extends('layouts.owner')

@section('title', 'Pesanan Masuk - PUSATKOS Owner')

@section('owner-content')
<main id="ts-main">
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                <div>
                    <span class="text-primary font-weight-bold text-uppercase small">Manajemen Pesanan</span>
                    <h2 class="mb-1 mt-1">Daftar Booking Masuk</h2>
                    <p class="text-muted mb-0">Kelola dan setujui permohonan sewa dari calon penyewa kos Anda.</p>
                </div>
            </div>

            @include('partials.alert')

            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="thead-light">
                                <tr>
                                    <th class="pl-4">Kode Booking</th>
                                    <th>Penyewa</th>
                                    <th>Kos & Kamar</th>
                                    <th>Periode</th>
                                    <th>Total Tagihan</th>
                                    <th>Status</th>
                                    <th class="pr-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($bookings as $b)
                                    <tr>
                                        <td class="pl-4 font-weight-bold text-primary">
                                            {{ $b->booking_code }}
                                            <div class="small text-muted">{{ $b->created_at->format('d M Y H:i') }}</div>
                                        </td>
                                        <td>
                                            <strong>{{ $b->tenant_name }}</strong>
                                            <div class="small text-muted">{{ $b->tenant_phone }}</div>
                                        </td>
                                        <td>
                                            <div><strong>{{ $b->kos->title }}</strong></div>
                                            <div class="small text-muted">
                                                @if($b->room)
                                                    <span class="badge badge-info">Kamar {{ $b->room->room_number }}</span>
                                                @else
                                                    <span class="badge badge-light border">Standard</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div>{{ \Carbon\Carbon::parse($b->start_date)->format('d M Y') }}</div>
                                            <div class="small text-muted">{{ $b->duration_months }} Bulan</div>
                                        </td>
                                        <td>
                                            <strong>Rp {{ number_format($b->total_amount, 0, ',', '.') }}</strong>
                                        </td>
                                        <td>
                                            @if($b->status === 'pending')
                                                <span class="badge badge-warning px-2 py-1">Menunggu Persetujuan</span>
                                            @elseif($b->status === 'confirmed')
                                                <span class="badge badge-primary px-2 py-1">Disetujui Owner</span>
                                            @elseif($b->status === 'active')
                                                <span class="badge badge-success px-2 py-1">Aktif / Sewa</span>
                                            @elseif($b->status === 'completed')
                                                <span class="badge badge-secondary px-2 py-1">Selesai</span>
                                            @elseif($b->status === 'rejected')
                                                <span class="badge badge-danger px-2 py-1">Ditolak</span>
                                            @else
                                                <span class="badge badge-dark px-2 py-1">{{ ucfirst($b->status) }}</span>
                                            @endif
                                        </td>
                                        <td class="pr-4 text-center">
                                            <a href="{{ route('owner.bookings.show', $b->id) }}" class="btn btn-sm btn-outline-primary">
                                                Detail & Kelola
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="fa fa-inbox fa-3x mb-3 text-black-50 d-block"></i>
                                            Belum ada pesanan booking masuk untuk kos Anda.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($bookings->hasPages())
                <div class="card-footer bg-white border-0 py-3">
                    {{ $bookings->links() }}
                </div>
                @endif
            </div>
        </div>
    </section>
</main>
@endsection
