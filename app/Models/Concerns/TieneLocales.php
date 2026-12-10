<?php

namespace App\Models\Concerns;

use App\Models\Local;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Para modelos que pueden tener locales: Customer, Supplier (proveedor).
 */
trait TieneLocales
{
    public function locales(): MorphMany
    {
        return $this->morphMany(Local::class, 'propietario');
    }

    public function localPrincipal(): MorphOne
    {
        return $this->morphOne(Local::class, 'propietario')->where('es_principal', true);
    }

    /**
     * Local cuyos datos se usarán para facturar: el indicado (si pertenece a este
     * propietario) o, por defecto, el principal.
     */
    public function localParaFacturacion(?int $localId = null): ?Local
    {
        return $localId !== null
            ? $this->locales()->whereKey($localId)->first()
            : $this->localPrincipal;
    }
}
