<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Local */
class LocalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'activo' => $this->activo,
            'es_principal' => $this->es_principal,
            'es_propio' => $this->es_propio,
            'propietario_tipo' => $this->propietario_type,
            'propietario_id' => $this->propietario_id,

            'contactos' => $this->whenLoaded('contactos', fn () => $this->contactos->map(fn ($c) => [
                'id' => $c->id,
                'tipo' => $c->tipo->value,
                'valor' => $c->valor,
                'responsable' => $c->responsable,
            ])->values()),

            'direcciones' => $this->whenLoaded('direcciones', fn () => $this->direcciones->map(fn ($d) => [
                'id' => $d->id,
                'pais_id' => $d->pais_id,
                'pais' => $d->pais?->nombre,
                'region' => $d->provincia?->region,
                'provincia_id' => $d->provincia_id,
                'provincia' => $d->provincia?->nombre,
                'ciudad_id' => $d->ciudad_id,
                'ciudad' => $d->ciudad?->nombre,
                'sector' => $d->sector,
                'calle_principal' => $d->calle_principal,
                'numero' => $d->numero,
                'calle_secundaria' => $d->calle_secundaria,
            ])->values()),

            'horarios' => $this->whenLoaded('horarios', fn () => $this->horarios->map(fn ($h) => [
                'id' => $h->id,
                'dia' => $h->dia->value,
                'dia_nombre' => $h->dia->etiqueta(),
                'hora_apertura' => substr($h->hora_apertura, 0, 5),
                'hora_cierre' => substr($h->hora_cierre, 0, 5),
            ])->values()),

            'productos' => $this->whenLoaded('productos', fn () => $this->productos
                ->map(fn ($p) => collect($p->only(['id', 'sku', 'modelo'])))
                ->values()),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
