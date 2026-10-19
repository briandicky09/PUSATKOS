<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kos extends Model
{
    use SoftDeletes;

    protected $table = 'kos';

    protected $fillable = [
        'owner_id',
        'title',
        'slug',
        'description',
        'price',
        'type',
        'city',
        'address',
        'thumbnail',
        'status',
        'verification_status',
        'verified_at',
        'rejection_note',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Pemilik properti kos ini.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Seluruh fasilitas yang dimiliki oleh kos ini.
     */
    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'facility_kos');
    }

    /**
     * Seluruh foto galeri milik kos ini terurut berdasarkan sort_order.
     */
    public function photos(): HasMany
    {
        return $this->hasMany(KosPhoto::class, 'kos_id')->orderBy('sort_order', 'asc');
    }

    /**
     * Seluruh kamar inventaris milik kos ini.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'kos_id')->orderBy('room_number', 'asc');
    }

    /**
     * Seluruh ulasan terverifikasi milik kos ini.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'kos_id')->latest();
    }

    /**
     * Seluruh jadwal survey untuk kos ini.
     */
    public function surveys(): HasMany
    {
        return $this->hasMany(Survey::class, 'kos_id')->latest();
    }

    /**
     * Seluruh komplain atau laporan kerusakan fasilitas.
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'kos_id')->latest();
    }

    /**
     * Percakapan chat terkait kos ini.
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'kos_id');
    }

    /**
     * Seluruh pemesanan / booking yang terjadi pada kos ini.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'kos_id');
    }

    /**
     * Seluruh entri favorit untuk kos ini.
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'kos_id');
    }

    /**
     * Pengguna yang memfavoritkan kos ini.
     */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites', 'kos_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * Seluruh invoice tagihan yang terkait dengan kos ini.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'kos_id');
    }

    /**
     * Scope untuk kos yang aktif saja.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Accessor thumbnail default jika kosong.
     */
    public function getThumbnailAttribute($value): string
    {
        return $value ?: 'assets/img/kos/1.png';
    }

    /**
     * Accessor jumlah kamar yang tersedia.
     */
    public function getAvailableRoomsAttribute(): int
    {
        if ($this->relationLoaded('rooms')) {
            $total = $this->rooms->where('status', 'available')->count();
            return $total;
        }

        $count = $this->rooms()->where('status', 'available')->count();
        if ($count > 0) {
            return $count;
        }

        // Jika belum ada kamar terdaftar di tabel rooms, fallback ke 1 jika status active
        return $this->status === 'active' ? 1 : 0;
    }

    /**
     * Accessor total kamar.
     */
    public function getTotalRoomsAttribute(): int
    {
        if ($this->relationLoaded('rooms')) {
            return $this->rooms->count();
        }

        return $this->rooms()->count();
    }

    /**
     * Accessor rating rata-rata dari review riil di database.
     */
    public function getRatingAttribute(): float
    {
        if ($this->relationLoaded('reviews')) {
            $avg = $this->reviews->avg('rating');
            return $avg ? round((float) $avg, 1) : 0.0;
        }

        $avg = $this->reviews()->avg('rating');
        return $avg ? round((float) $avg, 1) : 0.0;
    }

    /**
     * Accessor total review dari database.
     */
    public function getReviewCountAttribute(): int
    {
        if ($this->relationLoaded('reviews')) {
            return $this->reviews->count();
        }

        return $this->reviews()->count();
    }

    /**
     * Accessor nama pemilik untuk tampilan view.
     */
    public function getOwnerNameAttribute(): ?string
    {
        return $this->owner?->name;
    }

    /**
     * Accessor nomor telepon pemilik.
     */
    public function getOwnerPhoneAttribute(): ?string
    {
        return $this->owner?->phone;
    }

    /**
     * Accessor email pemilik.
     */
    public function getOwnerEmailAttribute(): ?string
    {
        return $this->owner?->email;
    }

    /**
     * Accessor label status bahasa Indonesia.
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->status === 'active' ? 'Aktif' : 'Nonaktif';
    }
}
