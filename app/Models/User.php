<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'google_id',
        'avatar',
        'phone',
        'password',
        'role',
        'is_active',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCrew(): bool
    {
        return $this->role === 'crew';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function crewAssignments(): HasMany
    {
        return $this->hasMany(RentalCrewAssignment::class, 'crew_user_id');
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function rentalOrders(): HasMany
    {
        return $this->hasMany(RentalOrder::class, 'customer_id');
    }

    public function handledRentalOrders(): HasMany
    {
        return $this->hasMany(RentalOrder::class, 'created_by_admin_id');
    }

    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'recorded_by_user_id');
    }

    public function proposedBlacklists(): HasMany
    {
        return $this->hasMany(CustomerBlacklist::class, 'proposed_by_user_id');
    }

    public function approvedBlacklists(): HasMany
    {
        return $this->hasMany(CustomerBlacklist::class, 'approved_by_owner_id');
    }
}
