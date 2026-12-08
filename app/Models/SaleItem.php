<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_id',
        'product_unit_id',
        'quantity',
        'conversion_factor',
        'base_quantity',
        'unit_selling_price',
        'original_unit_selling_price',
        'price_adjustment_reason',
        'price_adjusted_by',
        'total_price',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'conversion_factor' => 'decimal:3',
            'base_quantity' => 'decimal:3',
            'unit_selling_price' => 'decimal:2',
            'original_unit_selling_price' => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function batchAllocations(): HasMany
    {
        return $this->hasMany(SaleItemBatchAllocation::class);
    }

    public function priceAdjustedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'price_adjusted_by');
    }
}