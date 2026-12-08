<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Asset extends Model
{
    use SoftDeletes;
    protected $fillable = ['asset_code', 'asset_name', 'asset_category_id', 'location', 'purchase_date', 'condition', 'status', 'description', 'image'];
    protected $casts = ['purchase_date' => 'date'];
    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'asset_category_id');
    }
    public function getImageUrlAttribute()
    {
        return $this->image ? Storage::url($this->image) : 'https://via.placeholder.com/400x300/17171B/D4AF65?text=' . urlencode($this->asset_name);
    }
    public function getConditionLabelAttribute()
    {
        return ['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged'][$this->condition];
    }
    public function getStatusLabelAttribute()
    {
        return ['available' => 'Available', 'in_use' => 'In Use', 'under_maintenance' => 'Under Maintenance', 'broken' => 'Broken'][$this->status];
    }
}
