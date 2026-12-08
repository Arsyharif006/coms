<?php

namespace App\Http\Controllers;

use App\Models\{StockTransaction, InventoryItem};
use App\Services\InventoryService;
use Illuminate\Http\Request;

class StockTransactionController extends Controller
{
    public function index(Request $r)
    {
        $trx = StockTransaction::with(['item', 'creator'])->when($r->search, fn($q) => $q->where('transaction_code', 'like', "%{$r->search}%"))->when($r->type, fn($q) => $q->where('transaction_type', $r->type))->when($r->date_from, fn($q) => $q->whereDate('transaction_date', '>=', $r->date_from))->when($r->date_to, fn($q) => $q->whereDate('transaction_date', '<=', $r->date_to))->latest()->paginate(15)->withQueryString();
        $in = StockTransaction::whereDate('transaction_date', today())->where('transaction_type', 'stock_in')->sum('quantity');
        $out = StockTransaction::whereDate('transaction_date', today())->where('transaction_type', 'stock_out')->sum('quantity');
        return view('stock_transactions.index', compact('trx', 'in', 'out'));
    }
    public function create(Request $r)
    {
        return view('stock_transactions.form', ['items' => InventoryItem::orderBy('item_name')->get(), 'selItem' => $r->item_id, 'selType' => $r->type ?? 'stock_in']);
    }
    public function store(Request $r, InventoryService $svc)
    {
        $d = $r->validate(['inventory_item_id' => 'required|exists:inventory_items,id', 'transaction_type' => 'required|in:stock_in,stock_out', 'quantity' => 'required|integer|min:1|max:100000', 'transaction_date' => 'required|date', 'notes' => 'nullable|max:255']);
        try {
            if ($d['transaction_type'] == 'stock_in') $svc->stockIn($d['inventory_item_id'], $d['quantity'], $d['transaction_date'], $d['notes'] ?? null, auth()->id());
            else $svc->stockOut($d['inventory_item_id'], $d['quantity'], $d['transaction_date'], $d['notes'] ?? null, auth()->id());
            return redirect()->route('stock-transactions.index')->with('success', 'Transaksi stok berhasil dicatat');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
    public function show(StockTransaction $stockTransaction)
    {
        $stockTransaction->load(['item', 'creator']);
        return view('stock_transactions.show', compact('stockTransaction'));
    }
}
