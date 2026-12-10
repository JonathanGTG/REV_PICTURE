<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalCollateral extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'rental_order_id',
        'document_type',
        'document_number',
        'holder_name',
        'document_photo_path',
        'status',
        'received_at',
        'returned_at',
        'handled_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function rentalOrder(): BelongsTo
    {
        return $this->belongsTo(RentalOrder::class);
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_admin_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }
}
