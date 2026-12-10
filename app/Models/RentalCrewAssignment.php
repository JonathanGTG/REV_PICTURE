<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalCrewAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_id',
        'crew_user_id',
        'crew_role_title',
        'job_tier',
        'billing_type',
        'customer_fee_charged',
        'agreed_crew_honorarium',
        'assignment_period',
        'assignment_status',
        'confirmation_status',
        'payout_status',
        'assigned_by_owner_id',
        'payout_approved_by_owner_id',
        'payout_date',
        'payout_financial_tx_id',
        'daily_fee_snapshot',
        'total_fee_charged',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'daily_fee_snapshot' => 'decimal:2',
            'total_fee_charged' => 'decimal:2',
            'customer_fee_charged' => 'decimal:2',
            'agreed_crew_honorarium' => 'decimal:2',
            'payout_date' => 'datetime',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(User::class, 'crew_user_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }

    public function assignedByOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_owner_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }

    public function payoutApprovedByOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payout_approved_by_owner_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }
}
