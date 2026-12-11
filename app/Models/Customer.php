<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasLocations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use Auditable, HasLocations, SoftDeletes;

    protected $fillable = [
        'type',
        'document_type',
        'document_number',
        'name',
        'trade_name',
        'email',
        'phone',
        'address',
        'city',
        'is_active',
    ];
}
