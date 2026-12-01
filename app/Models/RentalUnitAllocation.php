<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RentalUnitAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_item_id',
        'product_unit_id',
        'original_product_unit_id',
        'substitution_reason',
        'custom_buffer_minutes',
        'rental_period',
        'allocation_status',
    ];

    protected function casts(): array
    {
        return [
            'custom_buffer_minutes' => 'integer',
        ];
    }

    public function rentalItem(): BelongsTo
    {
        return $this->belongsTo(RentalItem::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function originalProductUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'original_product_unit_id');
    }

    public function handoverChecklists(): HasMany
    {
        return $this->hasMany(UnitHandoverChecklist::class);
    }

    public function damageClaim(): HasOne
    {
        return $this->hasOne(DamageClaim::class);
    }
}
