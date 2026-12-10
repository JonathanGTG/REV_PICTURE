<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalCancellation extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'rental_order_id',
        'cancellation_type',
        'cancelled_at',
        'days_before_start',
        'fee_percentage',
        'fee_amount',
        'refund_amount',
        'reason',
        'processed_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'cancelled_at' => 'datetime',
            'days_before_start' => 'integer',
            'fee_percentage' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'refund_amount' => 'decimal:2',
        ];
    }

    public function rentalOrder(): BelongsTo
    {
        return $this->belongsTo(RentalOrder::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by_admin_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }
}
