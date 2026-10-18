<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'kos_id',
        'room_number',
        'room_name',
        'floor',
        'type',
        'price',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    /**
     * Kos pemilik kamar ini.
     */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class, 'kos_id');
    }

    /**
     * Seluruh riwayat booking untuk kamar ini.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'room_id');
    }

    /**
     * Scope untuk kamar yang tersedia.
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    /**
     * Cek apakah kamar saat ini berstatus available.
     */
    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    /**
     * Harga efektif kamar (harga khusus kamar atau harga default kos).
     */
    public function getEffectivePriceAttribute(): float
    {
        return $this->price !== null ? (float) $this->price : (float) ($this->kos?->price ?? 0);
    }

    /**
     * Label status bahasa Indonesia.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'available' => 'Tersedia',
            'occupied' => 'Terisi',
            'booked' => 'Dibooking',
            'maintenance' => 'Perbaikan',
            default => ucfirst((string) $this->status),
        };
    }
}
