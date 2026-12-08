<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    protected $fillable = ['transaction_code', 'inventory_item_id', 'transaction_type', 'quantity', 'stock_before', 'stock_after', 'transaction_date', 'notes', 'created_by'];
    protected $casts = ['transaction_date' => 'date'];
    public function item()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
