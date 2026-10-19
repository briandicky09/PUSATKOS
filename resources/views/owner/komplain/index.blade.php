@extends('layouts.owner')

@section('title', 'Laporan Pengaduan & Kerusakan - PUSATKOS Owner')

@section('owner-content')
<main id="ts-main">
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                <div>
                    <span class="text-primary font-weight-bold text-uppercase small">Manajemen Pengaduan</span>
                    <h2 class="mb-1 mt-1">Daftar Komplain & Laporan Fasilitas</h2>
                    <p class="text-muted mb-0">Pantau dan tindak lanjuti laporan kerusakan dan keluhan dari penghuni kos Anda.</p>
                </div>
            </div>

            @include('partials.alert')

            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="thead-light">
                                <tr>
                                    <th class="pl-4">Tanggal</th>
                                    <th>Penghuni</th>
                                    <th>Kos & Kamar</th>
                                    <th>Keluhan / Kendala</th>
                                    <th>Status</th>
                                    <th class="pr-4 text-center">Tindak Lanjut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($complaints as $c)
                                    <tr>
                                        <td class="pl-4 text-muted small">
                                            {{ $c->created_at->format('d M Y') }}
                                            <div class="text-muted">{{ $c->created_at->format('H:i') }} WIB</div>
                                        </td>
                                        <td>
                                            <strong>{{ $c->customer->name ?? 'Penghuni' }}</strong>
                                            <div class="small text-muted">{{ $c->customer->phone ?? $c->customer->email }}</div>
                                        </td>
                                        <td>
                                            <div><strong>{{ $c->kos->title ?? '-' }}</strong></div>
                                            <div class="small text-muted">
                                                @if($c->room)
                                                    <span class="badge badge-info">Kamar {{ $c->room->room_number }}</span>
                                                @else
                                                    <span class="badge badge-light border">Umum</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td style="max-width: 320px;">
                                            <div class="font-weight-bold text-dark">{{ $c->title }}</div>
                                            <div class="small text-muted mb-1">{{ Str::limit($c->description, 100) }}</div>
                                            @if($c->owner_notes)
                                                <div class="small bg-light p-2 rounded border text-secondary">
                                                    <i class="fa fa-commenting-o mr-1"></i><strong>Respon Anda:</strong> {{ $c->owner_notes }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($c->status === 'submitted')
                                                <span class="badge badge-warning px-2 py-1">Menunggu Respon</span>
                                            @elseif($c->status === 'in_progress')
                                                <span class="badge badge-info px-2 py-1">Sedang Diproses</span>
                                            @elseif($c->status === 'resolved')
                                                <span class="badge badge-success px-2 py-1">Selesai / Teratasi</span>
                                            @elseif($c->status === 'closed')
                                                <span class="badge badge-secondary px-2 py-1">Ditutup</span>
                                            @else
                                                <span class="badge badge-dark px-2 py-1">{{ ucfirst($c->status) }}</span>
                                            @endif
                                        </td>
                                        <td class="pr-4 text-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modalComplaint{{ $c->id }}">
                                                <i class="fa fa-pencil-square-o mr-1"></i>Update
                                            </button>

                                            <!-- Modal Update Komplain -->
                                            <div class="modal fade" id="modalComplaint{{ $c->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered text-left" role="document">
                                                    <div class="modal-content">
                                                        <form action="{{ route('owner.complaints.updateStatus', $c->id) }}" method="POST">
                                                            @csrf
                                                            <div class="modal-header">
                                                                <h5 class="modal-title font-weight-bold">Tindak Lanjut Laporan Komplain</h5>
                                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                    <span aria-hidden="true">&times;</span>
                                                                </button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="alert alert-light border small mb-3">
                                                                    <strong>{{ $c->title }}</strong>
                                                                    <p class="mb-0 text-muted">{{ $c->description }}</p>
                                                                </div>

                                                                <div class="form-group">
                                                                    <label for="status{{ $c->id }}" class="font-weight-bold small">Status Penanganan</label>
                                                                    <select name="status" id="status{{ $c->id }}" class="form-control" required>
                                                                        <option value="submitted" {{ $c->status === 'submitted' ? 'selected' : '' }}>Menunggu Respon</option>
                                                                        <option value="in_progress" {{ $c->status === 'in_progress' ? 'selected' : '' }}>Sedang Diproses / Perbaikan</option>
                                                                        <option value="resolved" {{ $c->status === 'resolved' ? 'selected' : '' }}>Selesai / Teratasi</option>
                                                                        <option value="closed" {{ $c->status === 'closed' ? 'selected' : '' }}>Ditutup</option>
                                                                    </select>
                                                                </div>

                                                                <div class="form-group mb-0">
                                                                    <label for="notes{{ $c->id }}" class="font-weight-bold small">Catatan untuk Penghuni</label>
                                                                    <textarea name="owner_notes" id="notes{{ $c->id }}" class="form-control" rows="3" placeholder="Contoh: Teknisi AC sudah dijadwalkan datang besok pukul 10.00 WIB...">{{ old('owner_notes', $c->owner_notes) }}</textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <i class="fa fa-bullhorn fa-3x mb-3 text-black-50 d-block"></i>
                                            Belum ada laporan pengaduan atau keluhan kerusakan dari penghuni kos Anda.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($complaints->hasPages())
                <div class="card-footer bg-white border-0 py-3">
                    {{ $complaints->links() }}
                </div>
                @endif
            </div>
        </div>
    </section>
</main>
@endsection
