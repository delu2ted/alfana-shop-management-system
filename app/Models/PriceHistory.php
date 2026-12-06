<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceHistory extends Model
{
    protected $fillable = [
        'product_id',
        'product_unit_id',
        'old_selling_price',
        'new_selling_price',
        'effective_date',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'old_selling_price' => 'decimal:2',
            'new_selling_price' => 'decimal:2',
            'effective_date' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }
}
