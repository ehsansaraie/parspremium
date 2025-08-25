<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'product_name',
        'variant_name',
        'sku',
        'quantity',
        'unit_price',
        'total_price',
        'raw_price',
        'total_raw_price',
        'discount_amount',
        'discount_percentage',
        'variant_attributes',
        'form_attributes',
        'image_url',
        'status',
        'notes',
    ];

    protected $casts = [
        'variant_attributes' => 'array',
        'form_attributes' => 'array',
        'unit_price' => 'integer',
        'total_price' => 'integer',
        'raw_price' => 'integer',
        'total_raw_price' => 'integer',
        'discount_amount' => 'integer',
        'discount_percentage' => 'decimal:2',
        'quantity' => 'integer',
    ];

    /**
     * Get the order that owns this invoice item
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the product associated with this invoice item
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the product variant associated with this invoice item
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
