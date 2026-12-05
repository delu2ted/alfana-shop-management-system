<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductUnit extends Model
{
    protected $fillable = [
        'product_id',
        'unit_name',
        'conversion_factor',
        'is_base_unit',
        'is_purchase_unit',
        'is_sale_unit',
    ];

    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:3',
            'is_base_unit' => 'boolean',
            'is_purchase_unit' => 'boolean',
            'is_sale_unit' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}