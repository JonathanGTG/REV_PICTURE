<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'rental_id',
        'product_id',
        'product_rate_id',
        'rate_label_snapshot',
        'unit_price_snapshot',
        'quantity',
        'line_total',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_snapshot' => 'decimal:2',
            'quantity' => 'integer',
            'line_total' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productRate(): BelongsTo
    {
        return $this->belongsTo(ProductRate::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(RentalUnitAllocation::class);
    }
}
