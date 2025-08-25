<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TodoistOperator extends Model
{
    use HasFactory;

    protected $fillable = [
        'todoist_id',
        'name',
        'email',
        'is_active',
        'current_task_count',
        'last_assigned_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_assigned_at' => 'datetime',
    ];

    /**
     * Scope a query to only include active operators.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the operator with the least number of tasks.
     */
    public static function getLeastBusyOperator()
    {
        return self::active()
            ->orderBy('current_task_count', 'asc')
            ->orderBy('last_assigned_at', 'asc')
            ->first();
    }

    /**
     * Get the product assignments for this operator.
     */
    public function productAssignments()
    {
        return $this->hasMany(OperatorProductAssignment::class, 'todoist_operator_id');
    }

    /**
     * Get the assigned product variants for this operator.
     */
    public function assignedProducts()
    {
        return $this->belongsToMany(ProductVariant::class, 'operator_product_assignments', 'todoist_operator_id', 'product_variant_id')
            ->withPivot('is_active', 'priority')
            ->wherePivot('is_active', true)
            ->orderByPivot('priority', 'asc');
    }
}
