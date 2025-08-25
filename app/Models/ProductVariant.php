<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'sazito_variant_id',
        'sku',
        'price',
        'stock_number',
        'is_stock_managed',
        'enabled',
        'sort_index',
        'attributes',
        'has_pre_made_accounts',
        'last_synced_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_stock_managed' => 'boolean',
        'enabled' => 'boolean',
        'attributes' => 'array',
        'has_pre_made_accounts' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    /**
     * Get the product that owns this variant.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the orders for this variant.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the pre-made accounts for this variant.
     */
    public function preMadeAccounts(): HasMany
    {
        return $this->hasMany(PreMadeAccount::class);
    }

    /**
     * Get only available pre-made accounts for this variant (active, not expired, below max usage).
     */
    public function availablePreMadeAccounts(): HasMany
    {
        return $this->hasMany(PreMadeAccount::class)->available();
    }

    /**
     * Get the operator assignments for this variant.
     */
    public function operatorAssignments(): HasMany
    {
        return $this->hasMany(OperatorProductAssignment::class);
    }

    /**
     * Get the assigned operators for this variant.
     */
    public function operators()
    {
        return $this->belongsToMany(TodoistOperator::class, 'operator_product_assignments', 'product_variant_id', 'todoist_operator_id')
            ->withPivot('is_active', 'priority')
            ->wherePivot('is_active', true)
            ->orderByPivot('priority', 'asc');
    }

    /**
     * Recalculate and persist whether this variant has any available pre-made accounts.
     */
    public function recalculateHasPreMadeAccounts(): void
    {
        $hasAvailableAccounts = PreMadeAccount::available()
            ->where('product_variant_id', $this->id)
            ->exists();

        if ((bool) $this->has_pre_made_accounts !== $hasAvailableAccounts) {
            // Avoid firing events to prevent potential loops
            $this->forceFill(['has_pre_made_accounts' => $hasAvailableAccounts])->saveQuietly();
        }
    }
}
