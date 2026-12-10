<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DamageClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_id',
        'rental_unit_allocation_id',
        'claim_code',
        'incident_type',
        'missing_component_deadline',
        'payment_due_date',
        'replacement_loan_provided',
        'total_claim_amount',
        'paid_amount',
        'status',
        'notes',
        'created_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'missing_component_deadline' => 'date',
            'payment_due_date' => 'date',
            'replacement_loan_provided' => 'boolean',
            'total_claim_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(RentalUnitAllocation::class, 'rental_unit_allocation_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_admin_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DamageClaimItem::class);
    }

    public function isSettled(): bool
    {
        return $this->status === 'settled';
    }
}
