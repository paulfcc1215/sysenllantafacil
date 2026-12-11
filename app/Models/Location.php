<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /**
     * Propietarios que acepta el API: alias => modelo.
     * Se guarda el nombre de la clase (no un alias) para no alterar el registro de auditoría.
     */
    public const OWNER_TYPES = [
        'customer' => Customer::class,
        'supplier' => Supplier::class,
    ];

    protected $fillable = ['name', 'locatable_type', 'locatable_id', 'is_main', 'is_active'];

    protected $hidden = ['locatable_type', 'locatable_id'];

    protected $appends = ['owner_type', 'owner_id', 'is_own'];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Alias de propietario cuyo modelo ya existe en la aplicación.
     *
     * @return array<string, class-string<Model>>
     */
    public static function ownerTypes(): array
    {
        return array_filter(self::OWNER_TYPES, 'class_exists');
    }

    /** Customer o proveedor. NULL = empresa propia. */
    public function locatable(): MorphTo
    {
        return $this->morphTo();
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(LocationContact::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(LocationAddress::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(LocationSchedule::class)
            ->orderBy('day_of_week')
            ->orderBy('opens_at');
    }

    public function tires(): BelongsToMany
    {
        return $this->belongsToMany(Tire::class)->withTimestamps();
    }

    /** Locales de un mismo propietario; con $type = null, los de la empresa propia. */
    public function scopeForOwner(Builder $query, ?string $type, ?int $id): Builder
    {
        return $type === null
            ? $query->whereNull('locatable_type')
            : $query->where('locatable_type', $type)->where('locatable_id', $id);
    }

    public function getOwnerTypeAttribute(): ?string
    {
        $alias = array_search($this->locatable_type, self::OWNER_TYPES, true);

        return $alias === false ? null : $alias;
    }

    public function getOwnerIdAttribute(): ?int
    {
        return $this->locatable_id;
    }

    public function getIsOwnAttribute(): bool
    {
        return $this->locatable_type === null;
    }
}
