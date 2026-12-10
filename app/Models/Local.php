<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Local extends Model
{
    use SoftDeletes;

    protected $table = 'locales';

    protected $fillable = [
        'nombre',
        'propietario_type',
        'propietario_id',
        'es_principal',
        'activo',
    ];

    protected $casts = [
        'es_principal' => 'boolean',
        'activo' => 'boolean',
    ];

    /** Customer o proveedor. NULL = empresa propia. */
    public function propietario(): MorphTo
    {
        return $this->morphTo();
    }

    public function contactos(): HasMany
    {
        return $this->hasMany(LocalContacto::class, 'local_id');
    }

    public function direcciones(): HasMany
    {
        return $this->hasMany(LocalDireccion::class, 'local_id');
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(LocalHorario::class, 'local_id')
            ->orderBy('dia')
            ->orderBy('hora_apertura');
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(
            config('locales.producto_model'),
            'local_producto',
            'local_id',
            'producto_id'
        )->withTimestamps();
    }

    public function scopePropios(Builder $query): Builder
    {
        return $query->whereNull('propietario_type');
    }

    /** Locales del mismo propietario (tipo + id). Con $tipo = null: empresa propia. */
    public function scopeDelPropietario(Builder $query, ?string $tipo, ?int $id): Builder
    {
        return $tipo === null
            ? $query->whereNull('propietario_type')
            : $query->where('propietario_type', $tipo)->where('propietario_id', $id);
    }

    public function getEsPropioAttribute(): bool
    {
        return $this->propietario_type === null;
    }
}
