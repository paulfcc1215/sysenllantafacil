<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\Auditable;

class Tire extends Model
{
    use SoftDeletes, Auditable;

    protected $fillable = [
        'brand_id', 'sku', 'model', 'width', 'aspect_ratio', 'rim_diameter',
        'construction', 'load_index', 'speed_rating', 'type', 'tubeless',
        'price', 'stock', 'min_stock', 'description', 'is_active',
    ];

    protected $appends = ['size_label'];

    public function brand() { return $this->belongsTo(Brand::class); }

    // Ej.: "205/55 R16 91V"
    public function getSizeLabelAttribute(): string
    {
        return "{$this->width}/{$this->aspect_ratio} {$this->construction}{$this->rim_diameter} {$this->load_index}{$this->speed_rating}";
    }
}
