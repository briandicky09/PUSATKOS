@extends('layouts.owner')

@section('title', 'Moderasi Listing Kos - Superadmin PUSATKOS')

@section('owner-content')
<main id="ts-main">
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                <div>
                    <a href="{{ route('admin.dashboard') }}" class="text-muted small mb-2 d-inline-block">
                        <i class="fa fa-arrow-left mr-1"></i> Kembali ke Dashboard Admin
                    </a>
                    <h2 class="mb-1">Moderasi & Verifikasi Listing Kos</h2>
                    <p class="text-muted mb-0">Pastikan data kos akurat, bebas dari penipuan, dan layak tayang di platform.</p>
                </div>
            </div>

            @include('partials.alert')

            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="thead-light">
                                <tr>
                                    <th class="pl-4">Kos</th>
                                    <th>Pemilik & Kontak</th>
                                    <th>Lokasi</th>
                                    <th>Harga / Bulan</th>
                                    <th>Status Verifikasi</th>
                                    <th class="pr-4 text-center">Keputusan Moderasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($listKos as $k)
                                    <tr>
                                        <td class="pl-4">
                                            <strong>{{ $k->title }}</strong>
                                            <div class="small text-muted">Tipe: {{ $k->type }}</div>
                                        </td>
                                        <td>
                                            <div><strong>{{ $k->owner->name ?? '-' }}</strong></div>
                                            <div class="small text-muted">{{ $k->owner->phone ?? '-' }}</div>
                                        </td>
                                        <td>{{ $k->city }}</td>
                                        <td>Rp {{ number_format($k->price, 0, ',', '.') }}</td>
                                        <td>
                                            @if($k->verification_status === 'verified')
                                                <span class="badge badge-success px-2 py-1"><i class="fa fa-check-circle mr-1"></i>Terverifikasi</span>
                                            @elseif($k->verification_status === 'pending')
                                                <span class="badge badge-warning px-2 py-1"><i class="fa fa-clock mr-1"></i>Menunggu Verifikasi</span>
                                            @else
                                                <span class="badge badge-danger px-2 py-1"><i class="fa fa-times-circle mr-1"></i>Ditolak</span>
                                                @if($k->rejection_note)
                                                    <div class="small text-danger mt-1">{{ $k->rejection_note }}</div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="pr-4 text-center">
                                            <a href="{{ route('admin.kos.preview', $k->id) }}" target="_blank" class="btn btn-sm btn-outline-primary mr-1">
                                                Lihat
                                            </a>
                                            <form action="{{ route('admin.kos.verify', $k->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success mr-1" {{ $k->verification_status === 'verified' ? 'disabled' : '' }}>
                                                    Setujui
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#rejectModal{{ $k->id }}">
                                                Tolak
                                            </button>

                                            <!-- Modal Tolak -->
                                            <div class="modal fade text-left" id="rejectModal{{ $k->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                <div class="modal-dialog" role="document">
                                                    <form action="{{ route('admin.kos.reject', $k->id) }}" method="POST" class="modal-content">
                                                        @csrf
                                                        <div class="modal-header">
                                                            <h5 class="modal-title font-weight-bold">Tolak Verifikasi: {{ $k->title }}</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="form-group mb-0">
                                                                <label>Alasan Penolakan <span class="text-danger">*</span></label>
                                                                <textarea class="form-control" name="rejection_note" rows="3" required placeholder="Contoh: Foto properti tidak jelas / alamat tidak valid."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-danger">Tolak Listing</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            Belum ada listing kos untuk dimoderasi.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($listKos->hasPages())
                <div class="card-footer bg-white border-0 py-3">
                    {{ $listKos->links() }}
                </div>
                @endif
            </div>
        </div>
    </section>
</main>
@endsection
