<?php

namespace App\Models\Concerns;

use App\Models\Location;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Para los modelos que pueden tener locales: Customer y Supplier (proveedor).
 */
trait HasLocations
{
    public function locations(): MorphMany
    {
        return $this->morphMany(Location::class, 'locatable');
    }

    public function mainLocation(): MorphOne
    {
        return $this->morphOne(Location::class, 'locatable')->where('is_main', true);
    }

    /**
     * Local cuyos datos se usan para facturar: el indicado (si pertenece a este
     * propietario) o, por defecto, el principal.
     */
    public function locationForBilling(?int $locationId = null): ?Location
    {
        return $locationId !== null
            ? $this->locations()->whereKey($locationId)->first()
            : $this->mainLocation;
    }
}
