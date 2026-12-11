<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationContact extends Model
{
    protected $fillable = ['location_id', 'type', 'value', 'contact_name'];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
