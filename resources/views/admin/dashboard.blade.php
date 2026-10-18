@extends('layouts.owner')

@section('title', 'Superadmin Dashboard - PUSATKOS')

@section('owner-content')
<main id="ts-main">
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                <div>
                    <span class="text-danger font-weight-bold text-uppercase small">Platform Administration</span>
                    <h2 class="mb-1 mt-1">Superadmin Dashboard</h2>
                    <p class="text-muted mb-0">Pengawasan platform, moderasi properti, dan verifikasi listing kos.</p>
                </div>
                <a href="{{ route('admin.moderasi') }}" class="btn btn-danger">
                    <i class="fa fa-shield-alt mr-1"></i> Moderasi Listing Kos
                </a>
            </div>

            @include('partials.alert')

            <div class="row mb-4">
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Properti</p>
                            <h3 class="mb-0">{{ $totalKos }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <p class="text-muted mb-1">Menunggu Moderasi</p>
                            <h3 class="mb-0 text-warning">{{ $pendingKos }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <p class="text-muted mb-1">Listing Terverifikasi</p>
                            <h3 class="mb-0 text-success">{{ $verifiedKos }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Pengguna</p>
                            <h3 class="mb-0 text-primary">{{ $totalUsers }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 font-weight-bold">Listing Kos Terbaru</h5>
                    <a href="{{ route('admin.moderasi') }}" class="small">Lihat Semua</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="thead-light">
                                <tr>
                                    <th class="pl-4">Nama Kos</th>
                                    <th>Pemilik</th>
                                    <th>Kota</th>
                                    <th>Harga</th>
                                    <th>Status Moderasi</th>
                                    <th class="pr-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentKos as $k)
                                    <tr>
                                        <td class="pl-4">
                                            <strong>{{ $k->title }}</strong>
                                            <div class="small text-muted">{{ $k->created_at->format('d M Y') }}</div>
                                        </td>
                                        <td>{{ $k->owner->name ?? '-' }}</td>
                                        <td>{{ $k->city }}</td>
                                        <td>Rp {{ number_format($k->price, 0, ',', '.') }}</td>
                                        <td>
                                            @if($k->verification_status === 'verified')
                                                <span class="badge badge-success px-2 py-1"><i class="fa fa-check-circle mr-1"></i>Terverifikasi</span>
                                            @elseif($k->verification_status === 'pending')
                                                <span class="badge badge-warning px-2 py-1"><i class="fa fa-clock mr-1"></i>Menunggu Verifikasi</span>
                                            @else
                                                <span class="badge badge-danger px-2 py-1"><i class="fa fa-times-circle mr-1"></i>Ditolak</span>
                                            @endif
                                        </td>
                                        <td class="pr-4 text-center">
                                            <a href="{{ route('kos.show', $k->slug) }}" target="_blank" class="btn btn-sm btn-outline-primary mr-1">Preview</a>
                                            @if($k->verification_status !== 'verified')
                                                <form action="{{ route('admin.kos.verify', $k->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success">Verifikasi</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>
@endsection
