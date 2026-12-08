<?php

namespace App\Services;

use App\Models\{InventoryItem, StockTransaction};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class InventoryService
{
    public function stockIn(int $itemId, int $qty, string $date, ?string $notes, $userId)
    {
        return $this->process($itemId, $qty, 'stock_in', $date, $notes, $userId);
    }
    public function stockOut(int $itemId, int $qty, string $date, ?string $notes, $userId)
    {
        return $this->process($itemId, $qty, 'stock_out', $date, $notes, $userId);
    }
    protected function process(int $itemId, int $qty, string $type, string $date, ?string $notes, $userId)
    {
        if ($qty <= 0) throw new Exception('Quantity harus lebih dari 0');
        return DB::transaction(function () use ($itemId, $qty, $type, $date, $notes, $userId) {
            $item = InventoryItem::where('id', $itemId)->lockForUpdate()->firstOrFail();
            $before = $item->current_stock;
            if ($type == 'stock_in') $after = $before + $qty;
            else {
                if ($qty > $before) throw new Exception('Stok tidak cukup! Sisa ' . $before . ' ' . $item->unit);
                $after = $before - $qty;
            }
            do {
                $code = 'ST-' . date('Ymd', strtotime($date)) . '-' . strtoupper(Str::random(5));
            } while (StockTransaction::where('transaction_code', $code)->exists());
            $trx = StockTransaction::create(['transaction_code' => $code, 'inventory_item_id' => $item->id, 'transaction_type' => $type, 'quantity' => $qty, 'stock_before' => $before, 'stock_after' => $after, 'transaction_date' => $date, 'notes' => $notes, 'created_by' => $userId]);
            $item->update(['current_stock' => $after]);
            return $trx;
        });
    }
}
