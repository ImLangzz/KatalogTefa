<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'store_name', 'name', 'category', 'description', 'price', 'price_unit', 'availability', 'phone', 'address', 'latitude', 'longitude', 'images', 'status', 'restoration_terms', 'restoration_terms_updated_by', 'restoration_terms_updated_at'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'price' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'restoration_terms_updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(UserReport::class);
    }

    public function restorationRequests(): HasMany
    {
        return $this->hasMany(ProductRestorationRequest::class)->latest();
    }

    public function restorationTermsAuthor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restoration_terms_updated_by');
    }

    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->where('status', 'published')
            ->whereHas('user', function (Builder $userQuery): void {
                $userQuery->where('role', 'seller')
                    ->whereHas('licenseApplications', function (Builder $licenseQuery): void {
                        $licenseQuery->where('status', 'approved');
                    });
            });
    }
}
