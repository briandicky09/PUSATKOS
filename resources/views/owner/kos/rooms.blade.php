@extends('layouts.owner')

@section('title', 'Inventaris Kamar: ' . $kos->title . ' - PUSATKOS Owner')

@section('owner-content')
<main id="ts-main">
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                <div>
                    <a href="{{ route('owner.kos.show', $kos->slug) }}" class="text-muted small mb-2 d-inline-block">
                        <i class="fa fa-arrow-left mr-1"></i> Kembali ke Detail Kos
                    </a>
                    <h2 class="mb-1">Inventaris Kamar — {{ $kos->title }}</h2>
                    <p class="text-muted mb-0">Kelola nomor kamar, status ketersediaan, dan harga per unit kamar.</p>
                </div>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addRoomModal">
                    <i class="fa fa-plus-circle mr-1"></i> Tambah Kamar
                </button>
            </div>

            @include('partials.alert')

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 font-weight-bold">Daftar Kamar ({{ $rooms->count() }} Total Unit)</h5>
                        <div class="small">
                            <span class="badge badge-success mr-2">Tersedia: {{ $rooms->where('status', 'available')->count() }}</span>
                            <span class="badge badge-danger mr-2">Terisi: {{ $rooms->where('status', 'occupied')->count() }}</span>
                            <span class="badge badge-warning mr-2">Dibooking: {{ $rooms->where('status', 'booked')->count() }}</span>
                            <span class="badge badge-secondary">Perbaikan: {{ $rooms->where('status', 'maintenance')->count() }}</span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="thead-light">
                                <tr>
                                    <th class="pl-4">No. Kamar</th>
                                    <th>Nama / Label</th>
                                    <th>Lantai & Tipe</th>
                                    <th>Harga / Bulan</th>
                                    <th>Status</th>
                                    <th>Penghuni Saat Ini</th>
                                    <th class="pr-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rooms as $r)
                                    <tr>
                                        <td class="pl-4 font-weight-bold">
                                            <span class="badge badge-primary px-2 py-1" style="font-size: 13px;">{{ $r->room_number }}</span>
                                        </td>
                                        <td>{{ $r->room_name ?: '-' }}</td>
                                        <td>
                                            <div>{{ $r->floor ?: 'Lantai 1' }}</div>
                                            <small class="text-muted">{{ $r->type ?: 'Standard' }}</small>
                                        </td>
                                        <td>
                                            <strong>Rp {{ number_format($r->effective_price, 0, ',', '.') }}</strong>
                                        </td>
                                        <td>
                                            @if($r->status === 'available')
                                                <span class="badge badge-success px-2 py-1">Tersedia</span>
                                            @elseif($r->status === 'occupied')
                                                <span class="badge badge-danger px-2 py-1">Terisi</span>
                                            @elseif($r->status === 'booked')
                                                <span class="badge badge-warning px-2 py-1">Dibooking</span>
                                            @else
                                                <span class="badge badge-secondary px-2 py-1">Perbaikan</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php $activeBooking = $r->bookings->first(); @endphp
                                            @if($activeBooking)
                                                <div class="font-weight-bold small">{{ $activeBooking->tenant_name }}</div>
                                                <div class="text-muted small">s/d {{ \Carbon\Carbon::parse($activeBooking->end_date)->format('d M Y') }}</div>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <td class="pr-4 text-center">
                                            <button type="button" class="btn btn-sm btn-outline-secondary mr-1" data-toggle="modal" data-target="#editRoomModal{{ $r->id }}">
                                                <i class="fa fa-edit"></i> Edit
                                            </button>
                                            <form action="{{ route('owner.kos.rooms.destroy', $r->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kamar ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                    <!-- Modal Edit Kamar -->
                                    <div class="modal fade" id="editRoomModal{{ $r->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog" role="document">
                                            <form action="{{ route('owner.kos.rooms.update', $r->id) }}" method="POST" class="modal-content">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title font-weight-bold">Edit Kamar {{ $r->room_number }}</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="form-group">
                                                        <label>Nomor Kamar <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="room_number" value="{{ $r->room_number }}" required>
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Nama / Label Kamar</label>
                                                        <input type="text" class="form-control" name="room_name" value="{{ $r->room_name }}" placeholder="Contoh: Kamar Melati 01">
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-6 form-group">
                                                            <label>Lantai</label>
                                                            <input type="text" class="form-control" name="floor" value="{{ $r->floor }}" placeholder="Contoh: Lantai 1">
                                                        </div>
                                                        <div class="col-6 form-group">
                                                            <label>Tipe Kamar</label>
                                                            <input type="text" class="form-control" name="type" value="{{ $r->type }}" placeholder="Standard / Deluxe">
                                                        </div>
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Harga Khusus Kamar (Kosongkan jika sama dengan harga kos)</label>
                                                        <input type="number" class="form-control" name="price" value="{{ $r->price }}" placeholder="Rp {{ number_format($kos->price, 0, ',', '.') }}">
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Status Kamar <span class="text-danger">*</span></label>
                                                        <select class="form-control" name="status" required>
                                                            <option value="available" {{ $r->status === 'available' ? 'selected' : '' }}>Tersedia</option>
                                                            <option value="occupied" {{ $r->status === 'occupied' ? 'selected' : '' }}>Terisi</option>
                                                            <option value="booked" {{ $r->status === 'booked' ? 'selected' : '' }}>Dibooking</option>
                                                            <option value="maintenance" {{ $r->status === 'maintenance' ? 'selected' : '' }}>Perbaikan / Renovasi</option>
                                                        </select>
                                                    </div>
                                                    <div class="form-group mb-0">
                                                        <label>Deskripsi Tambahan</label>
                                                        <textarea class="form-control" name="description" rows="2">{{ $r->description }}</textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="fa fa-bed fa-3x mb-3 text-black-50 d-block"></i>
                                            Belum ada kamar individual yang didaftarkan pada kos ini.<br>
                                            <small>Tambahkan kamar pertama Anda dengan menekan tombol <strong>+ Tambah Kamar</strong> di atas.</small>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Modal Tambah Kamar -->
<div class="modal fade" id="addRoomModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('owner.kos.rooms.store', $kos->slug) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Tambah Kamar Baru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Nomor Kamar <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="room_number" placeholder="Contoh: 101, A-1, Lt1-02" required>
                </div>
                <div class="form-group">
                    <label>Nama / Label Kamar</label>
                    <input type="text" class="form-control" name="room_name" placeholder="Contoh: Kamar Depan Timur">
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Lantai</label>
                        <input type="text" class="form-control" name="floor" placeholder="Contoh: Lantai 1">
                    </div>
                    <div class="col-6 form-group">
                        <label>Tipe Kamar</label>
                        <input type="text" class="form-control" name="type" placeholder="Contoh: Standard">
                    </div>
                </div>
                <div class="form-group">
                    <label>Harga Khusus Kamar (Opsional)</label>
                    <input type="number" class="form-control" name="price" placeholder="Default: Rp {{ number_format($kos->price, 0, ',', '.') }}">
                </div>
                <div class="form-group">
                    <label>Status Awal <span class="text-danger">*</span></label>
                    <select class="form-control" name="status" required>
                        <option value="available" selected>Tersedia</option>
                        <option value="occupied">Terisi</option>
                        <option value="booked">Dibooking</option>
                        <option value="maintenance">Perbaikan / Renovasi</option>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label>Deskripsi Tambahan</label>
                    <textarea class="form-control" name="description" rows="2" placeholder="Catatan fasilitas khusus kamar ini..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah Kamar</button>
            </div>
        </form>
    </div>
</div>
@endsection
