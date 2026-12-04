<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'sku',
        'barcode',
        'name',
        'category',
        'unit',
        'stock_current',
        'minimum_stock',
        'description',
        'status',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'stock_current' => 'integer',
            'minimum_stock' => 'integer',
            'version' => 'integer',
        ];
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getStockStatusAttribute(): string
    {
        if ($this->stock_current === 0) {
            return 'out_of_stock';
        }

        return $this->stock_current <= $this->minimum_stock ? 'low_stock' : 'available';
    }
}
