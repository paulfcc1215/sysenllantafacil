<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ProtectedByPermission;
use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Validation\Rule;

class CityController extends Controller implements HasMiddleware
{
    use ProtectedByPermission;

    protected static function permissionPrefix(): string
    {
        return 'cities';
    }

    public function index(Request $request)
    {
        return City::query()
            ->when($request->province_id, fn ($q, $v) => $q->where('province_id', $v))
            ->when($request->q, fn ($q, $v) => $q->where('name', 'ilike', "%$v%"))
            ->orderBy('name')
            ->paginate(min($request->integer('per_page', 15), 100));
    }

    public function store(Request $request)
    {
        return response()->json(City::create($this->validated($request)), 201);
    }

    public function show(City $city)
    {
        return $city->load('province:id,name,country_id');
    }

    public function update(Request $request, City $city)
    {
        $city->update($this->validated($request, $city));

        return $city;
    }

    public function destroy(City $city)
    {
        if ($city->addresses()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: la ciudad tiene direcciones asociadas.'], 409);
        }

        $city->delete();

        return response()->noContent();
    }

    private function validated(Request $request, ?City $city = null): array
    {
        $req = $city ? 'sometimes' : 'required';
        $provinceId = $city?->province_id ?? $request->province_id;

        $rules = [
            'name' => [
                $req, 'string', 'max:100',
                Rule::unique('cities', 'name')->where('province_id', $provinceId)->ignore($city),
            ],
        ];

        // La provincia solo se define al crear
        if (! $city) {
            $rules['province_id'] = ['required', 'integer', 'exists:provinces,id'];
        }

        return $request->validate($rules);
    }
}
