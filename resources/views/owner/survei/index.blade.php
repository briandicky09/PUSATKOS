@extends('layouts.owner')

@section('title', 'Permohonan Survei Kos - PUSATKOS Owner')

@section('owner-content')
<main id="ts-main">
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                <div>
                    <span class="text-primary font-weight-bold text-uppercase small">Manajemen Survei</span>
                    <h2 class="mb-1 mt-1">Daftar Pengajuan Survei Kos</h2>
                    <p class="text-muted mb-0">Kelola dan konfirmasi jadwal kunjungan calon penyewa ke properti kos Anda.</p>
                </div>
            </div>

            @include('partials.alert')

            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="thead-light">
                                <tr>
                                    <th class="pl-4">Tanggal & Jam</th>
                                    <th>Calon Penyewa</th>
                                    <th>Kos</th>
                                    <th>Tipe Survei</th>
                                    <th>Catatan</th>
                                    <th>Status</th>
                                    <th class="pr-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($surveys as $s)
                                    <tr>
                                        <td class="pl-4 font-weight-bold text-primary">
                                            <div>{{ \Carbon\Carbon::parse($s->survey_date)->format('d M Y') }}</div>
                                            <div class="small text-muted"><i class="fa fa-clock-o mr-1"></i>{{ $s->survey_time }}</div>
                                        </td>
                                        <td>
                                            <strong>{{ $s->customer->name ?? 'Pengguna' }}</strong>
                                            <div class="small text-muted">{{ $s->customer->phone ?? $s->customer->email }}</div>
                                        </td>
                                        <td>
                                            <strong>{{ $s->kos->title ?? '-' }}</strong>
                                            <div class="small text-muted">{{ $s->kos->city ?? '' }}</div>
                                        </td>
                                        <td>
                                            @if($s->survey_type === 'online')
                                                <span class="badge badge-info px-2 py-1"><i class="fa fa-video-camera mr-1"></i>Online / Virtual</span>
                                            @else
                                                <span class="badge badge-light border px-2 py-1"><i class="fa fa-map-marker mr-1"></i>Langsung / Fisik</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="small text-muted">{{ Str::limit($s->notes, 40) ?: '-' }}</span>
                                        </td>
                                        <td>
                                            @if($s->status === 'pending')
                                                <span class="badge badge-warning px-2 py-1">Menunggu Konfirmasi</span>
                                            @elseif($s->status === 'approved')
                                                <span class="badge badge-success px-2 py-1">Disetujui</span>
                                            @elseif($s->status === 'rejected')
                                                <span class="badge badge-danger px-2 py-1">Ditolak</span>
                                                @if($s->rejection_reason)
                                                    <div class="small text-danger mt-1" title="{{ $s->rejection_reason }}">{{ Str::limit($s->rejection_reason, 30) }}</div>
                                                @endif
                                            @elseif($s->status === 'completed')
                                                <span class="badge badge-secondary px-2 py-1">Selesai</span>
                                            @else
                                                <span class="badge badge-dark px-2 py-1">{{ ucfirst($s->status) }}</span>
                                            @endif
                                        </td>
                                        <td class="pr-4 text-center">
                                            @if($s->status === 'pending')
                                                <div class="d-flex justify-content-center">
                                                    <form action="{{ route('owner.surveys.approve', $s->id) }}" method="POST" class="mr-1">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Setujui jadwal kunjungan survei ini?')">
                                                            <i class="fa fa-check mr-1"></i>Setujui
                                                        </button>
                                                    </form>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#modalRejectSurvey{{ $s->id }}">
                                                        <i class="fa fa-times mr-1"></i>Tolak
                                                    </button>
                                                </div>

                                                <!-- Modal Tolak Survei -->
                                                <div class="modal fade" id="modalRejectSurvey{{ $s->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered text-left" role="document">
                                                        <div class="modal-content">
                                                            <form action="{{ route('owner.surveys.reject', $s->id) }}" method="POST">
                                                                @csrf
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title font-weight-bold">Tolak Jadwal Survei</h5>
                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span>
                                                                    </button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p class="text-muted small">Berikan alasan penolakan jadwal kunjungan untuk penyewa {{ $s->customer->name ?? '' }}:</p>
                                                                    <div class="form-group mb-0">
                                                                        <label for="reason{{ $s->id }}" class="font-weight-bold small">Alasan Penolakan</label>
                                                                        <textarea name="rejection_reason" id="reason{{ $s->id }}" class="form-control" rows="3" placeholder="Contoh: Jadwal bertabrakan dengan survei lain atau pemilik sedang di luar kota..."></textarea>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                                                                    <button type="submit" class="btn btn-danger btn-sm">Konfirmasi Tolak</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="fa fa-calendar-o fa-3x mb-3 text-black-50 d-block"></i>
                                            Belum ada permohonan survei untuk kos Anda.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($surveys->hasPages())
                <div class="card-footer bg-white border-0 py-3">
                    {{ $surveys->links() }}
                </div>
                @endif
            </div>
        </div>
    </section>
</main>
@endsection
