<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'full_name',
        'nik',
        'phone_whatsapp',
        'instagram_handle',
        'address',
        'terms_accepted_at',
        'terms_version',
        'is_blacklisted',
        'customer_type',
        'company_name',
        'company_npwp',
        'pic_position',
        'corporate_po_number',
        'corporate_doc_url',
        'is_corporate_verified',
        'corporate_verified_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'terms_accepted_at' => 'datetime',
            'is_blacklisted' => 'boolean',
            'is_corporate_verified' => 'boolean',
        ];
    }

    public function isCorporate(): bool
    {
        return $this->customer_type === 'corporate_agency';
    }

    public function isProductionHouse(): bool
    {
        return $this->customer_type === 'production_house';
    }

    public function isB2B(): bool
    {
        return in_array($this->customer_type, ['corporate_agency', 'production_house'], true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active']);
    }

    public function blacklists(): HasMany
    {
        return $this->hasMany(CustomerBlacklist::class);
    }

    public function rentalOrders(): HasMany
    {
        return $this->hasMany(RentalOrder::class);
    }
}
