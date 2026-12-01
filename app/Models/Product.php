<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'brand',
        'description',
        'thumbnail_path',
        'is_package',
        'requires_operator',
        'required_crew_count',
        'crew_daily_fee',
        'is_water_prohibited',
        'exclusion_note',
        'specifications',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_package' => 'boolean',
            'requires_operator' => 'boolean',
            'required_crew_count' => 'integer',
            'crew_daily_fee' => 'decimal:2',
            'is_water_prohibited' => 'boolean',
            'is_active' => 'boolean',
            'specifications' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ProductRate::class);
    }

    public function inclusions(): HasMany
    {
        return $this->hasMany(ProductInclusion::class);
    }

    public function includedIn(): HasMany
    {
        return $this->hasMany(ProductInclusion::class, 'included_product_id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class);
    }

    public function packageComponents(): HasMany
    {
        return $this->hasMany(PackageItem::class, 'package_product_id');
    }

    public function parentPackages(): HasMany
    {
        return $this->hasMany(PackageItem::class, 'component_product_id');
    }

    public function rentalItems(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }

    public function rateFor(string $rateCode): ?ProductRate
    {
        return $this->rates->firstWhere('rate_code', $rateCode);
    }

    public function imageUrl(int $width = 800): string
    {
        if (! empty($this->thumbnail_path)) {
            if (str_starts_with($this->thumbnail_path, 'http')) {
                return str_contains($this->thumbnail_path, '?')
                    ? $this->thumbnail_path
                    : "{$this->thumbnail_path}?auto=format&fit=crop&w={$width}&q=80";
            }

            return asset($this->thumbnail_path);
        }

        return "https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w={$width}&q=80";
    }
}
