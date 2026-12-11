<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationSchedule extends Model
{
    protected $fillable = ['location_id', 'day_of_week', 'opens_at', 'closes_at'];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** Se devuelve como HH:MM, el mismo formato con el que se recibe. */
    protected function opensAt(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value === null ? null : substr($value, 0, 5));
    }

    protected function closesAt(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value === null ? null : substr($value, 0, 5));
    }
}
