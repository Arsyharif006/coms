<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use SoftDeletes;
    protected $fillable = ['item_code', 'item_name', 'inventory_category_id', 'unit', 'current_stock', 'minimum_stock', 'description'];
    public function category()
    {
        return $this->belongsTo(InventoryCategory::class, 'inventory_category_id');
    }
    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class, 'inventory_item_id');
    }
    public function getIsLowStockAttribute()
    {
        return $this->current_stock <= $this->minimum_stock;
    }
    public function getStockStatusAttribute()
    {
        if ($this->current_stock == 0) return 'habis';
        if ($this->is_low_stock) return 'low';
        return 'aman';
    }
}
