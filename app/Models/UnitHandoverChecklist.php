<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitHandoverChecklist extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'rental_unit_allocation_id',
        'phase',
        'inclusion_name',
        'expected_qty',
        'actual_qty',
        'is_ok',
        'condition_note',
        'checked_by_admin_id',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_qty' => 'integer',
            'actual_qty' => 'integer',
            'is_ok' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(RentalUnitAllocation::class, 'rental_unit_allocation_id');
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by_admin_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }
}
