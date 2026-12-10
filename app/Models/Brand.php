<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;

class Brand extends Model
{
    use Auditable;
    
    protected $fillable = ['name', 'country', 'is_active'];

    public function tires() { 
        return $this->hasMany(Tire::class); 
    }
}
