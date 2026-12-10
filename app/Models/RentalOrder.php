<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RentalOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'channel',
        'customer_id',
        'customer_profile_id',
        'walkin_customer_name',
        'walkin_customer_phone',
        'walkin_instagram',
        'created_by_admin_id',
        'hold_expires_at',
        'payment_status',
        'payment_gateway_ref',
        'subtotal',
        'total_amount',
        'dp_amount_required',
        'dp_paid_amount',
        'balance_due',
        'pickup_photo_path',
        'terms_accepted_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'hold_expires_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'dp_amount_required' => 'decimal:2',
            'dp_paid_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }

    public function customerProfile(): BelongsTo
    {
        return $this->belongsTo(CustomerProfile::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_admin_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }

    public function collaterals(): HasMany
    {
        return $this->hasMany(RentalCollateral::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function cancellation(): HasOne
    {
        return $this->hasOne(RentalCancellation::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function isPaid(): bool
    {
        return in_array($this->payment_status, ['paid', 'fully_paid'], true);
    }

    public function isDpPaid(): bool
    {
        return $this->payment_status === 'dp_paid';
    }

    public function isFullyPaid(): bool
    {
        return in_array($this->payment_status, ['paid', 'fully_paid'], true);
    }

    public function isUnpaid(): bool
    {
        return $this->payment_status === 'unpaid';
    }
}
