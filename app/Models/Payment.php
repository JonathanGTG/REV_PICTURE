<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_order_id',
        'rental_id',
        'damage_claim_id',
        'payment_type',
        'method',
        'amount',
        'proof_image_path',
        'status',
        'verified_by_admin_id',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function rentalOrder(): BelongsTo
    {
        return $this->belongsTo(RentalOrder::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_admin_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }
}
