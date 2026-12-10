<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\Auditable;

class Customer extends Model
{
    use SoftDeletes, Auditable;

    protected $fillable = [
        'type', 'document_type', 'document_number', 'name', 'trade_name',
        'email', 'phone', 'address', 'city', 'is_active',
    ];
}
