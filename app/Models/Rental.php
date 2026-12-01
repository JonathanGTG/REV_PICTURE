<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rental extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_order_id',
        'sub_booking_code',
        'duration_type',
        'rental_days_count',
        'start_at',
        'due_at',
        'returned_at',
        'status',
        'late_fee_hourly_rate_pct',
        'late_fee_amount',
        'damage_fee_amount',
        'subtotal',
        'total_amount',
        'packing_slip_signed',
        'packing_slip_signed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'rental_days_count' => 'integer',
            'start_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'late_fee_hourly_rate_pct' => 'decimal:2',
            'late_fee_amount' => 'decimal:2',
            'damage_fee_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'packing_slip_signed' => 'boolean',
            'packing_slip_signed_at' => 'datetime',
        ];
    }

    public function rentalOrder(): BelongsTo
    {
        return $this->belongsTo(RentalOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }

    public function damageClaims(): HasMany
    {
        return $this->hasMany(DamageClaim::class);
    }

    public function crewAssignments(): HasMany
    {
        return $this->hasMany(RentalCrewAssignment::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['confirmed', 'active_rented', 'partial_return']);
    }
}
