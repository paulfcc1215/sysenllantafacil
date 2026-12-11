<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    use Auditable;

    protected $fillable = ['name', 'iso_code'];

    public function provinces(): HasMany
    {
        return $this->hasMany(Province::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(LocationAddress::class);
    }
}
