<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'rental_order_id',
        'receipt_number',
        'snapshot_payload',
        'print_count',
        'printed_by_user_id',
        'printed_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot_payload' => 'array',
            'print_count' => 'integer',
            'printed_at' => 'datetime',
        ];
    }

    public function rentalOrder(): BelongsTo
    {
        return $this->belongsTo(RentalOrder::class);
    }

    public function printedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by_user_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }
}
