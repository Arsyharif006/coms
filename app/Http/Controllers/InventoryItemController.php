<?php

namespace App\Http\Controllers;

use App\Models\{InventoryItem, InventoryCategory};
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryItemController extends Controller
{
    public function index(Request $r)
    {
        $q = InventoryItem::with('category')->when($r->search, fn($x) => $x->where('item_name', 'like', "%{$r->search}%")->orWhere('item_code', 'like', "%{$r->search}%"))->when($r->category_id, fn($x) => $x->where('inventory_category_id', $r->category_id));
        if ($r->stock_filter == 'low') $q->whereColumn('current_stock', '<=', 'minimum_stock')->where('current_stock', '>', 0);
        if ($r->stock_filter == 'out') $q->where('current_stock', 0);
        if ($r->stock_filter == 'aman') $q->whereColumn('current_stock', '>', 'minimum_stock');
        $items = $q->latest()->paginate(12)->withQueryString();
        $stats = ['total' => InventoryItem::count(), 'stock' => InventoryItem::sum('current_stock'), 'low' => InventoryItem::whereColumn('current_stock', '<=', 'minimum_stock')->count(), 'out' => InventoryItem::where('current_stock', 0)->count()];
        return view('inventory_items.index', ['items' => $items, 'cats' => InventoryCategory::all(), 'stats' => $stats]);
    }
    public function create()
    {
        return view('inventory_items.form', ['item' => new InventoryItem(), 'cats' => InventoryCategory::all()]);
    }
    public function store(Request $r, InventoryService $svc)
    {
        $d = $r->validate(['item_name' => 'required|max:100', 'inventory_category_id' => 'nullable|exists:inventory_categories,id', 'unit' => 'required|max:20', 'minimum_stock' => 'required|integer|min:0', 'initial_stock' => 'nullable|integer|min:0', 'description' => 'nullable']);
        $num = InventoryItem::withTrashed()->max('id') + 1;
        $code = 'ITM-' . str_pad($num, 3, '0', STR_PAD_LEFT);
        $item = InventoryItem::create(['item_code' => $code, 'item_name' => $d['item_name'], 'inventory_category_id' => $d['inventory_category_id'] ?? null, 'unit' => $d['unit'], 'minimum_stock' => $d['minimum_stock'], 'current_stock' => 0, 'description' => $d['description'] ?? null]);
        if (!empty($d['initial_stock'])) $svc->stockIn($item->id, $d['initial_stock'], date('Y-m-d'), 'Stok awal', auth()->id());
        return redirect()->route('inventory-items.index')->with('success', 'Barang ' . $code . ' ditambahkan');
    }
    public function show(InventoryItem $inventoryItem)
    {
        $inventoryItem->load(['category', 'stockTransactions.creator']);
        return view('inventory_items.show', ['item' => $inventoryItem]);
    }
    public function edit(InventoryItem $inventoryItem)
    {
        return view('inventory_items.form', ['item' => $inventoryItem, 'cats' => InventoryCategory::all()]);
    }
    public function update(Request $r, InventoryItem $inventoryItem)
    {
        $d = $r->validate(['item_name' => 'required|max:100', 'inventory_category_id' => 'nullable|exists:inventory_categories,id', 'unit' => 'required|max:20', 'minimum_stock' => 'required|integer|min:0', 'description' => 'nullable']);
        $inventoryItem->update($d);
        return redirect()->route('inventory-items.index')->with('success', 'Barang diupdate');
    }
    public function destroy(InventoryItem $inventoryItem)
    {
        if ($inventoryItem->stockTransactions()->exists()) return back()->with('error', 'Tidak bisa hapus: memiliki riwayat stok');
        $inventoryItem->delete();
        return back()->with('success', 'Barang dihapus');
    }
}
