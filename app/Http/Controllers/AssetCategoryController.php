<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use Illuminate\Http\Request;

class AssetCategoryController extends Controller
{
    public function index(Request $r)
    {
        $cats = AssetCategory::withCount('assets')->when($r->search, fn($q) => $q->where('name', 'like', "%{$r->search}%"))->paginate(10);
        return view('asset_categories.index', compact('cats'));
    }
    public function create()
    {
        return view('asset_categories.form', ['cat' => new AssetCategory()]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|unique:asset_categories|max:50', 'description' => 'nullable']);
        AssetCategory::create($d);
        return redirect()->route('asset-categories.index')->with('success', 'Kategori aset dibuat');
    }
    public function edit(AssetCategory $assetCategory)
    {
        return view('asset_categories.form', ['cat' => $assetCategory]);
    }
    public function update(Request $r, AssetCategory $assetCategory)
    {
        $d = $r->validate(['name' => 'required|max:50|unique:asset_categories,name,' . $assetCategory->id, 'description' => 'nullable']);
        $assetCategory->update($d);
        return redirect()->route('asset-categories.index')->with('success', 'Kategori diupdate');
    }
    public function destroy(AssetCategory $assetCategory)
    {
        if ($assetCategory->assets()->exists()) return back()->with('error', 'Tidak bisa hapus: masih ada aset');
        $assetCategory->delete();
        return back()->with('success', 'Kategori dihapus');
    }
}
