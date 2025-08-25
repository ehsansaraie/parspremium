<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperatorProductAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'todoist_operator_id',
        'product_variant_id',
        'is_active',
        'priority',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the operator for this assignment.
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(TodoistOperator::class, 'todoist_operator_id');
    }

    /**
     * Get the product variant for this assignment.
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
