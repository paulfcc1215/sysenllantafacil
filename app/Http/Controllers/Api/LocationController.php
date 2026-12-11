<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ProtectedByPermission;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Location;
use App\Models\Province;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LocationController extends Controller implements HasMiddleware
{
    use ProtectedByPermission;

    private const RELATIONS = [
        'contacts',
        'addresses.country:id,name',
        'addresses.province:id,name,region',
        'addresses.city:id,name',
        'schedules',
    ];

    protected static function permissionPrefix(): string
    {
        return 'locations';
    }

    public function index(Request $request)
    {
        return Location::query()->with(self::RELATIONS)->withCount('tires')
            ->when($request->q, fn ($q, $v) => $q->where('name', 'ilike', "%$v%"))
            ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->has('is_main'), fn ($q) => $q->where('is_main', $request->boolean('is_main')))
            ->when($request->boolean('own'), fn ($q) => $q->whereNull('locatable_type'))
            ->when($request->owner_type, fn ($q, $v) => $q->where('locatable_type', Location::OWNER_TYPES[$v] ?? '__none__'))
            ->when($request->owner_id, fn ($q, $v) => $q->where('locatable_id', $v))
            ->when($request->country_id || $request->province_id || $request->city_id, fn ($q) => $q
                ->whereHas('addresses', fn ($a) => $a
                    ->when($request->country_id, fn ($w, $v) => $w->where('country_id', $v))
                    ->when($request->province_id, fn ($w, $v) => $w->where('province_id', $v))
                    ->when($request->city_id, fn ($w, $v) => $w->where('city_id', $v))))
            ->orderBy('name')
            ->paginate(min($request->integer('per_page', 15), 100));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $location = DB::transaction(function () use ($data) {
            $ownerClass = isset($data['owner_type']) ? Location::OWNER_TYPES[$data['owner_type']] : null;
            $ownerId = $ownerClass ? (int) $data['owner_id'] : null;

            // El primer local de un propietario queda como principal
            $isMain = (bool) ($data['is_main'] ?? false)
                || ! Location::forOwner($ownerClass, $ownerId)->exists();

            if ($isMain) {
                $this->demoteMain($ownerClass, $ownerId);
            }

            $location = Location::create([
                'name' => $data['name'],
                'locatable_type' => $ownerClass,
                'locatable_id' => $ownerId,
                'is_main' => $isMain,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->syncChildren($location, $data);

            return $location;
        });

        return response()->json($location->load(self::RELATIONS)->loadCount('tires'), 201);
    }

    public function show(Location $location)
    {
        return $location->load(self::RELATIONS)->loadCount('tires');
    }

    /**
     * El propietario no se puede cambiar. Cada colección enviada (contacts,
     * addresses, schedules, tire_ids) reemplaza a la anterior; si se omite, se conserva.
     */
    public function update(Request $request, Location $location)
    {
        $data = $this->validated($request, $location);

        DB::transaction(function () use ($location, $data) {
            $attributes = Arr::only($data, ['name', 'is_active']);

            if (array_key_exists('is_main', $data)) {
                $wantsMain = (bool) $data['is_main'];

                if (! $wantsMain && $location->is_main) {
                    throw ValidationException::withMessages([
                        'is_main' => 'Para quitar el local principal, marque otro local como principal.',
                    ]);
                }

                if ($wantsMain && ! $location->is_main) {
                    $this->demoteMain($location->locatable_type, $location->locatable_id);
                    $attributes['is_main'] = true;
                }
            }

            $before = $this->childrenSnapshot($location, $data);
            $location->update($attributes);
            $this->syncChildren($location, $data);
            $after = $this->childrenSnapshot($location, $data);

            // Los cambios en contactos, direcciones, horarios o catálogo también se auditan
            if ($before !== $after) {
                Audit::record('updated', $location, $before, $after);
            }
        });

        return $location->load(self::RELATIONS)->loadCount('tires');
    }

    public function destroy(Location $location)
    {
        $hasOthers = Location::forOwner($location->locatable_type, $location->locatable_id)
            ->whereKeyNot($location->id)
            ->exists();

        if ($location->is_main && $hasOthers) {
            return response()->json(['message' => 'No se puede eliminar el local principal: marque otro local como principal primero.'], 409);
        }

        $location->delete(); // borrado lógico

        return response()->noContent();
    }

    /** Catálogo de neumáticos que provee el local. */
    public function tires(Request $request, Location $location)
    {
        return $location->tires()->with('brand:id,name')
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('tires.sku', 'ilike', "%$v%")
                ->orWhere('tires.model', 'ilike', "%$v%")))
            ->orderBy('tires.width')->orderBy('tires.aspect_ratio')->orderBy('tires.rim_diameter')
            ->paginate(min($request->integer('per_page', 15), 100));
    }

    private function validated(Request $request, ?Location $location = null): array
    {
        $req = $location ? 'sometimes' : 'required';

        $rules = [
            'name' => [$req, 'string', 'max:150'],
            'is_main' => ['boolean'],
            'is_active' => ['boolean'],

            'contacts' => ['sometimes', 'array'],
            'contacts.*.type' => ['required', Rule::in(['phone', 'email', 'whatsapp'])],
            'contacts.*.value' => ['required', 'string', 'max:150'],
            'contacts.*.contact_name' => ['nullable', 'string', 'max:150'],

            'addresses' => ['sometimes', 'array'],
            'addresses.*.country_id' => ['required', 'integer', 'exists:countries,id'],
            'addresses.*.province_id' => ['required', 'integer', 'exists:provinces,id'],
            'addresses.*.city_id' => ['required', 'integer', 'exists:cities,id'],
            'addresses.*.sector' => ['nullable', 'string', 'max:150'],
            'addresses.*.main_street' => ['required', 'string', 'max:150'],
            'addresses.*.number' => ['nullable', 'string', 'max:20'],
            'addresses.*.secondary_street' => ['nullable', 'string', 'max:150'],

            'schedules' => ['sometimes', 'array'],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:1,7'],
            'schedules.*.opens_at' => ['required', 'date_format:H:i'],
            'schedules.*.closes_at' => ['required', 'date_format:H:i'],

            'tire_ids' => ['sometimes', 'array'],
            'tire_ids.*' => ['integer', 'distinct', 'exists:tires,id'],
        ];

        // El propietario solo se define al crear; ambos vacíos = empresa propia
        if (! $location) {
            $rules['owner_type'] = ['nullable', 'required_with:owner_id', Rule::in(array_keys(Location::ownerTypes()))];
            $rules['owner_id'] = ['nullable', 'required_with:owner_type', 'integer', 'min:1'];
        }

        $data = $request->validate($rules);
        $this->assertConsistent($data);

        return $data;
    }

    /** Reglas que dependen de más de un campo. */
    private function assertConsistent(array $data): void
    {
        $errors = [];

        if (isset($data['owner_type'], $data['owner_id'])) {
            $ownerClass = Location::ownerTypes()[$data['owner_type']];

            if (! $ownerClass::query()->whereKey($data['owner_id'])->exists()) {
                $errors['owner_id'] = 'El propietario indicado no existe.';
            }
        }

        foreach ($data['contacts'] ?? [] as $i => $contact) {
            $value = trim($contact['value']);

            if ($contact['type'] === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors["contacts.$i.value"] = 'El correo electrónico no es válido.';
            }

            if ($contact['type'] !== 'email' && ! preg_match('/^\+?[0-9\s\-()]{7,20}$/', $value)) {
                $errors["contacts.$i.value"] = 'El número de teléfono no es válido.';
            }
        }

        foreach ($data['addresses'] ?? [] as $i => $address) {
            if (! Province::whereKey($address['province_id'])->where('country_id', $address['country_id'])->exists()) {
                $errors["addresses.$i.province_id"] = 'La provincia no pertenece al país indicado.';
            } elseif (! City::whereKey($address['city_id'])->where('province_id', $address['province_id'])->exists()) {
                $errors["addresses.$i.city_id"] = 'La ciudad no pertenece a la provincia indicada.';
            }
        }

        // Se permiten varios tramos por día (ej. cierre al almuerzo), sin traslapes
        $byDay = [];
        foreach ($data['schedules'] ?? [] as $i => $schedule) {
            if ($schedule['closes_at'] <= $schedule['opens_at']) {
                $errors["schedules.$i.closes_at"] = 'La hora de cierre debe ser posterior a la de apertura.';

                continue;
            }

            foreach ($byDay[$schedule['day_of_week']] ?? [] as [$opens, $closes]) {
                if ($schedule['opens_at'] < $closes && $schedule['closes_at'] > $opens) {
                    $errors["schedules.$i.opens_at"] = 'El tramo se traslapa con otro del mismo día.';
                    break;
                }
            }

            $byDay[$schedule['day_of_week']][] = [$schedule['opens_at'], $schedule['closes_at']];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function demoteMain(?string $type, ?int $id): void
    {
        Location::forOwner($type, $id)->where('is_main', true)->get()
            ->each(fn (Location $other) => $other->update(['is_main' => false]));
    }

    private function syncChildren(Location $location, array $data): void
    {
        foreach (['contacts', 'addresses', 'schedules'] as $relation) {
            if (array_key_exists($relation, $data)) {
                $location->$relation()->delete();
                $location->$relation()->createMany($data[$relation]);
            }
        }

        if (array_key_exists('tire_ids', $data)) {
            $location->tires()->sync($data['tire_ids']);
        }
    }

    /** Estado actual de las colecciones que vienen en la petición (para la auditoría). */
    private function childrenSnapshot(Location $location, array $data): array
    {
        $snapshot = [];

        foreach (['contacts', 'addresses', 'schedules'] as $relation) {
            if (array_key_exists($relation, $data)) {
                $snapshot[$relation] = $location->$relation()->get()
                    ->makeHidden(['id', 'location_id', 'created_at', 'updated_at'])
                    ->toArray();
            }
        }

        if (array_key_exists('tire_ids', $data)) {
            $snapshot['tire_ids'] = $location->tires()->pluck('tires.id')->sort()->values()->all();
        }

        return $snapshot;
    }
}
