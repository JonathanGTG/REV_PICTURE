<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'unit_code',
        'serial_number',
        'condition_status',
        'default_buffer_minutes',
        'acquired_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'default_buffer_minutes' => 'integer',
            'acquired_at' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(RentalUnitAllocation::class);
    }

    public function inventoryLogs(): HasMany
    {
        return $this->hasMany(InventoryLog::class);
    }

    public function isAvailable(): bool
    {
        return $this->condition_status === 'available';
    }
}
