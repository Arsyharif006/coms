<?php

namespace App\Http\Controllers;

use App\Models\{Asset, AssetCategory};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Storage, Schema, DB};

class AssetController extends Controller
{
    public function index(Request $r)
    {
        $assets = Asset::with('category')->when($r->search, fn($q) => $q->where('asset_name', 'like', "%{$r->search}%")->orWhere('asset_code', 'like', "%{$r->search}%"))->when($r->category_id, fn($q) => $q->where('asset_category_id', $r->category_id))->when($r->condition, fn($q) => $q->where('condition', $r->condition))->when($r->status, fn($q) => $q->where('status', $r->status))->latest()->paginate(12)->withQueryString();
        return view('assets.index', ['assets' => $assets, 'cats' => AssetCategory::all()]);
    }
    public function create()
    {
        return view('assets.form', ['asset' => new Asset(), 'cats' => AssetCategory::all()]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['asset_name' => 'required|max:100', 'asset_category_id' => 'nullable|exists:asset_categories,id', 'location' => 'required|max:100', 'purchase_date' => 'nullable|date', 'condition' => 'required|in:good,fair,poor,damaged', 'status' => 'required|in:available,in_use,under_maintenance,broken', 'description' => 'nullable', 'image' => 'nullable|image|max:2048']);
        $num = Asset::withTrashed()->max('id') + 1;
        $d['asset_code'] = 'AST-' . str_pad($num, 3, '0', STR_PAD_LEFT);
        if ($r->hasFile('image')) $d['image'] = $r->file('image')->store('assets', 'public');
        Asset::create($d);
        return redirect()->route('assets.index')->with('success', 'Aset ' . $d['asset_code'] . ' ditambahkan');
    }
    public function show(Asset $asset)
    {
        $asset->load('category');
        $maint = [];
        if (Schema::hasTable('maintenance_reports')) $maint = DB::table('maintenance_reports')->where('asset_id', $asset->id)->orderByDesc('created_at')->limit(10)->get();
        return view('assets.show', compact('asset', 'maint'));
    }
    public function edit(Asset $asset)
    {
        return view('assets.form', ['asset' => $asset, 'cats' => AssetCategory::all()]);
    }
    public function update(Request $r, Asset $asset)
    {
        $d = $r->validate(['asset_name' => 'required|max:100', 'asset_category_id' => 'nullable|exists:asset_categories,id', 'location' => 'required|max:100', 'purchase_date' => 'nullable|date', 'condition' => 'required|in:good,fair,poor,damaged', 'status' => 'required|in:available,in_use,under_maintenance,broken', 'description' => 'nullable', 'image' => 'nullable|image|max:2048']);
        if ($r->hasFile('image')) {
            if ($asset->image) Storage::disk('public')->delete($asset->image);
            $d['image'] = $r->file('image')->store('assets', 'public');
        }
        $asset->update($d);
        return redirect()->route('assets.index')->with('success', 'Aset diupdate');
    }
    public function destroy(Asset $asset)
    {
        if ($asset->status == 'under_maintenance') return back()->with('error', 'Tidak bisa hapus: aset sedang maintenance');
        if (Schema::hasTable('maintenance_reports') && DB::table('maintenance_reports')->where('asset_id', $asset->id)->exists()) return back()->with('error', 'Tidak bisa hapus: memiliki riwayat maintenance');
        if ($asset->image) Storage::disk('public')->delete($asset->image);
        $asset->delete();
        return back()->with('success', 'Aset dihapus');
    }
}
