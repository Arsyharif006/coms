<?php

namespace App\Http\Controllers;

use App\Models\InventoryCategory;
use Illuminate\Http\Request;

class InventoryCategoryController extends Controller
{
    public function index(Request $r)
    {
        $cats = InventoryCategory::withCount('items')->when($r->search, fn($q) => $q->where('name', 'like', "%{$r->search}%"))->paginate(10);
        return view('inventory_categories.index', compact('cats'));
    }
    public function create()
    {
        return view('inventory_categories.form', ['cat' => new InventoryCategory()]);
    }
    public function store(Request $r)
    {
        InventoryCategory::create($r->validate(['name' => 'required|unique:inventory_categories|max:50', 'description' => 'nullable']));
        return redirect()->route('inventory-categories.index')->with('success', 'Kategori dibuat');
    }
    public function edit(InventoryCategory $inventoryCategory)
    {
        return view('inventory_categories.form', ['cat' => $inventoryCategory]);
    }
    public function update(Request $r, InventoryCategory $inventoryCategory)
    {
        $inventoryCategory->update($r->validate(['name' => 'required|max:50|unique:inventory_categories,name,' . $inventoryCategory->id, 'description' => 'nullable']));
        return redirect()->route('inventory-categories.index')->with('success', 'Kategori diupdate');
    }
    public function destroy(InventoryCategory $inventoryCategory)
    {
        if ($inventoryCategory->items()->exists()) return back()->with('error', 'Tidak bisa hapus: masih ada barang');
        $inventoryCategory->delete();
        return back()->with('success', 'Kategori dihapus');
    }
}
