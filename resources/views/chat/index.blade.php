@php
    $isOwner = auth()->check() && auth()->user()->isOwner();
    $layout = $isOwner ? 'layouts.owner' : 'layouts.app';
@endphp

@extends($layout)

@section('title', 'Pesan & Obrolan - PUSATKOS')

@if($isOwner)
    @section('owner-content')
@else
    @section('content')
    <div class="ts-page-wrapper ts-has-bokeh-bg" id="page-top">
        @include('partials.navbar')
        @include('partials.alert')
@endif

<main id="ts-main">
    <section class="py-5">
        <div class="container">
            <div class="mb-4">
                <span class="text-primary font-weight-bold text-uppercase small">Pesan Langsung</span>
                <h2 class="mb-1 mt-1">Obrolan & Diskusi Kos</h2>
                <p class="text-muted mb-0">Komunikasi langsung antara calon penyewa dan pemilik properti.</p>
            </div>

            <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden; min-height: 550px;">
                <div class="row no-gutters" style="min-height: 550px;">
                    <!-- Sisi Kiri: Daftar Percakapan -->
                    <div class="col-md-4 border-right bg-light" style="max-height: 600px; overflow-y: auto;">
                        <div class="p-3 border-bottom bg-white">
                            <h6 class="mb-0 font-weight-bold"><i class="fa fa-comments mr-2 text-primary"></i>Percakapan</h6>
                        </div>
                        <div class="list-group list-group-flush">
                            @forelse($conversations as $conv)
                                @php
                                    $otherUser = $isOwner ? $conv->customer : $conv->owner;
                                    $isActive = $activeConversation && $activeConversation->id === $conv->id;
                                    $showRoute = $isOwner ? route('owner.chat.show', $conv->id) : route('member.chat.show', $conv->id);
                                @endphp
                                <a href="{{ $showRoute }}" class="list-group-item list-group-item-action {{ $isActive ? 'bg-white font-weight-bold border-left-primary' : '' }}" style="{{ $isActive ? 'border-left: 4px solid #007bff;' : '' }}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="text-dark">{{ $otherUser->name ?? 'Pengguna' }}</span>
                                        <small class="text-muted">{{ $conv->last_message_at ? $conv->last_message_at->format('H:i') : '' }}</small>
                                    </div>
                                    <div class="small text-primary mb-1">
                                        <i class="fa fa-home mr-1"></i>{{ $conv->kos->title ?? 'Tanya Kos' }}
                                    </div>
                                    @if($conv->latestMessage)
                                        <div class="small text-muted text-truncate">{{ $conv->latestMessage->message }}</div>
                                    @endif
                                </a>
                            @empty
                                <div class="text-center py-5 text-muted">
                                    <i class="fa fa-comment-slash fa-2x mb-2 text-black-50 d-block"></i>
                                    Belum ada percakapan aktif.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Sisi Kanan: Area Chat -->
                    <div class="col-md-8 d-flex flex-column bg-white" style="height: 600px;">
                        @if($activeConversation)
                            @php
                                $otherUser = $isOwner ? $activeConversation->customer : $activeConversation->owner;
                                $sendRoute = $isOwner ? route('owner.chat.send', $activeConversation->id) : route('member.chat.send', $activeConversation->id);
                            @endphp
                            <!-- Header Chat -->
                            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white">
                                <div>
                                    <h6 class="mb-0 font-weight-bold">{{ $otherUser->name ?? 'Pengguna' }}</h6>
                                    @if($activeConversation->kos)
                                        <small class="text-muted">Membahas: <strong>{{ $activeConversation->kos->title }}</strong></small>
                                    @endif
                                </div>
                                @if($activeConversation->kos)
                                    <a href="{{ $isOwner ? route('owner.kos.show', $activeConversation->kos->slug) : route('member.kos.show', $activeConversation->kos->slug) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                        Lihat Kos
                                    </a>
                                @endif
                            </div>

                            <!-- Isi Pesan -->
                            <div class="flex-grow-1 p-3 overflow-auto" id="chatMessageContainer" style="background-color: #f8f9fa;">
                                @forelse($activeConversation->messages as $msg)
                                    @php $isMe = $msg->sender_id === auth()->id(); @endphp
                                    <div class="d-flex {{ $isMe ? 'justify-content-end' : 'justify-content-start' }} mb-3">
                                        <div class="p-3 rounded-lg shadow-sm" style="max-width: 75%; background-color: {{ $isMe ? '#007bff' : '#ffffff' }}; color: {{ $isMe ? '#ffffff' : '#333333' }}; border-radius: 12px;">
                                            <div style="font-size: 14px; white-space: pre-wrap;">{{ $msg->message }}</div>
                                            <div class="text-right mt-1" style="font-size: 11px; opacity: 0.8;">
                                                {{ $msg->created_at->format('H:i') }}
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-5 text-muted">
                                        Mulai percakapan dengan mengirimkan pesan di bawah ini.
                                    </div>
                                @endforelse
                            </div>

                            <!-- Form Kirim Pesan -->
                            <div class="p-3 border-top bg-white">
                                <form action="{{ $sendRoute }}" method="POST" class="d-flex">
                                    @csrf
                                    <input type="text" name="message" class="form-control mr-2" placeholder="Tulis pesan Anda..." required autocomplete="off">
                                    <button type="submit" class="btn btn-primary px-4">
                                        <i class="fa fa-paper-plane mr-1"></i> Kirim
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="d-flex flex-column justify-content-center align-items-center h-100 text-muted">
                                <i class="fa fa-comments fa-3x mb-3 text-black-50"></i>
                                <h5>Pilih percakapan untuk memulai chat</h5>
                                <p class="small">Kirim pertanyaan seputar ketersediaan kamar, aturan kos, atau jadwal survey.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

@if($isOwner)
    @endsection
@else
        @include('partials.footer')
    </div>
    @endsection
@endif

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        var container = document.getElementById('chatMessageContainer');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    });
</script>
@endpush
