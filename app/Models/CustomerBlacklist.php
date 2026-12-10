<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerBlacklist extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_profile_id',
        'identifier_nik',
        'identifier_phone',
        'identifier_instagram',
        'reason_category',
        'description',
        'evidence_path',
        'status',
        'proposed_by_user_id',
        'approved_by_owner_id',
        'approved_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function customerProfile(): BelongsTo
    {
        return $this->belongsTo(CustomerProfile::class);
    }

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by_user_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_owner_id')
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
