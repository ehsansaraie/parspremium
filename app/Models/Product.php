<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'sazito_id',
        'name',
        'product_type',
        'description',
        'enabled',
        'metadata',
        'last_synced_at',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'metadata' => 'array',
        'last_synced_at' => 'datetime',
    ];

    /**
     * Get the product variants for this product.
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Get the pre-made accounts for this product.
     */
    public function preMadeAccounts(): HasMany
    {
        return $this->hasManyThrough(PreMadeAccount::class, ProductVariant::class);
    }
}
