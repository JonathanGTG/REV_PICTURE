<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DamageClaimItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'damage_claim_id',
        'charge_type',
        'description',
        'weekend_period_start',
        'weekend_period_end',
        'amount',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'weekend_period_start' => 'date',
            'weekend_period_end' => 'date',
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function damageClaim(): BelongsTo
    {
        return $this->belongsTo(DamageClaim::class);
    }
}
