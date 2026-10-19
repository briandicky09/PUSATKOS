@extends('layouts.owner')

@section('title', 'Pengajuan Perpanjangan Sewa - PUSATKOS Owner')

@section('owner-content')
<main id="ts-main">
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                <div>
                    <span class="text-primary font-weight-bold text-uppercase small">Manajemen Sewa</span>
                    <h2 class="mb-1 mt-1">Daftar Pengajuan Perpanjangan Sewa</h2>
                    <p class="text-muted mb-0">Kelola dan setujui permohonan perpanjangan masa sewa dari penghuni kos Anda.</p>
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
                                    <th>Penghuni</th>
                                    <th>Kos & Kamar</th>
                                    <th>Durasi Tambahan</th>
                                    <th>Periode Perpanjangan</th>
                                    <th>Biaya Tambahan</th>
                                    <th>Status</th>
                                    <th class="pr-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($extensions as $e)
                                    <tr>
                                        <td class="pl-4 font-weight-bold text-primary">
                                            {{ $e->booking->booking_code ?? '-' }}
                                            <div class="small text-muted">{{ $e->created_at->format('d M Y H:i') }}</div>
                                        </td>
                                        <td>
                                            <strong>{{ $e->customer->name ?? $e->booking->tenant_name ?? 'Penghuni' }}</strong>
                                            <div class="small text-muted">{{ $e->customer->phone ?? $e->booking->tenant_phone ?? '-' }}</div>
                                        </td>
                                        <td>
                                            <div><strong>{{ $e->booking->kos->title ?? '-' }}</strong></div>
                                            <div class="small text-muted">
                                                @if($e->booking->room)
                                                    <span class="badge badge-info">Kamar {{ $e->booking->room->room_number }}</span>
                                                @else
                                                    <span class="badge badge-light border">Standard</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-primary px-2 py-1 font-weight-bold">+ {{ $e->duration_months }} Bulan</span>
                                        </td>
                                        <td>
                                            <div>{{ \Carbon\Carbon::parse($e->start_date)->format('d M Y') }}</div>
                                            <div class="small text-muted">s/d {{ \Carbon\Carbon::parse($e->end_date)->format('d M Y') }}</div>
                                        </td>
                                        <td>
                                            <strong>Rp {{ number_format($e->total_amount, 0, ',', '.') }}</strong>
                                        </td>
                                        <td>
                                            @if($e->status === 'pending')
                                                <span class="badge badge-warning px-2 py-1">Menunggu Persetujuan</span>
                                            @elseif($e->status === 'approved')
                                                <span class="badge badge-success px-2 py-1">Disetujui</span>
                                            @elseif($e->status === 'rejected')
                                                <span class="badge badge-danger px-2 py-1">Ditolak</span>
                                            @elseif($e->status === 'paid')
                                                <span class="badge badge-primary px-2 py-1">Lunas</span>
                                            @else
                                                <span class="badge badge-dark px-2 py-1">{{ ucfirst($e->status) }}</span>
                                            @endif
                                        </td>
                                        <td class="pr-4 text-center">
                                            @if($e->status === 'pending')
                                                <div class="d-flex justify-content-center">
                                                    <form action="{{ route('owner.extensions.approve', $e->id) }}" method="POST" class="mr-1">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Setujui perpanjangan masa sewa ini? Durasi dan masa sewa booking penghuni akan langsung diperbarui.')">
                                                            <i class="fa fa-check mr-1"></i>Setujui
                                                        </button>
                                                    </form>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#modalRejectExt{{ $e->id }}">
                                                        <i class="fa fa-times mr-1"></i>Tolak
                                                    </button>
                                                </div>

                                                <!-- Modal Tolak Perpanjangan -->
                                                <div class="modal fade" id="modalRejectExt{{ $e->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered text-left" role="document">
                                                        <div class="modal-content">
                                                            <form action="{{ route('owner.extensions.reject', $e->id) }}" method="POST">
                                                                @csrf
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title font-weight-bold">Tolak Permohonan Perpanjangan</h5>
                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span>
                                                                    </button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p class="text-muted small">Konfirmasi penolakan perpanjangan untuk booking <strong>{{ $e->booking->booking_code }}</strong>:</p>
                                                                    <div class="form-group mb-0">
                                                                        <label for="extReason{{ $e->id }}" class="font-weight-bold small">Alasan Penolakan (Opsional)</label>
                                                                        <textarea name="rejection_reason" id="extReason{{ $e->id }}" class="form-control" rows="3" placeholder="Contoh: Kamar telah dipesan penyewa lain untuk periode setelahnya..."></textarea>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                                                                    <button type="submit" class="btn btn-danger btn-sm">Tolak Pengajuan</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <a href="{{ route('owner.bookings.show', $e->booking_id) }}" class="btn btn-sm btn-outline-secondary">
                                                    Lihat Booking
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="fa fa-calendar-plus-o fa-3x mb-3 text-black-50 d-block"></i>
                                            Belum ada pengajuan perpanjangan sewa dari penghuni kos Anda.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($extensions->hasPages())
                <div class="card-footer bg-white border-0 py-3">
                    {{ $extensions->links() }}
                </div>
                @endif
            </div>
        </div>
    </section>
</main>
@endsection
