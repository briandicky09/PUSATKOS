<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    /**
     * Biaya administrasi standar sesuai aturan project.
     */
    public const DEFAULT_ADMIN_FEE = 25000.00;

    /**
     * Generate unique booking code server-side (format: BKG-YYYYMM-XXXXX).
     */
    public static function generateBookingCode(): string
    {
        do {
            $random = strtoupper(\Illuminate\Support\Str::random(5));
            $code = 'BKG-' . now()->format('Ym') . '-' . $random;
        } while (static::where('booking_code', $code)->exists());

        return $code;
    }

    protected $fillable = [
        'customer_id',
        'kos_id',
        'room_id',
        'booking_code',
        'tenant_name',
        'tenant_phone',
        'tenant_email',
        'start_date',
        'end_date',
        'duration_months',
        'kos_price',
        'subtotal',
        'admin_fee',
        'total_amount',
        'notes',
        'status',
        'rejection_reason',
        'confirmed_at',
        'cancelled_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'duration_months' => 'integer',
            'kos_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'admin_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Customer / penyewa yang melakukan booking ini.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Kos yang dipesan.
     */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class, 'kos_id');
    }

    /**
     * Kamar spesifik yang dipesan jika ada.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * Seluruh invoice tagihan yang dihasilkan dari booking ini.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'booking_id');
    }

    /**
     * Invoice tagihan utama untuk booking ini.
     */
    public function invoice(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Invoice::class, 'booking_id');
    }

    /**
     * Ulasan terverifikasi untuk booking ini.
     */
    public function review(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Review::class, 'booking_id');
    }

    /**
     * Pengajuan perpanjangan sewa untuk booking ini.
     */
    public function leaseExtensions(): HasMany
    {
        return $this->hasMany(LeaseExtension::class, 'booking_id');
    }

    /**
     * Komplain / tiket perawatan terkait booking ini.
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'booking_id');
    }

    /**
     * Cek apakah status booking saat ini pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Apakah booking sudah kadaluarsa batas pembayarannya.
     */
    public function isExpired(): bool
    {
        if ($this->expires_at && $this->expires_at->isPast() && in_array($this->status, ['pending', 'confirmed'])) {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah booking bisa disetujui owner.
     */
    public function canBeApproved(): bool
    {
        return $this->status === 'pending' && ! $this->isExpired();
    }

    /**
     * Cek apakah booking bisa ditolak owner.
     */
    public function canBeRejected(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Cek apakah booking dapat dibayar customer.
     */
    public function canBePaid(): bool
    {
        return in_array($this->status, ['pending', 'confirmed']) && ! $this->isExpired();
    }

    /**
     * Label status bahasa Indonesia.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu Persetujuan',
            'confirmed' => 'Disetujui Owner',
            'active' => 'Aktif / Sedang Sewa',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'rejected' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }
}

