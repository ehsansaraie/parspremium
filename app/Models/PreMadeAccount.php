<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreMadeAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_variant_id',
        'username',
        'password',
        'description',
        'max_usage_count',
        'current_usage_count',
        'expires_at',
        'is_active',
        'last_used_at',
    ];

    protected $casts = [
        'expires_at' => 'date',
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    /**
     * Get the product variant for this account.
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Scope a query to only include available accounts.
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->whereRaw('current_usage_count < max_usage_count');
    }

    /**
     * Get an available account for the given product variant.
     */
    public static function getAvailableAccount($productVariantId)
    {
        return self::available()
            ->where('product_variant_id', $productVariantId)
            ->orderBy('current_usage_count', 'asc')
            ->orderBy('created_at', 'asc')
            ->first();
    }

    protected static function booted(): void
    {
        // Recalculate parent variant flag whenever accounts change in a way that affects availability
        static::created(function (PreMadeAccount $account) {
            optional($account->productVariant)->recalculateHasPreMadeAccounts();
        });

        static::updated(function (PreMadeAccount $account) {
            // Only recalc when relevant fields change
            if ($account->wasChanged(['is_active', 'expires_at', 'current_usage_count', 'max_usage_count', 'product_variant_id'])) {
                optional(
                    $account->getOriginal('product_variant_id')
                    ? ProductVariant::find($account->getOriginal('product_variant_id'))
                    : null
                )?->recalculateHasPreMadeAccounts();

                optional($account->productVariant)->recalculateHasPreMadeAccounts();
            }
        });

        static::deleted(function (PreMadeAccount $account) {
            optional($account->productVariant)->recalculateHasPreMadeAccounts();
        });
    }
}
